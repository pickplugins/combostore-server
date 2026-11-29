<?php

namespace ComboStore\Classes;

if (!defined('ABSPATH')) exit; // if direct access

use Exception;

class PathaoCourier
{
    use CourierFraudTrait;

    const PANEL_URL = 'https://merchant.pathao.com';

    /** Can the delivery-history lookup run? It logs into the merchant panel with the saved username/password. */
    public function fraud_check_available()
    {
        return $this->username !== '' && $this->password !== '';
    }

    /**
     * A phone's Pathao delivery history, from the merchant panel's own
     * customer check (POST /api/v1/user/success after POST /api/v1/login with
     * the merchant username/password - the same ones the courier API uses).
     *
     * Counts sit under data.customer.* (older answers) or data.*. Pathao has
     * been moving to rating tiers (excellent/good/regular/new/fraud
     * customer) and may hide the counts (show_count false); then the result
     * is a rating with has_counts false - never an invented 0/0.
     */
    public function fraud_check($phone, $force = false)
    {
        $phone = $this->fraud_normalize_phone($phone);

        if (!$phone) {
            return ['success' => false, 'message' => 'Enter a valid Bangladeshi mobile number (01XXXXXXXXX).'];
        }

        if (!$this->fraud_check_available()) {
            return ['success' => false, 'message' => 'Pathao is not set up: add the merchant username and password in Settings -> Couriers -> Pathao.'];
        }

        $cache_key = 'cstore_pathao_fraud_' . md5($phone);
        if ($cached = $this->fraud_cached($cache_key, $force)) {
            return $cached;
        }

        $answer = null;

        for ($attempt = 0; $attempt < 2 && !$this->fraud_out_of_time(); $attempt++) {
            $token = $this->panel_token($attempt > 0);

            if (!$token) {
                return ['success' => false, 'phone' => $phone, 'message' => 'Pathao merchant panel login failed; check the username and password.'];
            }

            $res = wp_remote_post(self::PANEL_URL . '/api/v1/user/success', [
                'timeout' => $this->fraud_timeout(),
                'headers' => $this->fraud_browser_headers(self::PANEL_URL, [
                    'Content-Type'  => 'application/json',
                    'Authorization' => 'Bearer ' . $token,
                ]),
                'body' => wp_json_encode(['phone' => $phone]),
            ]);

            if (is_wp_error($res)) {
                return ['success' => false, 'phone' => $phone, 'message' => 'Pathao: ' . $res->get_error_message()];
            }

            $code = (int) wp_remote_retrieve_response_code($res);

            if ($code === 401) {
                continue; // expired token: log in again once
            }

            $answer = json_decode(wp_remote_retrieve_body($res), true);

            if ($code !== 200) {
                $message = is_array($answer) && !empty($answer['message']) && is_scalar($answer['message']) ? $answer['message'] : 'HTTP ' . $code;
                return ['success' => false, 'phone' => $phone, 'message' => 'Pathao: ' . $message];
            }

            break;
        }

        $data = is_array($answer) && isset($answer['data']) && is_array($answer['data']) ? $answer['data'] : null;

        if (!$data) {
            return ['success' => false, 'phone' => $phone, 'message' => 'Pathao did not return a customer record.'];
        }

        $customer = isset($data['customer']) && is_array($data['customer']) ? $data['customer'] : [];
        $show_count = !array_key_exists('show_count', $data) || $data['show_count'] !== false;

        $success = $show_count ? $this->fraud_first_number([$customer, $data], ['successful_delivery', 'successful_deliveries', 'success', 'delivered', 'total_delivered']) : null;
        $total   = $show_count ? $this->fraud_first_number([$customer, $data], ['total_delivery', 'total_deliveries', 'total', 'total_parcel', 'total_order']) : null;

        $rating = $data['customer_rating'] ?? ($customer['rating'] ?? null);
        /* "Fraud Customer" / "fraud-customer" read as fraud_customer too. */
        $rating = is_string($rating) && trim($rating) !== '' ? sanitize_key(preg_replace('/[\s\-]+/', '_', trim($rating))) : null;
        $risks = [
            'excellent_customer' => 'low',
            'good_customer'      => 'low',
            'regular_customer'   => 'medium',
            'new_customer'       => 'medium',
            'fraud_customer'     => 'high',
        ];

        if ($success === null && $total === null && !$rating) {
            return ['success' => false, 'phone' => $phone, 'message' => 'Pathao returned no delivery counts or rating.'];
        }

        return $this->fraud_result($cache_key, $phone, 'Pathao', 'pathao_panel', $total, $success, [
            'rating' => $rating,
            'risk'   => $rating && isset($risks[$rating]) ? $risks[$rating] : null,
        ]);
    }

