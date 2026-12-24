<?php
/*
Plugin Name: Combo Store - Server
Plugin URI: http://pickplugins.com/items/woocommerce-product-slider-for-wordpress/
Description: combo-store
Version: 1.0.22
Author: PickPlugins
Text Domain: combostore-server
Author URI: http://pickplugins.com
License: GPLv2 or later
License URI: http://www.gnu.org/licenses/gpl-2.0.html
*/

if (!defined('ABSPATH')) exit;  // if direct access


define('combo_store_plugin_url', plugins_url('/', __FILE__));
define('combo_store_plugin_dir', plugin_dir_path(__FILE__));
define('combo_store_plugin_file', __FILE__);
define('combo_store_plugin_name', 'Combo Store');
define('combo_store_plugin_version', '1.0.22');
// define('JWT_AUTH_SECRET_KEY', '');

if (file_exists(__DIR__ . '/vendor/autoload.php')) {
    require_once __DIR__ . '/vendor/autoload.php';
}

/*
 * Fallback PSR-4 autoloader for ComboStore\ classes. vendor/ is gitignored, so a
 * copy installed from the GitHub zipball (the plugin updater) has no Composer
 * autoloader; without this every class is missing and the updater call fatals.
 */
spl_autoload_register(function ($class) {
    if (strpos($class, 'ComboStore\\') !== 0) return;
    $file = __DIR__ . '/src/' . str_replace('\\', '/', substr($class, strlen('ComboStore\\'))) . '.php';
    if (is_file($file)) require_once $file;
});

/*
 * Parsedown (product, variation and post descriptions in ComboStoreRest) comes
 * from vendor/ when Composer installed it; the GitHub zipball has no vendor/, so
 * the same release (erusev/parsedown 1.7.4, MIT) ships in includes/lib.
 */
spl_autoload_register(function ($class) {
    if ($class !== 'Parsedown') return;
    $file = __DIR__ . '/includes/lib/parsedown/Parsedown.php';
    if (is_file($file)) require_once $file;
});



/*
 * /wp-json/ on Plain permalinks. A fresh WordPress starts on Plain, where only
 * ?rest_route= reaches the REST API and /wp-json/... shows the home page. The
 * dashboard only calls /wp-json/, so nobody could sign in to a new store. This
 * passes the path on as rest_route before core's rest_api_loaded (priority 10).
 * With any other permalink setting core has done it already.
 */
add_action('parse_request', function ($wp) {
    if (get_option('permalink_structure') || !empty($wp->query_vars['rest_route'])) return;

    $path = (string) wp_parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
    $base = rtrim((string) wp_parse_url(home_url(), PHP_URL_PATH), '/') . '/' . rest_get_url_prefix();
    if ($path !== $base && strpos($path, $base . '/') !== 0) return;

    $wp->query_vars['rest_route'] = '/' . trim(rawurldecode(substr($path, strlen($base))), '/');
}, 1);

use ComboStore\Classes\ComboStoreCore;
use ComboStore\Classes\SteadfastCourier;
use ComboStore\Classes\ComboStoreRest;
use ComboStore\Classes\ComboStoreAffiliates;
use ComboStore\Classes\ComboRequestLemonsqueezy;
use ComboStore\Classes\ComboStoreCrons;
use ComboStore\Classes\ComboStoreDatabase;
use ComboStore\Classes\ComboStorePostTypes;
use ComboStore\Classes\GithubPluginUpdater;

// Check if the class exists before using it
if (class_exists('ComboStore\Classes\ComboStoreCore')) {
    new ComboStoreCore();
}
if (class_exists('ComboStore\Classes\ComboStoreDatabase')) {
    new ComboStoreDatabase();
}

if (class_exists('ComboStore\Classes\ComboStoreRest')) {
    new ComboStoreRest();
}

/* Affiliate sales, clicks and payouts routes (combo-store/v2/*affiliate*). */
if (class_exists('ComboStore\Classes\ComboStoreAffiliates')) {
    new ComboStoreAffiliates();
}

