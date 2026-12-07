<?php

namespace ComboStore\Classes;

if (!defined('ABSPATH')) exit();

/**
 * Leaves a note on the order when someone changes a delivery's status.
 *
 * `cstore_delivery_status_changed` is fired by update_delivery_status (a
 * rider's status card, or staff) and by update_delivery (the order's Delivery
 * tab) whenever the status actually changes. This adds an order note in the
 * name of whoever made the change, the same kind of note add_order_note makes
 * (a comment of type order_note on the order id), so it shows in the order's
 * Notes tab with the rest:
 *
 *   Delivery #7: Started → In transit (updated by rider Karim).
 *   Delivery #7: In transit → Delivered (updated by store manager Nadia).
 *
 * Registered once from combo-store-server.php. Not from ComboStoreRest, which
 * is constructed twice and would write every note twice.
 */
class ComboStoreDeliveryNotes
{
    /* The role named in the note, most senior first. */
    const ROLE_LABELS = [
        'administrator' => 'administrator',
        'store_manager' => 'store manager',
        'support_agent' => 'support agent',
        'rider'         => 'rider',
    ];

    public function __construct()
    {
        add_action('cstore_delivery_status_changed', array($this, 'note_status_change'), 10, 5);
    }

    /** "in_transit" → "In transit". */
    private static function status_label($status)
    {
        $status = (string) $status;
        return $status === '' ? 'No status' : ucfirst(str_replace(array('_', '-'), ' ', $status));
    }

    /** "store manager", or "" for a role not in ROLE_LABELS. */
    private static function role_label($roles)
    {
        foreach (self::ROLE_LABELS as $role => $label) {
            if (in_array($role, (array) $roles, true)) return $label;
        }
        return '';
    }

    /**
     * $context (optional): for a change nobody signed in made, `by` names who
     * did (a courier's webhook: "Pathao"), with its `message` and
     * `consignment_id`.
     */
    public function note_status_change($delivery_id, $new_status, $old_status, $user_id, $context = [])
    {
        if ((string) $new_status === (string) $old_status) return;

        $context = is_array($context) ? $context : [];
        $user = (int) $user_id ? get_userdata((int) $user_id) : null;

        if ($user) {
            /* Only the roles that can change a delivery's status. */
            $role = self::role_label($user->roles);
            if ($role === '') return;
            $who    = $role . ' ' . ($user->display_name ?: $user->user_login);
            $author = $user->display_name;
            $email  = $user->user_email;
        } elseif (!empty($context['by'])) {
            $who    = sanitize_text_field($context['by']);
            $author = $who;
            $email  = '';
        } else {
            return;
        }

        $delivery = (new ComboStoreDeliveries())->get_delivery(0, (int) $delivery_id);
        $order_id = is_array($delivery) ? absint($delivery['order_id'] ?? 0) : 0;
        if (!$order_id) return; /* a delivery with no order has nowhere to put the note */

        /* A courier's parcel number and own words, as its other notes had them:
           "... (updated by Pathao, DL123). Handed to customer" */
        $consignment = sanitize_text_field($context['consignment_id'] ?? '');
        if ($consignment !== '') {
            $who .= ', ' . $consignment;
        }

        $content = sprintf(
            'Delivery #%d: %s → %s (updated by %s).',
            (int) $delivery_id,
            self::status_label($old_status),
            self::status_label($new_status),
            $who
        );

        $message = sanitize_text_field($context['message'] ?? '');
        if ($message !== '') {
            $content .= ' ' . $message;
        }

        wp_insert_comment(array(
            'comment_post_ID'      => $order_id,
            'comment_author'       => $author,
            'comment_author_email' => $email,
            'comment_author_url'   => '',
            'comment_content'      => $content,
            'comment_type'         => 'order_note',
            'user_id'              => $user ? (int) $user_id : 0,
            'comment_approved'     => 1,
        ));
    }
}
