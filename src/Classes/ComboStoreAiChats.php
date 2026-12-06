<?php

namespace ComboStore\Classes;

if (!defined('ABSPATH')) exit();

use WP_Error;
use Exception;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;

/**
 * Chat history of the storefront AI chat (the page builder's aiChatbot
 * element), so staff can read the conversations later in the dashboard
 * (/dashboard/ai-chats).
 *
 * One row of cstore_ai_chats per conversation: the browser keeps a random
 * session id with the conversation (sessionStorage) and starts a new one when
 * the shopper presses "Start over". After each answer the storefront server
 * (app/api/ai/chat) sends the shopper's message and the reply here with the
 * store's API key; the browser never writes to this table itself.
 *
 * `messages` is JSON: [{ role: user|assistant, content, products?: [{ id,
 * title, slug, price }], at }] - products are the cards that answer showed.
 *
 * Routes (POST, combo-store/v2):
 *   save_ai_chat     - X-API-KEY (storefront server): append one exchange
 *   get_ai_chats     - staff: list, filters (status, search, dates)
 *   get_ai_chat      - staff: one conversation (marks it read)
 *   update_ai_chats  - staff: mark read / unread
 *   delete_ai_chats  - staff: delete conversations
 */
class ComboStoreAiChats
{
    const SCHEMA_VERSION = 1;
    const STAFF_ROLES = ['administrator', 'store_manager', 'shop_manager'];
    const STATUSES = ['unread', 'read'];

    /* A conversation keeps at most this many messages (the oldest are dropped). */
    const MAX_MESSAGES = 200;
    const MAX_CONTENT = 4000;

    public function __construct()
    {
        add_action('rest_api_init', array($this, 'maybe_upgrade_schema'), 5);
        add_action('rest_api_init', array($this, 'register_routes'));
    }

    public function register_routes()
    {
        register_rest_route('combo-store/v2', '/save_ai_chat', array(
            'methods'  => 'POST',
            'callback' => array($this, 'save_ai_chat'),
            'permission_callback' => array($this, 'api_key_permission'),
        ));
        foreach (['get_ai_chats', 'get_ai_chat', 'update_ai_chats', 'delete_ai_chats'] as $route) {
            register_rest_route('combo-store/v2', '/' . $route, array(
                'methods'  => 'POST',
                'callback' => array($this, $route),
                'permission_callback' => '__return_true',
            ));
        }
    }

    private function table()
    {
        global $wpdb;
        return $wpdb->prefix . 'cstore_ai_chats';
    }