/* Rider-only figures and details for the dashboard (combo-store/v2/*rider*). */
if (class_exists('ComboStore\Classes\ComboStoreRiders')) {
    new ComboStore\Classes\ComboStoreRiders();
}

/* Rider sign-ups waiting for approval (combo-store/v2/*rider_application*). */
if (class_exists('ComboStore\Classes\ComboStoreRiderApplications')) {
    new ComboStore\Classes\ComboStoreRiderApplications();
}

/* Users overview: sign-ups, activity, buyers, roles, applications (combo-store/v2/get_users_stats; administrators). */
if (class_exists('ComboStore\Classes\ComboStoreUsersOverview')) {
    new ComboStore\Classes\ComboStoreUsersOverview();
}

/* Blog overview: posts, pipeline, comments, categories, authors, content gaps (combo-store/v2/get_blog_stats; administrators). */
if (class_exists('ComboStore\Classes\ComboStoreBlogOverview')) {
    new ComboStore\Classes\ComboStoreBlogOverview();
}

/* Accounting overview: purchases, expenses and income (combo-store/v2/get_accounting_stats). */
if (class_exists('ComboStore\Classes\ComboStoreAccounting')) {
    new ComboStore\Classes\ComboStoreAccounting();
}

/* Supplier-only figures and details for the dashboard (combo-store/v2/*supplier*). */
if (class_exists('ComboStore\Classes\ComboStoreSuppliers')) {
    new ComboStore\Classes\ComboStoreSuppliers();
}

/* Support-agent figures and details, and ticket assignment (combo-store/v2/*support_agent*, assign_ticket). */
if (class_exists('ComboStore\Classes\ComboStoreSupportAgents')) {
    new ComboStore\Classes\ComboStoreSupportAgents();
}

/* Store-manager figures and details, and order assignment (combo-store/v2/*store_manager*, assign_order). */
if (class_exists('ComboStore\Classes\ComboStoreStoreManagers')) {
    new ComboStore\Classes\ComboStoreStoreManagers();
}

/* Product deals and their waitlists (combo-store/v2/*deal_waitlist*). */
if (class_exists('ComboStore\Classes\ComboStoreDeals')) {
    new ComboStore\Classes\ComboStoreDeals();
}

/* Form Maker submissions and entries (combo-store/v2/submit_form, *form_entr*). */
if (class_exists('ComboStore\Classes\ComboStoreForms')) {
    new ComboStore\Classes\ComboStoreForms();
}

/* Blog post slugs in English letters only, however the post is saved. */
if (class_exists('ComboStore\Classes\ComboStoreEnglishSlugs')) {
    new ComboStore\Classes\ComboStoreEnglishSlugs();
}

/* Storefront AI chat history (combo-store/v2/save_ai_chat, *ai_chat*). */
if (class_exists('ComboStore\Classes\ComboStoreAiChats')) {
    new ComboStore\Classes\ComboStoreAiChats();
}

/* Best-seller / bought-together rankings for the storefront AI chat (get_bestseller_ids, get_bought_together_ids; API key only). */
if (class_exists('ComboStore\Classes\ComboStoreBestSellers')) {
    new ComboStore\Classes\ComboStoreBestSellers();
}

/* Automation: n8n-style workflows - triggers, AI / post / order / contact steps, run queue (combo-store/v2/*automation*). */
if (class_exists('ComboStore\Classes\ComboStoreAutomation')) {
    new ComboStore\Classes\ComboStoreAutomation();
}

/* Shipping classes and their per-method rates (combo-store/v2/*shipping_class*). */
if (class_exists('ComboStore\Classes\ComboStoreShippingClasses')) {
    new ComboStore\Classes\ComboStoreShippingClasses();
}

/* Email and SMS marketing: contacts, lists, campaigns, send queue (combo-store/v2/*mkt*). */
if (class_exists('ComboStore\Classes\ComboStoreMarketing')) {
    new ComboStore\Classes\ComboStoreMarketing();
}

