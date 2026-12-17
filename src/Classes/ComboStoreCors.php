<?php

namespace ComboStore\Classes;

if (!defined('ABSPATH')) exit;

use WP_Error;
use Exception;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;

/**
 * Cross-Origin Resource Sharing for the store's API, in place of the
 * "Enable CORS" plugin.
 *
 * The dashboard and storefront run on another origin than WordPress, so the
 * browser only lets them read the API when it answers with CORS headers.
 * WordPress core sends some for REST responses (rest_send_cors_headers, any
 * origin, with credentials), but only from rest_pre_serve_request - and many
 * ComboStore routes answer with die(json) from the callback, which never gets
 * there. So the headers are sent at plugins_loaded, before any route runs,
 * and again at rest_pre_serve_request because WP_REST_Server::serve_request
 * sets its own Access-Control-Allow-Headers in between. A preflight (OPTIONS
 * with Access-Control-Request-Method) from an allowed origin is answered here
 * with 204 and nothing else runs.
 *
 * Settings live in option combo_store_cors:
 *   enabled      bool
 *   origins      ["*"] or exact origins ("https://shop.example.com"),
 *                "https://*.example.com" for any subdomain,
 *                "chrome-extension://*" or "chrome-extension://<id>"
 *   methods      GET POST PUT PATCH DELETE (OPTIONS always)
 *   headers      extra request headers on top of DEFAULT_HEADERS
 *   credentials  Access-Control-Allow-Credentials (never with "*")
 *   images/fonts the same headers on static images/fonts via .htaccess
 *   max_age      seconds a browser may cache a preflight
 *
 * The first time it is read and missing, it is filled from the Enable CORS
 * plugin's option (enable-cors-options) when that exists - that plugin
 * deletes its option when deactivated, so it is copied right away - and
 * otherwise from DEFAULTS (any origin, no credentials: the API uses Bearer
 * tokens, not cookies).
 *
 * Settings > API Keys > CORS (CorsPanel.jsx) edits it through
 * get_cors_settings / update_cors_settings (POST, Bearer JWT, administrator).
 * Settings > ComboStore CORS in wp-admin edits the same option - the way back
 * in if a bad list ever blocks the dashboard itself. A save from the
 * dashboard that would block the dashboard's own origin is refused.
 */
class ComboStoreCors
{
    const OPTION = 'combo_store_cors';
    const ROLES = ['administrator'];
    const METHODS = ['GET', 'POST', 'PUT', 'PATCH', 'DELETE'];
    const DEFAULT_HEADERS = ['Origin', 'X-Requested-With', 'Content-Type', 'Accept', 'Authorization', 'X-WP-Nonce', 'Content-Disposition'];
    const MAX_ORIGINS = 50;
    const HTACCESS_MARKER = 'ComboStore CORS';
    const ADMIN_PAGE = 'combostore-cors';

    const DEFAULTS = [
        'enabled' => true,
        'origins' => ['*'],
        'methods' => ['GET', 'POST', 'PUT', 'PATCH', 'DELETE'],
        'headers' => [],
        'credentials' => false,
        'images' => false,
        'fonts' => false,
        'max_age' => 600,
    ];

    /** Settings for this request, once read. */
    private static $settings = null;

    public function __construct()
    {
        add_action('plugins_loaded', array($this, 'send_early'), 1);
        add_action('rest_api_init', array($this, 'replace_core_cors'), 99);
        add_filter('rest_allowed_cors_headers', array($this, 'allowed_cors_headers'));
        add_action('rest_api_init', array($this, 'register_routes'));
        add_action('admin_menu', array($this, 'admin_menu'));
        add_action('admin_post_combostore_cors_save', array($this, 'admin_save'));
        add_action('combo_store_deactivation', array($this, 'remove_htaccess'));
    }

    /* ---------------------------------------------------------------- */
    /* Headers                                                           */

