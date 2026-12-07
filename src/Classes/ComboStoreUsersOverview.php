<?php

namespace ComboStore\Classes;

if (!defined('ABSPATH')) exit();

use WP_Error;
use Exception;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;

/**
 * The Users overview (dashboard /dashboard/users-overview): sign-ups, who is
 * active, buyers and repeat buyers, users by role, top customers, pending
 * affiliate / rider applications, countries and the team on duty.
 *
 * - "Active" = signed-in users with a cstore_activities row or an order in range.
 * - Orders count unless trashed, cancelled, failed or refunded; spend is their total_amount.
 * - Accounts registered by phone have a generated <phone>@mo.lo email.
 * - Roles come from wp_capabilities, joined to wp_users (usermeta keeps rows of deleted users).
 *
 * POST with a Bearer JWT, administrators only - the dashboard's Users group is theirs.
 */
class ComboStoreUsersOverview
{
    const VOID_ORDER_STATUSES = ['trash', 'cancelled', 'canceled', 'failed', 'refunded'];

    /* Shown in this order; other (custom) roles follow. */
    const ROLE_ORDER = ['customer', 'subscriber', 'affiliate', 'rider', 'supplier', 'support_agent', 'store_manager', 'administrator'];

    public function __construct()
    {
        add_action('rest_api_init', array($this, 'register_routes'));
    }

    public function register_routes()
    {
        register_rest_route('combo-store/v2', '/get_users_stats', array(
            'methods'  => 'POST',
            'callback' => array($this, 'get_users_stats'),
            'permission_callback' => '__return_true',
        ));
    }