/* Voice: cloud PBX / IVR (Talkify first) - click-to-call, voice campaigns, order confirmation calls (combo-store/v2/*voice*). */
if (class_exists('ComboStore\Classes\ComboStoreVoice')) {
    new ComboStore\Classes\ComboStoreVoice();
}

/* Facebook / Instagram ad campaigns (Meta Marketing API): list with results, turn on/off (combo-store/v2/*fb_ads*, set_fb_campaign_status). */
if (class_exists('ComboStore\Classes\ComboStoreFacebookAds')) {
    new ComboStore\Classes\ComboStoreFacebookAds();
}

/* Messages: one inbox for WhatsApp and Facebook Messenger conversations (combo-store/v2/*inbox*). */
if (class_exists('ComboStore\Classes\ComboStoreInbox')) {
    new ComboStore\Classes\ComboStoreInbox();
}

/* IP -> country for the Fraud Checker's country filter: Cloudflare header, else IPinfo Lite (combo-store/v2/*geoip*). */
if (class_exists('ComboStore\Classes\ComboStoreGeoIp')) {
    new ComboStore\Classes\ComboStoreGeoIp();
}

/* Outgoing mail through the SMTP server picked in Settings > API Keys > SMTP (combo-store/v2/*smtp*). */
if (class_exists('ComboStore\Classes\ComboStoreSmtp')) {
    new ComboStore\Classes\ComboStoreSmtp();
}

/* CORS for the API and, optionally, static images/fonts - replaces the Enable CORS plugin (Settings > API Keys > CORS, wp-admin Settings > ComboStore CORS). */
if (class_exists('ComboStore\Classes\ComboStoreCors')) {
    new ComboStore\Classes\ComboStoreCors();
}

/* Google reCAPTCHA on the storefront's public forms (Settings > API Keys > reCAPTCHA, combo-store/v2/*recaptcha*). */
if (class_exists('ComboStore\Classes\ComboStoreRecaptcha')) {
    new ComboStore\Classes\ComboStoreRecaptcha();
}

/* A password change ends that user's existing sign-ins (JWT and cookie). */
if (class_exists('ComboStore\Classes\ComboStoreTokenRevocation')) {
    new ComboStore\Classes\ComboStoreTokenRevocation();
}

/* ComboStore's own license: public activate/check routes (issuer) and Settings > License (client), combo-store/v2/*license*. */
if (class_exists('ComboStore\Classes\ComboStoreLicenseApi')) {
    new ComboStore\Classes\ComboStoreLicenseApi();
}

/* Settings > Roles & Permissions: refuses a section's staff routes to a role it was taken from. */
if (class_exists('ComboStore\Classes\ComboStoreRolePermissions')) {
    new ComboStore\Classes\ComboStoreRolePermissions();
}

/* An order note when a rider changes a delivery's status (update_delivery_status). */
if (class_exists('ComboStore\Classes\ComboStoreDeliveryNotes')) {
    new ComboStore\Classes\ComboStoreDeliveryNotes();
}

if (class_exists('ComboStore\Classes\ComboRequestLemonsqueezy')) {
    new ComboRequestLemonsqueezy();
}
if (class_exists('ComboStore\Classes\ComboStoreCrons')) {
    new ComboStoreCrons();
}
if (class_exists('ComboStore\Classes\ComboStorePostTypes')) {
    new ComboStorePostTypes();
}
if (class_exists('ComboStore\Classes\SteadfastCourier')) {
    new SteadfastCourier();
}

/* Couriers: each class registers its cstore_send_to_courier_<id> filter. */
foreach (['PathaoCourier', 'RedxCourier', 'Courrierfast', 'CarrybeeCourier', 'PaperflyCourier'] as $combo_store_courier_class) {
    $combo_store_courier_class = 'ComboStore\\Classes\\' . $combo_store_courier_class;
    if (class_exists($combo_store_courier_class)) {
        new $combo_store_courier_class();
    }
}
unset($combo_store_courier_class);


register_activation_hook(__FILE__, 'combo_store_activation');
register_deactivation_hook(__FILE__, 'combo_store_deactivation');