    public function maybe_upgrade_schema()
    {
        if ((int) get_option('combo_store_ai_chats_schema', 0) >= self::SCHEMA_VERSION) return;

        global $wpdb;
        $table = $this->table();
        $charset_collate = $wpdb->get_charset_collate();
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';

        dbDelta("CREATE TABLE $table (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            session_id varchar(64) NOT NULL DEFAULT '',
            block_id varchar(64) NOT NULL DEFAULT '',
            page_url varchar(500) NOT NULL DEFAULT '',
            provider varchar(20) NOT NULL DEFAULT '',
            model varchar(80) NOT NULL DEFAULT '',
            messages longtext NOT NULL,
            message_count int(10) unsigned NOT NULL DEFAULT 0,
            first_message varchar(255) NOT NULL DEFAULT '',
            userid bigint(20) unsigned NOT NULL DEFAULT 0,
            status varchar(20) NOT NULL DEFAULT 'unread',
            ip varchar(64) NOT NULL DEFAULT '',
            user_agent varchar(255) NOT NULL DEFAULT '',
            created_at datetime NOT NULL,
            updated_at datetime NOT NULL,
            PRIMARY KEY  (id),
            UNIQUE KEY session_id (session_id),
            KEY status (status),
            KEY updated_at (updated_at)
        ) $charset_collate;");

        if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $table)) !== $table) return;
        update_option('combo_store_ai_chats_schema', self::SCHEMA_VERSION, false);
    }

    /* ---------------------------------------------------------------- */
    /* Helpers                                                           */
    /* ---------------------------------------------------------------- */

    private function body($request)
    {
        $body = json_decode($request->get_body(), true);
        return is_array($body) ? $body : [];
    }

    private function fail($code, $message, $status = 400)
    {
        return new WP_Error($code, $message, ['status' => $status]);
    }

    /** Same rule as ComboStoreRest::api_key_permission: X-API-KEY = Settings > API Keys > API Token. */
    public function api_key_permission($request)
    {
        $api_key = (string) $request->get_header('x-api-key');
        if ($api_key === '') return $this->fail('no_api_key', 'API key missing', 401);
        $settings = get_option('combo_store_settings');
        $apiToken = (string) ($settings['apiKeys']['apiToken']['key'] ?? '');
        if ($apiToken === '' || !hash_equals($apiToken, $api_key)) {
            return $this->fail('invalid_api_key', 'Invalid API key', 403);
        }
        return true;
    }

    /** A JWT's user, or null. */
    private function jwt_user($token)
    {
        $token = trim(str_replace('Bearer ', '', (string) $token));
        if ($token === '') return null;
        try {
            $decoded = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        } catch (Exception $e) {
            return null;
        } catch (\Throwable $e) {
            return null;
        }
        $user_id = $decoded->sub ?? $decoded->user_id ?? $decoded->data->user->id ?? null;
        $user = $user_id ? get_user_by('id', $user_id) : null;
        return $user ?: null;
    }

    private function staff($request)
    {
        $user = $this->jwt_user($request->get_header('Authorization'));
        if (!$user) return $this->fail('invalid_token', 'Invalid or expired token', 401);
        if (!array_intersect(self::STAFF_ROLES, (array) $user->roles)) {
            return $this->fail('forbidden', 'You are not allowed to view AI chats', 403);
        }
        return $user;
    }

    private static function text($value, $max)
    {
        $value = wp_check_invalid_utf8((string) $value);
        $value = str_replace("\0", '', $value);
        return mb_substr(trim($value), 0, $max);
    }

    /* The product cards an answer showed: only what the list needs. */
    private static function clean_products($list)
    {
        $out = [];
        foreach (array_slice((array) $list, 0, 6) as $p) {
            if (!is_array($p) || empty($p['id'])) continue;
            $out[] = [
                'id' => absint($p['id']),
                'title' => self::text($p['title'] ?? '', 200),
                'slug' => sanitize_title((string) ($p['slug'] ?? '')),
                'price' => is_numeric($p['price'] ?? null) ? (float) $p['price'] : null,
            ];
        }
        return $out;
    }

    /* ---------------------------------------------------------------- */
    /* save_ai_chat (storefront server)                                  */
    /* ---------------------------------------------------------------- */

    /**
     * Appends one exchange to a conversation, creating it on the first one.
     * session_id, user_message, reply, products, block_id, page_url,
     * provider, model, ip, user_agent, user_token (the shopper's own login,
     * optional - only its user id is kept).
     */
    public function save_ai_chat($request)
    {
        $b = $this->body($request);
        $session = (string) ($b['session_id'] ?? '');
        if (!preg_match('/^[A-Za-z0-9_-]{8,64}$/', $session)) return $this->fail('bad_session', 'Invalid chat session id.');

        $user_message = self::text($b['user_message'] ?? '', self::MAX_CONTENT);
        $reply = self::text($b['reply'] ?? '', self::MAX_CONTENT);
        if ($user_message === '' && $reply === '') return $this->fail('empty', 'Nothing to save.');

        $now = current_time('mysql');
        $new = [];
        if ($user_message !== '') $new[] = ['role' => 'user', 'content' => $user_message, 'at' => $now];
        if ($reply !== '') {
            $msg = ['role' => 'assistant', 'content' => $reply, 'at' => $now];
            $products = self::clean_products($b['products'] ?? []);
            if ($products) $msg['products'] = $products;
            $new[] = $msg;
        }

        global $wpdb;
        $table = $this->table();
        $row = $wpdb->get_row($wpdb->prepare("SELECT id, messages, userid FROM $table WHERE session_id = %s", $session), ARRAY_A);

        $user = $this->jwt_user($b['user_token'] ?? '');
        $userid = $user ? (int) $user->ID : 0;
        $page_url = esc_url_raw(self::text($b['page_url'] ?? '', 500));
        $ip = mb_substr(preg_replace('/[^0-9a-f:.]/i', '', (string) ($b['ip'] ?? '')), 0, 64);

        if ($row) {
            $messages = json_decode((string) $row['messages'], true);
            $messages = array_merge(is_array($messages) ? $messages : [], $new);
            if (count($messages) > self::MAX_MESSAGES) $messages = array_slice($messages, -self::MAX_MESSAGES);
            $update = [
                'messages' => wp_json_encode($messages),
                'message_count' => count($messages),
                'status' => 'unread',
                'updated_at' => $now,
            ];
            if ($page_url !== '') $update['page_url'] = $page_url;
            if ($userid && !(int) $row['userid']) $update['userid'] = $userid;
            $wpdb->update($table, $update, ['id' => (int) $row['id']]);
            return ['success' => true, 'id' => (int) $row['id']];
        }

        $wpdb->insert($table, [
            'session_id' => $session,
            'block_id' => self::text(preg_replace('/[^A-Za-z0-9_-]/', '', (string) ($b['block_id'] ?? '')), 64),
            'page_url' => $page_url,
            'provider' => in_array($b['provider'] ?? '', ['anthropic', 'gemini'], true) ? $b['provider'] : '',
            'model' => self::text(preg_replace('/[^A-Za-z0-9._-]/', '', (string) ($b['model'] ?? '')), 80),
            'messages' => wp_json_encode($new),
            'message_count' => count($new),
            'first_message' => mb_substr($user_message, 0, 255),
            'userid' => $userid,
            'status' => 'unread',
            'ip' => $ip,
            'user_agent' => self::text($b['user_agent'] ?? '', 255),
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        if (!$wpdb->insert_id) {
            /* Two answers of one new session raced: the other insert won, append to it. */
            if ($wpdb->get_var($wpdb->prepare("SELECT id FROM $table WHERE session_id = %s", $session))) {
                return $this->save_ai_chat($request);
            }
            return $this->fail('db_error', 'The chat could not be saved.', 500);
        }
        return ['success' => true, 'id' => (int) $wpdb->insert_id];
    }

    /* ---------------------------------------------------------------- */
    /* Staff routes                                                      */
    /* ---------------------------------------------------------------- */

    private function filters(array $b)
    {
        global $wpdb;
        $where = ['1=1'];
        $args = [];
        if (in_array($b['status'] ?? '', self::STATUSES, true)) {
            $where[] = 'c.status = %s';
            $args[] = $b['status'];
        }
        $search = trim((string) ($b['search'] ?? ''));
        if ($search !== '') {
            $like = '%' . $wpdb->esc_like($search) . '%';
            $where[] = '(c.messages LIKE %s OR c.page_url LIKE %s OR c.ip LIKE %s OR u.display_name LIKE %s OR u.user_email LIKE %s)';
            array_push($args, $like, $like, $like, $like, $like);
        }
        [$from, $to] = ComboStoreForms::date_range($b);
        if ($from) {
            $where[] = 'c.updated_at >= %s';
            $args[] = $from . ' 00:00:00';
        }
        if ($to) {
            $where[] = 'c.updated_at < %s';
            $args[] = gmdate('Y-m-d', strtotime($to . ' 00:00:00 UTC') + DAY_IN_SECONDS) . ' 00:00:00';
        }
        return [implode(' AND ', $where), $args];
    }

    private function shape(array $row, $full = false)
    {
        $out = [
            'id' => (int) $row['id'],
            'page_url' => $row['page_url'],
            'provider' => $row['provider'],
            'model' => $row['model'],
            'message_count' => (int) $row['message_count'],
            'first_message' => $row['first_message'],
            'userid' => (int) $row['userid'],
            'user_name' => $row['user_name'] ?? '',
            'user_email' => $row['user_email'] ?? '',
            'status' => $row['status'],
            'ip' => $row['ip'],
            'created_at' => $row['created_at'],
            'updated_at' => $row['updated_at'],
        ];
        $messages = json_decode((string) $row['messages'], true);
        $messages = is_array($messages) ? $messages : [];
        if ($full) {
            $out['messages'] = $messages;
            $out['user_agent'] = $row['user_agent'];
            $out['block_id'] = $row['block_id'];
        } else {
            $last = end($messages);
            $out['last_message'] = is_array($last) ? mb_substr((string) ($last['content'] ?? ''), 0, 160) : '';
            $out['last_role'] = is_array($last) ? ($last['role'] ?? '') : '';
            $products = 0;
            foreach ($messages as $m) $products += is_array($m['products'] ?? null) ? count($m['products']) : 0;
            $out['products_shown'] = $products;
        }
        return $out;
    }

    public function get_ai_chats($request)
    {
        $staff = $this->staff($request);
        if (is_wp_error($staff)) return $staff;

        global $wpdb;
        $table = $this->table();
        $b = $this->body($request);
        $page = max(1, absint($b['page'] ?? 1));
        $per_page = min(100, max(1, absint($b['per_page'] ?? 20)));
        [$where_sql, $args] = $this->filters($b);
        $join = "LEFT JOIN {$wpdb->users} u ON u.ID = c.userid";

        $count_sql = "SELECT COUNT(*) FROM $table c $join WHERE $where_sql";
        $total = (int) $wpdb->get_var($args ? $wpdb->prepare($count_sql, $args) : $count_sql);
        $rows = $wpdb->get_results($wpdb->prepare(
            "SELECT c.*, u.display_name AS user_name, u.user_email AS user_email FROM $table c $join WHERE $where_sql ORDER BY c.updated_at DESC, c.id DESC LIMIT %d OFFSET %d",
            array_merge($args, [$per_page, ($page - 1) * $per_page])
        ), ARRAY_A);

        $counts = $wpdb->get_row("SELECT COUNT(*) AS total, SUM(status = 'unread') AS unread FROM $table", ARRAY_A);

        return [
            'total' => $total,
            'max_pages' => (int) ceil($total / $per_page),
            'date_range' => array_combine(['from', 'to', 'preset'], ComboStoreForms::date_range($b)),
            'counts' => ['total' => (int) ($counts['total'] ?? 0), 'unread' => (int) ($counts['unread'] ?? 0)],
            'chats' => array_map(function ($row) {
                return $this->shape($row);
            }, (array) $rows),
        ];
    }

    public function get_ai_chat($request)
    {
        $staff = $this->staff($request);
        if (is_wp_error($staff)) return $staff;

        global $wpdb;
        $id = absint($this->body($request)['id'] ?? 0);
        $row = $id ? $wpdb->get_row($wpdb->prepare(
            "SELECT c.*, u.display_name AS user_name, u.user_email AS user_email FROM {$this->table()} c LEFT JOIN {$wpdb->users} u ON u.ID = c.userid WHERE c.id = %d",
            $id
        ), ARRAY_A) : null;
        if (!$row) return $this->fail('not_found', 'That conversation no longer exists.', 404);

        if ($row['status'] === 'unread') {
            $wpdb->update($this->table(), ['status' => 'read'], ['id' => $id]);
            $row['status'] = 'read';
        }
        return ['chat' => $this->shape($row, true)];
    }

    private function ids_from($body)
    {
        $ids = array_values(array_filter(array_map('absint', (array) ($body['ids'] ?? []))));
        return array_slice(array_unique($ids), 0, 500);
    }

    public function update_ai_chats($request)
    {
        $staff = $this->staff($request);
        if (is_wp_error($staff)) return $staff;

        $b = $this->body($request);
        $ids = $this->ids_from($b);
        $status = (string) ($b['status'] ?? '');
        if (!$ids || !in_array($status, self::STATUSES, true)) return $this->fail('bad_request', 'Choose conversations and a status.');

        global $wpdb;
        $placeholders = implode(',', array_fill(0, count($ids), '%d'));
        $updated = $wpdb->query($wpdb->prepare("UPDATE {$this->table()} SET status = %s WHERE id IN ($placeholders)", array_merge([$status], $ids)));
        return ['success' => true, 'updated' => (int) $updated];
    }

    public function delete_ai_chats($request)
    {
        $staff = $this->staff($request);
        if (is_wp_error($staff)) return $staff;

        $ids = $this->ids_from($this->body($request));
        if (!$ids) return $this->fail('bad_request', 'Choose conversations to delete.');

        global $wpdb;
        $placeholders = implode(',', array_fill(0, count($ids), '%d'));
        $deleted = $wpdb->query($wpdb->prepare("DELETE FROM {$this->table()} WHERE id IN ($placeholders)", $ids));
        return ['success' => true, 'deleted' => (int) $deleted];
    }
}
