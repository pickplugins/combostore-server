<?php

namespace ComboStore\Classes;

use Error;
use ComboStore\Classes\ComboStoreObjectMeta;
use Browser;

if (!defined('ABSPATH')) exit;  // if direct access

// Load 3rd party classes that don't have namespaces
require_once(__DIR__ . '/Browser.php');


/**
 * The storefront's activity log (cstore_activities): add to cart, go to
 * checkout, ... one row per event, with the visitor's browser, platform, IP
 * and country.
 *
 * The country comes from ComboStoreGeoIp (Cloudflare's header, or IPinfo Lite
 * with the store's token, cached a day per IP). geoPlugin, used before, answers
 * every lookup with 403: each event waited ~3 s for it and the city was always
 * empty. IPinfo Lite is country-level, so `city` is no longer filled.
 */
class ComboStoreActivitiy
{
    public $object_name = "";

    /* Events and sources are short identifiers ("addToCart", "cartButton"). */
    const NAME_MAX = 50;

    /* A logged value is a small JSON object ({ productId }); anything larger is cut off. */
    const VALUE_MAX = 2000;


    public function __construct() {}

    private static function clean_name($text)
    {
        $text = preg_replace('/[^A-Za-z0-9_.:-]/', '', (string) $text);
        return substr($text, 0, self::NAME_MAX);
    }

    /**
     * Record one event.
     *
     * $params: userid (already verified by the caller - never what the browser
     * claims), event, source, value (array or scalar).
     */
    function create($params)
    {
        $userid = isset($params['userid']) ? absint($params['userid']) : 0;
        $event  = self::clean_name($params['event'] ?? '');
        $source = self::clean_name($params['source'] ?? '');
        $value  = $params['value'] ?? null;

        $response = [];

        if ($event === '') {
            $response['errors'] = true;
            $response['message'] = 'No event.';
            return $response;
        }

        $value_json = wp_json_encode($value);
        if ($value_json === false || $value_json === 'null') {
            $value_json = '';
        }
        if (strlen($value_json) > self::VALUE_MAX) {
            $value_json = substr($value_json, 0, self::VALUE_MAX);
        }

        global $wpdb;
        $table = $wpdb->prefix . 'cstore_activities';

        $Browser   = new \Browser();
        $userAgent = $Browser->getUserAgent();
        $platform  = $Browser->getPlatform();
        $browser   = $Browser->getBrowser();

        /* The visitor's address and country (the real one behind Cloudflare). */
        $geo     = ComboStoreGeoIp::request_country();
        $ip      = sanitize_text_field($geo['ip'] ?? '');
        $country = preg_match('/^[A-Z]{2}$/', (string) ($geo['country'] ?? '')) ? $geo['country'] : '';

        $data = array(
            'userid'   => $userid,
            'event'    => $event,
            'source'   => $source,
            'value'    => $value_json,
            'device'   => (string) $userAgent,
            'browser'  => substr((string) $browser, 0, 50),
            'platform' => substr((string) $platform, 0, 50),
            'ip'       => substr($ip, 0, 50),
            'country'  => $country,
            'city'     => '',
            'datetime' => current_time('mysql'),
        );

        $format = array('%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s');

        $wpdb->insert($table, $data, $format);
        $id = $wpdb->insert_id;

        if ($wpdb->last_error) {
            $response['errors'] = true;
        } else {
            $response['success'] = true;
            $response['id'] = $id;

            /* Automation's storefront_event / popup_event triggers (ComboStoreAutomation). */
            do_action('combo_store_activity_logged', $data, $id);
        }

        return $response;
    }


