<?php

namespace ComboStore\Classes;

if (!defined('ABSPATH')) exit();

use WP_Error;
use Exception;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;

/**
 * Rider sign-ups that wait for approval.
 *
 * Riders can read every order (names, phones, addresses) and work on
 * deliveries, so nobody becomes one by signing up. A storefront Register
 * block set to "Rider" (ComboStoreRest::register_user), while Settings >
 * Riders "Rider sign-up" is on, creates a plain customer account plus user
 * meta cstore_rider_application = pending. A manager approves it under
 * Riders > Applications (decide_rider_application), which adds the rider
 * role. There is no switch to skip the review.
 *
 * Mirrors the affiliate applications in ComboStoreAffiliates. An application
 * comes from the sign-up, or from an existing shopper's account
 * (apply_as_rider; source "account"). After a rejection the applicant may
 * apply again from their account once riders.reapplyDays (30 by default)
 * have passed, and a manager can approve a rejected application at any
 * time. Every application waits for review.
 *
 * Routes are POST with a Bearer JWT, administrators and store managers only.
 */
class ComboStoreRiderApplications
{
    const STAFF_ROLES = ['administrator', 'store_manager'];

    /* pending | approved | rejected, on the applicant's user. */
    const APPLICATION_META       = 'cstore_rider_application';
    const APPLIED_AT_META        = 'cstore_rider_applied_at';
    const DECIDED_AT_META        = 'cstore_rider_decided_at';
    const DECIDED_BY_META        = 'cstore_rider_decided_by';
    const REJECTION_MESSAGE_META = 'cstore_rider_rejection_message';
    const APPLICATION_STATUSES   = ['pending', 'approved', 'rejected'];

    /* Reapplying: the earlier rejection's date, and what they told us this time. */
    const PREVIOUS_REJECTION_META = 'cstore_rider_previous_rejection';
    const NOTE_META               = 'cstore_rider_application_note';
    const NOTE_MAX                = 1000;

    /* Default and maximum days before a rejected applicant may apply again; see reapply_days(). */
    const REAPPLY_DAYS     = 30;
    const REAPPLY_DAYS_MAX = 365;

    /* Roles that may apply from their account: shoppers (and affiliates), never staff or riders. */
    const SELF_APPLY_ROLES = ['customer', 'subscriber', 'affiliate'];

    /* signup (the Register block) | account (an existing shopper applied from their account). */
    const SOURCE_META = 'cstore_rider_application_source';

    const MAIL_WRAP_STYLE = 'font-family:-apple-system,Segoe UI,Roboto,Arial,sans-serif;font-size:14px;line-height:1.5;color:#111827;max-width:560px';

    public function __construct()
    {
        add_action('rest_api_init', array($this, 'register_routes'));

        add_action('combo_store_rider_application_submitted', array($this, 'email_application_submitted'));
        add_action('combo_store_rider_application_submitted', array($this, 'email_application_received'));
        add_action('combo_store_rider_application_decided', array($this, 'email_application_decided'));
    }

    public function register_routes()
    {
        /* reapply_as_rider is the older name of apply_as_rider, kept for pages still calling it. */
        foreach (['get_rider_applications', 'decide_rider_application', 'apply_as_rider', 'reapply_as_rider'] as $route) {
            register_rest_route('combo-store/v2', '/' . $route, array(
                'methods'  => 'POST',
                'callback' => array($this, $route),
                'permission_callback' => '__return_true',
            ));
        }
    }

    /* ---------------------------------------------------------------- */
    /* Rules                                                            */
    /* ---------------------------------------------------------------- */

    private static function settings()
    {
        $settings = get_option('combo_store_settings', []);
        return is_array($settings) && is_array($settings['riders'] ?? null) ? $settings['riders'] : [];
    }

