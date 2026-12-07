<?php

namespace ComboStore\Classes;

if (!defined('ABSPATH')) exit();

use WP_Error;
use WP_User;
use Exception;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;

/**
 * Roles & Permissions: ComboStore capabilities on WordPress roles.
 *
 * Every dashboard menu item in the permission sections has up to four
 * capabilities, cstore_{view|create|edit|delete}_{item}:
 *   view   - the menu entry, its pages and its read routes
 *   create - its "add" routes, edit - its update routes, delete - its delete routes
 * They are ordinary WordPress role capabilities (stored in wp_user_roles), so
 * $user->has_cap('cstore_edit_products') works anywhere. The cstore_ prefix
 * keeps them apart from WooCommerce's own edit_products / delete_products.
 *
 * Roles (includes/functions-roles.php registers the built-in ones):
 * - administrator: every capability, always.
 * - built-in roles: may hold the capabilities of the items they have always
 *   had (customers: view only - it is their dashboard menu), plus a few
 *   grants (riders: view deliveries, suppliers: view purchases).
 * - custom roles (Settings > Roles & Permissions): any capability here. Their
 *   slugs start with cstore_ and are listed in the combo_store_custom_roles
 *   option.
 *
 * The gate (rest_pre_dispatch) maps each staff REST route to the
 * capabilities that allow it (any one is enough):
 * - the user holds one: the request goes on. A custom-role user is given the
 *   section's staff role (store_manager / support_agent) for this request
 *   only, so the handlers' own role checks accept them.
 * - they hold none, and one of their staff roles (store manager, support
 *   agent, affiliate, a custom role) could hold one: 403.
 * - otherwise (customers on the storefront, riders and suppliers on their
 *   own records) the handler decides, as before.
 *
 * The catalogue mirrors lib/rolePermissions.js in the dashboard (nav values
 * and item keys); keep the two in step.
 */
class ComboStoreRolePermissions
{
    /* Legacy settings key (section/item switches, before capabilities). Still
       sanitized by update_settings, read once by the upgrade below. */
    const SETTING = 'rolePermissions';

    const PREFIX = 'cstore_';
    const ACTIONS = ['view', 'create', 'edit', 'delete'];
    const CAPS_VERSION = 10;

    /* Catalogue items added after the first seed, by CAPS_VERSION, as
       new item => the item whose list it summarises. When the version is
       reached, once: built-in roles get the new item's defaults, and any role
       (built-in or custom, grants included) that can view the list item gets
       view on the new one - whoever saw the tickets / deliveries sees their
       overview. */
    const ADDED_ITEMS = [
        3 => ['support_overview' => 'tickets'],
        4 => ['delivery_overview' => 'deliveries'],
        5 => ['accounts_overview' => 'expenses'],
        /* Automation: store managers get it by default; run history follows workflows. */
        6 => ['automations' => 'automations', 'automation_runs' => 'automations'],
        /* AI Chats: store managers get it by default. */
        7 => ['ai_chats' => 'ai_chats'],
        /* Form Entries: store managers get it by default. */
        8 => ['form_entries' => 'form_entries'],
    ];
    /* Existing items opened to another built-in role, by CAPS_VERSION, as
       role => [items]. When the version is reached, once: that role gets its
       defaults for those items. Other roles are left alone, so nothing an
       administrator turned off for them comes back. */
    const ROLE_ADDITIONS = [
        9 => ['store_manager' => ['messages']],
        /* The ticket handlers always let store managers in; now it can be managed. */
        10 => ['store_manager' => ['tickets', 'support_overview']],
    ];
    const CAPS_VERSION_OPTION = 'combo_store_caps_version';
    const CUSTOM_ROLES_OPTION = 'combo_store_custom_roles';

    /* Built-in roles shown in Settings, in order. */
    const BUILTIN_ROLES = ['store_manager', 'support_agent', 'rider', 'supplier', 'affiliate', 'customer'];

    /* Roles the gate refuses (others are left to the handlers). Custom roles too. */
    const GATED_ROLES = ['store_manager', 'support_agent', 'affiliate'];

    /* Roles that only ever get view capabilities (their dashboard menu). */
    const VIEW_ONLY_ROLES = ['customer'];

    /* Storefront roles: a user with only these is kept out of the dashboard. */
    const STOREFRONT_ROLES = ['customer', 'subscriber'];

    /*
        Store-wide figures that only the dashboard asks for. Their handlers do
        not refuse anyone with a valid token, so a customer's JWT read the
        store's totals, charts and stock. Storefront-only users are refused
        here; staff keep going through the capability checks below.
    */
    const STAFF_ONLY_ROUTES = [
        'get_stats_all', 'get_orders_stats', 'get_chart_data', 'get_store_total_overviews',
        'get_top_object_from_orders', 'get_top_customers', 'get_top_selling_products', 'get_top_referrers', 'get_top_locations', 'get_today_orders',
        'get_low_stock_products', 'query_products_stocks', 'get_stocks_histories',
        'get_activities', 'delete_activities',
        'get_accounting_stats',
    ];