    /**
     * A page of the log, newest first by default, with filters.
     *
     * $args: paged, per_page, order (ASC|DESC), event, source, country (two
     * letters, or "none"), visitor (guest|user), userid, product_id,
     * from_date / to_date (Y-m-d, inclusive).
     *
     * Returns { total, max_pages, posts, events: {event: n}, countries: {CC: n} }.
     * Each row gains user_name and product_title for display. The facet
     * counts follow every filter except their own, so a dropdown always lists
     * what picking it would show.
     */
    function query($args)
    {
        global $wpdb;
        $table = $wpdb->prefix . 'cstore_activities';

        $page     = max(1, absint($args['paged'] ?? 1));
        $per_page = min(max(absint($args['per_page'] ?? 20), 1), 100);
        $order    = strtoupper((string) ($args['order'] ?? 'DESC')) === 'ASC' ? 'ASC' : 'DESC';

        /* Each filter as [sql, params], keyed so a facet can leave its own out. */
        $filters = [];

        $event = self::clean_name($args['event'] ?? '');
        if ($event !== '') $filters['event'] = ['event = %s', [$event]];

        $source = self::clean_name($args['source'] ?? '');
        if ($source !== '') $filters['source'] = ['source = %s', [$source]];

        $country = strtoupper(trim((string) ($args['country'] ?? '')));
        if ($country === 'NONE') {
            $filters['country'] = ["(country IS NULL OR country = '')", []];
        } elseif (preg_match('/^[A-Z]{2}$/', $country)) {
            $filters['country'] = ['country = %s', [$country]];
        }

        $visitor = (string) ($args['visitor'] ?? '');
        if ($visitor === 'guest') $filters['visitor'] = ['userid = 0', []];
        if ($visitor === 'user')  $filters['visitor'] = ['userid > 0', []];

        $userid = absint($args['userid'] ?? 0);
        if ($userid) $filters['userid'] = ['userid = %d', [$userid]];

        $product_id = absint($args['product_id'] ?? 0);
        if ($product_id) {
            /* value is {"productId":123}; match the number whole, not 1234. */
            $filters['product'] = ['value REGEXP %s', ['"productId":"?' . $product_id . '"?[,}]']];
        }

        /* One visit's path: the storefront stamps value.session on every event (lib/visitContext.js). */
        $session = strtolower(trim((string) ($args['session'] ?? '')));
        if (preg_match('/^[a-z0-9]{6,32}$/', $session)) {
            $filters['session'] = ['value LIKE %s', ['%"session":"' . $session . '"%']];
        }

        /* The table's search box: event, source, IP, browser, platform or the logged value. */
        $keyword = trim(sanitize_text_field((string) ($args['keyword'] ?? '')));
        if ($keyword !== '') {
            $like = '%' . $wpdb->esc_like(substr($keyword, 0, 100)) . '%';
            $filters['keyword'] = ['(event LIKE %s OR source LIKE %s OR ip LIKE %s OR browser LIKE %s OR platform LIKE %s OR value LIKE %s)', [$like, $like, $like, $like, $like, $like]];
        }

        $from = (string) ($args['from_date'] ?? '');
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) $filters['from'] = ['datetime >= %s', [$from . ' 00:00:00']];
        $to = (string) ($args['to_date'] ?? '');
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) $filters['to'] = ['datetime <= %s', [$to . ' 23:59:59']];

        $build = function ($except = null) use ($filters) {
            $sql = [];
            $params = [];
            foreach ($filters as $key => $f) {
                if ($key === $except) continue;
                $sql[] = $f[0];
                $params = array_merge($params, $f[1]);
            }
            return [$sql ? 'WHERE ' . implode(' AND ', $sql) : '', $params];
        };

        $prepare = function ($sql, $params) use ($wpdb) {
            return $params ? $wpdb->prepare($sql, $params) : $sql;
        };

        list($where, $params) = $build();

        $total = (int) $wpdb->get_var($prepare("SELECT COUNT(id) FROM $table $where", $params));
        $posts = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM $table $where ORDER BY datetime $order, id $order LIMIT %d, %d",
            array_merge($params, [($page - 1) * $per_page, $per_page])
        ), ARRAY_A);

        /* Names for display, looked up once per page. */
        $names = [];
        $titles = [];
        foreach ($posts as &$row) {
            $uid = absint($row['userid'] ?? 0);
            if ($uid && !array_key_exists($uid, $names)) {
                $user = get_userdata($uid);
                $names[$uid] = $user ? ($user->display_name ?: $user->user_login) : '';
            }
            $row['user_name'] = $uid ? $names[$uid] : '';

            $value = json_decode((string) ($row['value'] ?? ''), true);
            $pid = is_array($value) ? absint($value['productId'] ?? 0) : 0;
            if ($pid && !array_key_exists($pid, $titles)) {
                $titles[$pid] = html_entity_decode(get_the_title($pid), ENT_QUOTES, 'UTF-8');
            }
            $row['product_title'] = $pid ? $titles[$pid] : '';

            /* The whole user agent is long and rarely needed in a list. */
            $row['country'] = (string) ($row['country'] ?? '');
        }
        unset($row);

        list($ew, $ep) = $build('event');
        $events = [];
        foreach ($wpdb->get_results($prepare("SELECT event, COUNT(id) n FROM $table $ew GROUP BY event ORDER BY n DESC", $ep), ARRAY_A) as $r) {
            $events[(string) $r['event']] = (int) $r['n'];
        }

        list($cw, $cp) = $build('country');
        $countries = [];
        foreach ($wpdb->get_results($prepare("SELECT COALESCE(country, '') c, COUNT(id) n FROM $table $cw GROUP BY c ORDER BY n DESC", $cp), ARRAY_A) as $r) {
            $countries[(string) $r['c']] = (int) $r['n'];
        }

        $result = [
            'total'     => $total,
            'max_pages' => (int) ceil($total / $per_page),
            'posts'     => $posts,
            'events'    => $events,
            'countries' => $countries,
        ];

        /*
            Per-day series for the dashboard's graph view, only when asked
            (`daily`): every filter applies, and the days run over the filter's
            dates, or the last 30 days without them, at most 366 days (the
            latest). Each day: events, and unique visitors (a signed-in user,
            else an IP). Days with nothing are 0.
        */
        if (!empty($args['daily'])) {
            $tz = wp_timezone();
            $to_day = preg_match('/^\d{4}-\d{2}-\d{2}$/', $to) ? new \DateTime($to, $tz) : new \DateTime('today', $tz);
            $from_day = preg_match('/^\d{4}-\d{2}-\d{2}$/', $from) ? new \DateTime($from, $tz) : (clone $to_day)->modify('-29 days');
            if ($from_day > $to_day) $from_day = clone $to_day;
            if ((int) $from_day->diff($to_day)->days > 365) $from_day = (clone $to_day)->modify('-365 days');

            $range = $filters;
            $range['from'] = ['datetime >= %s', [$from_day->format('Y-m-d') . ' 00:00:00']];
            $range['to'] = ['datetime <= %s', [$to_day->format('Y-m-d') . ' 23:59:59']];
            $sql = [];
            $dp = [];
            foreach ($range as $f) {
                $sql[] = $f[0];
                $dp = array_merge($dp, $f[1]);
            }

            $by_day = [];
            foreach ($wpdb->get_results($wpdb->prepare(
                "SELECT DATE(datetime) d, COUNT(id) n,
                        COUNT(DISTINCT CASE WHEN userid > 0 THEN CONCAT('u', userid) ELSE CONCAT('i', COALESCE(ip, '')) END) v
                 FROM $table WHERE " . implode(' AND ', $sql) . " GROUP BY d",
                $dp
            ), ARRAY_A) as $r) {
                $by_day[(string) $r['d']] = ['events' => (int) $r['n'], 'visitors' => (int) $r['v']];
            }

            $daily = [];
            for ($day = clone $from_day; $day <= $to_day; $day->modify('+1 day')) {
                $key = $day->format('Y-m-d');
                $daily[] = ['date' => $key] + ($by_day[$key] ?? ['events' => 0, 'visitors' => 0]);
            }
            $result['daily'] = $daily;
        }

        return $result;
    }



    function delete($prams)
    {
        $id = isset($prams['id']) ? $prams['id'] : '';


        global $wpdb;
        $prefix = $wpdb->prefix;
        $table = $prefix . 'cstore_activities';


        $response = [];

        if (!$id) {
            $response['errors']["delete_failed"] = "Deleting failed";
        }


        $status = $wpdb->delete($table, array('id' => $id,), array('%d'));


        $response['status'] = $status;

        return $response;
    }




    function get($prams)
    {
        $id = isset($prams['id']) ? $prams['id'] : '';

        global $wpdb;
        $prefix = $wpdb->prefix;
        $table = $prefix . 'cstore_activities';

        $response = [];

        if (!$id) {
            $response['errors'] = "No item found";
        }

        $meta_data    = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table WHERE id=%s",  $id));


        return $meta_data;
    }








    function get_datetime()
    {
        $gmt_offset = get_option('gmt_offset');
        $datetime = gmdate('Y-m-d H:i:s', strtotime('+' . $gmt_offset . ' hour'));

        return $datetime;
    }





    function get_date()
    {
        $gmt_offset = get_option('gmt_offset');
        $date = gmdate('Y-m-d', strtotime('+' . $gmt_offset . ' hour'));

        return $date;
    }


    function get_time()
    {
        $gmt_offset = get_option('gmt_offset');
        $time = gmdate('H:i:s', strtotime('+' . $gmt_offset . ' hour'));

        return $time;
    }
}