    /**
     * Why nobody may sign up as a rider right now, or ''.
     * Settings > Riders "Rider sign-up" must be on (riders.allowSignup ===
     * true; off unless set), and the rider role must hold nothing beyond
     * `read` and the capabilities Roles & Permissions allows riders - if a
     * plugin or a manual edit gave it more, sign-ups stop.
     */
    public static function signup_refusal()
    {
        if ((self::settings()['allowSignup'] ?? false) !== true) {
            return 'Rider sign-up is closed right now.';
        }

        $role_obj = get_role('rider');
        if (!$role_obj) return 'Unknown role.';

        $allowed = array_merge(['read', 'level_0'], ComboStoreRolePermissions::eligible_caps('rider'));
        foreach ((array) $role_obj->capabilities as $cap => $granted) {
            if ($granted && !in_array($cap, $allowed, true)) {
                return 'This kind of account cannot be created from the sign-up form.';
            }
        }

        return '';
    }

    /** Files a rider application (sign-up, or from an account). Nothing rider is granted here. */
    public static function open_application($user_id, $note = '', $source = 'signup')
    {
        $user_id = absint($user_id);
        if (!$user_id || !get_user_by('id', $user_id)) return false;

        update_user_meta($user_id, self::APPLICATION_META, 'pending');
        update_user_meta($user_id, self::APPLIED_AT_META, current_time('mysql'));
        update_user_meta($user_id, self::SOURCE_META, $source === 'account' ? 'account' : 'signup');
        if ($note !== '') {
            update_user_meta($user_id, self::NOTE_META, $note);
        } else {
            delete_user_meta($user_id, self::NOTE_META);
        }
        delete_user_meta($user_id, self::DECIDED_AT_META);
        delete_user_meta($user_id, self::DECIDED_BY_META);
        delete_user_meta($user_id, self::REJECTION_MESSAGE_META);

        do_action('combo_store_rider_application_submitted', ['user_id' => $user_id]);
        return true;
    }

    /**
     * Settings > Riders "Reapply after (days)" (riders.reapplyDays). Empty or
     * invalid uses REAPPLY_DAYS (30); 0 lets them apply again at once; kept
     * within 0-365. The filter combo_store_rider_reapply_days has the last word.
     */
    public static function reapply_days()
    {
        $raw  = self::settings()['reapplyDays'] ?? '';
        $days = ($raw === '' || $raw === null || !is_numeric($raw)) ? self::REAPPLY_DAYS : (int) $raw;
        $days = min(self::REAPPLY_DAYS_MAX, max(0, $days));

        return max(0, (int) apply_filters('combo_store_rider_reapply_days', $days));
    }

    /**
     * For a rejected applicant: when they may apply again (site time,
     * 'Y-m-d H:i:s'), or '' once they may (or if they were not rejected).
     * Counted from the rejection; a rejection with no date never blocks.
     */
    public static function reapply_from($user_id)
    {
        if ((string) get_user_meta($user_id, self::APPLICATION_META, true) !== 'rejected') return '';

        $decided = strtotime((string) get_user_meta($user_id, self::DECIDED_AT_META, true));
        if (!$decided) return '';

        /* Both sides are site-time strings read the same way, so the zone cancels out. */
        $from = $decided + self::reapply_days() * DAY_IN_SECONDS;
        return $from > strtotime(current_time('mysql')) ? gmdate('Y-m-d H:i:s', $from) : '';
    }

    /**
     * Why this signed-in user may not apply as a rider from their account
     * now, or ''. Shopper accounts only (SELF_APPLY_ROLES); not riders
     * already; not while an application waits; after a rejection only once
     * the wait is over; and only while Rider sign-up is open with a clean
     * rider role.
     */
    public static function apply_refusal($user)
    {
        if (!$user || !$user->exists()) return 'Please sign in first.';

        $roles = (array) $user->roles;
        if (in_array('rider', $roles, true)) return 'You are already a rider.';
        if (!$roles || array_diff($roles, self::SELF_APPLY_ROLES)) return 'Only customer accounts can apply to become a rider.';

        $status = (string) get_user_meta($user->ID, self::APPLICATION_META, true);
        if ($status === 'pending') return 'Your application is already waiting for approval.';
        if ($status === 'approved') return 'Your application was already approved.';
        if ($status === 'rejected') {
            $from = self::reapply_from($user->ID);
            if ($from !== '') {
                return sprintf('Your earlier application was not approved. You can apply again from %s.', mysql2date(get_option('date_format'), $from));
            }
        }

        return self::signup_refusal();
    }

