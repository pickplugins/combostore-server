<?php

namespace ComboStore\Classes;

if (!defined('ABSPATH')) exit();

use WP_Error;

/**
 * Sales rankings for the storefront AI chat (app/api/ai/chat): which products
 * sell best over a period, and which products are bought together with a
 * given one.
 *
 * Only the storefront server calls these (X-API-KEY = the store's API token),
 * and the answer holds product ids in rank order and nothing else: no unit
 * counts, revenue, order ids or customers. The chat then loads the products
 * through the public get_products route, so it can only show published
 * products a shopper could find anyway.
 *
 * An order counts once it is placed: every status except incomplete (an
 * abandoned checkout), draft, trash, failed, canceled/cancelled, refunded and
 * returned. Payment status does not matter, so cash-on-delivery orders that
 * are not completed yet still count, unlike the dashboard's Top Selling
 * Products, which counts completed + paid only. Dates are the order's
 * created_at, in the site's timezone.
 *
 * Routes (POST, combo-store/v2):
 *   get_bestseller_ids      { period, start_date, end_date, category, limit }
 *   get_bought_together_ids { product_id, limit }
 * Both answer { ids: [int, ...] }, best first. Results are cached for ten minutes.
 */
class ComboStoreBestSellers
{
    const NOT_PLACED = ['incomplete', 'draft', 'trash', 'failed', 'canceled', 'cancelled', 'refunded', 'returned'];
    const PERIODS = ['all_time', 'today', 'last_7_days', 'last_30_days', 'last_90_days', 'this_month', 'last_month', 'this_year', 'last_year', 'custom'];
    const MAX_LIMIT = 50;
    const CACHE_TTL = 600;

    public function __construct()
    {
        add_action('rest_api_init', array($this, 'register_routes'));
    }

    public function register_routes()
    {
        foreach (['get_bestseller_ids', 'get_bought_together_ids'] as $route) {
            register_rest_route('combo-store/v2', '/' . $route, array(
                'methods'  => 'POST',
                'callback' => array($this, $route),
                'permission_callback' => array($this, 'api_key_permission'),
            ));
        }
    }

    public function api_key_permission($request)
    {
        $api_key = (string) $request->get_header('x-api-key');
        if ($api_key === '') return new WP_Error('no_api_key', 'API key missing', ['status' => 401]);
        $settings = get_option('combo_store_settings');
        $apiToken = (string) ($settings['apiKeys']['apiToken']['key'] ?? '');
        if ($apiToken === '' || !hash_equals($apiToken, $api_key)) {
            return new WP_Error('invalid_api_key', 'Invalid API key', ['status' => 403]);
        }
        return true;
    }

    private function limit($request, $default = 10)
    {
        return max(1, min(self::MAX_LIMIT, absint($request['limit'] ?? $default) ?: $default));
    }

