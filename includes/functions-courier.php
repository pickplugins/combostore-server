<?php
if (! defined('ABSPATH')) exit;  // if direct access

use ComboStore\Classes\ComboStoreOrders;
use ComboStore\Classes\ComboStoreDeliveries;

/*
 * Sending orders to couriers (cstore_send_to_courier_<id>) lives in each
 * courier class: SteadfastCourier, PathaoCourier, RedxCourier, Courrierfast,
 * CarrybeeCourier, PaperflyCourier. They are created in combo-store-server.php.
 */

/* ------------------------------------------------------------------ */
/* Courier webhooks                                                    */
/*                                                                     */
/* Every courier posts to the dashboard's /api/couriers-webhook, which  */
/* forwards to combo-store/v2/couriers_webhook. ComboStoreRest works    */
/* out which courier it is (?courier=<id>, X-Combo-Courier, or the      */
/* courier's own fingerprint) and fires couriers_webhook_<id> with the  */
/* body plus $data['authorization'] and $data['_webhook'] (headers,     */
/* query, raw body). Each handler is a couriers_webhook_<id> method   */
/* on its courier class; the shared steps below do the actual work.    */
/*                                                                     */
/* Each courier's token is settings.couriers.<id>.webhook_auth_token.   */
/* It can arrive as the Authorization header, the courier's signature   */
/* header, or ?token= in the webhook URL.                               */
/* ------------------------------------------------------------------ */



/** True when the request carries this courier's webhook token. */
function cstore_courier_webhook_authorized($courier, $data, $signature_headers = [])
{
    $settings = get_option('combo_store_settings', []);
    $courier_settings = $settings['couriers'][$courier] ?? [];
    // CourrierFast's panel had its own "webhook_secret" field before this one.
    $token = trim((string) ($courier_settings['webhook_auth_token'] ?? ''));
    if ($token === '') {
        $token = trim((string) ($courier_settings['webhook_secret'] ?? ''));
    }

    // No token set means no webhook: never accept unauthenticated updates.
    if ($token === '') {
        return false;
    }

    $meta = isset($data['_webhook']) && is_array($data['_webhook']) ? $data['_webhook'] : [];
    $headers = $meta['headers'] ?? [];
    $candidates = [];

    $authorization = trim((string) ($data['authorization'] ?? ''));
    if ($authorization !== '') {
        $candidates[] = $authorization;
        $candidates[] = trim(preg_replace('/^(Bearer|Token)\s+/i', '', $authorization));
    }

    foreach ($signature_headers as $header) {
        $value = trim((string) ($headers[$header] ?? ''));
        if ($value !== '') {
            $candidates[] = $value;
        }
    }

    $query_token = trim((string) ($meta['query']['token'] ?? ''));
    if ($query_token !== '') {
        $candidates[] = $query_token;
    }

    // Signature headers may hold the secret itself or an HMAC-SHA256 of the body.
    $raw = (string) ($meta['raw'] ?? '');
    $hmac_hex = hash_hmac('sha256', $raw, $token);
    $hmac_b64 = base64_encode(hash_hmac('sha256', $raw, $token, true));

    foreach ($candidates as $candidate) {
        $candidate = (string) $candidate;
        if (hash_equals($token, $candidate) || hash_equals($hmac_hex, strtolower($candidate)) || hash_equals($hmac_b64, $candidate)) {
            return true;
        }
    }

    return false;
}


/** First non-empty value among $keys (dot paths allowed, e.g. "data.status"). */
function cstore_courier_webhook_pick($data, $keys)
{
    foreach ($keys as $key) {
        $value = $data;
        foreach (explode('.', $key) as $part) {
            if (!is_array($value) || !array_key_exists($part, $value)) {
                $value = null;
                break;
            }
            $value = $value[$part];
        }
        if (is_scalar($value) && trim((string) $value) !== '') {
            return trim((string) $value);
        }
    }
    return '';
}


