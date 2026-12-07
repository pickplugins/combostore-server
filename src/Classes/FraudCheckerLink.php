<?php

namespace ComboStore\Classes;


if (!defined('ABSPATH')) exit;  // if direct access


/**
 * fraudchecker.link - a paid Bangladeshi courier delivery-history lookup
 * (Steadfast, Pathao, RedX, Paperfly in one call).
 *
 * The API is not publicly documented (the docs sit behind the vendor's
 * panel). What this is built from:
 *   - the store's earlier integration (ComboStoreRest::check_mobile_fraud_bk):
 *     POST https://fraudchecker.link/api/v1/qc/, `Authorization: Bearer <key>`,
 *     form-urlencoded `phone`;
 *   - the field names that integration's screen read: total_parcels,
 *     total_delivered, total_cancel, and a per-courier `apis` map of
 *     { total_parcels, total_delivered_parcels, total_cancelled_parcels }.
 * Keys are matched case-insensitively with several aliases, and a `data`
 * wrapper is unwrapped, so small differences in the live answer still parse.
 *
 * The key lives on Settings -> API Keys -> Fraud Checker (apiKeys.fraudchecker.key).
 */
class FraudCheckerLink
{
    private $api_key;
    private $endpoint = 'https://fraudchecker.link/api/v1/qc/';

    public function __construct()
    {
        $settings = get_option('combo_store_settings');
        $this->api_key = isset($settings['apiKeys']['fraudchecker']['key']) ? trim($settings['apiKeys']['fraudchecker']['key']) : '';
    }

    public function available()
    {
        return $this->api_key !== '';
    }

    /**
     * @param string $phone   Any format; sent as 01XXXXXXXXX.
     * @param bool   $force   Skip the 30-minute cache.
     * @param int    $timeout Seconds to wait.
     * @return array {
     *   success, message, phone, source: 'fraudchecker',
     *   total_parcel, success_parcel, cancelled_parcel, success_ratio,
     *   couriers: { <id>: { name, total_parcel, success_parcel, cancelled_parcel, success_ratio } }
     * }
     */
    public function check($phone, $force = false, $timeout = 20)
    {
        $steadfast = new SteadfastCourier();
        $phone = $steadfast->normalize_phone($phone);

        if (!$phone) {
            return ['success' => false, 'message' => 'Enter a valid Bangladeshi mobile number (01XXXXXXXXX).'];
        }

        if (!$this->available()) {
            return ['success' => false, 'message' => 'Fraud Checker is not set up: add the fraudchecker.link key in Settings -> API Keys.'];
        }

        $cache_key = 'cstore_fcl_fraud_' . md5($phone);

        if (!$force) {
            $cached = get_transient($cache_key);
            if (is_array($cached)) {
                $cached['cached'] = true;
                return $cached;
            }
        }

        $res = wp_remote_post($this->endpoint, [
            'timeout' => max(1, (int) $timeout),
            'headers' => [
                'Authorization' => 'Bearer ' . $this->api_key,
                'Accept'        => 'application/json',
            ],
            'body' => ['phone' => $phone],
        ]);

        if (is_wp_error($res)) {
            return ['success' => false, 'phone' => $phone, 'message' => 'Fraud Checker: ' . $res->get_error_message()];
        }

        $code = (int) wp_remote_retrieve_response_code($res);
        $body = json_decode(wp_remote_retrieve_body($res), true);

        if ($code !== 200) {
            $message = is_array($body) && !empty($body['message']) && is_scalar($body['message']) ? $body['message'] : 'HTTP ' . $code;
            if ($code === 401 || $code === 403) {
                $message = 'the key was refused (' . $message . ')';
            } elseif ($code === 429) {
                $message = 'daily search limit reached';
            }
            return ['success' => false, 'phone' => $phone, 'message' => 'Fraud Checker: ' . $message];
        }

        $parsed = $this->parse($body);

        if (!$parsed) {
            $message = is_array($body) && !empty($body['message']) && is_scalar($body['message']) ? $body['message'] : 'no delivery counts in the answer';
            return ['success' => false, 'phone' => $phone, 'message' => 'Fraud Checker: ' . $message];
        }

        $out = $parsed + [
            'success'    => true,
            'message'    => 'OK',
            'phone'      => $phone,
            'source'     => 'fraudchecker',
            'checked_at' => current_time('mysql'),
        ];

        set_transient($cache_key, $out, 30 * MINUTE_IN_SECONDS);

        return $out;
    }

    /** Totals + per-courier rows, or null when the answer has no counts. */
    public function parse($body)
    {
        if (!is_array($body)) {
            return null;
        }

        $flat = array_change_key_case($body, CASE_LOWER);
        if (isset($flat['data']) && is_array($flat['data'])) {
            $flat = array_change_key_case($flat['data'], CASE_LOWER) + $flat;
        }

        $couriers = [];
        foreach (['apis', 'couriers', 'courier_data', 'courierdata'] as $list_key) {
            if (empty($flat[$list_key]) || !is_array($flat[$list_key])) continue;

            foreach ($flat[$list_key] as $id => $row) {
                if (!is_array($row)) continue;
                $counts = $this->counts(array_change_key_case($row, CASE_LOWER));
                if (!$counts) continue;

                $id = sanitize_key(is_string($id) ? $id : (isset($row['name']) ? $row['name'] : 'courier' . $id));
                $counts['name'] = isset($row['name']) && is_scalar($row['name']) ? sanitize_text_field($row['name']) : ucfirst($id);
                $couriers[$id] = $counts;
            }
            break;
        }

        $totals = $this->counts($flat);

        /* No overall numbers: add up the couriers. */
        if (!$totals && $couriers) {
            $total = $success = $cancel = 0;
            foreach ($couriers as $row) {
                $total += $row['total_parcel'];
                $success += $row['success_parcel'];
                $cancel += $row['cancelled_parcel'];
            }
            $totals = [
                'total_parcel'     => $total,
                'success_parcel'   => $success,
                'cancelled_parcel' => $cancel,
                'success_ratio'    => $total > 0 ? round($success / $total * 100, 2) : 0,
            ];
        }

        if (!$totals) {
            return null;
        }

        return $totals + ['couriers' => $couriers];
    }

    private function counts($row)
    {
        $pick = function ($keys) use ($row) {
            foreach ($keys as $k) {
                if (isset($row[$k]) && is_numeric($row[$k])) return $row[$k] + 0;
            }
            return null;
        };

        $total   = $pick(['total_parcels', 'total_parcel', 'total']);
        $success = $pick(['total_delivered_parcels', 'total_delivered', 'success_parcel', 'delivered']);
        $cancel  = $pick(['total_cancelled_parcels', 'total_cancel', 'total_cancelled', 'cancelled_parcel', 'cancelled']);
        $ratio   = $pick(['success_ratio', 'delivery_ratio', 'success_rate']);

        if ($total === null && $success === null) {
            return null;
        }

        $success = (int) $success;
        $cancel  = (int) $cancel;
        $total   = max($total !== null ? (int) $total : 0, $success + $cancel);

        if ($ratio === null) {
            $ratio = $total > 0 ? round($success / $total * 100, 2) : 0;
        }

        return [
            'total_parcel'     => $total,
            'success_parcel'   => $success,
            'cancelled_parcel' => $cancel,
            'success_ratio'    => (float) $ratio,
        ];
    }
}
