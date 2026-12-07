<?php

namespace ComboStore\Classes;

if (!defined('ABSPATH')) exit();

use WP_Error;
use Exception;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;

/**
 * The Accounting overview (dashboard /dashboard/accounting-overview): what
 * went out on purchases and expenses, what is still owed, and - for users who
 * may see the store's sales figures - the income it is set against.
 *
 * Money rules:
 *  - purchases follow ComboStoreSuppliers: value = total_amount, 0 when the
 *    status is void (cancelled / refunded / failed); paid = the whole total
 *    when payment_status is "paid", else the advance (capped); due = value - paid;
 *  - expenses have no status: value = total_amount, 0 when payment_status is
 *    failed / refunded; paid = the total when payment_status is "paid", else 0;
 *  - income = completed orders' total_amount (as the store overview counts it).
 * Everything goes by created_at.
 *
 * POST with a Bearer JWT; administrators and store managers (custom roles
 * act as store managers through the Roles & Permissions gate, capability
 * cstore_view_accounts_overview).
 */
class ComboStoreAccounting
{
    const STAFF_ROLES = ['administrator', 'store_manager'];
    const EXPENSE_VOID = ['failed', 'refunded'];

    /* Holders of any of these see income and net (the store overview's rule). */
    const INCOME_CAPS = ['cstore_view_activity', 'cstore_view_stocks', 'cstore_view_stocks_history', 'cstore_view_top_customers', 'cstore_view_top_selling_products'];

    public function __construct()
    {
        add_action('rest_api_init', array($this, 'register_routes'));
    }

