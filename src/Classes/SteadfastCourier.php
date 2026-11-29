<?php

namespace ComboStore\Classes;


if (!defined('ABSPATH')) exit;  // if direct access


class SteadfastCourier
{
    private $api_key;
    private $secret_key;
    private $base_url = "https://portal.packzy.com/api/v1";
    private $panel_url = "https://steadfast.com.bd";
    private $panel_email;
    private $panel_password;
    private $fraud_request_timeout = 20;
    private $fraud_deadline = 0;

    private static $hooks_added = false;

    public function __construct()
    {

        $settings = get_option('combo_store_settings');

        $couriers = isset($settings['couriers']) ? $settings['couriers'] : [];
        $steadfast = isset($couriers['steadfast']) ? $couriers['steadfast'] : [];


        $this->api_key = isset($steadfast['api_key']) ? $steadfast['api_key'] : '';
        $this->secret_key = isset($steadfast['secret_key']) ? $steadfast['secret_key'] : '';
        $this->panel_email = isset($steadfast['panel_email']) ? trim($steadfast['panel_email']) : '';
        $this->panel_password = isset($steadfast['panel_password']) ? $steadfast['panel_password'] : '';

        // Once per request: ComboStoreRest also does `new SteadfastCourier()`,
        // and a second registration would run the send/webhook filter twice.
        if (!self::$hooks_added) {
            self::$hooks_added = true;
            add_filter('couriers_webhook_steadfast', array($this, 'couriers_webhook_steadfast'));
            add_filter('cstore_send_to_courier_steadfast', array($this, 'cstore_send_to_courier_steadfast'));
            add_filter('cstore_fraud_check_steadfast', array($this, 'cstore_fraud_check_steadfast'));
        }
    }

    /* ------------------------------------------------------------------
       Fraud check: a phone number's Steadfast delivery history.

       Steadfast does not publish this endpoint in its API docs. What is
       known (from integrations in the wild, Nov 2026):
         - API: GET /fraud_check/score/{phone} (older: /fraud_check/{phone})
           with the Api-Key / Secret-Key headers. It often answers 200 with
           an empty or all-zero body, and key casing varies
           (Total_parcels vs total_parcels), sometimes nested under `data`.
         - Merchant panel: GET /user/frauds/check/{phone} after a form
           login, answering { total_delivered, total_cancelled, frauds }.
       So the API is tried first and the panel (when its login is saved in
       settings, couriers.steadfast.panel_email / panel_password) is the
       fallback whenever the API gives no counts.
       ------------------------------------------------------------------ */

    /** Filter entry point: apply_filters('cstore_fraud_check_steadfast', ['phone' => ..]). */
    function cstore_fraud_check_steadfast($data)
    {
        $phone = is_array($data) && isset($data['phone']) ? $data['phone'] : $data;
        $force = is_array($data) && !empty($data['force']);

        return $this->fraud_check($phone, $force);
    }

    /** Is either fraud-check route configured? */
    public function fraud_check_available()
    {
        return ($this->api_key && $this->secret_key) || ($this->panel_email && $this->panel_password);
    }

    /**
     * Shorter timeouts for a caller that cannot wait (checkout). Every request
     * then waits at most $seconds, and the whole lookup - API paths, panel
     * login, panel check - stops once about 2.5 x $seconds have passed.
     */
    public function set_request_timeout($seconds)
    {
        $this->fraud_request_timeout = max(2, (int) $seconds);
        $this->fraud_deadline = microtime(true) + $this->fraud_request_timeout * 2.5;
    }

    /** Seconds the next request may take, within the overall budget. */
    private function fraud_timeout()
    {
        if (!$this->fraud_deadline) {
            return $this->fraud_request_timeout;
        }

        return max(1, min($this->fraud_request_timeout, (int) ceil($this->fraud_deadline - microtime(true))));
    }

    /** Has the budget from set_request_timeout() run out? */
    private function fraud_out_of_time()
    {
        return $this->fraud_deadline && microtime(true) >= $this->fraud_deadline - 1;
    }

