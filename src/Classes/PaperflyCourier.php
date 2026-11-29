<?php

namespace ComboStore\Classes;

if (!defined('ABSPATH')) exit; // if direct access

use Exception;

/**
 * Paperfly courier (Bangladesh) merchant API client.
 *
 * Settings come from settings.couriers.paperfly (dashboard → Settings → Couriers):
 * sandbox, username, password, paperfly_key, merchant_code, store_name,
 * pickup_name, pickup_address, pickup_thana, pickup_district, pickup_phone.
 *
 * UNVERIFIED: the base URLs, paths and field names below follow Paperfly's
 * merchant API as known, not a fetched copy of their docs. Check them against a
 * test order before going live. Everything API-specific lives in this class.
 */
class PaperflyCourier
{
    use CourierFraudTrait;

    const PANEL_API = 'https://go-app.paperfly.com.bd/merchant/api/react';
    const PANEL_ORIGIN = 'https://go.paperfly.com.bd';

    /** The smart-check key: couriers.paperfly.smart_check_key, else the merchant API key. */
    private function smart_check_key()
    {
        $settings = get_option('combo_store_settings', []);
        $key = trim((string) ($settings['couriers']['paperfly']['smart_check_key'] ?? ''));
        return $key !== '' ? $key : $this->paperfly_key;
    }

    /** Can the delivery-history lookup run? Merchant panel login + a paperflykey. */
    public function fraud_check_available()
    {
        return $this->username !== '' && $this->password !== '' && $this->smart_check_key() !== '';
    }

    /**
     * A phone's Paperfly delivery history from the merchant panel's Smart
     * Check (go.paperfly.com.bd): log in at authentication/login_using_password.php
     * with the merchant username/password, then POST
     * smart-check/smart-check-v2.php?search_text=<phone> with the bearer
     * token and a `paperflykey` header. Answer: total, delivered, partial,
     * returned, and smart_check { delivery_rate, label, note }.
     *
     * The panel's own web app sends a fixed paperflykey of its own; this
     * sends the merchant's key (or the "Fraud check: smart-check key"
     * setting when one is saved). If Paperfly refuses it, that is the field
     * to fill.
     */
    public function fraud_check($phone, $force = false)
    {
        $phone = $this->fraud_normalize_phone($phone);

        if (!$phone) {
            return ['success' => false, 'message' => 'Enter a valid Bangladeshi mobile number (01XXXXXXXXX).'];
        }

        if (!$this->fraud_check_available()) {
            return ['success' => false, 'message' => 'Paperfly is not set up: add the merchant username, password and Paperfly key in Settings -> Couriers -> Paperfly.'];
        }

        $cache_key = 'cstore_paperfly_fraud_' . md5($phone);
        if ($cached = $this->fraud_cached($cache_key, $force)) {
            return $cached;
        }

        $data = null;
        $last = '';

        for ($attempt = 0; $attempt < 2 && !$this->fraud_out_of_time(); $attempt++) {
            $token = $this->panel_token($attempt > 0);

            if (!$token) {
                return ['success' => false, 'phone' => $phone, 'message' => 'Paperfly merchant panel login failed; check the username and password.'];
            }

            $res = wp_remote_post(self::PANEL_API . '/smart-check/smart-check-v2.php?search_text=' . rawurlencode($phone), [
                'timeout' => $this->fraud_timeout(),
                'headers' => $this->fraud_browser_headers(self::PANEL_ORIGIN, [
                    'Content-Type'  => 'application/json',
                    'Authorization' => 'Bearer ' . $token,
                    'paperflykey'   => $this->smart_check_key(),
                ]),
                'body' => wp_json_encode(['search_text' => $phone]),
            ]);

            if (is_wp_error($res)) {
                return ['success' => false, 'phone' => $phone, 'message' => 'Paperfly: ' . $res->get_error_message()];
            }

            $code = (int) wp_remote_retrieve_response_code($res);
            $body = json_decode(wp_remote_retrieve_body($res), true);

            if ($code === 200 && is_array($body)) {
                $data = $body;
                break;
            }

            /* Anything else: drop the token and try once more. */
            $last = is_array($body) && !empty($body['message']) && is_scalar($body['message']) ? $body['message'] : 'HTTP ' . $code;
        }

        if (!$data) {
            return ['success' => false, 'phone' => $phone, 'message' => 'Paperfly: ' . ($last !== '' ? $last : 'no answer') . ' (if the key is refused, set "Fraud check: smart-check key").'];
        }

        if (isset($data['data']) && is_array($data['data']) && !isset($data['total'])) {
            $data = $data['data'] + $data;
        }

        $total     = $this->fraud_first_number([$data], ['total', 'total_parcel', 'total_order']);
        $delivered = $this->fraud_first_number([$data], ['delivered', 'total_delivered']);

        if ($total === null && $delivered === null) {
            return ['success' => false, 'phone' => $phone, 'message' => 'Paperfly returned no delivery counts.'];
        }

        $smart = isset($data['smart_check']) && is_array($data['smart_check']) ? $data['smart_check'] : [];

        return $this->fraud_result($cache_key, $phone, 'Paperfly', 'paperfly_panel', $total, $delivered, [
            'partial'  => isset($data['partial']) && is_numeric($data['partial']) ? (int) $data['partial'] : null,
            'returned' => isset($data['returned']) && is_numeric($data['returned']) ? (int) $data['returned'] : null,
            'rating'   => isset($smart['label']) && is_scalar($smart['label']) ? sanitize_text_field((string) $smart['label']) : null,
            'note'     => isset($smart['note']) && is_scalar($smart['note']) ? sanitize_text_field((string) $smart['note']) : null,
        ]);
    }

