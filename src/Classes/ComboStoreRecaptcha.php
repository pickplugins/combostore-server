<?php

namespace ComboStore\Classes;

if (!defined('ABSPATH')) exit;

use WP_Error;
use Exception;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;

/**
 * Google reCAPTCHA on the storefront's public forms.
 *
 * One gate for every protected form: rest_pre_dispatch matches the request's
 * route against FORMS and, when that form is switched on, refuses the request
 * unless it carries a token Google accepts (X-Recaptcha-Token header, or a
 * recaptcha_token field). v3 is invisible and scored; v2 is the "I'm not a
 * robot" checkbox.
 *
 * Not challenged: server-to-server calls carrying the store's API key, and
 * staff signed in to the dashboard (manual orders, etc.).
 *
 * Registering signs the new customer straight in with a second request; a v2
 * token cannot be used twice, so a register request that passed grants one
 * login for that email within two minutes.
 *
 * Settings live in their own option (combo_store_recaptcha) so the secret key
 * never travels in the settings blob. Routes (POST):
 *   recaptcha_config                     public: what the browser needs (no secret)
 *   get_recaptcha_settings               staff (administrator, store_manager)
 *   update_recaptcha_settings            staff
 *   recaptcha_test                       staff: verify a token with the keys
 */
class ComboStoreRecaptcha
{
    const OPTION = 'combo_store_recaptcha';
    const ROLES = ['administrator', 'store_manager'];
    const VERIFY_URL = 'https://www.google.com/recaptcha/api/siteverify';
    const GRANT_SECONDS = 120;

    /** Form key => the REST route that form submits to. */
    const FORMS = [
        'login' => '/jwt-auth/v1/token',
        'register' => '/combo-store/v2/register_user',
        'otp' => '/combo-store/v2/send_login_otp',
        'comment' => '/combo-store/v2/submit_comment',
        'newsletter' => '/combo-store/v2/mkt_subscribe',
        'track_order' => '/combo-store/v2/track_order',
        'checkout' => '/combo-store/v2/create_order',
        'forms' => '/combo-store/v2/submit_form',
    ];

    public function __construct()
    {
        add_action('rest_api_init', array($this, 'register_routes'));
        add_filter('rest_pre_dispatch', array($this, 'guard'), 5, 3);
    }

    public function register_routes()
    {
        foreach (['recaptcha_config', 'get_recaptcha_settings', 'update_recaptcha_settings', 'recaptcha_test'] as $route) {
            register_rest_route('combo-store/v2', '/' . $route, array(
                'methods' => 'POST',
                'callback' => array($this, $route),
                'permission_callback' => '__return_true',
            ));
        }
    }

    /* ---------------------------------------------------------------- */
    /* The gate                                                          */

    /**
     * rest_pre_dispatch: answer a protected form's request with an error
     * before its handler runs, unless it carries a valid token.
     */
    public function guard($result, $server, $request)
    {
        if ($result !== null) {
            return $result;
        }

        $form = array_search(untrailingslashit((string) $request->get_route()), self::FORMS, true);

        if ($form === false || strtoupper($request->get_method()) !== 'POST') {
            return $result;
        }

        $s = self::stored();

        if (!self::active($s) || empty($s['forms'][$form])) {
            return $result;
        }

        if ($this->trusted_caller($request)) {
            return $result;
        }

        if ($form === 'login' && $this->use_login_grant($request)) {
            return $result;
        }

        /*
            A signed-in customer tracking an order is already identified by
            their login, and a tracking link opens the lookup with no click -
            no chance to tick a v2 box. Guests are still challenged.
        */
        if ($form === 'track_order' && $this->jwt_user($request)) {
            return $result;
        }

        /*
            The checkout saves an "incomplete" order (abandoned-cart follow-up)
            as the tab is hidden, when there is no time to get a token. Such an
            order cannot be fulfilled as it stands; placing a real one - cash
            on delivery, or before a gateway payment - is still challenged.
        */
        if ($form === 'checkout' && strtolower((string) $request->get_param('status')) === 'incomplete') {
            return $result;
        }

        $check = self::verify(self::token_from($request), $s['secret_key'], $s['version'], $form, $s['min_score']);

        if (!$check['ok']) {
            return new WP_Error(
                'recaptcha_failed',
                $s['version'] === 'v2'
                    ? 'Please confirm you are not a robot, then try again.'
                    : 'We could not confirm this request came from a person. Please try again.',
                array('status' => 400, 'reason' => $check['reason'])
            );
        }

        if ($form === 'register') {
            $email = strtolower(trim((string) $request->get_param('email')));
            if ($email !== '') {
                set_transient('cstore_recaptcha_grant_' . md5($email), 1, self::GRANT_SECONDS);
            }
        }

        return $result;
    }

    /** The token a request carries, from the header or the body. */
    private static function token_from($request)
    {
        $token = (string) $request->get_header('x_recaptcha_token');

        if ($token === '') {
            $token = (string) $request->get_param('recaptcha_token');
        }

        return trim($token);
    }