    /** Kept for callers of the older name: the same rules, as apply_refusal(). */
    public static function reapply_refusal($user)
    {
        return self::apply_refusal($user);
    }

    /** The user's own rider application for get_user: {status, applied_at, decided_at, message} or null. */
    public static function own_application($user_id)
    {
        $status = (string) get_user_meta($user_id, self::APPLICATION_META, true);
        if (!in_array($status, self::APPLICATION_STATUSES, true)) return null;

        return [
            'status'     => $status,
            'applied_at' => (string) get_user_meta($user_id, self::APPLIED_AT_META, true),
            'decided_at' => (string) get_user_meta($user_id, self::DECIDED_AT_META, true),
            'message'    => $status === 'rejected' ? (string) get_user_meta($user_id, self::REJECTION_MESSAGE_META, true) : '',
        ];
    }

    /* ---------------------------------------------------------------- */
    /* Routes                                                           */
    /* ---------------------------------------------------------------- */

    private function auth($request)
    {
        $token = $request->get_header('Authorization');
        if (!$token) {
            return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        }
        try {
            $decoded = JWT::decode(str_replace('Bearer ', '', $token), new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        } catch (Exception $e) {
            return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        }

        $user_id = $decoded->sub ?? $decoded->user_id ?? $decoded->data->user->id ?? null;
        $user    = $user_id ? get_user_by('id', $user_id) : null;

        if (!$user || !array_intersect(self::STAFF_ROLES, (array) $user->roles)) {
            return new WP_Error('forbidden', 'You are not allowed to review rider applications', array('status' => 403));
        }
        return $user;
    }

    /** The token's user, for the applicant's own route (auth() is staff only). */
    private function token_user($request)
    {
        $token = $request->get_header('Authorization');
        if (!$token) {
            return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        }
        try {
            $decoded = JWT::decode(str_replace('Bearer ', '', $token), new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        } catch (Exception $e) {
            return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        }

        $user_id = $decoded->sub ?? $decoded->user_id ?? $decoded->data->user->id ?? null;
        $user    = $user_id ? get_user_by('id', $user_id) : null;

        return $user ?: new WP_Error('user_not_found', 'User not found', array('status' => 401));
    }

    /**
     * A signed-in shopper applies to become a rider from their account -
     * for the first time, or again after a rejection once the wait is over.
     * Body: note (optional: vehicle, licence, areas; or what has changed).
     * Always files a pending application for a manager to review.
     *
     * Two requests at once (a double click, two tabs) must not file two
     * applications or send the store two emails, so the claim runs under a
     * per-user MySQL lock and the rules are checked again inside it.
     */
    public function apply_as_rider($request)
    {
        $user = $this->token_user($request);
        if (is_wp_error($user)) return $user;

        $refusal = self::apply_refusal($user);
        if ($refusal) {
            $this->respond(['status' => 'error', 'message' => $refusal]);
        }

        $body = $this->body($request);
        $note = isset($body['note']) ? sanitize_textarea_field((string) $body['note']) : '';
        if (function_exists('mb_substr')) $note = mb_substr($note, 0, self::NOTE_MAX);

        global $wpdb;
        $lock = 'cstore_rider_apply_' . (int) $user->ID;
        if (!$wpdb->get_var($wpdb->prepare('SELECT GET_LOCK(%s, 5)', $lock))) {
            $this->respond(['status' => 'error', 'message' => 'Your application has already been sent.']);
        }

        /* Fresh from the database: another request may have filed it while this one waited. */
        wp_cache_delete($user->ID, 'user_meta');
        $status = (string) get_user_meta($user->ID, self::APPLICATION_META, true);
        if ($status === 'pending') {
            $wpdb->query($wpdb->prepare('SELECT RELEASE_LOCK(%s)', $lock));
            $this->respond(['status' => 'error', 'message' => 'Your application has already been sent.']);
        }

        /* A re-application keeps the earlier rejection's date for the reviewer. */
        if ($status === 'rejected') {
            $rejected_at = (string) get_user_meta($user->ID, self::DECIDED_AT_META, true);
            update_user_meta($user->ID, self::PREVIOUS_REJECTION_META, $rejected_at ?: current_time('mysql'));
        } else {
            delete_user_meta($user->ID, self::PREVIOUS_REJECTION_META);
        }

        /* open_application marks it pending before it fires the emails, so the lock can go after it. */
        self::open_application($user->ID, $note, 'account');
        $wpdb->query($wpdb->prepare('SELECT RELEASE_LOCK(%s)', $lock));

        $this->respond(['status' => 'success', 'application' => self::own_application($user->ID)]);
    }

    /** The older name of apply_as_rider. */
    public function reapply_as_rider($request)
    {
        return $this->apply_as_rider($request);
    }

    private function body($request)
    {
        $body = json_decode($request->get_body(), true);
        return is_array($body) ? $body : [];
    }

    private function respond($data)
    {
        die(wp_json_encode($data));
    }

    public function application_row($user)
    {
        $decided_by = (int) get_user_meta($user->ID, self::DECIDED_BY_META, true);
        $decider    = $decided_by ? get_user_by('id', $decided_by) : null;

        return [
            'id'                => (int) $user->ID,
            'name'              => $user->display_name,
            'email'             => $user->user_email,
            'phone'             => (string) get_user_meta($user->ID, 'phone', true),
            'avatar'            => get_avatar_url($user->user_email, ['size' => 64]),
            /* "account": an existing customer applied from their account (shown as "Existing customer"). */
            'source'            => (string) get_user_meta($user->ID, self::SOURCE_META, true) ?: 'signup',
            'note'              => (string) get_user_meta($user->ID, self::NOTE_META, true),
            /* Set when this is a re-application: the date the earlier one was rejected. */
            'previously_rejected_at' => (string) get_user_meta($user->ID, self::PREVIOUS_REJECTION_META, true),
            'status'            => (string) get_user_meta($user->ID, self::APPLICATION_META, true),
            'applied_at'        => (string) get_user_meta($user->ID, self::APPLIED_AT_META, true),
            'decided_at'        => (string) get_user_meta($user->ID, self::DECIDED_AT_META, true),
            'decided_by'        => $decider ? $decider->display_name : '',
            'rejection_message' => (string) get_user_meta($user->ID, self::REJECTION_MESSAGE_META, true),
            'is_rider'          => in_array('rider', (array) $user->roles, true),
        ];
    }

    /** Body: status (pending | approved | rejected | all, default pending), keyword, paged, per_page, order. */
    public function get_rider_applications($request)
    {
        $auth = $this->auth($request);
        if (is_wp_error($auth)) return $auth;

        $body     = $this->body($request);
        $status   = isset($body['status']) ? sanitize_key($body['status']) : 'pending';
        $paged    = max(1, absint($body['paged'] ?? 1));
        $per_page = min(100, max(1, absint($body['per_page'] ?? 20)));
        $keyword  = isset($body['keyword']) ? sanitize_text_field($body['keyword']) : '';

        $meta = in_array($status, self::APPLICATION_STATUSES, true)
            ? ['key' => self::APPLICATION_META, 'value' => $status]
            : ['key' => self::APPLICATION_META, 'value' => self::APPLICATION_STATUSES, 'compare' => 'IN'];

        $args = [
            'meta_query'  => [$meta],
            'meta_key'    => self::APPLIED_AT_META,
            'orderby'     => 'meta_value',
            'order'       => (isset($body['order']) && strtoupper($body['order']) === 'ASC') ? 'ASC' : 'DESC',
            'number'      => $per_page,
            'paged'       => $paged,
            'count_total' => true,
        ];
        if ($keyword !== '') {
            $args['search']         = '*' . $keyword . '*';
            $args['search_columns'] = ['user_login', 'user_email', 'display_name'];
        }

        $query = new \WP_User_Query($args);
        $total = (int) $query->get_total();

        $pending = (int) (new \WP_User_Query([
            'meta_query'  => [['key' => self::APPLICATION_META, 'value' => 'pending']],
            'number'      => 1,
            'fields'      => 'ID',
            'count_total' => true,
        ]))->get_total();

        $this->respond([
            'status'    => 'success',
            'posts'     => array_map([$this, 'application_row'], $query->get_results()),
            'total'     => $total,
            'max_pages' => max(1, (int) ceil($total / $per_page)),
            'pending'   => $pending,
        ]);
    }

    /**
     * Body: user_id, decision (approve | reject), message (optional, shown
     * to the applicant with a rejection).
     *
     * approve: from pending or rejected; adds the rider role (other roles are
     * kept, so their own orders stay theirs). reject: from pending only. The
     * status changes with a compare-and-set, so two managers deciding at
     * once cannot both win (or send two emails).
     */
    public function decide_rider_application($request)
    {
        $auth = $this->auth($request);
        if (is_wp_error($auth)) return $auth;

        $body     = $this->body($request);
        $user_id  = absint($body['user_id'] ?? 0);
        $decision = isset($body['decision']) ? sanitize_key($body['decision']) : '';
        $message  = isset($body['message']) ? sanitize_textarea_field($body['message']) : '';

        $user = $user_id ? get_user_by('id', $user_id) : null;
        if (!$user) {
            $this->respond(['status' => 'error', 'message' => 'User not found']);
        }
        if (!in_array($decision, ['approve', 'reject'], true)) {
            $this->respond(['status' => 'error', 'message' => 'Unknown decision']);
        }

        $current = (string) get_user_meta($user_id, self::APPLICATION_META, true);
        $allowed = $decision === 'approve' ? ['pending', 'rejected'] : ['pending'];
        if (!in_array($current, $allowed, true)) {
            $this->respond(['status' => 'error', 'message' => $current === ''
                ? 'This user has no rider application'
                : 'This application is already ' . $current]);
        }

        if ($decision === 'approve' && !get_role('rider')) {
            $this->respond(['status' => 'error', 'message' => 'The rider role is missing on this site']);
        }

        $next = $decision === 'approve' ? 'approved' : 'rejected';

        /* With a previous value, update_user_meta only writes while it still matches. */
        if (!update_user_meta($user_id, self::APPLICATION_META, $next, $current)) {
            $this->respond(['status' => 'error', 'message' => 'Someone else has just decided this application']);
        }

        update_user_meta($user_id, self::DECIDED_AT_META, current_time('mysql'));
        update_user_meta($user_id, self::DECIDED_BY_META, (int) $auth->ID);

        if ($decision === 'reject' && trim($message) !== '') {
            update_user_meta($user_id, self::REJECTION_MESSAGE_META, $message);
        } else {
            delete_user_meta($user_id, self::REJECTION_MESSAGE_META);
        }

        if ($decision === 'approve' && !in_array('rider', (array) $user->roles, true)) {
            $user->add_role('rider');
        }

        do_action('combo_store_rider_application_decided', [
            'user_id'  => $user_id,
            'decision' => $next,
            'message'  => $message,
        ]);

        clean_user_cache($user_id);
        $this->respond(['status' => 'success', 'application' => $this->application_row(get_user_by('id', $user_id))]);
    }

    /* ---------------------------------------------------------------- */
    /* Emails                                                           */
    /* ---------------------------------------------------------------- */

    /* ComboStoreMails::send_email() decodes entities once, so text is escaped twice-safe (see ComboStoreAffiliates::mail_escape). */
    public function mail_escape($value)
    {
        return htmlspecialchars(esc_html((string) $value), ENT_QUOTES, 'UTF-8', true);
    }

    public function mail_row($label, $value)
    {
        return '<tr><td style="padding:6px 12px 6px 0;color:#6b7280;vertical-align:top;white-space:nowrap">' . $this->mail_escape($label)
            . '</td><td style="padding:6px 0;color:#111827">' . $value . '</td></tr>';
    }

    /** Settings > Riders "Rider application emails go to" (riders.notifyEmails), else the WordPress admin email. */
    private function notify_recipients()
    {
        $raw    = (string) (self::settings()['notifyEmails'] ?? '');
        $emails = array_values(array_filter(array_map('sanitize_email', preg_split('/[\s,;]+/', $raw)), 'is_email'));
        if (!$emails && is_email(get_option('admin_email'))) {
            $emails = [get_option('admin_email')];
        }
        return apply_filters('combo_store_rider_application_recipients', $emails);
    }

    private static function placeholder_email($email)
    {
        /* Phone sign-ups get a <phone>@mo.lo address that reaches no one. */
        return (bool) preg_match('/@mo\.lo$/i', (string) $email);
    }

    /*
        Settings > Riders email switches (riders.<key>), each on unless saved
        as false:
          emailStoreOnApplication - the store hears about each new application
          emailOnReceived         - the applicant gets a receipt
          emailOnApproved         - the applicant hears they are approved
          emailOnRejected         - the applicant hears they are not (with the message)
        The filter combo_store_rider_email_enabled ($enabled, $key) has the last word.
    */
    const EMAIL_SWITCHES = ['emailStoreOnApplication', 'emailOnReceived', 'emailOnApproved', 'emailOnRejected'];

    private static function email_enabled($key)
    {
        $settings = self::settings();
        $enabled  = !(isset($settings[$key]) && $settings[$key] === false);

        return (bool) apply_filters('combo_store_rider_email_enabled', $enabled, $key);
    }

    private function send($mail)
    {
        if (class_exists('ComboStore\Classes\ComboStoreMails')) {
            (new ComboStoreMails())->send_email($mail);
        }
    }

    /** combo_store_rider_application_submitted: tell the store. */
    public function email_application_submitted($args)
    {
        if (!self::email_enabled('emailStoreOnApplication')) return;

        $to   = $this->notify_recipients();
        $user = get_user_by('id', absint($args['user_id'] ?? 0));
        if (!$to || !$user) return;

        $e     = [$this, 'mail_escape'];
        $row   = [$this, 'mail_row'];
        $site  = wp_specialchars_decode(get_bloginfo('name'), ENT_QUOTES);
        $name    = $user->display_name ?: $user->user_email;
        $phone   = (string) get_user_meta($user->ID, 'phone', true);
        $note    = (string) get_user_meta($user->ID, self::NOTE_META, true);
        $earlier  = (string) get_user_meta($user->ID, self::PREVIOUS_REJECTION_META, true);
        $existing = get_user_meta($user->ID, self::SOURCE_META, true) === 'account';

        if ($earlier !== '') {
            $intro = ' has applied again to deliver for you.';
        } elseif ($existing) {
            $intro = ', an existing customer, has applied from their account to deliver for you.';
        } else {
            $intro = ' has signed up to deliver for you.';
        }

        $html = '<div style="' . self::MAIL_WRAP_STYLE . '">'
            . '<h2 style="font-size:18px;margin:0 0 4px">New rider application</h2>'
            . '<p style="margin:0 0 16px;color:#4b5563">' . $e($name) . $intro . '</p>'
            . '<table style="border-collapse:collapse">'
            . $row('Name', $e($name))
            . (self::placeholder_email($user->user_email) ? '' : $row('Email', $e($user->user_email)))
            . ($phone ? $row('Phone', $e($phone)) : '')
            . ($existing ? $row('Customer since', $e($user->user_registered)) : '')
            . ($note !== '' ? $row($earlier !== '' ? 'What has changed' : 'About them', nl2br($e($note))) : '')
            . ($earlier !== '' ? $row('Applied before', 'Rejected on ' . $e($earlier)) : '')
            . $row('Applied', $e(get_user_meta($user->ID, self::APPLIED_AT_META, true)))
            . '</table>'
            . '<p style="margin:16px 0 0;color:#4b5563">Approve or reject it under <strong>Riders &rsaquo; Applications</strong>. '
            . 'Until then they have an ordinary customer account and cannot see any orders or deliveries.</p>'
            . '</div>';

        $this->send([
            'email_to'      => $to,
            'reply_to'      => self::placeholder_email($user->user_email) ? '' : $user->user_email,
            'reply_to_name' => self::placeholder_email($user->user_email) ? '' : $name,
            'subject'       => sprintf('[%s] New rider application from %s', $site, $name),
            'html'          => $html,
            'attachments'   => [],
        ]);
    }

    /** combo_store_rider_application_submitted: confirm to the applicant. */
    public function email_application_received($args)
    {
        if (!self::email_enabled('emailOnReceived')) return;

        $user = get_user_by('id', absint($args['user_id'] ?? 0));
        if (!$user || !is_email($user->user_email) || self::placeholder_email($user->user_email)) return;
        if ((string) get_user_meta($user->ID, self::APPLICATION_META, true) !== 'pending') return;

        $e     = [$this, 'mail_escape'];
        $site  = wp_specialchars_decode(get_bloginfo('name'), ENT_QUOTES);
        $name  = $user->display_name ?: 'there';
        $store = $this->notify_recipients();

        $html = '<div style="' . self::MAIL_WRAP_STYLE . '">'
            . '<h2 style="font-size:18px;margin:0 0 4px">We have received your rider application</h2>'
            . '<p style="margin:0 0 16px;color:#4b5563">Hi ' . $e($name) . ', thank you for applying to deliver for ' . $e($site) . '. '
            . 'We review every application and will email you as soon as we have made a decision.</p>'
            . '<p style="margin:0;color:#4b5563">Until then your account works as usual for shopping, and you can see the status of your application in your account.'
            . ($store ? ' Reply to this email if you have any questions.' : '') . '</p>'
            . '</div>';

        $this->send([
            'email_to'      => $user->user_email,
            'reply_to'      => $store[0] ?? '',
            'reply_to_name' => $store ? $site : '',
            'subject'       => sprintf('[%s] Your rider application has been received', $site),
            'html'          => $html,
            'attachments'   => [],
        ]);
    }

    /** combo_store_rider_application_decided: tell the applicant. */
    public function email_application_decided($args)
    {
        $user     = get_user_by('id', absint($args['user_id'] ?? 0));
        $decision = $args['decision'] ?? '';
        if (!self::email_enabled($decision === 'approved' ? 'emailOnApproved' : 'emailOnRejected')) return;
        if (!$user || !is_email($user->user_email) || self::placeholder_email($user->user_email)) return;
        if (!in_array($decision, ['approved', 'rejected'], true)) return;

        $e     = [$this, 'mail_escape'];
        $site  = wp_specialchars_decode(get_bloginfo('name'), ENT_QUOTES);
        $name  = $user->display_name ?: 'there';
        $store = $this->notify_recipients();
        $note  = trim((string) ($args['message'] ?? ''));

        if ($decision === 'approved') {
            $title = 'Your rider application is approved';
            $body  = '<p style="margin:0 0 16px;color:#4b5563">Hi ' . $e($name) . ', welcome to the ' . $e($site) . ' delivery team.</p>'
                . '<p style="margin:0;color:#4b5563">Sign in to your account and open <strong>Deliveries</strong> to see the deliveries assigned to you.</p>';
        } else {
            $title = 'About your rider application';
            $body  = '<p style="margin:0 0 16px;color:#4b5563">Hi ' . $e($name) . ', thank you for applying to deliver for ' . $e($site) . '. '
                . 'We are not able to approve your application at this time.</p>'
                . ($note !== '' ? '<p style="margin:0 0 16px;padding:12px;background:#f9fafb;border-radius:8px;color:#111827">' . nl2br($e($note)) . '</p>' : '')
                . '<p style="margin:0;color:#4b5563">Your customer account is not affected. '
                . (($again = self::reapply_from($user->ID)) !== ''
                    ? 'You are welcome to apply again from your account from ' . $e(mysql2date(get_option('date_format'), $again)) . '.'
                    : 'You are welcome to apply again from your account.')
                . '</p>';
        }

        $this->send([
            'email_to'      => $user->user_email,
            'reply_to'      => $store[0] ?? '',
            'reply_to_name' => $store ? $site : '',
            'subject'       => sprintf('[%s] %s', $site, $title),
            'html'          => '<div style="' . self::MAIL_WRAP_STYLE . '"><h2 style="font-size:18px;margin:0 0 4px">' . $e($title) . '</h2>' . $body . '</div>',
            'attachments'   => [],
        ]);
    }
}
