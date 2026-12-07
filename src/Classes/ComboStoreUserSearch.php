<?php

namespace ComboStore\Classes;

if (!defined('ABSPATH')) exit;

/**
 * The people search shared by the Customers, Users and Affiliates screens
 * (get_users, get_affiliate_applications).
 *
 * WordPress's own `search` only looks at login, email, URL, nicename and
 * display name. People are also found by phone, billing details and
 * address, which live in user meta, so the match is added to a
 * WP_User_Query's WHERE clause (paging and totals keep working).
 */
class ComboStoreUserSearch
{
    /** User meta searched as plain text. Serialized lists (phones, addresses) match on their contents. */
    const META_KEYS = array(
        'first_name', 'last_name', 'nickname',
        'phone', 'phones', 'phone_number',
        'billing_name', 'billing_first_name', 'billing_last_name', 'billing_phone', 'billing_email', 'billing_company',
        'billing_address_1', 'billing_address_2', 'billing_address1', 'billing_address2', 'billing_city', 'billing_state', 'billing_postcode',
        'shipping_name', 'shipping_first_name', 'shipping_last_name', 'shipping_phone', 'shipping_email',
        'shipping_address_1', 'shipping_address_2', 'shipping_address1', 'shipping_address2', 'shipping_city', 'shipping_state', 'shipping_postcode',
        'addresses', 'address_1', 'address_2', 'city',
        /* Supplier profile (ComboStoreSuppliers::FIELDS). */
        'cstore_supplier_company', 'cstore_supplier_contact_person', 'cstore_supplier_supplies',
        'cstore_supplier_address', 'cstore_supplier_tax_id',
    );

    /** User meta compared digits-only for phone searches. */
    const PHONE_KEYS = array('phone', 'phones', 'phone_number', 'billing_phone', 'shipping_phone');

    /**
     * The WHERE condition (no leading AND) matching $search, or '' for an
     * empty search. Columns are qualified with the users table.
     */
    public static function where_clause($search)
    {
        global $wpdb;

        $search = trim((string) $search);
        if ($search === '') return '';
        $search = substr($search, 0, 100);

        $like = '%' . $wpdb->esc_like($search) . '%';
        $keys = implode(',', array_fill(0, count(self::META_KEYS), '%s'));

        $clauses = array(
            $wpdb->prepare("{$wpdb->users}.user_login LIKE %s", $like),
            $wpdb->prepare("{$wpdb->users}.user_email LIKE %s", $like),
            $wpdb->prepare("{$wpdb->users}.user_nicename LIKE %s", $like),
            $wpdb->prepare("{$wpdb->users}.display_name LIKE %s", $like),
            $wpdb->prepare(
                "{$wpdb->users}.ID IN (SELECT user_id FROM {$wpdb->usermeta} WHERE meta_key IN ($keys) AND meta_value LIKE %s)",
                array_merge(self::META_KEYS, array($like))
            ),
        );

        /* "First Last" also matches the two name fields separately. */
        $words = preg_split('/\s+/', $search);
        if (count($words) === 2) {
            $clauses[] = $wpdb->prepare(
                "({$wpdb->users}.ID IN (SELECT user_id FROM {$wpdb->usermeta} WHERE meta_key IN ('first_name','billing_first_name') AND meta_value LIKE %s)
                  AND {$wpdb->users}.ID IN (SELECT user_id FROM {$wpdb->usermeta} WHERE meta_key IN ('last_name','billing_last_name') AND meta_value LIKE %s))",
                '%' . $wpdb->esc_like($words[0]) . '%',
                '%' . $wpdb->esc_like($words[1]) . '%'
            );
        }

        /*
            Phones are typed and stored in many shapes (+880 1712-345678,
            01712345678), so compare digits only. A long number keeps its
            last 10 digits, which ignores the country code / leading 0.
        */
        $digits = preg_replace('/\D+/', '', $search);
        if (strlen($digits) >= 4 && preg_match('/^[\d\s()+\-.]+$/', $search)) {
            if (strlen($digits) >= 11) {
                $digits = substr($digits, -10);
            }
            $phone_keys = implode(',', array_fill(0, count(self::PHONE_KEYS), '%s'));
            $clauses[] = $wpdb->prepare(
                "{$wpdb->users}.ID IN (SELECT user_id FROM {$wpdb->usermeta}
                  WHERE meta_key IN ($phone_keys)
                  AND REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(meta_value,' ',''),'-',''),'+',''),'(',''),')','') LIKE %s)",
                array_merge(self::PHONE_KEYS, array('%' . $wpdb->esc_like($digits) . '%'))
            );
        }

        return '(' . implode(' OR ', $clauses) . ')';
    }

    /**
     * Runs new WP_User_Query($args) with $search applied, and returns it.
     * Do not also pass `search` in $args.
     */
    public static function query($args, $search)
    {
        $where = self::where_clause($search);
        if ($where === '') {
            return new \WP_User_Query($args);
        }

        $filter = function ($query) use ($where) {
            $query->query_where .= ' AND ' . $where;
        };

        add_action('pre_user_query', $filter);
        try {
            /* The constructor runs the query, so the filter can go right after. */
            return new \WP_User_Query($args);
        } finally {
            remove_action('pre_user_query', $filter);
        }
    }
}
