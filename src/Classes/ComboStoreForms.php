<?php

namespace ComboStore\Classes;

if (!defined('ABSPATH')) exit();

use WP_Error;
use WP_REST_Response;
use Exception;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;

/**
 * Form Maker submissions (the page builder's formWrap element, ported from
 * the combo-blocks form-wrap block).
 *
 * The storefront posts a form's FormData - files included - with the
 * formWrap block's id. Everything the server does with it comes from that
 * block as saved in the active site template's parts or a published page,
 * never from the request: which fields exist and their rules, whether to
 * save, who to email, the auto-reply and webhook. A visitor can only send
 * values for fields the merchant built, and cannot point the emails or the
 * webhook anywhere else. The field rules mirror the storefront's
 * components/PageBuilder/elements/formFields.js - keep the two in step.
 *
 * Entries are rows of cstore_form_entries. `fields` is JSON:
 *   [{ name, label, type, value }] - value a string, a list of strings
 *   (checkboxes, multi-selects) or, for a file field, a list of
 *   { key, name, size, type, path } where path is relative to the uploads
 *   folder.
 * Uploaded files go to uploads/cstore-forms/YYYY/MM under unguessable names,
 * with an .htaccess denying direct access; staff download them through
 * get_form_file. A form that does not save entries still emails its files
 * as attachments and then deletes them.
 *
 * Routes (POST, combo-store/v2):
 *   submit_form          - anyone (token optional, required when the form is
 *                          signed-in only); 20 per IP per hour; reCAPTCHA
 *                          form key "forms" (ComboStoreRecaptcha)
 *   get_form_entries     - staff: list, filters, per-form counts
 *   get_form_entry       - staff: one entry (marks it read)
 *   update_form_entries  - staff: mark read / unread
 *   delete_form_entries  - staff: delete entries and their files
 *   get_form_file        - staff: the bytes of one uploaded file
 *   export_form_entries  - staff: the entries matching the list filters as CSV
 */
class ComboStoreForms
{
    const SCHEMA_VERSION = 1;
    const STAFF_ROLES = ['administrator', 'store_manager', 'shop_manager'];

    const FORM_TYPE = 'formWrap';
    const FIELD_TYPES = ['formFieldInput', 'formFieldTextarea', 'formFieldFile', 'formFieldSelect', 'formFieldCheckbox', 'formFieldRadio'];
    const INPUT_TYPES = ['text', 'email', 'tel', 'number', 'url', 'date', 'time', 'datetime-local', 'password', 'color', 'hidden'];