    /*
        section => [label, base (the staff role a custom role acts as), items]
        item    => [label, nav (Sidebar value), roles (built-in roles that
                   have it), actions, grant (role => actions, off by default)]
    */
    public static function catalog()
    {
        $sm = ['store_manager'];
        $all = self::ACTIONS;
        $aff = ['store_manager', 'affiliate'];

        return [
            'store' => ['label' => 'Store', 'base' => 'store_manager', 'items' => [
                'products'     => ['label' => 'Products', 'nav' => 'products', 'roles' => $sm, 'actions' => $all],
                'reviews'      => ['label' => 'Reviews', 'nav' => 'reviews', 'roles' => $sm, 'actions' => ['view', 'edit', 'delete']],
                'coupons'      => ['label' => 'Coupons', 'nav' => 'coupons', 'roles' => $sm, 'actions' => $all],
                'categories'   => ['label' => 'Categories', 'nav' => 'categories', 'roles' => $sm, 'actions' => $all],
                'tags'         => ['label' => 'Tags', 'nav' => 'tags', 'roles' => $sm, 'actions' => $all],
                'brands'       => ['label' => 'Brands', 'nav' => 'brands', 'roles' => $sm, 'actions' => $all],
                'badges'       => ['label' => 'Badges', 'nav' => 'badges', 'roles' => $sm, 'actions' => $all],
                'attributes'   => ['label' => 'Attributes', 'nav' => 'attributes', 'roles' => $sm, 'actions' => $all],
                'bulk_products' => ['label' => 'Bulk Submit Product', 'nav' => 'bulk-submit-product', 'roles' => $sm, 'actions' => ['create']],
            ]],
            'sell' => ['label' => 'Sell', 'base' => 'store_manager', 'items' => [
                'orders'        => ['label' => 'Orders', 'nav' => 'orders', 'roles' => ['store_manager', 'support_agent', 'customer'], 'actions' => $all],
                'incomplete'    => ['label' => 'Incomplete', 'nav' => 'incomplete', 'roles' => $sm, 'actions' => ['view', 'edit', 'delete']],
                'refunds'       => ['label' => 'Refunds', 'nav' => 'refunds', 'roles' => ['store_manager', 'customer'], 'actions' => ['view', 'edit', 'delete']],
                'subscriptions' => ['label' => 'Subscriptions', 'nav' => 'subscriptions', 'roles' => ['store_manager', 'customer'], 'actions' => $all],
                'licenses'      => ['label' => 'Licenses', 'nav' => 'licenses', 'roles' => ['store_manager', 'customer'], 'actions' => $all],
            ]],
            'accounts' => ['label' => 'Accounting', 'base' => 'store_manager', 'items' => [
                'accounts_overview' => ['label' => 'Overview', 'nav' => 'accounting-overview', 'roles' => $sm, 'actions' => ['view']],
                'expenses'  => ['label' => 'Expenses', 'nav' => 'expenses', 'roles' => $sm, 'actions' => $all],
                'purchases' => ['label' => 'Purchases', 'nav' => 'purchases', 'roles' => $sm, 'actions' => $all, 'grant' => ['supplier' => ['view']]],
            ]],
            'delivery' => ['label' => 'Delivery', 'base' => 'store_manager', 'items' => [
                'delivery_overview' => ['label' => 'Overview', 'nav' => 'delivery-overview', 'roles' => $sm,'actions' => ['view'], 'grant' => ['rider' => ['view']]],
                'deliveries'       => ['label' => 'Deliveries', 'nav' => 'deliveries', 'roles' => $sm, 'actions' => $all, 'grant' => ['rider' => ['view']]],
                'shipping_zones'   => ['label' => 'Shipping Zones', 'nav' => 'shipping-zones', 'roles' => $sm, 'actions' => $all],
                'shipping_classes' => ['label' => 'Shipping Classes', 'nav' => 'shipping-classes', 'roles' => $sm, 'actions' => $all],
            ]],
            'stats' => ['label' => 'Stats', 'base' => 'store_manager', 'items' => [
                'activity'             => ['label' => 'Activity', 'nav' => 'activity', 'roles' => $sm, 'actions' => ['view', 'delete']],
                'stocks'               => ['label' => 'Stocks', 'nav' => 'stocks', 'roles' => $sm, 'actions' => ['view', 'edit']],
                'stocks_history'       => ['label' => 'Stocks History', 'nav' => 'stocks-history', 'roles' => $sm, 'actions' => ['view']],
                'top_customers'        => ['label' => 'Top Customers', 'nav' => 'top-customers', 'roles' => $sm, 'actions' => ['view']],
                'top_selling_products' => ['label' => 'Top Selling Products', 'nav' => 'top-selling-products', 'roles' => $sm, 'actions' => ['view']],
            ]],
            'support' => ['label' => 'Support', 'base' => 'support_agent', 'items' => [
                'support_overview' => ['label' => 'Overview', 'nav' => 'support-overview', 'roles' => ['support_agent', 'store_manager'], 'actions' => ['view']],
                'tickets' => ['label' => 'Tickets', 'nav' => 'tickets', 'roles' => ['support_agent', 'store_manager'], 'actions' => $all],
            ]],
            'affiliates-group' => ['label' => 'Affiliates Dashboard', 'base' => 'store_manager', 'items' => [
                'affiliate_overview' => ['label' => 'Overview', 'nav' => 'affiliates-dashboard', 'roles' => $aff, 'actions' => ['view']],
                'affiliate_sales'    => ['label' => 'Affiliate sales', 'nav' => 'affiliate-sales', 'roles' => $aff, 'actions' => $all],
                'affiliate_clicks'   => ['label' => 'Affiliate clicks', 'nav' => 'affiliate-clicks', 'roles' => $aff, 'actions' => ['view', 'delete']],
                'affiliate_payouts'  => ['label' => 'Affiliate payouts', 'nav' => 'affiliate-payouts', 'roles' => $aff, 'actions' => $all],
            ]],
            'calls' => ['label' => 'Calls', 'base' => 'store_manager', 'items' => [
                'calls' => ['label' => 'Calls', 'nav' => 'calls', 'roles' => ['store_manager', 'support_agent'], 'actions' => ['view', 'create']],
            ]],
            'messages' => ['label' => 'Messages', 'base' => 'support_agent', 'items' => [
                'messages' => ['label' => 'Messages', 'nav' => 'messages', 'roles' => ['support_agent', 'store_manager'], 'actions' => ['view', 'create', 'edit']],
            ]],
            /* ComboStoreAutomation: edit also covers turning a workflow on / off and Run now. */
            'automation' => ['label' => 'Automation', 'base' => 'store_manager', 'items' => [
                'automations'     => ['label' => 'Workflows', 'nav' => 'automations', 'roles' => $sm, 'actions' => $all],
                'automation_runs' => ['label' => 'Run History', 'nav' => 'automation-runs', 'roles' => $sm, 'actions' => ['view', 'delete']],
            ]],
            /* ComboStoreForms: Form Maker submissions. view also covers file downloads and CSV export; edit = mark read / unread. */
            'form_entries' => ['label' => 'Form Entries', 'base' => 'store_manager', 'items' => [
                'form_entries' => ['label' => 'Form Entries', 'nav' => 'form-entries', 'roles' => $sm, 'actions' => ['view', 'edit', 'delete']],
            ]],
            /* ComboStoreAiChats: storefront AI chat history. edit = mark read / unread. */
            'ai_chats' => ['label' => 'AI Chats', 'base' => 'store_manager', 'items' => [
                'ai_chats' => ['label' => 'AI Chats', 'nav' => 'ai-chats', 'roles' => $sm, 'actions' => ['view', 'edit', 'delete']],
            ]],
        ];
    }