/** Courier status → ComboStore order status ('' = leave the order status alone). */
function cstore_courier_webhook_order_status($courier, $courier_status)
{
    // "order.in-transit", "In Transit", "in_transit" all become "in-transit".
    $key = strtolower(trim((string) $courier_status));
    $key = preg_replace('/^order\./', '', $key);
    $key = trim(preg_replace('/[\s_]+/', '-', $key), '-');

    $map = [
        'picked'                    => 'processing',
        'picked-up'                 => 'processing',
        'pickup-done'               => 'processing',
        'at-the-sorting-hub'        => 'processing',
        'in-transit'                => 'processing',
        'received-at-last-mile-hub' => 'processing',
        'assigned-for-delivery'     => 'processing',
        'ready-for-delivery'        => 'processing',
        'delivery-in-progress'      => 'processing',
        'out-for-delivery'          => 'processing',
        'delivered'                 => 'delivered',
        'on-hold'                   => 'hold',
        'hold'                      => 'hold',
        'agent-hold'                => 'hold',
        'delivery-failed'           => 'failed',
        'failed'                    => 'failed',
        'returned'                  => 'returned',
        'paid-return'               => 'returned',
        'return-received'           => 'returned',
        'cancelled'                 => 'canceled',
        'canceled'                  => 'canceled',
        'pickup-cancelled'          => 'canceled',
    ];

    $status = $map[$key] ?? '';

    return apply_filters('cstore_courier_webhook_order_status', $status, $courier_status, $courier);
}


/** The order this delivery belongs to, only if we sent it with this courier.
    The courier's id may be saved as consignment_id or tracking_code (Redx's
    tracking_id is the tracking_code, and its webhook sends it as tracking_number). */
function cstore_courier_webhook_find_order($courier, $order_ref, $consignment_id)
{
    global $wpdb;
    $table = $wpdb->prefix . 'cstore_deliveries';

    if ($consignment_id !== '') {
        $order_id = $wpdb->get_var($wpdb->prepare(
            "SELECT order_id FROM $table WHERE courier = %s AND (consignment_id = %s OR tracking_code = %s) ORDER BY id DESC LIMIT 1",
            $courier,
            $consignment_id,
            $consignment_id
        ));
        if ($order_id) {
            return (int) $order_id;
        }
    }

    $order_ref = absint(preg_replace('/\D/', '', (string) $order_ref));
    if ($order_ref) {
        /* With a consignment id, only a delivery that has none saved can match
           (or tracking code) by order: an unknown consignment (an old or another parcel of the
           same order) must not move the current one. */
        $order_id = $wpdb->get_var($wpdb->prepare(
            "SELECT order_id FROM $table WHERE courier = %s AND order_id = %d"
                . ($consignment_id !== '' ? " AND consignment_id = '' AND tracking_code = ''" : '')
                . " ORDER BY id DESC LIMIT 1",
            $courier,
            $order_ref
        ));
        if ($order_id) {
            return (int) $order_id;
        }
    }

    return 0;
}


/**
 * A courier's status as one of the store's delivery statuses (the list in the
 * dashboard's deliveryUi.jsx DELIVERY_STATUSES), or '' to leave the delivery
 * as it is. "order.in-transit", "In Transit", "in_transit" are the same key.
 *
 * Steadfast's statuses are already delivery statuses; the others map onto
 * them. A failed attempt is "hold": the parcel is still out, to be retried or
 * returned. Filter: cstore_courier_delivery_status.
 */
function cstore_courier_delivery_status($courier, $courier_status)
{
    $key = strtolower(trim((string) $courier_status));
    $key = preg_replace('/^order\./', '', $key);
    $key = trim(preg_replace('/[\s_]+/', '-', $key), '-');

    $map = [
        'pending'                            => 'pending',
        'in-review'                          => 'in_review',
        'picked'                             => 'started',
        'picked-up'                          => 'started',
        'pickup-done'                        => 'started',
        'at-the-sorting-hub'                 => 'in_transit',
        'in-transit'                         => 'in_transit',
        'received-at-last-mile-hub'          => 'in_transit',
        'assigned-for-delivery'              => 'in_transit',
        'ready-for-delivery'                 => 'in_transit',
        'delivery-in-progress'               => 'in_transit',
        'out-for-delivery'                   => 'in_transit',
        'delivered'                          => 'delivered',
        'partial-delivered'                  => 'partial_delivered',
        'partial-delivery'                   => 'partial_delivered',
        'delivered-approval-pending'         => 'delivered_approval_pending',
        'partial-delivered-approval-pending' => 'partial_delivered_approval_pending',
        'cancelled-approval-pending'         => 'cancelled_approval_pending',
        'on-hold'                            => 'hold',
        'hold'                               => 'hold',
        'agent-hold'                         => 'hold',
        'delivery-failed'                    => 'hold',
        'failed'                             => 'hold',
        'returned'                           => 'returned',
        'paid-return'                        => 'returned',
        'return-received'                    => 'returned',
        'cancelled'                          => 'cancelled',
        'canceled'                           => 'cancelled',
        'pickup-cancelled'                   => 'cancelled',
    ];

    $status = $map[$key] ?? '';
    return apply_filters('cstore_courier_delivery_status', $status, $courier_status, $courier);
}


