<?php

namespace ComboStore\Classes;

if (!defined('ABSPATH')) exit();

use WP_Error;
use Exception;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;

/**
 * Rider-only data for the dashboard's Riders list and rider page.
 *
 * Deliveries are cstore_deliveries rows with rider_id = the rider's user id;
 * their status history is cstore_deliveries_trackings, and the money comes
 * from the linked cstore_orders row (which may have been deleted since).
 *
 * Rider details that are not on a plain user (availability, vehicle, zone,
 * emergency contact, notes) are user meta, prefixed cstore_rider_.
 *
 * Every route is POST with a Bearer JWT, administrators and store managers only.
 */
class ComboStoreRiders
{
    const STAFF_ROLES = ['administrator', 'store_manager'];

    /* Delivery statuses, grouped. Anything else counts as in progress. */
    const DONE_STATUSES     = ['delivered', 'partial_delivered', 'delivered_approval_pending', 'partial_delivered_approval_pending'];
    const FAILED_STATUSES   = ['returned', 'cancelled', 'canceled', 'cancelled_approval_pending'];

    const AVAILABILITY = ['available', 'busy', 'off_duty'];
    const VEHICLES     = ['bike', 'bicycle', 'car', 'van', 'on_foot', 'other'];

    /* Editable rider fields => [meta key, max length]. */
    const FIELDS = [
        'availability'    => ['cstore_rider_availability', 20],
        'vehicle'         => ['cstore_rider_vehicle', 20],
        'vehicle_no'      => ['cstore_rider_vehicle_no', 40],
        'zone'            => ['cstore_rider_zone', 100],
        'emergency_name'  => ['cstore_rider_emergency_name', 100],
        'emergency_phone' => ['cstore_rider_emergency_phone', 30],
        'notes'           => ['cstore_rider_notes', 2000],
    ];

    public function __construct()
    {
        add_action('rest_api_init', array($this, 'register_routes'));
    }

    public function register_routes()
    {
        foreach (['get_riders_summary', 'get_rider_overview', 'get_delivery_stats', 'update_rider_details'] as $route) {
            register_rest_route('combo-store/v2', '/' . $route, array(
                'methods'  => 'POST',
                'callback' => array($this, $route),
                'permission_callback' => '__return_true',
            ));
        }
    }


    /* ---------------------------------------------------------------- */

    /**
     * $rider_cap: also let a rider in when they hold this capability (they
     * then see their own deliveries only - the caller scopes the query).
     */
    private function auth($request, $rider_cap = '')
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