    private function date_or_empty($value)
    {
        $value = sanitize_text_field((string) $value);
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) ? $value : '';
    }

    /**
     * [start, end] as 'Y-m-d' (either may be '') for a period, in the site's
     * timezone. Public so it can be tested.
     */
    public function period_range($period, $start = '', $end = '')
    {
        $tz = wp_timezone();
        $today = new \DateTimeImmutable('today', $tz);
        $fmt = fn($d) => $d->format('Y-m-d');

        switch ($period) {
            case 'today':
                return [$fmt($today), $fmt($today)];
            case 'last_7_days':
                return [$fmt($today->modify('-6 days')), $fmt($today)];
            case 'last_30_days':
                return [$fmt($today->modify('-29 days')), $fmt($today)];
            case 'last_90_days':
                return [$fmt($today->modify('-89 days')), $fmt($today)];
            case 'this_month':
                return [$fmt($today->modify('first day of this month')), $fmt($today)];
            case 'last_month':
                return [$fmt($today->modify('first day of last month')), $fmt($today->modify('last day of last month'))];
            case 'this_year':
                return [$today->format('Y') . '-01-01', $fmt($today)];
            case 'last_year':
                $y = (int) $today->format('Y') - 1;
                return ["$y-01-01", "$y-12-31"];
            case 'custom':
                $start = $this->date_or_empty($start);
                $end = $this->date_or_empty($end);
                if ($start && $end && $start > $end) [$start, $end] = [$end, $start];
                return [$start, $end];
            default:
                return ['', ''];
        }
    }

    private function placed_sql()
    {
        $list = "'" . implode("','", self::NOT_PLACED) . "'";
        return "COALESCE(o.status, '') NOT IN ($list)";
    }

    private function cached($key, callable $build)
    {
        $key = 'cstore_bs_' . md5($key);
        $hit = get_transient($key);
        if (is_array($hit)) return $hit;
        $value = $build();
        set_transient($key, $value, self::CACHE_TTL);
        return $value;
    }

    public function get_bestseller_ids($request)
    {
        $period = sanitize_key((string) ($request['period'] ?? 'all_time'));
        if (!in_array($period, self::PERIODS, true)) $period = 'all_time';
        [$start, $end] = $this->period_range($period, $request['start_date'] ?? '', $request['end_date'] ?? '');
        $category = sanitize_title((string) ($request['category'] ?? ''));
        $limit = $this->limit($request);

        $ids = $this->cached("best|$start|$end|$category|$limit", function () use ($start, $end, $category, $limit) {
            global $wpdb;
            $orders = $wpdb->prefix . 'cstore_orders';
            $items = $wpdb->prefix . 'cstore_order_items';

            $join = "INNER JOIN {$wpdb->posts} p ON p.ID = oi.product_id AND p.post_status = 'publish'";
            $where = "WHERE oi.product_id > 0 AND " . $this->placed_sql();
            $params = [];

            if ($category !== '') {
                $join .= " INNER JOIN {$wpdb->term_relationships} tr ON tr.object_id = oi.product_id
                    INNER JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id AND tt.taxonomy = 'product_cat'
                    INNER JOIN {$wpdb->terms} t ON t.term_id = tt.term_id AND t.slug = %s";
                $params[] = $category;
            }
            if ($start !== '') {
                $where .= " AND o.created_at >= %s";
                $params[] = "$start 00:00:00";
            }
            if ($end !== '') {
                $where .= " AND o.created_at <= %s";
                $params[] = "$end 23:59:59";
            }
            $params[] = $limit;

            $sql = "SELECT oi.product_id, SUM(oi.quantity) AS units, COUNT(DISTINCT oi.order_id) AS orders_count
                FROM {$items} oi
                INNER JOIN {$orders} o ON o.id = oi.order_id
                {$join}
                {$where}
                GROUP BY oi.product_id
                ORDER BY units DESC, orders_count DESC, oi.product_id ASC
                LIMIT %d";

            return array_map('intval', $wpdb->get_col($wpdb->prepare($sql, $params)));
        });

        return rest_ensure_response(['ids' => $ids, 'start_date' => $start, 'end_date' => $end]);
    }

    public function get_bought_together_ids($request)
    {
        $product_id = absint($request['product_id'] ?? 0);
        if (!$product_id) return new WP_Error('missing_product', 'product_id is required', ['status' => 400]);
        $limit = $this->limit($request, 6);

        $ids = $this->cached("together|$product_id|$limit", function () use ($product_id, $limit) {
            global $wpdb;
            $orders = $wpdb->prefix . 'cstore_orders';
            $items = $wpdb->prefix . 'cstore_order_items';

            $sql = "SELECT other.product_id, COUNT(DISTINCT other.order_id) AS shared
                FROM {$items} mine
                INNER JOIN {$orders} o ON o.id = mine.order_id
                INNER JOIN {$items} other ON other.order_id = mine.order_id AND other.product_id <> mine.product_id
                INNER JOIN {$wpdb->posts} p ON p.ID = other.product_id AND p.post_status = 'publish'
                WHERE mine.product_id = %d AND other.product_id > 0 AND " . $this->placed_sql() . "
                GROUP BY other.product_id
                ORDER BY shared DESC, SUM(other.quantity) DESC, other.product_id ASC
                LIMIT %d";

            return array_map('intval', $wpdb->get_col($wpdb->prepare($sql, $product_id, $limit)));
        });

        return rest_ensure_response(['ids' => $ids]);
    }
}