require_once(combo_store_plugin_dir . 'includes/functions.php');
// require_once(combo_store_plugin_dir . 'includes/functions-crons.php');
require_once(combo_store_plugin_dir . 'includes/functions-courier.php');
require_once(combo_store_plugin_dir . 'includes/functions-mails.php');
require_once(combo_store_plugin_dir . 'includes/functions-shortcodes.php');
require_once(combo_store_plugin_dir . 'includes/functions-purchase.php');
require_once(combo_store_plugin_dir . 'includes/functions-roles.php');
require_once(combo_store_plugin_dir . 'includes/functions-comments.php');
require_once(combo_store_plugin_dir . 'includes/functions-email-subscribe.php');
require_once(combo_store_plugin_dir . 'includes/functions-licenses.php');



add_action('init', function () {

    if (!class_exists('ComboStore\Classes\GithubPluginUpdater')) return;

    new GithubPluginUpdater(
        combo_store_plugin_file,
        'pickplugins/combostore-server', // CHANGE THIS
        combo_store_plugin_version,
        '' // optional GitHub token 1
    );
});
// no secret 



function combo_store_activation()
{


    // if (!wp_next_scheduled('cstore_process_scheduled_orders')) {
    //     wp_schedule_event(time(), '10minute', 'cstore_process_scheduled_orders');
    // }

    // if (!wp_next_scheduled('run_check_tasks_status')) {
    //     wp_schedule_event(time(), '10minute', 'run_check_tasks_status');
    // }

    // if (!wp_next_scheduled('run_combo_store_task')) {
    //     wp_schedule_event(time(), '10minute', 'run_combo_store_task');
    // }
    // if (!wp_next_scheduled('run_combo_store_add_daily_credit')) {
    //     wp_schedule_event(time(), 'daily', 'run_combo_store_add_daily_credit');
    // }

    if (!wp_next_scheduled('cstore_process_scheduled_orders')) {
        //wp_schedule_event(time(), 'hourly', 'cstore_process_scheduled_orders');
    }
    // if (!wp_next_scheduled('run_update_product_description')) {
    //     wp_schedule_event(time(), '30minute', 'run_update_product_description');
    // }
    if (!wp_next_scheduled('run_update_blog_description')) {
        wp_schedule_event(time(), '15minute', 'run_update_blog_description');
    }
    // if (!wp_next_scheduled('run_update_blog_slug')) {
    //     wp_schedule_event(time(), '15minute', 'run_update_blog_slug');
    // }

    // if (!wp_next_scheduled('run_total_counts')) {
    //     wp_schedule_event(time(), 'daily', 'run_total_counts');
    // }





    do_action('combo_store_activation');
}



function combo_store_deactivation()
{

    // wp_clear_scheduled_hook('run_check_tasks_status');
    // wp_clear_scheduled_hook('run_combo_store_task');
    // wp_clear_scheduled_hook('run_combo_store_add_daily_credit');
    wp_clear_scheduled_hook('cstore_process_scheduled_orders');
    wp_clear_scheduled_hook('run_update_product_description');
    wp_clear_scheduled_hook('run_update_blog_description');
    wp_clear_scheduled_hook('run_update_blog_slug');


    /*
         * Custom action hook for plugin deactivation.
         * Action hook: combo_store_deactivation
         * */
    do_action('combo_store_deactivation');
}

/* CORS headers for the API now come from ComboStoreCors (Settings > API Keys > CORS). */

add_filter('cron_schedules', 'combo_store_cron_schedules');


function combo_store_cron_schedules($schedules)
{



    $schedules['3minute'] = array(
        'interval'  => 180,
        'display'   => __('3 Minute', 'combostore-server')
    );

    $schedules['5minute'] = array(
        'interval'  => 300,
        'display'   => __('5 Minute', 'combostore-server')
    );

    $schedules['15minute'] = array(
        'interval'  => 900,
        'display'   => __('15 Minute', 'combostore-server')
    );

    $schedules['30minute'] = array(
        'interval'  => 1800,
        'display'   => __('30 Minute', 'combostore-server')
    );





    return $schedules;
}
