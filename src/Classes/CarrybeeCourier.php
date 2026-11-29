<?php

namespace ComboStore\Classes;

if (!defined('ABSPATH')) exit; // if direct access

use Exception;

/**
 * Carry Bee courier (Bangladesh) merchant API client.
 *
 * Credentials come from settings.couriers.carrybee (dashboard → Settings → Couriers):
 * sandbox, client_id, client_secret, client_context, store_id.
 *
 * UNVERIFIED: the base URLs, paths and field names below follow Carry Bee's v2
 * merchant API as known, not a fetched copy of their docs. Check them against a
 * sandbox order before going live. Everything API-specific lives in this class.
 */
class CarrybeeCourier
{
    use CourierFraudTrait;

    const PANEL_URL = 'https://merchant.carrybee.com';
    const PANEL_API = 'https://api-merchant.carrybee.com';

    private function panel_login()
    {
        $settings = get_option('combo_store_settings', []);
        $carrybee = $settings['couriers']['carrybee'] ?? [];

        return [
            'phone'    => $this->fraud_normalize_phone($carrybee['panel_phone'] ?? ''),
            'password' => (string) ($carrybee['panel_password'] ?? ''),
        ];
    }

    /** Can the delivery-history lookup run? It needs the merchant panel login (couriers.carrybee.panel_phone / panel_password). */
    public function fraud_check_available()
    {
        $login = $this->panel_login();
        return $login['phone'] !== '' && $login['password'] !== '';
    }

    /**
     * A phone's Carry Bee history from the merchant panel: sign in through
     * the panel's NextAuth flow (csrf -> callback/login -> session), then
     * GET api-merchant.carrybee.com/api/v2/businesses/{business}/customers/+880...
     * Answer data: total_order, cancelled_order, success_rate, fraud_count.
     * A 404 means Carry Bee has never delivered to the number (0/0).
     * The client-id API used for booking cannot read this.
     */
    public function fraud_check($phone, $force = false)
    {
        $phone = $this->fraud_normalize_phone($phone);

        if (!$phone) {
            return ['success' => false, 'message' => 'Enter a valid Bangladeshi mobile number (01XXXXXXXXX).'];
        }

        if (!$this->fraud_check_available()) {
            return ['success' => false, 'message' => 'Carry Bee fraud check is not set up: add the merchant panel phone and password in Settings -> Couriers -> Carry Bee.'];
        }

        $cache_key = 'cstore_carrybee_fraud_' . md5($phone);
        if ($cached = $this->fraud_cached($cache_key, $force)) {
            return $cached;
        }

        $last = '';

        for ($attempt = 0; $attempt < 2 && !$this->fraud_out_of_time(); $attempt++) {
            $session = $this->panel_session($attempt > 0);

            if (is_string($session)) {
                return ['success' => false, 'phone' => $phone, 'message' => 'Carry Bee: ' . $session];
            }

            $url = self::PANEL_API . '/api/v2/businesses/' . rawurlencode($session['business_id']) . '/customers/' . rawurlencode('+880' . substr($phone, 1));

            $res = wp_remote_get($url, [
                'timeout' => $this->fraud_timeout(),
                'headers' => $this->fraud_browser_headers(self::PANEL_URL, [
                    'Content-Type'  => 'application/json',
                    'Authorization' => 'Bearer ' . $session['token'],
                ]),
            ]);

            if (is_wp_error($res)) {
                return ['success' => false, 'phone' => $phone, 'message' => 'Carry Bee: ' . $res->get_error_message()];
            }

            $code = (int) wp_remote_retrieve_response_code($res);
            $body = json_decode(wp_remote_retrieve_body($res), true);

            if ($code === 404) {
                return $this->fraud_result($cache_key, $phone, 'Carry Bee', 'carrybee_panel', 0, 0);
            }

            if ($code === 200 && is_array($body)) {
                if (!empty($body['error']) || !isset($body['data']) || !is_array($body['data'])) {
                    $message = !empty($body['message']) && is_scalar($body['message']) ? $body['message'] : 'no customer record in the answer';
                    return ['success' => false, 'phone' => $phone, 'message' => 'Carry Bee: ' . $message];
                }

                $data = $body['data'];
                $total = $this->fraud_first_number([$data], ['total_order', 'total_orders', 'total']);
                $cancelled = $this->fraud_first_number([$data], ['cancelled_order', 'cancelled_orders', 'cancelled']);

                if ($total === null) {
                    return ['success' => false, 'phone' => $phone, 'message' => 'Carry Bee returned no order counts.'];
                }

                return $this->fraud_result($cache_key, $phone, 'Carry Bee', 'carrybee_panel', $total, max((int) $total - (int) $cancelled, 0), [
                    'fraud_reports' => isset($data['fraud_count']) && is_numeric($data['fraud_count']) ? (int) $data['fraud_count'] : null,
                ]);
            }

            /* Anything else: sign in again once. */
            $last = is_array($body) && !empty($body['message']) && is_scalar($body['message']) ? $body['message'] : 'HTTP ' . $code;
        }

        return ['success' => false, 'phone' => $phone, 'message' => 'Carry Bee: ' . ($last !== '' ? $last : 'timed out')];
    }