    /**
     * Ask Google about a token.
     *
     * @return array{ok:bool, reason:string, score:?float, action:string, hostname:string}
     */
    public static function verify($token, $secret, $version, $action = '', $min_score = 0.5)
    {
        $out = ['ok' => false, 'reason' => '', 'score' => null, 'action' => '', 'hostname' => ''];

        if ($token === '' || strlen($token) > 4000) {
            $out['reason'] = 'missing-input-response';
            return $out;
        }

        $response = wp_remote_post(self::VERIFY_URL, [
            'timeout' => 10,
            'body' => [
                'secret' => $secret,
                'response' => $token,
                'remoteip' => self::client_ip(),
            ],
        ]);

        if (is_wp_error($response)) {
            /*
                Google unreachable. Failing closed would lock every customer
                out of checkout during an outage; the request goes through and
                the outage is logged.
            */
            error_log('ComboStore reCAPTCHA: could not reach Google, request allowed: ' . $response->get_error_message());
            $out['ok'] = true;
            $out['reason'] = 'verify-unreachable';
            return $out;
        }

        $body = json_decode((string) wp_remote_retrieve_body($response), true);
        $body = is_array($body) ? $body : [];

        $out['score'] = isset($body['score']) ? (float) $body['score'] : null;
        $out['action'] = (string) ($body['action'] ?? '');
        $out['hostname'] = (string) ($body['hostname'] ?? '');

        if (empty($body['success'])) {
            $out['reason'] = implode(',', (array) ($body['error-codes'] ?? ['not-success']));
            return $out;
        }

        if ($version === 'v3') {
            if ($out['score'] !== null && $out['score'] < (float) $min_score) {
                $out['reason'] = 'low-score';
                return $out;
            }

            /* A token minted for another form must not unlock this one. */
            if ($action !== '' && $out['action'] !== '' && $out['action'] !== $action) {
                $out['reason'] = 'action-mismatch';
                return $out;
            }
        }

        $out['ok'] = true;
        return $out;
    }

    /** Callers that are not a browser filling in a form. */
    private function trusted_caller($request)
    {
        $api_key = (string) $request->get_header('x-api-key');

        if ($api_key !== '') {
            $settings = get_option('combo_store_settings');
            $token = (string) ($settings['apiKeys']['apiToken']['key'] ?? '');
            if ($token !== '' && hash_equals($token, $api_key)) {
                return true;
            }
        }

        $user = $this->jwt_user($request);

        return $user && array_intersect(self::ROLES, (array) $user->roles);
    }

    /** One captcha-free login right after a register that passed. */
    private function use_login_grant($request)
    {
        $username = strtolower(trim((string) $request->get_param('username')));

        if ($username === '') {
            return false;
        }

        $key = 'cstore_recaptcha_grant_' . md5($username);

        if (!get_transient($key)) {
            return false;
        }

        delete_transient($key);

        return true;
    }

    private static function client_ip()
    {
        foreach (['HTTP_CF_CONNECTING_IP', 'REMOTE_ADDR'] as $key) {
            $ip = isset($_SERVER[$key]) ? trim((string) $_SERVER[$key]) : '';
            if ($ip !== '' && filter_var($ip, FILTER_VALIDATE_IP)) {
                return $ip;
            }
        }

        return '';
    }

    /* ---------------------------------------------------------------- */
    /* Routes                                                            */

    /** What the browser needs to show reCAPTCHA. No secret, no auth. */
    public function recaptcha_config($request)
    {
        $s = self::stored();
        $active = self::active($s);

        $this->respond([
            'enabled' => $active,
            'version' => $s['version'],
            'site_key' => $active ? $s['site_key'] : '',
            'forms' => $active ? array_keys(array_filter($s['forms'])) : [],
        ]);
    }

    public function get_recaptcha_settings($request)
    {
        $user = $this->auth($request);
        if (is_wp_error($user)) return $user;

        $this->respond($this->public_settings());
    }

    public function update_recaptcha_settings($request)
    {
        $user = $this->auth($request);
        if (is_wp_error($user)) return $user;

        $b = $this->body($request);
        $s = self::stored();

        if (isset($b['version'])) {
            $s['version'] = $b['version'] === 'v2' ? 'v2' : 'v3';
        }

        if (isset($b['site_key'])) {
            $site_key = trim(sanitize_text_field((string) $b['site_key']));
            if ($site_key !== '' && !preg_match('/^[A-Za-z0-9_-]{20,100}$/', $site_key)) {
                return new WP_Error('recaptcha_error', 'That does not look like a reCAPTCHA site key.', array('status' => 400));
            }
            $s['site_key'] = $site_key;
        }

        if (!empty($b['clear_secret'])) {
            $s['secret_key'] = '';
        } elseif (isset($b['secret_key']) && trim((string) $b['secret_key']) !== '') {
            $secret = trim(sanitize_text_field((string) $b['secret_key']));
            if (!preg_match('/^[A-Za-z0-9_-]{20,100}$/', $secret)) {
                return new WP_Error('recaptcha_error', 'That does not look like a reCAPTCHA secret key.', array('status' => 400));
            }
            $s['secret_key'] = $secret;
        }

        if (isset($b['min_score'])) {
            $s['min_score'] = max(0.1, min(0.9, round((float) $b['min_score'], 1)));
        }

        if (isset($b['forms']) && is_array($b['forms'])) {
            foreach (array_keys(self::FORMS) as $form) {
                $s['forms'][$form] = !empty($b['forms'][$form]);
            }
        }

        if (isset($b['enabled'])) {
            $s['enabled'] = (bool) $b['enabled'];
        }

        if ($s['enabled'] && ($s['site_key'] === '' || $s['secret_key'] === '')) {
            return new WP_Error('recaptcha_error', 'Add both the site key and the secret key before switching reCAPTCHA on.', array('status' => 400));
        }

        update_option(self::OPTION, $s, false);

        $this->respond(array_merge(['status' => 'success', 'message' => 'reCAPTCHA settings saved.'], $this->public_settings()));
    }

