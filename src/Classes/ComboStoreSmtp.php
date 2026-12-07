<?php

namespace ComboStore\Classes;

if (!defined('ABSPATH')) exit;

use WP_Error;
use Exception;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;

/**
 * Outgoing mail through an SMTP server of the store's choosing.
 *
 * The store can keep several SMTP servers (a main provider and a backup, say)
 * and pick one. While "enabled" is on, every wp_mail() - order emails,
 * notifications, affiliate mails, and Marketing when its mailer is set to
 * "WordPress" - goes out through the selected server, via phpmailer_init.
 * Marketing's own SMTP mailer uses its own PHPMailer and is not affected;
 * Marketing set to "Store SMTP" sends through selected_server() itself.
 *
 * Servers live in their own option (combo_store_smtp), never in the store
 * settings blob: get_settings_public hands that blob out, and these hold
 * passwords. A password is never sent back to the browser - only whether one
 * is saved - and an empty password on save keeps the one already stored.
 *
 * Routes (POST, Bearer JWT, administrator or store_manager):
 * get_smtp_settings, update_smtp_settings, smtp_test.
 */
class ComboStoreSmtp
{
    const OPTION = 'combo_store_smtp';
    const ROLES = ['administrator', 'store_manager'];
    const MAX_SERVERS = 20;
    const ENCRYPTIONS = ['tls', 'ssl', 'none'];

    public function __construct()
    {
        add_action('rest_api_init', array($this, 'register_routes'));
        add_action('phpmailer_init', array($this, 'configure_phpmailer'), 20);
    }

    public function register_routes()
    {
        foreach (['get_smtp_settings', 'update_smtp_settings', 'smtp_test'] as $route) {
            register_rest_route('combo-store/v2', '/' . $route, array(
                'methods' => 'POST',
                'callback' => array($this, $route),
                'permission_callback' => '__return_true',
            ));
        }
    }

    /* ---------------------------------------------------------------- */
    /* Sending                                                           */

    /** The selected server when SMTP is switched on and usable, else null. */
    public static function active_server()
    {
        $s = self::stored();

        if (empty($s['enabled']) || $s['active'] === '') {
            return null;
        }

        foreach ($s['servers'] as $server) {
            if ($server['id'] === $s['active'] && $server['host'] !== '') {
                return $server;
            }
        }

        return null;
    }

    /**
     * The selected server whether or not the store-wide switch is on, else
     * null. For senders that chose to use it outright (Marketing's "Store
     * SMTP"), where "enabled" - which is about wp_mail - does not apply.
     */
    public static function selected_server()
    {
        $s = self::stored();

        foreach ($s['servers'] as $server) {
            if ($server['id'] === $s['active'] && $server['host'] !== '') {
                return $server;
            }
        }

        return null;
    }

    /** Point PHPMailer at a server. Shared by wp_mail, the test send and Marketing. */
    public static function apply_server($phpmailer, array $server)
    {
        $phpmailer->isSMTP();
        $phpmailer->Host = $server['host'];
        $phpmailer->Port = (int) $server['port'];
        $phpmailer->Timeout = 20;

        if ($server['encryption'] === 'none') {
            $phpmailer->SMTPSecure = '';
            /* Otherwise PHPMailer upgrades to TLS on its own when offered, which "none" means not to. */
            $phpmailer->SMTPAutoTLS = false;
        } else {
            $phpmailer->SMTPSecure = $server['encryption'];
        }

        $phpmailer->SMTPAuth = !empty($server['auth']);

        if ($phpmailer->SMTPAuth) {
            $phpmailer->Username = $server['username'];
            $phpmailer->Password = $server['password'];
        }

        /*
            Most SMTP providers refuse - or quietly junk - mail "from" an
            address the account does not own, so a from address set on the
            server is used for everything sent through it. The display name
            the email asked for is kept unless the server names one.
        */
        if ($server['from_email'] !== '') {
            $name = $server['from_name'] !== '' ? $server['from_name'] : (string) $phpmailer->FromName;
            $phpmailer->setFrom($server['from_email'], $name, false);
        }
    }

    /** phpmailer_init: route wp_mail() through the selected server. */
    public function configure_phpmailer($phpmailer)
    {
        $server = self::active_server();

        if (!$server) {
            return;
        }

        try {
            self::apply_server($phpmailer, $server);
        } catch (Exception $e) {
            /* A bad from address must not stop the mail; PHP mail's own default stands. */
            error_log('ComboStore SMTP: could not apply server "' . $server['label'] . '": ' . $e->getMessage());
        }
    }

    /* ---------------------------------------------------------------- */
    /* Routes                                                            */

    public function get_smtp_settings($request)
    {
        $user = $this->auth($request);
        if (is_wp_error($user)) return $user;

        $this->respond($this->public_settings());
    }