        $rider_ok = $user && $rider_cap && in_array('rider', (array) $user->roles, true) && $user->has_cap($rider_cap);
        if (!$user || (!array_intersect(self::STAFF_ROLES, (array) $user->roles) && !$rider_ok)) {
            return new WP_Error('forbidden', 'You are not allowed to view rider data', array('status' => 403));
        }
        return $user;
    }

    private function body($request)
    {
        $body = json_decode($request->get_body(), true);
        return is_array($body) ? $body : [];
    }

    private function respond($data)
    {
        die(wp_json_encode($data));
    }

    private function tables()
    {
        global $wpdb;
        return [
            'deliveries' => $wpdb->prefix . 'cstore_deliveries',
            'trackings'  => $wpdb->prefix . 'cstore_deliveries_trackings',
            'orders'     => $wpdb->prefix . 'cstore_orders',
        ];
    }

    private function in_list(array $values)
    {
        return "'" . implode("','", array_map('esc_sql', $values)) . "'";
    }

    /** The rider fields of one user. */
    private function details($user_id)
    {
        $out = [];
        foreach (self::FIELDS as $key => [$meta]) {
            $out[$key] = (string) get_user_meta($user_id, $meta, true);
        }
        if ($out['availability'] === '') $out['availability'] = 'available';
        return $out;
    }

    /** Cash still to collect on an order: total less advance, never negative. */
    private function cod_sql($alias = 'o')
    {
        return "CASE WHEN $alias.payment_method = 'cod' THEN GREATEST(COALESCE($alias.total_amount,0) - COALESCE($alias.advance_payment,0), 0) ELSE 0 END";
    }


    /* ---------------------------------------------------------------- */

    /**
     * Per-rider figures for the Riders list. Body: ids (user ids, max 200).
     * Answers {riders: {id: {total, active, done, failed, last_activity, ...details}}}.
     */
    public function get_riders_summary($request)
    {
        $auth = $this->auth($request);
        if (is_wp_error($auth)) return $auth;

        global $wpdb;
        $t    = $this->tables();
        $body = $this->body($request);
        $ids  = isset($body['ids']) && is_array($body['ids']) ? array_slice(array_values(array_filter(array_map('absint', $body['ids']))), 0, 200) : [];

        if (!$ids) $this->respond(['status' => 'success', 'riders' => new \stdClass()]);

        $in     = implode(',', $ids);
        $done   = $this->in_list(self::DONE_STATUSES);
        $failed = $this->in_list(self::FAILED_STATUSES);

        $rows = $wpdb->get_results(
            "SELECT d.rider_id,
                    COUNT(*) total,
                    SUM(d.status IN ($done)) done,
                    SUM(d.status IN ($failed)) failed,
                    GREATEST(MAX(d.datetime), COALESCE(MAX(tr.last_track), MAX(d.datetime))) last_activity
             FROM {$t['deliveries']} d
             LEFT JOIN (SELECT delivery_id, MAX(datetime) last_track FROM {$t['trackings']} GROUP BY delivery_id) tr ON tr.delivery_id = d.id
             WHERE d.rider_id IN ($in)
             GROUP BY d.rider_id",
            ARRAY_A
        );

        $by = [];
        foreach ($rows as $r) $by[(int) $r['rider_id']] = $r;

        $out = [];
        foreach ($ids as $id) {
            $r = $by[$id] ?? null;
            $total  = $r ? (int) $r['total'] : 0;
            $doneN  = $r ? (int) $r['done'] : 0;
            $failN  = $r ? (int) $r['failed'] : 0;
            $out[$id] = array_merge($this->details($id), [
                'total'         => $total,
                'done'          => $doneN,
                'failed'        => $failN,
                'active'        => $total - $doneN - $failN,
                'last_activity' => $r['last_activity'] ?? null,
            ]);
        }

        $this->respond(['status' => 'success', 'riders' => $out]);
    }

    /**
     * Everything the rider page shows. Body: rider_id, from_date, to_date (yyyy-mm-dd;
     * both empty = all time).
     */
    public function get_rider_overview($request)
    {
        $auth = $this->auth($request);
        if (is_wp_error($auth)) return $auth;

        global $wpdb;
        $t    = $this->tables();
        $body = $this->body($request);

        $rider_id = absint($body['rider_id'] ?? 0);
        $rider    = $rider_id ? get_user_by('id', $rider_id) : null;
        if (!$rider) $this->respond(['status' => 'error', 'message' => 'Rider not found']);

        $from = !empty($body['from_date']) ? substr(sanitize_text_field($body['from_date']), 0, 10) . ' 00:00:00' : '';
        $to   = !empty($body['to_date']) ? substr(sanitize_text_field($body['to_date']), 0, 10) . ' 23:59:59' : '';

        $range  = '';
        $params = [$rider_id];
        if ($from) { $range .= ' AND d.datetime >= %s'; $params[] = $from; }
        if ($to)   { $range .= ' AND d.datetime <= %s'; $params[] = $to; }

        $done   = $this->in_list(self::DONE_STATUSES);
        $failed = $this->in_list(self::FAILED_STATUSES);
        $cod    = $this->cod_sql();

        /* Range figures */
        $by_status = $wpdb->get_results($wpdb->prepare(
            "SELECT d.status, COUNT(*) n FROM {$t['deliveries']} d WHERE d.rider_id = %d $range GROUP BY d.status",
            $params
        ), ARRAY_A);

        $counts = ['total' => 0, 'done' => 0, 'failed' => 0, 'active' => 0];
        $statuses = [];
        foreach ($by_status as $row) {
            $n = (int) $row['n'];
            $statuses[$row['status'] ?: 'unknown'] = $n;
            $counts['total'] += $n;
            if (in_array($row['status'], self::DONE_STATUSES, true)) $counts['done'] += $n;
            elseif (in_array($row['status'], self::FAILED_STATUSES, true)) $counts['failed'] += $n;
            else $counts['active'] += $n;
        }
        $finished = $counts['done'] + $counts['failed'];

        $collected = (float) $wpdb->get_var($wpdb->prepare(
            "SELECT SUM($cod) FROM {$t['deliveries']} d JOIN {$t['orders']} o ON o.id = d.order_id
             WHERE d.rider_id = %d AND d.status IN ($done) $range",
            $params
        ));

        /* Time from assignment to the delivered tracking, for deliveries finished in range. */
        $avg_minutes = $wpdb->get_var($wpdb->prepare(
            "SELECT AVG(TIMESTAMPDIFF(MINUTE, d.datetime, tr.done_at)) FROM {$t['deliveries']} d
             JOIN (SELECT delivery_id, MIN(datetime) done_at FROM {$t['trackings']} WHERE status IN ($done) GROUP BY delivery_id) tr ON tr.delivery_id = d.id
             WHERE d.rider_id = %d AND tr.done_at >= d.datetime $range",
            $params
        ));

        /* Lists: the deliveries in hand right now (any date), and the latest in range. */
        $select = "d.id, d.order_id, d.status, d.type, d.courier, d.tracking_code, d.datetime,
                   (SELECT MAX(tr.datetime) FROM {$t['trackings']} tr WHERE tr.delivery_id = d.id) last_update,
                   (SELECT tr.status FROM {$t['trackings']} tr WHERE tr.delivery_id = d.id ORDER BY tr.datetime DESC, tr.id DESC LIMIT 1) last_step,
                   o.id AS order_exists, o.billing_name, o.billing_phone, o.shipping_address, o.billing_address, o.shipping_city, o.billing_city,
                   o.total_amount, o.payment_method, o.payment_status, ($cod) AS cod_due";

        $active = $wpdb->get_results($wpdb->prepare(
            "SELECT $select FROM {$t['deliveries']} d LEFT JOIN {$t['orders']} o ON o.id = d.order_id
             WHERE d.rider_id = %d AND d.status NOT IN ($done) AND d.status NOT IN ($failed)
             ORDER BY d.datetime ASC LIMIT 50",
            $rider_id
        ), ARRAY_A);

        $recent = $wpdb->get_results($wpdb->prepare(
            "SELECT $select FROM {$t['deliveries']} d LEFT JOIN {$t['orders']} o ON o.id = d.order_id
             WHERE d.rider_id = %d $range ORDER BY d.datetime DESC LIMIT 10",
            $params
        ), ARRAY_A);

        $cash_in_hand_active = 0;
        foreach ($active as $a) $cash_in_hand_active += (float) $a['cod_due'];

        $last_activity = $wpdb->get_var($wpdb->prepare(
            "SELECT GREATEST(COALESCE(MAX(d.datetime),'1970-01-01'), COALESCE(MAX(tr.datetime),'1970-01-01'))
             FROM {$t['deliveries']} d LEFT JOIN {$t['trackings']} tr ON tr.delivery_id = d.id WHERE d.rider_id = %d",
            $rider_id
        ));

        $this->respond([
            'status' => 'success',
            'rider'  => array_merge([
                'id'         => (int) $rider->ID,
                'name'       => $rider->display_name,
                'email'      => $rider->user_email,
                'phone'      => (string) get_user_meta($rider->ID, 'phone', true),
                'avatar'     => get_avatar_url($rider->user_email, ['size' => 96]),
                'registered' => $rider->user_registered,
                'roles'      => array_values((array) $rider->roles),
                'is_rider'   => in_array('rider', (array) $rider->roles, true),
                'last_activity' => ($last_activity && $last_activity !== '1970-01-01 00:00:00') ? $last_activity : null,
            ], $this->details($rider->ID)),
            'counts'       => $counts,
            'statuses'     => $statuses,
            'success_rate' => $finished ? round($counts['done'] / $finished * 100, 1) : null,
            'avg_minutes'  => $avg_minutes !== null ? (int) round($avg_minutes) : null,
            'cod_collected' => round($collected, 2),
            'cod_to_collect' => round($cash_in_hand_active, 2),
            'active'       => $active ?: [],
            'recent'       => $recent ?: [],
        ]);
    }

    /**
     * The Delivery overview (dashboard /dashboard/delivery-overview). Staff see
     * every delivery; a rider holding cstore_view_delivery_overview sees only
     * their own, without the rider board.
     *
     * Body: from_date, to_date (yyyy-mm-dd; both empty = all time),
     * rider_id (user id, "none" = own-rider deliveries without a rider, empty = all),
     * courier ("own" = own riders, a courier slug, empty = all),
     * status (in_progress | done | failed, empty = all).
     *
     * Range figures go by the delivery's start (d.datetime), as on the rider
     * page; the chart's "delivered" line by the first delivered tracking. The
     * in-hand figures (active, cash to collect, waiting) are as of now.
     */
    public function get_delivery_stats($request)
    {
        $auth = $this->auth($request, 'cstore_view_delivery_overview');
        if (is_wp_error($auth)) return $auth;

        global $wpdb;
        $t    = $this->tables();
        $body = $this->body($request);
        $staff = (bool) array_intersect(self::STAFF_ROLES, (array) $auth->roles);

        $ymd = function ($v) {
            $v = substr(sanitize_text_field((string) $v), 0, 10);
            return preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? $v : '';
        };
        $from_date = $ymd($body['from_date'] ?? '');
        $to_date   = $ymd($body['to_date'] ?? '');
        if ($from_date && $to_date && $from_date > $to_date) [$from_date, $to_date] = [$to_date, $from_date];

        $done   = $this->in_list(self::DONE_STATUSES);
        $failed = $this->in_list(self::FAILED_STATUSES);
        $own    = "d.courier IN ('', 'combostore')";
        $cod    = $this->cod_sql();

        /* Filters. Values are validated or escaped here, so the SQL below is built inline. */
        $rider_sql = '';
        $rider_raw = $body['rider_id'] ?? '';
        if (!$staff) {
            $rider_sql = ' AND d.rider_id = ' . (int) $auth->ID;
        } elseif ($rider_raw === 'none') {
            $rider_sql = " AND d.rider_id = 0 AND $own";
        } elseif (absint($rider_raw)) {
            $rider_sql = ' AND d.rider_id = ' . absint($rider_raw);
        }

        $courier = sanitize_key((string) ($body['courier'] ?? ''));
        $courier_sql = $courier === 'own' ? " AND $own" : ($courier !== '' ? " AND LOWER(d.courier) = '" . esc_sql($courier) . "'" : '');

        $group = (string) ($body['status'] ?? '');
        $status_sql = [
            'in_progress' => " AND d.status NOT IN ($done) AND d.status NOT IN ($failed)",
            'done'        => " AND d.status IN ($done)",
            'failed'      => " AND d.status IN ($failed)",
        ][$group] ?? '';

        $range = function ($col) use ($from_date, $to_date) {
            $sql = '';
            if ($from_date) $sql .= " AND $col >= '$from_date 00:00:00'";
            if ($to_date)   $sql .= " AND $col <= '$to_date 23:59:59'";
            return $sql;
        };
        $in_range = $range('d.datetime');
        $scope    = $rider_sql . $courier_sql . $status_sql;
        $done_join = "LEFT JOIN (SELECT delivery_id, MIN(datetime) done_at FROM {$t['trackings']} WHERE status IN ($done) GROUP BY delivery_id) dn ON dn.delivery_id = d.id";

        /* Counts in range, by status. */
        $counts = ['total' => 0, 'done' => 0, 'failed' => 0, 'active' => 0];
        $statuses = [];
        foreach ($wpdb->get_results("SELECT d.status, COUNT(*) n FROM {$t['deliveries']} d WHERE 1=1 $scope $in_range GROUP BY d.status", ARRAY_A) as $row) {
            $n = (int) $row['n'];
            $key = $row['status'] ?: 'unknown';
            $statuses[$key] = ($statuses[$key] ?? 0) + $n;
            $counts['total'] += $n;
            if (in_array($row['status'], self::DONE_STATUSES, true)) $counts['done'] += $n;
            elseif (in_array($row['status'], self::FAILED_STATUSES, true)) $counts['failed'] += $n;
            else $counts['active'] += $n;
        }
        arsort($statuses);
        $finished = $counts['done'] + $counts['failed'];

        $avg_minutes = $wpdb->get_var(
            "SELECT AVG(TIMESTAMPDIFF(MINUTE, d.datetime, dn.done_at)) FROM {$t['deliveries']} d $done_join
             WHERE d.status IN ($done) AND dn.done_at >= d.datetime $scope $in_range"
        );

        $collected = (float) $wpdb->get_var(
            "SELECT SUM($cod) FROM {$t['deliveries']} d JOIN {$t['orders']} o ON o.id = d.order_id
             WHERE d.status IN ($done) $scope $in_range"
        );

        /* In hand now (any start date). The status filter is left out: these are in progress by definition. */
        $now_scope = $rider_sql . $courier_sql;
        $stuck_before = gmdate('Y-m-d H:i:s', current_time('timestamp') - 3 * DAY_IN_SECONDS);
        $in_hand = $wpdb->get_row(
            "SELECT COUNT(*) n, SUM($cod) cod_due, SUM(d.datetime < '$stuck_before') stuck_n,
                    SUM(d.rider_id = 0 AND $own) waiting_n, MIN(d.datetime) oldest
             FROM {$t['deliveries']} d LEFT JOIN {$t['orders']} o ON o.id = d.order_id
             WHERE d.status NOT IN ($done) AND d.status NOT IN ($failed) $now_scope",
            ARRAY_A
        );

        /* Started / delivered per bucket: days, or months over long ranges. */
        $span_start = $from_date ?: substr((string) $wpdb->get_var("SELECT MIN(d.datetime) FROM {$t['deliveries']} d WHERE 1=1 $scope"), 0, 10);
        $span_end   = $to_date ?: current_time('Y-m-d');
        $series  = [];
        $monthly = false;
        if ($span_start) {
            $days = (int) floor((strtotime($span_end) - strtotime($span_start)) / DAY_IN_SECONDS) + 1;
            $monthly = $days > 92;
            $fmt = $monthly ? '%Y-%m' : '%Y-%m-%d';
            $done_time = 'COALESCE(dn.done_at, d.datetime)';

            $started_rows = $wpdb->get_results(
                "SELECT DATE_FORMAT(d.datetime, '$fmt') b, COUNT(*) n FROM {$t['deliveries']} d WHERE 1=1 $scope $in_range GROUP BY b", ARRAY_A
            );
            $done_rows = $wpdb->get_results(
                "SELECT DATE_FORMAT($done_time, '$fmt') b, COUNT(*) n FROM {$t['deliveries']} d $done_join
                 WHERE d.status IN ($done) $scope " . $range($done_time) . " GROUP BY b", ARRAY_A
            );
            $failed_rows = $wpdb->get_results(
                "SELECT DATE_FORMAT(d.datetime, '$fmt') b, COUNT(*) n FROM {$t['deliveries']} d
                 WHERE d.status IN ($failed) $scope $in_range GROUP BY b", ARRAY_A
            );
            $smap = array_column($started_rows, 'n', 'b');
            $dmap = array_column($done_rows, 'n', 'b');
            $fmap = array_column($failed_rows, 'n', 'b');

            $cursor = strtotime($monthly ? substr($span_start, 0, 7) . '-01' : $span_start);
            $end = strtotime($span_end);
            for ($i = 0; $cursor <= $end && $i < 400; $i++) {
                $key = $monthly ? date('Y-m', $cursor) : date('Y-m-d', $cursor);
                $series[] = ['date' => $key, 'started' => (int) ($smap[$key] ?? 0), 'delivered' => (int) ($dmap[$key] ?? 0), 'failed' => (int) ($fmap[$key] ?? 0)];
                $cursor = strtotime($monthly ? '+1 month' : '+1 day', $cursor);
            }
        }

        /* By courier ("own" for own riders). */
        $by_courier = $wpdb->get_results(
            "SELECT CASE WHEN $own THEN 'own' ELSE LOWER(d.courier) END courier, COUNT(*) total,
                    SUM(d.status IN ($done)) done, SUM(d.status IN ($failed)) failed
             FROM {$t['deliveries']} d WHERE 1=1 $scope $in_range GROUP BY 1 ORDER BY total DESC",
            ARRAY_A
        );
        foreach ($by_courier as &$c) { $c['total'] = (int) $c['total']; $c['done'] = (int) $c['done']; $c['failed'] = (int) $c['failed']; }
        unset($c);

        $person = function ($u) {
            $availability = (string) get_user_meta($u->ID, 'cstore_rider_availability', true);
            return [
                'id'     => (int) $u->ID,
                'name'   => $u->display_name,
                'avatar' => get_avatar_url($u->user_email, ['size' => 64]),
                'availability' => in_array($availability, self::AVAILABILITY, true) ? $availability : 'available',
            ];
        };

        $active_by = array_column($wpdb->get_results(
            "SELECT d.rider_id id, COUNT(*) n FROM {$t['deliveries']} d
             WHERE d.rider_id > 0 AND d.status NOT IN ($done) AND d.status NOT IN ($failed) $courier_sql GROUP BY d.rider_id",
            ARRAY_A
        ), 'n', 'id');

        /* Top riders (staff only): delivered in range, then success rate. The rider filter is left out. */
        $top = [];
        $riders = [];
        $availability = ['available' => 0, 'busy' => 0, 'off_duty' => 0];
        if ($staff) {
            $board = $wpdb->get_results(
                "SELECT d.rider_id id, COUNT(*) total, SUM(d.status IN ($done)) done, SUM(d.status IN ($failed)) failed,
                        AVG(CASE WHEN d.status IN ($done) AND dn.done_at >= d.datetime THEN TIMESTAMPDIFF(MINUTE, d.datetime, dn.done_at) END) avg_minutes,
                        SUM(CASE WHEN d.status IN ($done) THEN $cod ELSE 0 END) cod_collected
                 FROM {$t['deliveries']} d $done_join LEFT JOIN {$t['orders']} o ON o.id = d.order_id
                 WHERE d.rider_id > 0 $courier_sql $status_sql $in_range
                 GROUP BY d.rider_id ORDER BY done DESC, failed ASC, total DESC LIMIT 10",
                ARRAY_A
            );
            foreach ($board as $r) {
                $u = get_user_by('id', (int) $r['id']);
                if (!$u) continue;
                $fin = (int) $r['done'] + (int) $r['failed'];
                $top[] = array_merge($person($u), [
                    'total'  => (int) $r['total'],
                    'done'   => (int) $r['done'],
                    'failed' => (int) $r['failed'],
                    'success_rate'  => $fin ? round((int) $r['done'] / $fin * 100, 1) : null,
                    'avg_minutes'   => $r['avg_minutes'] !== null ? (int) round($r['avg_minutes']) : null,
                    'cod_collected' => round((float) $r['cod_collected'], 2),
                    'active' => (int) ($active_by[$r['id']] ?? 0),
                ]);
            }

            foreach (get_users(['role' => 'rider', 'number' => 500, 'orderby' => 'display_name']) as $u) {
                $p = $person($u);
                $riders[] = ['id' => $p['id'], 'name' => $p['name'], 'availability' => $p['availability'], 'active' => (int) ($active_by[$u->ID] ?? 0)];
                $availability[$p['availability']]++;
            }
        }

        /* Latest deliveries in range, and own-rider ones waiting for a rider. */
        $select = "d.id, d.order_id, d.rider_id, d.courier, d.status, d.tracking_code, d.datetime,
                   o.id AS order_exists, o.billing_name, COALESCE(NULLIF(o.shipping_city, ''), o.billing_city) city,
                   o.total_amount, o.payment_method, ($cod) AS cod_due";
        $recent = $wpdb->get_results(
            "SELECT $select FROM {$t['deliveries']} d LEFT JOIN {$t['orders']} o ON o.id = d.order_id
             WHERE 1=1 $scope $in_range ORDER BY d.datetime DESC, d.id DESC LIMIT 8",
            ARRAY_A
        );
        $names = [];
        foreach ($recent as &$r) {
            $rid = (int) $r['rider_id'];
            if ($rid && !isset($names[$rid])) { $u = get_user_by('id', $rid); $names[$rid] = $u ? $u->display_name : ''; }
            $r['rider_name'] = $rid ? $names[$rid] : '';
        }
        unset($r);

        $waiting = $staff && $rider_raw === '' ? $wpdb->get_results(
            "SELECT $select FROM {$t['deliveries']} d LEFT JOIN {$t['orders']} o ON o.id = d.order_id
             WHERE d.rider_id = 0 AND $own AND d.status NOT IN ($done) AND d.status NOT IN ($failed) $courier_sql
             ORDER BY d.datetime ASC LIMIT 5",
            ARRAY_A
        ) : [];

        $this->respond([
            'status'        => 'success',
            'from_date'     => $from_date,
            'to_date'       => $to_date,
            'is_staff'      => $staff,
            'counts'        => $counts,
            'statuses'      => $statuses,
            'success_rate'  => $finished ? round($counts['done'] / $finished * 100, 1) : null,
            'avg_minutes'   => $avg_minutes !== null ? (int) round($avg_minutes) : null,
            'cod_collected' => round($collected, 2),
            'in_hand'       => [
                'active'  => (int) ($in_hand['n'] ?? 0),
                'cod_due' => round((float) ($in_hand['cod_due'] ?? 0), 2),
                'stuck'   => (int) ($in_hand['stuck_n'] ?? 0),
                'waiting' => (int) ($in_hand['waiting_n'] ?? 0),
                'oldest'  => $in_hand['oldest'] ?? null,
            ],
            'series_unit'   => $monthly ? 'month' : 'day',
            'series'        => $series,
            'by_courier'    => $by_courier ?: [],
            /* Every courier used so far (a rider: on their deliveries), for the filter. */
            'couriers'      => array_values(array_filter($wpdb->get_col(
                "SELECT DISTINCT CASE WHEN $own THEN 'own' ELSE LOWER(d.courier) END FROM {$t['deliveries']} d WHERE 1=1" . ($staff ? '' : $rider_sql)
            ))),
            'top_riders'    => $top,
            'riders'        => $riders,
            'availability'  => $availability,
            'recent'        => $recent ?: [],
            'waiting'       => $waiting ?: [],
        ]);
    }

    /**
     * Save rider fields. Body: id (user id) and any of availability, vehicle,
     * vehicle_no, zone, emergency_name, emergency_phone, notes.
     */
    public function update_rider_details($request)
    {
        $auth = $this->auth($request);
        if (is_wp_error($auth)) return $auth;

        $body = $this->body($request);
        $id   = absint($body['id'] ?? 0);
        if (!$id || !get_user_by('id', $id)) $this->respond(['status' => 'error', 'message' => 'Rider not found']);

        if (isset($body['availability']) && !in_array($body['availability'], self::AVAILABILITY, true)) {
            $this->respond(['status' => 'error', 'message' => 'Unknown availability']);
        }
        if (isset($body['vehicle']) && $body['vehicle'] !== '' && !in_array($body['vehicle'], self::VEHICLES, true)) {
            $this->respond(['status' => 'error', 'message' => 'Unknown vehicle']);
        }

        foreach (self::FIELDS as $key => [$meta, $max]) {
            if (!array_key_exists($key, $body)) continue;
            $value = $key === 'notes' ? sanitize_textarea_field((string) $body[$key]) : sanitize_text_field((string) $body[$key]);
            update_user_meta($id, $meta, mb_substr($value, 0, $max));
        }

        $this->respond(['status' => 'success', 'id' => $id, 'details' => $this->details($id)]);
    }
}
