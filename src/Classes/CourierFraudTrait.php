<?php

namespace ComboStore\Classes;


if (!defined('ABSPATH')) exit;  // if direct access


/**
 * Shared plumbing for the couriers' merchant-panel delivery-history lookups
 * (PathaoCourier::fraud_check, RedxCourier::fraud_check): a time budget so
 * checkout never waits long, the result cache, the browser-like headers the
 * panels expect, and the common result shape:
 *
 *   success, message, source, phone, name,
 *   total_parcel, success_parcel, cancelled_parcel, success_ratio,
 *   has_counts (false when the courier only gave a rating), rating?, risk?
 *
 * Neither courier documents these endpoints; they are the calls their own
 * merchant panels make (as used by community integrations, Nov 2026).
 */
trait CourierFraudTrait
{
    private $fraud_request_timeout = 20;
    private $fraud_deadline = 0;

    /** Every request waits at most $seconds; the whole lookup stops after ~2.5x. */
    public function set_request_timeout($seconds)
    {
        $this->fraud_request_timeout = max(2, (int) $seconds);
        $this->fraud_deadline = microtime(true) + $this->fraud_request_timeout * 2.5;
    }

    private function fraud_timeout()
    {
        if (!$this->fraud_deadline) {
            return $this->fraud_request_timeout;
        }

        return max(1, min($this->fraud_request_timeout, (int) ceil($this->fraud_deadline - microtime(true))));
    }

    private function fraud_out_of_time()
    {
        return $this->fraud_deadline && microtime(true) >= $this->fraud_deadline - 1;
    }

    private function fraud_browser_headers($origin, $extra = [])
    {
        return $extra + [
            'User-Agent'      => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0 Safari/537.36',
            'Accept'          => 'application/json, text/plain, */*',
            'Accept-Language' => 'en-US,en;q=0.9',
            'Origin'          => $origin,
            'Referer'         => $origin . '/',
        ];
    }

    private function fraud_normalize_phone($phone)
    {
        return (new SteadfastCourier())->normalize_phone($phone);
    }

    /** A successful result in the shared shape, cached 30 minutes. */
    private function fraud_result($cache_key, $phone, $name, $source, $total, $success, $extra = [])
    {
        $has_counts = $total !== null || $success !== null;
        $success = (int) $success;
        $total = max((int) $total, $success);

        $out = [
            'success'          => true,
            'message'          => 'OK',
            'source'           => $source,
            'phone'            => $phone,
            'name'             => $name,
            'has_counts'       => $has_counts,
            'total_parcel'     => $has_counts ? $total : null,
            'success_parcel'   => $has_counts ? $success : null,
            'cancelled_parcel' => $has_counts ? max($total - $success, 0) : null,
            'success_ratio'    => $has_counts ? ($total > 0 ? round($success / $total * 100, 2) : 0) : null,
            'checked_at'       => current_time('mysql'),
        ] + $extra;

        set_transient($cache_key, $out, 30 * MINUTE_IN_SECONDS);

        return $out;
    }

    private function fraud_cached($cache_key, $force)
    {
        if ($force) {
            return null;
        }

        $cached = get_transient($cache_key);
        if (is_array($cached)) {
            $cached['cached'] = true;
            return $cached;
        }

        return null;
    }

    private function fraud_first_number($sources, $keys)
    {
        foreach ($sources as $source) {
            if (!is_array($source)) continue;
            foreach ($keys as $key) {
                if (isset($source[$key]) && is_numeric($source[$key])) {
                    return $source[$key] + 0;
                }
            }
        }

        return null;
    }
}