    public function update_smtp_settings($request)
    {
        $user = $this->auth($request);
        if (is_wp_error($user)) return $user;

        $b = $this->body($request);
        $current = self::stored();

        $saved_passwords = [];
        foreach ($current['servers'] as $server) {
            $saved_passwords[$server['id']] = $server['password'];
        }

        $incoming = isset($b['servers']) && is_array($b['servers']) ? array_values($b['servers']) : $current['servers'];

        if (count($incoming) > self::MAX_SERVERS) {
            return new WP_Error('smtp_error', 'At most ' . self::MAX_SERVERS . ' SMTP servers can be saved.', array('status' => 400));
        }

        $servers = [];
        $seen = [];

        foreach ($incoming as $index => $raw) {
            $server = self::clean_server(is_array($raw) ? $raw : []);

            if (is_wp_error($server)) {
                return new WP_Error('smtp_error', 'Server ' . ($index + 1) . ': ' . $server->get_error_message(), array('status' => 400));
            }

            /* A duplicate id would make "selected" ambiguous; give the copy its own. */
            if ($server['id'] === '' || isset($seen[$server['id']])) {
                $server['id'] = 'smtp_' . wp_generate_password(10, false, false);
            }
            $seen[$server['id']] = true;

            /* An empty password means "keep the saved one" unless clearing was asked for. */
            if ($server['password'] === '' && empty($raw['clear_password']) && isset($saved_passwords[$server['id']])) {
                $server['password'] = $saved_passwords[$server['id']];
            }

            $servers[] = $server;
        }

        $active = isset($b['active']) ? sanitize_key((string) $b['active']) : $current['active'];
        if (!isset($seen[$active])) {
            $active = $servers ? $servers[0]['id'] : '';
        }

        $enabled = isset($b['enabled']) ? (bool) $b['enabled'] : $current['enabled'];
        if (!$servers) {
            $enabled = false;
        }

        update_option(self::OPTION, ['enabled' => $enabled, 'active' => $active, 'servers' => $servers], false);

        $this->respond(array_merge(['status' => 'success', 'message' => 'SMTP settings saved.'], $this->public_settings()));
    }

    /**
     * Send one test email through a server as it stands in the form - saved
     * or not - so a typo is found before buyers' order emails go missing.
     * The password may be left blank to use the one saved for that server.
     */
    public function smtp_test($request)
    {
        $user = $this->auth($request);
        if (is_wp_error($user)) return $user;

        $b = $this->body($request);
        $to = sanitize_email((string) ($b['to'] ?? ''));

        if (!is_email($to)) {
            return new WP_Error('smtp_error', 'Enter an email address to send the test to.', array('status' => 400));
        }

        $server = self::clean_server(isset($b['server']) && is_array($b['server']) ? $b['server'] : []);

        if (is_wp_error($server)) {
            return new WP_Error('smtp_error', $server->get_error_message(), array('status' => 400));
        }

        if ($server['password'] === '' && $server['id'] !== '') {
            foreach (self::stored()['servers'] as $saved) {
                if ($saved['id'] === $server['id']) {
                    $server['password'] = $saved['password'];
                }
            }
        }

        if (!class_exists('\PHPMailer\PHPMailer\PHPMailer')) {
            require_once ABSPATH . WPINC . '/PHPMailer/PHPMailer.php';
            require_once ABSPATH . WPINC . '/PHPMailer/SMTP.php';
            require_once ABSPATH . WPINC . '/PHPMailer/Exception.php';
        }

        $mailer = new \PHPMailer\PHPMailer\PHPMailer(true);
        $log = [];

        try {
            $mailer->CharSet = 'UTF-8';
            /* The SMTP conversation, kept for the error message - never echoed raw (it can hold the AUTH line). */
            $mailer->SMTPDebug = 2;
            $mailer->Debugoutput = function ($line) use (&$log) {
                $log[] = trim((string) $line);
            };

            /*
                The sender, when the server names none: the site's admin
                email, else wordpress@<site> as WordPress itself would use -
                whichever is a valid address (a bare "localhost" is not).
            */
            if ($server['from_email'] === '') {
                $site = preg_replace('/^www\./', '', (string) (wp_parse_url(home_url(), PHP_URL_HOST) ?: ''));
                $fallback = array_values(array_filter([get_option('admin_email'), 'wordpress@' . $site], 'is_email'));

                if (!$fallback) {
                    return new WP_Error('smtp_error', 'Set a from email on this server - the site has no valid address to send the test from.', array('status' => 400));
                }

                $mailer->setFrom($fallback[0], get_bloginfo('name') ?: 'Store', false);
            }

            self::apply_server($mailer, $server);

            $mailer->addAddress($to);
            $mailer->isHTML(true);
            $mailer->Subject = 'SMTP test from ' . (get_bloginfo('name') ?: 'your store');
            $mailer->Body = '<p>This is a test email sent through the SMTP server <strong>' . esc_html($server['label'] ?: $server['host']) . '</strong> (' . esc_html($server['host'] . ':' . $server['port']) . ').</p><p>If you can read this, the server works.</p>';
            $mailer->AltBody = 'This is a test email sent through the SMTP server ' . ($server['label'] ?: $server['host']) . '. If you can read this, the server works.';
            $mailer->send();
        } catch (Exception $e) {
            return new WP_Error('smtp_error', self::explain_failure($mailer->ErrorInfo ?: $e->getMessage(), $log), array('status' => 502));
        }

        $this->respond(['status' => 'success', 'message' => 'Test email sent to ' . $to . ' through ' . ($server['label'] ?: $server['host']) . '.']);
    }

