<?php

namespace ComboStore\Classes;

if (!defined('ABSPATH')) exit;

use WP_Error;
use Exception;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;

/**
 * ComboStore's own license, both ends.
 *
 * Issuer (the store that sells ComboStore, combostore.bd): public routes a client site
 * calls with its key. They answer only about that key, never the owner or other domains.
 *   license_activate   { license_key, domain, site }  adds the domain (within the activation limit)
 *   license_check      { license_key, domain }        is the key valid on that domain
 *   license_deactivate { license_key, domain }        frees the domain
 * Rate-limited per IP. The key is the secret, as in other license systems.
 *
 * Client (every ComboStore site): Settings › License. The key and the last answer are kept
 * in option combo_store_license; a daily cron asks the issuer again. Admin only.
 *   get_site_license, activate_site_license, check_site_license, deactivate_site_license
 *
 * The issuer's API is COMBOSTORE_LICENSE_SERVER (wp-config) or the cstore_license_server
 * filter, by default https://server.combostore.bd/wp-json/combo-store/v2.
 */
class ComboStoreLicenseApi
{
    const OPTION = 'combo_store_license';
    const SERVER = 'https://server.combostore.bd/wp-json/combo-store/v2';
    const CRON = 'cstore_license_daily_check';
    const RATE_LIMIT = 60; /* public calls per IP per hour */

    /* What the issuer's codes mean, for the dashboard. */
    const MESSAGES = [
        'valid' => 'The license is active on this site.',
        'activated' => 'The license is now active on this site.',
        'already_activated' => 'The license was already active on this site.',
        'deactivated' => 'This site was removed from the license.',
        'not_found' => 'This license key does not exist.',
        'inactive' => 'This license is not active. Contact ComboStore support.',
        'expired' => 'This license has expired. Renew it to keep updates and support.',
        'domain_not_activated' => 'This site is not activated on the license.',
        'activation_limit_reached' => 'The license is already used on as many sites as it allows. Deactivate it on another site first.',
        'invalid_domain' => 'The site address is not valid.',
        'missing_key' => 'Enter a license key.',
        'rate_limited' => 'Too many license requests from this address. Try again in an hour.',
        'server_unreachable' => 'Could not reach the ComboStore license server.',
    ];

    public function __construct()
    {
        add_action('rest_api_init', array($this, 'register_routes'));
        add_action(self::CRON, array($this, 'daily_check'));
        add_action('init', array($this, 'schedule'));
    }

    public function register_routes()
    {
        $routes = [
            'license_activate', 'license_check', 'license_deactivate',
            'get_site_license', 'activate_site_license', 'check_site_license', 'deactivate_site_license',
        ];
        foreach ($routes as $route) {
            register_rest_route('combo-store/v2', '/' . $route, array(
                'methods' => 'POST',
                'callback' => array($this, $route),
                'permission_callback' => '__return_true',
            ));
        }
    }

    public function schedule()
    {
        if (!wp_next_scheduled(self::CRON)) {
            wp_schedule_event(time() + HOUR_IN_SECONDS, 'daily', self::CRON);
        }
    }


    /* ---------------------------------------------------------------- */
    /* Issuer: public routes                                             */

    public function license_activate($request)
    {
        return $this->public_call($request, 'activate');
    }

    public function license_check($request)
    {
        return $this->public_call($request, 'check');
    }

    public function license_deactivate($request)
    {
        return $this->public_call($request, 'deactivate');
    }