    /**
     * plugins_loaded: CORS headers for every request outside wp-admin pages
     * and the login screen, and the answer to an allowed preflight.
     */
    public function send_early()
    {
        $s = self::settings();
        if (!$s['enabled'] || !self::applies_to_request()) return;

        $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? ''));
        $requested = strtoupper((string) ($_SERVER['HTTP_ACCESS_CONTROL_REQUEST_METHOD'] ?? ''));
        $preflight = $method === 'OPTIONS' && $requested !== '';

        $sent = self::send_headers($preflight ? $requested : $method);

        if ($preflight && $sent) {
            status_header(204);
            header('Content-Length: 0');
            exit;
        }
    }

    /**
     * rest_api_init: core's rest_send_cors_headers echoes any origin with
     * credentials; while ComboStore's CORS is on, ours replace it.
     */
    public function replace_core_cors()
    {
        if (!self::settings()['enabled']) return;

        remove_filter('rest_pre_serve_request', 'rest_send_cors_headers');
        add_filter('rest_pre_serve_request', function ($served) {
            $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? ''));
            if ($method === 'OPTIONS') {
                $method = strtoupper((string) ($_SERVER['HTTP_ACCESS_CONTROL_REQUEST_METHOD'] ?? 'OPTIONS'));
            }
            self::send_headers($method);
            return $served;
        });
    }

    /** rest_allowed_cors_headers: core's list plus ours. */
    public function allowed_cors_headers($headers)
    {
        $s = self::settings();
        if (!$s['enabled']) return $headers;
        return array_values(array_unique(array_merge((array) $headers, self::DEFAULT_HEADERS, $s['headers'])));
    }

    /**
     * Send the headers for an allowed origin and method. Returns whether the
     * request's origin got an Access-Control-Allow-Origin.
     */
    private static function send_headers($method)
    {
        if (headers_sent()) return false;

        /* While this is on it owns the CORS headers: drop any another plugin set (and core's, for credentials). */
        foreach (['Access-Control-Allow-Origin', 'Access-Control-Allow-Credentials', 'Access-Control-Allow-Methods', 'Access-Control-Allow-Headers', 'Access-Control-Max-Age'] as $name) {
            header_remove($name);
        }

        $s = self::settings();
        $origin = self::request_origin();
        $wildcard = in_array('*', $s['origins'], true);

        static $vary_sent = false;
        if (!$wildcard && !$vary_sent) {
            header('Vary: Origin', false);
            $vary_sent = true;
        }

        if ($origin === '') return false;
        if ($method !== 'OPTIONS' && $method !== 'HEAD' && !in_array($method, $s['methods'], true)) return false;

        if ($wildcard) {
            header('Access-Control-Allow-Origin: *');
        } elseif (self::origin_allowed($origin, $s['origins'])) {
            header('Access-Control-Allow-Origin: ' . $origin);
        } else {
            return false;
        }

        header('Access-Control-Allow-Methods: ' . implode(', ', array_merge($s['methods'], ['OPTIONS'])));
        header('Access-Control-Allow-Headers: ' . implode(', ', array_values(array_unique(array_merge(self::DEFAULT_HEADERS, $s['headers'])))));
        header('Access-Control-Expose-Headers: X-WP-Total, X-WP-TotalPages, Link');

        if (self::credentials_allowed($s)) {
            header('Access-Control-Allow-Credentials: true');
        }

        if ($s['max_age'] > 0) {
            header('Access-Control-Max-Age: ' . (int) $s['max_age']);
        }

        return true;
    }

    /** Not for wp-admin screens or the login page; admin-ajax and everything else, yes. */
    private static function applies_to_request()
    {
        if (defined('WP_CLI') && WP_CLI) return false;

        $script = basename((string) ($_SERVER['SCRIPT_NAME'] ?? ''));
        if ($script === 'wp-login.php') return false;

        if (is_admin() && !(defined('DOING_AJAX') && DOING_AJAX) && $script !== 'admin-ajax.php') return false;

        return true;
    }

    /** The request's Origin header, without a trailing slash; '' when there is none. */
    private static function request_origin()
    {
        $origin = function_exists('get_http_origin') ? (string) get_http_origin() : (string) ($_SERVER['HTTP_ORIGIN'] ?? '');
        $origin = trim($origin);
        if ($origin === '' || $origin === 'null' || preg_match('/[\r\n\s]/', $origin)) return '';
        return rtrim($origin, '/');
    }

    private static function credentials_allowed(array $s)
    {
        return !empty($s['credentials']) && !in_array('*', $s['origins'], true);
    }

    /** Whether an origin matches one of the allowed entries. */
    public static function origin_allowed($origin, array $origins)
    {
        $origin = strtolower(rtrim((string) $origin, '/'));
        if ($origin === '') return false;

        foreach ($origins as $entry) {
            if ($entry === '*') return true;
            $pattern = self::origin_regex($entry);
            if ($pattern !== '' && preg_match('#^' . $pattern . '$#', $origin)) return true;
        }

        return false;
    }

    /**
     * An allowed entry as a regex body (no anchors or delimiters, safe for
     * both preg with # and Apache's SetEnvIf). '' for anything malformed.
     */
    private static function origin_regex($entry)
    {
        if (!preg_match('#^([a-z][a-z0-9+.-]*)://(\*\.|\*)?((?:[a-z0-9-]+)(?:\.[a-z0-9-]+)*)?(:[0-9]{1,5})?$#', (string) $entry, $m)) return '';
        $m = array_pad($m, 5, '');

        $scheme = preg_quote($m[1], '#');
        $port = $m[4] !== '' ? preg_quote($m[4], '#') : '';

        if ($m[2] === '*' && $m[3] === '') {
            /* scheme://* - any host on that scheme (chrome-extension://*). */
            return $scheme . '://[a-z0-9.-]+(:[0-9]{1,5})?';
        }
        /* "*example.com" (no dot) or no host at all. */
        if ($m[3] === '' || $m[2] === '*') return '';

        $host = preg_quote($m[3], '#');
        if ($m[2] === '*.') {
            return $scheme . '://([a-z0-9-]+\.)+' . $host . $port;
        }

        return $scheme . '://' . $host . $port;
    }

    /* ---------------------------------------------------------------- */
    /* Settings                                                          */

    public static function settings()
    {
        if (self::$settings !== null) return self::$settings;

        $stored = get_option(self::OPTION, null);

        if (!is_array($stored)) {
            self::$settings = self::clean(self::from_enable_cors_plugin() ?? self::DEFAULTS);
            if (self::$settings['enabled'] && !self::$settings['origins']) self::$settings['origins'] = ['*'];
            if (!in_array('POST', self::$settings['methods'], true)) self::$settings['methods'][] = 'POST';
            add_option(self::OPTION, self::$settings, '', true);
            if (self::$settings['images'] || self::$settings['fonts']) {
                self::write_htaccess(self::$settings);
            }
            return self::$settings;
        }

        return self::$settings = self::clean($stored);
    }

    /** The Enable CORS plugin's settings in our shape, or null when it has none. */
    private static function from_enable_cors_plugin()
    {
        $o = get_site_option('enable-cors-options', null);
        if (!is_array($o)) return null;

        $allowed = $o['allowed_for'] ?? ($o['allowedFor'] ?? []);
        if (is_string($allowed)) $allowed = [['value' => $allowed]];
        $origins = [];
        foreach ((array) $allowed as $row) {
            $value = is_array($row) ? ($row['value'] ?? '') : $row;
            if (is_string($value) && $value !== '') $origins[] = $value;
        }

        return [
            'enabled' => !empty($o['enable']),
            'origins' => $origins ?: ['*'],
            'methods' => (array) ($o['allowed_methods'] ?? ($o['allowedMethods'] ?? self::DEFAULTS['methods'])),
            'headers' => (array) ($o['allowed_header'] ?? ($o['allowedHeader'] ?? [])),
            'credentials' => !empty($o['allow_credentials'] ?? ($o['allowCredentials'] ?? false)),
            'images' => !empty($o['allow_image'] ?? ($o['allowImage'] ?? false)),
            'fonts' => !empty($o['allow_font'] ?? ($o['allowFont'] ?? false)),
            'max_age' => self::DEFAULTS['max_age'],
        ];
    }

    /** Settings with every field checked; $errors collects what was dropped. */
    private static function clean(array $raw, array &$errors = [])
    {
        $origins = [];
        foreach ((array) ($raw['origins'] ?? []) as $value) {
            $origin = self::clean_origin($value);
            if ($origin === null) {
                if (is_scalar($value) && trim((string) $value) !== '') $errors[] = 'Not an origin: ' . sanitize_text_field((string) $value);
                continue;
            }
            if ($origin === '*') { $origins = ['*']; break; }
            $origins[] = $origin;
        }
        $origins = array_slice(array_values(array_unique($origins)), 0, self::MAX_ORIGINS);

        $methods = array_values(array_intersect(self::METHODS, array_map('strtoupper', array_filter((array) ($raw['methods'] ?? []), 'is_string'))));

        $headers = [];
        foreach ((array) ($raw['headers'] ?? []) as $h) {
            $h = trim((string) $h);
            if ($h === '') continue;
            if (!preg_match('/^[A-Za-z0-9-]{1,64}$/', $h)) { $errors[] = 'Not a header name: ' . sanitize_text_field($h); continue; }
            if (in_array(strtolower($h), array_map('strtolower', self::DEFAULT_HEADERS), true)) continue;
            $headers[strtolower($h)] = $h;
        }

        return [
            'enabled' => !empty($raw['enabled']),
            'origins' => $origins,
            'methods' => $methods,
            'headers' => array_values($headers),
            'credentials' => !empty($raw['credentials']),
            'images' => !empty($raw['images']),
            'fonts' => !empty($raw['fonts']),
            'max_age' => max(0, min(86400, (int) ($raw['max_age'] ?? self::DEFAULTS['max_age']))),
        ];
    }

    /** "*", "scheme://host[:port]" or a wildcard form; a path is dropped. null when not an origin. */
    private static function clean_origin($value)
    {
        if (!is_scalar($value)) return null;
        $value = strtolower(trim((string) $value));
        if ($value === '*') return '*';

        if (!preg_match('#^([a-z][a-z0-9+.-]*)://([^/?\#]*)([/?\#].*)?$#', $value, $m)) return null;

        $origin = $m[1] . '://' . $m[2];
        return self::origin_regex($origin) === '' ? null : $origin;
    }

    private static function save(array $clean)
    {
        update_option(self::OPTION, $clean, true);
        self::$settings = $clean;
        return self::write_htaccess($clean);
    }

    /* ---------------------------------------------------------------- */
    /* .htaccess for static images and fonts                             */

    /**
     * Static files never reach PHP, so their headers come from Apache. Written
     * between "# BEGIN ComboStore CORS" markers in the site's .htaccess;
     * cleared when neither images nor fonts is on. Returns false when an
     * Apache .htaccess could not be written (no Apache is not a failure).
     */
    private static function write_htaccess(array $s)
    {
        $lines = [];

        if ($s['enabled'] && ($s['images'] || $s['fonts']) && $s['origins']) {
            if (in_array('*', $s['origins'], true)) {
                $set = ['Header set Access-Control-Allow-Origin "*"'];
            } else {
                $patterns = array_filter(array_map([self::class, 'origin_regex'], $s['origins']));
                $set = [
                    'SetEnvIfNoCase Origin "^(' . implode('|', $patterns) . ')$" CSTORE_CORS_ORIGIN=$0',
                    'Header set Access-Control-Allow-Origin %{CSTORE_CORS_ORIGIN}e env=CSTORE_CORS_ORIGIN',
                    'Header merge Vary Origin',
                ];
                if (!empty($s['credentials'])) {
                    $set[] = 'Header set Access-Control-Allow-Credentials true env=CSTORE_CORS_ORIGIN';
                }
            }

            $lines[] = '<IfModule mod_headers.c>';
            if ($s['fonts']) {
                $lines[] = '<FilesMatch "\.(ttf|ttc|otf|eot|woff2?|css)$">';
                $lines = array_merge($lines, $set);
                $lines[] = '</FilesMatch>';
            }
            if ($s['images']) {
                $lines[] = '<FilesMatch "\.(avifs?|bmp|cur|gif|ico|jpe?g|jxl|a?png|svgz?|webp)$">';
                $lines = array_merge($lines, $set);
                $lines[] = '</FilesMatch>';
            }
            $lines[] = '</IfModule>';
        }

        return self::put_htaccess($lines);
    }

    public function remove_htaccess()
    {
        self::put_htaccess([]);
    }

    private static function put_htaccess(array $lines)
    {
        if (!function_exists('get_home_path')) require_once ABSPATH . 'wp-admin/includes/file.php';
        if (!function_exists('insert_with_markers') || !function_exists('got_mod_rewrite')) require_once ABSPATH . 'wp-admin/includes/misc.php';

        $file = get_home_path() . '.htaccess';

        /* Nothing to clear and no block there yet: leave the file alone. */
        if (!$lines && (!is_file($file) || strpos((string) @file_get_contents($file), '# BEGIN ' . self::HTACCESS_MARKER) === false)) {
            return true;
        }

        if (!got_mod_rewrite()) return true;

        return (bool) insert_with_markers($file, self::HTACCESS_MARKER, $lines);
    }

    /* ---------------------------------------------------------------- */
    /* Routes (dashboard)                                                */

    public function register_routes()
    {
        foreach (['get_cors_settings', 'update_cors_settings'] as $route) {
            register_rest_route('combo-store/v2', '/' . $route, array(
                'methods' => 'POST',
                'callback' => array($this, $route),
                'permission_callback' => '__return_true',
            ));
        }
    }

    public function get_cors_settings($request)
    {
        $user = $this->auth($request);
        if (is_wp_error($user)) return $user;

        $this->respond($this->public_settings());
    }

    public function update_cors_settings($request)
    {
        $user = $this->auth($request);
        if (is_wp_error($user)) return $user;

        $b = json_decode($request->get_body(), true);
        $b = is_array($b) ? $b : [];

        $errors = [];
        $clean = self::clean(array_merge(self::settings(), array_intersect_key($b, self::DEFAULTS)), $errors);

        if ($errors) {
            return new WP_Error('invalid_cors', implode('. ', $errors), array('status' => 400));
        }
        if ($clean['enabled'] && !$clean['origins']) {
            return new WP_Error('invalid_cors', 'Add at least one allowed origin, or * for any.', array('status' => 400));
        }
        if ($clean['enabled'] && !in_array('POST', $clean['methods'], true)) {
            return new WP_Error('invalid_cors', 'POST must stay allowed: the dashboard and storefront send almost everything as POST.', array('status' => 400));
        }

        /* Never save a list that would cut off the dashboard doing the saving. */
        $origin = self::request_origin();
        if ($clean['enabled'] && $origin !== '' && !self::same_site_origin($origin) && !self::origin_allowed($origin, $clean['origins'])) {
            return new WP_Error('invalid_cors', 'This list would block ' . $origin . ', the dashboard you are saving from. Add it to the allowed origins.', array('status' => 400));
        }

        $written = self::save($clean);

        $out = $this->public_settings();
        $out['message'] = $written
            ? 'CORS settings saved.'
            : 'CORS settings saved, but .htaccess could not be updated for images and fonts. Make it writable and save again.';
        $this->respond($out);
    }

    private function public_settings()
    {
        if (!function_exists('is_plugin_active')) require_once ABSPATH . 'wp-admin/includes/plugin.php';

        $s = self::settings();
        $s['default_headers'] = self::DEFAULT_HEADERS;
        $s['methods_available'] = self::METHODS;
        $s['enable_cors_plugin_active'] = is_plugin_active('enable-cors/enable-cors.php');
        $s['request_origin'] = self::request_origin();
        $s['wp_admin_url'] = admin_url('options-general.php?page=' . self::ADMIN_PAGE);
        return $s;
    }

    private static function same_site_origin($origin)
    {
        $home = wp_parse_url(home_url());
        if (empty($home['scheme']) || empty($home['host'])) return false;
        $own = $home['scheme'] . '://' . $home['host'] . (empty($home['port']) ? '' : ':' . $home['port']);
        return strtolower($origin) === strtolower($own);
    }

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
        if (!$user || !array_intersect(self::ROLES, (array) $user->roles)) {
            return new WP_Error('forbidden', 'Only administrators can change CORS settings', array('status' => 403));
        }
        return $user;
    }

    private function respond($data)
    {
        die(wp_json_encode($data));
    }

    /* ---------------------------------------------------------------- */
    /* wp-admin: Settings > ComboStore CORS                              */

    public function admin_menu()
    {
        add_options_page('ComboStore CORS', 'ComboStore CORS', 'manage_options', self::ADMIN_PAGE, array($this, 'admin_page'));
    }

    public function admin_page()
    {
        if (!current_user_can('manage_options')) return;
        if (!function_exists('is_plugin_active')) require_once ABSPATH . 'wp-admin/includes/plugin.php';

        $s = self::settings();
        $notice = isset($_GET['cstore_cors']) ? sanitize_text_field(wp_unslash($_GET['cstore_cors'])) : '';
        $error = $notice === 'error' ? (string) get_transient('cstore_cors_admin_error_' . get_current_user_id()) : '';
        ?>
        <div class="wrap">
            <h1>ComboStore CORS</h1>
            <p>Which other sites (your dashboard and storefront) may call this WordPress site's API from the browser. The same settings are in the dashboard under Settings › API Keys › CORS.</p>
            <?php if ($notice === 'saved') : ?>
                <div class="notice notice-success"><p>CORS settings saved.</p></div>
            <?php elseif ($notice === 'htaccess') : ?>
                <div class="notice notice-warning"><p>CORS settings saved, but .htaccess could not be updated for images and fonts.</p></div>
            <?php elseif ($notice === 'error') : ?>
                <div class="notice notice-error"><p><?php echo esc_html($error ?: 'The settings could not be saved.'); ?></p></div>
            <?php endif; ?>
            <?php if (is_plugin_active('enable-cors/enable-cors.php')) : ?>
                <div class="notice notice-warning"><p>The Enable CORS plugin is still active. Its settings were copied here; deactivate it so the two do not send different headers.</p></div>
            <?php endif; ?>

            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                <input type="hidden" name="action" value="combostore_cors_save" />
                <?php wp_nonce_field('combostore_cors_save'); ?>
                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row">Enable</th>
                        <td><label><input type="checkbox" name="enabled" value="1" <?php checked($s['enabled']); ?> /> Send CORS headers</label></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="cstore-cors-origins">Allowed origins</label></th>
                        <td>
                            <textarea id="cstore-cors-origins" name="origins" rows="6" class="large-text code"><?php echo esc_textarea(implode("\n", $s['origins'])); ?></textarea>
                            <p class="description">One per line: <code>*</code> for any site, <code>https://shop.example.com</code>, <code>https://*.example.com</code> for every subdomain, <code>chrome-extension://*</code>.</p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">Allowed methods</th>
                        <td>
                            <?php foreach (self::METHODS as $m) : ?>
                                <label style="margin-right:12px"><input type="checkbox" name="methods[]" value="<?php echo esc_attr($m); ?>" <?php checked(in_array($m, $s['methods'], true)); ?> /> <?php echo esc_html($m); ?></label>
                            <?php endforeach; ?>
                            <p class="description">OPTIONS is always allowed.</p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="cstore-cors-headers">Extra request headers</label></th>
                        <td>
                            <input id="cstore-cors-headers" type="text" name="headers" class="regular-text code" value="<?php echo esc_attr(implode(', ', $s['headers'])); ?>" />
                            <p class="description">Always allowed: <?php echo esc_html(implode(', ', self::DEFAULT_HEADERS)); ?>.</p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">Credentials</th>
                        <td><label><input type="checkbox" name="credentials" value="1" <?php checked($s['credentials']); ?> /> Allow cookies (Access-Control-Allow-Credentials)</label>
                            <p class="description">Ignored while the origins list is <code>*</code>.</p></td>
                    </tr>
                    <tr>
                        <th scope="row">Static files</th>
                        <td>
                            <label style="margin-right:12px"><input type="checkbox" name="images" value="1" <?php checked($s['images']); ?> /> Images</label>
                            <label><input type="checkbox" name="fonts" value="1" <?php checked($s['fonts']); ?> /> Fonts and CSS</label>
                            <p class="description">Adds the headers to these files through .htaccess (Apache only).</p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="cstore-cors-maxage">Preflight cache</label></th>
                        <td><input id="cstore-cors-maxage" type="number" min="0" max="86400" name="max_age" value="<?php echo esc_attr($s['max_age']); ?>" class="small-text" /> seconds</td>
                    </tr>
                </table>
                <?php submit_button('Save CORS settings'); ?>
            </form>
        </div>
        <?php
    }

    public function admin_save()
    {
        if (!current_user_can('manage_options')) wp_die('Not allowed', 403);
        check_admin_referer('combostore_cors_save');

        $p = wp_unslash($_POST);
        $raw = [
            'enabled' => !empty($p['enabled']),
            'origins' => preg_split('/[\s,]+/', (string) ($p['origins'] ?? ''), -1, PREG_SPLIT_NO_EMPTY),
            'methods' => (array) ($p['methods'] ?? []),
            'headers' => preg_split('/[\s,]+/', (string) ($p['headers'] ?? ''), -1, PREG_SPLIT_NO_EMPTY),
            'credentials' => !empty($p['credentials']),
            'images' => !empty($p['images']),
            'fonts' => !empty($p['fonts']),
            'max_age' => (int) ($p['max_age'] ?? self::DEFAULTS['max_age']),
        ];

        $errors = [];
        $clean = self::clean($raw, $errors);
        if (!$errors && $clean['enabled'] && !$clean['origins']) $errors[] = 'Add at least one allowed origin, or * for any';
        if (!$errors && $clean['enabled'] && !in_array('POST', $clean['methods'], true)) $errors[] = 'POST must stay allowed';

        $back = admin_url('options-general.php?page=' . self::ADMIN_PAGE);

        if ($errors) {
            set_transient('cstore_cors_admin_error_' . get_current_user_id(), implode('. ', $errors) . '.', 60);
            wp_safe_redirect(add_query_arg('cstore_cors', 'error', $back));
            exit;
        }

        $written = self::save($clean);
        wp_safe_redirect(add_query_arg('cstore_cors', $written ? 'saved' : 'htaccess', $back));
        exit;
    }
}
