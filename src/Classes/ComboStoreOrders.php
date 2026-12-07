<?php

namespace ComboStore\Classes;

use Error;
use ComboStore\Classes\ComboStoreProduct;
use ComboStore\Classes\ComboStoreObjectMeta;
use ComboStore\Classes\ComboStoreSubscriptions;
use ComboStore\Classes\ComboStoreRegister;
use ComboStore\Classes\ComboStoreDeliveries;
use ComboStore\Classes\ComboStoreLicenses;
use DateTime;

if (!defined('ABSPATH')) exit;  // if direct access


class ComboStoreOrders
{
    public $object_name = "";


    public function __construct() {}

    /**
     * The store currency code saved in Settings > Store Details
     * (combo_store_settings currency.code), or BDT when none is saved - the
     * same default the storefront applies.
     */
    public static function store_currency_code()
    {
        $settings = get_option('combo_store_settings', []);
        if (is_array($settings) && isset($settings['settings']) && is_array($settings['settings'])) {
            $settings = $settings['settings'];
        }
        $code = is_array($settings) && isset($settings['currency']['code']) ? strtoupper(trim((string) $settings['currency']['code'])) : '';
        return preg_match('/^[A-Z]{3}$/', $code) ? $code : 'BDT';
    }

    /**
     * $context is what the server knows about the request, never the body:
     * customer_ip => { ip, country, source, user_agent, recorded_at }, saved
     * under meta.customer_ip. Any customer_ip in $params['meta'] is dropped.
     */
    function create_order($params, $context = [])
    {



        $user_id         = isset($params['userid']) ? intval($params['userid']) : 0;




        $order_note          = isset($params['order_note']) ? sanitize_text_field($params['order_note']) : '';
        $status          = isset($params['status']) ? sanitize_text_field($params['status']) : 'pending';
        $currency        = !empty($params['currency']) ? strtoupper(sanitize_text_field($params['currency'])) : self::store_currency_code();
        $total_amount    = isset($params['total_amount']) ? floatval($params['total_amount']) : 0.00;
        $subtotal_amount = isset($params['subtotal_amount']) ? floatval($params['subtotal_amount']) : 0.00;
        $discount_amount = isset($params['discount_amount']) ? floatval($params['discount_amount']) : 0.00;
        $tax_amount      = isset($params['tax_amount']) ? floatval($params['tax_amount']) : 0.00;
        $shipping_amount = isset($params['shipping_amount']) ? floatval($params['shipping_amount']) : 0.00;
        $advance_payment = isset($params['advance_payment']) ? floatval($params['advance_payment']) : 0.00;
        $advance_payment_note = isset($params['advance_payment_note']) ? sanitize_text_field($params['advance_payment_note']) : '';
        $trade_price = isset($params['trade_price']) ? floatval($params['trade_price']) : 0.00;
        $gross_profit = isset($params['gross_profit']) ? floatval($params['gross_profit']) : 0.00;
        $net_profit = isset($params['net_profit']) ? floatval($params['net_profit']) : 0.00;

        $payment_method  = isset($params['payment_method']) ? sanitize_text_field($params['payment_method']) : '';
        $payment_status  = isset($params['payment_status']) ? sanitize_text_field($params['payment_status']) : 'unpaid';
        $transaction_id  = isset($params['transaction_id']) ? sanitize_text_field($params['transaction_id']) : '';
        $shipping_method = isset($params['shipping_method']) ? sanitize_text_field($params['shipping_method']) : '';

        $subscription = isset($params['subscription']) ? stripslashes_deep($params['subscription']) : [];

        $billing_name    = isset($params['billing_name']) ? sanitize_text_field($params['billing_name']) : '';
        $billing_address    = isset($params['billing_address']) ? sanitize_text_field($params['billing_address']) : '';
        $billing_phone    = isset($params['billing_phone']) ? sanitize_text_field($params['billing_phone']) : '';
        $billing_country    = isset($params['billing_country']) ? sanitize_text_field($params['billing_country']) : '';
        $billing_city    = isset($params['billing_city']) ? sanitize_text_field($params['billing_city']) : '';
        $billing_email    = isset($params['billing_email']) ? sanitize_email($params['billing_email']) : '';

        $shipping_name    = isset($params['shipping_name']) ? sanitize_text_field($params['shipping_name']) : '';
        $shipping_phone    = isset($params['shipping_phone']) ? sanitize_text_field($params['shipping_phone']) : '';
        $shipping_address    = isset($params['shipping_address']) ? sanitize_text_field($params['shipping_address']) : '';
        $shipping_country    = isset($params['shipping_country']) ? sanitize_text_field($params['shipping_country']) : '';
        $shipping_city    = isset($params['shipping_city']) ? sanitize_text_field($params['shipping_city']) : '';
        $shipping_email    = isset($params['shipping_email']) ? sanitize_email($params['shipping_email']) : '';

        $subscription_enable    = isset($subscription['enable']) ? sanitize_text_field($subscription['enable']) : '';
        $subscription_interval    = isset($subscription['interval']) ? sanitize_text_field($subscription['interval']) : '';
        $subscription_interval_count    = isset($subscription['interval_count']) ? sanitize_text_field($subscription['interval_count']) : '';


        $cartItems = isset($params['cartItems']) ? stripslashes_deep($params['cartItems']) : [];
        $delivery_location = isset($params['delivery_location']) ? stripslashes_deep($params['delivery_location']) : [];
        $assign_to      = isset($params['assign_to']) ? stripslashes_deep($params['assign_to']) : [];
        $meta      = $this->order_meta_array(isset($params['meta']) ? stripslashes_deep($params['meta']) : []);
        unset($meta['customer_ip'], $meta['phone_fraud'], $meta['shipping_check']);
        if (!empty($context['customer_ip']) && is_array($context['customer_ip'])) {
            $meta['customer_ip'] = $context['customer_ip'];
        }
        /* How the server re-priced shipping at checkout (ComboStoreRest::reprice_order_shipping). */
        if (!empty($context['shipping_check']) && is_array($context['shipping_check'])) {
            $meta['shipping_check'] = $context['shipping_check'];
        }
        /* The billing phone's delivery history at order time (ComboStoreRest::order_phone_fraud). */
        if (!empty($context['phone_fraud']) && is_array($context['phone_fraud'])) {
            $meta['phone_fraud'] = $context['phone_fraud'];
        }
        /* The site the shopper came from (storefront lib/orderReferrer.js): browser-supplied, so cleaned. */
        if (array_key_exists('referrer', $meta)) {
            $referrer = $this->sanitize_order_referrer($meta['referrer']);
            if ($referrer) $meta['referrer'] = $referrer;
            else unset($meta['referrer']);
        }
        /* The column held the raw array before (saved as "Array"); JSON now, NULL when empty. */
        $meta = $meta ? wp_json_encode($meta) : null;
        $scheduled_at = isset($params['scheduled_at']) ? sanitize_text_field($params['scheduled_at']) : null;



        /* Times are stored in the site's timezone: current_time('mysql'). Wrapping it in get_date_from_gmt() shifted it a second time (+6h on Asia/Dhaka). */


        if (empty($user_id)) {



            $guestUserData = $this->check_user_by('email', $billing_email);



            if (isset($guestUserData['id'])) {
                $user_id = isset($guestUserData['id']) ? $guestUserData['id'] : '';
            } else {

                $ComboStoreRegister = new ComboStoreRegister();
                $newUserResp = $ComboStoreRegister->create_user(['email' => $billing_email, 'password' => '', 'role' => 'customer', 'mobile' => $billing_phone]);


                $newUserResp = json_decode($newUserResp);
                $user_id = isset($newUserResp->user_id) ? $newUserResp->user_id : '';
            }
        }








        global $wpdb;
        $prefix = $wpdb->prefix;
        $table = $prefix . 'cstore_orders';

        $response = [];

        $data = array(
            'userid'         => $user_id,
            'status'          => $status,
            'currency'        => $currency,
            'total_amount'    => $total_amount,
            'subtotal_amount' => $subtotal_amount,
            'discount_amount' => $discount_amount,
            'tax_amount'      => $tax_amount,
            'shipping_amount' => $shipping_amount,
            'advance_payment' => $advance_payment,
            'trade_price' => $trade_price,
            'gross_profit' => $gross_profit,
            'net_profit' => $net_profit,
            'payment_method'  => $payment_method,
            'payment_status'  => $payment_status,
            'transaction_id'  => $transaction_id,
            'shipping_method' => $shipping_method,

            'billing_name'    => $billing_name,
            'billing_email'   => $billing_email,
            'billing_phone'   => $billing_phone,
            'billing_address' => $billing_address,
            'billing_city'    => $billing_city,
            'billing_country' => $billing_country,

            'shipping_name'   => $shipping_name,
            'shipping_phone'  => $shipping_phone,
            'shipping_address' => $shipping_address,
            'shipping_city'   => $shipping_city,
            'shipping_country' => $shipping_country,
            'assign_to' => $assign_to ? wp_json_encode($assign_to) : null, // JSON, as update_order saves it
            'meta'    => $meta,
            'scheduled_at'    => $scheduled_at,
            'created_at'      => current_time('mysql'),
            'updated_at'      => current_time('mysql')
        );

        $format = array(
            '%d',   // user_id
            '%s',   // status
            '%s',   // currency
            '%f',   // total_amount
            '%f',   // subtotal_amount
            '%f',   // discount_amount
            '%f',   // tax_amount
            '%f',   // shipping_amount
            '%f',   // advance_payment
            '%f',   // trade_price
            '%f',   // gross_profit
            '%f',   // net_profit
            '%s',   // payment_method
            '%s',   // payment_status
            '%s',   // transaction_id
            '%s',   // shipping_method
            '%s',   // billing_name
            '%s',   // billing_email
            '%s',   // billing_phone
            '%s',   // billing_address
            '%s',   // billing_city
            '%s',   // billing_country
            '%s',   // shipping_name
            '%s',   // shipping_phone
            '%s',   // shipping_address
            '%s',   // shipping_city
            '%s',   // shipping_country
            '%s',   // assign_to
            '%s',   // meta
            '%s',   // scheduled_at
            '%s',   // created_at
            '%s'    // updated_at
        );

        $wpdb->insert($table, $data, $format);
        $order_id = $wpdb->insert_id; // Get inserted order_id


        $ComboStoreObjectMeta = new ComboStoreObjectMeta();

        if ($delivery_location) {
            $ComboStoreObjectMeta->update_meta('orders', $order_id, "delivery_location", $delivery_location);
        }

        if (!empty($order_note)) {
            $this->add_order_note([
                'order_id' => $order_id,
                'note' => $order_note,
                'author_email' => $billing_email,
                'author' => $billing_name,

            ]);
        }


        // Current date (Y-m-d, you can change format)
        $current_datetime = gmdate("Y-m-d H:i:s");

        // Combine string + date
        $combined = $order_id . $current_datetime;

        // Generate hash (MD5 example)
        $order_id_hash = md5($combined);


        if ($order_id_hash) {
            $ComboStoreObjectMeta->update_meta('orders', $order_id, "order_id_hash", $order_id_hash);
        }
        if ($advance_payment_note) {
            $ComboStoreObjectMeta->update_meta('orders', $order_id, "advance_payment_note", $advance_payment_note);
        }



        /*
            Subscriptions are per product now: a line bought with "Subscribe"
            becomes a subscription when the order is paid or completed (see
            fulfil_order / ComboStoreSubscriptions::generate_order_subscriptions).
            The old whole-order subscription that was created here - with a
            next billing date counted from a hard-coded 2025-09-13 - is gone;
            a `subscription` param from an old checkout is ignored.
        */


        $userData = get_user_by("ID", $user_id);

        $action_prams = array_merge(
            $data,
            [
                "cartItems" => $cartItems,
                "order_id" => $order_id,
                "email" => isset($userData->user_email) ? $userData->user_email : '',
                "name" => isset($userData->display_name) ? $userData->display_name : '',
                /* The checkout's affiliate referral, credited by ComboStoreAffiliates. */
                "affiliate_ref" => isset($params['affiliate_ref']) ? sanitize_text_field($params['affiliate_ref']) : '',
                "affiliate_click_id" => isset($params['affiliate_click_id']) ? absint($params['affiliate_click_id']) : 0,
                /* The checkout's "updates on WhatsApp" box, recorded as consent by ComboStoreMarketing. */
                "whatsapp_optin" => !empty($params['whatsapp_optin']),
            ],
        );


        if ($wpdb->last_error) {
            $response['errors'] = true;
            do_action("combo_store_order_create_failed", $action_prams);
        } else {



            $prams = [
                "order_id" => $order_id,
                "cartItems" => $cartItems,
            ];

            $this->insert_order_items($prams);

            /* An order placed as completed or already paid (e.g. a dashboard order)
               gets its license keys and subscriptions now; otherwise update_order /
               the payment gateway does it when it is completed or paid. */
            $fulfilled = $this->fulfil_order($order_id);

            $response['success'] = true;
            $response['order_id'] = $order_id;
            $response['order_hash'] = $order_id_hash;
            $response['licenses'] = $fulfilled['licenses'];
            $response['subscriptions'] = $fulfilled['subscriptions'];

            do_action("combo_store_order_created", $action_prams);
        }






        return $response;
    }