    private function public_call($request, $action)
    {
        if (!$this->within_rate_limit()) {
            return $this->respond(['success' => false, 'valid' => false, 'code' => 'rate_limited', 'message' => self::MESSAGES['rate_limited']], 429);
        }

        $b = $this->body($request);
        $key = strtoupper(sanitize_text_field((string) ($b['license_key'] ?? '')));
        if ($key === '') return $this->respond(['success' => false, 'valid' => false, 'code' => 'missing_key', 'message' => self::MESSAGES['missing_key']]);

        $licenses = new ComboStoreLicenses();
        $domain = $licenses->normalize_domain((string) ($b['domain'] ?? ''));

        if ($action === 'activate') {
            $res = $licenses->activate_domain($key, $domain);
            $ok = !empty($res['success']);
        } elseif ($action === 'deactivate') {
            $res = $licenses->deactivate_domain($key, $domain);
            $ok = !empty($res['success']);
        } else {
            if ($domain === '') return $this->respond(['success' => false, 'valid' => false, 'code' => 'invalid_domain', 'message' => self::MESSAGES['invalid_domain']]);
            $res = $licenses->validate_license($key, $domain);
            $ok = !empty($res['valid']);
        }
        $code = (string) ($res['code'] ?? 'not_found');
        $license = $res['license'] ?? null;

        /* Which version runs where, for the issuer's own records. */
        if ($license && $domain && $ok && $action !== 'deactivate') {
            $sites = $licenses->get_meta($license->id, 'sites', []);
            $sites = is_array($sites) ? $sites : [];
            $site = is_array($b['site'] ?? null) ? $b['site'] : [];
            $sites[$domain] = array_merge($sites[$domain] ?? [], [
                'version' => sanitize_text_field((string) ($site['version'] ?? '')),
                'api' => esc_url_raw((string) ($site['api'] ?? '')),
                'last_seen' => current_time('mysql'),
            ]);
            if (in_array($code, ['activated', 'already_activated'], true) && empty($sites[$domain]['activated_at'])) {
                $sites[$domain]['activated_at'] = current_time('mysql');
            }
            $licenses->update_meta($license->id, 'sites', $sites);
        }
        if ($license && $domain && $code === 'deactivated') {
            $sites = $licenses->get_meta($license->id, 'sites', []);
            if (is_array($sites) && isset($sites[$domain])) {
                unset($sites[$domain]);
                $licenses->update_meta($license->id, 'sites', $sites);
            }
        }

        $valid = $action === 'deactivate' ? false : ($ok && $code !== 'deactivated');
        return $this->respond([
            'success' => $ok,
            'valid' => $valid,
            'code' => $code,
            'message' => self::MESSAGES[$code] ?? $code,
            'license' => $license ? $this->public_license($license, $domain) : null,
        ]);
    }

    /** What a key holder may learn about their license. */
    private function public_license($license, $domain)
    {
        $limit = (int) $license->activation_limit;
        return [
            'status' => (string) $license->status,
            'product' => (string) ($license->variation_title ?: $license->product_title),
            'expires_at' => $license->is_lifetime ? null : (string) $license->expires_at,
            'is_lifetime' => (bool) $license->is_lifetime,
            'is_expired' => (bool) $license->is_expired,
            'activation_limit' => $limit, /* 0 = unlimited */
            'activations' => count((array) $license->domains),
            'domain_active' => $domain !== '' && in_array($domain, (array) $license->domains, true),
        ];
    }

    private function within_rate_limit()
    {
        $ip = (string) ($_SERVER['HTTP_CF_CONNECTING_IP'] ?? $_SERVER['REMOTE_ADDR'] ?? '');
        $key = 'cstore_lic_rl_' . md5($ip);
        $count = (int) get_transient($key);
        if ($count >= self::RATE_LIMIT) return false;
        set_transient($key, $count + 1, HOUR_IN_SECONDS);
        return true;
    }


    /* ---------------------------------------------------------------- */
    /* Client: this site's own license                                   */

    public static function server()
    {
        $url = defined('COMBOSTORE_LICENSE_SERVER') ? (string) COMBOSTORE_LICENSE_SERVER : self::SERVER;
        return untrailingslashit((string) apply_filters('cstore_license_server', $url));
    }

    public static function stored()
    {
        $s = get_option(self::OPTION, []);
        return array_merge([
            'key' => '',
            'domain' => '',
            'status' => 'none', /* none | active | invalid */
            'code' => '',
            'message' => '',
            'license' => null,
            'activated_at' => '',
            'checked_at' => '',
            'check_error' => '',
        ], is_array($s) ? $s : []);
    }