    public static function cap($action, $item)
    {
        return self::PREFIX . $action . '_' . $item;
    }

    /** cap => [section, item, action] for every capability in the catalogue. */
    public static function all_caps()
    {
        static $caps = null;
        if ($caps !== null) return $caps;
        $caps = [];
        foreach (self::catalog() as $section => $def) {
            foreach ($def['items'] as $item => $item_def) {
                foreach ($item_def['actions'] as $action) {
                    $caps[self::cap($action, $item)] = [$section, $item, $action];
                }
            }
        }
        return $caps;
    }

    /*
        Route => capabilities that allow it (any one). 'a:item' is shorthand for
        cstore_a_item. Routes used by several screens list each screen's
        capability, so taking one away never breaks another's page. Storefront
        routes (get_products, get_terms, create_order, submit_ticket, ...) are
        not listed: they serve shoppers too.
    */
    private static function routes()
    {
        $ov = ['view:orders', 'view:incomplete', 'view:refunds'];
        $oe = ['edit:orders', 'edit:incomplete', 'edit:refunds'];
        $od = ['delete:orders', 'delete:incomplete', 'delete:refunds'];
        $stats_any = ['view:activity', 'view:stocks', 'view:stocks_history', 'view:top_customers', 'view:top_selling_products'];

        return [
            /* Store */
            'add_product' => ['create:products'],
            'duplicate_product' => ['create:products'],
            'update_product' => ['edit:products'],
            'update_product_bulk' => ['edit:products'],
            'set_thumbnail_from_url' => ['edit:products', 'create:products'],
            'adjust_stock' => ['edit:products', 'edit:stocks'],
            'delete_products' => ['delete:products', 'delete:coupons'],
            'moderate_comments' => ['edit:reviews', 'delete:reviews', 'edit:products'],
            'get_coupons' => ['view:coupons'],
            'get_coupon' => ['view:coupons', 'view:reviews'],
            'add_coupon' => ['create:coupons'],
            'update_coupon' => ['edit:coupons', 'edit:reviews'],
            'bulk_submit_product' => ['create:bulk_products'],
            /* add_term / update_term / delete_terms: by taxonomy, see caps_for() */

            /* Sell */
            'get_orders' => $ov, 'get_order' => $ov, 'get_today_orders' => $ov, 'get_orders_stats' => $ov, 'get_order_notes' => $ov,
            'check_mobile_fraud' => $ov,
            'check_order_phone_fraud' => $oe,
            'get_trackings' => array_merge($ov, ['view:deliveries']),
            'get_stats_all' => array_merge($ov, $stats_any),
            'duplicate_order' => ['create:orders'],
            'update_order' => $oe, 'update_order_items' => $oe, 'update_order_status' => $oe, 'bulk_update_orders' => $oe,
            'add_order_note' => $oe, 'delete_order_note' => $oe, 'add_tracking' => $oe, 'delete_trackings' => $oe,
            'send_to_courier' => $oe, 'steadfast_create_order' => $oe, 'assign_order' => $oe,
            'delete_orders' => $od,
            'get_subscriptions' => ['view:subscriptions'],
            'get_subscription' => array_merge(['view:subscriptions'], $ov),
            'create_subscriptions' => array_merge(['create:subscriptions'], $oe),
            'start_subscription' => array_merge(['create:subscriptions'], $oe),
            'update_subscription' => array_merge(['edit:subscriptions'], $oe),
            'delete_subscriptions' => ['delete:subscriptions'],
            'get_licenses' => array_merge(['view:licenses'], $ov),
            'get_license' => ['view:licenses'],
            'create_license' => array_merge(['create:licenses'], $oe),
            'update_license' => ['edit:licenses'],
            'delete_licenses' => ['delete:licenses'],

            /* Accounting */
            'get_accounting_stats' => ['view:accounts_overview'],
            'get_expenses' => ['view:expenses'], 'get_expense' => ['view:expenses'],
            'search_expense_items' => ['view:expenses'], 'get_stats_expenses' => ['view:expenses'],
            'create_expense' => ['create:expenses'], 'update_expense' => ['edit:expenses'], 'delete_expenses' => ['delete:expenses'],
            'get_purchases' => ['view:purchases'], 'get_purchase' => ['view:purchases'],
            'search_purchase_items' => ['view:purchases'], 'get_stats_purchases' => ['view:purchases'],
            'create_purchase' => ['create:purchases'], 'update_purchase' => ['edit:purchases'], 'delete_purchases' => ['delete:purchases'],

            /* Delivery */
            'get_delivery_stats' => ['view:delivery_overview'],
            'get_deliveries' => ['view:deliveries'],
            'get_delivery' => array_merge(['view:deliveries'], $ov),
            'start_delivery' => array_merge(['create:deliveries'], $oe),
            'update_delivery' => array_merge(['edit:deliveries'], $oe),
            'update_delivery_status' => ['edit:deliveries'],
            'delete_deliveries' => ['delete:deliveries'],
            'get_shipping_zones' => ['view:shipping_zones'], 'get_shipping_zone' => ['view:shipping_zones'],
            'get_shipping_methods' => ['view:shipping_zones'], 'get_shipping_method' => ['view:shipping_zones'],
            'create_shipping_zone' => ['create:shipping_zones'], 'create_shipping_method' => ['create:shipping_zones'],
            'duplicate_shipping_zone' => ['create:shipping_zones'],
            'update_shipping_zone' => ['edit:shipping_zones'], 'update_shipping_method' => ['edit:shipping_zones'],
            'delete_shipping_zones' => ['delete:shipping_zones'],
            'get_shipping_class_rates' => ['view:shipping_zones', 'view:shipping_classes'],
            'save_shipping_class_rates' => ['edit:shipping_zones', 'edit:shipping_classes'],
            /* save_shipping_class: create or edit by id, see caps_for() */
            'delete_shipping_class' => ['delete:shipping_classes'],

            /* Stats */
            'get_activities' => ['view:activity'], 'delete_activities' => ['delete:activity'],
            'query_products_stocks' => ['view:stocks'], 'get_low_stock_products' => ['view:stocks'],
            'get_stocks_histories' => ['view:stocks_history'],
            'get_top_customers' => ['view:top_customers'],
            'get_top_selling_products' => ['view:top_selling_products'],
            'get_top_object_from_orders' => $stats_any, 'get_top_referrers' => $stats_any, 'get_top_locations' => $stats_any, 'get_chart_data' => $stats_any, 'get_store_total_overviews' => $stats_any,

            /* Support */
            'get_support_stats' => ['view:support_overview'],
            'get_tickets' => ['view:tickets'], 'get_ticket' => ['view:tickets'],
            'add_ticket' => ['create:tickets'],
            'update_ticket' => ['edit:tickets'], 'assign_ticket' => ['edit:tickets'],
            'ticket_ai_draft' => ['view:tickets'], /* generate / discard / save_instructions are checked in the handler */
            'delete_tickets' => ['delete:tickets'],

            /* Affiliates Dashboard */
            'get_affiliate_stats' => ['view:affiliate_overview', 'view:affiliate_payouts'],
            'get_affiliate_sales' => ['view:affiliate_sales'], 'get_affiliate_sale' => ['view:affiliate_sales'],
            'create_affiliate_sale' => ['create:affiliate_sales'], 'update_affiliate_sale' => ['edit:affiliate_sales'],
            'delete_affiliate_sales' => ['delete:affiliate_sales'],
            'get_affiliate_clicks' => ['view:affiliate_clicks'], 'delete_affiliate_clicks' => ['delete:affiliate_clicks'],
            'get_affiliate_payouts' => ['view:affiliate_payouts'], 'get_affiliate_payout' => ['view:affiliate_payouts'],
            'request_affiliate_payout' => ['create:affiliate_payouts'], 'create_affiliate_payout' => ['create:affiliate_payouts'],
            'update_affiliate_payout' => ['edit:affiliate_payouts'], 'cancel_affiliate_payout_request' => ['edit:affiliate_payouts'],
            'delete_affiliate_payouts' => ['delete:affiliate_payouts'],

            /* Calls (voice settings stay administrator-only in their handlers) */
            'get_voice_calls' => ['view:calls'], 'get_voice_call' => ['view:calls'],
            'get_voice_recording' => ['view:calls'], 'get_voice_me' => ['view:calls'],
            'voice_click_to_call' => ['create:calls'],
            'mkt_call_next' => ['create:calls'], 'mkt_call_log' => ['create:calls'], 'mkt_call_release' => ['create:calls'],

            /* Messages (inbox settings stay administrator-only) */
            'get_inbox_conversations' => ['view:messages'], 'get_inbox_conversation' => ['view:messages'],
            'get_inbox_counts' => ['view:messages'], 'get_inbox_media' => ['view:messages'],
            'inbox_send' => ['create:messages'],
            'inbox_assign' => ['edit:messages'], 'inbox_link_phone' => ['edit:messages'],
            'inbox_mark_read' => ['edit:messages'], 'inbox_set_status' => ['edit:messages'],

            /* Automation (save_automation: create / edit by id, in caps_for) */
            'get_automations' => ['view:automations', 'view:automation_runs'],
            'get_automation' => ['view:automations'], 'get_automation_meta' => ['view:automations'],
            'set_automation_status' => ['edit:automations'], 'run_automation' => ['edit:automations'],
            'delete_automation' => ['delete:automations'],
            'get_automation_runs' => ['view:automation_runs', 'view:automations'],
            'get_automation_run' => ['view:automation_runs', 'view:automations'],
            'delete_automation_runs' => ['delete:automation_runs'],

            /* AI Chats */
            'get_ai_chats' => ['view:ai_chats'], 'get_ai_chat' => ['view:ai_chats'],
            'update_ai_chats' => ['edit:ai_chats'], 'delete_ai_chats' => ['delete:ai_chats'],

            /* Form Entries (submit_form stays public) */
            'get_form_entries' => ['view:form_entries'], 'get_form_entry' => ['view:form_entries'],
            'get_form_file' => ['view:form_entries'], 'export_form_entries' => ['view:form_entries'],
            'update_form_entries' => ['edit:form_entries'], 'delete_form_entries' => ['delete:form_entries'],
        ];
    }