    /** Merchant panel bearer token, cached 50 minutes. */
    private function panel_token($fresh = false)
    {
        $key = 'cstore_paperfly_panel_' . md5($this->username);

        if (!$fresh) {
            $token = get_transient($key);
            if (is_string($token) && $token !== '') {
                return $token;
            }
        }

        delete_transient($key);

        $res = wp_remote_post(self::PANEL_API . '/authentication/login_using_password.php', [
            'timeout' => $this->fraud_timeout(),
            'headers' => $this->fraud_browser_headers(self::PANEL_ORIGIN, ['Content-Type' => 'application/json']),
            'body'    => wp_json_encode(['username' => $this->username, 'password' => $this->password]),
        ]);

        if (is_wp_error($res) || (int) wp_remote_retrieve_response_code($res) !== 200) {
            return '';
        }

        $body = json_decode(wp_remote_retrieve_body($res), true);
        $token = $body['token'] ?? ($body['user']['token'] ?? '');
        $token = is_string($token) ? trim($token) : '';

        if ($token !== '') {
            set_transient($key, $token, 50 * MINUTE_IN_SECONDS);
        }

        return $token;
    }

    const SANDBOX_URL = 'https://sandbox.paperfly.com.bd';
    const LIVE_URL    = 'https://api.paperfly.com.bd';

    const NEW_ORDER_PATH = '/merchant/api/service/new_order.php';
    const TRACKING_PATH  = '/API-Order-Tracking/';

    private $username;
    private $password;
    private $paperfly_key;
    private $base_url;
    private $config;

    private static $hooks_added = false;