    /**
     * ['token' => bearer, 'business_id' => id] from a signed-in panel
     * session (cached 50 minutes), or an error string.
     */
    private function panel_session($fresh = false)
    {
        $login = $this->panel_login();
        $key = 'cstore_carrybee_panel_' . md5($login['phone']);

        if (!$fresh) {
            $saved = get_transient($key);
            if (is_array($saved) && !empty($saved['token']) && !empty($saved['business_id'])) {
                return $saved;
            }
        }

        delete_transient($key);

        /* 1. CSRF token + its cookie. */
        $csrf = wp_remote_get(self::PANEL_URL . '/api/auth/csrf', [
            'timeout' => $this->fraud_timeout(),
            'headers' => $this->fraud_browser_headers(self::PANEL_URL),
        ]);

        if (is_wp_error($csrf)) {
            return 'could not open the merchant panel (' . $csrf->get_error_message() . ').';
        }

        $csrf_body = json_decode(wp_remote_retrieve_body($csrf), true);
        $csrf_token = is_array($csrf_body) && isset($csrf_body['csrfToken']) && is_string($csrf_body['csrfToken']) ? $csrf_body['csrfToken'] : '';

        if ($csrf_token === '') {
            return 'the merchant panel login has changed (no CSRF token).';
        }

        $jar = $this->carrybee_cookie_map(wp_remote_retrieve_cookies($csrf));

        if ($this->fraud_out_of_time()) {
            return 'timed out before the merchant panel login.';
        }

        /* 2. Credentials form. Success sets the auth.js session cookie. */
        $signin = wp_remote_post(self::PANEL_URL . '/api/auth/callback/login', [
            'timeout'     => $this->fraud_timeout(),
            'redirection' => 0,
            'cookies'     => $this->carrybee_cookies($jar),
            'headers'     => $this->fraud_browser_headers(self::PANEL_URL),
            'body'        => [
                'phone'       => '+88' . $login['phone'],
                'password'    => $login['password'],
                'csrfToken'   => $csrf_token,
                'callbackUrl' => self::PANEL_URL . '/login',
            ],
        ]);

        if (is_wp_error($signin)) {
            return 'merchant panel login failed (' . $signin->get_error_message() . ').';
        }

        $jar = array_merge($jar, $this->carrybee_cookie_map(wp_remote_retrieve_cookies($signin)));

        $signed_in = false;
        foreach (array_keys($jar) as $name) {
            /* Large sessions are split into session-token.0, .1, ... */
            if (strpos($name, 'authjs.session-token') !== false || strpos($name, 'next-auth.session-token') !== false) {
                $signed_in = true;
                break;
            }
        }

        if (!$signed_in) {
            return 'merchant panel login was rejected; check the panel phone and password.';
        }

        /* 3. Session: bearer token and the selected business. */
        $session = wp_remote_get(self::PANEL_URL . '/api/auth/session', [
            'timeout' => $this->fraud_timeout(),
            'cookies' => $this->carrybee_cookies($jar),
            'headers' => $this->fraud_browser_headers(self::PANEL_URL),
        ]);

        if (is_wp_error($session)) {
            return 'could not read the merchant panel session (' . $session->get_error_message() . ').';
        }

        $s = json_decode(wp_remote_retrieve_body($session), true);
        $s = is_array($s) ? $s : [];
        $user = isset($s['user']) && is_array($s['user']) ? $s['user'] : [];

        $token = $s['accessToken'] ?? ($s['access_token'] ?? ($user['accessToken'] ?? ($user['access_token'] ?? '')));
        $business = $user['selectedBusinessId'] ?? ($user['businessId'] ?? ($user['business_id'] ?? ($user['merchantBusinesses'][0]['businessId'] ?? '')));

        if (!is_scalar($token) || (string) $token === '' || !is_scalar($business) || (string) $business === '') {
            return 'the merchant panel session has no access token or business.';
        }

        $out = ['token' => (string) $token, 'business_id' => (string) $business];
        set_transient($key, $out, 50 * MINUTE_IN_SECONDS);

        return $out;
    }