    /** True while this site holds an active license (the last answer from the issuer). */
    public static function is_active()
    {
        return self::stored()['status'] === 'active';
    }

    public function get_site_license($request)
    {
        $auth = $this->auth($request);
        if (is_wp_error($auth)) return $auth;
        return $this->respond($this->client_view());
    }

    public function activate_site_license($request)
    {
        $auth = $this->auth($request);
        if (is_wp_error($auth)) return $auth;

        $b = $this->body($request);
        $key = strtoupper(trim(sanitize_text_field((string) ($b['license_key'] ?? ''))));
        if ($key === '') return $this->fail(self::MESSAGES['missing_key']);
        if (!preg_match('/^[A-Z0-9]{4,}(-[A-Z0-9]{4,})*$/', $key)) return $this->fail('That does not look like a license key.');

        $domain = (new ComboStoreLicenses())->normalize_domain((string) ($b['domain'] ?? ''));
        if ($domain === '') $domain = (new ComboStoreLicenses())->normalize_domain(home_url());
        if ($domain === '') return $this->fail(self::MESSAGES['invalid_domain']);

        $current = self::stored();
        $res = $this->remote('license_activate', $key, $domain);
        if (is_wp_error($res)) return $this->fail($res->get_error_message(), 502);

        if (empty($res['success'])) {
            /* A failed attempt does not drop a key that is working. */
            return $this->fail($res['message'] ?? 'The license could not be activated.', 400, ['code' => $res['code'] ?? '']);
        }

        /* Moving to another key or domain: free the old one on the issuer. */
        if ($current['key'] !== '' && $current['status'] === 'active' && ($current['key'] !== $key || $current['domain'] !== $domain)) {
            $this->remote('license_deactivate', $current['key'], $current['domain']);
        }

        update_option(self::OPTION, [
            'key' => $key,
            'domain' => $domain,
            'status' => 'active',
            'code' => (string) $res['code'],
            'message' => (string) ($res['message'] ?? ''),
            'license' => $res['license'] ?? null,
            'activated_at' => ($current['key'] === $key && $current['activated_at']) ? $current['activated_at'] : current_time('mysql'),
            'checked_at' => current_time('mysql'),
            'check_error' => '',
        ], false);

        return $this->respond($this->client_view());
    }

    public function check_site_license($request)
    {
        $auth = $this->auth($request);
        if (is_wp_error($auth)) return $auth;
        if (self::stored()['key'] === '') return $this->fail('No license key is saved on this site.');

        $this->recheck();
        return $this->respond($this->client_view());
    }

    public function deactivate_site_license($request)
    {
        $auth = $this->auth($request);
        if (is_wp_error($auth)) return $auth;

        $s = self::stored();
        if ($s['key'] === '') return $this->fail('No license key is saved on this site.');

        $res = $this->remote('license_deactivate', $s['key'], $s['domain']);
        $b = $this->body($request);
        /* The issuer must agree, unless the admin asks to forget the key anyway (server gone, key revoked). */
        if (empty($b['force'])) {
            if (is_wp_error($res)) return $this->fail($res->get_error_message() . ' Try again, or remove the key from this site only.', 502, ['can_force' => true]);
            if (empty($res['success']) && !in_array($res['code'] ?? '', ['domain_not_activated', 'not_found'], true)) {
                return $this->fail($res['message'] ?? 'The license could not be deactivated.', 400, ['can_force' => true]);
            }
        }

        delete_option(self::OPTION);
        return $this->respond($this->client_view());
    }

    public function daily_check()
    {
        if (self::stored()['key'] !== '') $this->recheck();
    }

    /** Ask the issuer again. Unreachable keeps the last answer: a network blip is not a lapsed license. */
    private function recheck()
    {
        $s = self::stored();
        $res = $this->remote('license_check', $s['key'], $s['domain']);
        if (is_wp_error($res)) {
            $s['check_error'] = $res->get_error_message();
            update_option(self::OPTION, $s, false);
            return;
        }
        $s['status'] = !empty($res['valid']) ? 'active' : 'invalid';
        $s['code'] = (string) ($res['code'] ?? '');
        $s['message'] = (string) ($res['message'] ?? '');
        if (!empty($res['license'])) $s['license'] = $res['license'];
        $s['checked_at'] = current_time('mysql');
        $s['check_error'] = '';
        update_option(self::OPTION, $s, false);
    }