    public function __construct()
    {
        $settings = get_option('combo_store_settings', []);
        $paperfly = $settings['couriers']['paperfly'] ?? [];

        $sandbox        = filter_var($paperfly['sandbox'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $this->base_url = $sandbox ? self::SANDBOX_URL : self::LIVE_URL;

        $clean = function ($key) use ($paperfly) {
            return trim(wp_unslash((string) ($paperfly[$key] ?? '')));
        };

        $this->username     = $clean('username');
        $this->password     = wp_unslash((string) ($paperfly['password'] ?? '')); // not trimmed on purpose
        $this->paperfly_key = $clean('paperfly_key');

        $this->config = [
            'merchant_code'   => $clean('merchant_code'),
            'store_name'      => $clean('store_name'),
            'pickup_name'     => $clean('pickup_name'),
            'pickup_address'  => $clean('pickup_address'),
            'pickup_thana'    => $clean('pickup_thana'),
            'pickup_district' => $clean('pickup_district'),
            'pickup_phone'    => $clean('pickup_phone'),
        ];

        // Once per request, however many times the class is instantiated.
        if (!self::$hooks_added) {
            self::$hooks_added = true;
            add_filter('cstore_send_to_courier_paperfly', array($this, 'cstore_send_to_courier_paperfly'));
            add_filter('couriers_webhook_paperfly', array($this, 'couriers_webhook_paperfly'));
        }
    }

    /**
     * Paperfly webhook (filter couriers_webhook_paperfly).
     * UNVERIFIED payload: field names are tolerant guesses.
     * Webhook URL: .../api/couriers-webhook?courier=paperfly&token=<token>
     */
    public function couriers_webhook_paperfly($data)
    {
        return \cstore_courier_webhook_handle('paperfly', $data, [
            'order_keys'       => ['merchantOrderReference', 'ReferenceNumber', 'reference_number', 'merchant_order_id'],
            'consignment_keys' => ['tracking_number', 'trackingNumber', 'orderId', 'consignment_id'],
            'status_keys'      => ['status', 'event', 'orderStatus', 'delivery_status'],
            'message_keys'     => ['message', 'remarks', 'note'],
        ]);
    }

    /**
     * Send an order to Paperfly (filter cstore_send_to_courier_paperfly).
     *
     * $data (courierData from the dashboard): order_id, plus optional
     * delivery_option (regular|express), customer_thana, customer_district
     * (defaults to the billing city), max_weight (kg), product_size_weight (standard).
     */
    public function cstore_send_to_courier_paperfly($data)
    {
        $response = [];
        $order_id = isset($data['order_id']) ? absint($data['order_id']) : 0;

        if (!$order_id) {
            return ['success' => false, 'message' => 'Order id is required', 'errors' => []];
        }

        $ComboStoreProduct = new ComboStoreProduct();
        $ComboStoreOrders = new ComboStoreOrders();
        $orderData = $ComboStoreOrders->get_order($order_id);

        if (empty($orderData)) {
            return ['success' => false, 'message' => 'Order not found', 'errors' => []];
        }

        $order_items = isset($orderData['order_items']) ? $orderData['order_items'] : [];

        $item_description = [];
        $total_weight = 0; // product weight is a plain decimal, treated as kg

        foreach ($order_items as $order_item) {
            $product_id = isset($order_item->product_id) ? $order_item->product_id : '';
            $quantity = isset($order_item->quantity) ? (int) $order_item->quantity : 1;
            $get_product = $ComboStoreProduct->get_product(['product_id' => $product_id]);

            $total_weight += ((float) ($get_product->weight ?? 0)) * $quantity;

            $product_name = trim(preg_replace('/\s+/', ' ', html_entity_decode(get_the_title($product_id))));
            $item_description[] = $product_name . ' X ' . $quantity;
        }

        $max_weight = isset($data['max_weight']) && $data['max_weight'] !== '' ? (float) $data['max_weight'] : $total_weight;
        if ($max_weight <= 0) {
            $max_weight = 0.5;
        }

        $customer_district = isset($data['customer_district']) && $data['customer_district'] !== ''
            ? sanitize_text_field($data['customer_district'])
            : (string) ($orderData['billing_city'] ?? '');
        $customer_thana = isset($data['customer_thana']) ? sanitize_text_field($data['customer_thana']) : '';

        if ($customer_district === '' || $customer_thana === '') {
            return [
                'success' => false,
                'message' => 'Paperfly needs the customer thana and district. Enter them and try again.',
                'errors' => [],
            ];
        }

        $delivery_option = isset($data['delivery_option']) && $data['delivery_option'] === 'express' ? 'express' : 'regular';

        $order = [
            "merchantCode" => $this->get_config('merchant_code'),
            "merchantOrderReference" => (string) $order_id,
            "storeName" => $this->get_config('store_name'),
            "pickMerchantName" => $this->get_config('pickup_name'),
            "pickMerchantAddress" => $this->get_config('pickup_address'),
            "pickMerchantThana" => $this->get_config('pickup_thana'),
            "pickMerchantDistrict" => $this->get_config('pickup_district'),
            "pickupMerchantPhone" => $this->get_config('pickup_phone'),
            "productSizeWeight" => isset($data['product_size_weight']) && $data['product_size_weight'] !== '' ? sanitize_text_field($data['product_size_weight']) : 'standard',
            "productBrief" => implode(', ', $item_description),
            "packagePrice" => (string) ((float) ($orderData['total_amount'] ?? 0)),
            "deliveryOption" => $delivery_option,
            "custname" => $orderData['billing_name'] ?? '',
            "custaddress" => $orderData['billing_address'] ?? '',
            "customerThana" => $customer_thana,
            "customerDistrict" => $customer_district,
            "custPhone" => $orderData['billing_phone'] ?? '',
            "max_weight" => (string) $max_weight,
        ];

        try {
            $paperfly_response = $this->createOrder($order);
        } catch (Exception $e) {
            return ['success' => false, 'message' => $e->getMessage(), 'errors' => []];
        }

        $success = $paperfly_response['success'] ?? [];
        $tracking_code = is_array($success) && isset($success['tracking_number']) ? (string) $success['tracking_number'] : '';

        if ((int) ($paperfly_response['response_code'] ?? 0) !== 200 || $tracking_code === '') {
            $error = $paperfly_response['error'] ?? [];
            return [
                'success' => false,
                'message' => is_array($error) && !empty($error['message']) ? $error['message'] : 'Order sent to courier failed',
                'errors' => is_array($error) ? $error : [$error],
            ];
        }

        // Paperfly has no separate consignment id; the tracking number is the reference.
        $consignment_id = $tracking_code;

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
            'courier' => 'paperfly',
            'consignment_id' => $consignment_id,
            'tracking_code' => $tracking_code,
            'courier_data' => $success,
        ]);

        return $response;
    }

