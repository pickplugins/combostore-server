<?php

namespace ComboStore\Classes;


if (!defined('ABSPATH')) exit;  // if direct access

use Exception;



class RedxCourier
{
    use CourierFraudTrait;

    private $panel_phone = '';
    private $panel_password = '';

    /** Can the delivery-history lookup run? It needs the merchant panel login (couriers.redx.panel_phone / panel_password). */
    public function fraud_check_available()
    {
        $this->load_panel_login();
        return $this->panel_phone !== '' && $this->panel_password !== '';
    }

    private function load_panel_login()
    {
        $settings = get_option('combo_store_settings');
        $redx = $settings['couriers']['redx'] ?? [];
        $this->panel_phone = $this->fraud_normalize_phone($redx['panel_phone'] ?? '');
        $this->panel_password = isset($redx['panel_password']) ? (string) $redx['panel_password'] : '';
    }

    /**
     * A phone's RedX delivery history, from the merchant panel's customer
     * success/return rate (GET redx.com.bd/api/redx_se/admin/parcel/
     * customer-success-return-rate?phoneNumber=8801...) after logging in at
     * api.redx.com.bd/v4/auth/login with the panel phone (88-prefixed) and
     * password. The open API token cannot read it. Answer:
     * data.totalParcels, data.deliveredParcels (returns = the rest).
     */
    public function fraud_check($phone, $force = false)
    {
        $phone = $this->fraud_normalize_phone($phone);

        if (!$phone) {
            return ['success' => false, 'message' => 'Enter a valid Bangladeshi mobile number (01XXXXXXXXX).'];
        }

        if (!$this->fraud_check_available()) {
            return ['success' => false, 'message' => 'RedX fraud check is not set up: add the merchant panel phone and password in Settings -> Couriers -> RedX.'];
        }

        $cache_key = 'cstore_redx_fraud_' . md5($phone);
        if ($cached = $this->fraud_cached($cache_key, $force)) {
            return $cached;
        }

        $origin = 'https://redx.com.bd';
        $answer = null;

        for ($attempt = 0; $attempt < 2 && !$this->fraud_out_of_time(); $attempt++) {
            $token = $this->panel_token($attempt > 0);

            if (!$token) {
                return ['success' => false, 'phone' => $phone, 'message' => 'RedX merchant panel login failed; check the panel phone and password.'];
            }

            $res = wp_remote_get($origin . '/api/redx_se/admin/parcel/customer-success-return-rate?phoneNumber=88' . $phone, [
                'timeout' => $this->fraud_timeout(),
                'headers' => $this->fraud_browser_headers($origin, [
                    'Content-Type'  => 'application/json',
                    'Authorization' => 'Bearer ' . $token,
                ]),
            ]);

            if (is_wp_error($res)) {
                return ['success' => false, 'phone' => $phone, 'message' => 'RedX: ' . $res->get_error_message()];
            }

            $code = (int) wp_remote_retrieve_response_code($res);

            if ($code === 401) {
                continue; // expired token: log in again once
            }

            if ($code !== 200) {
                $message = $code === 429 ? 'too many lookups, try again later'
                    : ($code === 400 || $code >= 500 ? 'the customer lookup service is unavailable' : 'HTTP ' . $code);
                return ['success' => false, 'phone' => $phone, 'message' => 'RedX: ' . $message];
            }

            $answer = json_decode(wp_remote_retrieve_body($res), true);
            break;
        }

        $data = is_array($answer) && isset($answer['data']) && is_array($answer['data']) ? $answer['data'] : null;
        $total = $data ? $this->fraud_first_number([$data], ['totalParcels', 'total_parcels']) : null;
        $delivered = $data ? $this->fraud_first_number([$data], ['deliveredParcels', 'delivered_parcels']) : null;

        if ($total === null) {
            return ['success' => false, 'phone' => $phone, 'message' => 'RedX did not return a customer lookup result.'];
        }

        return $this->fraud_result($cache_key, $phone, 'RedX', 'redx_panel', $total, $delivered, [
            'segment' => isset($data['customerSegment']) && is_string($data['customerSegment']) ? sanitize_text_field($data['customerSegment']) : null,
        ]);
    }