    public function register_routes()
    {
        register_rest_route('combo-store/v2', '/get_accounting_stats', array(
            'methods'  => 'POST',
            'callback' => array($this, 'get_accounting_stats'),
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

        if (!$user || !array_intersect(self::STAFF_ROLES, (array) $user->roles)) {
            return new WP_Error('forbidden', 'You are not allowed to view accounting data', array('status' => 403));
        }
        return $user;
    }

    private function in_list(array $values)
    {
        return "'" . implode("','", array_map('esc_sql', $values)) . "'";
    }

    private function respond($data)
    {
        die(wp_json_encode($data));
    }

    /**
     * Body: from_date, to_date (yyyy-mm-dd; both empty = all time),
     * kind (purchases | expenses, empty = both), payment (paid | unpaid, empty = any),
     * supplier_id (user id, "none", empty = all; purchases only),
     * category (expense category, "none" = uncategorised; expenses only).
     */
    public function get_accounting_stats($request)
    {
        $auth = $this->auth($request);
        if (is_wp_error($auth)) return $auth;

        global $wpdb;
        $body = json_decode($request->get_body(), true);
        if (!is_array($body)) $body = [];

        $P = $wpdb->prefix . 'cstore_purchases';
        $E = $wpdb->prefix . 'cstore_expenses';
        $O = $wpdb->prefix . 'cstore_orders';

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

        $kind    = in_array($body['kind'] ?? '', ['purchases', 'expenses'], true) ? $body['kind'] : '';
        $payment = in_array($body['payment'] ?? '', ['paid', 'unpaid'], true) ? $body['payment'] : '';
        $supplier_raw = (string) ($body['supplier_id'] ?? '');
        $category_raw = sanitize_text_field((string) ($body['category'] ?? ''));

        $with_purchases = $kind !== 'expenses';
        $with_expenses  = $kind !== 'purchases';
        $show_income    = in_array('administrator', (array) $auth->roles, true)
            || (bool) array_filter(self::INCOME_CAPS, array($auth, 'has_cap'));

        /* Money expressions. */
        $pvoid = $this->in_list(ComboStoreSuppliers::VOID_STATUSES);
        $p_value = "(CASE WHEN COALESCE(p.status,'') IN ($pvoid) THEN 0 ELSE COALESCE(p.total_amount,0) END)";
        $p_paid  = "(CASE WHEN COALESCE(p.status,'') IN ($pvoid) THEN 0
                          WHEN p.payment_status = 'paid' THEN COALESCE(p.total_amount,0)
                          ELSE LEAST(GREATEST(COALESCE(p.advance_payment,0),0), COALESCE(p.total_amount,0)) END)";
        $p_due   = "GREATEST($p_value - $p_paid, 0)";

        $evoid = $this->in_list(self::EXPENSE_VOID);
        $e_value = "(CASE WHEN COALESCE(e.payment_status,'') IN ($evoid) THEN 0 ELSE COALESCE(e.total_amount,0) END)";
        $e_paid  = "(CASE WHEN e.payment_status = 'paid' THEN $e_value ELSE 0 END)";
        $e_due   = "($e_value - $e_paid)";

        /* Filters. */
        $p_where = '1=1' . $range('p.created_at');
        if ($supplier_raw === 'none') $p_where .= ' AND COALESCE(p.supplier_id,0) = 0';
        elseif (absint($supplier_raw)) $p_where .= ' AND p.supplier_id = ' . absint($supplier_raw);
        if ($payment === 'paid')   $p_where .= " AND $p_value > 0 AND $p_due = 0";
        if ($payment === 'unpaid') $p_where .= " AND $p_due > 0";

        $e_where = '1=1' . $range('e.created_at');
        if ($category_raw === 'none') $e_where .= " AND COALESCE(e.category,'') = ''";
        elseif ($category_raw !== '') $e_where .= " AND e.category = '" . esc_sql($category_raw) . "'";
        if ($payment === 'paid')   $e_where .= " AND e.payment_status = 'paid'";
        if ($payment === 'unpaid') $e_where .= " AND $e_due > 0";

        /* A supplier filter narrows to purchases, a category to expenses. */
        if ($supplier_raw !== '' && $category_raw === '') $with_expenses = false;
        if ($category_raw !== '' && $supplier_raw === '') $with_purchases = false;

        $zero = ['count' => 0, 'value' => 0.0, 'paid' => 0.0, 'due' => 0.0];
        $sum = function ($row) {
            return [
                'count' => (int) ($row['n'] ?? 0),
                'value' => round((float) ($row['value'] ?? 0), 2),
                'paid'  => round((float) ($row['paid'] ?? 0), 2),
                'due'   => round((float) ($row['due'] ?? 0), 2),
            ];
        };

        $purchases = $with_purchases ? $sum($wpdb->get_row(
            "SELECT COUNT(*) n, SUM($p_value) value, SUM($p_paid) paid, SUM($p_due) due FROM $P p WHERE $p_where", ARRAY_A
        )) : $zero;
        $expenses = $with_expenses ? $sum($wpdb->get_row(
            "SELECT COUNT(*) n, SUM($e_value) value, SUM($e_paid) paid, SUM($e_due) due FROM $E e WHERE $e_where", ARRAY_A
        )) : $zero;

        $income = null; $income_orders = 0;
        if ($show_income) {
            $row = $wpdb->get_row(
                "SELECT COUNT(*) n, SUM(o.total_amount) total FROM $O o WHERE o.status = 'completed'" . $range('o.created_at'), ARRAY_A
            );
            $income = round((float) ($row['total'] ?? 0), 2);
            $income_orders = (int) ($row['n'] ?? 0);
        }

        /* Owed now, whatever the range (the other filters still apply). */
        $p_open_where = preg_replace('/ AND p\.created_at [<>]= \'[^\']+\'/', '', $p_where);
        $e_open_where = preg_replace('/ AND e\.created_at [<>]= \'[^\']+\'/', '', $e_where);
        $payable_now = 0.0;
        if ($with_purchases) $payable_now += (float) $wpdb->get_var("SELECT SUM($p_due) FROM $P p WHERE $p_open_where");
        if ($with_expenses)  $payable_now += (float) $wpdb->get_var("SELECT SUM($e_due) FROM $E e WHERE $e_open_where");

        /* Per bucket: days, or months over long ranges. */
        $starts = [];
        if ($with_purchases) $starts[] = $wpdb->get_var("SELECT MIN(p.created_at) FROM $P p");
        if ($with_expenses)  $starts[] = $wpdb->get_var("SELECT MIN(e.created_at) FROM $E e");
        if ($show_income)    $starts[] = $wpdb->get_var("SELECT MIN(o.created_at) FROM $O o WHERE o.status = 'completed'");
        $starts = array_filter($starts);
        $span_start = $from_date ?: ($starts ? substr(min($starts), 0, 10) : '');
        $span_end   = $to_date ?: current_time('Y-m-d');
        $series = []; $monthly = false;
        if ($span_start) {
            $days = (int) floor((strtotime($span_end) - strtotime($span_start)) / DAY_IN_SECONDS) + 1;
            $monthly = $days > 92;
            $fmt = $monthly ? '%Y-%m' : '%Y-%m-%d';
            $pm = $with_purchases ? array_column($wpdb->get_results("SELECT DATE_FORMAT(p.created_at, '$fmt') b, SUM($p_value) v FROM $P p WHERE $p_where GROUP BY b", ARRAY_A), 'v', 'b') : [];
            $em = $with_expenses ? array_column($wpdb->get_results("SELECT DATE_FORMAT(e.created_at, '$fmt') b, SUM($e_value) v FROM $E e WHERE $e_where GROUP BY b", ARRAY_A), 'v', 'b') : [];
            $im = $show_income ? array_column($wpdb->get_results("SELECT DATE_FORMAT(o.created_at, '$fmt') b, SUM(o.total_amount) v FROM $O o WHERE o.status = 'completed'" . $range('o.created_at') . " GROUP BY b", ARRAY_A), 'v', 'b') : [];

            $cursor = strtotime($monthly ? substr($span_start, 0, 7) . '-01' : $span_start);
            $end = strtotime($span_end);
            for ($i = 0; $cursor <= $end && $i < 400; $i++) {
                $key = $monthly ? date('Y-m', $cursor) : date('Y-m-d', $cursor);
                $point = ['date' => $key, 'purchases' => round((float) ($pm[$key] ?? 0), 2), 'expenses' => round((float) ($em[$key] ?? 0), 2)];
                if ($show_income) $point['income'] = round((float) ($im[$key] ?? 0), 2);
                $series[] = $point;
                $cursor = strtotime($monthly ? '+1 month' : '+1 day', $cursor);
            }
        }

        /* Expenses by category. */
        $by_category = $with_expenses ? $wpdb->get_results(
            "SELECT COALESCE(NULLIF(e.category,''), '') category, COUNT(*) n, SUM($e_value) value, SUM($e_due) due
             FROM $E e WHERE $e_where GROUP BY 1 ORDER BY value DESC LIMIT 8", ARRAY_A
        ) : [];
        foreach ($by_category as &$c) { $c = ['category' => $c['category'], 'count' => (int) $c['n'], 'value' => round((float) $c['value'], 2), 'due' => round((float) $c['due'], 2)]; }
        unset($c);

        /* Top suppliers by value bought. */
        $top_suppliers = [];
        if ($with_purchases) {
            $rows = $wpdb->get_results(
                "SELECT COALESCE(p.supplier_id,0) id, COUNT(*) n, SUM($p_value) value, SUM($p_paid) paid, SUM($p_due) due, MAX(p.billing_name) billing_name
                 FROM $P p WHERE $p_where GROUP BY 1 ORDER BY value DESC LIMIT 10", ARRAY_A
            );
            foreach ($rows as $r) {
                $id = (int) $r['id'];
                $u = $id ? get_user_by('id', $id) : null;
                $company = $u ? (string) get_user_meta($u->ID, 'cstore_supplier_company', true) : '';
                $top_suppliers[] = [
                    'id'      => $id,
                    'name'    => $u ? $u->display_name : ($r['billing_name'] ?: ($id ? '#' . $id : '')),
                    'deleted' => $id && !$u,
                    'company' => $company,
                    'avatar'  => $u ? get_avatar_url($u->user_email, ['size' => 64]) : '',
                    'count'   => (int) $r['n'],
                    'value'   => round((float) $r['value'], 2),
                    'paid'    => round((float) $r['paid'], 2),
                    'due'     => round((float) $r['due'], 2),
                ];
            }
        }

        /* Purchases by status, spending by payment method. */
        $purchase_statuses = $with_purchases ? $wpdb->get_results(
            "SELECT COALESCE(NULLIF(p.status,''), 'pending') status, COUNT(*) n, SUM(p.total_amount) total FROM $P p WHERE $p_where GROUP BY 1 ORDER BY n DESC", ARRAY_A
        ) : [];
        foreach ($purchase_statuses as &$s) { $s = ['status' => $s['status'], 'count' => (int) $s['n'], 'total' => round((float) $s['total'], 2)]; }
        unset($s);

        $methods = [];
        if ($with_purchases) foreach ($wpdb->get_results("SELECT LOWER(COALESCE(NULLIF(p.payment_method,''),'')) m, SUM($p_paid) v FROM $P p WHERE $p_where GROUP BY 1", ARRAY_A) as $r) $methods[$r['m']] = ($methods[$r['m']] ?? 0) + (float) $r['v'];
        if ($with_expenses) foreach ($wpdb->get_results("SELECT LOWER(COALESCE(NULLIF(e.payment_method,''),'')) m, SUM($e_paid) v FROM $E e WHERE $e_where GROUP BY 1", ARRAY_A) as $r) $methods[$r['m']] = ($methods[$r['m']] ?? 0) + (float) $r['v'];
        arsort($methods);
        $by_method = [];
        foreach ($methods as $m => $v) if ($v > 0) $by_method[] = ['method' => $m, 'paid' => round($v, 2)];

        /* Latest entries and the biggest open balances, both kinds together. */
        $union = [];
        if ($with_purchases) $union[] = "SELECT 'purchase' kind, p.id, COALESCE(p.supplier_id,0) party_id, p.billing_name label, p.status, p.payment_status,
                                                $p_value value, $p_due due, p.created_at FROM $P p WHERE %WHERE_P%";
        if ($with_expenses)  $union[] = "SELECT 'expense' kind, e.id, 0 party_id, COALESCE(NULLIF(e.title,''), e.category) label, '' status, e.payment_status,
                                                $e_value value, $e_due due, e.created_at FROM $E e WHERE %WHERE_E%";
        $recent = []; $outstanding = [];
        if ($union) {
            $u = implode(' UNION ALL ', $union);
            $recent = $wpdb->get_results(str_replace(['%WHERE_P%', '%WHERE_E%'], [$p_where, $e_where], "SELECT * FROM ($u) x ORDER BY x.created_at DESC, x.id DESC LIMIT 8"), ARRAY_A);
            $outstanding = $wpdb->get_results(str_replace(['%WHERE_P%', '%WHERE_E%'], [$p_open_where, $e_open_where], "SELECT * FROM ($u) x WHERE x.due > 0 ORDER BY x.due DESC LIMIT 5"), ARRAY_A);
        }
        $names = [];
        $label = function (&$rows) use (&$names) {
            foreach ($rows as &$r) {
                $pid = (int) $r['party_id'];
                if ($r['kind'] === 'purchase' && $pid) {
                    if (!isset($names[$pid])) { $u = get_user_by('id', $pid); $names[$pid] = $u ? $u->display_name : ''; }
                    if ($names[$pid] !== '') $r['label'] = $names[$pid];
                }
                $r['value'] = round((float) $r['value'], 2);
                $r['due'] = round((float) $r['due'], 2);
            }
        };
        $label($recent);
        $label($outstanding);

        /* Filter options. */
        $suppliers = [];
        foreach ($wpdb->get_results("SELECT supplier_id sid, MAX(billing_name) bn FROM $P WHERE supplier_id > 0 GROUP BY supplier_id", ARRAY_A) as $srow) {
            $sid = (int) $srow['sid'];
            $u = get_user_by('id', (int) $sid);
            $suppliers[] = ['id' => $sid, 'name' => $u ? $u->display_name : ($srow['bn'] ?: '#' . $sid)];
        }
        usort($suppliers, function ($a, $b) { return strcasecmp($a['name'], $b['name']); });
        $categories = $wpdb->get_col("SELECT DISTINCT category FROM $E WHERE category <> '' ORDER BY category LIMIT 200");

        $spend = round($purchases['value'] + $expenses['value'], 2);
        $cash_out = round($purchases['paid'] + $expenses['paid'], 2);

        $this->respond([
            'status'      => 'success',
            'from_date'   => $from_date,
            'to_date'     => $to_date,
            'show_income' => $show_income,
            'income'      => $income,
            'income_orders' => $income_orders,
            'purchases'   => $purchases,
            'expenses'    => $expenses,
            'spend'       => $spend,
            'cash_out'    => $cash_out,
            'due'         => round($purchases['due'] + $expenses['due'], 2),
            'payable_now' => round($payable_now, 2),
            /* Income less everything spent in range (paid or not). */
            'net'         => $show_income ? round($income - $spend, 2) : null,
            'series_unit' => $monthly ? 'month' : 'day',
            'series'      => $series,
            'by_category' => $by_category,
            'top_suppliers' => $top_suppliers,
            'purchase_statuses' => $purchase_statuses,
            'by_method'   => $by_method,
            'recent'      => $recent ?: [],
            'outstanding' => $outstanding ?: [],
            'suppliers'   => $suppliers,
            'categories'  => array_values($categories),
        ]);
    }
}