    function get_order($order_id)
    {

        $response = [];

        global $wpdb;
        $table = $wpdb->prefix . "cstore_orders";
        $ComboStoreDeliveries = new ComboStoreDeliveries();

        $orderRow = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT * FROM $table WHERE id = %d",
                $order_id
            ),
            ARRAY_A
        );

        $order_items = $this->get_order_items($order_id);
        $delivery_data = $ComboStoreDeliveries->get_delivery($order_id);

        $orderRow['order_items'] = $order_items;
        $orderRow['delivery'] = $delivery_data;

        $ComboStoreObjectMeta = new ComboStoreObjectMeta();

        $orderRow['delivery_location'] = $ComboStoreObjectMeta->get_meta('orders', $order_id, "delivery_location");
        $orderRow['advance_payment_note'] = $ComboStoreObjectMeta->get_meta('orders', $order_id, "advance_payment_note");
        $orderRow['coupons'] = $ComboStoreObjectMeta->get_meta('orders', $order_id, "coupons");


        return $orderRow;
    }
    /**
     * The Orders search (`keyword`) as a prepared WHERE condition on the
     * orders table (unqualified columns), or '' for an empty search. Also
     * used by get_deliveries to find a delivery by its order.
     *
     * Matches the customer's IP (meta.customer_ip.ip, whole or its start,
     * e.g. "41.63."), the order number ("87" or "#87"), the billing/shipping
     * name, phone, email, address or city, phones digits-only, and the
     * customer's account (ComboStoreUserSearch: login, email, profile names,
     * phones and addresses).
     */
    public static function keyword_where($keyword)
    {
        global $wpdb;

        $keyword = trim(sanitize_text_field((string) $keyword));
        if ($keyword === '') return '';
        $keyword = substr($keyword, 0, 100);

        $like     = '%' . $wpdb->esc_like($keyword) . '%';
        $ip_start = $wpdb->esc_like($keyword) . '%';

        /* JSON_VALID first: older rows hold "Array" or "null" in meta. */
        $or = [
            $wpdb->prepare("(CASE WHEN JSON_VALID(meta) THEN JSON_UNQUOTE(JSON_EXTRACT(meta, '$.customer_ip.ip')) END) LIKE %s", $ip_start),
        ];
        foreach (['billing_name', 'billing_phone', 'billing_email', 'billing_address', 'billing_city', 'shipping_name', 'shipping_phone', 'shipping_address', 'shipping_city'] as $col) {
            $or[] = $wpdb->prepare("$col LIKE %s", $like);
        }

        /*
            Phones are typed and stored in many shapes (+880 1712-345678,
            01712345678), so compare digits only. A long number keeps its
            last 10 digits, which ignores the country code / leading 0.
        */
        $digits = preg_replace('/\D+/', '', $keyword);
        if (strlen($digits) >= 4 && preg_match('/^[\d\s()+\-.]+$/', $keyword)) {
            if (strlen($digits) >= 11) {
                $digits = substr($digits, -10);
            }
            $digits_like = '%' . $wpdb->esc_like($digits) . '%';
            foreach (['billing_phone', 'shipping_phone'] as $col) {
                $or[] = $wpdb->prepare("REPLACE(REPLACE(REPLACE(REPLACE(REPLACE($col,' ',''),'-',''),'+',''),'(',''),')','') LIKE %s", $digits_like);
            }
        }

        /* The customer's account, as on the Customers and Users search. */
        $user_where = ComboStoreUserSearch::where_clause($keyword);
        if ($user_where !== '') {
            $or[] = "(userid > 0 AND userid IN (SELECT ID FROM {$wpdb->users} WHERE $user_where))";
        }

        if (preg_match('/^#?(\d+)$/', $keyword, $m)) {
            $or[] = $wpdb->prepare("id = %d", (int) $m[1]);
        }

        return '(' . implode(' OR ', $or) . ')';
    }

    function get_orders($prams)
    {



        $responses = [];

        $user_role     = isset($prams['user_role']) ? ($prams['user_role']) : '';
        $user_id     = isset($prams['user_id']) ? ($prams['user_id']) : '';
        $object     = isset($prams['object']) ? sanitize_email($prams['object']) : '';
        $page     = isset($prams['paged']) ? absint($prams['paged']) : 1;
        $per_page     = isset($prams['per_page']) ? absint($prams['per_page']) : 10;
        $order     = isset($prams['order']) ? sanitize_text_field($prams['order']) : "DESC";
        $status     = isset($prams['status']) ? sanitize_text_field($prams['status']) : "";
        $payment_method     = isset($prams['payment_method']) ? sanitize_text_field($prams['payment_method']) : "";
        $payment_status     = isset($prams['payment_status']) ? sanitize_text_field($prams['payment_status']) : "";
        /* The Orders screen sends the picked product as `product: { id, title }`;
           only `product_id` was read, so the product filter did nothing. */
        $product = isset($prams['product']) ? (array) $prams['product'] : [];
        $product_id = !empty($prams['product_id']) ? absint($prams['product_id']) : (isset($product['id']) ? absint($product['id']) : 0);
        $table_variations = $GLOBALS['wpdb']->prefix . 'cstore_products_variations';
        $customer     = isset($prams['customer']) ? ($prams['customer']) : [];

        $customer_id = isset($customer['id']) ? $customer['id'] : "";


        $from_date = isset($prams['from_date']) ? sanitize_text_field($prams['from_date']) : '';
        $to_date   = isset($prams['to_date']) ? sanitize_text_field($prams['to_date']) : '';





        $page = ($page == 0) ? 1 : $page;

        /* The list's search box (`keyword`): see keyword_where(). Already prepared. */
        $keyword_where  = self::keyword_where($prams['keyword'] ?? '');
        $keyword_params = [];


        global $wpdb;

        $prefix = $wpdb->prefix;

        $table_orders = $prefix . 'cstore_orders';
        $table_order_items = $prefix . 'cstore_order_items';
        $offset = ($page - 1) * $per_page;

        $last_day = gmdate("Y-m-d");
        $first_date = gmdate("Y-m-d", strtotime("7 days ago"));

        //$entries = $wpdb->get_results("SELECT * FROM $table_orders WHERE datetime BETWEEN '$first_date' AND '$last_day' ORDER BY id $order limit $offset, $per_page");

        if ($user_role === 'administrator') {
            $where   = [];
            $params  = [];

            if (!empty($status)) {
                $where[]  = "status = %s";
                $params[] = $status;
            } else {
                /* Trashed orders only show when the trash status is asked for. */
                $where[] = "(status IS NULL OR status <> 'trash')";
            }

            if (!empty($payment_method)) {
                $where[]  = "payment_method = %s";
                $params[] = $payment_method;
            }

            if (!empty($payment_status)) {
                $where[]  = "payment_status = %s";
                $params[] = $payment_status;
            }

            if (!empty($customer_id)) {
                $where[]  = "userid = %s";
                $params[] = $customer_id;
            }

            if ($keyword_where !== '') {
                $where[] = $keyword_where;
                $params  = array_merge($params, $keyword_params);
            }

            if ($from_date && $to_date) {
                $where[]  = "created_at BETWEEN %s AND %s";
                $params[] = $from_date . " 00:00:00";
                $params[] = $to_date . " 23:59:59";
            }


            if (!empty($product_id)) {
                /* The picked id may be a product or one of its variations (the
                   picker offers both). A line matches when it is that product
                   or variation, or a variation of that product - including
                   older lines that stored the variation id as product_id. */
                $where[] = "EXISTS (
                    SELECT 1 FROM {$table_order_items} oi
                    WHERE oi.order_id = {$table_orders}.id
                    AND (
                        oi.product_id = %d
                        OR oi.variation_id = %d
                        OR oi.variation_id IN (SELECT v.id FROM {$table_variations} v WHERE v.product_id = %d)
                        OR oi.product_id IN (SELECT v.id FROM {$table_variations} v WHERE v.product_id = %d)
                    )
                )";

                array_push($params, $product_id, $product_id, $product_id, $product_id);
            }

            $where_sql = '';

            if (!empty($where)) {
                $where_sql = "WHERE " . implode(' AND ', $where);
            }

            $allowed_order = ['ASC', 'DESC'];
            $order = strtoupper($order);

            if (!in_array($order, $allowed_order)) {
                $order = 'DESC';
            }

            $sql = "SELECT * FROM $table_orders
                    $where_sql
                    ORDER BY created_at $order
                    LIMIT %d, %d";

            $params[] = (int) $offset;
            $params[] = (int) $per_page;


            $query = $wpdb->prepare($sql, $params);

            $entries = $wpdb->get_results($query);




            $count_sql = "
                SELECT COUNT(*)
                FROM $table_orders
                $where_sql
                ORDER BY created_at $order
            ";
            /* The list's own values without its LIMIT pair. Only $status used to be
               passed, so any other filter (customer, payment, dates, product) was
               counted against the wrong values: a customer's orders were counted
               as the orders with no customer at all. */
            $filter_params = array_slice($params, 0, -2);




            $count_query = !empty($filter_params)
                ? $wpdb->prepare($count_sql, $filter_params)
                : $count_sql;



            $total = (int) $wpdb->get_var($count_query);




            //$total = count($entries);
        } else if ($user_role === 'store_manager') {


            $where   = [];
            $params  = [];

            if (!empty($status)) {
                $where[]  = "status = %s";
                $params[] = $status;
            } else {
                /* Trashed orders only show when the trash status is asked for. */
                $where[] = "(status IS NULL OR status <> 'trash')";
            }

            if (!empty($payment_method)) {
                $where[]  = "payment_method = %s";
                $params[] = $payment_method;
            }

            if (!empty($payment_status)) {
                $where[]  = "payment_status = %s";
                $params[] = $payment_status;
            }

            if (!empty($user_id)) {
                $where[] = "JSON_CONTAINS(assign_to, %s, '$')";
                $params[] = json_encode([
                    'id' => (int) $user_id,
                ]);
            }


            if (!empty($customer_id)) {
                $where[]  = "userid = %s";
                $params[] = $customer_id;
            }

            if ($keyword_where !== '') {
                $where[] = $keyword_where;
                $params  = array_merge($params, $keyword_params);
            }

            if ($from_date && $to_date) {
                $where[]  = "created_at BETWEEN %s AND %s";
                $params[] = $from_date . " 00:00:00";
                $params[] = $to_date . " 23:59:59";
            }


            if (!empty($product_id)) {
                /* The picked id may be a product or one of its variations (the
                   picker offers both). A line matches when it is that product
                   or variation, or a variation of that product - including
                   older lines that stored the variation id as product_id. */
                $where[] = "EXISTS (
                    SELECT 1 FROM {$table_order_items} oi
                    WHERE oi.order_id = {$table_orders}.id
                    AND (
                        oi.product_id = %d
                        OR oi.variation_id = %d
                        OR oi.variation_id IN (SELECT v.id FROM {$table_variations} v WHERE v.product_id = %d)
                        OR oi.product_id IN (SELECT v.id FROM {$table_variations} v WHERE v.product_id = %d)
                    )
                )";

                array_push($params, $product_id, $product_id, $product_id, $product_id);
            }

            $where_sql = '';

            if (!empty($where)) {
                $where_sql = "WHERE " . implode(' AND ', $where);
            }

            $allowed_order = ['ASC', 'DESC'];
            $order = strtoupper($order);

            if (!in_array($order, $allowed_order)) {
                $order = 'DESC';
            }

            $sql = "SELECT * FROM $table_orders
                    $where_sql
                    ORDER BY created_at $order
                    LIMIT %d, %d";

            $params[] = (int) $offset;
            $params[] = (int) $per_page;


            $query = $wpdb->prepare($sql, $params);

            $entries = $wpdb->get_results($query);


            $count_sql = "
                SELECT COUNT(*)
                FROM $table_orders
                $where_sql
                ORDER BY created_at $order
            ";
            /* The list's own values without its LIMIT pair. Only $status used to be
               passed, so any other filter (customer, payment, dates, product) was
               counted against the wrong values: a customer's orders were counted
               as the orders with no customer at all. */
            $filter_params = array_slice($params, 0, -2);



            $count_query = !empty($filter_params)
                ? $wpdb->prepare($count_sql, $filter_params)
                : $count_sql;



            $total = (int) $wpdb->get_var($count_query);
        } else if ($user_role === 'support_agent') {


            $where   = [];
            $params  = [];

            if (!empty($status)) {
                $where[]  = "status = %s";
                $params[] = $status;
            } else {
                /* Trashed orders only show when the trash status is asked for. */
                $where[] = "(status IS NULL OR status <> 'trash')";
            }

            if (!empty($payment_method)) {
                $where[]  = "payment_method = %s";
                $params[] = $payment_method;
            }

            if (!empty($payment_status)) {
                $where[]  = "payment_status = %s";
                $params[] = $payment_status;
            }

            if (!empty($customer_id)) {
                $where[]  = "userid = %s";
                $params[] = $customer_id;
            }

            if ($keyword_where !== '') {
                $where[] = $keyword_where;
                $params  = array_merge($params, $keyword_params);
            }

            if (!empty($user_id)) {
                $where[] = "JSON_CONTAINS(assign_to, %s, '$')";
                $params[] = json_encode([
                    'id' => (int) $user_id,
                ]);
            }


            if ($from_date && $to_date) {
                $where[]  = "created_at BETWEEN %s AND %s";
                $params[] = $from_date . " 00:00:00";
                $params[] = $to_date . " 23:59:59";
            }


            if (!empty($product_id)) {
                /* The picked id may be a product or one of its variations (the
                   picker offers both). A line matches when it is that product
                   or variation, or a variation of that product - including
                   older lines that stored the variation id as product_id. */
                $where[] = "EXISTS (
                    SELECT 1 FROM {$table_order_items} oi
                    WHERE oi.order_id = {$table_orders}.id
                    AND (
                        oi.product_id = %d
                        OR oi.variation_id = %d
                        OR oi.variation_id IN (SELECT v.id FROM {$table_variations} v WHERE v.product_id = %d)
                        OR oi.product_id IN (SELECT v.id FROM {$table_variations} v WHERE v.product_id = %d)
                    )
                )";

                array_push($params, $product_id, $product_id, $product_id, $product_id);
            }

            $where_sql = '';

            if (!empty($where)) {
                $where_sql = "WHERE " . implode(' AND ', $where);
            }

            $allowed_order = ['ASC', 'DESC'];
            $order = strtoupper($order);

            if (!in_array($order, $allowed_order)) {
                $order = 'DESC';
            }

            $sql = "SELECT * FROM $table_orders
                    $where_sql
                    ORDER BY created_at $order
                    LIMIT %d, %d";

            $params[] = (int) $offset;
            $params[] = (int) $per_page;


            $query = $wpdb->prepare($sql, $params);

            $entries = $wpdb->get_results($query);


            $count_sql = "
                SELECT COUNT(*)
                FROM $table_orders
                $where_sql
                ORDER BY created_at $order
            ";
            /* The list's own values without its LIMIT pair. Only $status used to be
               passed, so any other filter (customer, payment, dates, product) was
               counted against the wrong values: a customer's orders were counted
               as the orders with no customer at all. */
            $filter_params = array_slice($params, 0, -2);



            $count_query = !empty($filter_params)
                ? $wpdb->prepare($count_sql, $filter_params)
                : $count_sql;



            $total = (int) $wpdb->get_var($count_query);
        } else {
            /* A customer's own orders. `order` came from the request and went
               straight into ORDER BY, so it is whitelisted; the rest is bound. */
            $order = strtoupper((string) $order) === 'ASC' ? 'ASC' : 'DESC';
            $entries = $wpdb->get_results($wpdb->prepare(
                "SELECT * FROM $table_orders WHERE userid = %d ORDER BY created_at $order LIMIT %d, %d",
                absint($user_id),
                absint($offset),
                absint($per_page)
            ));
            $total = $wpdb->get_var($wpdb->prepare("SELECT COUNT(`id`) FROM $table_orders WHERE userid = %d", absint($user_id)));
        }

        /* Customers (and any role that is not store staff) never see what the
           store paid or earned. */
        $hide_private = !in_array($user_role, ['administrator', 'store_manager', 'support_agent'], true);




        $big = 999999999; // need an unlikely integer



        foreach ($entries as $key => $entry) {



            $customer_id = $entry->userid;


            $phones = get_user_meta($customer_id, 'phones', true);


            $ComboStoreDeliveries = new ComboStoreDeliveries();
            $ComboStoreOrders = new ComboStoreOrders();
            $entries[$key]->delivery = $ComboStoreDeliveries->get_delivery($entry->id);
            $entries[$key]->order_items = $ComboStoreOrders->get_order_items($entry->id);
            $entries[$key]->phones = $phones;

            if ($hide_private) {
                $entries[$key] = $this->strip_private_order_fields($entries[$key]);
            }
        }

        /*
            Orders that carry no phone check of their own (meta.phone_fraud) -
            abandoned-checkout captures, which are never looked up, and orders
            from before checks were saved - get the billing phone's saved check
            as `saved_phone_fraud`: the newest cstore_phone_fraud_* user meta for
            that number on any customer. Saved data only, no lookup; one query
            for the page. Store staff only.
        */
        if (!$hide_private && $entries) {
            $phone_keys = [];
            foreach ($entries as $key => $entry) {
                $order_meta = $this->order_meta_array($entry->meta ?? null);
                if (!empty($order_meta['phone_fraud'])) {
                    continue;
                }
                $digits = preg_replace('/\D+/', '', (string) ($entry->billing_phone ?: ($entry->shipping_phone ?? '')));
                $digits = strlen($digits) > 10 ? substr($digits, -10) : $digits;
                if ($digits !== '') {
                    $phone_keys[$key] = 'cstore_phone_fraud_' . $digits;
                }
            }

            if ($phone_keys) {
                $unique = array_values(array_unique($phone_keys));
                $rows = $wpdb->get_results($wpdb->prepare(
                    "SELECT meta_key, meta_value FROM {$wpdb->usermeta} WHERE meta_key IN (" . implode(',', array_fill(0, count($unique), '%s')) . ")",
                    $unique
                ));

                $newest = [];
                foreach ($rows as $row) {
                    $check = maybe_unserialize($row->meta_value);
                    if (!is_array($check) || !isset($check['total_parcel'])) {
                        continue;
                    }
                    if (!isset($newest[$row->meta_key]) || strcmp((string) ($check['checked_at'] ?? ''), (string) ($newest[$row->meta_key]['checked_at'] ?? '')) > 0) {
                        $newest[$row->meta_key] = $check;
                    }
                }

                foreach ($phone_keys as $key => $meta_key) {
                    if (isset($newest[$meta_key])) {
                        $entries[$key]->saved_phone_fraud = $newest[$meta_key];
                    }
                }
            }
        }




        // Fix the total count query by removing the per_page clause

        // Calculate max pages
        $max_pages = ceil($total / $per_page);

        $responses['total'] = (int)$total;

        $responses['max_pages'] = (int)$max_pages;
        $responses['posts'] = $entries;


        return $responses;
    }


    /* Order and line-item fields only store staff may see: what the store
       paid for the goods and what it made on the order. */
    const PRIVATE_ORDER_FIELDS = ['trade_price', 'gross_profit', 'net_profit'];
    const PRIVATE_ITEM_FIELDS = ['trade_price'];

    /**
     * Remove the store's cost and profit from an order (object or array) and
     * its `order_items` / `line_items`, for responses to customers and guests.
     */
    function strip_private_order_fields($order)
    {
        if (!$order) return $order;

        $strip = function ($row, $fields) {
            foreach ($fields as $field) {
                if (is_array($row)) unset($row[$field]);
                elseif (is_object($row)) unset($row->$field);
            }
            return $row;
        };

        $order = $strip($order, self::PRIVATE_ORDER_FIELDS);

        /* The address and browser the order was placed from, and the phone's fraud check, are for store staff only. */
        $meta = is_array($order) ? ($order['meta'] ?? null) : (is_object($order) ? ($order->meta ?? null) : null);
        if ($meta !== null && $meta !== '') {
            $meta = $this->order_meta_array($meta);
            unset($meta['customer_ip'], $meta['phone_fraud']);
            $meta = $meta ? wp_json_encode($meta) : null;
            if (is_array($order)) $order['meta'] = $meta;
            else $order->meta = $meta;
        }

        foreach (['order_items', 'line_items'] as $list) {
            $items = is_array($order) ? ($order[$list] ?? null) : ($order->$list ?? null);
            if (!is_array($items)) continue;

            $items = array_map(function ($item) use ($strip) {
                return $strip($item, self::PRIVATE_ITEM_FIELDS);
            }, $items);

            if (is_array($order)) $order[$list] = $items;
            else $order->$list = $items;
        }

        return $order;
    }








    function update_order($params)
    {

        $responses = [];


        global $wpdb;
        $prefix = $wpdb->prefix;
        $table = $prefix . 'cstore_orders';



        // ✅ Extract variables safely (example fields you may want to update)
        $order_id      = isset($params['id']) ? intval($params['id']) : 0;
        $user_id      = isset($params['userid']) ? intval($params['userid']) : 0;

        $status               = isset($params['status']) ? sanitize_text_field($params['status']) : null;
        $currency               = isset($params['currency']) ? sanitize_text_field($params['currency']) : "";
        $billing_name               = isset($params['billing_name']) ? sanitize_text_field($params['billing_name']) : null;
        $billing_email    = isset($params['billing_email']) ? sanitize_email($params['billing_email']) : null;

        $payment_method    = !empty($params['payment_method']) ? sanitize_text_field($params['payment_method']) : null;
        $payment_status = isset($params['payment_status']) ? sanitize_text_field($params['payment_status']) : null;
        $transaction_id    = !empty($params['transaction_id']) ? sanitize_text_field($params['transaction_id']) : null;
        $shipping_method  = isset($params['shipping_method']) ? sanitize_text_field($params['shipping_method']) : null;

        $billing_name  = isset($params['billing_name']) ? sanitize_text_field($params['billing_name']) : null;
        $billing_address  = isset($params['billing_address']) ? sanitize_text_field($params['billing_address']) : null;
        $billing_phone  = isset($params['billing_phone']) ? sanitize_text_field($params['billing_phone']) : null;
        $billing_city  = isset($params['billing_city']) ? sanitize_text_field($params['billing_city']) : null;
        $billing_country  = isset($params['billing_country']) ? sanitize_text_field($params['billing_country']) : null;

        $shipping_name  = isset($params['shipping_name']) ? sanitize_text_field($params['shipping_name']) : null;
        $shipping_phone  = isset($params['shipping_phone']) ? sanitize_text_field($params['shipping_phone']) : null;
        $shipping_address  = isset($params['shipping_address']) ? sanitize_text_field($params['shipping_address']) : null;
        $shipping_city  = isset($params['shipping_city']) ? sanitize_text_field($params['shipping_city']) : null;
        $shipping_country  = isset($params['shipping_country']) ? sanitize_text_field($params['shipping_country']) : null;



        $total_amount    = isset($params['total_amount']) ? floatval($params['total_amount']) : null;
        $subtotal_amount = isset($params['subtotal_amount']) ? floatval($params['subtotal_amount']) : null;
        $discount_amount = isset($params['discount_amount']) ? floatval($params['discount_amount']) : null;
        $tax_amount      = isset($params['tax_amount']) ? floatval($params['tax_amount']) : null;
        $shipping_amount = isset($params['shipping_amount']) ? floatval($params['shipping_amount']) : null;
        $advance_payment = isset($params['advance_payment']) ? floatval($params['advance_payment']) : null;
        $advance_payment_note = isset($params['advance_payment_note']) ? sanitize_text_field($params['advance_payment_note']) : null;
        $trade_price = isset($params['trade_price']) ? floatval($params['trade_price']) : null;
        $gross_profit = isset($params['gross_profit']) ? floatval($params['gross_profit']) : null;
        $net_profit = isset($params['net_profit']) ? floatval($params['net_profit']) : null;
        $assign_to      = isset($params['assign_to']) ? stripslashes_deep($params['assign_to']) : null;
        $meta      = isset($params['meta']) ? stripslashes_deep($params['meta']) : null;
        $scheduled_at = isset($params['scheduled_at']) ? sanitize_text_field($params['scheduled_at']) : null;
        $created_at = isset($params['created_at']) ? sanitize_text_field($params['created_at']) : current_time('mysql');
        $completed_at = isset($params['completed_at']) ? sanitize_text_field($params['completed_at']) : current_time('mysql');

        $lineItems = isset($params['lineItems']) ? stripslashes_deep($params['lineItems']) : null;
        $coupons = isset($params['coupons']) ? stripslashes_deep($params['coupons']) : null;



        // ✅ Data to update
        $data = array(
            'userid'         => $user_id,
            'status'          => $status,
            'currency'        => $currency,
            'total_amount'    => $total_amount,
            'subtotal_amount' => $subtotal_amount,
            'discount_amount' => $discount_amount,
            'tax_amount'      => $tax_amount,
            'shipping_amount' => $shipping_amount,
            'advance_payment' => $advance_payment,
            'trade_price' => $trade_price,
            'gross_profit' => $gross_profit,
            'net_profit' => $net_profit,
            'payment_method'  => $payment_method,
            'payment_status'  => $payment_status,
            'transaction_id'  => $transaction_id,
            'shipping_method' => $shipping_method,
            'billing_name'    => $billing_name,
            'billing_email'   => $billing_email,
            'billing_phone'   => $billing_phone,
            'billing_address' => $billing_address,
            'billing_city'    => $billing_city,
            'billing_country' => $billing_country,
            'shipping_name'   => $shipping_name,
            'shipping_phone'  => $shipping_phone,
            'shipping_address' => $shipping_address,
            'shipping_city'   => $shipping_city,
            'shipping_country' => $shipping_country,
            'assign_to' => wp_json_encode($assign_to),
            /* Only when sent: wp_json_encode(null) wrote "null" over the meta on every edit. */
            'meta' => $meta !== null ? $this->merge_order_meta($order_id, $meta) : null,
            'scheduled_at'      => $scheduled_at,
            'created_at'      => $created_at,
            'updated_at'      => current_time('mysql'),
        );

        // // ✅ Format mapping
        // $format = array(
        //     '%d',   // user_id
        //     '%s',   // status
        //     '%s',   // currency
        //     '%f',   // total_amount
        //     '%f',   // subtotal_amount
        //     '%f',   // discount_amount
        //     '%f',   // tax_amount
        //     '%f',   // shipping_amount
        //     '%f',   // advance_payment
        //     '%f',   // trade_price
        //     '%f',   // gross_profit
        //     '%f',   // net_profit
        //     '%s',   // payment_method
        //     '%s',   // payment_status
        //     '%s',   // transaction_id
        //     '%s',   // shipping_method
        //     '%s',   // billing_name
        //     '%s',   // billing_email
        //     '%s',   // billing_phone
        //     '%s',   // billing_address
        //     '%s',   // billing_city
        //     '%s',   // billing_country
        //     '%s',   // shipping_name
        //     '%s',   // shipping_phone
        //     '%s',   // shipping_address
        //     '%s',   // shipping_city
        //     '%s',   // shipping_country
        //     '%s',   // assign_to
        //     '%s',   // meta
        //     '%s',   // scheduled_at
        //     '%s',   // created_at
        //     '%s',   // updated_at
        // );


        // Format map
        $format_map = array(
            'userid'         => '%d',
            'status'         => '%s',
            'currency'       => '%s',
            'total_amount'   => '%f',
            'subtotal_amount' => '%f',
            'discount_amount' => '%f',
            'tax_amount'     => '%f',
            'shipping_amount' => '%f',
            'advance_payment' => '%f',
            'trade_price' => '%f',
            'gross_profit' => '%f',
            'net_profit' => '%f',
            'payment_method' => '%s',
            'payment_status' => '%s',
            'transaction_id' => '%s',
            'shipping_method' => '%s',
            'billing_name'   => '%s',
            'billing_email'  => '%s',
            'billing_phone'  => '%s',
            'billing_address' => '%s',
            /* These four were missing, so their format was '' and every save wrote 0 over the order's city and country. */
            'billing_city'   => '%s',
            'billing_country' => '%s',
            'shipping_name'  => '%s',
            'shipping_phone' => '%s',
            'shipping_address' => '%s',
            'shipping_city'  => '%s',
            'shipping_country' => '%s',
            'assign_to'     => '%s',
            'meta'     => '%s',
            'scheduled_at'     => '%s',
            'created_at'     => '%s',
            'updated_at'     => '%s',
        );

        // Filter only non-empty values
        $filtered_data   = array();
        $filtered_format = array();



        foreach ($data as $key => $value) {

            // Skip NULL or empty string
            if ($value !== 0 && $value !== null && $value !== '') {

                $filtered_data[$key]   = $value;
                $filtered_format[]     = isset($format_map[$key]) ? $format_map[$key] : '%s';
            }
        }



        // ✅ WHERE clause
        $where = array('id' => $order_id);
        $where_format = array('%d');




        // Run update only if data exists
        if (!empty($filtered_data)) {
            $updated = $wpdb->update(
                $table,
                $filtered_data,
                $where,
                $filtered_format,
                $where_format
            );







            // ✅ Perform update
            // $updated = $wpdb->update($table, $data, $where, $format, $where_format);


            $action_prams = array_merge($data, ["order_id" => $order_id, "billing_name" => $billing_name, "total_amount" => $total_amount, "payment_method" => $payment_method, 'billing_email' => $billing_email],);




            if ($updated) {
                $responses['success'] = true;
                $ComboStoreObjectMeta = new ComboStoreObjectMeta();

                if ($advance_payment_note) {
                    $ComboStoreObjectMeta->update_meta('orders', $order_id, "advance_payment_note", $advance_payment_note);
                }
                if ($coupons) {
                    $ComboStoreObjectMeta->update_meta('orders', $order_id, "coupons", $coupons);
                }
                if ($scheduled_at) {
                    $ComboStoreObjectMeta->update_meta('orders', $order_id, "scheduled_at", $scheduled_at);
                }



                if ($status == 'completed') {
                    /* Stock is taken out further down, once the items are saved (see the
                       helper). This looped over the request's items, wrote the old post-meta
                       stock, stopped after the first product, and on "out of stock" returned
                       before the items were saved - leaving the order half-updated. */

                    $data = array(
                        'completed_at'      => $completed_at ? $completed_at : current_time('mysql')
                    );

                    // ✅ Format mapping
                    $format = array(
                        '%s'    // completed_at
                    );

                    // ✅ WHERE clause
                    $where = array('id' => $order_id);
                    $where_format = array('%d');

                    // ✅ Perform update
                    $updated = $wpdb->update($table, $data, $where, $format, $where_format);
                }





                /* Only when the caller sent lineItems: update_order_items deletes
                   every item first, so a status-only update (courier webhooks)
                   used to wipe the order. An explicit [] still clears it. */
                if ($lineItems !== null) {
                    $prams = [
                        "order_id" => $order_id,
                        "cartItems" => $lineItems,
                    ];

                    $this->update_order_items($prams);
                }

                /* After the items are saved, so it counts what was just stored. */
                if ($status == 'completed') {
                    $stock = $this->reduce_stock_for_completed_order($order_id);

                    if (!empty($stock['skipped'])) {
                        $responses['stock_notes'] = $stock['skipped'];
                    }
                }

                /* A refund puts back what completing the order took out. */
                if ($status == 'refunded') {
                    $restock = $this->restock_for_refunded_order($order_id);
                    $notes = array();

                    if ($restock['restocked'] > 0) {
                        $notes[] = "{$restock['units']} item(s) put back in stock.";
                    }

                    $responses['stock_notes'] = array_merge($notes, $restock['skipped']);
                }

                /* After the items are saved. Reads the stored row, so marking the
                   order paid without touching its status also issues them. */
                $fulfilled = $this->fulfil_order($order_id);
                $responses['licenses'] = $fulfilled['licenses'];
                $responses['subscriptions'] = $fulfilled['subscriptions'];

                do_action("combo_store_order_updated", $action_prams);
            } else {
                $responses['success'] = false;
                do_action("combo_store_order_update_failed", $action_prams);
            }
        }









        return $responses;
    }






    /**
     * The order's current stock cycle. A refund ends a cycle, so an order that
     * is completed again afterwards is deducted again. Cycle 1 keeps the plain
     * "...-completed" event ids the adjustment report and script use.
     *
     * @param int $order_id
     * @return int
     */
    function stock_cycle($order_id)
    {
        $ComboStoreObjectMeta = new ComboStoreObjectMeta();

        return max(1, (int) $ComboStoreObjectMeta->get_meta('orders', absint($order_id), 'stock_cycle'));
    }

    /**
     * Put a refunded order's items back in stock - only what its completion
     * actually took out, and only once.
     *
     * Reads the order's "sale" entries in stock history for the current cycle
     * (so a line that ran short gets back only what was taken, and the 0-unit
     * "already counted" marks of the adjustment script get nothing), and adds
     * each back through ComboStoreStocks::update_stock with its own
     * "...-refunded" event id, which update_stock refuses to record twice.
     * Then the cycle ends: the "stock updated" flag is cleared, so completing
     * the order again deducts again.
     *
     * @param int $order_id
     * @return array { restocked: int, units: int, skipped: string[] }
     */
    function restock_for_refunded_order($order_id)
    {
        global $wpdb;
        $prefix   = $wpdb->prefix;
        $order_id = absint($order_id);
        $summary  = array('restocked' => 0, 'units' => 0, 'skipped' => array());

        if (!$order_id) {
            return $summary;
        }

        $cycle     = $this->stock_cycle($order_id);
        $completed = $cycle > 1 ? "-completed-{$cycle}" : '-completed';
        $refunded  = $cycle > 1 ? "-refunded-{$cycle}" : '-refunded';

        $sales = $wpdb->get_results($wpdb->prepare(
            "SELECT event_id, product_id, variation_id, quantity
             FROM {$prefix}cstore_stock_history
             WHERE reference_type = 'order' AND reference_id = %d
               AND event_type = 'sale' AND quantity > 0
               AND event_id LIKE %s",
            $order_id,
            $wpdb->esc_like("order-{$order_id}-item-") . '%' . $wpdb->esc_like($completed)
        ), ARRAY_A);

        /* Nothing was taken out in this cycle: nothing to give back, and the cycle stays open. */
        if (empty($sales)) {
            return $summary;
        }

        $ComboStoreStocks = new ComboStoreStocks();
        $failed = false;

        foreach ($sales as $sale) {
            /* The exact suffix: "-completed" must not also match "-completed-2". */
            if (!preg_match('/^order-' . $order_id . '-item-(\d+)' . preg_quote($completed, '/') . '$/', $sale['event_id'], $m)) {
                continue;
            }

            $line_id  = (int) $m[1];
            $quantity = (int) round((float) $sale['quantity']);

            $result = $ComboStoreStocks->update_stock(array(
                'product_id'     => (int) $sale['product_id'],   // post id, as recorded by the sale
                'variation_id'   => (int) $sale['variation_id'],
                'action'         => 'increase',
                'quantity'       => $quantity,
                'event_type'     => 'return',
                'reference_type' => 'order',
                'reference_id'   => $order_id,
                'event_id'       => "order-{$order_id}-item-{$line_id}{$refunded}",
                'note'           => "Order #{$order_id} refunded",
            ));

            if (isset($result['status']) && $result['status'] === 'success') {
                $summary['restocked']++;
                $summary['units'] += $quantity;
            } elseif (isset($result['message']) && strpos($result['message'], 'already been recorded') !== false) {
                /* Put back before; nothing to do. */
            } else {
                $failed = true;
                $summary['skipped'][] = "Product {$sale['product_id']}: " . (isset($result['message']) ? $result['message'] : 'not restocked.');
            }
        }

        /* Close the cycle only when every line is back, so a failed line is retried next time. */
        if (!$failed) {
            $ComboStoreObjectMeta = new ComboStoreObjectMeta();
            $ComboStoreObjectMeta->update_meta('orders', $order_id, 'stock_cycle', $cycle + 1);
            $ComboStoreObjectMeta->delete_meta('orders', $order_id, 'stock_updated');
        }

        return $summary;
    }

    /**
     * Take a completed order's items out of stock, once.
     *
     * Product stock lives in cstore_products / cstore_products_variations and
     * is changed through ComboStoreStocks::update_stock, which records stock
     * history. The completion code used to write the old post meta
     * (`stock_count` on the cmb_product post), which no real product uses any
     * more, and it set the order's "stock_updated" flag after the first item,
     * so on a multi-item order only one product was ever touched.
     *
     *  - Reads the order's own lines from cstore_order_items (not anything the
     *    request sent).
     *  - Only products (or variations) that track stock - stock_status
     *    "instock" - are reduced; untracked ones are left alone.
     *  - Never below zero: a shortfall takes what is left and is reported.
     *  - Each line has its own event id, so it can never be counted twice, and
     *    the order is flagged once every line has been handled.
     *
     * @param int $order_id
     * @return array { reduced: int, skipped: string[], already: bool }
     */
    function reduce_stock_for_completed_order($order_id)
    {
        global $wpdb;
        $prefix   = $wpdb->prefix;
        $order_id = absint($order_id);
        $summary  = array('reduced' => 0, 'skipped' => array(), 'already' => false);
        $failed   = false;

        if (!$order_id) {
            return $summary;
        }

        $ComboStoreObjectMeta = new ComboStoreObjectMeta();

        if ($ComboStoreObjectMeta->get_meta('orders', $order_id, 'stock_updated')) {
            $summary['already'] = true;
            return $summary;
        }

        $items = $wpdb->get_results(
            $wpdb->prepare("SELECT id, product_id, variation_id, quantity FROM {$prefix}cstore_order_items WHERE order_id = %d", $order_id),
            ARRAY_A
        );

        $ComboStoreStocks = new ComboStoreStocks();
        $cycle = $this->stock_cycle($order_id);

        foreach ((array) $items as $item) {
            $post_id      = absint($item['product_id']);
            $variation_id = absint($item['variation_id']);
            $quantity     = max(0, (int) $item['quantity']);

            if (!$post_id || !$quantity) {
                continue;
            }

            /* Order lines hold the product's post id; stock is on its cstore_products row. */
            $product = $wpdb->get_row(
                $wpdb->prepare("SELECT id, stock_status, stock_count FROM {$prefix}cstore_products WHERE product_id = %d LIMIT 1", $post_id),
                ARRAY_A
            );

            if (!$product) {
                continue; // a custom line, or a product that no longer exists
            }

            $row = $product;

            if ($variation_id) {
                $row = $wpdb->get_row(
                    $wpdb->prepare("SELECT id, stock_status, stock_count FROM {$prefix}cstore_products_variations WHERE id = %d", $variation_id),
                    ARRAY_A
                );

                if (!$row) {
                    $summary['skipped'][] = "Line {$item['id']}: variation {$variation_id} no longer exists.";
                    continue;
                }
            }

            if ($row['stock_status'] !== 'instock') {
                continue; // stock not tracked for this product
            }

            $available = max(0, (int) $row['stock_count']);
            $take      = min($quantity, $available);

            if ($take < $quantity) {
                $summary['skipped'][] = "Product {$post_id}: {$quantity} ordered, only {$available} in stock.";
            }

            if ($take <= 0) {
                continue;
            }

            /* update_stock finds products by post id (cstore_products.product_id),
               whatever its docblock says about the row id. */
            $result = $ComboStoreStocks->update_stock(array(
                'product_id'     => $post_id,
                'variation_id'   => $variation_id ? (int) $row['id'] : 0,
                'action'         => 'decrease',
                'quantity'       => $take,
                'event_type'     => 'sale',
                'reference_type' => 'order',
                'reference_id'   => $order_id,
                /* Cycle 1 keeps the plain id; after a refund the order deducts again under -completed-N. */
                'event_id'       => "order-{$order_id}-item-{$item['id']}" . ($cycle > 1 ? "-completed-{$cycle}" : '-completed'),
                'note'           => "Order #{$order_id} completed",
            ));

            if (isset($result['status']) && $result['status'] === 'success') {
                $summary['reduced']++;

                if (isset($result['stock_after']) && (int) $result['stock_after'] < 5) {
                    do_action('combo_store_low_stock', $post_id);
                }
            } elseif (isset($result['message']) && strpos($result['message'], 'already been recorded') !== false) {
                /* This line was taken out of stock before; nothing to do. */
            } else {
                $failed = true;
                $summary['skipped'][] = "Product {$post_id}: " . (isset($result['message']) ? $result['message'] : 'not updated.');
            }
        }

        /* Left unset after a real failure, so completing again retries; the
           per-line event ids keep lines that did go through from counting twice. */
        if (!$failed) {
            $ComboStoreObjectMeta->update_meta('orders', $order_id, 'stock_updated', 1);
        }

        return $summary;
    }

    function bulk_update_orders($params)
    {

        global $wpdb;
        $prefix = $wpdb->prefix;
        $table = $prefix . 'cstore_orders';


        // ✅ Extract variables safely (example fields you may want to update)
        $order_ids      = isset($params['ids']) && is_array($params['ids']) ? array_filter(array_map('absint', $params['ids'])) : [];
        $user_id      = isset($params['userid']) ? intval($params['userid']) : null;
        $status               = isset($params['status']) ? sanitize_text_field($params['status']) : null;
        $currency               = isset($params['currency']) ? sanitize_text_field($params['currency']) : "";
        $billing_name               = isset($params['billing_name']) ? sanitize_text_field($params['billing_name']) : null;
        $billing_email    = isset($params['billing_email']) ? sanitize_email($params['billing_email']) : null;

        $payment_method    = !empty($params['payment_method']) ? sanitize_text_field($params['payment_method']) : null;
        $payment_status = isset($params['payment_status']) ? sanitize_text_field($params['payment_status']) : null;
        $transaction_id    = !empty($params['transaction_id']) ? sanitize_text_field($params['transaction_id']) : null;
        $shipping_method  = isset($params['shipping_method']) ? sanitize_text_field($params['shipping_method']) : null;

        $billing_name  = isset($params['billing_name']) ? sanitize_text_field($params['billing_name']) : null;
        $billing_address  = isset($params['billing_address']) ? sanitize_text_field($params['billing_address']) : null;
        $billing_phone  = isset($params['billing_phone']) ? sanitize_text_field($params['billing_phone']) : null;
        $shipping_name  = isset($params['shipping_name']) ? sanitize_text_field($params['shipping_name']) : null;
        $shipping_phone  = isset($params['shipping_phone']) ? sanitize_text_field($params['shipping_phone']) : null;
        $shipping_address  = isset($params['shipping_address']) ? sanitize_text_field($params['shipping_address']) : null;



        $total_amount    = isset($params['total_amount']) ? floatval($params['total_amount']) : null;
        $subtotal_amount = isset($params['subtotal_amount']) ? floatval($params['subtotal_amount']) : null;
        $discount_amount = isset($params['discount_amount']) ? floatval($params['discount_amount']) : null;
        $tax_amount      = isset($params['tax_amount']) ? floatval($params['tax_amount']) : null;
        $shipping_amount = isset($params['shipping_amount']) ? floatval($params['shipping_amount']) : null;
        $advance_payment = isset($params['advance_payment']) ? floatval($params['advance_payment']) : null;
        $advance_payment_note = isset($params['advance_payment_note']) ? sanitize_text_field($params['advance_payment_note']) : null;
        $trade_price = isset($params['trade_price']) ? floatval($params['trade_price']) : null;
        $gross_profit = isset($params['gross_profit']) ? floatval($params['gross_profit']) : null;
        $net_profit = isset($params['net_profit']) ? floatval($params['net_profit']) : null;
        $scheduled_at = isset($params['scheduled_at']) ? sanitize_text_field($params['scheduled_at']) : null;
        $assign_to = isset($params['assign_to']) ? stripslashes_deep($params['assign_to']) : null;
        $meta = isset($params['meta']) ? stripslashes_deep($params['meta']) : null;
        $created_at = isset($params['created_at']) ? sanitize_text_field($params['created_at']) : null;
        $completed_at = isset($params['completed_at']) ? sanitize_text_field($params['completed_at']) : null;

        $lineItems = isset($params['lineItems']) ? stripslashes_deep($params['lineItems']) : null;



        // Original data
        $data = array(
            'userid'         => $user_id,
            'status'         => $status,
            'currency'       => $currency,
            'total_amount'   => $total_amount,
            'subtotal_amount' => $subtotal_amount,
            'discount_amount' => $discount_amount,
            'tax_amount'     => $tax_amount,
            'shipping_amount' => $shipping_amount,
            'advance_payment' => $advance_payment,
            'trade_price' => $trade_price,
            'gross_profit' => $gross_profit,
            'net_profit' => $net_profit,
            'payment_method' => $payment_method,
            'payment_status' => $payment_status,
            'transaction_id' => $transaction_id,
            'shipping_method' => $shipping_method,
            'billing_name'   => $billing_name,
            'billing_email'  => $billing_email,
            'billing_phone'  => $billing_phone,
            'billing_address' => $billing_address,
            'shipping_name'  => $shipping_name,
            'shipping_phone' => $shipping_phone,
            'shipping_address' => $shipping_address,
            /* Encoded only when sent. wp_json_encode(null) is the string "null",
               which got past the empty-value filter below, so every bulk update -
               the panel never sends these - wiped the orders' assigned managers
               and meta. */
            'assign_to'     => $assign_to !== null ? wp_json_encode($assign_to) : null,
            'meta'     => $meta !== null ? wp_json_encode($meta) : null,
            'scheduled_at'     => $scheduled_at,
            'created_at'     => $created_at,
            'updated_at'     => current_time('mysql'),
        );

        // Format map
        $format_map = array(
            'userid'         => '%d',
            'status'         => '%s',
            'currency'       => '%s',
            'total_amount'   => '%f',
            'subtotal_amount' => '%f',
            'discount_amount' => '%f',
            'tax_amount'     => '%f',
            'shipping_amount' => '%f',
            'advance_payment' => '%f',
            'trade_price' => '%f',
            'gross_profit' => '%f',
            'net_profit' => '%f',
            'payment_method' => '%s',
            'payment_status' => '%s',
            'transaction_id' => '%s',
            'shipping_method' => '%s',
            'billing_name'   => '%s',
            'billing_email'  => '%s',
            'billing_phone'  => '%s',
            'billing_address' => '%s',
            'shipping_name'  => '%s',
            'shipping_phone' => '%s',
            'shipping_address' => '%s',
            'assign_to'     => '%s',
            'meta'     => '%s',
            'scheduled_at'     => '%s',
            'created_at'     => '%s',
            'updated_at'     => '%s',
        );

        // Filter only non-empty values
        $filtered_data   = array();
        $filtered_format = array();

        foreach ($data as $key => $value) {

            // Skip NULL or empty string
            if ($value !== 0 && $value !== null && $value !== '') {

                $filtered_data[$key]   = $value;
                $filtered_format[]     = $format_map[$key];
            }
        }



        $response['updated'] = 0;

        foreach ($order_ids as $order_id) {

            $where = array('id' => $order_id);
            $where_format = array('%d');

            /* Each order keeps its own customer_ip. */
            $row_data = $filtered_data;
            if (isset($row_data['meta'])) {
                $row_data['meta'] = $this->merge_order_meta($order_id, $meta);
            }

            // Run update only if data exists
            if (!empty($row_data)) {
                $updated = $wpdb->update(
                    $table,
                    $row_data,
                    $where,
                    $filtered_format,
                    $where_format
                );



                if ($updated) {
                    $response['status'] = 'success';
                    $response['updated']++;

                    $ComboStoreObjectMeta = new ComboStoreObjectMeta();
                    if (!empty($advance_payment_note)) {
                        $ComboStoreObjectMeta->update_meta('orders', $order_id, "advance_payment_note", $advance_payment_note);
                    }


                    if ($status == 'completed') {
                        /* From the order's own lines, through the stock tables (see the helper). This
                           looped over $lineItems, which the Bulk Update panel never sends, so a bulk
                           completion took nothing out of stock. */
                        $this->reduce_stock_for_completed_order($order_id);

                        $data = array(
                            'completed_at'      => $completed_at ? $completed_at : current_time('mysql')
                        );

                        // ✅ Format mapping
                        $format = array(
                            '%s'    // completed_at
                        );

                        // ✅ WHERE clause
                        $where = array('id' => $order_id);
                        $where_format = array('%d');

                        // ✅ Perform update
                        $updated = $wpdb->update($table, $data, $where, $format, $where_format);
                    }


                    /* A refund puts back what completing the order took out. */
                    if ($status == 'refunded') {
                        $this->restock_for_refunded_order($order_id);
                    }

                    if (!empty($lineItems)) {
                        $prams = [
                            "order_id" => $order_id,
                            "cartItems" => $lineItems,
                        ];

                        $this->update_order_items($prams);
                    }

                    $this->fulfil_order($order_id);


                    //do_action("combo_store_order_updated", $action_prams);

                } else {
                    $response['status'] = 'failed';
                    //do_action("combo_store_order_update_failed", $action_prams);
                }
            }
        }

        return $response;
    }







    /**
     * An order's meta as an array: decodes a JSON string (also one encoded
     * more than once, as edits used to save it). [] for anything else.
     */
    function order_meta_array($meta)
    {
        for ($i = 0; $i < 3 && is_string($meta); $i++) {
            $decoded = json_decode($meta, true);
            if ($decoded === null && json_last_error() !== JSON_ERROR_NONE) return [];
            $meta = $decoded;
        }
        if (is_object($meta)) $meta = (array) $meta;
        return is_array($meta) ? $meta : [];
    }

    /**
     * meta.referrer from the storefront, cleaned: { url, host, landing_url,
     * utm: { source, medium, campaign, term, content }, recorded_at }.
     * Only http(s) URLs, capped lengths; null when nothing usable is left.
     */
    function sanitize_order_referrer($value)
    {
        if (is_object($value)) $value = (array) $value;
        if (!is_array($value)) return null;

        $url_field = function ($v) {
            $v = is_string($v) ? substr(trim($v), 0, 500) : '';
            return preg_match('#^https?://#i', $v) ? esc_url_raw($v, ['http', 'https']) : '';
        };
        $text = function ($v, $max) {
            return (is_string($v) || is_numeric($v)) ? substr(sanitize_text_field((string) $v), 0, $max) : '';
        };

        $url = $url_field($value['url'] ?? '');
        $host = $url ? (string) wp_parse_url($url, PHP_URL_HOST) : $text($value['host'] ?? '', 200);
        $host = strtolower(preg_replace('/^www\./i', '', $host));
        if ($host !== '' && !preg_match('/^[a-z0-9.-]+$/', $host)) $host = '';

        $utm = [];
        $sent_utm = is_object($value['utm'] ?? null) ? (array) $value['utm'] : ($value['utm'] ?? []);
        if (is_array($sent_utm)) {
            foreach (['source', 'medium', 'campaign', 'term', 'content'] as $key) {
                $v = $text($sent_utm[$key] ?? '', 150);
                if ($v !== '') $utm[$key] = $v;
            }
        }

        if ($host === '' && empty($utm)) return null;

        $recorded = $text($value['recorded_at'] ?? '', 40);
        $referrer = [
            'url'         => $url,
            'host'        => $host,
            'landing_url' => $url_field($value['landing_url'] ?? ''),
            'recorded_at' => strtotime($recorded) ? $recorded : current_time('mysql'),
        ];
        if ($utm) $referrer['utm'] = $utm;

        return $referrer;
    }

    /**
     * The meta to save for an edit of an order: what was sent, with the
     * stored customer_ip kept. customer_ip is the server's record of who
     * placed the order, so a sent one is ignored.
     */
    function merge_order_meta($order_id, $meta)
    {
        global $wpdb;
        $new = $this->order_meta_array($meta);
        unset($new['customer_ip'], $new['referrer'], $new['phone_fraud'], $new['shipping_check']);

        $stored = $this->order_meta_array($wpdb->get_var($wpdb->prepare("SELECT meta FROM {$wpdb->prefix}cstore_orders WHERE id = %d", absint($order_id))));
        if (!empty($stored['customer_ip'])) {
            $new['customer_ip'] = $stored['customer_ip'];
        }
        /* The checkout's shipping re-price is a record of placement, kept through edits. */
        if (!empty($stored['shipping_check'])) {
            $new['shipping_check'] = $stored['shipping_check'];
        }
        /* The phone check made when the order was placed. */
        if (!empty($stored['phone_fraud'])) {
            $new['phone_fraud'] = $stored['phone_fraud'];
        }
        /* Where the shopper came from is a record of the visit, not something an edit changes. */
        if (!empty($stored['referrer'])) {
            $new['referrer'] = $stored['referrer'];
        }

        return wp_json_encode($new ? $new : (object) []);
    }

    /**
     * A line's `meta` column, JSON-encoded once.
     *
     * The dashboard sends back lines it read from get_order, whose meta is
     * already a JSON string; encoding that again nested it one level deeper on
     * every save. A cart line's `purchase_type` ("subscription" when the
     * customer chose Subscribe) is kept in the meta.
     */
    function line_meta_json($cartItem)
    {
        $meta = isset($cartItem['meta']) ? $cartItem['meta'] : null;

        for ($i = 0; $i < 3 && is_string($meta); $i++) {
            $decoded = json_decode($meta, true);
            if ($decoded === null) break;
            $meta = $decoded;
        }

        if (!empty($cartItem['purchase_type'])) {
            $meta = is_array($meta) ? $meta : [];
            $meta['purchase_type'] = sanitize_key($cartItem['purchase_type']);
        }

        return ($meta === null || $meta === '' || $meta === []) ? null : wp_json_encode($meta);
    }


    /**
     * A line's subtotal (price × quantity) and total (subtotal − discount +
     * tax), worked out when the caller did not send them. The storefront cart
     * sends neither, so every product line was saved with 0.00 for both; the
     * dashboard's order editor sends a total but no subtotal. Amounts that
     * were sent (non-zero) are kept.
     *
     * The discount follows the order editor (OrderUpdate.jsx): "percent" is
     * a percentage of price × quantity, "fixed" an amount off the line.
     *
     * @return float[] [subtotal, total]
     */
    function line_amounts($price, $quantity, $subtotal, $total, $discount_amount = 0, $tax = 0, $discount_type = '')
    {
        $gross = floatval($price) * max(0, intval($quantity));
        if ($subtotal <= 0) {
            $subtotal = round($gross, 2);
        }
        if ($total <= 0) {
            $discount = floatval($discount_amount);
            if ($discount_type === 'percent') {
                $discount = $gross * $discount / 100;
            } elseif ($discount_type !== 'fixed') {
                $discount = 0;
            }
            $total = round(max(0, $gross - $discount + floatval($tax)), 2);
        }
        return [$subtotal, $total];
    }

    function insert_order_items($prams)
    {


        $response = [];

        $cartItems = isset($prams['cartItems']) ? $prams['cartItems'] : '';
        $order_id = isset($prams['order_id']) ? $prams['order_id'] : '';


        error_log(wp_json_encode($cartItems));





        global $wpdb;
        $table = $wpdb->prefix . "cstore_order_items";

        foreach ($cartItems as $cartItem) {
            /* The cart's `id` is only a cart key; product_id is the product (for a
               variation, its parent). Older carts sent only `id`. */
            $product_id    = !empty($cartItem['product_id']) ? intval($cartItem['product_id']) : (isset($cartItem['id']) ? intval($cartItem['id']) : 0);
            $variation_id    = isset($cartItem['variation_id']) ? intval($cartItem['variation_id']) : 0;
            /* The storefront cart sends `title`; the dashboard order forms send `product_name`. */
            $product_name  = isset($cartItem['title']) ? sanitize_text_field($cartItem['title']) : (isset($cartItem['product_name']) ? sanitize_text_field($cartItem['product_name']) : '');
            $sku           = isset($cartItem['sku']) ? sanitize_text_field($cartItem['sku']) : '';
            $quantity      = isset($cartItem['quantity']) ? intval($cartItem['quantity']) : 1;
            $price         = isset($cartItem['price']) ? floatval($cartItem['price']) : 0.00;
            $trade_price   = isset($cartItem['trade_price']) ? floatval($cartItem['trade_price']) : 0.00;
            $subtotal      = isset($cartItem['subtotal']) ? floatval($cartItem['subtotal']) : 0.00;
            $tax           = isset($cartItem['tax']) ? floatval($cartItem['tax']) : 0.00;
            $discount_type = isset($cartItem['discount_type']) ? sanitize_text_field($cartItem['discount_type']) : '';
            $discount_amount = isset($cartItem['discount_amount']) ? floatval($cartItem['discount_amount']) : 0.00;
            $total         = isset($cartItem['total']) ? floatval($cartItem['total']) : 0.00;
            $attributes          = isset($cartItem['attributes']) ? wp_json_encode($cartItem['attributes']) : null;
            $meta          = $this->line_meta_json($cartItem);
            list($subtotal, $total) = $this->line_amounts($price, $quantity, $subtotal, $total, $discount_amount, $tax, $discount_type);

            // Insert data
            $data = array(
                'order_id'     => $order_id,
                'product_id'   => $product_id,
                'variation_id'   => $variation_id,
                'product_name' => $product_name,
                'sku'          => $sku,
                'quantity'     => $quantity,
                'price'        => $price,
                'trade_price'        => $trade_price,
                'subtotal'     => $subtotal,
                'tax'          => $tax,
                'discount_type' => $discount_type,
                'discount_amount' => $discount_amount,
                'total'        => $total,
                'attributes'         => $attributes,
                'meta'         => $meta
            );

            $format = array(
                '%d', // order_id
                '%d', // product_id
                '%d', // variation_id
                '%s', // product_name
                '%s', // sku
                '%d', // quantity
                '%f', // price
                '%f', // trade_price
                '%f', // subtotal
                '%f', // tax
                '%s', // discount_type
                '%f', // discount_amount
                '%f', // total
                '%s',  // attributes (JSON string)
                '%s'  // meta (JSON string)
            );

            $wpdb->insert($table, $data, $format);

            // Get inserted item_id
            $item_id = $wpdb->insert_id;
        }



        if ($wpdb->last_error) {
            $response['status'] = 'failed';
        } else {
            $response['status'] = 'success';
        }

        return $response;

        // if ($purchase_count > 0) {
        //     return true;
        // } else {
        //     return false;
        // }
    }

    function update_order_items($prams)
    {

        $cartItems = isset($prams['cartItems']) ? $prams['cartItems'] : '';
        $order_id = isset($prams['order_id']) ? $prams['order_id'] : '';



        global $wpdb;
        $table = $wpdb->prefix . "cstore_order_items";



        $this->delete_order_items($order_id);


        foreach ($cartItems as $cartItem) {
            $product_id    = isset($cartItem['product_id']) ? intval($cartItem['product_id']) : 0;
            $variation_id    = isset($cartItem['variation_id']) ? intval($cartItem['variation_id']) : 0;
            $product_name  = isset($cartItem['product_name']) ? sanitize_text_field($cartItem['product_name']) : '';
            $sku           = isset($cartItem['sku']) ? sanitize_text_field($cartItem['sku']) : '';
            $quantity      = isset($cartItem['quantity']) ? intval($cartItem['quantity']) : 1;
            $price         = isset($cartItem['price']) ? floatval($cartItem['price']) : 0.00;
            $trade_price         = isset($cartItem['trade_price']) ? floatval($cartItem['trade_price']) : 0.00;
            $subtotal      = isset($cartItem['subtotal']) ? floatval($cartItem['subtotal']) : 0.00;
            $tax           = isset($cartItem['tax']) ? floatval($cartItem['tax']) : 0.00;
            $discount_type = isset($cartItem['discount_type']) ? sanitize_text_field($cartItem['discount_type']) : '';
            $discount_amount = isset($cartItem['discount_amount']) ? floatval($cartItem['discount_amount']) : 0.00;
            $total         = isset($cartItem['total']) ? floatval($cartItem['total']) : 0.00;
            $attributes          = isset($cartItem['attributes']) ? wp_json_encode($cartItem['attributes']) : null;
            $meta          = $this->line_meta_json($cartItem);
            list($subtotal, $total) = $this->line_amounts($price, $quantity, $subtotal, $total, $discount_amount, $tax, $discount_type);




            // Insert data
            $data = array(
                'order_id'     => $order_id,
                'product_id'   => $product_id,
                'variation_id'   => $variation_id,
                'product_name' => $product_name,
                'sku'          => $sku,
                'quantity'     => $quantity,
                'price'        => $price,
                'trade_price'        => $trade_price,
                'subtotal'     => $subtotal,
                'tax'          => $tax,
                'discount_type' => $discount_type,
                'discount_amount' => $discount_amount,
                'total'        => $total,
                'attributes'         => $attributes,
                'meta'         => $meta
            );

            $format = array(
                '%d', // order_id
                '%d', // product_id
                '%d', // variation_id
                '%s', // product_name
                '%s', // sku
                '%d', // quantity
                '%f', // price
                '%f', // trade_price
                '%f', // subtotal
                '%f', // tax
                '%s', // discount_type
                '%f', // discount_amount
                '%f', // total
                '%s',  // attributes (JSON string)
                '%s'  // meta (JSON string)
            );

            $wpdb->insert($table, $data, $format);

            // Get inserted item_id
            $item_id = $wpdb->insert_id;
        }




        if ($wpdb->last_error) {
            $response['status'] = 'failed';
        } else {
            $response['status'] = 'success';
        }

        return $response;


        // if ($purchase_count > 0) {
        //     return true;
        // } else {
        //     return false;
        // }
    }





    function delete_order_items($order_id)
    {

        // $order_id = isset($prams['order_id']) ? $prams['order_id'] : '';
        // $item_id = isset($prams['item_id']) ? $prams['item_id'] : '';




        global $wpdb;
        $prefix = $wpdb->prefix;
        $table = $prefix . 'cstore_order_items';


        $response = [];

        if (!$order_id) {
            $response['errors']["delete_failed"] = "Deleting failed";
        }


        $status = $wpdb->delete($table, array('order_id' => $order_id), array('%d'));



        $response['status'] = $status;

        return $response;
    }
    function duplicate_order($order_id)
    {

        // $order_id = isset($prams['order_id']) ? $prams['order_id'] : '';
        // $item_id = isset($prams['item_id']) ? $prams['item_id'] : '';




        global $wpdb;


        $response = [];

        if (!$order_id) {
            $response['errors']["delete_failed"] = "Deleting failed";
        }




        global $wpdb;
        $prefix = $wpdb->prefix;

        $table_orders = $prefix . 'cstore_orders';
        $table_order_items = $prefix . 'cstore_order_items';


        // 1️⃣ Get original order
        $original_order = $wpdb->get_row(
            $wpdb->prepare("SELECT * FROM $table_orders WHERE id = %d", $order_id),
            ARRAY_A
        );

        if ($original_order) {

            // 2️⃣ Remove primary key (AUTO_INCREMENT)
            unset($original_order['id']);

            // Optional: reset status or timestamps
            $original_order['status'] = 'pending';
            $original_order['payment_status'] = 'pending';
            $original_order['created_at'] = current_time('mysql');
            $original_order['updated_at'] = current_time('mysql');
            $original_order['completed_at'] = null;

            // 3️⃣ Insert duplicated row
            $wpdb->insert($table_orders, $original_order);

            // 4️⃣ Get new ID
            $new_order_id = $wpdb->insert_id;




            $order_items = $wpdb->get_results(
                $wpdb->prepare("SELECT * FROM $table_order_items WHERE order_id = %d", $order_id),
                ARRAY_A
            );

            if (!empty($order_items)) {

                foreach ($order_items as $item) {

                    unset($item['id']); // remove AUTO_INCREMENT
                    $item['order_id'] = $new_order_id; // attach to new order

                    $wpdb->insert($table_order_items, $item);
                }
            }



            $response['success'] = $new_order_id > 0;
            $response['id'] = $new_order_id;
        } else {
            $response['success'] = false;
        }


        /* A leftover "$response['success'] = false;" stood here and overwrote the
           result, so every duplicate - including ones that worked - reported failure. */

        return $response;
    }








    function get_order_items($order_id)
    {


        global $wpdb;
        $table_order_items = $wpdb->prefix . "cstore_order_items";


        $query = $wpdb->prepare(
            "SELECT * FROM $table_order_items WHERE order_id = %d",
            $order_id
        );

        $order_items = $wpdb->get_results($query);



        foreach ($order_items as $key => $entry) {

            $attributes = isset($entry->attributes) ? $entry->attributes : null;
            $product_name = isset($entry->product_name) ? $entry->product_name : '';
            $product_id = isset($entry->product_id) ? $entry->product_id : '';

            if (empty($product_name)) {
                $product_name = get_the_title($product_id);
            }

            $order_items[$key]->product_name = $product_name;

            if ($attributes) {
                $attributes = json_decode($attributes, true);

                $order_items[$key]->attributes = $attributes;
            }
        }


        return $order_items;
    }





    function get_order_id_by_hash($hash)
    {


        $ComboStoreObjectMeta = new ComboStoreObjectMeta();

        $object_id = $ComboStoreObjectMeta->get_object_id_meta_value('orders', 'order_id_hash', $hash);


        return  $object_id;
    }



    /**
     * Issue the order's license keys if it is completed or paid. Does nothing
     * for orders without licensed products, and never issues the same key twice
     * (see ComboStoreLicenses::generate_order_licenses).
     *
     * @return array Created license ids and keys.
     */
    /**
     * Everything a completed or paid order unlocks: license keys (renewed on a
     * renewal order) and subscriptions (started, or marked paid on a renewal).
     * Does nothing for an order that is neither; safe to call repeatedly.
     *
     * @return array ['licenses' => [..], 'subscriptions' => [ids]]
     */
    function fulfil_order($order_id)
    {
        $licenses = $this->issue_order_licenses($order_id);

        $ComboStoreSubscriptions = new ComboStoreSubscriptions();
        $subscriptions = $ComboStoreSubscriptions->generate_order_subscriptions($order_id);

        return ['licenses' => $licenses, 'subscriptions' => $subscriptions['created']];
    }


    function issue_order_licenses($order_id)
    {
        $ComboStoreLicenses = new ComboStoreLicenses();
        $result = $ComboStoreLicenses->generate_order_licenses($order_id);

        return array_map(function ($license) {
            return ['id' => $license->id, 'license_key' => $license->license_key, 'product_id' => $license->product_id];
        }, $result['created']);
    }


    function add_order_note($args)
    {

        $order_id = isset($args['order_id']) ? $args['order_id'] : '';
        $note = isset($args['note']) ? $args['note'] : '';
        $author_email = isset($args['author_email']) ? $args['author_email'] : '';
        $author = isset($args['author']) ? $args['author'] : 'Admin';


        $comment_id = wp_insert_comment([
            'comment_post_ID'      => $order_id,
            'comment_author'       => $author,
            'comment_author_email' => $author_email,
            'comment_content'      => $note,
            'comment_type'         => 'order_note',
            'comment_approved'     => 1,
        ]);

        add_comment_meta($comment_id, 'is_customer_note', 0);
    }


    function check_user_by($by, $value)
    {
        $user = get_user_by($by, $value);
        $user_id = isset($user->ID) ? $user->ID : '';

        return $user_id ? ['id' => $user_id] : null;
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