    /* Same list as formFields.js FILE_EXTENSIONS: nothing a browser or a server would run. */
    const FILE_EXTENSIONS = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'odt', 'ods', 'txt', 'csv', 'zip', 'mp3', 'wav', 'mp4', 'mov'];

    const INPUT_LENGTH = 500;
    const TEXTAREA_LENGTH = 10000;
    const MAX_FILES = 10;
    const MAX_FILE_MB = 20;

    /* Files attached to the store's email, at most (the rest are listed). */
    const ATTACH_MAX_BYTES = 10485760;

    const SUBMIT_LIMIT_PER_HOUR = 20;
    const UPLOAD_FOLDER = 'cstore-forms';
    const STATUSES = ['unread', 'read'];

    /* Rows one CSV export may hold. */
    const EXPORT_LIMIT = 10000;

    public function __construct()
    {
        add_action('rest_api_init', array($this, 'maybe_upgrade_schema'), 5);
        add_action('rest_api_init', array($this, 'register_routes'));
    }

    public function register_routes()
    {
        foreach (['submit_form', 'get_form_entries', 'get_form_entry', 'update_form_entries', 'delete_form_entries', 'get_form_file', 'export_form_entries'] as $route) {
            register_rest_route('combo-store/v2', '/' . $route, array(
                'methods'  => 'POST',
                'callback' => array($this, $route),
                'permission_callback' => '__return_true',
            ));
        }
    }

    /* ---------------------------------------------------------------- */
    /* Schema                                                            */
    /* ---------------------------------------------------------------- */

    private function table()
    {
        global $wpdb;
        return $wpdb->prefix . 'cstore_form_entries';
    }

    public function maybe_upgrade_schema()
    {
        if ((int) get_option('combo_store_forms_schema', 0) >= self::SCHEMA_VERSION) return;

        global $wpdb;
        $table = $this->table();
        $charset_collate = $wpdb->get_charset_collate();

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';

        dbDelta("CREATE TABLE $table (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            form_id varchar(64) NOT NULL DEFAULT '',
            form_name varchar(190) NOT NULL DEFAULT '',
            page_url varchar(500) NOT NULL DEFAULT '',
            fields longtext NOT NULL,
            email varchar(190) NOT NULL DEFAULT '',
            userid bigint(20) unsigned NOT NULL DEFAULT 0,
            status varchar(20) NOT NULL DEFAULT 'unread',
            ip varchar(64) NOT NULL DEFAULT '',
            user_agent varchar(255) NOT NULL DEFAULT '',
            created_at datetime NOT NULL,
            PRIMARY KEY  (id),
            KEY form_id (form_id),
            KEY status (status),
            KEY created_at (created_at)
        ) $charset_collate;");

        if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $table)) !== $table) return;

        update_option('combo_store_forms_schema', self::SCHEMA_VERSION, false);
    }

    /* ---------------------------------------------------------------- */
    /* Helpers                                                           */
    /* ---------------------------------------------------------------- */

    private function body($request)
    {
        $body = json_decode($request->get_body(), true);
        return is_array($body) ? $body : [];
    }

    private function fail($code, $message, $status = 400, $extra = [])
    {
        return new WP_Error($code, $message, array_merge(['status' => $status], $extra));
    }

    /** The token's user, null without a (valid) token. */
    private function token_user($request)
    {
        $token = $request->get_header('Authorization');
        if (!$token) return null;
        try {
            $decoded = JWT::decode(str_replace('Bearer ', '', $token), new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        } catch (Exception $e) {
            return null;
        }
        $user_id = $decoded->sub ?? $decoded->user_id ?? $decoded->data->user->id ?? null;
        $user = $user_id ? get_user_by('id', $user_id) : null;
        return $user ?: null;
    }

    private function staff($request)
    {
        $user = $this->token_user($request);
        if (!$user) {
            return $this->fail('invalid_token', 'Invalid or expired token', 401);
        }
        if (!array_intersect(self::STAFF_ROLES, (array) $user->roles)) {
            return $this->fail('forbidden', 'You are not allowed to view form entries', 403);
        }
        return $user;
    }

    private function client_ip()
    {
        $ip = $_SERVER['HTTP_CF_CONNECTING_IP'] ?? $_SERVER['REMOTE_ADDR'] ?? '';
        return mb_substr(preg_replace('/[^0-9a-f:.]/i', '', (string) $ip), 0, 64);
    }

    /** formFields.js cleanName: [a-z0-9_-] per character, at most 64. */
    public static function clean_name($value)
    {
        $name = preg_replace('/[^a-z0-9_-]/u', '_', mb_strtolower(trim((string) $value)));
        return mb_substr((string) $name, 0, 64);
    }

    /** formFields.js fieldName: options.name, else the label, else the block id. */
    public static function field_name(array $node)
    {
        foreach (['name', 'label'] as $key) {
            $name = self::clean_name($node['options'][$key] ?? '');
            if (preg_match('/[a-z0-9]/', $name)) return $name;
        }
        return self::clean_name($node['id'] ?? '');
    }

    private static function opt(array $node, $key, $default = null)
    {
        return isset($node['options']) && is_array($node['options']) && array_key_exists($key, $node['options']) ? $node['options'][$key] : $default;
    }

    private static function is_multi(array $node)
    {
        $type = $node['type'] ?? '';
        if ($type === 'formFieldCheckbox') return true;
        if ($type === 'formFieldSelect' || $type === 'formFieldFile') return !empty(self::opt($node, 'multiple'));
        return false;
    }

    /** [{label, value}] with value falling back to the label, blanks dropped. */
    private static function choices(array $node)
    {
        $out = [];
        foreach ((array) self::opt($node, 'choices', []) as $choice) {
            if (!is_array($choice)) continue;
            $label = (string) ($choice['label'] ?? '');
            $value = trim((string) ($choice['value'] ?? ''));
            if ($value === '') $value = trim($label);
            if ($value === '') continue;
            $out[] = ['label' => $label, 'value' => $value];
        }
        return $out;
    }

    private static function file_types(array $node)
    {
        $raw = self::opt($node, 'fileTypes', []);
        $list = is_array($raw) ? $raw : explode(',', (string) $raw);
        $types = [];
        foreach ($list as $type) {
            $type = ltrim(strtolower(trim((string) $type)), '.');
            if (in_array($type, self::FILE_EXTENSIONS, true)) $types[$type] = true;
        }
        return $types ? array_keys($types) : ['jpg', 'jpeg', 'png', 'pdf'];
    }

    private static function max_files(array $node)
    {
        if (empty(self::opt($node, 'multiple'))) return 1;
        $n = (int) self::opt($node, 'maxFiles', 3);
        return min(self::MAX_FILES, max(1, $n ?: 3));
    }

    private static function max_file_bytes(array $node)
    {
        $mb = (float) self::opt($node, 'maxSizeMb', 5);
        $mb = min(self::MAX_FILE_MB, max(0.1, $mb ?: 5));
        return (int) ($mb * 1024 * 1024);
    }

    /* ---------------------------------------------------------------- */
    /* Finding the form                                                  */
    /* ---------------------------------------------------------------- */

    /**
     * The saved formWrap block with this id, from the active site template's
     * parts or a published page/post (where the storefront renders blocks
     * from - as ComboStoreRest::checkout_block_options), or null.
     */
    public function find_form($form_id)
    {
        if (!is_string($form_id) || !preg_match('/^[A-Za-z0-9_-]{1,64}$/', $form_id)) return null;

        global $wpdb;
        $settings = get_option('combo_store_settings', []);
        $template_id = isset($settings['site_template']['template_id']) ? absint($settings['site_template']['template_id']) : 0;
        $like_id = '%' . $wpdb->esc_like($form_id) . '%';
        $like_type = '%' . $wpdb->esc_like(self::FORM_TYPE) . '%';
        $sources = [];

        if ($template_id) {
            $sources = (array) $wpdb->get_col($wpdb->prepare(
                "SELECT content FROM {$wpdb->prefix}cstore_template_parts WHERE template_id = %d AND content LIKE %s AND content LIKE %s",
                $template_id,
                $like_id,
                $like_type
            ));
        }

        $sources = array_merge($sources, (array) $wpdb->get_col($wpdb->prepare(
            "SELECT post_content FROM {$wpdb->posts} WHERE post_status = 'publish' AND post_content LIKE %s AND post_content LIKE %s LIMIT 20",
            $like_id,
            $like_type
        )));

        $found = null;
        $walk = function ($node) use (&$walk, &$found, $form_id) {
            if ($found !== null || !is_array($node)) return;
            if (($node['type'] ?? null) === self::FORM_TYPE && (string) ($node['id'] ?? '') === $form_id) {
                $found = $node;
                return;
            }
            foreach ($node as $child) {
                if (is_array($child)) $walk($child);
            }
        };

        foreach ($sources as $content) {
            $walk(json_decode((string) $content, true));
            if ($found !== null) break;
        }

        return $found;
    }

    /** The field blocks of a form, in order, not descending into another form. */
    public static function form_fields(array $form)
    {
        $found = [];
        $walk = function ($list) use (&$walk, &$found) {
            foreach ((array) $list as $node) {
                if (!is_array($node) || ($node['type'] ?? '') === self::FORM_TYPE) continue;
                if (in_array($node['type'] ?? '', self::FIELD_TYPES, true)) $found[] = $node;
                if (!empty($node['children'])) $walk($node['children']);
            }
        };
        $walk($form['children'] ?? []);
        return $found;
    }

    /* ---------------------------------------------------------------- */
    /* Validation (formFields.js validateField)                          */
    /* ---------------------------------------------------------------- */

    private static function message(array $node, $key)
    {
        $defaults = [
            'required' => 'This field is required.',
            'email' => 'Please enter a valid email address.',
            'url' => 'Please enter a valid web address, starting with http:// or https://.',
            'tel' => 'Please enter a valid phone number.',
            'number' => 'Please enter a number.',
            'choice' => 'Please choose one of the options.',
        ];
        if ($key === 'required' && trim((string) self::opt($node, 'requiredMessage', '')) !== '') return (string) self::opt($node, 'requiredMessage');
        if (trim((string) self::opt($node, 'errorMessage', '')) !== '') return (string) self::opt($node, 'errorMessage');
        return $defaults[$key];
    }

    /** The posted values of a field as a list of strings. */
    private function posted_values($request, array $node)
    {
        $raw = $request->get_param(self::field_name($node));
        $list = is_array($raw) ? $raw : ($raw === null ? [] : [$raw]);
        $out = [];
        foreach ($list as $value) {
            if (is_array($value) || is_object($value)) continue;
            $value = (string) $value;
            if (trim($value) !== '') $out[] = $value;
        }
        return $out;
    }

    /** The uploaded files of a field as [{name, type, tmp_name, error, size}]. */
    private function posted_files($request, array $node)
    {
        $files = $request->get_file_params();
        $entry = $files[self::field_name($node)] ?? null;
        if (!is_array($entry) || !isset($entry['name'])) return [];

        $out = [];
        if (is_array($entry['name'])) {
            foreach ($entry['name'] as $i => $name) {
                $out[] = ['name' => $name, 'type' => $entry['type'][$i] ?? '', 'tmp_name' => $entry['tmp_name'][$i] ?? '', 'error' => $entry['error'][$i] ?? UPLOAD_ERR_NO_FILE, 'size' => $entry['size'][$i] ?? 0];
            }
        } else {
            $out[] = $entry;
        }

        return array_values(array_filter($out, function ($f) {
            return (int) $f['error'] !== UPLOAD_ERR_NO_FILE && (string) $f['name'] !== '';
        }));
    }

    /** The error for one field, or null. */
    private function validate_field(array $node, array $values, array $files)
    {
        $type = $node['type'] ?? '';
        $required = !empty(self::opt($node, 'required'));

        if ($type === 'formFieldFile') {
            if (!$files) return $required ? self::message($node, 'required') : null;
            $max = self::max_files($node);
            if (count($files) > $max) return $max === 1 ? 'Please choose one file.' : sprintf('Please choose at most %d files.', $max);
            $types = self::file_types($node);
            $bytes = self::max_file_bytes($node);
            foreach ($files as $file) {
                $name = sanitize_file_name((string) $file['name']);
                if ((int) $file['error'] === UPLOAD_ERR_INI_SIZE || (int) $file['error'] === UPLOAD_ERR_FORM_SIZE) return sprintf('%s is too large for the server.', $name);
                if ((int) $file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) return sprintf('%s could not be uploaded. Please try again.', $name);
                $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
                if (!in_array($ext, $types, true)) return sprintf('%s: only %s files are allowed.', $name, implode(', ', $types));
                if ((int) $file['size'] > $bytes) return sprintf('%s is larger than %s MB.', $name, rtrim(rtrim(number_format($bytes / 1048576, 1), '0'), '.'));
                /* The content must be what the extension says (an image really an image...). */
                $check = @wp_check_filetype_and_ext($file['tmp_name'], $name); /* @: core notices on tiny files would break the JSON */
                if (empty($check['ext']) || !in_array(strtolower($check['ext']), self::FILE_EXTENSIONS, true)) return sprintf('%s does not look like a %s file.', $name, strtoupper($ext));
            }
            return null;
        }

        if (!$values) return $required ? self::message($node, 'required') : null;

        if (in_array($type, ['formFieldSelect', 'formFieldRadio', 'formFieldCheckbox'], true)) {
            $allowed = array_column(self::choices($node), 'value');
            foreach ($values as $value) {
                if (!in_array($value, $allowed, true)) return self::message($node, 'choice');
            }
            if ($type !== 'formFieldCheckbox' && !self::is_multi($node) && count($values) > 1) return self::message($node, 'choice');
            return null;
        }

        $value = $values[0];
        $cap = $type === 'formFieldTextarea' ? self::TEXTAREA_LENGTH : self::INPUT_LENGTH;
        $min_length = (int) self::opt($node, 'minLength', 0);
        $max_length = min($cap, (int) self::opt($node, 'maxLength', 0) ?: $cap);
        $length = mb_strlen($value);
        $custom = trim((string) self::opt($node, 'errorMessage', ''));
        if ($min_length && $length < $min_length) return $custom ?: sprintf('Please enter at least %d characters.', $min_length);
        if ($length > $max_length) return $custom ?: sprintf('Please enter at most %d characters.', $max_length);

        if ($type === 'formFieldInput') {
            $input_type = (string) self::opt($node, 'inputType', 'text');
            $trimmed = trim($value);
            if ($input_type === 'email' && !is_email($trimmed)) return self::message($node, 'email');
            if ($input_type === 'url' && !preg_match('~^https?://[^\s.]+\.\S+$~i', $trimmed)) return self::message($node, 'url');
            if ($input_type === 'tel' && !preg_match('/^\+?[\d\s\-().]{6,20}$/', $trimmed)) return self::message($node, 'tel');
            if ($input_type === 'number') {
                if (!is_numeric($trimmed)) return self::message($node, 'number');
                $min = self::opt($node, 'min', '');
                $max = self::opt($node, 'max', '');
                if ($min !== '' && $min !== null && (float) $trimmed < (float) $min) return $custom ?: sprintf('Please enter %s or more.', $min);
                if ($max !== '' && $max !== null && (float) $trimmed > (float) $max) return $custom ?: sprintf('Please enter %s or less.', $max);
            }
            $pattern = (string) self::opt($node, 'pattern', '');
            if ($pattern !== '') {
                $regex = '~^(?:' . str_replace('~', '\~', $pattern) . ')$~u';
                $match = @preg_match($regex, $value);
                /* A broken pattern (false) is ignored, as the storefront does. */
                if ($match === 0) return $custom ?: 'Please match the requested format.';
            }
        }

        return null;
    }

    /* ---------------------------------------------------------------- */
    /* Files                                                             */
    /* ---------------------------------------------------------------- */

    /** uploads/cstore-forms, created with its deny-all .htaccess. */
    private function upload_base()
    {
        $uploads = wp_upload_dir();
        $base = trailingslashit($uploads['basedir']) . self::UPLOAD_FOLDER;
        if (!is_dir($base)) wp_mkdir_p($base);
        if (!file_exists($base . '/.htaccess')) {
            @file_put_contents($base . '/.htaccess', "# Form Maker uploads: served to staff through the REST API only.\nRequire all denied\n<IfModule !mod_authz_core.c>\nDeny from all\n</IfModule>\nOptions -Indexes\n");
        }
        if (!file_exists($base . '/index.php')) {
            @file_put_contents($base . '/index.php', "<?php\n// Silence is golden.\n");
        }
        return ['dir' => $uploads['basedir'], 'base' => $base];
    }

    /** Move one checked upload into the folder. Returns the stored record or null. */
    private function store_file(array $file)
    {
        $paths = $this->upload_base();
        $sub = gmdate('Y/m');
        $dir = $paths['base'] . '/' . $sub;
        if (!is_dir($dir) && !wp_mkdir_p($dir)) return null;

        $original = sanitize_file_name((string) $file['name']);
        $key = wp_generate_password(24, false, false);
        $target = $dir . '/' . $key . '-' . $original;

        if (!@move_uploaded_file($file['tmp_name'], $target)) return null;
        @chmod($target, 0640);

        $check = wp_check_filetype($original);
        return [
            'key' => $key,
            'name' => $original,
            'size' => (int) $file['size'],
            'type' => (string) ($check['type'] ?: 'application/octet-stream'),
            'path' => self::UPLOAD_FOLDER . '/' . $sub . '/' . $key . '-' . $original,
        ];
    }

    private function file_abs_path($relative)
    {
        $relative = (string) $relative;
        if (strpos($relative, self::UPLOAD_FOLDER . '/') !== 0 || strpos($relative, '..') !== false) return null;
        $uploads = wp_upload_dir();
        return trailingslashit($uploads['basedir']) . $relative;
    }

    private function delete_entry_files(array $fields)
    {
        foreach ($fields as $field) {
            if (($field['type'] ?? '') !== 'formFieldFile' || !is_array($field['value'] ?? null)) continue;
            foreach ($field['value'] as $file) {
                $path = is_array($file) ? $this->file_abs_path($file['path'] ?? '') : null;
                if ($path && is_file($path)) @unlink($path);
            }
        }
    }

    /* ---------------------------------------------------------------- */
    /* Emails                                                            */
    /* ---------------------------------------------------------------- */

    private static function value_text($field)
    {
        $value = $field['value'] ?? '';
        if (($field['type'] ?? '') === 'formFieldFile') {
            return implode(', ', array_map(function ($f) {
                return is_array($f) ? (string) ($f['name'] ?? '') : '';
            }, (array) $value));
        }
        if (!empty($field['display']) && is_array($field['display'])) return implode(', ', $field['display']);
        return is_array($value) ? implode(', ', $value) : (string) $value;
    }

    /** The submitted fields as an HTML table (escaped). */
    private static function fields_table(array $fields)
    {
        $rows = '';
        foreach ($fields as $field) {
            $text = self::value_text($field);
            $rows .= '<tr><td style="padding:8px 12px;border-bottom:1px solid #eee;vertical-align:top;color:#555;white-space:nowrap"><strong>' . esc_html($field['label'] !== '' ? $field['label'] : $field['name']) . '</strong></td>'
                . '<td style="padding:8px 12px;border-bottom:1px solid #eee;vertical-align:top">' . ($text === '' ? '<span style="color:#999">-</span>' : nl2br(esc_html($text))) . '</td></tr>';
        }
        return '<table cellpadding="0" cellspacing="0" style="border-collapse:collapse;width:100%;max-width:640px;font-family:Arial,sans-serif;font-size:14px">' . $rows . '</table>';
    }

    /** Replace {tags} in a plain line (a subject). */
    private static function fill_plain($template, array $fields, $form_name)
    {
        $map = ['{form_name}' => $form_name, '{all_fields}' => ''];
        foreach ($fields as $field) $map['{' . $field['name'] . '}'] = self::value_text($field);
        $out = strtr((string) $template, $map);
        return mb_substr(trim(preg_replace('/[\r\n]+/', ' ', $out)), 0, 200);
    }

    /** Replace {tags} in a message: escaped first, so a visitor's text never becomes markup. */
    private static function fill_html($template, array $fields, $form_name)
    {
        $map = ['{form_name}' => esc_html($form_name), '{all_fields}' => self::fields_table($fields)];
        foreach ($fields as $field) $map['{' . $field['name'] . '}'] = nl2br(esc_html(self::value_text($field)));
        return strtr(nl2br(esc_html((string) $template)), $map);
    }

    private static function wrap_email($inner)
    {
        return '<div style="font-family:Arial,sans-serif;font-size:14px;line-height:1.5;color:#222">' . $inner . '</div>';
    }

    private static function mail_recipients($value)
    {
        $out = [];
        foreach (preg_split('/[,;\s]+/', (string) $value) as $email) {
            $email = sanitize_email($email);
            if ($email && is_email($email)) $out[] = $email;
        }
        return array_slice(array_unique($out), 0, 10);
    }

    private function send_html_mail($to, $subject, $html, $headers = [], $attachments = [])
    {
        $set_type = function () {
            return 'text/html';
        };
        add_filter('wp_mail_content_type', $set_type);
        $sent = wp_mail($to, $subject, $html, $headers, $attachments);
        remove_filter('wp_mail_content_type', $set_type);
        return (bool) $sent;
    }

    /* ---------------------------------------------------------------- */
    /* Public route                                                      */
    /* ---------------------------------------------------------------- */

    public function submit_form($request)
    {
        /* PHP drops the whole body past post_max_size: say why instead of "form not found". */
        if (empty($_POST) && empty($_FILES) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0 && stripos((string) ($_SERVER['CONTENT_TYPE'] ?? ''), 'multipart/') === 0) {
            return $this->fail('too_large', 'The files are too large for the server. Please send smaller ones.', 413);
        }

        $ip = $this->client_ip();
        $rate_key = 'cstore_form_sub_' . md5($ip);
        $hits = (int) get_transient($rate_key);
        if ($hits >= self::SUBMIT_LIMIT_PER_HOUR) {
            return $this->fail('rate_limited', 'Too many forms sent from your connection. Please try again later.', 429);
        }
        set_transient($rate_key, $hits + 1, HOUR_IN_SECONDS);

        $form_id = (string) $request->get_param('form_id');
        $form = $this->find_form($form_id);
        if (!$form) {
            return $this->fail('form_not_found', 'This form is not available. If you just built it, save the page and try again.', 404);
        }

        $options = is_array($form['options'] ?? null) ? $form['options'] : [];
        $form_name = trim(sanitize_text_field((string) ($options['formName'] ?? ''))) ?: 'Form';
        $thanks = trim((string) ($options['successMessage'] ?? '')) ?: 'Thank you! Your message has been sent.';

        /* The hidden trap field: a bot that fills it is told it worked and nothing is kept. */
        if (trim((string) $request->get_param('_cs_hp')) !== '') {
            return ['success' => true, 'message' => $thanks];
        }

        $user = $this->token_user($request);
        if (!empty($options['requireLogin']) && !$user) {
            return $this->fail('login_required', 'Please sign in to use this form.', 401);
        }

        /* Check every field first; nothing is stored unless all pass. */
        $nodes = self::form_fields($form);
        $errors = [];
        $collected = [];
        foreach ($nodes as $node) {
            $name = self::field_name($node);
            if (isset($collected[$name])) continue; /* a duplicate name: the first field wins */
            $type = $node['type'];
            $is_hidden = $type === 'formFieldInput' && self::opt($node, 'inputType', 'text') === 'hidden';

            if ($is_hidden) {
                /* The merchant's value, not whatever the browser sent. */
                $values = [mb_substr(sanitize_text_field((string) self::opt($node, 'defaultValue', '')), 0, self::INPUT_LENGTH)];
                $files = [];
            } else {
                $values = $type === 'formFieldFile' ? [] : $this->posted_values($request, $node);
                $files = $type === 'formFieldFile' ? $this->posted_files($request, $node) : [];
                $error = $this->validate_field($node, $values, $files);
                if ($error !== null) {
                    $errors[$name] = $error;
                    continue;
                }
            }

            $collected[$name] = ['node' => $node, 'values' => $values, 'files' => $files];
        }

        if ($errors) {
            return $this->fail('invalid_fields', 'Please check the highlighted fields.', 422, ['fields' => $errors]);
        }

        /* Build the entry; store uploaded files. */
        $fields = [];
        $stored_files = [];
        $reply_email = '';
        foreach ($collected as $name => $item) {
            $node = $item['node'];
            $type = $node['type'];
            $label = mb_substr(sanitize_text_field((string) self::opt($node, 'label', '')), 0, 190);

            if ($type === 'formFieldFile') {
                $value = [];
                foreach ($item['files'] as $file) {
                    $record = $this->store_file($file);
                    if (!$record) {
                        $this->delete_entry_files([['type' => 'formFieldFile', 'value' => $stored_files]]);
                        return $this->fail('upload_failed', sprintf('%s could not be saved. Please try again.', sanitize_file_name((string) $file['name'])), 500);
                    }
                    $value[] = $record;
                    $stored_files[] = $record;
                }
            } elseif ($type === 'formFieldTextarea') {
                $value = sanitize_textarea_field($item['values'][0] ?? '');
            } elseif (self::is_multi($node) || $type === 'formFieldCheckbox') {
                $value = array_values(array_map('sanitize_text_field', $item['values']));
            } else {
                $value = sanitize_text_field($item['values'][0] ?? '');
                if ($type === 'formFieldInput' && self::opt($node, 'inputType') === 'email') {
                    $value = sanitize_email($value);
                    if ($reply_email === '' && is_email($value)) $reply_email = $value;
                }
            }

            $field = ['name' => $name, 'label' => $label, 'type' => $type, 'value' => $value];
            /* Choice fields: the labels the visitor saw, for emails and the dashboard (value keeps the keys). */
            if (in_array($type, ['formFieldSelect', 'formFieldRadio', 'formFieldCheckbox'], true)) {
                $labels = array_column(self::choices($node), 'label', 'value');
                $field['display'] = array_map(function ($v) use ($labels) {
                    return sanitize_text_field(isset($labels[$v]) && trim($labels[$v]) !== '' ? $labels[$v] : $v);
                }, (array) $value);
            }
            $fields[] = $field;
        }

        $page_url = esc_url_raw(mb_substr((string) $request->get_param('page_url'), 0, 500));
        $save = !array_key_exists('saveEntry', $options) || !empty($options['saveEntry']);
        $entry_id = 0;

        if ($save) {
            global $wpdb;
            $ok = $wpdb->insert($this->table(), [
                'form_id' => $form_id,
                'form_name' => mb_substr($form_name, 0, 190),
                'page_url' => $page_url,
                'fields' => wp_json_encode($fields),
                'email' => $reply_email,
                'userid' => $user ? (int) $user->ID : 0,
                'status' => 'unread',
                'ip' => $ip,
                'user_agent' => mb_substr(sanitize_text_field((string) ($_SERVER['HTTP_USER_AGENT'] ?? '')), 0, 255),
                'created_at' => current_time('mysql'),
            ]);
            if ($ok === false) {
                $this->delete_entry_files($fields);
                return $this->fail('save_failed', 'The form could not be saved. Please try again.', 500);
            }
            $entry_id = (int) $wpdb->insert_id;
        }

        /* Email the store. */
        $notified = null;
        if (!array_key_exists('notify', $options) || !empty($options['notify'])) {
            $to = self::mail_recipients($options['notifyTo'] ?? '');
            if (!$to) $to = [get_option('admin_email')];
            $subject = self::fill_plain(($options['notifySubject'] ?? '') ?: 'New submission: {form_name}', $fields, $form_name);

            $attachments = [];
            $total = 0;
            $paths = $this->upload_base();
            foreach ($stored_files as $file) {
                if ($total + $file['size'] > self::ATTACH_MAX_BYTES) continue;
                $abs = trailingslashit($paths['dir']) . $file['path'];
                if (is_file($abs)) {
                    $attachments[] = $abs;
                    $total += $file['size'];
                }
            }

            $meta = [];
            $meta[] = esc_html(sprintf('%s · %s', $form_name, wp_date(get_option('date_format') . ' ' . get_option('time_format'))));
            if ($page_url) $meta[] = 'Sent from <a href="' . esc_url($page_url) . '">' . esc_html($page_url) . '</a>';
            if ($user) $meta[] = esc_html(sprintf('Signed in as %s (%s)', $user->display_name, $user->user_email));
            if ($entry_id) $meta[] = esc_html(sprintf('Entry #%d - see Form Entries in the dashboard.', $entry_id));
            if (count($attachments) < count($stored_files)) $meta[] = esc_html('Some files were too large to attach; open them from Form Entries.');

            $html = self::wrap_email('<p style="margin:0 0 12px"><strong>' . esc_html($subject) . '</strong></p>' . self::fields_table($fields) . '<p style="margin:16px 0 0;color:#777;font-size:12px">' . implode('<br>', $meta) . '</p>');
            $headers = [];
            if ($reply_email) $headers[] = 'Reply-To: ' . $reply_email;
            $notified = $this->send_html_mail($to, $subject, $html, $headers, $attachments);
        }

        /* Auto-reply to the visitor. */
        if (!empty($options['autoReply']) && $reply_email) {
            $subject = self::fill_plain(($options['autoReplySubject'] ?? '') ?: 'We got your message', $fields, $form_name);
            $message = ($options['autoReplyMessage'] ?? '') ?: "Hi,\n\nThanks for getting in touch. We have your message and will reply soon.";
            $this->send_html_mail($reply_email, $subject, self::wrap_email(self::fill_html($message, $fields, $form_name)));
        }

        /* Webhook: the entry as JSON, files by name and size only (they stay private). */
        $webhook = trim((string) ($options['webhookUrl'] ?? ''));
        if (!empty($options['webhook']) && $webhook && wp_http_validate_url($webhook)) {
            $payload = [
                'form_id' => $form_id,
                'form_name' => $form_name,
                'entry_id' => $entry_id ?: null,
                'page_url' => $page_url,
                'submitted_at' => current_time('c'),
                'fields' => array_map(function ($field) {
                    if ($field['type'] === 'formFieldFile') {
                        $field['value'] = array_map(function ($f) {
                            return ['name' => $f['name'], 'size' => $f['size'], 'type' => $f['type']];
                        }, (array) $field['value']);
                    }
                    return $field;
                }, $fields),
            ];
            wp_safe_remote_post($webhook, [
                'timeout' => 5,
                'blocking' => false,
                'headers' => ['Content-Type' => 'application/json'],
                'body' => wp_json_encode($payload),
            ]);
        }

        /* Not saving: the files were only for the email. */
        if (!$save && $stored_files) {
            $this->delete_entry_files($fields);
        }

        if (!$save && $notified === false) {
            return $this->fail('send_failed', 'The form could not be sent. Please try again later.', 500);
        }

        do_action('combo_store_form_submitted', $form_id, $fields, $entry_id, $form);

        return ['success' => true, 'message' => $thanks, 'entry_id' => $entry_id ?: null];
    }

    /* ---------------------------------------------------------------- */
    /* Staff routes                                                      */
    /* ---------------------------------------------------------------- */

    private function shape_entry(array $row, $full = false)
    {
        $fields = json_decode((string) $row['fields'], true);
        $fields = is_array($fields) ? $fields : [];

        /* File paths stay on the server: staff get them through get_form_file. */
        foreach ($fields as &$field) {
            if (($field['type'] ?? '') === 'formFieldFile') {
                $field['value'] = array_map(function ($f) {
                    return ['key' => $f['key'] ?? '', 'name' => $f['name'] ?? '', 'size' => (int) ($f['size'] ?? 0), 'type' => $f['type'] ?? ''];
                }, (array) ($field['value'] ?? []));
            }
        }
        unset($field);

        $summary = [];
        foreach ($fields as $field) {
            $text = self::value_text($field);
            if ($text === '') continue;
            $summary[] = ['label' => $field['label'] ?: $field['name'], 'value' => mb_substr($text, 0, 120)];
            if (count($summary) >= 3) break;
        }

        $entry = [
            'id' => (int) $row['id'],
            'form_id' => $row['form_id'],
            'form_name' => $row['form_name'],
            'email' => $row['email'],
            'status' => $row['status'],
            'created_at' => $row['created_at'],
            'page_url' => $row['page_url'],
            'userid' => (int) $row['userid'],
            'user_name' => $row['user_name'] ?? '',
            'summary' => $summary,
            'files' => array_sum(array_map(function ($f) {
                return ($f['type'] ?? '') === 'formFieldFile' ? count((array) $f['value']) : 0;
            }, $fields)),
        ];

        if ($full) {
            $entry['fields'] = $fields;
            $entry['ip'] = $row['ip'];
            $entry['user_agent'] = $row['user_agent'];
        }

        return $entry;
    }

    /**
     * WHERE (on alias e) and its arguments for the list filters: form_id,
     * status, search, and the date range from date_range() (both days
     * included, in the site's time zone like created_at).
     */
    private function entry_filters(array $b)
    {
        global $wpdb;
        $where = ['1=1'];
        $args = [];
        if (!empty($b['form_id'])) {
            $where[] = 'e.form_id = %s';
            $args[] = (string) $b['form_id'];
        }
        if (in_array($b['status'] ?? '', self::STATUSES, true)) {
            $where[] = 'e.status = %s';
            $args[] = $b['status'];
        }
        $search = trim((string) ($b['search'] ?? ''));
        if ($search !== '') {
            $like = '%' . $wpdb->esc_like($search) . '%';
            $where[] = '(e.fields LIKE %s OR e.email LIKE %s)';
            $args[] = $like;
            $args[] = $like;
        }
        [$from, $to] = self::date_range($b);
        if ($from) {
            $where[] = 'e.created_at >= %s';
            $args[] = $from . ' 00:00:00';
        }
        if ($to) {
            $where[] = 'e.created_at < %s';
            $args[] = gmdate('Y-m-d', strtotime($to . ' 00:00:00 UTC') + DAY_IN_SECONDS) . ' 00:00:00';
        }
        $where_sql = implode(' AND ', $where);
        return [$where_sql, $args];
    }

    /* Date presets the list offers; date_range() works out their days. */
    const DATE_PRESETS = ['today', 'yesterday', '7d', '30d', 'month', 'lastmonth', 'year'];

    /**
     * [from, to, preset] as YYYY-MM-DD ('' = open end). A known date_preset is
     * worked out from today in the site's time zone (Settings > General), the
     * clock created_at is stored in, and wins over date_from / date_to; else
     * those two are used, a malformed date ignored.
     */
    public static function date_range(array $b)
    {
        $preset = (string) ($b['date_preset'] ?? '');
        if (in_array($preset, self::DATE_PRESETS, true)) {
            $today = new \DateTimeImmutable('today', wp_timezone());
            $f = function (\DateTimeImmutable $d) { return $d->format('Y-m-d'); };
            switch ($preset) {
                case 'today':     return [$f($today), $f($today), $preset];
                case 'yesterday': $y = $today->modify('-1 day'); return [$f($y), $f($y), $preset];
                case '7d':        return [$f($today->modify('-6 days')), $f($today), $preset];
                case '30d':       return [$f($today->modify('-29 days')), $f($today), $preset];
                case 'month':     return [$f($today->modify('first day of this month')), $f($today), $preset];
                case 'lastmonth': return [$f($today->modify('first day of last month')), $f($today->modify('last day of last month')), $preset];
                case 'year':      return [$today->format('Y') . '-01-01', $f($today), $preset];
            }
        }
        return [self::filter_date($b['date_from'] ?? ''), self::filter_date($b['date_to'] ?? ''), ''];
    }

    /* A real calendar date as YYYY-MM-DD, or ''. */
    private static function filter_date($value)
    {
        $value = (string) $value;
        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $m)) return '';
        return checkdate((int) $m[2], (int) $m[3], (int) $m[1]) ? $value : '';
    }

    public function get_form_entries($request)
    {
        $staff = $this->staff($request);
        if (is_wp_error($staff)) return $staff;

        global $wpdb;
        $table = $this->table();
        $b = $this->body($request);
        $page = max(1, absint($b['page'] ?? 1));
        $per_page = min(200, max(1, absint($b['per_page'] ?? 20)));

        [$where_sql, $args] = $this->entry_filters($b);

        $total = (int) $wpdb->get_var($args ? $wpdb->prepare("SELECT COUNT(*) FROM $table e WHERE $where_sql", $args) : "SELECT COUNT(*) FROM $table e WHERE $where_sql");
        $rows = $wpdb->get_results($wpdb->prepare(
            "SELECT e.*, u.display_name AS user_name FROM $table e LEFT JOIN {$wpdb->users} u ON u.ID = e.userid WHERE $where_sql ORDER BY e.id DESC LIMIT %d OFFSET %d",
            array_merge($args, [$per_page, ($page - 1) * $per_page])
        ), ARRAY_A);

        $forms = $wpdb->get_results(
            "SELECT form_id, MAX(form_name) AS form_name, COUNT(*) AS total, SUM(status = 'unread') AS unread, MAX(created_at) AS last_at FROM $table GROUP BY form_id ORDER BY last_at DESC",
            ARRAY_A
        );

        return [
            'total' => $total,
            'max_pages' => (int) ceil($total / $per_page),
            // The days the date filter used, so the list can show what a preset meant in site time.
            'date_range' => array_combine(['from', 'to', 'preset'], self::date_range($b)),
            'entries' => array_map(function ($row) {
                return $this->shape_entry($row);
            }, (array) $rows),
            'forms' => array_map(function ($f) {
                return ['form_id' => $f['form_id'], 'form_name' => $f['form_name'], 'total' => (int) $f['total'], 'unread' => (int) $f['unread'], 'last_at' => $f['last_at']];
            }, (array) $forms),
        ];
    }

    /* A cell that starts like a formula would run in Excel / Sheets: quote it (plain numbers such as -5 are left alone). */
    private static function csv_cell($value)
    {
        $value = (string) $value;
        if ($value !== '' && !is_numeric($value) && strpbrk($value[0], "=+-@\t\r") !== false) $value = "'" . $value;
        return $value;
    }

    /**
     * The entries matching the list filters (form_id, status, search) as a
     * CSV download, newest first, at most EXPORT_LIMIT. Columns: entry, date,
     * form, status, page, account, then one per field name in the order the
     * fields first appear (several forms share a column when a name repeats).
     * Choices are written as their labels, files as their names. UTF-8 with a
     * BOM so Excel reads Bangla and other scripts.
     */
    public function export_form_entries($request)
    {
        $staff = $this->staff($request);
        if (is_wp_error($staff)) return $staff;

        global $wpdb;
        $table = $this->table();
        [$where_sql, $args] = $this->entry_filters($this->body($request));
        $rows = $wpdb->get_results($wpdb->prepare(
            "SELECT e.*, u.display_name AS user_name FROM $table e LEFT JOIN {$wpdb->users} u ON u.ID = e.userid WHERE $where_sql ORDER BY e.id DESC LIMIT %d",
            array_merge($args, [self::EXPORT_LIMIT])
        ), ARRAY_A);

        $columns = [];
        $entries = [];
        foreach ((array) $rows as $row) {
            $fields = json_decode((string) $row['fields'], true);
            $values = [];
            foreach ((array) $fields as $field) {
                if (!is_array($field) || !isset($field['name'])) continue;
                $name = (string) $field['name'];
                if (!isset($columns[$name])) $columns[$name] = (string) ($field['label'] ?? '') !== '' ? $field['label'] : $name;
                $values[$name] = self::value_text($field);
            }
            $entries[] = [$row, $values];
        }

        $out = fopen('php://temp', 'w+');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, array_map([self::class, 'csv_cell'], array_merge(['Entry', 'Received', 'Form', 'Status', 'Page', 'Account'], array_values($columns))));
        foreach ($entries as [$row, $values]) {
            $line = [$row['id'], $row['created_at'], $row['form_name'], $row['status'], $row['page_url'], $row['user_name'] ?? ''];
            foreach (array_keys($columns) as $name) $line[] = $values[$name] ?? '';
            fputcsv($out, array_map([self::class, 'csv_cell'], $line));
        }
        rewind($out);
        $csv = stream_get_contents($out);
        fclose($out);

        nocache_headers();
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Length: ' . strlen($csv));
        header('Content-Disposition: attachment; filename="form-entries-' . gmdate('Y-m-d') . '.csv"');
        header('X-Export-Rows: ' . count($entries));
        echo $csv;
        exit;
    }

    private function entry_row($id)
    {
        global $wpdb;
        return $wpdb->get_row($wpdb->prepare(
            "SELECT e.*, u.display_name AS user_name FROM {$this->table()} e LEFT JOIN {$wpdb->users} u ON u.ID = e.userid WHERE e.id = %d",
            (int) $id
        ), ARRAY_A);
    }

    public function get_form_entry($request)
    {
        $staff = $this->staff($request);
        if (is_wp_error($staff)) return $staff;

        $id = absint($this->body($request)['id'] ?? 0);
        $row = $id ? $this->entry_row($id) : null;
        if (!$row) return $this->fail('not_found', 'That entry no longer exists.', 404);

        if ($row['status'] === 'unread') {
            global $wpdb;
            $wpdb->update($this->table(), ['status' => 'read'], ['id' => $id]);
            $row['status'] = 'read';
        }

        return ['entry' => $this->shape_entry($row, true)];
    }

    private function ids_from($body)
    {
        $ids = array_values(array_filter(array_map('absint', (array) ($body['ids'] ?? []))));
        return array_slice(array_unique($ids), 0, 500);
    }

    public function update_form_entries($request)
    {
        $staff = $this->staff($request);
        if (is_wp_error($staff)) return $staff;

        $b = $this->body($request);
        $ids = $this->ids_from($b);
        $status = (string) ($b['status'] ?? '');
        if (!$ids || !in_array($status, self::STATUSES, true)) return $this->fail('bad_request', 'Choose entries and a status.');

        global $wpdb;
        $placeholders = implode(',', array_fill(0, count($ids), '%d'));
        $updated = $wpdb->query($wpdb->prepare("UPDATE {$this->table()} SET status = %s WHERE id IN ($placeholders)", array_merge([$status], $ids)));
        return ['success' => true, 'updated' => (int) $updated];
    }

    public function delete_form_entries($request)
    {
        $staff = $this->staff($request);
        if (is_wp_error($staff)) return $staff;

        $ids = $this->ids_from($this->body($request));
        if (!$ids) return $this->fail('bad_request', 'Choose entries to delete.');

        global $wpdb;
        $table = $this->table();
        $placeholders = implode(',', array_fill(0, count($ids), '%d'));
        $rows = $wpdb->get_results($wpdb->prepare("SELECT id, fields FROM $table WHERE id IN ($placeholders)", $ids), ARRAY_A);
        foreach ((array) $rows as $row) {
            $fields = json_decode((string) $row['fields'], true);
            if (is_array($fields)) $this->delete_entry_files($fields);
        }
        $deleted = $wpdb->query($wpdb->prepare("DELETE FROM $table WHERE id IN ($placeholders)", $ids));
        return ['success' => true, 'deleted' => (int) $deleted];
    }

    /** Streams one uploaded file of an entry: {id, key}. */
    public function get_form_file($request)
    {
        $staff = $this->staff($request);
        if (is_wp_error($staff)) return $staff;

        $b = $this->body($request);
        $row = $this->entry_row(absint($b['id'] ?? 0));
        $key = (string) ($b['key'] ?? '');
        if (!$row || $key === '') return $this->fail('not_found', 'That file no longer exists.', 404);

        $fields = json_decode((string) $row['fields'], true);
        foreach ((array) $fields as $field) {
            if (($field['type'] ?? '') !== 'formFieldFile') continue;
            foreach ((array) ($field['value'] ?? []) as $file) {
                if (!is_array($file) || !hash_equals((string) ($file['key'] ?? ''), $key)) continue;
                $path = $this->file_abs_path($file['path'] ?? '');
                if (!$path || !is_file($path)) return $this->fail('not_found', 'That file no longer exists.', 404);

                nocache_headers();
                header('Content-Type: ' . ($file['type'] ?: 'application/octet-stream'));
                header('Content-Length: ' . filesize($path));
                header('Content-Disposition: attachment; filename="' . str_replace(['"', "\r", "\n"], '', (string) $file['name']) . '"');
                header('X-Content-Type-Options: nosniff');
                readfile($path);
                exit;
            }
        }

        return $this->fail('not_found', 'That file no longer exists.', 404);
    }
}