    /** Merchant panel bearer token, cached 50 minutes. */
    private function panel_token($fresh = false)
    {
        $key = 'cstore_redx_panel_' . md5($this->panel_phone);

        if (!$fresh) {
            $token = get_transient($key);
            if (is_string($token) && $token !== '') {
                return $token;
            }
        }

        delete_transient($key);

        $res = wp_remote_post('https://api.redx.com.bd/v4/auth/login', [
            'timeout' => $this->fraud_timeout(),
            'headers' => $this->fraud_browser_headers('https://redx.com.bd', ['Content-Type' => 'application/json']),
            'body'    => wp_json_encode(['phone' => '88' . $this->panel_phone, 'password' => $this->panel_password]),
        ]);

        if (is_wp_error($res) || (int) wp_remote_retrieve_response_code($res) !== 200) {
            return '';
        }

        $body = json_decode(wp_remote_retrieve_body($res), true);
        $token = isset($body['data']['accessToken']) && is_string($body['data']['accessToken']) ? trim($body['data']['accessToken']) : '';

        if ($token !== '') {
            set_transient($key, $token, 50 * MINUTE_IN_SECONDS);
        }

        return $token;
    }

    private $api_key;
    private $base_url;
    private $store_id;

    private static $hooks_added = false;

    /**
     * Constructor
     */
    public function __construct()
    {

        $combo_store_settings = get_option('combo_store_settings');

        // settings.couriers is where the dashboard saves; settings.courier is the old key.
        $redx = $combo_store_settings['couriers']['redx'] ?? ($combo_store_settings['courier']['redx'] ?? []);
        $sandbox = filter_var($redx['sandbox'] ?? false, FILTER_VALIDATE_BOOLEAN);

        $this->api_key = trim((string) ($redx['token'] ?? ''));
        $this->store_id = trim((string) ($redx['store_id'] ?? ''));

        // Base URLs
        $this->base_url = $sandbox
            ? "https://sandbox.redx.com.bd/v1.0.0-beta"
            : "https://openapi.redx.com.bd/v1.0.0-beta";

        // Once per request, however many times the class is instantiated.
        if (!self::$hooks_added) {
            self::$hooks_added = true;
            add_filter('cstore_send_to_courier_redx', array($this, 'cstore_send_to_courier_redx'));
            add_filter('couriers_webhook_redx', array($this, 'couriers_webhook_redx'));
        }
    }

    /**
     * Redx webhook (filter couriers_webhook_redx). Redx sends no signature, so
     * the token goes in the callback URL:
     * .../api/couriers-webhook?courier=redx&token=<webhook_auth_token>
     */
    public function couriers_webhook_redx($data)
    {
        return \cstore_courier_webhook_handle('redx', $data, [
            'order_keys'       => ['invoice_number', 'merchant_invoice_id'],
            'consignment_keys' => ['tracking_number', 'tracking_id'],
            'status_keys'      => ['status'],
            'message_keys'     => ['message_en', 'message'],
        ]);
    }

    /**
     * Send a ComboStore order to Redx (filter cstore_send_to_courier_redx).
     *
     * $data (courierData from the dashboard): order_id, item_type, delivery_type.
     */
    public function cstore_send_to_courier_redx($data)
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

        $item_descriptions = [];
        $total_weight = 0;
        $total_quantity = 0;

        foreach ($order_items as $order_item) {
            $product_id = isset($order_item->product_id) ? $order_item->product_id : '';
            $quantity = isset($order_item->quantity) ? (int) $order_item->quantity : 0;
            $get_product = $ComboStoreProduct->get_product(['product_id' => $product_id]);

            $total_weight += ((float) ($get_product->weight ?? 0)) * $quantity;
            $total_quantity += $quantity;

            $item_descriptions[] = \cstore_courier_item_name($order_item) . ' x ' . $quantity;
        }
        $item_description = implode(', ', $item_descriptions);

        /* Redx requires delivery_area + delivery_area_id. The dashboard sends the
           area name; the id is looked up from GET /areas when not given. */
        $delivery_area = trim((string) ($data['delivery_area'] ?? ''));
        $delivery_area_id = absint($data['delivery_area_id'] ?? 0);
        if ($delivery_area === '' && !$delivery_area_id) {
            $delivery_area = trim((string) ($orderData['billing_city'] ?? ''));
        }
        if (!$delivery_area_id && $delivery_area !== '') {
            $area = $this->findArea($delivery_area);
            if ($area) {
                $delivery_area_id = (int) $area['id'];
                $delivery_area = (string) $area['name'];
            }
        }
        if (!$delivery_area_id) {
            return [
                'success' => false,
                'message' => 'Redx delivery area not found' . ($delivery_area !== '' ? ': ' . $delivery_area : '') . '. Pick an area from the Redx area list.',
                'errors'  => [],
            ];
        }