    /** 01XXXXXXXXX from +8801..., 8801..., 1... or with spaces/dashes; '' when not a BD mobile. */
    public function normalize_phone($phone)
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);

        if (strlen($digits) === 13 && strpos($digits, '880') === 0) {
            $digits = substr($digits, 2);
        }

        if (strlen($digits) === 10 && $digits[0] === '1') {
            $digits = '0' . $digits;
        }

        return preg_match('/^01[3-9]\d{8}$/', $digits) ? $digits : '';
    }

    /**
     * @return array {
     *   success, message, source ('api'|'panel'), phone, name,
     *   total_parcel, success_parcel, cancelled_parcel, success_ratio,
     *   volume_range, fraud_reports, frauds, checked_at, cached?
     * }
     */
    public function fraud_check($phone, $force = false)
    {
        $phone = $this->normalize_phone($phone);

        if (!$phone) {
            return ['success' => false, 'message' => 'Enter a valid Bangladeshi mobile number (01XXXXXXXXX).'];
        }

        if (!$this->fraud_check_available()) {
            return ['success' => false, 'message' => 'Steadfast is not set up: add the API key and secret key, or the merchant panel login, in Settings -> Couriers -> Steadfast.'];
        }

        $cache_key = 'cstore_sf_fraud_' . md5($phone);

        if (!$force) {
            $cached = get_transient($cache_key);
            if (is_array($cached)) {
                $cached['cached'] = true;
                return $cached;
            }
        }

        $result = null;
        $errors = [];

        if ($this->api_key && $this->secret_key) {
            foreach (['/fraud_check/score/', '/fraud_check/'] as $path) {
                $attempt = $this->api_fraud_check($path . $phone);

                if (!empty($attempt['has_counts'])) {
                    $result = $attempt;
                    break;
                }

                if (!empty($attempt['error'])) {
                    $errors[] = 'API: ' . $attempt['error'];
                }

                /* A rejected key fails the same way on the other path. */
                if (isset($attempt['http_code']) && in_array((int) $attempt['http_code'], [401, 403], true)) {
                    break;
                }

                if ($this->fraud_out_of_time()) {
                    break;
                }
            }
        }

        if (!$result && $this->panel_email && $this->panel_password && !$this->fraud_out_of_time()) {
            $attempt = $this->panel_fraud_check($phone);

            if (!empty($attempt['has_counts'])) {
                $result = $attempt;
            } elseif (!empty($attempt['error'])) {
                $errors[] = 'Panel: ' . $attempt['error'];
            }
        }

        if (!$result) {
            return [
                'success' => false,
                'phone'   => $phone,
                'message' => $errors ? implode(' ', array_unique($errors)) : 'Steadfast returned no delivery history for this number.',
            ];
        }

        $delivered = (int) $result['delivered'];
        $cancelled = (int) $result['cancelled'];
        $total     = $result['total'] !== null ? (int) $result['total'] : $delivered + $cancelled;
        $total     = max($total, $delivered + $cancelled);

        $ratio = $result['ratio'];
        if ($ratio === null) {
            $ratio = $total > 0 ? round($delivered / $total * 100, 2) : 0;
        }

        $out = [
            'success'          => true,
            'message'          => 'OK',
            'source'           => $result['source'],
            'phone'            => $phone,
            'name'             => 'Steadfast',
            'total_parcel'     => $total,
            'success_parcel'   => $delivered,
            'cancelled_parcel' => $cancelled,
            'success_ratio'    => (float) $ratio,
            'volume_range'     => $result['volume_range'],
            'fraud_reports'    => count($result['frauds']),
            'frauds'           => $result['frauds'],
            'checked_at'       => current_time('mysql'),
        ];

        set_transient($cache_key, $out, 30 * MINUTE_IN_SECONDS);

        return $out;
    }

    private function api_fraud_check($path)
    {
        $res = wp_remote_get($this->base_url . $path, [
            'timeout' => $this->fraud_timeout(),
            'headers' => [
                'Api-Key'    => $this->api_key,
                'Secret-Key' => $this->secret_key,
                'Accept'     => 'application/json',
            ],
        ]);

        if (is_wp_error($res)) {
            return ['error' => $res->get_error_message()];
        }

        $code = (int) wp_remote_retrieve_response_code($res);
        $body = json_decode(wp_remote_retrieve_body($res), true);

        if ($code !== 200) {
            $message = is_array($body) && !empty($body['message']) && is_scalar($body['message']) ? $body['message'] : 'HTTP ' . $code;
            return ['error' => $message, 'http_code' => $code];
        }

        return $this->parse_fraud_payload($body, 'api') + ['http_code' => $code];
    }

    /**
     * Pull counts out of either answer. Keys are matched case-insensitively
     * and a `data` wrapper is unwrapped. The API's known "empty success"
     * (no counts, or all zeros with nothing else) is treated as no answer,
     * so it never reads as a clean customer.
     */
    private function parse_fraud_payload($body, $source)
    {
        if (!is_array($body)) {
            return ['error' => 'Unreadable answer.'];
        }

        $flat = array_change_key_case($body, CASE_LOWER);

        if (isset($flat['data']) && is_array($flat['data'])) {
            $flat = array_change_key_case($flat['data'], CASE_LOWER) + $flat;
        }

        $pick = function ($keys) use ($flat) {
            foreach ($keys as $k) {
                if (isset($flat[$k]) && is_numeric($flat[$k])) {
                    return $flat[$k] + 0;
                }
            }
            return null;
        };

        $delivered = $pick(['total_delivered', 'delivered_count', 'success_parcel', 'delivered']);
        $cancelled = $pick(['total_cancelled', 'cancelled_count', 'total_cancel', 'cancelled_parcel', 'cancelled']);
        $total     = $pick(['total_parcels', 'total_parcel', 'total']);
        $ratio     = $pick(['success_ratio', 'delivery_ratio']);

        $volume = null;
        foreach (['volume_range', 'volume_band'] as $k) {
            if (!empty($flat[$k]) && is_scalar($flat[$k])) {
                $volume = sanitize_text_field((string) $flat[$k]);
                break;
            }
        }

        $frauds = [];
        if (!empty($flat['frauds']) && is_array($flat['frauds'])) {
            foreach ($flat['frauds'] as $report) {
                if (!is_array($report)) continue;
                $frauds[] = [
                    'name'       => isset($report['name']) && is_scalar($report['name']) ? sanitize_text_field($report['name']) : '',
                    'details'    => isset($report['details']) && is_scalar($report['details']) ? sanitize_textarea_field($report['details']) : '',
                    'created_at' => isset($report['created_at']) && is_scalar($report['created_at']) ? sanitize_text_field($report['created_at']) : '',
                ];
            }
        }

        if ($delivered === null && $cancelled === null) {
            return ['error' => $volume ? 'Only a volume range (' . $volume . ') was returned.' : 'No delivery counts in the answer.'];
        }

        /* All zeros from the API with nothing else is the empty success;
           let the panel have a go. A genuinely new number on the panel is
           still reported as 0/0. */
        if ($source === 'api' && !$delivered && !$cancelled && !$total && !$frauds) {
            return ['error' => 'The API answered with zero counts.'];
        }

        return [
            'has_counts'   => true,
            'source'       => $source,
            'delivered'    => (int) $delivered,
            'cancelled'    => (int) $cancelled,
            'total'        => $total !== null ? (int) $total : null,
            'ratio'        => $ratio !== null ? (float) $ratio : null,
            'volume_range' => $volume,
            'frauds'       => $frauds,
        ];
    }

    private function panel_fraud_check($phone, $retry = true)
    {
        $cookies = $this->panel_cookies();

        if (is_string($cookies)) {
            return ['error' => $cookies];
        }

        if ($this->fraud_out_of_time()) {
            return ['error' => 'Timed out.'];
        }

        $res = wp_remote_get($this->panel_url . '/user/frauds/check/' . $phone, [
            'timeout'     => $this->fraud_timeout(),
            'redirection' => 0,
            'cookies'     => $cookies,
            'headers'     => [
                'Accept'           => 'application/json, text/plain, */*',
                'X-Requested-With' => 'XMLHttpRequest',
                'Referer'          => $this->panel_url . '/user/frauds/check',
            ],
        ]);

        if (is_wp_error($res)) {
            return ['error' => $res->get_error_message()];
        }

        $code = (int) wp_remote_retrieve_response_code($res);

        /* Session expired: log in again once. */
        if (in_array($code, [301, 302, 401, 419], true)) {
            delete_transient($this->panel_cookie_key());
            return $retry && !$this->fraud_out_of_time() ? $this->panel_fraud_check($phone, false) : ['error' => 'The merchant panel session was refused.'];
        }

        if ($code !== 200) {
            return ['error' => 'Merchant panel answered HTTP ' . $code . '.'];
        }

        return $this->parse_fraud_payload(json_decode(wp_remote_retrieve_body($res), true), 'panel');
    }

    private function panel_cookie_key()
    {
        return 'cstore_sf_panel_' . md5($this->panel_email);
    }

    /** WP_Http_Cookie[] for a logged-in panel session, or an error string. */
    private function panel_cookies()
    {
        $saved = get_transient($this->panel_cookie_key());

        if (is_array($saved) && $saved) {
            return $this->build_cookies($saved);
        }

        $page = wp_remote_get($this->panel_url . '/login', ['timeout' => $this->fraud_timeout()]);

        if (is_wp_error($page)) {
            return 'Could not open the merchant panel login: ' . $page->get_error_message();
        }

        $html = wp_remote_retrieve_body($page);

        if (!preg_match('/name="_token"\s+value="([^"]+)"/', $html, $m)
            && !preg_match('/<meta\s+name="csrf-token"\s+content="([^"]+)"/', $html, $m)) {
            return 'The merchant panel login page has changed (no CSRF token).';
        }

        $jar = $this->cookie_map(wp_remote_retrieve_cookies($page));

        if ($this->fraud_out_of_time()) {
            return 'Timed out before the merchant panel login.';
        }

        $login = wp_remote_post($this->panel_url . '/login', [
            'timeout'     => $this->fraud_timeout(),
            'redirection' => 0,
            'cookies'     => $this->build_cookies($jar),
            'headers'     => ['Referer' => $this->panel_url . '/login'],
            'body'        => [
                '_token'   => $m[1],
                'email'    => $this->panel_email,
                'password' => $this->panel_password,
            ],
        ]);

        if (is_wp_error($login)) {
            return 'Merchant panel login failed: ' . $login->get_error_message();
        }

        $code = (int) wp_remote_retrieve_response_code($login);
        $location = (string) wp_remote_retrieve_header($login, 'location');

        if (!in_array($code, [301, 302, 303], true) || $location === '' || preg_match('#/login/?($|\?)#', $location)) {
            return 'Merchant panel login was rejected; check the email and password.';
        }

        $jar = array_merge($jar, $this->cookie_map(wp_remote_retrieve_cookies($login)));

        set_transient($this->panel_cookie_key(), $jar, 50 * MINUTE_IN_SECONDS);

        return $this->build_cookies($jar);
    }

    private function cookie_map($cookies)
    {
        $map = [];
        foreach ((array) $cookies as $cookie) {
            if (is_object($cookie) && isset($cookie->name)) {
                $map[$cookie->name] = $cookie->value;
            }
        }
        return $map;
    }

    private function build_cookies($map)
    {
        $cookies = [];
        foreach ($map as $name => $value) {
            $cookies[] = new \WP_Http_Cookie(['name' => $name, 'value' => $value]);
        }
        return $cookies;
    }

    /**
     * CURL Request Handler
     */
    private function request($endpoint, $data = [])
    {
        $url = $this->base_url . $endpoint;

        $headers = [
            "Api-Key: {$this->api_key}",
            "Secret-Key: {$this->secret_key}",
            "Content-Type: application/json"
        ];

        $ch = curl_init($url);

        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_TIMEOUT, 60);

        $response = curl_exec($ch);

        if (curl_errno($ch)) {
            return [
                "status" => false,
                "error" => curl_error($ch)
            ];
        }

        $httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        return [
            "status" => $httpcode == 200,
            "http_code" => $httpcode,
            "response" => json_decode($response, true)
        ];
    }

    /**
     * Create Single Order
     */
    public function createOrder($orderData)
    {
        /*
        Required fields:
        invoice
        recipient_name
        recipient_phone
        recipient_address
        cod_amount
        note (optional)
        */

        return $this->request("/create_order", $orderData);
    }

    /**
     * Create Bulk Orders
     */
    public function createBulkOrder($orders = [])
    {
        /*
        $orders must be an array of order objects
        */

        return $this->request("/create_order/bulk-order", $orders);
    }





    function couriers_webhook_steadfast($data)
    {

        $response = [];
        $settings = get_option('combo_store_settings');


        $couriers = $settings['couriers'] ?? [];
        $webhook_auth_token = $couriers['steadfast']['webhook_auth_token'] ?? '';


        $authorization = isset($data['authorization']) ? $data['authorization'] : '';


        if ($webhook_auth_token != $authorization) {

            $response['error'] = true;
            $response['message'] = 'authorization failed';

            return $response;
        }


        $notification_type = isset($data['notification_type']) ? $data['notification_type'] : '';
        $consignment_id = isset($data['consignment_id']) ? $data['consignment_id'] : '';
        $invoice = isset($data['invoice']) ? $data['invoice'] : '';
        $status = isset($data['status']) ? $data['status'] : '';
        $tracking_message = isset($data['tracking_message']) ? $data['tracking_message'] : '';
        $updated_at = isset($data['updated_at']) ? $data['updated_at'] : '';
        $cod_amount = isset($data['cod_amount']) ? $data['cod_amount'] : '';


        if ($notification_type == 'delivery_status') {
            $ComboStoreOrders = new ComboStoreOrders();


            $prams = [
                'order_id' => $invoice,
                'status' => $status,
                'consignment_id' => $consignment_id,
                'latlng' => null,
                'notes' => $tracking_message,
            ];

            $ComboStoreDeliveries = new ComboStoreDeliveries();
            $ComboStoreDeliveries->insert_tracking($prams);

            $response['tracking'] = true;

            if ($status) {

                $orderPrams = [
                    'id' => $invoice,
                    'status' => $status,
                    'consignment_id' => $consignment_id,
                    'notes' => $tracking_message,
                ];



                $ComboStoreOrders->update_order($orderPrams);
                $response['order'] = true;

                /* The delivery follows Steadfast too (functions-courier.php);
                   that change is noted on the order with the message, so the
                   note below is only for an update that left it as it was. */
                $delivery_status = function_exists('cstore_courier_sync_delivery_status')
                    ? cstore_courier_sync_delivery_status(
                        'steadfast',
                        cstore_courier_webhook_find_delivery('steadfast', (string) $invoice, (string) $consignment_id),
                        $status,
                        (string) $tracking_message,
                        (string) $consignment_id
                    )
                    : '';
                if ($delivery_status !== '') {
                    $response['delivery_status'] = $delivery_status;
                    $response['order_note'] = true;
                }
            }

            if ($status && empty($response['delivery_status'])) {

                /*
                    Same note as the other couriers (cstore_courier_webhook_handle):
                    "Steadfast: delivered - <message> (<consignment>)", in
                    Steadfast's name. It used to be the bare tracking message,
                    signed "Admin", and empty when Steadfast sent no message.
                */
                $note = 'Steadfast: ' . $status;
                if ($tracking_message !== '') {
                    $note .= ' - ' . $tracking_message;
                }
                if ($consignment_id !== '') {
                    $note .= ' (' . $consignment_id . ')';
                }
                $orderNotePrams = [
                    'order_id' => $invoice,
                    'note' => sanitize_text_field($note),
                    'author' => 'Steadfast',
                ];

                $ComboStoreOrders->add_order_note($orderNotePrams);
                $response['order_note'] = true;
            }
        }
        if ($notification_type == 'tracking_update') {

            $prams = [
                'order_id' => $invoice,
                'status' => $status,
                'consignment_id' => $consignment_id,
                'latlng' => null,
                'notes' => $tracking_message,
            ];


            error_log(wp_json_encode($prams));


            $ComboStoreDeliveries = new ComboStoreDeliveries();
            $ComboStoreDeliveries->insert_tracking($prams);

            $response['tracking'] = true;
        }
        if ($notification_type == 'consignment_update') {



            $prams = [
                'order_id' => $invoice,
                'status' => $status,
                'consignment_id' => $consignment_id,
                'latlng' => null,
                'notes' => $tracking_message,
            ];

            $ComboStoreDeliveries = new ComboStoreDeliveries();
            $ComboStoreDeliveries->insert_tracking($prams);

            $response['tracking'] = true;
        }
        if ($notification_type == 'payment_request') {
        }
        if ($notification_type == 'pickup_request') {
        }
        if ($notification_type == 'return_request') {
        }
        if ($notification_type == 'cancel_request') {
        }


        return $response;
    }






    function cstore_send_to_courier_steadfast($data)
    {
        $response = [];
        $order_id = isset($data['order_id']) ? $data['order_id'] : '';

        if ($order_id) {

            $ComboStoreOrders = new ComboStoreOrders();

            $orderData = $ComboStoreOrders->get_order($order_id);

            $order_items = isset($orderData['order_items']) ? $orderData['order_items'] : [];
            $item_description = '';

            foreach ($order_items as $order_item) {
                $product_id  = isset($order_item->product_id) ? $order_item->product_id : '';
                $product_name  = get_the_title($product_id);
                $quantity  = isset($order_item->quantity) ? $order_item->quantity : '';
                $price  = isset($order_item->price) ? $order_item->price : '';
                $delivery_type  = isset($order_item->delivery_type) ? $order_item->delivery_type : '';
                $alternative_phone  = isset($order_item->alternative_phone) ? $order_item->alternative_phone : '';

                $item_description .= $product_name . ' X ' . $quantity . ', \n';
            }


            $order = [
                "invoice" => $order_id,
                "recipient_name" => $orderData['billing_name'],
                "recipient_phone" => $orderData['billing_phone'],
                "alternative_phone" => $orderData['alternative_phone'],
                "recipient_email" => $orderData['billing_email'],
                "recipient_address" => $orderData['billing_address'],
                "cod_amount" => $orderData['total_amount'],
                "note" => $orderData['note'],
                "item_description" => $item_description,
                "delivery_type" => $delivery_type,
                "total_lot" => $quantity,
            ];



            $steadfast_response = $this->createOrder($order);


            $status = isset($steadfast_response['status']) ? $steadfast_response['status'] : false;

            if ($status == true) {

                $response_args = isset($steadfast_response['response']) ? $steadfast_response['response'] : [];
                $consignment = isset($response_args['consignment']) ? $response_args['consignment'] : [];
                $errors   = isset($consignment['errors']) ? $consignment['errors'] : [];

                if ($errors) {
                    $response['success'] = false;
                    $response['message'] = 'Order sent to courier failed';
                    $response['errors'] = $errors;
                    return $response;
                }

                $tracking_code   = isset($consignment['tracking_code']) ? $consignment['tracking_code'] : '';
                $consignment_id   = isset($consignment['consignment_id']) ? $consignment['consignment_id'] : '';
                $tracking_link   = isset($consignment['tracking_link']) ? $consignment['tracking_link'] : '';

                $response['status'] = 'success';
                $response['message'] = 'Order sent to courier successfully';
                $response['consignment_id'] = $consignment_id;
                $response['tracking_code'] = $tracking_code;
                $response['tracking_link'] = $tracking_link;

                $ComboStoreDeliveries = new ComboStoreDeliveries();

                $newDelivery = [
                    'customer_id' => $orderData['userid'],
                    'order_id' => $order_id,
                    'rider_id' => '',
                    'status' => 'started',
                    'courier' => 'steadfast',
                    'consignment_id' => $consignment_id,
                    'tracking_code' => $tracking_code,
                    'tracking_link' => $tracking_link,
                    'courier_data' => $consignment,
                ];


                $new_delivery = $ComboStoreDeliveries->create_delivery($newDelivery);
            }
        }

        return $response;
    }
}