    /** Merchant code and pickup details from settings. */
    public function get_config($key)
    {
        return $this->config[$key] ?? '';
    }

    /** Create a parcel. */
    public function createOrder($data)
    {
        return $this->request('POST', self::NEW_ORDER_PATH, $data);
    }

    /** Track an order by its merchant reference (our order id). */
    public function trackOrder($reference)
    {
        return $this->request('POST', self::TRACKING_PATH, [
            'ReferenceNumber' => (string) $reference,
            'merchantCode'    => $this->config['merchant_code'],
        ]);
    }

    private function request($method, $path, $data = [])
    {
        if ($this->username === '' || $this->password === '' || $this->paperfly_key === '') {
            throw new Exception('Paperfly credentials are missing.');
        }

        $args = [
            'method'  => $method,
            'timeout' => 30,
            'headers' => [
                'Content-Type'  => 'application/json',
                'Accept'        => 'application/json',
                'Authorization' => 'Basic ' . base64_encode($this->username . ':' . $this->password),
                'paperflykey'   => $this->paperfly_key,
            ],
        ];

        if ($method !== 'GET' && !empty($data)) {
            $args['body'] = wp_json_encode($data);
        }

        $result = wp_remote_request($this->base_url . $path, $args);

        if (is_wp_error($result)) {
            throw new Exception('Paperfly request failed: ' . esc_html($result->get_error_message()));
        }

        $status  = (int) wp_remote_retrieve_response_code($result);
        $body    = wp_remote_retrieve_body($result);
        $decoded = json_decode($body, true);

        if ($status >= 400) {
            $message = $decoded['error']['message'] ?? ($decoded['message'] ?? $body);
            throw new Exception('Paperfly API error (' . $status . '): ' . esc_html(is_string($message) ? $message : wp_json_encode($message)));
        }

        return is_array($decoded) ? $decoded : [];
    }
}