    /** POST to the issuer. Answers its JSON as an array, or WP_Error when it cannot be reached or read. */
    private function remote($route, $key, $domain)
    {
        $version = '';
        if (function_exists('get_plugin_data') || (defined('ABSPATH') && file_exists(ABSPATH . 'wp-admin/includes/plugin.php'))) {
            if (!function_exists('get_plugin_data')) require_once ABSPATH . 'wp-admin/includes/plugin.php';
            $file = dirname(__DIR__, 2) . '/combo-store-server.php';
            if (file_exists($file)) $version = (string) (get_plugin_data($file, false, false)['Version'] ?? '');
        }

        $res = wp_remote_post(self::server() . '/' . $route, [
            'timeout' => 20,
            'headers' => ['Content-Type' => 'application/json', 'Accept' => 'application/json'],
            'body' => wp_json_encode([
                'license_key' => $key,
                'domain' => $domain,
                'site' => ['version' => $version, 'api' => rest_url('combo-store/v2')],
            ]),
        ]);
        if (is_wp_error($res)) return new WP_Error('server_unreachable', self::MESSAGES['server_unreachable'] . ' ' . $res->get_error_message());

        $http = (int) wp_remote_retrieve_response_code($res);
        $json = json_decode((string) wp_remote_retrieve_body($res), true);
        /* Our routes always answer success/valid; a WP error (rest_no_route, 500...) does not. */
        if (!is_array($json) || !isset($json['code']) || (!array_key_exists('success', $json) && !array_key_exists('valid', $json))) {
            /* An issuer on an older plugin has no such route yet (404 rest_no_route). */
            $hint = ($http === 404 || (is_array($json) && ($json['code'] ?? '') === 'rest_no_route'))
                ? ' The license server does not offer license activation yet.'
                : ' It answered HTTP ' . $http . '.';
            return new WP_Error('server_unreachable', self::MESSAGES['server_unreachable'] . $hint);
        }
        return $json;
    }

    private function client_view()
    {
        $s = self::stored();
        $key = $s['key'];
        return [
            'status' => $s['status'],
            'key_masked' => $key === '' ? '' : (strlen($key) > 8 ? str_repeat('•', 4) . '-' . substr($key, -8) : $key),
            'domain' => $s['domain'],
            'code' => $s['code'],
            'message' => $s['message'],
            'license' => $s['license'],
            'activated_at' => $s['activated_at'],
            'checked_at' => $s['checked_at'],
            'check_error' => $s['check_error'],
            'server' => self::server(),
            'site_domain' => (new ComboStoreLicenses())->normalize_domain(home_url()),
        ];
    }


    /* ---------------------------------------------------------------- */
    /* Helpers                                                           */

    private function auth($request)
    {
        $token = $request->get_header('Authorization');
        if (!$token) return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        try {
            $decoded = JWT::decode(str_replace('Bearer ', '', $token), new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        } catch (Exception $e) {
            return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        }
        $user_id = $decoded->sub ?? $decoded->user_id ?? $decoded->data->user->id ?? null;
        $user = $user_id ? get_user_by('id', $user_id) : null;
        if (!$user || !in_array('administrator', (array) $user->roles, true)) {
            return new WP_Error('forbidden', 'Only an administrator can manage the ComboStore license.', array('status' => 403));
        }
        return $user;
    }

    private function fail($message, $status = 400, $data = [])
    {
        return new WP_Error('license_error', $message, array_merge(['status' => $status], $data));
    }

    private function body($request)
    {
        $b = json_decode($request->get_body(), true);
        return is_array($b) ? $b : [];
    }

    private function respond($data, $status = 200)
    {
        if ($status !== 200) status_header($status);
        header('Content-Type: application/json; charset=utf-8');
        die(wp_json_encode($data));
    }
}