/** The delivery a webhook is about (as an array), found like cstore_courier_webhook_find_order. */
function cstore_courier_webhook_find_delivery($courier, $order_ref, $consignment_id)
{
    global $wpdb;
    $table = $wpdb->prefix . 'cstore_deliveries';

    if ($consignment_id !== '') {
        $row = $wpdb->get_row($wpdb->prepare(
            "SELECT id, order_id, status FROM $table WHERE courier = %s AND (consignment_id = %s OR tracking_code = %s) ORDER BY id DESC LIMIT 1",
            $courier,
            $consignment_id,
            $consignment_id
        ), ARRAY_A);
        if ($row) return $row;
    }

    $order_ref = absint(preg_replace('/\D/', '', (string) $order_ref));
    if ($order_ref) {
        $row = $wpdb->get_row($wpdb->prepare(
            "SELECT id, order_id, status FROM $table WHERE courier = %s AND order_id = %d"
                . ($consignment_id !== '' ? " AND consignment_id = '' AND tracking_code = ''" : '')
                . " ORDER BY id DESC LIMIT 1",
            $courier,
            $order_ref
        ), ARRAY_A);
        if ($row) return $row;
    }

    return null;
}


/**
 * Moves the delivery to the courier's status, and fires
 * cstore_delivery_status_changed (user 0, the courier in $context) so it is
 * noted on the order like a rider's or staff member's change.
 *
 * A late event must not undo a finished delivery: once delivered, returned
 * or cancelled it only moves between those (delivered → returned happens).
 *
 * Returns the new status, or '' when the delivery was left as it was.
 */
function cstore_courier_sync_delivery_status($courier, $delivery, $courier_status, $message = '', $consignment_id = '')
{
    if (!is_array($delivery) || empty($delivery['id'])) return '';

    $new = cstore_courier_delivery_status($courier, $courier_status);
    $old = (string) ($delivery['status'] ?? '');
    if ($new === '' || $new === $old) return '';

    $final = apply_filters('cstore_courier_delivery_final_statuses', ['delivered', 'partial_delivered', 'returned', 'cancelled'], $courier);
    if (in_array($old, $final, true) && !in_array($new, $final, true)) return '';

    // A late "delivered" must not undo a return or cancellation (out-of-order webhooks).
    if (in_array($old, ['returned', 'cancelled'], true) && in_array($new, ['delivered', 'partial_delivered'], true)) return '';

    global $wpdb;
    $saved = $wpdb->update($wpdb->prefix . 'cstore_deliveries', ['status' => $new], ['id' => (int) $delivery['id']], ['%s'], ['%d']);
    if ($saved === false) return '';

    do_action('cstore_delivery_status_changed', (int) $delivery['id'], $new, $old, 0, [
        'by'             => ucfirst($courier),
        'message'        => (string) $message,
        'consignment_id' => (string) $consignment_id,
    ]);

    return $new;
}


/**
 * Shared webhook flow: authorise, find the order, log tracking, move the
 * order status, add an order note.
 *
 * $opts: signature_headers, order_keys, consignment_keys, status_keys,
 * message_keys, ignore_statuses (handshake/test events), http_status,
 * http_headers (added to every response).
 */