    /* Taxonomy => terms item. Anything else (pa_* attributes) is attributes. */
    const TAXONOMY_ITEMS = [
        'product_cat' => 'categories',
        'product_tag' => 'tags',
        'product_brand' => 'brands',
        'product_badge' => 'badges',
    ];

    /** Full capability names allowing a route, or [] when it is not gated. */
    private static function caps_for($name, $request)
    {
        $term_actions = ['add_term' => 'create', 'update_term' => 'edit', 'delete_terms' => 'delete'];
        if (isset($term_actions[$name])) {
            $taxonomy = (string) ($request['taxonomy'] ?? '');
            $item = self::TAXONOMY_ITEMS[$taxonomy] ?? ($taxonomy !== '' ? 'attributes' : null);
            $items = $item ? [$item] : array_merge(array_values(self::TAXONOMY_ITEMS), ['attributes']);
            return array_map(function ($i) use ($term_actions, $name) {
                return self::cap($term_actions[$name], $i);
            }, $items);
        }

        if ($name === 'save_automation') {
            $id = absint($request['id'] ?? 0);
            return [self::cap($id ? 'edit' : 'create', 'automations')];
        }

        if ($name === 'save_shipping_class') {
            $id = absint($request['id'] ?? 0);
            return [self::cap($id ? 'edit' : 'create', 'shipping_classes')];
        }

        $short = self::routes()[$name] ?? [];
        return array_map(function ($s) {
            list($action, $item) = explode(':', $s, 2);
            return self::cap($action, $item);
        }, $short);
    }