    private function carrybee_cookie_map($cookies)
    {
        $map = [];
        foreach ((array) $cookies as $cookie) {
            if (is_object($cookie) && isset($cookie->name)) {
                $map[$cookie->name] = $cookie->value;
            }
        }
        return $map;
    }

    private function carrybee_cookies($map)
    {
        $cookies = [];
        foreach ($map as $name => $value) {
            $cookies[] = new \WP_Http_Cookie(['name' => $name, 'value' => $value]);
        }
        return $cookies;
    }

    const SANDBOX_URL = 'https://stage-sandbox.carrybee.com';
    const LIVE_URL    = 'https://developers.carrybee.com';

    private $client_id;
    private $client_secret;
    private $client_context;
    private $store_id;
    private $base_url;

    private static $hooks_added = false;

    public function __construct()
    {
        $settings = get_option('combo_store_settings', []);
        $carrybee = $settings['couriers']['carrybee'] ?? [];

        $sandbox        = filter_var($carrybee['sandbox'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $this->base_url = $sandbox ? self::SANDBOX_URL : self::LIVE_URL;

        $this->client_id      = trim(wp_unslash((string) ($carrybee['client_id'] ?? '')));
        $this->client_secret  = trim(wp_unslash((string) ($carrybee['client_secret'] ?? '')));
        $this->client_context = trim(wp_unslash((string) ($carrybee['client_context'] ?? '')));
        $this->store_id       = trim(wp_unslash((string) ($carrybee['store_id'] ?? '')));

        // Once per request, however many times the class is instantiated.
        if (!self::$hooks_added) {
            self::$hooks_added = true;
            add_filter('cstore_send_to_courier_carrybee', array($this, 'cstore_send_to_courier_carrybee'));
            add_filter('couriers_webhook_carrybee', array($this, 'couriers_webhook_carrybee'));
        }
    }

    /**
     * Carry Bee webhook (filter couriers_webhook_carrybee).
     * UNVERIFIED: signature header X-CB-Webhook-Signature and the
     * "webhook.integration" test event assume a Pathao-style flow.
     * Fallback URL: .../api/couriers-webhook?courier=carrybee&token=<token>
     */
    public function couriers_webhook_carrybee($data)
    {
        return \cstore_courier_webhook_handle('carrybee', $data, [
            'signature_headers' => ['x_cb_webhook_signature'],
            'order_keys'        => ['merchant_order_id', 'data.merchant_order_id'],
            'consignment_keys'  => ['consignment_id', 'data.consignment_id'],
            'status_keys'       => ['event', 'status', 'data.status'],
            'message_keys'      => ['reason', 'message', 'data.reason'],
            'ignore_statuses'   => ['webhook.integration', 'webhook_integration'],
            'http_status'       => 202,
        ]);
    }

    /**
     * Send an order to Carry Bee (filter cstore_send_to_courier_carrybee).
     *
     * $data (courierData from the dashboard): order_id, plus optional
     * delivery_type (1 normal, 2 express), product_type (1 parcel, 2 book, 3 document),
     * city_id, zone_id, area_id, item_weight (grams), special_instruction.
     * When city_id/zone_id are missing they are resolved from the billing address.
     */
    public function cstore_send_to_courier_carrybee($data)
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
        $total_quantity = 0;

        foreach ($order_items as $order_item) {
            $product_id = isset($order_item->product_id) ? $order_item->product_id : '';
            $quantity = isset($order_item->quantity) ? (int) $order_item->quantity : 1;
            $get_product = $ComboStoreProduct->get_product(['product_id' => $product_id]);

            $total_weight += ((float) ($get_product->weight ?? 0)) * $quantity;
            $total_quantity += $quantity;

            $product_name = trim(preg_replace('/\s+/', ' ', html_entity_decode(get_the_title($product_id))));
            $item_description[] = $product_name . ' X ' . $quantity;
        }

        // Carry Bee wants grams; default to 500 g when products have no weight.
        $item_weight = isset($data['item_weight']) && $data['item_weight'] !== ''
            ? (int) $data['item_weight']
            : (int) round($total_weight * 1000);
        if ($item_weight <= 0) {
            $item_weight = 500;
        }

        try {
            $city_id = isset($data['city_id']) ? absint($data['city_id']) : 0;
            $zone_id = isset($data['zone_id']) ? absint($data['zone_id']) : 0;
            $area_id = isset($data['area_id']) ? absint($data['area_id']) : 0;

            if (!$city_id || !$zone_id) {
                $address = $this->addressDetails($orderData['billing_address'] ?? '');
                $address_data = $address['data'] ?? [];
                $city_id = $city_id ?: absint($address_data['city_id'] ?? 0);
                $zone_id = $zone_id ?: absint($address_data['zone_id'] ?? 0);
            }

            if (!$city_id || !$zone_id) {
                return [
                    'success' => false,
                    'message' => 'Could not detect the Carry Bee city/zone from the address. Select them and try again.',
                    'errors' => [],
                ];
            }

            $order = [
                "store_id" => $this->store_id,
                "merchant_order_id" => (string) $order_id,
                "delivery_type" => isset($data['delivery_type']) && (int) $data['delivery_type'] ? (int) $data['delivery_type'] : 1,
                "product_type" => isset($data['product_type']) && (int) $data['product_type'] ? (int) $data['product_type'] : 1,
                "recipient_phone" => $orderData['billing_phone'] ?? '',
                "recipient_name" => $orderData['billing_name'] ?? '',
                "recipient_address" => $orderData['billing_address'] ?? '',
                "city_id" => $city_id,
                "zone_id" => $zone_id,
                "special_instruction" => isset($data['special_instruction']) ? sanitize_text_field($data['special_instruction']) : '',
                "product_description" => implode(', ', $item_description),
                "item_weight" => $item_weight,
                "item_quantity" => max(1, $total_quantity),
                "collectable_amount" => (float) ($orderData['total_amount'] ?? 0),
            ];

            if ($area_id) {
                $order['area_id'] = $area_id;
            }

            $carrybee_response = $this->createOrder($order);
        } catch (Exception $e) {
            return ['success' => false, 'message' => $e->getMessage(), 'errors' => []];
        }

        $result = $carrybee_response['data']['order'] ?? ($carrybee_response['data'] ?? []);
        $consignment_id = isset($result['consignment_id']) ? (string) $result['consignment_id'] : '';

        if (!empty($carrybee_response['error']) || $consignment_id === '') {
            return [
                'success' => false,
                'message' => $carrybee_response['message'] ?? 'Order sent to courier failed',
                'errors' => $carrybee_response['errors'] ?? [],
            ];
        }

        // Carry Bee tracks by consignment id.
        $tracking_code = $consignment_id;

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
            'courier' => 'carrybee',
            'consignment_id' => $consignment_id,
            'tracking_code' => $tracking_code,
            'courier_data' => $result,
        ]);