    /** Merchant panel bearer token, cached 50 minutes. */
    private function panel_token($fresh = false)
    {
        $key = 'cstore_pathao_panel_' . md5($this->username);

        if (!$fresh) {
            $token = get_transient($key);
            if (is_string($token) && $token !== '') {
                return $token;
            }
        }

        delete_transient($key);

        $res = wp_remote_post(self::PANEL_URL . '/api/v1/login', [
            'timeout' => $this->fraud_timeout(),
            'headers' => $this->fraud_browser_headers(self::PANEL_URL, ['Content-Type' => 'application/json']),
            'body'    => wp_json_encode(['username' => $this->username, 'password' => $this->password]),
        ]);

        if (is_wp_error($res) || (int) wp_remote_retrieve_response_code($res) !== 200) {
            return '';
        }

        $body = json_decode(wp_remote_retrieve_body($res), true);
        $token = is_array($body) && isset($body['access_token']) && is_string($body['access_token']) ? trim($body['access_token']) : '';

        if ($token !== '') {
            set_transient($key, $token, 50 * MINUTE_IN_SECONDS);
        }

        return $token;
    }

    const SANDBOX_URL = 'https://courier-api-sandbox.pathao.com';
    const LIVE_URL    = 'https://api-hermes.pathao.com';

    private $client_id;
    private $client_secret;
    private $username;
    private $password;
    private $base_url;
    private $sandbox;
    private $access_token;
    private $store_id;

    private static $hooks_added = false;