        $order = [
            "pickup_store_id" => $this->store_id !== '' ? (int) $this->store_id : null,
            "merchant_invoice_id" => (string) $order_id,
            "customer_name" => $orderData['billing_name'],
            "customer_phone" => $orderData['billing_phone'],
            "recipient_email" => $orderData['billing_email'],
            "customer_address" => $orderData['billing_address'],
            "delivery_area" => $delivery_area,
            "delivery_area_id" => $delivery_area_id,
            "cash_collection_amount" => (string) $orderData['total_amount'],
            "value" => (int) round((float) $orderData['total_amount']),
            // Product weight is kg; Redx wants whole grams.
            "parcel_weight" => max(1, (int) round($total_weight * 1000)),
            "item_quantity" => $total_quantity,
            "item_type" => $item_type,
            "instruction" => '',
            "item_description" => $item_description,
            "delivery_type" => $delivery_type,
        ];

        if ($order['pickup_store_id'] === null) {
            unset($order['pickup_store_id']); // Redx then uses the default pickup store
        }

        try {
            $redx_response = $this->createParcel($order);
        } catch (Exception $e) {
            return ['success' => false, 'message' => $e->getMessage(), 'errors' => []];
        }

        // Redx answers {"tracking_id": "..."}; data.tracking_id is accepted too.
        $result = is_array($redx_response) ? $redx_response : [];
        $tracking_code = (string) ($result['tracking_id'] ?? ($result['data']['tracking_id'] ?? ''));

        if ($tracking_code === '') {
            $response['success'] = false;
            $response['message'] = 'Order sent to courier failed'
                . (!empty($result['message']) ? ': ' . sanitize_text_field((string) $result['message']) : '');
            $response['errors'] = [];
            return $response;
        }

        // Redx has no separate consignment id; its webhooks send tracking_number.
        $consignment_id = '';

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
            'courier' => 'redx',
            'consignment_id' => $consignment_id,
            'tracking_code' => $tracking_code,
            'courier_data' => $result,
        ]);

        return $response;
    }

    /**
     * Create Parcel (Single Order)
     */
    public function createParcel($data)
    {
        $url = $this->base_url . "/parcel";

        return $this->request("POST", $url, $data);
    }

    public function getAreas()
    {
        $url = $this->base_url . "/areas";

        return $this->request("GET", $url);
    }

    /** Redx area by name (case/space-insensitive), cached for a day. */
    private function findArea($name)
    {
        $areas = get_transient('cstore_redx_areas');
        if (!is_array($areas)) {
            try {
                $res = $this->getAreas();
            } catch (Exception $e) {
                return null;
            }
            $areas = is_array($res['areas'] ?? null) ? $res['areas'] : [];
            if ($areas) set_transient('cstore_redx_areas', $areas, DAY_IN_SECONDS);
        }

        $norm = function ($s) {
            return strtolower(trim(preg_replace('/\s+/', ' ', (string) $s)));
        };
        $want = $norm($name);
        foreach ($areas as $area) {
            if (isset($area['id'], $area['name']) && $norm($area['name']) === $want) {
                return $area;
            }
        }
        return null;
    }

    /**
     * CURL Request Handler
     */
    private function request($method, $url, $data = [])
    {
        $ch = curl_init();

        $headers = [
            "Content-Type: application/json",
            "Accept: application/json",
            // Redx Open API: "API-ACCESS-TOKEN: Bearer <jwt>" (a pasted "Bearer " is not doubled).
            "API-ACCESS-TOKEN: Bearer " . preg_replace('/^Bearer\s+/i', '', $this->api_key)
        ];

        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

        if (!empty($data)) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        }

        $response = curl_exec($ch);
        $error    = curl_error($ch);
        $status   = curl_getinfo($ch, CURLINFO_HTTP_CODE);

        curl_close($ch);

        if ($error) {
            throw new Exception("cURL Error: " . esc_html($error));
        }

        $decoded = json_decode($response, true);

        if ($status >= 400) {
            throw new Exception("REDX API Error (" . esc_html($status) . "): " . esc_html($response));
        }

        return $decoded;
    }
}