    /* ------------------------------------------------------------------ */
    /* Roles                                                               */
    /* ------------------------------------------------------------------ */

    /** Custom role slugs created in Settings. */
    public static function custom_roles()
    {
        $list = get_option(self::CUSTOM_ROLES_OPTION, []);
        return is_array($list) ? array_values(array_filter($list, 'is_string')) : [];
    }

    public static function is_custom_role($role)
    {
        return in_array($role, self::custom_roles(), true);
    }

    /** The capabilities a role may be given in Settings. */
    public static function eligible_caps($role)
    {
        if ($role === 'administrator' || self::is_custom_role($role)) return array_keys(self::all_caps());

        $caps = [];
        foreach (self::catalog() as $def) {
            foreach ($def['items'] as $item => $item_def) {
                $actions = [];
                if (in_array($role, $item_def['roles'], true)) {
                    $actions = in_array($role, self::VIEW_ONLY_ROLES, true)
                        ? array_intersect(['view'], $item_def['actions'])
                        : $item_def['actions'];
                }
                $actions = array_merge($actions, $item_def['grant'][$role] ?? []);
                foreach (array_unique($actions) as $action) $caps[] = self::cap($action, $item);
            }
        }
        return $caps;
    }

    /** The capabilities a built-in role starts with: everything it has always had (grants off). */
    private static function default_caps($role, $legacy)
    {
        $caps = [];
        foreach (self::catalog() as $section => $def) {
            foreach ($def['items'] as $item => $item_def) {
                /* Legacy section / item switches (Roles & Permissions before capabilities). */
                $section_off = ($legacy[$section][$role] ?? null) === false;
                $item_off = ($legacy[$item_def['nav']][$role] ?? null) === false;

                if (in_array($role, $item_def['roles'], true) && !$section_off && !$item_off) {
                    $actions = in_array($role, self::VIEW_ONLY_ROLES, true) ? ['view'] : $item_def['actions'];
                    foreach (array_intersect($actions, $item_def['actions']) as $action) $caps[] = self::cap($action, $item);
                }
                foreach ($item_def['grant'][$role] ?? [] as $action) {
                    if (($legacy[$section][$role] ?? null) === true) $caps[] = self::cap($action, $item);
                }
            }
        }
        return $caps;
    }