function cstore_courier_webhook_handle($courier, $data, $opts)
{
    $label = ucfirst($courier);
    $base  = [
        '_http_status'  => $opts['http_status'] ?? 200,
        '_http_headers' => $opts['http_headers'] ?? [],
    ];

    if (!cstore_courier_webhook_authorized($courier, $data, $opts['signature_headers'] ?? [])) {
        return array_merge($base, [
            '_http_status' => 401,
            'error'        => true,
            'message'      => 'authorization failed',
        ]);
    }

    $courier_status = cstore_courier_webhook_pick($data, $opts['status_keys'] ?? ['status']);

    if (in_array(strtolower($courier_status), $opts['ignore_statuses'] ?? [], true)) {
        return $base + ['success' => true, 'message' => 'webhook integration ok'];
    }

    $consignment_id = cstore_courier_webhook_pick($data, $opts['consignment_keys'] ?? ['consignment_id']);
    $order_ref      = cstore_courier_webhook_pick($data, $opts['order_keys'] ?? ['order_id']);
    $message        = cstore_courier_webhook_pick($data, $opts['message_keys'] ?? ['message']);

    $order_id = cstore_courier_webhook_find_order($courier, $order_ref, $consignment_id);

    if (!$order_id) {
        // 2xx so the courier does not retry forever for a parcel we never sent.
        return $base + [
            'error'   => true,
            'message' => 'No ' . $label . ' delivery found for this consignment',
        ];
    }

    $response = $base + ['order_id' => $order_id];

    (new ComboStoreDeliveries())->insert_tracking([
        'order_id'       => $order_id,
        'status'         => $courier_status,
        'consignment_id' => $consignment_id,
        'latlng'         => null,
        'notes'          => $message,
    ]);
    $response['tracking'] = true;

    $order_status = cstore_courier_webhook_order_status($courier, $courier_status);

    if ($order_status !== '') {
        global $wpdb;
        $current = (string) $wpdb->get_var($wpdb->prepare(
            "SELECT status FROM {$wpdb->prefix}cstore_orders WHERE id = %d",
            $order_id
        ));

        // A late courier event must not undo a finished order.
        $locked = apply_filters('cstore_courier_webhook_locked_statuses', ['completed', 'refunded'], $courier);

        // Likewise a late "delivered" must not undo a returned or canceled order.
        $late_delivered = $order_status === 'delivered' && in_array($current, ['returned', 'canceled'], true);

        if ($current !== $order_status && !in_array($current, $locked, true) && !$late_delivered) {
            (new ComboStoreOrders())->update_order([
                'id'     => $order_id,
                'status' => $order_status,
            ]);
            $response['order'] = true;
            $response['order_status'] = $order_status;
        }
    }

    /* The delivery follows the courier too; its change is noted on the order
       (ComboStoreDeliveryNotes), with the courier's message, so no second
       note below. */
    $delivery_status = cstore_courier_sync_delivery_status(
        $courier,
        cstore_courier_webhook_find_delivery($courier, $order_ref, $consignment_id),
        $courier_status,
        $message,
        $consignment_id
    );
    if ($delivery_status !== '') {
        $response['delivery_status'] = $delivery_status;
        $response['order_note'] = true;
    }

    if ($delivery_status === '' && ($courier_status !== '' || $message !== '')) {
        $note = $label . ': ' . ($courier_status !== '' ? $courier_status : 'update');
        if ($message !== '') {
            $note .= ' - ' . $message;
        }
        if ($consignment_id !== '') {
            $note .= ' (' . $consignment_id . ')';
        }

        (new ComboStoreOrders())->add_order_note([
            'order_id' => $order_id,
            'note'     => sanitize_text_field($note),
            'author'   => $label,
        ]);
        $response['order_note'] = true;
    }

    $response['success'] = true;

    return $response;
}



/*
 * Couriers sign webhooks with "Authorization: Bearer <webhook token>"
 * (Steadfast always does). The JWT plugin reads every Bearer header as a
 * sign-in token and answers 403 jwt_auth_invalid_token from rest_pre_dispatch
 * (priority 10) before the route runs, so those webhooks never arrived.
 * On couriers_webhook only, drop that JWT error: the handler checks the
 * courier's own token (cstore_courier_webhook_authorized) and needs no user.
 * Priority 10 runs before the JWT plugin (it loads after this plugin), so 11.
 */
add_filter('rest_pre_dispatch', function ($result, $server, $request) {
    if (
        is_wp_error($result)
        && strpos((string) $result->get_error_code(), 'jwt_auth_') === 0
        && untrailingslashit((string) $request->get_route()) === '/combo-store/v2/couriers_webhook'
    ) {
        return null;
    }
    return $result;
}, 11, 3);


/** Item name for a courier's parcel description: the name saved on the order
    line (survives product edits/deletion), else the product title, else "Item". */
function cstore_courier_item_name($order_item)
{
    $name = (string) ($order_item->product_name ?? '');
    $product_id = (int) ($order_item->product_id ?? 0);
    if (trim($name) === '' && $product_id) {
        $name = get_the_title($product_id);
    }
    $name = trim(preg_replace('/\s+/', ' ', html_entity_decode(wp_strip_all_tags((string) $name), ENT_QUOTES, 'UTF-8')));
    return $name !== '' ? $name : 'Item';
}