    private function auth($request)
    {
        $token = $request->get_header('Authorization');
        if (!$token) {
            return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        }
        try {
            $decoded = JWT::decode(str_replace('Bearer ', '', $token), new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        } catch (Exception $e) {
            return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        }

        $user_id = $decoded->sub ?? $decoded->user_id ?? $decoded->data->user->id ?? null;
        $user    = $user_id ? get_user_by('id', $user_id) : null;

        if (!$user || !in_array('administrator', (array) $user->roles, true)) {
            return new WP_Error('forbidden', 'Only administrators can view the users overview', array('status' => 403));
        }
        return $user;
    }

    private function respond($data)
    {
        die(wp_json_encode($data));
    }

    private function in_list(array $values)
    {
        return "'" . implode("','", array_map('esc_sql', $values)) . "'";
    }

    /**
     * Body: from_date, to_date (yyyy-mm-dd; both empty = all time),
     * role (a role slug, empty = everyone).
     */
    public function get_users_stats($request)
    {
        $auth = $this->auth($request);
        if (is_wp_error($auth)) return $auth;

        global $wpdb;
        $body = json_decode($request->get_body(), true);
        if (!is_array($body)) $body = [];

        $U  = $wpdb->users;
        $UM = $wpdb->usermeta;
        $O  = $wpdb->prefix . 'cstore_orders';
        $A  = $wpdb->prefix . 'cstore_activities';
        $cap_key = $wpdb->get_blog_prefix() . 'capabilities';

        $ymd = function ($v) {
            $v = substr(sanitize_text_field((string) $v), 0, 10);
            return preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? $v : '';
        };
        $from_date = $ymd($body['from_date'] ?? '');
        $to_date   = $ymd($body['to_date'] ?? '');
        if ($from_date && $to_date && $from_date > $to_date) [$from_date, $to_date] = [$to_date, $from_date];
        $range = function ($col) use ($from_date, $to_date) {
            $sql = '';
            if ($from_date) $sql .= " AND $col >= '$from_date 00:00:00'";
            if ($to_date)   $sql .= " AND $col <= '$to_date 23:59:59'";
            return $sql;
        };

        $all_roles = wp_roles()->get_names();
        $role = sanitize_key((string) ($body['role'] ?? ''));
        if (!isset($all_roles[$role])) $role = '';

        /* Users holding the role (serialized wp_capabilities: s:N:"role";b:1;). */
        $role_join = $role
            ? "JOIN $UM rc ON rc.user_id = u.ID AND rc.meta_key = '" . esc_sql($cap_key) . "' AND rc.meta_value LIKE '" . esc_sql('%"' . $wpdb->esc_like($role) . '";b:1%') . "'"
            : '';
        $users_in = "SELECT u.ID FROM $U u $role_join";

        $void = $this->in_list(self::VOID_ORDER_STATUSES);
        $order_ok = "o.userid > 0 AND COALESCE(o.status,'') NOT IN ($void)";

        /* Headline numbers. */
        $total     = (int) $wpdb->get_var("SELECT COUNT(*) FROM $U u $role_join");
        $new_users = (int) $wpdb->get_var("SELECT COUNT(*) FROM $U u $role_join WHERE 1=1" . $range('u.user_registered'));
        $by_phone  = (int) $wpdb->get_var("SELECT COUNT(*) FROM $U u $role_join WHERE u.user_email LIKE '%@mo.lo'");

        $active = (int) $wpdb->get_var(
            "SELECT COUNT(*) FROM (
                SELECT a.userid id FROM $A a WHERE a.userid > 0" . $range('a.datetime') . "
                UNION SELECT o.userid FROM $O o WHERE $order_ok" . $range('o.created_at') . "
             ) x WHERE x.id IN ($users_in)"
        );

        $buyers = $wpdb->get_row(
            "SELECT COUNT(*) n, SUM(t.all_orders >= 2) repeat_n, SUM(t.spend) spend, SUM(t.orders) orders
             FROM (SELECT o.userid, COUNT(*) orders, SUM(o.total_amount) spend,
                          (SELECT COUNT(*) FROM $O o2 WHERE o2.userid = o.userid AND COALESCE(o2.status,'') NOT IN ($void)) all_orders
                   FROM $O o WHERE $order_ok" . $range('o.created_at') . " AND o.userid IN ($users_in) GROUP BY o.userid) t",
            ARRAY_A
        );
        $buyers_n = (int) ($buyers['n'] ?? 0);

        /* New buyers: first order ever falls in range. */
        $first_time = (int) $wpdb->get_var(
            "SELECT COUNT(*) FROM (SELECT o.userid, MIN(o.created_at) first_at FROM $O o WHERE $order_ok AND o.userid IN ($users_in) GROUP BY o.userid) f
             WHERE 1=1" . $range('f.first_at')
        );

        /* Users by role, now and new in range (everyone, so the bars compare roles). */
        $role_rows = $wpdb->get_results(
            "SELECT m.meta_value caps, u.user_registered reg FROM $U u JOIN $UM m ON m.user_id = u.ID AND m.meta_key = '" . esc_sql($cap_key) . "'",
            ARRAY_A
        );
        $by_role = [];
        $in_range = function ($date) use ($from_date, $to_date) {
            return (!$from_date || $date >= "$from_date 00:00:00") && (!$to_date || $date <= "$to_date 23:59:59");
        };
        foreach ($role_rows as $r) {
            $caps = maybe_unserialize($r['caps']);
            if (!is_array($caps)) continue;
            foreach ($caps as $slug => $on) {
                if (!$on || !isset($all_roles[$slug])) continue;
                if (!isset($by_role[$slug])) $by_role[$slug] = ['role' => $slug, 'label' => translate_user_role($all_roles[$slug]), 'total' => 0, 'new' => 0];
                $by_role[$slug]['total']++;
                if ($in_range($r['reg'])) $by_role[$slug]['new']++;
            }
        }
        uasort($by_role, function ($a, $b) {
            $ia = array_search($a['role'], self::ROLE_ORDER, true); $ib = array_search($b['role'], self::ROLE_ORDER, true);
            $ia = $ia === false ? 99 : $ia; $ib = $ib === false ? 99 : $ib;
            return $ia === $ib ? $b['total'] - $a['total'] : $ia - $ib;
        });

        /* Sign-ups and active users per bucket: days, or months over long ranges. */
        $span_start = $from_date ?: substr((string) $wpdb->get_var("SELECT MIN(u.user_registered) FROM $U u $role_join"), 0, 10);
        $span_end   = $to_date ?: current_time('Y-m-d');
        $series = []; $monthly = false;
        if ($span_start) {
            $days = (int) floor((strtotime($span_end) - strtotime($span_start)) / DAY_IN_SECONDS) + 1;
            $monthly = $days > 92;
            $fmt = $monthly ? '%Y-%m' : '%Y-%m-%d';
            $sign = array_column($wpdb->get_results(
                "SELECT DATE_FORMAT(u.user_registered, '$fmt') b, COUNT(*) n FROM $U u $role_join WHERE 1=1" . $range('u.user_registered') . " GROUP BY b", ARRAY_A
            ), 'n', 'b');
            $act = array_column($wpdb->get_results(
                "SELECT x.b, COUNT(DISTINCT x.id) n FROM (
                    SELECT DATE_FORMAT(a.datetime, '$fmt') b, a.userid id FROM $A a WHERE a.userid > 0" . $range('a.datetime') . "
                    UNION ALL SELECT DATE_FORMAT(o.created_at, '$fmt'), o.userid FROM $O o WHERE $order_ok" . $range('o.created_at') . "
                 ) x WHERE x.id IN ($users_in) GROUP BY x.b", ARRAY_A
            ), 'n', 'b');
            $cursor = strtotime($monthly ? substr($span_start, 0, 7) . '-01' : $span_start);
            $end = strtotime($span_end);
            for ($i = 0; $cursor <= $end && $i < 400; $i++) {
                $key = $monthly ? date('Y-m', $cursor) : date('Y-m-d', $cursor);
                $series[] = ['date' => $key, 'signups' => (int) ($sign[$key] ?? 0), 'active' => (int) ($act[$key] ?? 0)];
                $cursor = strtotime($monthly ? '+1 month' : '+1 day', $cursor);
            }
        }

        $person = function ($u) use ($all_roles) {
            $roles = array_values((array) $u->roles);
            return [
                'id'         => (int) $u->ID,
                'name'       => $u->display_name,
                'email'      => preg_match('/@mo\.lo$/i', $u->user_email) ? '' : $u->user_email,
                'phone'      => (string) get_user_meta($u->ID, 'phone', true),
                'avatar'     => get_avatar_url($u->user_email, ['size' => 64]),
                'roles'      => $roles,
                'role_label' => $roles && isset($all_roles[$roles[0]]) ? translate_user_role($all_roles[$roles[0]]) : '',
                'registered' => $u->user_registered,
            ];
        };