    public function __construct()
    {
        $settings = get_option('combo_store_settings', []);
        $pathao   = $settings['couriers']['pathao'] ?? [];

        // "0", "false", "" — সবই সঠিকভাবে false হবে
        $this->sandbox  = filter_var($pathao['sandbox'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $this->base_url = $this->sandbox ? self::SANDBOX_URL : self::LIVE_URL;

        // wp_unslash: WordPress $_POST-এ slash যোগ করে (' " \ থাকলে পাসওয়ার্ড বদলে যায়)
        // trim: কপি-পেস্টের সময় আসা স্পেস/নিউলাইন বাদ
        $this->client_id     = trim(wp_unslash((string) ($pathao['client_id'] ?? '')));
        $this->client_secret = trim(wp_unslash((string) ($pathao['client_secret'] ?? '')));
        $this->username      = trim(wp_unslash((string) ($pathao['username'] ?? '')));
        $this->password      = wp_unslash((string) ($pathao['password'] ?? '')); // পাসওয়ার্ড trim করা হয়নি ইচ্ছাকৃতভাবে

        // ⚠️ আগের কোডে error_log(wp_json_encode($pathao)) ছিল — এতে client_secret ও
        // পাসওয়ার্ড debug.log-এ plain text-এ লেখা হচ্ছিল। সরিয়ে দেওয়া হয়েছে।

        // settings.couriers is where the dashboard saves; settings.courier is the old key.
        $legacy         = $settings['courier']['pathao'] ?? [];
        $this->store_id = trim((string) ($pathao['store_id'] ?? ($legacy['store_id'] ?? '')));

        // Once per request, however many times the class is instantiated.
        if (!self::$hooks_added) {
            self::$hooks_added = true;
            add_filter('cstore_send_to_courier_pathao', array($this, 'cstore_send_to_courier_pathao'));
            add_filter('couriers_webhook_pathao', array($this, 'couriers_webhook_pathao'));
        }
    }

    /**
     * Pathao webhook (filter couriers_webhook_pathao). Signature header
     * X-PATHAO-Signature = the webhook secret set in the Pathao merchant panel
     * (same value as webhook_auth_token here). Pathao wants 202 and the
     * integration-secret header on every reply, or it rejects the URL.
     */
    public function couriers_webhook_pathao($data)
    {
        return \cstore_courier_webhook_handle('pathao', $data, [
            'signature_headers' => ['x_pathao_signature'],
            'order_keys'        => ['merchant_order_id'],
            'consignment_keys'  => ['consignment_id'],
            'status_keys'       => ['event', 'order_status'],
            'message_keys'      => ['reason', 'message'],
            'ignore_statuses'   => ['webhook_integration'],
            'http_status'       => 202,
            'http_headers'      => [
                'X-Pathao-Merchant-Webhook-Integration-Secret' => 'f3992ecc-59da-4cbe-a049-a13da2018d51',
            ],
        ]);
    }

    /**
     * Send a ComboStore order to Pathao (filter cstore_send_to_courier_pathao).
     *
     * $data (courierData from the dashboard): order_id, item_type, delivery_type.
     */
    public function cstore_send_to_courier_pathao($data)
    {
        $response = [];
        $order_id = isset($data['order_id']) ? $data['order_id'] : '';
        $item_type = isset($data['item_type']) ? $data['item_type'] : 2;
        $delivery_type = isset($data['delivery_type']) ? $data['delivery_type'] : '48';

        if (!$order_id) {
            return $response;
        }

        $ComboStoreProduct = new ComboStoreProduct();
        $ComboStoreOrders = new ComboStoreOrders();

        $orderData = $ComboStoreOrders->get_order($order_id);

        $order_items = isset($orderData['order_items']) ? $orderData['order_items'] : [];

        $item_description = '';
        $total_weight = 0;
        $total_quantity = 0;

        foreach ($order_items as $order_item) {
            $product_id = isset($order_item->product_id) ? $order_item->product_id : '';
            $quantity = isset($order_item->quantity) ? (int) $order_item->quantity : 0;
            $get_product = $ComboStoreProduct->get_product(['product_id' => $product_id]);

            $total_weight += ((float) ($get_product->weight ?? 0)) * $quantity;
            $total_quantity += $quantity;

            $product_name = trim(preg_replace('/\s+/', ' ', html_entity_decode(get_the_title($product_id))));
            $item_description .= $product_name . ' X ' . $quantity . ',';
        }

        $order = [
            "store_id" => $this->store_id,
            "merchant_order_id" => $order_id,
            "recipient_name" => $orderData['billing_name'],
            "recipient_phone" => $orderData['billing_phone'],
            "recipient_email" => $orderData['billing_email'],
            "recipient_address" => $orderData['billing_address'],
            "amount_to_collect" => $orderData['total_amount'],
            "item_weight" => $total_weight,
            "item_quantity" => $total_quantity,
            "item_type" => $item_type,
            "note" => '',
            "item_description" => $item_description,
            "delivery_type" => $delivery_type,
        ];

        try {
            $pathao_response = $this->createOrder($order);
        } catch (Exception $e) {
            return ['success' => false, 'message' => $e->getMessage(), 'errors' => []];
        }

        $type = isset($pathao_response['type']) ? $pathao_response['type'] : false;

        if ($type != 'success') {
            $response['success'] = false;
            $response['message'] = 'Order sent to courier failed';
            $response['errors'] = [];
            return $response;
        }

        $result = isset($pathao_response['data']) ? $pathao_response['data'] : [];

        $consignment_id = isset($result['consignment_id']) ? $result['consignment_id'] : '';
        $tracking_code = isset($result['tracking_code']) ? $result['tracking_code'] : '';

        $response['status'] = 'success';
        $response['message'] = 'Order sent to courier successfully';
        $response['consignment_id'] = $consignment_id;
        $response['tracking_code'] = $tracking_code;

        $ComboStoreDeliveries = new ComboStoreDeliveries();
        $ComboStoreDeliveries->create_delivery([
            'customer_id' => $orderData['userid'],
            'order_id' => $order_id,
            'rider_id' => '',
            'status' => 'started',
            'courier' => 'pathao',
            'consignment_id' => $consignment_id,
            'tracking_code' => $tracking_code,
            'courier_data' => $result,
        ]);

        return $response;
    }

    /**
     * Token cache key — মোড ও client_id অনুযায়ী আলাদা
     */
    private function token_cache_key()
    {
        return 'combo_store_pathao_token_' . md5(($this->sandbox ? 'sandbox' : 'live') . '|' . $this->client_id);
    }

    /**
     * Generate Access Token (cache সহ — প্রতি অর্ডারে নতুন token নেওয়ার দরকার নেই)
     */
    public function authenticate($force = false)
    {
        $cache_key = $this->token_cache_key();

        if (!$force) {
            $cached = get_transient($cache_key);
            if ($cached) {
                $this->access_token = $cached;
                return $this->access_token;
            }
        }

        if ($this->client_id === '' || $this->client_secret === '' || $this->username === '' || $this->password === '') {
            throw new Exception('Pathao credentials are missing.');
        }

        $response = $this->request('POST', '/aladdin/api/v1/issue-token', [
            'client_id'     => $this->client_id,
            'client_secret' => $this->client_secret,
            'grant_type'    => 'password',
            'username'      => $this->username,
            'password'      => $this->password,
        ], false);

        if (empty($response['access_token'])) {
            throw new Exception('Pathao authentication failed: ' . esc_html(wp_json_encode($response)));
        }

        $this->access_token = $response['access_token'];

        // expires_in সেকেন্ডে আসে; একটু আগেই মেয়াদ শেষ ধরে নিচ্ছি
        $ttl = isset($response['expires_in']) ? max(60, (int) $response['expires_in'] - 300) : DAY_IN_SECONDS;
        set_transient($cache_key, $this->access_token, $ttl);

        return $this->access_token;
    }

    /**
     * Create Single Order
     */
    public function createOrder($orderData)
    {
        return $this->authorized_request('POST', '/aladdin/api/v1/orders', $orderData);
    }

    /**
     * Create Bulk Orders
     */
    public function createBulkOrder($orders = [])
    {
        return $this->authorized_request('POST', '/aladdin/api/v1/orders/bulk', ['orders' => $orders]);
    }

    /**
     * Token লাগানো request; 401 এলে একবার নতুন token নিয়ে আবার চেষ্টা করে
     */
    private function authorized_request($method, $path, $data = [])
    {
        if (!$this->access_token) {
            $this->authenticate();
        }

        try {
            return $this->request($method, $path, $data, true);
        } catch (Exception $e) {
            if ($e->getCode() === 401) {
                delete_transient($this->token_cache_key());
                $this->authenticate(true);
                return $this->request($method, $path, $data, true);
            }
            throw $e;
        }
    }

    /**
     * HTTP Request Handler (WordPress HTTP API — raw cURL-এর বদলে)
     */
    private function request($method, $path, $data = [], $auth = true)
    {
        $headers = [
            'Content-Type' => 'application/json; charset=UTF-8',
            'Accept'       => 'application/json',
        ];

        if ($auth && $this->access_token) {
            $headers['Authorization'] = 'Bearer ' . $this->access_token;
        }

        $args = [
            'method'  => $method,
            'headers' => $headers,
            'timeout' => 30,
        ];

        if (!empty($data)) {
            $args['body'] = wp_json_encode($data);
        }

        $response = wp_remote_request($this->base_url . $path, $args);

        if (is_wp_error($response)) {
            throw new Exception('Pathao HTTP error: ' . esc_html($response->get_error_message()));
        }

        $status  = (int) wp_remote_retrieve_response_code($response);
        $body    = wp_remote_retrieve_body($response);
        $decoded = json_decode($body, true);

        if ($status >= 400) {
            // 52x = Cloudflare: Pathao-র সার্ভার সাড়া দেয়নি, আপনার কোডের সমস্যা নয়
            if ($status >= 520 && $status <= 527) {
                throw new Exception(
                    esc_html(sprintf('Pathao server unreachable (Cloudflare %d). Try again later.', $status)),
                    $status // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
                );
            }

            $message = is_array($decoded) && isset($decoded['message']) ? $decoded['message'] : $body;

            throw new Exception(
                esc_html(sprintf('Pathao API error (%d): %s', $status, $message)),
                $status // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            );
        }

        return $decoded;
    }
}