    /**
     * Registers the built-in roles if missing, then gives administrators every
     * capability and each built-in role its defaults. Runs once per
     * CAPS_VERSION (and on activation); it never takes a capability away, so
     * a later run keeps what an administrator set.
     */
    public static function seed()
    {
        if (function_exists('combo_store_add_role_affiliates')) combo_store_add_role_affiliates();

        $legacy = [];
        $settings = get_option('combo_store_settings', []);
        if (is_array($settings) && is_array($settings[self::SETTING] ?? null)) $legacy = $settings[self::SETTING];

        $admin = get_role('administrator');
        if ($admin) {
            foreach (array_keys(self::all_caps()) as $cap) $admin->add_cap($cap);
        }

        $done = (int) get_option(self::CAPS_VERSION_OPTION, 0);
        foreach (self::BUILTIN_ROLES as $role_name) {
            $role = get_role($role_name);
            if (!$role) continue;
            /* Defaults only the first time: re-adding them later would undo Settings. */
            if ($done < 1) {
                foreach (self::default_caps($role_name, $legacy) as $cap) $role->add_cap($cap);
                continue;
            }
            /* Items added since: their defaults only, once. */
            foreach (self::ADDED_ITEMS as $version => $items) {
                if ($done >= $version) continue;
                foreach (self::default_caps($role_name, $legacy) as $cap) {
                    foreach (array_keys($items) as $item) {
                        if (preg_match('/^' . self::PREFIX . '(view|create|edit|delete)_' . preg_quote($item, '/') . '$/', $cap)) $role->add_cap($cap);
                    }
                }
            }
        }

        /* Items opened to one more role: that role's defaults for them, once. */
        if ($done >= 1) {
            foreach (self::ROLE_ADDITIONS as $version => $by_role) {
                if ($done >= $version) continue;
                foreach ($by_role as $role_name => $items) {
                    $role = get_role($role_name);
                    if (!$role) continue;
                    foreach (self::default_caps($role_name, $legacy) as $cap) {
                        foreach ($items as $item) {
                            if (preg_match('/^' . self::PREFIX . '(view|create|edit|delete)_' . preg_quote($item, '/') . '$/', $cap)) $role->add_cap($cap);
                        }
                    }
                }
            }
        }

        /* New overviews follow their list's view capability, for every role. */
        if ($done >= 1) {
            foreach (array_merge(self::BUILTIN_ROLES, self::custom_roles()) as $role_name) {
                $role = get_role($role_name);
                if (!$role) continue;
                foreach (self::ADDED_ITEMS as $version => $items) {
                    if ($done >= $version) continue;
                    foreach ($items as $item => $follows) {
                        if ($role->has_cap(self::cap('view', $follows))) $role->add_cap(self::cap('view', $item));
                    }
                }
            }
        }

        update_option(self::CAPS_VERSION_OPTION, self::CAPS_VERSION);
    }

    public function maybe_seed()
    {
        if ((int) get_option(self::CAPS_VERSION_OPTION, 0) < self::CAPS_VERSION) self::seed();
    }

    /** Whether a role (by name) holds a capability. */
    public static function role_can($role_name, $cap)
    {
        if ($role_name === 'administrator') return true;
        $role = get_role($role_name);
        return $role ? $role->has_cap($cap) : false;
    }

    /** A user's ComboStore capabilities (all of them for administrators). */
    public static function user_caps($user)
    {
        if (!$user instanceof WP_User) return [];
        if (in_array('administrator', (array) $user->roles, true)) return array_keys(self::all_caps());
        return array_values(array_filter(array_keys(self::all_caps()), function ($cap) use ($user) {
            return $user->has_cap($cap);
        }));
    }

    /**
     * Kept for get_purchases / get_purchase: whether a grantable role was
     * given its section (now: holds the capability).
     */
    public static function granted($section, $role)
    {
        $map = ['accounts' => 'cstore_view_purchases', 'delivery' => 'cstore_view_deliveries'];
        return isset($map[$section]) && self::role_can($role, $map[$section]);
    }

    /** Legacy section/item matrix: booleans for known keys only. */
    public static function sanitize($perms)
    {
        $clean = [];
        if (!is_array($perms)) return $clean;
        $keys = array_keys(self::catalog());
        foreach (self::catalog() as $def) {
            foreach ($def['items'] as $item_def) $keys[] = $item_def['nav'];
        }
        foreach ($perms as $key => $cells) {
            if (!in_array($key, $keys, true) || !is_array($cells)) continue;
            foreach ($cells as $role => $value) {
                $clean[$key][sanitize_key($role)] = filter_var($value, FILTER_VALIDATE_BOOLEAN);
            }
        }
        return $clean;
    }

    /* ------------------------------------------------------------------ */
    /* Gate                                                                */
    /* ------------------------------------------------------------------ */

    public function __construct()
    {
        add_action('init', array($this, 'maybe_seed'), 20);
        add_action('combo_store_activation', array(__CLASS__, 'seed'), 20);
        add_action('rest_api_init', array($this, 'register_routes'));
        /* After the JWT plugin (10) and the revoked-token check (11). */
        add_filter('rest_pre_dispatch', array($this, 'guard'), 12, 3);
        add_filter('rest_post_dispatch', array($this, 'add_user_caps'), 10, 3);
    }