        /* Top customers by spend in range. */
        $top = [];
        foreach ($wpdb->get_results(
            "SELECT o.userid id, COUNT(*) orders, SUM(o.total_amount) spend, MAX(o.created_at) last_order
             FROM $O o WHERE $order_ok" . $range('o.created_at') . " AND o.userid IN ($users_in)
             GROUP BY o.userid ORDER BY spend DESC, orders DESC LIMIT 10", ARRAY_A
        ) as $r) {
            $u = get_user_by('id', (int) $r['id']);
            if (!$u) continue;
            $top[] = array_merge($person($u), [
                'orders' => (int) $r['orders'],
                'spend'  => round((float) $r['spend'], 2),
                'last_order' => $r['last_order'],
            ]);
        }

        /* Latest sign-ups. */
        $recent = [];
        foreach ($wpdb->get_col("SELECT u.ID FROM $U u $role_join WHERE 1=1" . $range('u.user_registered') . " ORDER BY u.user_registered DESC, u.ID DESC LIMIT 8") as $id) {
            $u = get_user_by('id', (int) $id);
            if ($u) $recent[] = $person($u);
        }

        /* Applications waiting for a decision. */
        $applications = [];
        $pending_counts = ['affiliate' => 0, 'rider' => 0];
        foreach (['affiliate' => ['cstore_affiliate_application', 'cstore_affiliate_applied_at'], 'rider' => ['cstore_rider_application', 'cstore_rider_applied_at']] as $type => [$meta, $at_meta]) {
            $ids = $wpdb->get_col($wpdb->prepare(
                "SELECT u.ID FROM $U u JOIN $UM m ON m.user_id = u.ID AND m.meta_key = %s AND m.meta_value = 'pending'
                 LEFT JOIN $UM a ON a.user_id = u.ID AND a.meta_key = %s
                 ORDER BY a.meta_value DESC", $meta, $at_meta
            ));
            $pending_counts[$type] = count($ids);
            foreach (array_slice($ids, 0, 5) as $id) {
                $u = get_user_by('id', (int) $id);
                if ($u) $applications[] = array_merge($person($u), ['type' => $type, 'applied_at' => (string) get_user_meta($u->ID, $at_meta, true)]);
            }
        }
        usort($applications, function ($a, $b) { return strcmp($b['applied_at'], $a['applied_at']); });

        /* Where active users are (GeoIP country on their activity). */
        $countries = $wpdb->get_results(
            "SELECT COALESCE(NULLIF(a.country,''), '') country, COUNT(DISTINCT a.userid) n FROM $A a
             WHERE a.userid > 0 AND a.userid IN ($users_in)" . $range('a.datetime') . " GROUP BY 1 ORDER BY n DESC LIMIT 6",
            ARRAY_A
        );
        foreach ($countries as &$c) $c['n'] = (int) $c['n'];
        unset($c);

        /* The team on duty now. */
        $team = [];
        foreach ([
            'support_agent' => ['cstore_agent_availability', 'online', 'offline'],
            'rider'         => ['cstore_rider_availability', 'available', 'available'],
        ] as $slug => [$meta, $on, $default]) {
            $ids = get_users(['role' => $slug, 'fields' => 'ID', 'number' => 1000]);
            $here = 0;
            foreach ($ids as $id) {
                $v = (string) get_user_meta($id, $meta, true) ?: $default;
                if ($v === $on) $here++;
            }
            $team[$slug] = ['total' => count($ids), 'on_duty' => $here];
        }
        $team['store_manager'] = ['total' => count(get_users(['role' => 'store_manager', 'fields' => 'ID', 'number' => 1000])), 'on_duty' => null];

        $this->respond([
            'status'      => 'success',
            'from_date'   => $from_date,
            'to_date'     => $to_date,
            'role'        => $role,
            'total'       => $total,
            'new_users'   => $new_users,
            'active'      => $active,
            'by_phone'    => $by_phone,
            'buyers'      => $buyers_n,
            'first_time_buyers' => $first_time,
            'repeat_buyers' => (int) ($buyers['repeat_n'] ?? 0),
            /* Of the buyers in range, the share with two or more orders overall. */
            'repeat_rate' => $buyers_n ? round(100 * (int) $buyers['repeat_n'] / $buyers_n, 1) : null,
            'buyer_spend' => round((float) ($buyers['spend'] ?? 0), 2),
            'buyer_orders' => (int) ($buyers['orders'] ?? 0),
            'pending_applications' => $pending_counts,
            'series_unit' => $monthly ? 'month' : 'day',
            'series'      => $series,
            /* Every role with users (also the role filter's options). */
            'by_role'     => array_values($by_role),
            'top_customers' => $top,
            'recent'      => $recent,
            'applications' => $applications,
            'countries'   => $countries ?: [],
            'team'        => $team,
        ]);
    }
}