        return $response;
    }

    public function get_store_id()
    {
        return $this->store_id;
    }

    /** Create a parcel. */
    public function createOrder($data)
    {
        return $this->request('POST', '/api/v2/orders', $data);
    }

    /** Order details / tracking by consignment id. */
    public function getOrderDetails($consignment_id)
    {
        return $this->request('GET', '/api/v2/orders/' . rawurlencode($consignment_id) . '/details');
    }

    public function getStores()
    {
        return $this->request('GET', '/api/v2/stores');
    }

    public function getCities()
    {
        return $this->request('GET', '/api/v2/cities');
    }

    public function getZones($city_id)
    {
        return $this->request('GET', '/api/v2/cities/' . absint($city_id) . '/zones');
    }

    public function getAreas($city_id, $zone_id)
    {
        return $this->request('GET', '/api/v2/cities/' . absint($city_id) . '/zones/' . absint($zone_id) . '/areas');
    }

    /** Resolve a free-text address to city/zone ids. */
    public function addressDetails($address)
    {
        return $this->request('POST', '/api/v2/address-details', ['query' => (string) $address]);
    }

    private function request($method, $path, $data = [])
    {
        if ($this->client_id === '' || $this->client_secret === '' || $this->client_context === '') {
            throw new Exception('Carry Bee credentials are missing.');
        }

        $args = [
            'method'  => $method,
            'timeout' => 30,
            'headers' => [
                'Content-Type'   => 'application/json',
                'Accept'         => 'application/json',
                'Client-ID'      => $this->client_id,
                'Client-Secret'  => $this->client_secret,
                'Client-Context' => $this->client_context,
            ],
        ];

        if ($method !== 'GET' && !empty($data)) {
            $args['body'] = wp_json_encode($data);
        }

        $result = wp_remote_request($this->base_url . $path, $args);

        if (is_wp_error($result)) {
            throw new Exception('Carry Bee request failed: ' . esc_html($result->get_error_message()));
        }

        $status  = (int) wp_remote_retrieve_response_code($result);
        $body    = wp_remote_retrieve_body($result);
        $decoded = json_decode($body, true);

        if ($status >= 400) {
            $message = is_array($decoded) && !empty($decoded['message']) ? $decoded['message'] : $body;
            throw new Exception('Carry Bee API error (' . $status . '): ' . esc_html(is_string($message) ? $message : wp_json_encode($message)));
        }

        return is_array($decoded) ? $decoded : [];
    }
}