    /**
     * Check a token the settings screen just got from Google with the keys in
     * the form (or the saved secret), so a mismatched pair is found before
     * customers are locked out.
     */
    public function recaptcha_test($request)
    {
        $user = $this->auth($request);
        if (is_wp_error($user)) return $user;

        $b = $this->body($request);
        $s = self::stored();

        $secret = trim((string) ($b['secret_key'] ?? '')) ?: $s['secret_key'];
        $version = ($b['version'] ?? $s['version']) === 'v2' ? 'v2' : 'v3';

        if ($secret === '') {
            return new WP_Error('recaptcha_error', 'Enter the secret key first.', array('status' => 400));
        }

        $check = self::verify(trim((string) ($b['token'] ?? '')), $secret, $version, 'settings_test', 0.0);

        if (!$check['ok']) {
            $reasons = [
                'invalid-input-secret' => 'Google does not recognise that secret key.',
                'invalid-input-response' => 'The token was not accepted - usually the site key and secret key belong to different reCAPTCHA sites, or this domain is not on the site\'s list in the reCAPTCHA admin console.',
                'missing-input-response' => 'No token was produced. Check that the site key is right and this domain is allowed for it.',
                'timeout-or-duplicate' => 'The token expired. Try again.',
            ];
            $message = $reasons[$check['reason']] ?? ('Google said: ' . $check['reason']);

            return new WP_Error('recaptcha_error', $message, array('status' => 400));
        }

        if ($check['reason'] === 'verify-unreachable') {
            return new WP_Error('recaptcha_error', 'This server could not reach Google to check the token.', array('status' => 502));
        }

        $this->respond([
            'status' => 'success',
            'message' => 'The keys work' . ($check['hostname'] !== '' ? ' on ' . $check['hostname'] : '') . ($check['score'] !== null ? ' (score ' . $check['score'] . ').' : '.'),
            'score' => $check['score'],
            'hostname' => $check['hostname'],
        ]);
    }

    /* ---------------------------------------------------------------- */
    /* Helpers                                                           */

    private static function stored()
    {
        $s = get_option(self::OPTION, []);
        $s = is_array($s) ? $s : [];

        $forms = [];
        foreach (array_keys(self::FORMS) as $form) {
            /* New installs protect the forms bots go for: sign-in, sign-up, codes, reviews, newsletter, Form Maker forms. */
            $default = in_array($form, ['login', 'register', 'otp', 'comment', 'newsletter', 'forms'], true);
            $forms[$form] = isset($s['forms'][$form]) ? (bool) $s['forms'][$form] : $default;
        }

        return [
            'enabled' => !empty($s['enabled']),
            'version' => ($s['version'] ?? 'v3') === 'v2' ? 'v2' : 'v3',
            'site_key' => (string) ($s['site_key'] ?? ''),
            'secret_key' => (string) ($s['secret_key'] ?? ''),
            'min_score' => isset($s['min_score']) ? (float) $s['min_score'] : 0.5,
            'forms' => $forms,
        ];
    }

    private static function active(array $s)
    {
        return $s['enabled'] && $s['site_key'] !== '' && $s['secret_key'] !== '';
    }

    private function public_settings()
    {
        $s = self::stored();
        $s['has_secret'] = $s['secret_key'] !== '';
        $s['secret_key'] = '';

        return $s;
    }

    private function jwt_user($request)
    {
        $token = $request->get_header('Authorization');
        if (!$token) return null;
        try {
            $decoded = JWT::decode(str_replace('Bearer ', '', $token), new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        } catch (Exception $e) {
            return null;
        }
        $user_id = $decoded->sub ?? $decoded->user_id ?? $decoded->data->user->id ?? null;

        return $user_id ? get_user_by('id', $user_id) : null;
    }

    private function auth($request)
    {
        if (!$request->get_header('Authorization')) {
            return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        }
        $user = $this->jwt_user($request);
        if (!$user) return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        if (!array_intersect(self::ROLES, (array) $user->roles)) {
            return new WP_Error('forbidden', 'You are not allowed to manage reCAPTCHA', array('status' => 403));
        }
        return $user;
    }

    private function body($request)
    {
        $b = json_decode($request->get_body(), true);
        return is_array($b) ? $b : [];
    }

    private function respond($data)
    {
        die(wp_json_encode($data));
    }
}