    /** The user making the request: JWT first, then a cookie session. */
    private static function request_user()
    {
        $user_id = 0;

        $header = $_SERVER['HTTP_AUTHORIZATION'] ?? ($_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '');
        if ($header && stripos($header, 'Bearer ') === 0 && defined('JWT_AUTH_SECRET_KEY')) {
            try {
                $claims = JWT::decode(trim(substr($header, 7)), new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
                $user_id = (int) ($claims->data->user->id ?? ($claims->sub ?? ($claims->user_id ?? 0)));
            } catch (Exception $e) {
                $user_id = 0; /* not ours to judge: invalid tokens are refused elsewhere */
            }
        }

        if (!$user_id) $user_id = get_current_user_id();
        if (!$user_id) return null;

        $user = get_userdata($user_id);
        return $user ?: null;
    }

    public function guard($result, $server, $request)
    {
        if ($result !== null) return $result; /* already answered, or already an error */

        $route = (string) $request->get_route();
        if (strpos($route, '/combo-store/v2/') !== 0) return $result;

        $name = trim(substr($route, strlen('/combo-store/v2/')), '/');
        $caps = self::caps_for($name, $request);
        if (!$caps) return $result;

        $user = self::request_user();
        if (!$user) return $result; /* signed out: the handler refuses or serves the storefront */

        $roles = (array) $user->roles;
        if (in_array('administrator', $roles, true)) return $result;

        /*
            Store-wide figures: storefront-only users never, and everyone else
            only with one of the route's capabilities. Riders and suppliers used
            to fall through to the handlers, which serve any valid JWT, so a
            rider saw the whole store's overview on /dashboard.
        */
        $holds_any = (bool) array_filter($caps, array($user, 'has_cap'));
        if (in_array($name, self::STAFF_ONLY_ROUTES, true) && (!array_diff($roles, self::STOREFRONT_ROLES) || !$holds_any)) {
            return new WP_Error(
                'cstore_staff_only',
                'This is only available to store staff.',
                array('status' => 403)
            );
        }

        foreach ($caps as $cap) {
            if (!$user->has_cap($cap)) continue;

            /* Allowed. A custom role acts as the section's staff role, for this request only. */
            $all = self::all_caps();
            $base = self::catalog()[$all[$cap][0]]['base'] ?? 'store_manager';
            $custom = array_filter($roles, array(__CLASS__, 'is_custom_role'));
            if ($custom && !in_array($base, $roles, true)) self::act_as($user->ID, $base);
            return $result;
        }

        /* Refused only for staff roles that could have been given one of them. */
        foreach ($roles as $role) {
            if (!in_array($role, self::GATED_ROLES, true) && !self::is_custom_role($role)) continue;
            if (array_intersect($caps, self::eligible_caps($role))) {
                return new WP_Error(
                    'cstore_capability_forbidden',
                    'Your role does not have permission for this. An administrator can change it in Settings → Roles & Permissions.',
                    array('status' => 403, 'capabilities' => $caps)
                );
            }
        }

        return $result; /* customers, riders, suppliers: the handler decides */
    }

    /**
     * For the rest of this request, the user also has $role: their stored
     * roles are read through get_user_metadata, and the current user object
     * is rebuilt. Nothing is written.
     */
    private static function act_as($user_id, $role)
    {
        global $wpdb;
        $key = $wpdb->get_blog_prefix() . 'capabilities';

        add_filter('get_user_metadata', function ($value, $object_id, $meta_key) use ($user_id, $role, $key) {
            if ((int) $object_id !== (int) $user_id || $meta_key !== $key) return $value;
            static $busy = false;
            if ($busy) return $value;
            $busy = true;
            $caps = get_user_meta($user_id, $key, true);
            $busy = false;
            $caps = is_array($caps) ? $caps : [];
            $caps[$role] = true;
            return [$caps];
        }, 10, 3);

        if (get_current_user_id() === (int) $user_id) {
            wp_get_current_user()->for_site();
        }
    }

    /** get_user also returns the user's ComboStore capabilities. */
    public function add_user_caps($response, $server, $request)
    {
        if ((string) $request->get_route() !== '/combo-store/v2/get_user') return $response;
        if (is_wp_error($response) || !method_exists($response, 'get_data')) return $response;

        $data = $response->get_data();
        $id = (int) ($data['user']['id'] ?? 0);
        if (!$id) return $response;

        $user = get_userdata($id);
        $data['user']['capabilities'] = self::user_caps($user);
        /* Display names, so a custom role shows as "Inventory Clerk", not its slug. */
        $names = wp_roles()->get_names();
        $data['user']['role_labels'] = [];
        foreach ($user ? (array) $user->roles : [] as $slug) {
            $data['user']['role_labels'][$slug] = translate_user_role($names[$slug] ?? $slug);
        }
        $response->set_data($data);
        return $response;
    }

    /* ------------------------------------------------------------------ */
    /* Settings > Roles & Permissions (administrators)                     */
    /* ------------------------------------------------------------------ */

    public function register_routes()
    {
        foreach (['get_role_capabilities', 'update_role_capabilities', 'create_role', 'rename_role', 'delete_role', 'set_user_role'] as $route) {
            register_rest_route('combo-store/v2', '/' . $route, array(
                'methods'  => 'POST',
                'callback' => array($this, $route),
                'permission_callback' => '__return_true',
            ));
        }
    }

    private function admin_only()
    {
        $user = self::request_user();
        if (!$user) return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        if (!in_array('administrator', (array) $user->roles, true)) {
            return new WP_Error('forbidden', 'Only an administrator can manage roles and permissions.', array('status' => 403));
        }
        return $user;
    }

    /** Roles Settings can manage, with label, kind and user count. */
    private static function managed_roles()
    {
        $counts = count_users();
        $out = [];
        foreach (array_merge(self::BUILTIN_ROLES, self::custom_roles()) as $slug) {
            $role = get_role($slug);
            if (!$role) continue;
            $out[] = array(
                'value'    => $slug,
                'label'    => translate_user_role(wp_roles()->roles[$slug]['name'] ?? $slug),
                'custom'   => self::is_custom_role($slug),
                'users'    => (int) ($counts['avail_roles'][$slug] ?? 0),
                'eligible' => self::eligible_caps($slug),
                'caps'     => array_values(array_filter(array_keys(self::all_caps()), function ($cap) use ($role) {
                    return $role->has_cap($cap);
                })),
            );
        }
        return $out;
    }

    /** The catalogue for the dashboard: sections, items, their capabilities. */
    private static function catalog_out()
    {
        $out = [];
        foreach (self::catalog() as $section => $def) {
            $items = [];
            foreach ($def['items'] as $item => $item_def) {
                $items[] = array(
                    'key' => $item, 'label' => $item_def['label'], 'nav' => $item_def['nav'],
                    'caps' => array_combine($item_def['actions'], array_map(function ($a) use ($item) {
                        return self::cap($a, $item);
                    }, $item_def['actions'])),
                );
            }
            $out[] = array('value' => $section, 'label' => $def['label'], 'items' => $items);
        }
        return $out;
    }

    public function get_role_capabilities($request)
    {
        $admin = $this->admin_only();
        if (is_wp_error($admin)) return $admin;
        return rest_ensure_response(array('actions' => self::ACTIONS, 'catalog' => self::catalog_out(), 'roles' => self::managed_roles()));
    }

    /** {role, caps: {cap: bool}}: only capabilities the role may hold change. */
    public function update_role_capabilities($request)
    {
        $admin = $this->admin_only();
        if (is_wp_error($admin)) return $admin;

        $slug = sanitize_key($request['role'] ?? '');
        if (!in_array($slug, array_merge(self::BUILTIN_ROLES, self::custom_roles()), true) || !($role = get_role($slug))) {
            return new WP_Error('unknown_role', 'Unknown role.', array('status' => 400));
        }

        $caps = $request['caps'] ?? [];
        if (!is_array($caps)) $caps = [];
        $eligible = self::eligible_caps($slug);

        foreach ($caps as $cap => $on) {
            if (!in_array($cap, $eligible, true)) continue;
            if (filter_var($on, FILTER_VALIDATE_BOOLEAN)) $role->add_cap($cap);
            else $role->remove_cap($cap);
        }

        return rest_ensure_response(array('success' => true, 'roles' => self::managed_roles()));
    }

    public function create_role($request)
    {
        $admin = $this->admin_only();
        if (is_wp_error($admin)) return $admin;

        $label = trim(sanitize_text_field($request['label'] ?? ''));
        if ($label === '') return new WP_Error('missing_label', 'Give the role a name.', array('status' => 400));

        $base = self::PREFIX . (sanitize_key(str_replace(' ', '_', strtolower($label))) ?: 'role');
        $slug = $base;
        for ($n = 2; get_role($slug); $n++) $slug = $base . '_' . $n;

        add_role($slug, $label, array('read' => true));

        $list = self::custom_roles();
        $list[] = $slug;
        update_option(self::CUSTOM_ROLES_OPTION, array_values(array_unique($list)));

        /* Optional starting capabilities. */
        $caps = $request['caps'] ?? [];
        if (is_array($caps) && ($role = get_role($slug))) {
            foreach ($caps as $cap => $on) {
                if (isset(self::all_caps()[$cap]) && filter_var($on, FILTER_VALIDATE_BOOLEAN)) $role->add_cap($cap);
            }
        }

        return rest_ensure_response(array('success' => true, 'role' => $slug, 'roles' => self::managed_roles()));
    }

    public function rename_role($request)
    {
        $admin = $this->admin_only();
        if (is_wp_error($admin)) return $admin;

        $slug = sanitize_key($request['role'] ?? '');
        $label = trim(sanitize_text_field($request['label'] ?? ''));
        if (!self::is_custom_role($slug)) return new WP_Error('not_custom', 'Only roles created here can be renamed.', array('status' => 400));
        if ($label === '') return new WP_Error('missing_label', 'Give the role a name.', array('status' => 400));

        /* WP_Roles has no rename: change the stored name directly. */
        $wp_roles = wp_roles();
        $stored = get_option($wp_roles->role_key, []);
        if (isset($stored[$slug])) {
            $stored[$slug]['name'] = $label;
            update_option($wp_roles->role_key, $stored);
            $wp_roles->for_site();
        }

        return rest_ensure_response(array('success' => true, 'roles' => self::managed_roles()));
    }

    /** Deletes a custom role; its users become customers. */
    public function delete_role($request)
    {
        $admin = $this->admin_only();
        if (is_wp_error($admin)) return $admin;

        $slug = sanitize_key($request['role'] ?? '');
        if (!self::is_custom_role($slug)) return new WP_Error('not_custom', 'Only roles created here can be deleted.', array('status' => 400));

        foreach (get_users(array('role' => $slug, 'fields' => 'ID')) as $user_id) {
            $user = new WP_User((int) $user_id);
            $user->remove_role($slug);
            if (!$user->roles) $user->set_role('customer');
        }

        remove_role($slug);
        update_option(self::CUSTOM_ROLES_OPTION, array_values(array_diff(self::custom_roles(), [$slug])));

        return rest_ensure_response(array('success' => true, 'roles' => self::managed_roles()));
    }

    /** {user_id, role}: an administrator changes a (non-administrator) user's role. */
    public function set_user_role($request)
    {
        $admin = $this->admin_only();
        if (is_wp_error($admin)) return $admin;

        $user = get_userdata(absint($request['user_id'] ?? 0));
        $slug = sanitize_key($request['role'] ?? '');
        if (!$user) return new WP_Error('user_not_found', 'User not found.', array('status' => 404));
        if (in_array('administrator', (array) $user->roles, true)) {
            return new WP_Error('forbidden', 'An administrator\'s role is changed in WordPress, not here.', array('status' => 403));
        }

        $allowed = array_merge(self::BUILTIN_ROLES, ['seller'], self::custom_roles());
        if (!in_array($slug, $allowed, true) || !get_role($slug)) {
            return new WP_Error('unknown_role', 'Unknown role.', array('status' => 400));
        }

        $user->set_role($slug);
        return rest_ensure_response(array('success' => true, 'roles' => array_values($user->roles)));
    }
}