    /* ---------------------------------------------------------------- */
    /* Helpers                                                           */

    /** The option, normalised. */
    private static function stored()
    {
        $s = get_option(self::OPTION, []);
        $s = is_array($s) ? $s : [];
        $servers = [];

        foreach ((array) ($s['servers'] ?? []) as $raw) {
            $server = self::clean_server(is_array($raw) ? $raw : [], false);
            if (!is_wp_error($server)) {
                $servers[] = $server;
            }
        }

        return [
            'enabled' => !empty($s['enabled']),
            'active' => (string) ($s['active'] ?? ''),
            'servers' => $servers,
        ];
    }

    /**
     * One server's fields, validated. $strict = false is for what is already
     * stored, which only needs its shape fixed, not to be refused.
     */
    private static function clean_server(array $raw, $strict = true)
    {
        $encryption = strtolower((string) ($raw['encryption'] ?? 'tls'));
        $encryption = in_array($encryption, self::ENCRYPTIONS, true) ? $encryption : 'tls';

        $port = (int) ($raw['port'] ?? 0);
        if ($port < 1 || $port > 65535) {
            $port = $encryption === 'ssl' ? 465 : 587;
        }

        $server = [
            'id' => sanitize_key((string) ($raw['id'] ?? '')),
            'label' => sanitize_text_field((string) ($raw['label'] ?? '')),
            'host' => strtolower(trim(sanitize_text_field((string) ($raw['host'] ?? '')))),
            'port' => $port,
            'encryption' => $encryption,
            'auth' => !array_key_exists('auth', $raw) || !empty($raw['auth']),
            'username' => trim((string) ($raw['username'] ?? '')),
            /* Passwords are used as typed: sanitizing would change them. */
            'password' => (string) ($raw['password'] ?? ''),
            'from_email' => sanitize_email((string) ($raw['from_email'] ?? '')),
            'from_name' => sanitize_text_field((string) ($raw['from_name'] ?? '')),
        ];

        if (!$strict) {
            return $server;
        }

        if ($server['host'] === '' || !preg_match('/^[a-z0-9.-]+$/', $server['host'])) {
            return new WP_Error('smtp_error', 'Enter the SMTP host, e.g. smtp.gmail.com.');
        }

        if (trim((string) ($raw['from_email'] ?? '')) !== '' && !is_email($server['from_email'])) {
            return new WP_Error('smtp_error', 'The from email is not a valid address.');
        }

        if ($server['label'] === '') {
            $server['label'] = $server['host'];
        }

        return $server;
    }

    /** What the browser may see: everything but the passwords. */
    private function public_settings()
    {
        $s = self::stored();

        $servers = array_map(function ($server) {
            $server['has_password'] = $server['password'] !== '';
            $server['password'] = '';
            return $server;
        }, $s['servers']);

        return ['enabled' => $s['enabled'], 'active' => $s['active'], 'servers' => $servers];
    }

    /** A failed test in words an admin can act on, from PHPMailer's error and the SMTP log. */
    private static function explain_failure($error, array $log)
    {
        $text = strtolower($error . ' ' . implode(' ', $log));

        if (strpos($text, 'could not authenticate') !== false || strpos($text, '535') !== false) {
            return 'The server refused the username or password. For Gmail, use an app password, not your account password.';
        }
        if (strpos($text, 'could not connect') !== false || strpos($text, 'connection refused') !== false || strpos($text, 'timed out') !== false) {
            return 'Could not connect to the server. Check the host and port, and that this host allows outgoing connections on that port.';
        }
        if (strpos($text, 'certificate') !== false || strpos($text, 'ssl') !== false && strpos($text, 'error') !== false) {
            return 'The secure connection failed. Try the other encryption option (TLS on 587, SSL on 465).';
        }
        if (strpos($text, 'sender address rejected') !== false || strpos($text, '553') !== false || strpos($text, '550') !== false) {
            return 'The server would not send from that address. Set a from email the SMTP account is allowed to use.';
        }

        return 'The test email could not be sent: ' . wp_strip_all_tags((string) $error);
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
            return new WP_Error('forbidden', 'You are not allowed to manage email settings', array('status' => 403));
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
