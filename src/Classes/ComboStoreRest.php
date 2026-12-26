<?php

namespace ComboStore\Classes;

if (!defined('ABSPATH')) exit();

use WP_Error;
use WP_REST_Request;
use WP_User_Query;
use Exception;
use WP_User;
use stdClass;
use WP_Query;
use Parsedown;
use DateTime;
use WP_Comment_Query;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;

use ComboStore\Classes\ComboStoreExport;
use ComboStore\Classes\ComboStoreOrders;
use ComboStore\Classes\ComboStoreRegister;
use ComboStore\Classes\ComboStoreStats;
use ComboStore\Classes\ComboStoreLove;
use ComboStore\Classes\ComboStoreViews;
use ComboStore\Classes\ComboStoreObjectMeta;
use ComboStore\Classes\ComboStoreSubscriptionsToCall;
use ComboStore\Classes\ComboStoreProduct;
use ComboStore\Classes\ComboStoreDeliveries;
use ComboStore\Classes\ComboStoreSubscriptions;
use ComboStore\Classes\ComboStoreLicenses;
use ComboStore\Classes\ComboStoreDownloads;
use ComboStore\Classes\ComboStoreExpenses;
use ComboStore\Classes\ComboStoreTemplateParts;
use ComboStore\Classes\RedxCourier;
use ComboStore\Classes\ComboStorePages;
use ComboStore\Classes\ComboStoreShipping;
use ComboStore\Classes\ComboStoreSMS;
use ComboStore\Classes\ComboStoreStocks;
use ComboStore\Classes\ComboStorePayPal;


class ComboStoreRest
{
    function __construct()
    {
        add_action('rest_api_init', array($this, 'register_routes'));
    }


    public function register_routes()
    {

        register_rest_route(
            'combo-store/v2',
            '/combo_store_connection',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'combo_store_connection'),
                'permission_callback' => '__return_true',
            )
        );

        register_rest_route(
            'combo-store/v2',
            '/send_sms',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'send_sms'),
                'permission_callback' => '__return_true',
            )
        );


        register_rest_route(
            'combo-store/v2',
            '/send_login_otp',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'send_login_otp'),
                'permission_callback' => '__return_true',
            )
        );
        register_rest_route(
            'combo-store/v2',
            '/verify_login_otp',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'verify_login_otp'),
                'permission_callback' => '__return_true',
            )
        );










        register_rest_route(
            'combo-store/v2',
            '/search_purchase_items',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'search_purchase_items'),
                'permission_callback' => '__return_true',
            )
        );




        register_rest_route(
            'combo-store/v2',
            '/search_expense_items',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'search_expense_items'),
                'permission_callback' => '__return_true',
            )
        );



        register_rest_route(
            'combo-store/v2',
            '/get_top_object_from_orders',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'get_top_object_from_orders'),
                'permission_callback' => '__return_true',
            )
        );
        /* Dashboard "Today's Orders": the day's orders, totals and statuses. */
        register_rest_route(
            'combo-store/v2',
            '/get_today_orders',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'get_today_orders'),
                'permission_callback' => '__return_true',
            )
        );
        /* Dashboard "Top Locations": orders by billing country / city. */
        register_rest_route(
            'combo-store/v2',
            '/get_top_locations',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'get_top_locations'),
                'permission_callback' => '__return_true',
            )
        );
        /* Dashboard "Top Referrers": orders by meta.referrer (source / medium / campaign / website). */
        register_rest_route(
            'combo-store/v2',
            '/get_top_referrers',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'get_top_referrers'),
                'permission_callback' => '__return_true',
            )
        );
        register_rest_route(
            'combo-store/v2',
            '/get_top_customers',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'get_top_customers'),
                'permission_callback' => '__return_true',
            )
        );


        register_rest_route(
            'combo-store/v2',
            '/get_pages',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'get_pages'),
                'permission_callback' => '__return_true',
            )
        );
        register_rest_route(
            'combo-store/v2',
            '/create_page',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'create_page'),
                'permission_callback' => '__return_true',
            )
        );



        register_rest_route(
            'combo-store/v2',
            '/get_redx_areas',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'get_redx_areas'),
                'permission_callback' => '__return_true',
            )
        );
        register_rest_route(
            'combo-store/v2',
            '/get_top_selling_products',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'get_top_selling_products'),
                'permission_callback' => '__return_true',
            )
        );






        register_rest_route(
            'combo-store/v2',
            '/handle_external_login',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'handle_external_login'),
                'permission_callback' => '__return_true',
            )
        );
        register_rest_route(
            'combo-store/v2',
            '/send_to_courier',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'send_to_courier'),
                'permission_callback' => '__return_true',
            )
        );


        register_rest_route(
            'combo-store/v2',
            '/check_customer_phone_fraud',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'check_customer_phone_fraud'),
                'permission_callback' => '__return_true',
            )
        );

        register_rest_route(
            'combo-store/v2',
            '/check_order_phone_fraud',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'check_order_phone_fraud'),
                'permission_callback' => '__return_true',
            )
        );

        register_rest_route(
            'combo-store/v2',
            '/check_mobile_fraud',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'check_mobile_fraud'),
                'permission_callback' => '__return_true',
            )
        );

        register_rest_route(
            'combo-store/v2',
            '/get_settings',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'get_settings'),
                'permission_callback' => '__return_true',
            )
        );
        register_rest_route(
            'combo-store/v2',
            '/couriers_webhook',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'couriers_webhook'),
                'permission_callback' => '__return_true',
            )
        );


        register_rest_route(
            'combo-store/v2',
            '/get_settings_public',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'get_settings_public'),
                // 'permission_callback' => '__return_true',
                'permission_callback' => function ($request) {

                    // $api_key = $request->get_header('X-API-KEY');
                    $api_key = $request->get_header('x-api-key');



                    if (!$api_key) {
                        return new WP_Error(
                            'no_api_key',
                            'API key missing',
                            ['status' => 401]
                        );
                    }

                    $settings = get_option('combo_store_settings');


                    $apiKeys = $settings['apiKeys'] ?? [];
                    $apiToken = $apiKeys['apiToken']['key'] ?? '';




                    if (!hash_equals($apiToken, $api_key)) {
                        return new WP_Error(
                            'invalid_api_key',
                            'Invalid API key',
                            ['status' => 403]
                        );
                    }

                    return true;
                },
            )
        );

        register_rest_route(
            'combo-store/v2',
            '/update_order_status',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'update_order_status'),
                // 'permission_callback' => '__return_true',
                'permission_callback' => function ($request) {

                    $api_key = $request->get_header('x-api-key');



                    if (!$api_key) {
                        return new WP_Error(
                            'no_api_key',
                            'API key missing',
                            ['status' => 401]
                        );
                    }

                    $settings = get_option('combo_store_settings');


                    $apiKeys = $settings['apiKeys'] ?? [];
                    $apiToken = $apiKeys['apiToken']['key'] ?? [];



                    if (!hash_equals($apiToken, $api_key)) {
                        return new WP_Error(
                            'invalid_api_key',
                            'Invalid API key',
                            ['status' => 403]
                        );
                    }

                    return true;
                },
            )
        );











        register_rest_route(
            'combo-store/v2',
            '/update_settings',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'update_settings'),
                'permission_callback' => '__return_true',
            )
        );
        register_rest_route(
            'combo-store/v2',
            '/active_header',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'active_header'),
                'permission_callback' => '__return_true',
            )
        );
        register_rest_route(
            'combo-store/v2',
            '/active_footer',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'active_footer'),
                'permission_callback' => '__return_true',
            )
        );
        register_rest_route(
            'combo-store/v2',
            '/active_template',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'active_template'),
                'permission_callback' => '__return_true',
            )
        );











        register_rest_route(
            'combo-store/v2',
            '/set_thumbnail_from_url',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'set_thumbnail_from_url'),
                'permission_callback' => '__return_true',
            )
        );
        register_rest_route(
            'combo-store/v2',
            '/add_activity',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'add_activity'),
                'permission_callback' => '__return_true',
            )
        );

        register_rest_route(
            'combo-store/v2',
            '/create_subscribe_to_call',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'create_subscribe_to_call'),
                'permission_callback' => '__return_true',
            )
        );
        register_rest_route(
            'combo-store/v2',
            '/start_delivery',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'start_delivery'),
                'permission_callback' => '__return_true',
            )
        );
        register_rest_route(
            'combo-store/v2',
            '/start_subscription',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'start_subscription'),
                'permission_callback' => '__return_true',
            )
        );



        register_rest_route(
            'combo-store/v2',
            '/add_tracking',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'add_tracking'),
                'permission_callback' => '__return_true',
            )
        );



        register_rest_route(
            'combo-store/v2',
            '/check_subscribe_to_call',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'check_subscribe_to_call'),
                'permission_callback' => '__return_true',
            )
        );
        register_rest_route(
            'combo-store/v2',
            '/get_subscribe_to_calls',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'get_subscribe_to_calls'),
                'permission_callback' => '__return_true',
            )
        );



        register_rest_route(
            'combo-store/v2',
            '/bulk_submit_product',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'bulk_submit_product'),
                'permission_callback' => '__return_true',
            )
        );

        register_rest_route(
            'combo-store/v2',
            '/bulk_submit_users',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'bulk_submit_users'),
                'permission_callback' => '__return_true',
            )
        );



        register_rest_route(
            'combo-store/v2',
            '/bulk_submit_blog',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'bulk_submit_blog'),
                'permission_callback' => '__return_true',
            )
        );


        register_rest_route(
            'combo-store/v2',
            '/get_post',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'get_post'),
                'permission_callback' => '__return_true',
            )
        );
        register_rest_route(
            'combo-store/v2',
            '/get_page',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'get_page'),
                'permission_callback' => '__return_true',
            )
        );


        register_rest_route(
            'combo-store/v2',
            '/get_posts',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'get_posts'),
                'permission_callback' => '__return_true',
            )
        );
        register_rest_route(
            'combo-store/v2',
            '/get_price_range',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'get_price_range'),
                'permission_callback' => '__return_true',
            )
        );
        register_rest_route(
            'combo-store/v2',
            '/request_for_stock',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'request_for_stock'),
                'permission_callback' => '__return_true',
            )
        );
        register_rest_route(
            'combo-store/v2',
            '/post_vote',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'post_vote'),
                'permission_callback' => '__return_true',
            )
        );
        register_rest_route(
            'combo-store/v2',
            '/steadfast_create_order',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'steadfast_create_order'),
                'permission_callback' => '__return_true',
            )
        );


        register_rest_route(
            'combo-store/v2',
            '/post_loved',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'post_loved'),
                'permission_callback' => '__return_true',
            )
        );


        register_rest_route(
            'combo-store/v2',
            '/post_view',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'post_view'),
                'permission_callback' => '__return_true',
            )
        );

        register_rest_route(
            'combo-store/v2',
            '/get_tickets',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'get_tickets'),
                'permission_callback' => '__return_true',
            )
        );


        register_rest_route(
            'combo-store/v2',
            '/submit_ticket',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'submit_ticket'),
                'permission_callback' => '__return_true',
            )
        );


        register_rest_route(
            'combo-store/v2',
            '/add_ticket',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'add_ticket'),
                'permission_callback' => '__return_true',
            )
        );

        register_rest_route(
            'combo-store/v2',
            '/delete_tickets',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'delete_tickets'),
                'permission_callback' => '__return_true',
            )
        );
        register_rest_route(
            'combo-store/v2',
            '/delete_page',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'delete_page'),
                'permission_callback' => '__return_true',
            )
        );
        register_rest_route(
            'combo-store/v2',
            '/duplicate_page',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'duplicate_page'),
                'permission_callback' => '__return_true',
            )
        );



        register_rest_route(
            'combo-store/v2',
            '/update_page',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'update_page'),
                'permission_callback' => '__return_true',
            )
        );
        register_rest_route(
            'combo-store/v2',
            '/get_post_type_objects',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'get_post_type_objects'),
                'permission_callback' => '__return_true',
            )
        );
        register_rest_route(
            'combo-store/v2',
            '/get_post_types',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'get_post_types'),
                'permission_callback' => '__return_true',
            )
        );



        register_rest_route(
            'combo-store/v2',
            '/get_ticket',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'get_ticket'),
                'permission_callback' => '__return_true',
            )
        );

        register_rest_route(
            'combo-store/v2',
            '/update_ticket',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'update_ticket'),
                'permission_callback' => '__return_true',
            )
        );



        register_rest_route(
            'combo-store/v2',
            '/get_comments',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'get_comments'),
                'permission_callback' => '__return_true',
            )
        );



        register_rest_route(
            'combo-store/v2',
            '/moderate_comments',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'moderate_comments'),
                'permission_callback' => '__return_true',
            )
        );
        register_rest_route(
            'combo-store/v2',
            '/get_review_summary',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'get_review_summary'),
                'permission_callback' => '__return_true',
            )
        );

        register_rest_route(
            'combo-store/v2',
            '/get_order_notes',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'get_order_notes'),
                'permission_callback' => '__return_true',
            )
        );
        register_rest_route(
            'combo-store/v2',
            '/delete_order_note',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'delete_order_note'),
                'permission_callback' => '__return_true',
            )
        );



        register_rest_route(
            'combo-store/v2',
            '/get_users',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'get_users'),
                'permission_callback' => '__return_true',
            )
        );

        register_rest_route(
            'combo-store/v2',
            '/submit_comment',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'submit_comment'),
                'permission_callback' => '__return_true',
            )
        );


        register_rest_route(
            'combo-store/v2',
            '/add_order_note',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'add_order_note'),
                'permission_callback' => '__return_true',
            )
        );




        register_rest_route(
            'combo-store/v2',
            '/get_user',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'get_user'),
                'permission_callback' => '__return_true',
            )
        );
        register_rest_route(
            'combo-store/v2',
            '/get_user_data',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'get_user_data'),
                'permission_callback' => '__return_true',
            )
        );


        register_rest_route(
            'combo-store/v2',
            '/get_chart_data',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'get_chart_data'),
                'permission_callback' => '__return_true',
            )
        );


        register_rest_route(
            'combo-store/v2',
            '/get_stats_purchases',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'get_stats_purchases'),
                'permission_callback' => '__return_true',
            )
        );
        register_rest_route(
            'combo-store/v2',
            '/get_stats_expenses',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'get_stats_expenses'),
                'permission_callback' => '__return_true',
            )
        );
        register_rest_route(
            'combo-store/v2',
            '/get_stats_all',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'get_stats_all'),
                'permission_callback' => '__return_true',
            )
        );









        register_rest_route(
            'combo-store/v2',
            '/get_store_total_overviews',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'get_store_total_overviews'),
                'permission_callback' => '__return_true',
            )
        );



        register_rest_route(
            'combo-store/v2',
            '/get_orders_stats',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'get_orders_stats'),
                'permission_callback' => '__return_true',
            )
        );



        register_rest_route(
            'combo-store/v2',
            '/delete_orders',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'delete_orders'),
                'permission_callback' => '__return_true',
            )
        );

        register_rest_route(
            'combo-store/v2',
            '/delete_shipping_zones',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'delete_shipping_zones'),
                'permission_callback' => '__return_true',
            )
        );





        register_rest_route(
            'combo-store/v2',
            '/duplicate_order',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'duplicate_order'),
                'permission_callback' => '__return_true',
            )
        );


        register_rest_route(
            'combo-store/v2',
            '/delete_expenses',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'delete_expenses'),
                'permission_callback' => '__return_true',
            )
        );
        register_rest_route(
            'combo-store/v2',
            '/delete_template_parts',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'delete_template_parts'),
                'permission_callback' => '__return_true',
            )
        );
        register_rest_route(
            'combo-store/v2',
            '/delete_template',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'delete_template'),
                'permission_callback' => '__return_true',
            )
        );


        register_rest_route(
            'combo-store/v2',
            '/delete_purchases',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'delete_purchases'),
                'permission_callback' => '__return_true',
            )
        );








        register_rest_route(
            'combo-store/v2',
            '/duplicate_product',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'duplicate_product'),
                'permission_callback' => '__return_true',
            )
        );
        register_rest_route(
            'combo-store/v2',
            '/duplicate_media',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'duplicate_media'),
                'permission_callback' => '__return_true',
            )
        );


        register_rest_route(
            'combo-store/v2',
            '/delete_products',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'delete_products'),
                'permission_callback' => '__return_true',
            )
        );
        register_rest_route(
            'combo-store/v2',
            '/delete_medias',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'delete_medias'),
                'permission_callback' => '__return_true',
            )
        );


        register_rest_route(
            'combo-store/v2',
            '/delete_users',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'delete_users'),
                'permission_callback' => '__return_true',
            )
        );


        register_rest_route(
            'combo-store/v2',
            '/update_product_bulk',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'update_product_bulk'),
                'permission_callback' => '__return_true',
            )
        );


        register_rest_route(
            'combo-store/v2',
            '/get_medias',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'get_medias'),
                'permission_callback' => '__return_true',
            )
        );
        register_rest_route(
            'combo-store/v2',
            '/get_media',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'get_media'),
                'permission_callback' => '__return_true',
            )
        );
        register_rest_route(
            'combo-store/v2',
            '/update_media',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'update_media'),
                'permission_callback' => '__return_true',
            )
        );
        register_rest_route(
            'combo-store/v2',
            '/save_media_edit',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'save_media_edit'),
                'permission_callback' => '__return_true',
            )
        );
        register_rest_route(
            'combo-store/v2',
            '/media_preview',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'media_preview'),
                'permission_callback' => '__return_true',
            )
        );
        register_rest_route(
            'combo-store/v2',
            '/run_subscription_renewals',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'run_subscription_renewals'),
                'permission_callback' => '__return_true',
            )
        );
        register_rest_route(
            'combo-store/v2',
            '/get_order_downloads',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'get_order_downloads'),
                'permission_callback' => '__return_true',
            )
        );
        /* Opened as a plain link, so it is authorised by its signature, not a token. */
        register_rest_route(
            'combo-store/v2',
            '/download_file',
            array(
                'methods'  => 'GET',
                'callback' => array($this, 'download_file'),
                'permission_callback' => '__return_true',
            )
        );
        register_rest_route(
            'combo-store/v2',
            '/get_total_counts',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'get_total_counts'),
                'permission_callback' => '__return_true',
            )
        );



        register_rest_route(
            'combo-store/v2',
            '/get_brands_by_terms',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'get_brands_by_terms'),
                'permission_callback' => '__return_true',
            )
        );
        register_rest_route(
            'combo-store/v2',
            '/get_terms',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'get_terms'),
                'permission_callback' => '__return_true',
            )
        );
        register_rest_route(
            'combo-store/v2',
            '/add_term',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'add_term'),
                'permission_callback' => '__return_true',
            )
        );
        register_rest_route(
            'combo-store/v2',
            '/delete_terms',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'delete_terms'),
                'permission_callback' => '__return_true',
            )
        );


        register_rest_route(
            'combo-store/v2',
            '/get_term',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'get_term'),
                'permission_callback' => '__return_true',
            )
        );
        register_rest_route(
            'combo-store/v2',
            '/update_term',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'update_term'),
                'permission_callback' => '__return_true',
            )
        );




        register_rest_route(
            'combo-store/v2',
            '/get_products',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'get_products'),
                'permission_callback' => '__return_true',
            )
        );

        register_rest_route(
            'combo-store/v2',
            '/query_products_stocks',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'query_products_stocks'),
                'permission_callback' => '__return_true',
            )
        );



        register_rest_route(
            'combo-store/v2',
            '/get_low_stock_products',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'get_low_stock_products'),
                'permission_callback' => '__return_true',
            )
        );




        register_rest_route(
            'combo-store/v2',
            '/get_product_feed',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'get_product_feed'),
                'permission_callback' => '__return_true',
            )
        );
        register_rest_route(
            'combo-store/v2',
            '/get_product',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'get_product'),
                'permission_callback' => '__return_true',
            )
        );
        register_rest_route(
            'combo-store/v2',
            '/delete_deliveries',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'delete_deliveries'),
                'permission_callback' => '__return_true',
            )
        );
        register_rest_route(
            'combo-store/v2',
            '/delete_trackings',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'delete_trackings'),
                'permission_callback' => '__return_true',
            )
        );


        register_rest_route(
            'combo-store/v2',
            '/add_product',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'add_product'),
                'permission_callback' => '__return_true',
            )
        );

        register_rest_route(
            'combo-store/v2',
            '/get_wishlists',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'get_wishlists'),
                'permission_callback' => '__return_true',
            )
        );
        register_rest_route(
            'combo-store/v2',
            '/get_wishlist',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'get_wishlist'),
                'permission_callback' => '__return_true',
            )
        );
        register_rest_route(
            'combo-store/v2',
            '/delete_wishlists',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'delete_wishlists'),
                'permission_callback' => '__return_true',
            )
        );


        register_rest_route(
            'combo-store/v2',
            '/add_wishlist',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'add_wishlist'),
                'permission_callback' => '__return_true',
            )
        );
        register_rest_route(
            'combo-store/v2',
            '/get_coupons',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'get_coupons'),
                'permission_callback' => '__return_true',
            )
        );

        register_rest_route(
            'combo-store/v2',
            '/get_coupon',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'get_coupon'),
                'permission_callback' => '__return_true',
            )
        );
        register_rest_route(
            'combo-store/v2',
            '/get_coupon_details',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'get_coupon_details'),
                'permission_callback' => '__return_true',
            )
        );



        register_rest_route(
            'combo-store/v2',
            '/add_coupon',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'add_coupon'),
                'permission_callback' => '__return_true',
            )
        );
        register_rest_route(
            'combo-store/v2',
            '/update_coupon',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'update_coupon'),
                'permission_callback' => '__return_true',
            )
        );
        register_rest_route(
            'combo-store/v2',
            '/update_delivery',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'update_delivery'),
                'permission_callback' => '__return_true',
            )
        );
        /* A delivery's status alone: what a rider may change on their own delivery. */
        register_rest_route(
            'combo-store/v2',
            '/update_delivery_status',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'update_delivery_status'),
                'permission_callback' => '__return_true',
            )
        );



        register_rest_route(
            'combo-store/v2',
            '/update_product',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'update_product'),
                'permission_callback' => '__return_true',
            )
        );
        register_rest_route(
            'combo-store/v2',
            '/update_post',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'update_post'),
                'permission_callback' => '__return_true',
            )
        );




        register_rest_route(
            'combo-store/v2',
            '/get_activities',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'get_activities'),
                'permission_callback' => '__return_true',
            )
        );


        register_rest_route(
            'combo-store/v2',
            '/get_orders',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'get_orders'),
                'permission_callback' => '__return_true',
            )
        );
        register_rest_route(
            'combo-store/v2',
            '/get_shipping_zones',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'get_shipping_zones'),
                'permission_callback' => '__return_true',
            )
        );
        register_rest_route(
            'combo-store/v2',
            '/get_shipping_methods',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'get_shipping_methods'),
                'permission_callback' => '__return_true',
            )
        );
        register_rest_route(
            'combo-store/v2',
            '/find_shipping_methods',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'find_shipping_methods'),
                'permission_callback' => '__return_true',
            )
        );







        register_rest_route(
            'combo-store/v2',
            '/get_stocks_histories',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'get_stocks_histories'),
                'permission_callback' => '__return_true',
            )
        );

        register_rest_route(
            'combo-store/v2',
            '/adjust_stock',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'adjust_stock'),
                'permission_callback' => '__return_true',
            )
        );
        register_rest_route(
            'combo-store/v2',
            '/get_expenses',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'get_expenses'),
                'permission_callback' => '__return_true',
            )
        );
        register_rest_route(
            'combo-store/v2',
            '/get_template_parts',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'get_template_parts'),
                'permission_callback' => '__return_true',
            )
        );
        register_rest_route(
            'combo-store/v2',
            '/get_templates',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'get_templates'),
                'permission_callback' => '__return_true',
            )
        );







        register_rest_route(
            'combo-store/v2',
            '/get_purchases',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'get_purchases'),
                'permission_callback' => '__return_true',
            )
        );
        register_rest_route(
            'combo-store/v2',
            '/get_purchase',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'get_purchase'),
                'permission_callback' => '__return_true',
            )
        );








        register_rest_route(
            'combo-store/v2',
            '/get_expense',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'get_expense'),
                'permission_callback' => '__return_true',
            )
        );


        register_rest_route(
            'combo-store/v2',
            '/get_template_part',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'get_template_part'),
                'permission_callback' => '__return_true',
            )
        );
        register_rest_route(
            'combo-store/v2',
            '/get_template',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'get_template'),
                'permission_callback' => '__return_true',
            )
        );
        register_rest_route(
            'combo-store/v2',
            '/get_active_template',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'get_active_template'),
                'permission_callback' => '__return_true',
            )
        );
        /* The active site template's settings (fonts, colors) only - the storefront reads it on every page, so it must stay small. */
        register_rest_route(
            'combo-store/v2',
            '/get_template_settings',
            array(
                'methods'  => array('GET', 'POST'),
                'callback' => array($this, 'get_template_settings'),
                'permission_callback' => '__return_true',
            )
        );
        register_rest_route(
            'combo-store/v2',
            '/get_page_template',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'get_page_template'),
                'permission_callback' => '__return_true',
            )
        );



        register_rest_route(
            'combo-store/v2',
            '/get_order',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'get_order'),
                'permission_callback' => '__return_true',
            )
        );
        register_rest_route(
            'combo-store/v2',
            '/get_shipping_zone',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'get_shipping_zone'),
                'permission_callback' => '__return_true',
            )
        );
        register_rest_route(
            'combo-store/v2',
            '/get_shipping_method',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'get_shipping_method'),
                'permission_callback' => '__return_true',
            )
        );





        /*
            The storefront's payment gateways (lib/*-server.js: Stripe, Paddle,
            EPS, aamarPay, bKash, Nagad) record a verified payment here,
            server to server with the store's API key. update_order needs a
            staff login, which a gateway callback or webhook does not have.
        */
        register_rest_route(
            'combo-store/v2',
            '/record_gateway_payment',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'record_gateway_payment'),
                'permission_callback' => array($this, 'api_key_permission'),
            )
        );
        /* What the checkout asks for, for the storefront server's AI chat orders (lib/chatbotOrder.js). */
        register_rest_route(
            'combo-store/v2',
            '/get_checkout_rules',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'get_checkout_rules'),
                'permission_callback' => array($this, 'api_key_permission'),
            )
        );
        register_rest_route(
            'combo-store/v2',
            '/get_order_by_hash',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'get_order_by_hash'),
                'permission_callback' => '__return_true',
            )
        );

        /* The storefront's Order Tracking element. Public; see track_order(). */
        register_rest_route(
            'combo-store/v2',
            '/track_order',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'track_order'),
                'permission_callback' => '__return_true',
            )
        );



        register_rest_route(
            'combo-store/v2',
            '/get_trackings',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'get_trackings'),
                'permission_callback' => '__return_true',
            )
        );



        register_rest_route(
            'combo-store/v2',
            '/get_deliveries',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'get_deliveries'),
                'permission_callback' => '__return_true',
            )
        );

        register_rest_route(
            'combo-store/v2',
            '/get_delivery',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'get_delivery'),
                'permission_callback' => '__return_true',
            )
        );



        register_rest_route(
            'combo-store/v2',
            '/create_order',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'create_order'),
                'permission_callback' => '__return_true',
            )
        );


        /*
            PayPal. The three storefront routes are open the way create_order
            is - checkout runs for guests - and they are safe to be, because
            none of them takes an amount: paypal_create_order derives it from
            the order row, and paypal_capture_order learns which order a
            payment belongs to from PayPal rather than from the caller. The
            order hash is the only handle a buyer holds, as with
            get_order_by_hash.

            The settings routes are admin work and need the dashboard's JWT.
            The webhook authenticates itself by signature - PayPal has no token
            to send - so it must stay open.
        */
        register_rest_route(
            'combo-store/v2',
            '/paypal_config',
            array(
                'methods'  => array('GET', 'POST'),
                'callback' => array($this, 'paypal_config'),
                'permission_callback' => '__return_true',
            )
        );
        register_rest_route(
            'combo-store/v2',
            '/paypal_create_order',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'paypal_create_order'),
                'permission_callback' => '__return_true',
            )
        );
        register_rest_route(
            'combo-store/v2',
            '/paypal_capture_order',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'paypal_capture_order'),
                'permission_callback' => '__return_true',
            )
        );
        register_rest_route(
            'combo-store/v2',
            '/paypal_webhook',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'paypal_webhook'),
                'permission_callback' => '__return_true',
            )
        );
        register_rest_route(
            'combo-store/v2',
            '/paypal_get_settings',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'paypal_get_settings'),
                'permission_callback' => '__return_true',
            )
        );
        register_rest_route(
            'combo-store/v2',
            '/paypal_update_settings',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'paypal_update_settings'),
                'permission_callback' => '__return_true',
            )
        );
        register_rest_route(
            'combo-store/v2',
            '/paypal_test_connection',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'paypal_test_connection'),
                'permission_callback' => '__return_true',
            )
        );
        register_rest_route(
            'combo-store/v2',
            '/paypal_refund',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'paypal_refund'),
                'permission_callback' => '__return_true',
            )
        );


        register_rest_route(
            'combo-store/v2',
            '/create_shipping_zone',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'create_shipping_zone'),
                'permission_callback' => '__return_true',
            )
        );
        register_rest_route(
            'combo-store/v2',
            '/create_shipping_method',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'create_shipping_method'),
                'permission_callback' => '__return_true',
            )
        );




        register_rest_route(
            'combo-store/v2',
            '/create_expense',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'create_expense'),
                'permission_callback' => '__return_true',
            )
        );
        register_rest_route(
            'combo-store/v2',
            '/create_template_part',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'create_template_part'),
                'permission_callback' => '__return_true',
            )
        );
        register_rest_route(
            'combo-store/v2',
            '/create_template',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'create_template'),
                'permission_callback' => '__return_true',
            )
        );



        register_rest_route(
            'combo-store/v2',
            '/create_purchase',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'create_purchase'),
                'permission_callback' => '__return_true',
            )
        );








        register_rest_route(
            'combo-store/v2',
            '/create_subscriptions',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'create_subscriptions'),
                'permission_callback' => '__return_true',
            )
        );


        register_rest_route(
            'combo-store/v2',
            '/update_subscription',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'update_subscription'),
                'permission_callback' => '__return_true',
            )
        );


        register_rest_route(
            'combo-store/v2',
            '/update_order',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'update_order'),
                'permission_callback' => '__return_true',
            )
        );
        register_rest_route(
            'combo-store/v2',
            '/update_shipping_zone',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'update_shipping_zone'),
                'permission_callback' => '__return_true',
            )
        );
        register_rest_route(
            'combo-store/v2',
            '/update_shipping_method',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'update_shipping_method'),
                'permission_callback' => '__return_true',
            )
        );



        register_rest_route(
            'combo-store/v2',
            '/bulk_update_orders',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'bulk_update_orders'),
                'permission_callback' => '__return_true',
            )
        );





        register_rest_route(
            'combo-store/v2',
            '/update_purchase',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'update_purchase'),
                'permission_callback' => '__return_true',
            )
        );
        register_rest_route(
            'combo-store/v2',
            '/update_expense',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'update_expense'),
                'permission_callback' => '__return_true',
            )
        );
        register_rest_route(
            'combo-store/v2',
            '/update_template_part',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'update_template_part'),
                'permission_callback' => '__return_true',
            )
        );
        /* The builder's Template Settings save here; the route was never registered, so those saves always failed. */
        register_rest_route(
            'combo-store/v2',
            '/update_template',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'update_template'),
                'permission_callback' => '__return_true',
            )
        );




        register_rest_route(
            'combo-store/v2',
            '/update_order_items',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'update_order_items'),
                'permission_callback' => '__return_true',
            )
        );







        register_rest_route(
            'combo-store/v2',
            '/get_subscriptions',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'get_subscriptions'),
                'permission_callback' => '__return_true',
            )
        );
        register_rest_route(
            'combo-store/v2',
            '/delete_subscriptions',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'delete_subscriptions'),
                'permission_callback' => '__return_true',
            )
        );
        register_rest_route(
            'combo-store/v2',
            '/delete_activities',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'delete_activities'),
                'permission_callback' => '__return_true',
            )
        );









        register_rest_route(
            'combo-store/v2',
            '/delete_subscriptions_to_call',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'delete_subscriptions_to_call'),
                'permission_callback' => '__return_true',
            )
        );


        register_rest_route(
            'combo-store/v2',
            '/get_subscription',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'get_subscription'),
                'permission_callback' => '__return_true',
            )
        );


        register_rest_route(
            'combo-store/v2',
            '/get_licenses',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'get_licenses'),
                'permission_callback' => '__return_true',
            )
        );

        register_rest_route(
            'combo-store/v2',
            '/get_license',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'get_license'),
                'permission_callback' => '__return_true',
            )
        );

        register_rest_route(
            'combo-store/v2',
            '/create_license',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'create_license'),
                'permission_callback' => '__return_true',
            )
        );

        register_rest_route(
            'combo-store/v2',
            '/update_license',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'update_license'),
                'permission_callback' => '__return_true',
            )
        );

        register_rest_route(
            'combo-store/v2',
            '/delete_licenses',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'delete_licenses'),
                'permission_callback' => '__return_true',
            )
        );


        // ### Combo Payments

        register_rest_route(
            'combo-store/v2',
            '/valilast_dateken',
            array(
                'methods'  => 'GET',
                'callback' => array($this, 'valilast_dateken'),
                'permission_callback' => '__return_true',
            )
        );
        register_rest_route(
            'combo-store/v2',
            '/update_user_profile',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'update_user_profile'),
                'permission_callback' => '__return_true',
            )
        );

        register_rest_route(
            'combo-store/v2',
            '/update_user_password',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'update_user_password'),
                'permission_callback' => '__return_true',
            )
        );



        register_rest_route(
            'combo-store/v2',
            '/get_user_profile',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'get_user_profile'),
                'permission_callback' => '__return_true',
            )
        );
        register_rest_route(
            'combo-store/v2',
            '/get_customer',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'get_customer'),
                'permission_callback' => '__return_true',
            )
        );




        register_rest_route(
            'combo-store/v2',
            '/upload_media',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'upload_media'),
                'permission_callback' => '__return_true',
            )
        );



        register_rest_route(
            'combo-store/v2',
            '/get_rider',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'get_rider'),
                'permission_callback' => '__return_true',
            )
        );
        register_rest_route(
            'combo-store/v2',
            '/register_user',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'register_user'),
                'permission_callback' => '__return_true',
            )
        );






        register_rest_route(
            'combo-store/v2',
            '/email_export',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'email_export'),
                'permission_callback' => '__return_true',
            )
        );
        register_rest_route(
            'combo-store/v2',
            '/add_source_links',
            array(
                'methods'  => 'POST',
                'callback' => array($this, 'add_source_links'),
                'permission_callback' => '__return_true',
            )
        );
    }


    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function bulk_submit_product($request)
    {

        function is_json($string)
        {
            if (!is_string($string)) {
                return false;
            }

            json_decode($string);
            return (json_last_error() === JSON_ERROR_NONE);
        }



        /**
         * Download an image from URL and set it as featured image for a post.
         *
         * @param int    $post_id   Post ID.
         * @param string $image_url Image URL.
         * @return int|WP_Error Attachment ID on success, WP_Error on failure.
         */
        function set_featured_image_from_url($post_id, $image_url)
        {
            if (empty($post_id) || empty($image_url)) {
                return new WP_Error('missing_data', 'Post ID or Image URL is missing.');
            }

            // Load required files
            if (! function_exists('download_url')) {
                require_once ABSPATH . 'wp-admin/includes/file.php';
            }
            require_once ABSPATH . 'wp-admin/includes/media.php';
            require_once ABSPATH . 'wp-admin/includes/image.php';

            // Download file to temp location
            $tmp = download_url($image_url);
            if (is_wp_error($tmp)) {
                return $tmp;
            }

            // 👇 Build your custom slug here (using post title as example)
            $post_title = get_the_title($post_id);
            $slug       = string_to_file_slug($post_title);

            // Try to preserve extension
            $path_info = pathinfo(parse_url($image_url, PHP_URL_PATH));
            $ext       = isset($path_info['extension']) ? '.' . strtolower($path_info['extension']) : '.jpg';

            // Final custom filename
            $file_name = $slug . $ext;

            $file = array(
                'name'     => sanitize_file_name($file_name), // <– here is your slug
                'tmp_name' => $tmp,
            );

            // Detect mime type
            $filetype = wp_check_filetype($file['name']);
            if (! empty($filetype['type'])) {
                $file['type'] = $filetype['type'];
            } else {
                if (function_exists('finfo_open')) {
                    $finfo = finfo_open(FILEINFO_MIME_TYPE);
                    if ($finfo) {
                        $mime = finfo_file($finfo, $tmp);
                        finfo_close($finfo);
                        if ($mime) {
                            $file['type'] = $mime;
                        }
                    }
                }
            }

            // Upload to media library
            $attachment_id = media_handle_sideload($file, $post_id);

            // Cleanup temp file on error
            if (is_wp_error($attachment_id)) {
                @unlink($tmp);
                return $attachment_id;
            }

            // Set as featured image
            set_post_thumbnail($post_id, $attachment_id);

            return $attachment_id;
        }
        // $token = $request->get_header('Authorization');



        // if (!$token) {
        //     return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        // }

        // // Remove "Bearer " prefix if present
        // $token = str_replace('Bearer ', '', $token);


        // // Decode the token
        // try {
        //     $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        // } catch (Exception $e) {
        //     return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        // }


        // // Get user by ID
        // // $user = get_user_by('id', $decoded_token->sub);



        // $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        // if (!$user_id) {
        //     return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        // }
        // $body = $request->get_body();

        // // $body_arr = json_decode($body);
        // $body_arr = json_decode($body, true);



        // $post_id     = isset($request['id']) ? sanitize_text_field($request['id']) : 0;

        $post_content = $request->get_param('post_content');
        $categories = $request->get_param('categories');


        //$categories = array_column($categories, 'term_id');



        $tags = $request->get_param('tags');
        $tags = $tags ? $tags : [];
        $tags = array_column($tags, 'term_id');


        $brands = $request->get_param('brands');
        $brands = $brands ? $brands : [];
        $brands = array_column($brands, 'term_id');



        $focusedIn = $request->get_param('focusedIn');
        $output = $request->get_param('output');
        $response = [];



        if (is_json($post_content)) {


            $lines = json_decode($post_content);


            foreach ($lines as $line) {


                $title = isset($line->title) ? $line->title : "";
                $image_url = isset($line->image) ? $line->image : "";
                $price = isset($line->price) ? $line->price : "";
                $price2 = isset($line->price2) ? $line->price2 : "";



                $postData = [
                    "post_title" => $title,
                    "post_content" => '',
                    'post_type'      => 'cmb_product',
                    'post_status'      => 'draft',
                ];
                // wp_update_post($postData);
                $post_id = wp_insert_post($postData);

                if (!empty($price2)) {
                    update_post_meta($post_id, 'regular_price', $price2);
                    update_post_meta($post_id, 'sale_price', $price);
                } else {
                    update_post_meta($post_id, 'regular_price', $price);
                }



                $result = set_featured_image_from_url($post_id, $image_url);

                if (is_wp_error($result)) {
                } else {
                }

                wp_set_post_terms($post_id, $categories, 'product_cat');
                wp_set_post_terms($post_id, $tags, 'product_tag');
                // wp_set_post_terms($post_id, $brands, 'product_brand');

                if ($post_id) {
                    $response['success'][$post_id] = true;
                }
                if (!$post_id) {
                    $response['success'][$post_id] = false;
                    die(wp_json_encode($response));
                }
            }
        } else {
            $lines = explode("\n", $post_content);




            foreach ($lines as $line) {


                $postData = [
                    "post_title" => $line,
                    "post_content" => '',
                    'post_type'      => 'cmb_product',
                    'post_status'      => 'draft',
                    "post_excerpt" => "",
                ];
                // wp_update_post($postData);
                $post_id = wp_insert_post($postData);

                // update_post_meta($post_id, 'focusedIn', $focusedIn);
                // update_post_meta($post_id, 'output', $output);



                wp_set_post_terms($post_id, $categories, 'product_cat');
                wp_set_post_terms($post_id, $tags, 'product_tag');
                wp_set_post_terms($post_id, $brands, 'product_brand');

                if ($post_id) {
                    $response['success'][$post_id] = true;
                }
                if (!$post_id) {
                    $response['error'][$post_id] = false;
                    die(wp_json_encode($response));
                }
            }


            if (empty($post_content)) {
                $response['errors']['prompt_missing'] = __("Prompt titles Missing", 'combostore-server');
            }
        }


        // Convert to array using newline as delimiter


        //return;

        // $tagNames = [];
        // foreach ($tags as $tag) {
        //     $tagNames[] = $tag;
        // }



        die(wp_json_encode($response));
    }





    /**
     * The visitor's IP for upload rate limits (Cloudflare header first, as
     * the reCAPTCHA and Deals checks do).
     */
    private function upload_client_ip()
    {
        foreach (['HTTP_CF_CONNECTING_IP', 'REMOTE_ADDR'] as $key) {
            $ip = isset($_SERVER[$key]) ? trim(wp_unslash($_SERVER[$key])) : '';
            if ($ip !== '' && filter_var($ip, FILTER_VALIDATE_IP)) return $ip;
        }
        return '0.0.0.0';
    }

    /**
     * Checks a receipt upload from a guest or customer (upload_media with
     * purpose "receipt"): one JPEG/PNG/WebP/GIF/HEIC image or a PDF, up to
     * 5 MB, and at most 10 per hour from one IP address.
     *
     * @return true|WP_Error
     */
    private function check_receipt_upload($file)
    {
        if (!empty($file['error'])) {
            return new WP_Error('upload_error', 'The file did not upload completely, try again', array('status' => 400));
        }
        $size = (int) @filesize($file['tmp_name']);
        if ($size <= 0 || $size > 5 * MB_IN_BYTES) {
            return new WP_Error('too_large', 'The receipt must be an image or PDF under 5 MB', array('status' => 413));
        }

        /* The real content type, not what the browser claims. */
        $allowed = [
            'jpg|jpeg|jpe' => 'image/jpeg',
            'png' => 'image/png',
            'webp' => 'image/webp',
            'gif' => 'image/gif',
            'heic' => 'image/heic',
            'pdf' => 'application/pdf',
        ];
        $check = wp_check_filetype_and_ext($file['tmp_name'], (string) ($file['name'] ?? ''), $allowed);
        if (empty($check['type'])) {
            return new WP_Error('bad_type', 'Upload the receipt as a JPG, PNG or WebP image, or a PDF', array('status' => 400));
        }
        if (strpos($check['type'], 'image/') === 0 && $check['type'] !== 'image/heic' && !@getimagesize($file['tmp_name'])) {
            return new WP_Error('bad_type', 'That file is not a valid image', array('status' => 400));
        }

        $key = 'cstore_receipt_up_' . md5($this->upload_client_ip());
        $count = (int) get_transient($key);
        if ($count >= 10) {
            return new WP_Error('rate_limited', 'Too many uploads - please try again in an hour', array('status' => 429));
        }
        set_transient($key, $count + 1, HOUR_IN_SECONDS);

        return true;
    }

    public function upload_media($request)
    {



        // header('Access-Control-Allow-Origin: *');
        // header('Access-Control-Allow-Methods: GET, POST, PATCH, PUT, DELETE, OPTIONS');
        // header('Access-Control-Allow-Headers: Origin, Content-Type, X-Auth-Token');


        // $token = $request->get_header('Authorization');


        // if (!$token) {
        //     return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        // }

        // // Remove "Bearer " prefix if present
        // $token = str_replace('Bearer ', '', $token);


        // // Decode the token
        // try {
        //     $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        // } catch (Exception $e) {
        //     return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        // }


        // $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        // if (!$user_id) {
        //     return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        // }




        // $user = get_user_by('id', $user_id);

        // if (!$user) {
        //     return new WP_Error('user_not_found', 'User not found', array('status' => 404));
        // }

        // $userRoles = isset($user->roles) ? $user->roles : [];
        // $isAdmin = in_array('administrator', $userRoles) ? true : false;


        $body = $request->get_body();
        $body_arr = json_decode($body, true);


        $paged     = isset($request['paged']) ? absint($request['paged']) : 1;

        $files_to_upload = isset($request->get_file_params()['file']) ? $request->get_file_params()['file'] : [];

        /* "Secure upload": into wp-content/uploads/combostore, the restricted
           folder for paid downloads and licensed files. Staff only - unlike
           ordinary uploads, which checkout also uses for customers. */
        $secure = !empty($request['secure']) && filter_var($request['secure'], FILTER_VALIDATE_BOOLEAN);

        if ($secure) {
            $auth = $this->license_request_user($request);
            if (is_wp_error($auth)) return $auth;
            if (!$auth['is_staff']) {
                return new WP_Error('forbidden', 'Only store staff can make secure uploads', array('status' => 403));
            }

            $response = upload_secure_media_file($files_to_upload);
            if (is_wp_error($response)) {
                return new WP_Error($response->get_error_code(), $response->get_error_message(), array('status' => 400));
            }

            die(wp_json_encode($response));
        }

        /*
            Who may upload. This used to accept anyone, with no login at all.
            - Store staff (valid dashboard token): any file type WordPress allows.
            - Everyone else - guests and customers, or a stale token - only the
              bank-transfer receipt at checkout (purpose "receipt"): one image
              or PDF up to 5 MB, at most 10 per hour from one IP address. The
              attachment is marked _cstore_receipt so staff can find it.
        */
        $is_staff = false;
        $user_id = 0;
        $header = trim((string) $request->get_header('Authorization'));
        if ($header !== '' && !preg_match('/^Bearer\s*(null|undefined)?$/i', $header)) {
            $auth = $this->license_request_user($request);
            if (!is_wp_error($auth)) {
                $is_staff = $auth['is_staff'];
                $user_id = $auth['user']->ID;
            }
        }

        if (empty($files_to_upload) || empty($files_to_upload['tmp_name']) || is_array($files_to_upload['tmp_name'])) {
            return new WP_Error('no_file', 'Send one file in the "file" field', array('status' => 400));
        }

        $is_receipt = false;
        if (!$is_staff) {
            $purpose = isset($request['purpose']) ? sanitize_key($request['purpose']) : '';
            if ($purpose !== 'receipt') {
                return new WP_Error('forbidden', 'Sign in to the dashboard as store staff to upload files', array('status' => 401));
            }

            $limited = $this->check_receipt_upload($files_to_upload);
            if (is_wp_error($limited)) return $limited;
            $is_receipt = true;
        }

        $response = upload_media_file($files_to_upload);
        if (is_wp_error($response)) {
            return new WP_Error($response->get_error_code(), $response->get_error_message(), array('status' => 400));
        }

        if ($is_receipt && !empty($response['id'])) {
            update_post_meta($response['id'], '_cstore_receipt', 1);
            update_post_meta($response['id'], '_cstore_receipt_from', [
                'user' => $user_id,
                'ip'   => $this->upload_client_ip(),
                'date' => gmdate('c'),
            ]);
        }



        // $files = [];
        // if (!empty($files_to_upload)) {
        //     $i = 0;
        //     foreach ($files_to_upload as $index => $data) {
        //         foreach ($data as $metaKey => $fileInfo) {
        //             $files[$metaKey][$index] = $fileInfo;
        //         }
        //     }
        // }
        // if (!empty($files)) {
        //     foreach ($files as $metaKey => $metavalue) {
        //         if (!empty($metavalue['name'])) {
        //             $file_response = upload_media_file($metavalue);

        //             //$file_response['id']

        //         }
        //     }
        // }

        //$response['total'] = '';
        // $response['max_pages'] = $max_pages;
        // $response['posts'] = $entries;


        die(wp_json_encode($response));
    }







    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function bulk_submit_users($request)
    {

        function is_json($string)
        {
            if (!is_string($string)) {
                return false;
            }

            json_decode($string);
            return (json_last_error() === JSON_ERROR_NONE);
        }



        $token = $request->get_header('Authorization');


        if (!$token) {
            return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        }

        // Remove "Bearer " prefix if present
        $token = str_replace('Bearer ', '', $token);


        // Decode the token
        try {
            $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        } catch (Exception $e) {
            return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        }


        // Get user by ID
        // $user = get_user_by('id', $decoded_token->sub);



        $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        if (!$user_id) {
            return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        }
        $body = $request->get_body();

        // $body_arr = json_decode($body);
        $body_arr = json_decode($body, true);



        // $post_id     = isset($request['id']) ? sanitize_text_field($request['id']) : 0;

        $post_content = $request->get_param('post_content');
        $role = $request->get_param('role');

        $response = [];


        if (is_json($post_content)) {


            $lines = json_decode($post_content);


            foreach ($lines as $index => $line) {



                $email = isset($line->email) ? $line->email : "";
                $name = isset($line->name) ? $line->name : "";
                $mobile = isset($line->mobile) ? $line->mobile : "";
                $address = isset($line->address) ? $line->address : "";



                $user_id = 0;


                $ComboStoreRegister = new ComboStoreRegister();
                $response_new_user = $ComboStoreRegister->create_user(['email' => $email, "password" => "", "role" => $role, "mobile" => $mobile]);

                $new_user_res = json_decode($response_new_user, true);

                $user_id = isset($new_user_res['user_id']) ? $new_user_res['user_id'] : 0;
                $error = isset($new_user_res['error']) ? $new_user_res['error'] : false;




                if (!empty($user_id) && !$error) {

                    wp_update_user(array(
                        'ID'           => $user_id,
                        'display_name' => $name,
                        'first_name' => $name,
                    ));

                    update_user_meta($user_id, 'billing_address1', $address);
                    update_user_meta($user_id, 'phone', $mobile);

                    $response['success'][$user_id] = true;
                } else {
                    $response['error'][$index] = true;
                }
            }
        }


        // Convert to array using newline as delimiter


        //return;

        // $tagNames = [];
        // foreach ($tags as $tag) {
        //     $tagNames[] = $tag;
        // }



        die(wp_json_encode($response));
    }










    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function set_thumbnail_from_url($request)
    {




        $token = $request->get_header('Authorization');



        if (!$token) {
            return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        }

        // Remove "Bearer " prefix if present
        $token = str_replace('Bearer ', '', $token);


        // Decode the token
        try {
            $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        } catch (Exception $e) {
            return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        }


        // Get user by ID
        // $user = get_user_by('id', $decoded_token->sub);



        $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        if (!$user_id) {
            return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        }
        $body = $request->get_body();

        // $body_arr = json_decode($body);
        $body_arr = json_decode($body, true);



        // $post_id     = isset($request['id']) ? sanitize_text_field($request['id']) : 0;

        $image_url = $request->get_param('url');
        $post_id = $request->get_param('postId');


        if (empty($post_id) || empty($image_url)) {
            $response['error'] = "Post ID or Image URL is missing.";
            die(wp_json_encode($response));
        }

        // Load required files
        if (! function_exists('download_url')) {
            require_once ABSPATH . 'wp-admin/includes/file.php';
        }
        require_once ABSPATH . 'wp-admin/includes/media.php';
        require_once ABSPATH . 'wp-admin/includes/image.php';

        // Download file to temp location
        $tmp = download_url($image_url);
        if (is_wp_error($tmp)) {
            return $tmp;
        }


        // 👇 Build your custom slug here (using post title as example)
        $post_title = get_the_title($post_id);
        $slug       = string_to_file_slug($post_title);

        $get_post_thumbnail_id = get_post_thumbnail_id($post_id);
        delete_post_thumbnail($post_id);
        wp_delete_attachment($get_post_thumbnail_id, true);


        // Try to preserve extension
        $path_info = pathinfo(parse_url($image_url, PHP_URL_PATH));
        $ext       = isset($path_info['extension']) ? '.' . strtolower($path_info['extension']) : '.jpg';

        // Final custom filename
        $file_name = $slug . $ext;

        $file = array(
            'name'     => sanitize_file_name($file_name), // <– here is your slug
            'tmp_name' => $tmp,
        );

        // Detect mime type
        $filetype = wp_check_filetype($file['name']);
        if (! empty($filetype['type'])) {
            $file['type'] = $filetype['type'];
        } else {
            if (function_exists('finfo_open')) {
                $finfo = finfo_open(FILEINFO_MIME_TYPE);
                if ($finfo) {
                    $mime = finfo_file($finfo, $tmp);
                    finfo_close($finfo);
                    if ($mime) {
                        $file['type'] = $mime;
                    }
                }
            }
        }

        // Upload to media library
        $attachment_id = media_handle_sideload($file, $post_id);

        // Cleanup temp file on error
        if (is_wp_error($attachment_id)) {
            @unlink($tmp);
            return $attachment_id;
        }



        $fullsize_path = get_attached_file($attachment_id);

        $editor = wp_get_image_editor($fullsize_path);
        if (! is_wp_error($editor)) {
            $editor->resize(500, 0, false); // width=500px, height auto, no crop
            $resized = $editor->save($fullsize_path); // overwrite original
            if (! is_wp_error($resized)) {
                // Update metadata so WordPress knows about new dimensions
                wp_update_attachment_metadata($attachment_id, wp_generate_attachment_metadata($attachment_id, $fullsize_path));
            }
        }

        // Set as featured image
        set_post_thumbnail($post_id, $attachment_id);

        $post_thumbnail_url = get_the_post_thumbnail_url($post_id);


        $response['success'] = true;
        $response['attachment_id'] = $attachment_id;
        $response['src'] = $post_thumbnail_url;



        die(wp_json_encode($response));
    }


    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function bulk_submit_blog($request)
    {
        /*
            Creates one draft blog post per title line, in the given blog
            categories ("category") and tags ("post_tag"). It used to have no
            sign-in check at all, so anyone could create posts; the dashboard's
            Blogs group is administrators' only, and so is this.
        */
        $user = $this->get_ticket_user($request);
        if (is_wp_error($user)) {
            return $user;
        }
        if (!in_array('administrator', (array) $user->roles, true)) {
            return new WP_Error('forbidden', 'Only administrators can bulk submit blog posts', array('status' => 403));
        }

        /*
            Term ids for a taxonomy: accepts ids or {term_id} objects (pasted
            JSON may have either), keeps only terms of that taxonomy. Ids are
            cast to int - wp_set_post_terms() takes a string as a tag *name*,
            so "11" used to create a tag called "11".
        */
        $term_ids = function ($value, $taxonomy) {
            $ids = [];
            foreach ((array) $value as $item) {
                $id = is_array($item) ? ($item['term_id'] ?? 0) : (is_object($item) ? ($item->term_id ?? 0) : $item);
                $id = absint($id);
                if ($id && term_exists($id, $taxonomy)) $ids[] = $id;
            }
            return array_values(array_unique($ids));
        };

        $categories = $term_ids($request->get_param('categories') ?: [], 'category');
        $tags       = $term_ids($request->get_param('tags') ?: [], 'post_tag');

        $response = [];

        /* One title per line (LF or CRLF); blank lines dropped, each title trimmed. */
        $titles = array_values(array_filter(array_map(function ($line) {
            return sanitize_text_field($line);
        }, preg_split('/\R/u', (string) $request->get_param('post_content')))));

        if (!$titles) {
            $response['errors']['prompt_missing'] = __("Prompt titles Missing", 'combostore-server');
            die(wp_json_encode($response));
        }

        foreach ($titles as $title) {
            $post_id = wp_insert_post([
                'post_title'   => $title,
                'post_content' => '',
                'post_type'    => 'post',
                'post_status'  => 'draft',
                'post_excerpt' => '',
                'post_author'  => $user->ID,
            ], true);

            if (is_wp_error($post_id) || !$post_id) {
                $response['errors']['insert_failed'] = is_wp_error($post_id) ? $post_id->get_error_message() : 'Could not create a post.';
                die(wp_json_encode($response));
            }

            /* Only when picked: an empty list would leave the default category anyway. */
            if ($categories) wp_set_post_terms($post_id, $categories, 'category');
            if ($tags) wp_set_post_terms($post_id, $tags, 'post_tag');

            $response['success'][$post_id] = true;
        }

        die(wp_json_encode($response));
    }
    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function get_subscriptions($request)
    {
        /*
            Requires a signed-in user. Administrators and store managers see
            every subscription; anyone else sees only their own. This used to
            be open with `$isAdmin = true; $user_id = 1;` hard-coded, so any
            visitor - and every customer's account page - received every
            customer's subscriptions.
        */
        $token = $request->get_header('Authorization');
        if (!$token) {
            return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        }
        $token = str_replace('Bearer ', '', $token);
        try {
            $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        } catch (Exception $e) {
            return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        }
        $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;
        $user = $user_id ? get_user_by('id', $user_id) : null;
        if (!$user) {
            return new WP_Error('invalid_token', 'User not found', array('status' => 401));
        }
        $userRoles = isset($user->roles) ? (array) $user->roles : [];
        $isAdmin = in_array('administrator', $userRoles, true) || in_array('store_manager', $userRoles, true);

        $page = isset($request['paged']) ? max(1, absint($request['paged'])) : (isset($request['page']) ? max(1, absint($request['page'])) : 1);
        $per_page = isset($request['per_page']) ? min(max(absint($request['per_page']), 1), 100) : 10;
        /* Whitelisted: this value is written straight into ORDER BY. */
        $order = isset($request['order']) && strtoupper($request['order']) === 'ASC' ? 'ASC' : 'DESC';
        $status = isset($request['status']) ? sanitize_key($request['status']) : '';
        $status = in_array($status, ['active', 'paused', 'canceled', 'expired'], true) ? $status : '';
        $keyword = isset($request['keyword']) ? trim(sanitize_text_field($request['keyword'])) : '';

        global $wpdb;
        $table_subscriptions = $wpdb->prefix . 'cstore_subscriptions';
        $table_orders = $wpdb->prefix . 'cstore_orders';

        $where = ['1=1'];
        $values = [];

        if (!$isAdmin) {
            $where[] = 's.userid = %d';
            $values[] = absint($user_id);
        }
        if ($keyword !== '' && $keyword[0] === '#') {
            /* "#12" means an ID: subscription #12 or order #12, nothing fuzzy. */
            $number = absint(substr($keyword, 1));
            $where[] = '(s.id = %d OR s.order_id = %d)';
            array_push($values, $number, $number);
        } elseif ($keyword !== '') {
            $like = '%' . $wpdb->esc_like($keyword) . '%';
            $number = ctype_digit($keyword) ? absint($keyword) : 0;
            $where[] = '(s.id = %d OR s.order_id = %d OR o.billing_name LIKE %s OR o.billing_phone LIKE %s OR o.billing_email LIKE %s OR u.display_name LIKE %s OR u.user_email LIKE %s)';
            array_push($values, $number, $number, $like, $like, $like, $like, $like);
        }

        $from = "FROM $table_subscriptions s
                 LEFT JOIN $table_orders o ON o.id = s.order_id
                 LEFT JOIN {$wpdb->users} u ON u.ID = s.userid
                 LEFT JOIN {$wpdb->posts} p ON p.ID = s.product_id";
        $base_where = implode(' AND ', $where);

        /* Counts per status for the filter, before the status filter itself. */
        $count_sql = "SELECT s.status, COUNT(s.id) $from WHERE $base_where GROUP BY s.status";
        $status_counts = ['active' => 0, 'paused' => 0, 'canceled' => 0, 'expired' => 0];
        foreach ($wpdb->get_results($values ? $wpdb->prepare($count_sql, $values) : $count_sql, ARRAY_N) as $row) {
            $status_counts[$row[0]] = (int) $row[1];
        }

        if ($status) {
            $where[] = 's.status = %s';
            $values[] = $status;
        }
        $full_where = implode(' AND ', $where);

        $total_sql = "SELECT COUNT(s.id) $from WHERE $full_where";
        $total = (int) $wpdb->get_var($values ? $wpdb->prepare($total_sql, $values) : $total_sql);

        $list_sql = "SELECT s.*, o.billing_name, o.billing_email, o.billing_phone,
                            u.display_name AS customer_name, u.user_email AS customer_email,
                            p.post_title AS product_title
                     $from WHERE $full_where ORDER BY s.id $order LIMIT %d, %d";
        $entries = $wpdb->get_results($wpdb->prepare($list_sql, array_merge($values, [($page - 1) * $per_page, $per_page])));

        $response = [];
        $response['total'] = $total;
        $response['max_pages'] = (int) ceil($total / $per_page);
        $response['status_counts'] = $status_counts;
        $response['posts'] = $entries;

        die(wp_json_encode($response));
    }


    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function get_subscribe_to_calls($request)
    {


        $token = $request->get_header('Authorization');


        if (!$token) {
            return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        }

        // Remove "Bearer " prefix if present
        $token = str_replace('Bearer ', '', $token);

        // Decode the token
        try {
            $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        } catch (Exception $e) {
            return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        }


        // Get user by ID
        // $user = get_user_by('id', $decoded_token->sub);



        $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        if (!$user_id) {
            return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        }



        $user = get_user_by('id', $user_id);

        if (!$user) {
            return new WP_Error('user_not_found', 'User not found', array('status' => 404));
        }

        $userRoles = isset($user->roles) ? $user->roles : [];
        $isAdmin = in_array('administrator', $userRoles) ? true : false;


        $object     = isset($request['object']) ? sanitize_email($request['object']) : '';
        $page     = isset($request['paged']) ? absint($request['paged']) : 1;
        $per_page     = isset($request['per_page']) ? absint($request['per_page']) : 10;
        $order     = isset($request['order']) ? sanitize_text_field($request['order']) : 'DESC';


        global $wpdb;

        $prefix = $wpdb->prefix;

        $table = $prefix . 'cstore_subscriptions_to_call';

        $response = [];
        $offset = ($page - 1) * $per_page;

        $last_day = gmdate("Y-m-d");
        $first_date = gmdate("Y-m-d", strtotime("7 days ago"));

        //$entries = $wpdb->get_results("SELECT * FROM $table WHERE datetime BETWEEN '$first_date' AND '$last_day' ORDER BY id $order limit $offset, $per_page");

        if ($isAdmin) {

            $entries = $wpdb->get_results("SELECT * FROM $table ORDER BY id $order limit $offset, $per_page");
            $total = $wpdb->get_var("SELECT COUNT(`id`) FROM $table");
        } else {

            $entries = $wpdb->get_results("SELECT * FROM $table WHERE userid='$user_id' ORDER BY id $order limit $offset, $per_page");
            $total = $wpdb->get_var("SELECT COUNT(`id`) FROM $table WHERE userid='$user_id'");
        }

        foreach ($entries as $entry) {

            $product_id = isset($entry->product_id) ? $entry->product_id : "";
            $entry->product_title = get_the_title($product_id);
        }


        $max_pages = ceil($total / $per_page);
        $response['total'] = $total;
        $response['max_pages'] = $max_pages;
        $response['posts'] = $entries;


        die(wp_json_encode($response));
    }
    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function get_activities($request)
    {
        /*
            Staff only. The log holds every visitor's IP address and device,
            and this answered anyone, with the sort order pasted into the SQL.
        */
        if (!$this->activity_staff($request)) {
            return new WP_Error('forbidden', 'You cannot view activity.', array('status' => 403));
        }

        $args = [];
        foreach (['paged', 'per_page', 'order', 'keyword', 'event', 'source', 'country', 'visitor', 'userid', 'product_id', 'from_date', 'to_date', 'daily', 'session'] as $key) {
            if (isset($request[$key])) $args[$key] = $request[$key];
        }

        $ComboStoreActivitiy = new ComboStoreActivitiy();
        die(wp_json_encode($ComboStoreActivitiy->query($args)));
    }


    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function get_orders($request)
    {
        $token = $request->get_header('Authorization');


        if (!$token) {
            return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        }

        // Remove "Bearer " prefix if present
        $token = str_replace('Bearer ', '', $token);

        // Decode the token
        try {
            $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        } catch (Exception $e) {
            return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        }


        // Get user by ID
        // $user = get_user_by('id', $decoded_token->sub);



        $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        if (!$user_id) {
            return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        }



        $user = get_user_by('id', $user_id);

        if (!$user) {
            return new WP_Error('user_not_found', 'User not found', array('status' => 404));
        }

        // $user_id = 1;
        // $isAdmin = true;
        $userRoles = isset($user->roles) ? $user->roles : [];
        $userRole = 'customer';

        if (in_array('administrator', $userRoles)) {
            $userRole = 'administrator';
        } elseif (in_array('store_manager', $userRoles)) {
            $userRole = 'store_manager';
        } elseif (in_array('support_agent', $userRoles)) {
            $userRole = 'support_agent';
        } else {
            $userRole = 'customer';
        }


        $body = $request->get_body();
        $body_arr = json_decode($body, true);

        $body_arr['user_role'] = $userRole;
        $body_arr['user_id'] = $user_id;

        $ComboStoreOrders = new ComboStoreOrders();
        $response = $ComboStoreOrders->get_orders($body_arr);


        die(wp_json_encode($response));
    }
    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function get_shipping_zones($request)
    {
        $token = $request->get_header('Authorization');


        if (!$token) {
            return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        }

        // Remove "Bearer " prefix if present
        $token = str_replace('Bearer ', '', $token);

        // Decode the token
        try {
            $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        } catch (Exception $e) {
            return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        }


        // Get user by ID
        // $user = get_user_by('id', $decoded_token->sub);



        $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        if (!$user_id) {
            return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        }



        $user = get_user_by('id', $user_id);

        if (!$user) {
            return new WP_Error('user_not_found', 'User not found', array('status' => 404));
        }

        // $user_id = 1;
        // $isAdmin = true;
        $userRoles = isset($user->roles) ? $user->roles : [];
        $userRole = 'customer';

        if (in_array('administrator', $userRoles)) {
            $userRole = 'administrator';
        } elseif (in_array('store_manager', $userRoles)) {
            $userRole = 'store_manager';
        } elseif (in_array('support_agent', $userRoles)) {
            $userRole = 'support_agent';
        } else {
            $userRole = 'customer';
        }


        $body = $request->get_body();
        $body_arr = json_decode($body, true);

        $body_arr['user_role'] = $userRole;
        $body_arr['user_id'] = $user_id;

        $ComboStoreShipping = new ComboStoreShipping();
        $response = $ComboStoreShipping->get_shipping_zones($body_arr);


        die(wp_json_encode($response));
    }
    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function get_shipping_methods($request)
    {
        $token = $request->get_header('Authorization');


        if (!$token) {
            return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        }

        // Remove "Bearer " prefix if present
        $token = str_replace('Bearer ', '', $token);

        // Decode the token
        try {
            $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        } catch (Exception $e) {
            return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        }


        // Get user by ID
        // $user = get_user_by('id', $decoded_token->sub);



        $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        if (!$user_id) {
            return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        }



        $user = get_user_by('id', $user_id);

        if (!$user) {
            return new WP_Error('user_not_found', 'User not found', array('status' => 404));
        }

        // $user_id = 1;
        // $isAdmin = true;
        $userRoles = isset($user->roles) ? $user->roles : [];
        $userRole = 'customer';

        if (in_array('administrator', $userRoles)) {
            $userRole = 'administrator';
        } elseif (in_array('store_manager', $userRoles)) {
            $userRole = 'store_manager';
        } elseif (in_array('support_agent', $userRoles)) {
            $userRole = 'support_agent';
        } else {
            $userRole = 'customer';
        }


        $body = $request->get_body();
        $body_arr = json_decode($body, true);

        $body_arr['user_role'] = $userRole;
        $body_arr['user_id'] = $user_id;

        $ComboStoreShipping = new ComboStoreShipping();
        $response = $ComboStoreShipping->get_shipping_methods($body_arr);


        die(wp_json_encode($response));
    }
    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function find_shipping_methods($request)
    {
        // $token = $request->get_header('Authorization');


        // if (!$token) {
        //     return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        // }

        // // Remove "Bearer " prefix if present
        // $token = str_replace('Bearer ', '', $token);

        // // Decode the token
        // try {
        //     $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        // } catch (Exception $e) {
        //     return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        // }


        // // Get user by ID
        // // $user = get_user_by('id', $decoded_token->sub);



        // $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        // if (!$user_id) {
        //     return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        // }



        // $user = get_user_by('id', $user_id);

        // if (!$user) {
        //     return new WP_Error('user_not_found', 'User not found', array('status' => 404));
        // }

        // $user_id = 1;
        // $isAdmin = true;


        $body = $request->get_body();
        $body_arr = json_decode($body, true);

        $ComboStoreShipping = new ComboStoreShipping();
        $response = $ComboStoreShipping->find_shipping_methods($body_arr);


        die(wp_json_encode($response));
    }








    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function get_purchases($request)
    {
        $token = $request->get_header('Authorization');


        if (!$token) {
            return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        }

        // Remove "Bearer " prefix if present
        $token = str_replace('Bearer ', '', $token);

        // Decode the token
        try {
            $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        } catch (Exception $e) {
            return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        }


        // Get user by ID
        // $user = get_user_by('id', $decoded_token->sub);



        $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        if (!$user_id) {
            return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        }



        $user = get_user_by('id', $user_id);

        if (!$user) {
            return new WP_Error('user_not_found', 'User not found', array('status' => 404));
        }

        // $user_id = 1;
        // $isAdmin = true;
        /* Store managers have the Purchases menu and may create purchases, but were
           shown only the ones they created, with every filter ignored. */
        $userRoles = isset($user->roles) ? $user->roles : [];
        $isAdmin = (bool) array_intersect(['administrator', 'store_manager'], (array) $userRoles);



        $body = $request->get_body();
        $body_arr = json_decode($body, true);
        if (!is_array($body_arr)) $body_arr = [];

        $body_arr['isAdmin'] = $isAdmin;
        $body_arr['user_id'] = $user_id;

        /* A supplier granted Purchases (Roles & Permissions) lists the purchases
           made from them; never from the request body. */
        $body_arr['supplier_scope'] = !$isAdmin
            && in_array('supplier', (array) $userRoles, true)
            && ComboStoreRolePermissions::granted('accounts', 'supplier');

        $ComboStorePurchases = new ComboStorePurchases();
        $response = $ComboStorePurchases->get_purchases($body_arr);


        die(wp_json_encode($response));
    }
    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function get_expenses($request)
    {
        $token = $request->get_header('Authorization');


        if (!$token) {
            return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        }

        // Remove "Bearer " prefix if present
        $token = str_replace('Bearer ', '', $token);

        // Decode the token
        try {
            $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        } catch (Exception $e) {
            return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        }


        // Get user by ID
        // $user = get_user_by('id', $decoded_token->sub);



        $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        if (!$user_id) {
            return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        }



        $user = get_user_by('id', $user_id);

        if (!$user) {
            return new WP_Error('user_not_found', 'User not found', array('status' => 404));
        }

        // $user_id = 1;
        // $isAdmin = true;
        $userRoles = isset($user->roles) ? $user->roles : [];
        $isAdmin = in_array('administrator', $userRoles) ? true : false;



        $body = $request->get_body();
        $body_arr = json_decode($body, true);

        $body_arr['isAdmin'] = $isAdmin;
        $body_arr['user_id'] = $user_id;

        $ComboStoreExpenses = new ComboStoreExpenses();
        $response = $ComboStoreExpenses->get_expenses($body_arr);


        die(wp_json_encode($response));
    }
    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    /**
     * Change a product's (or variation's) stock by hand, from the Stocks screen.
     *
     * Goes through ComboStoreStocks::update_stock, so the change is in stock
     * history with who made it and why. There was no route for this: the only
     * way to change a count was the product editor, which wrote the number
     * directly and left no history.
     *
     * Body: product_id (the product's post id), variation_id (optional),
     * action (increase | decrease | set), quantity (whole number), note.
     *
     * @param WP_REST_Request $request
     */
    public function adjust_stock($request)
    {
        $user = $this->get_ticket_user($request);

        if (is_wp_error($user)) {
            return $user;
        }

        if (!array_intersect(['administrator', 'store_manager'], (array) $user->roles)) {
            return new WP_Error('forbidden', 'You are not allowed to change stock', array('status' => 403));
        }

        $product_id   = isset($request['product_id']) ? absint($request['product_id']) : 0;
        $variation_id = isset($request['variation_id']) ? absint($request['variation_id']) : 0;
        $action       = isset($request['action']) ? sanitize_key($request['action']) : '';
        $quantity     = isset($request['quantity']) ? $request['quantity'] : null;
        $note         = isset($request['note']) ? sanitize_textarea_field($request['note']) : '';

        $answer = function ($status, $message, $extra = array()) {
            die(wp_json_encode(array_merge(array('status' => $status, 'message' => $message), $extra)));
        };

        if (!$product_id || get_post_type($product_id) !== 'cmb_product') {
            $answer('failed', 'Product not found.');
        }

        if (!in_array($action, array('increase', 'decrease', 'set'), true)) {
            $answer('failed', 'Choose add, remove or set.');
        }

        if (!is_numeric($quantity) || (float) $quantity < 0 || floor((float) $quantity) != (float) $quantity) {
            $answer('failed', 'The quantity must be a whole number, 0 or more.');
        }

        if ($action !== 'set' && (int) $quantity === 0) {
            $answer('failed', 'Enter how many to add or remove.');
        }

        $ComboStoreStocks = new ComboStoreStocks();

        $result = $ComboStoreStocks->update_stock(array(
            'product_id'     => $product_id,
            'variation_id'   => $variation_id,
            'action'         => $action,
            'quantity'       => (int) $quantity,
            'reference_type' => 'manual',
            'note'           => $note !== '' ? $note : 'Adjusted on the Stocks screen',
            'created_by'     => (int) $user->ID,
        ));

        if (!isset($result['status']) || $result['status'] !== 'success') {
            $message = isset($result['message']) ? $result['message'] : 'Stock not changed.';

            if ($message === 'Insufficient stock.') {
                $message = 'There is not that much in stock to remove.';
            }

            $answer('failed', $message);
        }

        if (isset($result['stock_after']) && (int) $result['stock_after'] < 5) {
            do_action('combo_store_low_stock', $product_id);
        }

        $answer('success', 'Stock updated.', array(
            'stock_before' => (int) $result['stock_before'],
            'stock_after'  => (int) $result['stock_after'],
            'stock_status' => $result['stock_status'],
        ));
    }

    public function get_stocks_histories($request)
    {
        $token = $request->get_header('Authorization');


        if (!$token) {
            return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        }

        // Remove "Bearer " prefix if present
        $token = str_replace('Bearer ', '', $token);

        // Decode the token
        try {
            $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        } catch (Exception $e) {
            return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        }


        // Get user by ID
        // $user = get_user_by('id', $decoded_token->sub);



        $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        if (!$user_id) {
            return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        }



        $user = get_user_by('id', $user_id);

        if (!$user) {
            return new WP_Error('user_not_found', 'User not found', array('status' => 404));
        }

        // $user_id = 1;
        // $isAdmin = true;
        $userRoles = isset($user->roles) ? $user->roles : [];
        /* The same roles the sidebar shows this screen to. */
        $isAdmin = (bool) array_intersect(['administrator', 'store_manager'], (array) $userRoles);



        $body = $request->get_body();
        $body_arr = json_decode($body, true);

        $body_arr['isAdmin'] = $isAdmin;
        $body_arr['user_id'] = $user_id;

        $ComboStoreStocks = new ComboStoreStocks();
        $response = $ComboStoreStocks->get_stocks_histories($body_arr);


        die(wp_json_encode($response));
    }










    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function get_template_parts($request)
    {
        $token = $request->get_header('Authorization');


        if (!$token) {
            return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        }

        // Remove "Bearer " prefix if present
        $token = str_replace('Bearer ', '', $token);

        // Decode the token
        try {
            $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        } catch (Exception $e) {
            return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        }


        // Get user by ID
        // $user = get_user_by('id', $decoded_token->sub);



        $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        if (!$user_id) {
            return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        }



        $user = get_user_by('id', $user_id);

        if (!$user) {
            return new WP_Error('user_not_found', 'User not found', array('status' => 404));
        }

        // $user_id = 1;
        // $isAdmin = true;
        $userRoles = isset($user->roles) ? $user->roles : [];
        $isAdmin = in_array('administrator', $userRoles) ? true : false;



        $body = $request->get_body();
        $body_arr = json_decode($body, true);

        $body_arr['isAdmin'] = $isAdmin;
        $body_arr['user_id'] = $user_id;

        $ComboStoreTemplateParts = new ComboStoreTemplateParts();
        $response = $ComboStoreTemplateParts->get_template_parts($body_arr);


        die(wp_json_encode($response));
    }
    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function get_templates($request)
    {
        $token = $request->get_header('Authorization');


        if (!$token) {
            return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        }

        // Remove "Bearer " prefix if present
        $token = str_replace('Bearer ', '', $token);

        // Decode the token
        try {
            $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        } catch (Exception $e) {
            return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        }


        // Get user by ID
        // $user = get_user_by('id', $decoded_token->sub);



        $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        if (!$user_id) {
            return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        }



        $user = get_user_by('id', $user_id);

        if (!$user) {
            return new WP_Error('user_not_found', 'User not found', array('status' => 404));
        }

        // $user_id = 1;
        // $isAdmin = true;
        $userRoles = isset($user->roles) ? $user->roles : [];
        $isAdmin = in_array('administrator', $userRoles) ? true : false;



        $body = $request->get_body();
        $body_arr = json_decode($body, true);

        $body_arr['isAdmin'] = $isAdmin;
        $body_arr['user_id'] = $user_id;

        $ComboStoreTemplateParts = new ComboStoreTemplateParts();
        $response = $ComboStoreTemplateParts->get_templates($body_arr);


        die(wp_json_encode($response));
    }





















    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function get_trackings($request)
    {
        $token = $request->get_header('Authorization');



        if (!$token) {
            return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        }

        // Remove "Bearer " prefix if present
        $token = str_replace('Bearer ', '', $token);

        // Decode the token
        try {
            $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        } catch (Exception $e) {
            return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        }


        // Get user by ID
        // $user = get_user_by('id', $decoded_token->sub);



        $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        if (!$user_id) {
            return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        }



        $user = get_user_by('id', $user_id);

        if (!$user) {
            return new WP_Error('user_not_found', 'User not found', array('status' => 404));
        }

        // $user_id = 1;
        // $isAdmin = true;
        // $userRoles = isset($user->roles) ? $user->roles : [];
        // $isAdmin = in_array('administrator', $userRoles) ? true : false;

        $delivery_id = isset($request['delivery_id']) ? absint($request['delivery_id']) : 0;
        $page        = isset($request['paged']) ? max(1, absint($request['paged'])) : 1;
        $per_page    = isset($request['per_page']) ? min(max(absint($request['per_page']), 1), 100) : 10;
        /* delivery_id and order went into the SQL as sent. */
        $order       = (isset($request['order']) && strtoupper($request['order']) === 'ASC') ? 'ASC' : 'DESC';

        global $wpdb;
        $table  = $wpdb->prefix . 'cstore_deliveries_trackings';
        $offset = ($page - 1) * $per_page;

        $delivery = $delivery_id ? (new ComboStoreDeliveries())->get_delivery(0, $delivery_id) : null;
        if (!is_array($delivery) || empty($delivery['id'])) {
            die(wp_json_encode(['total' => 0, 'max_pages' => 0, 'posts' => []]));
        }

        /*
            Who may read a delivery's tracking: the same as get_delivery. Any
            signed-in user could read any delivery's history before.
        */
        $userRoles = (array) $user->roles;
        $is_staff  = (bool) array_intersect(['administrator', 'store_manager', 'support_agent'], $userRoles);
        $is_rider  = in_array('rider', $userRoles, true) && absint($delivery['rider_id'] ?? 0) === absint($user_id);
        $is_owner  = absint($delivery['customer_id'] ?? 0) === absint($user_id);
        if (!$is_staff && !$is_rider && !$is_owner) {
            return new WP_Error('forbidden', 'You cannot view this delivery', array('status' => 403));
        }

        /*
            Courier webhooks used to save their updates without the delivery
            (delivery_id 0), so the Trackings tab never showed them. Those
            rows are matched by the delivery's order; new ones carry the
            delivery (ComboStoreDeliveries::insert_tracking).
        */
        $where  = '(delivery_id = %d OR (delivery_id = 0 AND order_id = %d))';
        $params = [(int) $delivery['id'], absint($delivery['order_id'] ?? 0)];

        $entries = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM $table WHERE $where ORDER BY datetime $order, id $order LIMIT %d, %d",
            array_merge($params, [$offset, $per_page])
        ), ARRAY_A);
        $total = (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(id) FROM $table WHERE $where", $params));

        /*
            source: "courier" for an update the courier's webhook sent (it has
            the consignment), "manual" for one added from the dashboard.
        */
        $courier = (string) ($delivery['courier'] ?? '');
        foreach ($entries as &$entry) {
            $is_courier = trim((string) ($entry['consignment_id'] ?? '')) !== '';
            $entry['source']  = $is_courier ? 'courier' : 'manual';
            $entry['courier'] = $is_courier ? $courier : '';
        }
        unset($entry);

        $response = [];
        $response['total'] = $total;
        $response['max_pages'] = (int) ceil($total / $per_page);
        $response['posts'] = $entries;
        die(wp_json_encode($response));
    }




    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function get_deliveries($request)
    {
        $token = $request->get_header('Authorization');



        if (!$token) {
            return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        }

        // Remove "Bearer " prefix if present
        $token = str_replace('Bearer ', '', $token);

        // Decode the token
        try {
            $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        } catch (Exception $e) {
            return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        }


        // Get user by ID
        // $user = get_user_by('id', $decoded_token->sub);



        $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        if (!$user_id) {
            return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        }



        $user = get_user_by('id', $user_id);

        if (!$user) {
            return new WP_Error('user_not_found', 'User not found', array('status' => 404));
        }

        // $user_id = 1;
        // $isAdmin = true;
        $userRoles = isset($user->roles) ? $user->roles : [];
        $isAdmin = in_array('administrator', $userRoles) ? true : false;
        $isRider = in_array('rider', $userRoles) ? true : false;

        $object     = isset($request['object']) ? sanitize_email($request['object']) : '';
        $page     = isset($request['paged']) ? absint($request['paged']) : 1;
        $per_page     = isset($request['per_page']) ? absint($request['per_page']) : 10;
        $order     = isset($request['order']) ? sanitize_text_field($request['order']) : "DESC";

        $page = ($page == 0) ? 1 : $page;


        global $wpdb;

        $prefix = $wpdb->prefix;

        $table = $prefix . 'cstore_deliveries';

        $response = [];
        $offset = ($page - 1) * $per_page;

        $last_day = gmdate("Y-m-d");
        $first_date = gmdate("Y-m-d", strtotime("7 days ago"));

        //$entries = $wpdb->get_results("SELECT * FROM $table WHERE datetime BETWEEN '$first_date' AND '$last_day' ORDER BY id $order limit $offset, $per_page");

        /*
            Who sees what:
            - staff (administrator, store_manager) see every delivery, optionally
              filtered by `rider_id` (a user id, or "none" for unassigned). Store
              managers have the Deliveries menu but used to fall through to the
              customer branch, so their list was empty;
            - a rider sees their own; anyone else, the deliveries of their orders.
            `order` went into the SQL as sent, and per_page 0 divided by zero.
        */
        $isStaff  = $isAdmin || in_array('store_manager', $userRoles, true);
        $order    = strtoupper($order) === 'ASC' ? 'ASC' : 'DESC';
        $per_page = $per_page > 0 ? min($per_page, 200) : 10;
        $offset   = ($page - 1) * $per_page;

        $where  = '1=1';
        $params = [];

        if ($isStaff) {
            $rider_filter = isset($request['rider_id']) ? (string) $request['rider_id'] : '';
            if ($rider_filter === 'none') {
                $where = '(rider_id IS NULL OR rider_id = 0)';
            } elseif (absint($rider_filter) > 0) {
                $where    = 'rider_id = %d';
                $params[] = absint($rider_filter);
            }
        } elseif ($isRider) {
            $where    = 'rider_id = %d';
            $params[] = (int) $user_id;
        } else {
            $where    = 'customer_id = %d';
            $params[] = (int) $user_id;
        }

        /* from_date / to_date (yyyy-mm-dd, either may be empty) on when the delivery started. */
        foreach (['from_date' => ['>=', ' 00:00:00'], 'to_date' => ['<=', ' 23:59:59']] as $key => [$op, $time]) {
            $day = isset($request[$key]) ? substr((string) $request[$key], 0, 10) : '';
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $day)) {
                $where   .= " AND datetime $op %s";
                $params[] = $day . $time;
            }
        }

        /*
            keyword (the list's search box): the delivery number ("45" or
            "#45"), its order number, tracking code, consignment id or courier;
            the order's customer details (ComboStoreOrders::keyword_where -
            billing/shipping name, phone, email, address, the customer's
            account); or the customer's or rider's account (ComboStoreUserSearch).
            Applied before the status counts so they match the search.
        */
        $keyword = isset($request['keyword']) ? trim(sanitize_text_field((string) $request['keyword'])) : '';
        if ($keyword !== '') {
            $keyword = substr($keyword, 0, 100);
            $like    = '%' . $wpdb->esc_like($keyword) . '%';
            $or = [
                $wpdb->prepare('tracking_code LIKE %s', $like),
                $wpdb->prepare('consignment_id LIKE %s', $like),
                $wpdb->prepare('courier LIKE %s', $like),
            ];
            if (preg_match('/^#?(\d+)$/', $keyword, $m)) {
                $or[] = $wpdb->prepare('id = %d', (int) $m[1]);
                $or[] = $wpdb->prepare('order_id = %d', (int) $m[1]);
            }
            $order_where = ComboStoreOrders::keyword_where($keyword);
            if ($order_where !== '') {
                $or[] = "order_id IN (SELECT id FROM {$prefix}cstore_orders WHERE $order_where)";
            }
            $user_where = ComboStoreUserSearch::where_clause($keyword);
            if ($user_where !== '') {
                $or[] = "(customer_id > 0 AND customer_id IN (SELECT ID FROM {$wpdb->users} WHERE $user_where))";
                $or[] = "(rider_id > 0 AND rider_id IN (SELECT ID FROM {$wpdb->users} WHERE $user_where))";
            }
            /* Already prepared, so it joins $where without parameters. */
            $where .= ' AND (' . implode(' OR ', $or) . ')';
        }

        /*
            Counts per status within the scope above (who, the rider filter and dates),
            before the status filter, so the page can show how many each option has.
        */
        $count_rows = $wpdb->get_results(
            $params
                ? $wpdb->prepare("SELECT status, COUNT(*) n FROM $table WHERE $where GROUP BY status", $params)
                : "SELECT status, COUNT(*) n FROM $table WHERE $where GROUP BY status",
            ARRAY_A
        );
        $status_counts = [];
        foreach ((array) $count_rows as $row) {
            $status_counts[$row['status'] !== null && $row['status'] !== '' ? $row['status'] : 'unknown'] = (int) $row['n'];
        }

        /*
            status: one status ("in_transit"), or a group - "in_progress",
            "done", "failed" - with the same meaning as the rider page
            (ComboStoreRiders), so the two never disagree.
        */
        $status_filter = isset($request['status']) ? sanitize_key((string) $request['status']) : '';
        if ($status_filter !== '') {
            $done   = ComboStoreRiders::DONE_STATUSES;
            $failed = ComboStoreRiders::FAILED_STATUSES;

            if ($status_filter === 'done' || $status_filter === 'failed') {
                $group  = $status_filter === 'done' ? $done : $failed;
                $where .= ' AND status IN (' . implode(',', array_fill(0, count($group), '%s')) . ')';
                $params = array_merge($params, $group);
            } elseif ($status_filter === 'in_progress') {
                $closed = array_merge($done, $failed);
                $where .= ' AND (status IS NULL OR status NOT IN (' . implode(',', array_fill(0, count($closed), '%s')) . '))';
                $params = array_merge($params, $closed);
            } elseif ($status_filter === 'unknown') {
                $where .= " AND (status IS NULL OR status = '')";
            } else {
                $where   .= ' AND status = %s';
                $params[] = $status_filter;
            }
        }

        $list_sql  = "SELECT * FROM $table WHERE $where ORDER BY id $order LIMIT %d, %d";
        $count_sql = "SELECT COUNT(`id`) FROM $table WHERE $where";

        $entries = $wpdb->get_results($wpdb->prepare($list_sql, array_merge($params, [$offset, $per_page])));
        $total   = (int) ($params ? $wpdb->get_var($wpdb->prepare($count_sql, $params)) : $wpdb->get_var($count_sql));

        $response['status_counts'] = $status_counts ?: new \stdClass();




        $big = 999999999; // need an unlikely integer








        // Fix the total count query by removing the per_page clause

        // Calculate max pages
        $max_pages = ceil($total / $per_page);

        $response['total'] = $total;

        $response['max_pages'] = $max_pages;
        $response['posts'] = $entries;


        die(wp_json_encode($response));
    }


    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function send_to_courier($request)
    {
        $token = $request->get_header('Authorization');



        if (!$token) {
            return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        }

        // Remove "Bearer " prefix if present
        $token = str_replace('Bearer ', '', $token);

        // Decode the token
        try {
            $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        } catch (Exception $e) {
            return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        }


        // Get user by ID
        // $user = get_user_by('id', $decoded_token->sub);



        $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        if (!$user_id) {
            return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        }



        $user = get_user_by('id', $user_id);

        if (!$user) {
            return new WP_Error('user_not_found', 'User not found', array('status' => 404));
        }

        // $user_id = 1;
        // $isAdmin = true;
        $userRoles = isset($user->roles) ? $user->roles : [];
        $isAdmin = in_array('administrator', $userRoles) ? true : false;
        $isRider = in_array('rider', $userRoles) ? true : false;

        $courierData     = isset($request['courierData']) ? stripslashes_deep($request['courierData']) : '';
        $courier     = isset($courierData['courier']) ? sanitize_text_field($courierData['courier']) : '';


        $app_response = apply_filters('cstore_send_to_courier_' . $courier, $courierData);

        $response['posts'] = $app_response;


        die(wp_json_encode($response));
    }












    /**
     * Thumbnail of an image, for store staff - mainly restricted images in
     * uploads/combostore, whose URL is blocked so an <img> cannot show them.
     * The dashboard fetches this with its token and shows the result as a blob.
     *
     * Body: { id, size? (px, 64-800, default 400) }. Streams the image scaled
     * to fit size × size, or the original when no image editor is available
     * and the file is under 5 MB.
     *
     * @param WP_REST_Request $request Post data.
     */
    public function media_preview($request)
    {
        $auth = $this->license_request_user($request);
        if (is_wp_error($auth)) return $auth;
        if (!$auth['is_staff']) {
            return new WP_Error('forbidden', 'Only store staff can preview media', array('status' => 403));
        }

        $id = isset($request['id']) ? absint($request['id']) : 0;
        $size = isset($request['size']) ? min(800, max(64, absint($request['size']))) : 400;

        $post = $id ? get_post($id) : null;
        $file = $post && $post->post_type === 'attachment' ? get_attached_file($id) : '';

        if (!$file || !file_exists($file)) {
            return new WP_Error('not_found', 'Media not found', array('status' => 404));
        }

        $mime = get_post_mime_type($id);
        if (strpos((string) $mime, 'image/') !== 0) {
            return new WP_Error('not_an_image', 'Only images have a preview', array('status' => 400));
        }

        nocache_headers();
        header('Cache-Control: private, max-age=300');
        header('X-Content-Type-Options: nosniff');

        $editor = wp_get_image_editor($file);
        if (!is_wp_error($editor)) {
            $editor->resize($size, $size, false);
            $streamed = $editor->stream();
            if (!is_wp_error($streamed)) exit;
        }

        if (filesize($file) > 5 * MB_IN_BYTES) {
            return new WP_Error('too_large', 'No preview for this image', array('status' => 415));
        }

        header('Content-Type: ' . $mime);
        header('Content-Length: ' . filesize($file));
        readfile($file);
        exit;
    }


    /**
     * The download files of the signed-in customer's orders, with signed
     * download links (see ComboStoreDownloads). Only orders that are theirs and
     * completed or paid have downloads; staff may ask for any order.
     *
     * Body: { order_ids: [..] } (up to 100). Response: { downloads: { order_id: [..] } }
     *
     * @param WP_REST_Request $request Post data.
     */
    public function get_order_downloads($request)
    {
        $auth = $this->license_request_user($request);
        if (is_wp_error($auth)) return $auth;

        $order_ids = isset($request['order_ids']) ? (array) $request['order_ids'] : [];

        $ComboStoreDownloads = new ComboStoreDownloads();
        $downloads = $ComboStoreDownloads->get_downloads_for_orders($order_ids, $auth['user']->ID, $auth['is_staff']);

        die(wp_json_encode(['downloads' => (object) $downloads]));
    }


    /**
     * Run subscription renewals now (staff). The daily job does the same.
     *
     * Body: { subscription_ids?: [..] } - given, those subscriptions are billed
     * now whatever their date (the dashboard's "Create renewal order now");
     * omitted, every subscription that is due.
     *
     * @param WP_REST_Request $request Post data.
     */
    public function run_subscription_renewals($request)
    {
        $auth = $this->license_request_user($request);
        if (is_wp_error($auth)) return $auth;
        if (!$auth['is_staff']) {
            return new WP_Error('forbidden', 'Only store staff can run renewals', array('status' => 403));
        }

        $ids = isset($request['subscription_ids']) ? (array) $request['subscription_ids'] : [];

        $ComboStoreSubscriptions = new ComboStoreSubscriptions();
        $result = $ComboStoreSubscriptions->process_due_renewals($ids);

        die(wp_json_encode(['status' => 'success'] + $result));
    }


    /**
     * Stream a purchased file from a signed link made by get_order_downloads.
     *
     * @param WP_REST_Request $request Query: u, order, file, expires, sig.
     */
    public function download_file($request)
    {
        $ComboStoreDownloads = new ComboStoreDownloads();

        $file_id = $ComboStoreDownloads->verify_link($request->get_query_params());
        if (is_wp_error($file_id)) return $file_id;

        $streamed = $ComboStoreDownloads->stream($file_id);
        if (is_wp_error($streamed)) return $streamed;
    }


    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function get_medias($request)
    {
        // $token = $request->get_header('Authorization');


        // if (!$token) {
        //     return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        // }

        // // Remove "Bearer " prefix if present
        // $token = str_replace('Bearer ', '', $token);

        // // Decode the token
        // try {
        //     $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        // } catch (Exception $e) {
        //     return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        // }


        // $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        // if (!$user_id) {
        //     return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        // }



        // $user = get_user_by('id', $user_id);

        // if (!$user) {
        //     return new WP_Error('user_not_found', 'User not found', array('status' => 404));
        // }

        // $userRoles = isset($user->roles) ? $user->roles : [];
        // $isAdmin = in_array('administrator', $userRoles) ? true : false;


        $paged     = isset($request['paged']) ? absint($request['paged']) : 1;
        $per_page     = isset($request['per_page']) ? absint($request['per_page']) : 30;
        $orderby     = isset($request['orderby']) ? sanitize_text_field($request['orderby']) : "";
        $order     = isset($request['order']) ? sanitize_text_field($request['order']) : "";
        $keyword     = isset($request['keyword']) ? sanitize_text_field($request['keyword']) : "";

        /*
            Restricted media (uploads/combostore, marked _combostore_secure) is
            listed to store staff only: this endpoint is public, and the names
            of paid downloads should not be. `restricted` = "all" (default),
            "only" or "exclude"; anyone without a staff token gets "exclude".
        */
        $restricted = isset($request['restricted']) ? sanitize_key($request['restricted']) : 'all';
        $restricted = in_array($restricted, ['all', 'only', 'exclude'], true) ? $restricted : 'all';

        $is_staff = false;
        if ($request->get_header('Authorization')) {
            $auth = $this->license_request_user($request);
            $is_staff = !is_wp_error($auth) && $auth['is_staff'];
        }
        if (!$is_staff) {
            $restricted = 'exclude';
        }


        $query_args = [];

        $query_args['post_type'] = 'attachment';
        $query_args['post_status'] = 'inherit';

        if ($restricted === 'only') {
            $query_args['meta_query'] = [['key' => '_combostore_secure', 'value' => '1']];
        } elseif ($restricted === 'exclude') {
            $query_args['meta_query'] = [['key' => '_combostore_secure', 'compare' => 'NOT EXISTS']];
        }

        if (!empty($paged)) {
            $query_args['paged'] = $paged;
        }
        if (!empty($per_page)) {
            $query_args['posts_per_page'] = $per_page;
        }

        // if (!empty($orderby)) {
        //     $query_args['orderby'] = $orderby;
        // }
        if (!empty($keyword)) {
            $query_args['s'] = $keyword;
        }




        $posts = [];
        $wp_query = new WP_Query($query_args);
        if ($wp_query->have_posts()) :
            while ($wp_query->have_posts()) :
                $wp_query->the_post();
                $post_data = get_post(get_the_id());
                $post_id = $post_data->ID;


                $posts[] = [
                    "title" => $post_data->post_title,
                    "src" => wp_get_attachment_url($post_id),
                    "id" => $post_id,
                    "mime" => $post_data->post_mime_type,
                    /* Its src returns 403; it is a file reference, not something to display. */
                    "restricted" => (bool) get_post_meta($post_id, '_combostore_secure', true),
                ];
            endwhile;
            wp_reset_query();
            wp_reset_postdata();
        endif;



        /* The picker shows a count and pages; these were never sent. */
        $response['total'] = (int) $wp_query->found_posts;
        $response['max_pages'] = (int) $wp_query->max_num_pages;
        $response['posts'] = $posts;

        die(wp_json_encode($response));
    }


    /**
     * One media item with everything the dashboard's edit screen shows (staff).
     *
     * Body: { id }. Response: { success, media: { id, title, alt, caption,
     * description, slug, src, mime, file_name, file_size, width, height, date,
     * modified, author, parent, restricted } }.
     *
     * @param WP_REST_Request $request Post data.
     */
    public function get_media($request)
    {
        $auth = $this->license_request_user($request);
        if (is_wp_error($auth)) return $auth;
        if (!$auth['is_staff']) {
            return new WP_Error('forbidden', 'Only store staff can edit media', array('status' => 403));
        }

        $id = isset($request['id']) ? absint($request['id']) : 0;
        $post = $id ? get_post($id) : null;
        if (!$post || $post->post_type !== 'attachment') {
            return new WP_Error('not_found', 'Media not found', array('status' => 404));
        }

        die(wp_json_encode(['success' => true, 'media' => $this->media_details($post)]));
    }


    /**
     * Save a media item's title, alt text, caption and description (staff).
     * The file itself is not changed.
     *
     * Body: { id, title?, alt?, caption?, description? } - only the fields sent
     * are changed. Response: { success, message, media }.
     *
     * @param WP_REST_Request $request Post data.
     */
    public function update_media($request)
    {
        $auth = $this->license_request_user($request);
        if (is_wp_error($auth)) return $auth;
        if (!$auth['is_staff']) {
            return new WP_Error('forbidden', 'Only store staff can edit media', array('status' => 403));
        }

        $id = isset($request['id']) ? absint($request['id']) : 0;
        $post = $id ? get_post($id) : null;
        if (!$post || $post->post_type !== 'attachment') {
            return new WP_Error('not_found', 'Media not found', array('status' => 404));
        }

        $update = ['ID' => $id];
        if (isset($request['title'])) {
            $update['post_title'] = sanitize_text_field($request['title']);
        }
        if (isset($request['caption'])) {
            $update['post_excerpt'] = wp_kses_post($request['caption']);
        }
        if (isset($request['description'])) {
            $update['post_content'] = wp_kses_post($request['description']);
        }

        if (count($update) > 1) {
            $result = wp_update_post(wp_slash($update), true);
            if (is_wp_error($result)) {
                die(wp_json_encode(['success' => false, 'message' => $result->get_error_message()]));
            }
        }

        if (isset($request['alt'])) {
            $alt = sanitize_text_field($request['alt']);
            if ($alt === '') {
                delete_post_meta($id, '_wp_attachment_image_alt');
            } else {
                update_post_meta($id, '_wp_attachment_image_alt', wp_slash($alt));
            }
        }

        die(wp_json_encode([
            'success' => true,
            'message' => 'Media updated',
            'media'   => $this->media_details(get_post($id)),
        ]));
    }


    /**
     * Save an image made in the dashboard's image editor (staff).
     *
     * Body: { id, mode: "copy" | "replace", image (base64, a data: URL is
     * fine), mime: image/jpeg | image/png | image/webp }.
     *
     * - copy: a new attachment next to the original ("<name>-edited.<ext>"),
     *   with the original's alt text, caption and description. The original
     *   is not touched.
     * - replace: the original file is overwritten in place - same path, same
     *   URL, so products using it show the edit. The previous file is kept as
     *   "<name>-backup-<date>.<ext>" (the last 5, listed in the
     *   _cstore_edit_backups meta) and the thumbnails are regenerated. The
     *   format must stay the original's, or the URL would change.
     *
     * Restricted (secure) files are refused: they are downloads, not images
     * shown on the store, and the editor cannot load them.
     *
     * Response: { success, mode, media } - media is the saved attachment.
     *
     * @param WP_REST_Request $request Post data.
     */
    public function save_media_edit($request)
    {
        $auth = $this->license_request_user($request);
        if (is_wp_error($auth)) return $auth;
        if (!$auth['is_staff']) {
            return new WP_Error('forbidden', 'Only store staff can edit media', array('status' => 403));
        }

        $id = isset($request['id']) ? absint($request['id']) : 0;
        $post = $id ? get_post($id) : null;
        if (!$post || $post->post_type !== 'attachment') {
            return new WP_Error('not_found', 'Media not found', array('status' => 404));
        }
        if (get_post_meta($id, '_combostore_secure', true)) {
            return new WP_Error('restricted', 'Restricted files cannot be edited', array('status' => 400));
        }

        $mode = isset($request['mode']) ? sanitize_key($request['mode']) : '';
        if (!in_array($mode, ['copy', 'replace'], true)) {
            return new WP_Error('bad_mode', 'mode must be "copy" or "replace"', array('status' => 400));
        }

        $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        $mime = isset($request['mime']) ? strtolower(sanitize_text_field($request['mime'])) : '';
        if (!isset($extensions[$mime])) {
            return new WP_Error('bad_type', 'Only JPEG, PNG and WebP can be saved', array('status' => 400));
        }

        $data = (string) ($request['image'] ?? '');
        if (strpos($data, 'base64,') !== false) {
            $data = substr($data, strpos($data, 'base64,') + 7);
        }
        $bytes = base64_decode($data, true);
        if ($bytes === false || $bytes === '') {
            return new WP_Error('bad_image', 'The image data could not be read', array('status' => 400));
        }
        if (strlen($bytes) > 20 * MB_IN_BYTES) {
            return new WP_Error('too_large', 'The edited image is over 20 MB', array('status' => 413));
        }

        /* What was sent must really be an image of the type it claims. */
        $info = @getimagesizefromstring($bytes);
        if (!$info || ($info['mime'] ?? '') !== $mime) {
            return new WP_Error('bad_image', 'The data is not a valid ' . $extensions[$mime] . ' image', array('status' => 400));
        }

        $file = get_attached_file($id);
        if (!$file || !file_exists($file)) {
            return new WP_Error('file_missing', 'The original file is missing', array('status' => 404));
        }
        $dir = dirname($file);

        if (!function_exists('wp_generate_attachment_metadata')) {
            require_once ABSPATH . 'wp-admin/includes/image.php';
        }

        /* Keep the saved file's name: WordPress would otherwise rename an
           image over 2560px to "-scaled" and point the attachment at that. */
        add_filter('big_image_size_threshold', '__return_false');

        if ($mode === 'copy') {
            $base = pathinfo($file, PATHINFO_FILENAME);
            $base = preg_replace('/-(scaled|edited(-\d+)?)$/', '', $base);
            $new_file = $dir . '/' . wp_unique_filename($dir, $base . '-edited.' . $extensions[$mime]);

            if (file_put_contents($new_file, $bytes) === false) {
                remove_filter('big_image_size_threshold', '__return_false');
                return new WP_Error('write_failed', 'Could not write the file', array('status' => 500));
            }

            $new_id = wp_insert_attachment([
                'post_author'    => $auth['user']->ID,
                'post_title'     => $post->post_title . ' (edited)',
                'post_content'   => $post->post_content,
                'post_excerpt'   => $post->post_excerpt,
                'post_mime_type' => $mime,
                'post_status'    => 'inherit',
            ], $new_file, 0, true);

            if (is_wp_error($new_id)) {
                @unlink($new_file);
                remove_filter('big_image_size_threshold', '__return_false');
                return new WP_Error('insert_failed', $new_id->get_error_message(), array('status' => 500));
            }

            $alt = get_post_meta($id, '_wp_attachment_image_alt', true);
            if ($alt !== '') update_post_meta($new_id, '_wp_attachment_image_alt', wp_slash($alt));

            wp_update_attachment_metadata($new_id, wp_generate_attachment_metadata($new_id, $new_file));
            remove_filter('big_image_size_threshold', '__return_false');

            die(wp_json_encode(['success' => true, 'mode' => 'copy', 'media' => $this->media_details(get_post($new_id))]));
        }

        /* replace */
        if ($post->post_mime_type !== $mime) {
            remove_filter('big_image_size_threshold', '__return_false');
            return new WP_Error('type_change', 'Replace keeps the original format (' . $post->post_mime_type . ') so its URL does not change', array('status' => 400));
        }

        $uploads = wp_get_upload_dir();
        $name = pathinfo($file, PATHINFO_FILENAME);
        $ext = pathinfo($file, PATHINFO_EXTENSION);
        $backup = $dir . '/' . wp_unique_filename($dir, $name . '-backup-' . gmdate('Ymd-His') . '.' . $ext);
        if (!@copy($file, $backup)) {
            remove_filter('big_image_size_threshold', '__return_false');
            return new WP_Error('backup_failed', 'Could not back up the original, nothing was changed', array('status' => 500));
        }

        $backups = get_post_meta($id, '_cstore_edit_backups', true);
        $backups = is_array($backups) ? $backups : [];
        $backups[] = ['file' => _wp_relative_upload_path($backup), 'date' => gmdate('c'), 'user' => $auth['user']->ID];
        while (count($backups) > 5) {
            $old = array_shift($backups);
            if (!empty($old['file'])) wp_delete_file(trailingslashit($uploads['basedir']) . $old['file']);
        }
        update_post_meta($id, '_cstore_edit_backups', $backups);

        /* The old thumbnails are regenerated from the new file below. */
        $meta = wp_get_attachment_metadata($id);
        if (!empty($meta['sizes']) && is_array($meta['sizes'])) {
            foreach ($meta['sizes'] as $size) {
                if (!empty($size['file'])) wp_delete_file($dir . '/' . $size['file']);
            }
        }

        if (file_put_contents($file, $bytes) === false) {
            @copy($backup, $file);
            remove_filter('big_image_size_threshold', '__return_false');
            return new WP_Error('write_failed', 'Could not write the file; the original was restored', array('status' => 500));
        }

        wp_update_attachment_metadata($id, wp_generate_attachment_metadata($id, $file));
        remove_filter('big_image_size_threshold', '__return_false');
        wp_update_post(['ID' => $id]); /* bumps the modified date */

        die(wp_json_encode(['success' => true, 'mode' => 'replace', 'media' => $this->media_details(get_post($id))]));
    }


    /**
     * The fields get_media and update_media return for one attachment.
     */
    private function media_details($post)
    {
        $id = $post->ID;
        $file = get_attached_file($id);
        $meta = wp_get_attachment_metadata($id);
        $author = get_userdata($post->post_author);
        $parent = $post->post_parent ? get_post($post->post_parent) : null;

        return [
            'id'          => $id,
            'title'       => $post->post_title,
            'alt'         => (string) get_post_meta($id, '_wp_attachment_image_alt', true),
            'caption'     => $post->post_excerpt,
            'description' => $post->post_content,
            'slug'        => $post->post_name,
            'src'         => wp_get_attachment_url($id),
            'mime'        => $post->post_mime_type,
            'file_name'   => $file ? wp_basename($file) : '',
            'file_size'   => ($file && file_exists($file)) ? (int) filesize($file) : (int) ($meta['filesize'] ?? 0),
            'width'       => (int) ($meta['width'] ?? 0),
            'height'      => (int) ($meta['height'] ?? 0),
            'date'        => get_post_time('c', true, $post),
            'modified'    => get_post_modified_time('c', true, $post),
            'author'      => $author ? ['id' => $author->ID, 'name' => $author->display_name] : null,
            'parent'      => $parent ? ['id' => $parent->ID, 'title' => $parent->post_title, 'type' => $parent->post_type] : null,
            /* Its src returns 403; the dashboard shows it through media_preview. */
            'restricted'  => (bool) get_post_meta($id, '_combostore_secure', true),
        ];
    }


    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function get_post($request)
    {        // $token = $request->get_header('Authorization');


        // if (!$token) {
        //     return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        // }

        // // Remove "Bearer " prefix if present
        // $token = str_replace('Bearer ', '', $token);

        // // Decode the token
        // try {
        //     $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        // } catch (Exception $e) {
        //     return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        // }


        // $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        // if (!$user_id) {
        //     return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        // }



        // $user = get_user_by('id', $user_id);

        // if (!$user) {
        //     return new WP_Error('user_not_found', 'User not found', array('status' => 404));
        // }

        // $userRoles = isset($user->roles) ? $user->roles : [];
        // $isAdmin = in_array('administrator', $userRoles) ? true : false;

        $response = [];
        $user_id = 1;
        /* By id: the dashboard's post editor (staff only, drafts included). The storefront asks by slug. */
        if (empty($request['slug']) && !empty($request['id'])) {
            return $this->get_post_for_edit($request);
        }
        /* Decoded first: sanitize_text_field() strips percent-encoded characters, so a Bangla slug
           (sent encoded by the storefront) came out empty. get_page_by_path() encodes it again. */
        $post_slug     = isset($request['slug']) ? sanitize_text_field(rawurldecode($request['slug'])) : "";

        if (!$post_slug) {

            die(wp_json_encode($response));
        }

        $post = get_page_by_path($post_slug, OBJECT, 'page'); // Change 'post' to your post type if it's not 'post'
        $post_id = isset($post->ID) ? $post->ID : "";

        if (empty($post_id)) {
            $post = get_page_by_path($post_slug, OBJECT, 'post'); // Change 'post' to your post type if it's not 'post'

        }
        $post_id = isset($post->ID) ? $post->ID : "";

        /* A slug the post used to have (Automation > Translate slugs): the storefront redirects to the new one. */
        $slug_moved = false;
        if (empty($post_id)) {
            $post = ComboStoreEnglishSlugs::find_by_old_slug($post_slug, 'post');
            $post_id = $post ? $post->ID : "";
            $slug_moved = (bool) $post;
        }



        $prams = [];
        $prams['object_id'] = $post_id;
        $prams['userid'] = $user_id;

        // $ComboStoreViews = new ComboStoreViews();
        // $viewCount = $ComboStoreViews->get_object_view_count($prams);

        // $ComboStoreLove = new ComboStoreLove();
        // $loveCount = $ComboStoreLove->total_loved($prams);
        // $loved = $ComboStoreLove->has_loved($prams);



        $promptData = [];

        $postData = get_post($post_id);


        $post_thumbnail_url = get_the_post_thumbnail_url($post_id);
        $post_thumbnail_id = get_post_thumbnail_id($post_id);


        $featured = get_post_meta($post_id, 'featured', true);
        $author_id = isset($postData->post_author) ? $postData->post_author : null;
        $post_type = isset($postData->post_type) ? $postData->post_type : null;
        $author_name = isset($author_id) ? get_the_author_meta("display_name", $author_id) : null;
        $avatar_url = isset($author_id) ? get_avatar_url($author_id, ["size" => 40]) : null;

        $author =  ["name" => $author_name, "id" => $author_id, "avatar" => $avatar_url];



        $gallery = get_post_meta($post_id, 'gallery', true);
        $gallery = $gallery ? $gallery : [];


        $addons = get_post_meta($post_id, 'addons', true);
        $addons = $addons ? $addons : [];

        $downloads = get_post_meta($post_id, 'downloads', true);
        $downloads = $downloads ? $downloads : [];

        $downloadCount = get_post_meta($post_id, 'downloadCount', true);
        $voteCount = get_post_meta($post_id, 'voteCount', true);
        // $loveCount = get_post_meta($post_id, 'loveCount', true);
        // $viewCount = get_post_meta($post_id, 'viewCount', true);
        $faq = get_post_meta($post_id, 'faq', true);
        $faq = $faq ? $faq : [];

        $relatedPrompts = get_post_meta($post_id, 'relatedPrompts', true);
        $relatedPrompts = $relatedPrompts ? $relatedPrompts : [];

        $variations = get_post_meta($post_id, 'variations', true);
        $variations = $variations ? $variations : [];



        $categories = get_the_terms($post_id, 'category');
        $categories = $categories ? $categories : [];

        $tags = get_the_terms($post_id, 'post_tag');
        $tags = $tags ? $tags : [];


        $categoriesData = [];
        foreach ($categories as $index => $category) {

            $categoriesData[$index] = [
                "term_id" => $category->term_id,
                "name" => $category->name,
                "slug" => $category->slug,
            ];
        }


        // $tagsData = [];
        // foreach ($tags as $index => $tag) {

        //     $tagsData[$index] = $tag->name;
        // }

        // $modelsData = [];
        // foreach ($models as $index => $model) {

        //     $modelsData[$index] = [
        //         "term_id" => $model->term_id,
        //         "name" => $model->name
        //     ];
        // }

        $content = isset($postData->post_content) ? $postData->post_content : null;


        $Parsedown = new Parsedown();
        $post_content_html = $Parsedown->text($content);



        $content_html = apply_filters('the_content', $post_content_html); // Also runs do_blocks() and other filters
        // OR just:
        //$content_html = do_blocks($content);

        $promptData = [
            "id" => isset($postData->ID) ? $postData->ID : null,
            "title" => isset($postData->post_title) ? $postData->post_title : null,
            "slug" => isset($postData->post_name) ? $postData->post_name : null,
            "slug_moved" => $slug_moved,
            "content" => $content_html,
            "post_content_html" => isset($post_content_html) ? $post_content_html : '',

            "post_status" => isset($postData->post_status) ? $postData->post_status : null,
            "post_type" => isset($postData->post_type) ? $postData->post_type : null,
            "excerpt" => isset($postData->post_excerpt) ? $postData->post_excerpt : null,
            "post_date" => isset($postData->post_date) ? $postData->post_date : null,
            "post_thumbnail" => [
                'id' => $post_thumbnail_id,
                'src' => $post_thumbnail_url
            ],
            "post_thumbnail_url" => $post_thumbnail_url,
            "featured" => $featured,
            "author" => $author,

            "categories" => $categoriesData ?? [],
            "tags" => $tagsData ?? [],

            "gallery" => $gallery,
            "related_posts" => $relatedPrompts,
        ];


        $response['post'] = $promptData;


        die(wp_json_encode($response));
    }

    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function get_page($request)
    {


        // $token = $request->get_header('Authorization');


        // if (!$token) {
        //     return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        // }

        // // Remove "Bearer " prefix if present
        // $token = str_replace('Bearer ', '', $token);

        // // Decode the token
        // try {
        //     $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        // } catch (Exception $e) {
        //     return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        // }


        // $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        // if (!$user_id) {
        //     return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        // }



        // $user = get_user_by('id', $user_id);

        // if (!$user) {
        //     return new WP_Error('user_not_found', 'User not found', array('status' => 404));
        // }

        // $userRoles = isset($user->roles) ? $user->roles : [];
        // $isAdmin = in_array('administrator', $userRoles) ? true : false;

        $response = [];
        $user_id = 1;
        /* Decoded first: sanitize_text_field() strips percent-encoded characters, so a Bangla slug
           (sent encoded by the storefront) came out empty. get_page_by_path() encodes it again. */
        $slug     = isset($request['path']) ? sanitize_text_field(rawurldecode($request['path'])) : '';
        $id     = isset($request['id']) ? sanitize_text_field($request['id']) : '';
        $post_type     = isset($request['post_type']) ? sanitize_text_field($request['post_type']) : '';



        $postData = null;
        $promptData = [];
        if ($slug) {


            $slug = str_replace('', '/', $slug); // Replace spaces with hyphens

            if ($slug == "home") {
                $front_page_id = get_option('page_on_front');
                $postData = get_post($front_page_id);
            } else {
                $postData = get_page_by_path($slug, OBJECT, 'page');
            }

            /* An asked-for post type wins; otherwise a blog post at that path, only when no page has it.
               (This used to overwrite the page found above, so builder pages came back empty.) */
            if ($post_type) {
                $postData = get_page_by_path($slug, OBJECT, $post_type);
            } elseif (empty($postData)) {
                $postData = get_page_by_path($slug, OBJECT, 'post');
            }
            /* A blog post that used to have this slug. */
            if (empty($postData) && (!$post_type || $post_type === 'post')) {
                $postData = ComboStoreEnglishSlugs::find_by_old_slug($slug, 'post');
            }
        } else {

            if (!$id) {
                die(wp_json_encode($response));
            }

            $postData = get_post($id);
        }


        if (!isset($postData->ID)) {

            die(wp_json_encode($response));
        }

        // $args = array(
        //     'name'           => $slug,
        //     'post_type'      => 'page',
        //     'post_status'    => 'publish',
        //     'posts_per_page' => 1
        // );
        // $postsData = get_posts($args);

        // $postData = isset($postsData[0]) ? $postsData[0] : null;
        $css = get_post_meta($postData->ID, 'css');
        /* The builder's page settings (see update_page); an object even when empty, so the client can spread it. */
        $page_meta = isset($postData->ID) ? get_post_meta($postData->ID, 'page_meta', true) : [];


        $promptData = [
            "id" => isset($postData->ID) ? $postData->ID : null,
            "title" => isset($postData->post_title) ? $postData->post_title : null,
            "content" => isset($postData->post_content) ? $postData->post_content : null,
            "post_status" => isset($postData->post_status) ? $postData->post_status : null,
            "post_type" => isset($postData->post_type) ? $postData->post_type : null,
            "excerpt" => isset($postData->post_excerpt) ? $postData->post_excerpt : null,
            "css" => $css,
            "meta" => (object) (is_array($page_meta) ? $page_meta : []),
        ];




        $response = $promptData;


        die(wp_json_encode($response));
    }










    /**
     * The roles of the user whose token came with the request.
     *
     * For public endpoints that only show more to some users: a missing,
     * invalid or expired token is an anonymous visitor, never an error, so a
     * stale token left in the storefront cannot break a public page.
     *
     * @param WP_REST_Request $request
     * @return string[]
     */
    /**
     * Null for staff who may change shipping zones and methods, otherwise the
     * error to return: 401 without a valid token, 403 for anyone else.
     */
    private function shipping_staff_only($request)
    {
        $roles = $this->request_user_roles($request);
        if (!$roles) {
            return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        }
        if (!array_intersect($roles, ['administrator', 'store_manager', 'shop_manager'])) {
            return new WP_Error('forbidden', 'You are not allowed to change shipping zones or methods.', array('status' => 403));
        }
        return null;
    }

    private function request_user_roles($request)
    {
        $token = $request->get_header('Authorization');

        if (!$token) {
            return [];
        }

        try {
            $decoded_token = JWT::decode(str_replace('Bearer ', '', $token), new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        } catch (Exception $e) {
            return [];
        }

        $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;
        $user = $user_id ? get_user_by('id', $user_id) : false;

        return ($user && isset($user->roles)) ? (array) $user->roles : [];
    }
    /**
     * The lowest and highest effective price (sale price when set, else
     * regular price) among published, listed products, optionally within
     * category slugs (`categories`) - the bounds of the grid filters' price
     * field (postGridFilters). { min, max }, both 0 when there are none.
     *
     * @param WP_REST_Request $request Post data.
     */
    public function get_price_range($request)
    {
        global $wpdb;

        $categories = isset($request['categories']) ? array_values(array_filter(array_map('sanitize_title', (array) $request['categories']))) : [];

        $args = [
            'post_type' => 'cmb_product',
            'post_status' => 'publish',
            'posts_per_page' => -1,
            'fields' => 'ids',
            'no_found_rows' => true,
            'tax_query' => [[
                'taxonomy' => 'product_visibility',
                'field'    => 'slug',
                'terms'    => ['exclude-from-search', 'exclude-from-catalog'],
                'operator' => 'NOT IN',
            ]],
        ];
        if ($categories) {
            $args['tax_query'][] = ['taxonomy' => 'product_cat', 'field' => 'slug', 'terms' => $categories, 'operator' => 'IN'];
        }

        $ids = array_map('absint', (new WP_Query($args))->posts);
        if (!$ids) return ['min' => 0, 'max' => 0];

        $placeholders = implode(',', array_fill(0, count($ids), '%d'));
        $row = $wpdb->get_row($wpdb->prepare(
            "SELECT MIN(CASE WHEN sale_price > 0 THEN sale_price ELSE regular_price END) AS min_price,
                    MAX(CASE WHEN sale_price > 0 THEN sale_price ELSE regular_price END) AS max_price
             FROM {$wpdb->prefix}cstore_products WHERE product_id IN ($placeholders)",
            $ids
        ), ARRAY_A);

        return ['min' => (float) ($row['min_price'] ?? 0), 'max' => (float) ($row['max_price'] ?? 0)];
    }


    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function get_posts($request)
    {
        // $token = $request->get_header('Authorization');


        // if (!$token) {
        //     return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        // }

        // // Remove "Bearer " prefix if present
        // $token = str_replace('Bearer ', '', $token);

        // // Decode the token
        // try {
        //     $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        // } catch (Exception $e) {
        //     return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        // }


        // $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        // if (!$user_id) {
        //     return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        // }



        // $user = get_user_by('id', $user_id);

        // if (!$user) {
        //     return new WP_Error('user_not_found', 'User not found', array('status' => 404));
        // }

        // $userRoles = isset($user->roles) ? $user->roles : [];
        // $isAdmin = in_array('administrator', $userRoles) ? true : false;

        // $user_id = 1;

        $body = $request->get_body();


        error_log($body);
        $body_arr = json_decode($body, true);

        $post_type     = isset($request['post_type']) ? stripslashes_deep($request['post_type']) : ['post'];

        $paged     = isset($request['paged']) ? absint($request['paged']) : 1;
        $orderby     = isset($request['orderby']) ? sanitize_text_field($request['orderby']) : "date";
        $order     = isset($request['order']) ? sanitize_text_field($request['order']) : "DESC";
        $keyword     = isset($request['keyword']) ? sanitize_text_field($request['keyword']) : "";
        $category     = isset($request['category']) ? sanitize_text_field($request['category']) : "";
        $categories     = isset($request['categories']) ? stripslashes_deep($request['categories']) : [];
        $taxQuery     = isset($request['taxQuery']) ? ($request['taxQuery']) : [];

        $posts_per_page     = isset($request['posts_per_page']) ? absint($request['posts_per_page']) : 20;
        $brand     = isset($request['brand']) ? sanitize_text_field($request['brand']) : '';
        $brands     = isset($request['brands']) ? stripslashes_deep($request['brands']) : [];
        $tag     = isset($request['tag']) ? sanitize_text_field($request['tag']) : "";
        $tags     = isset($request['tags']) ? stripslashes_deep($request['tags']) : [];
        $tag__in     = isset($request['tag__in']) ? sanitize_text_field($request['tag__in']) : '';
        $category__in     = isset($request['category__in']) ? sanitize_text_field($request['category__in']) : '';
        $post__in     = isset($request['post__in']) ? stripslashes_deep($request['post__in']) : [];
        $post__not_in     = isset($request['post__not_in']) ? stripslashes_deep($request['post__not_in']) : [];
        $stock_status     = isset($request['stock_status']) ? stripslashes_deep($request['stock_status']) : null;


        error_log($tag__in);

        /*
            The storefront's grid filters (postGridFilters): filter_categories
            narrows the grid to these category slugs on top of its own query and
            an archive's term (both must match), and min_price / max_price limit
            products by their effective price (sale price when set, else regular
            price), which lives in cstore_products.
        */
        $filter_categories = isset($request['filter_categories']) ? array_values(array_filter(array_map('sanitize_title', (array) $request['filter_categories']))) : [];
        $min_price = isset($request['min_price']) && $request['min_price'] !== '' && is_numeric($request['min_price']) ? floatval($request['min_price']) : null;
        $max_price = isset($request['max_price']) && $request['max_price'] !== '' && is_numeric($request['max_price']) ? floatval($request['max_price']) : null;













        $query_args = [];
        $meta_query = [];
        $tax_query = [];


        if (in_array('post', $post_type)) {
            if (!empty($category)) {
                $tax_query[] = array(
                    'taxonomy' => 'category',
                    'field'    => 'term_id',
                    'terms'    => [$category],
                    'operator'    => 'IN',
                );
            }


            if (!empty($categories)) {
                $tax_query[] = array(
                    'taxonomy' => 'category',
                    'field'    => 'slug',
                    'terms'    => $categories,
                    'operator'    => 'IN',
                );
            }

            if (!empty($filter_categories)) {
                $tax_query[] = array(
                    'taxonomy' => 'category',
                    'field'    => 'slug',
                    'terms'    => $filter_categories,
                    'operator'    => 'IN',
                );
            }
        }
        if (in_array('cmb_product', $post_type)) {

            if (!empty($filter_categories)) {
                $tax_query[] = array(
                    'taxonomy' => 'product_cat',
                    'field'    => 'slug',
                    'terms'    => $filter_categories,
                    'operator'    => 'IN',
                );
            }

            if ($min_price !== null || $max_price !== null) {
                global $wpdb;
                $effective = "(CASE WHEN sale_price > 0 THEN sale_price ELSE regular_price END)";
                $where = ['1=1'];
                $values = [];
                if ($min_price !== null) {
                    $where[] = "$effective >= %f";
                    $values[] = $min_price;
                }
                if ($max_price !== null) {
                    $where[] = "$effective <= %f";
                    $values[] = $max_price;
                }
                $matched = array_map('absint', $wpdb->get_col($wpdb->prepare(
                    "SELECT product_id FROM {$wpdb->prefix}cstore_products WHERE " . implode(' AND ', $where),
                    $values
                )));
                $wanted = !empty($post__in) ? array_map('absint', (array) $post__in) : null;
                $post__in = $wanted === null ? $matched : array_values(array_intersect($wanted, $matched));
                /* No match must mean no products, not "no restriction". */
                if (empty($post__in)) $post__in = [0];
            }

            if ($stock_status) {

                $meta_query[] = array(
                    'key' => 'stock_status',
                    'value'    => $stock_status,
                    'operator'    => '=',
                );
            }

            if (!empty($tag)) {
                $tax_query[] = array(
                    'taxonomy' => 'product_tag',
                    'field'    => 'slug',
                    'terms'    => [$tag],
                    'operator'    => 'IN',
                );
            }
            if (!empty($tags)) {
                $tax_query[] = array(
                    'taxonomy' => 'product_tag',
                    'field'    => 'slug',
                    'terms'    => $tags,
                    'operator'    => 'IN',
                );
            }
            //Hello

            if (!empty($brand)) {
                $tax_query[] = array(
                    'taxonomy' => 'product_brand',
                    'field'    => 'slug',
                    'terms'    => [$brand],
                    'operator'    => 'IN',
                );
            }
            if (!empty($brands)) {
                $tax_query[] = array(
                    'taxonomy' => 'product_brand',
                    'field'    => 'slug',
                    'terms'    => $brands,
                    'operator'    => 'IN',
                );
            }



            if (!empty($category)) {
                $tax_query[] = array(
                    'taxonomy' => 'product_cat',
                    'field'    => 'slug',
                    'terms'    => [$category],
                    'operator'    => 'IN',
                );
            }

            if (!empty($categories)) {
                $tax_query[] = array(
                    'taxonomy' => 'product_cat',
                    'field'    => 'slug',
                    'terms'    => $categories,
                    'operator'    => 'IN',
                );
            }
            $tax_query[] = array(
                'taxonomy' => 'product_visibility',
                'field'    => 'slug',
                'terms'    => ['exclude-from-search', 'exclude-from-catalog'],
                'operator'    => 'NOT IN',
            );
        }










        /*
            tag__in: comma separated tag ids, or {currentPostTagsIn} for the tags
            of the post or product being viewed (currentView.id, sent by the
            storefront's post grid), which is itself left out of the results.
            Products are tagged with product_tag, blog posts with post_tag, so
            this is a tax_query and not WP_Query's own tag__in (post_tag only).
        */
        if ($tag__in !== '') {
            $tag_taxonomies = [];
            if (in_array('post', (array) $post_type)) $tag_taxonomies[] = 'post_tag';
            if (in_array('cmb_product', (array) $post_type)) $tag_taxonomies[] = 'product_tag';

            if ($tag__in === '{currentPostTagsIn}') {
                $current_view = isset($request['currentView']) ? (array) $request['currentView'] : [];
                $current_id = isset($current_view['id']) ? absint($current_view['id']) : 0;
                $tag_ids = $current_id && $tag_taxonomies ? wp_get_object_terms($current_id, $tag_taxonomies, ['fields' => 'ids']) : [];
                $tag_ids = is_wp_error($tag_ids) ? [] : $tag_ids;

                if ($current_id) {
                    $post__not_in = array_merge((array) $post__not_in, [$current_id]);
                    /* WP_Query ignores post__not_in when post__in is set. */
                    if (!empty($post__in)) {
                        $post__in = array_values(array_diff(array_map('absint', (array) $post__in), [$current_id])) ?: [0];
                    }
                }

                /* No tags means nothing is related, not "no restriction". */
                if (empty($tag_ids)) $post__in = [0];
            } else {
                $tag_ids = array_filter(array_map('absint', explode(',', $tag__in)));
            }

            if (!empty($tag_ids) && $tag_taxonomies) {
                $tag_query = ['relation' => 'OR'];
                foreach ($tag_taxonomies as $tag_taxonomy) {
                    $tag_query[] = array(
                        'taxonomy' => $tag_taxonomy,
                        'field'    => 'term_id',
                        'terms'    => array_values($tag_ids),
                        'operator'    => 'IN',
                    );
                }
                $tax_query[] = $tag_query;
            }
        }

        /*
            category__in: comma separated category ids, or {currentPostCategoryIn} for the categories
            of the post or product being viewed (currentView.id, sent by the
            storefront's post grid), which is itself left out of the results.
            Products are tagged with product_tag, blog posts with post_tag, so
            this is a tax_query and not WP_Query's own category__in (post_tag only).
        */
        if ($category__in !== '') {
            $category_taxonomies = [];
            if (in_array('post', (array) $post_type)) $category_taxonomies[] = 'post_tag';
            if (in_array('cmb_product', (array) $post_type)) $category_taxonomies[] = 'product_tag';

            if ($category__in === '{currentPostCategoryIn}') {
                $current_view = isset($request['currentView']) ? (array) $request['currentView'] : [];
                $current_id = isset($current_view['id']) ? absint($current_view['id']) : 0;
                $category_ids = $current_id && $category_taxonomies ? wp_get_object_terms($current_id, $category_taxonomies, ['fields' => 'ids']) : [];
                $category_ids = is_wp_error($category_ids) ? [] : $category_ids;

                if ($current_id) {
                    $post__not_in = array_merge((array) $post__not_in, [$current_id]);
                    /* WP_Query ignores post__not_in when post__in is set. */
                    if (!empty($post__in)) {
                        $post__in = array_values(array_diff(array_map('absint', (array) $post__in), [$current_id])) ?: [0];
                    }
                }

                /* No categories means nothing is related, not "no restriction". */
                if (empty($category_ids)) $post__in = [0];
            } else {
                $category_ids = array_filter(array_map('absint', explode(',', $category__in)));
            }

            if (!empty($category_ids) && $category_taxonomies) {
                $category_query = ['relation' => 'OR'];
                foreach ($category_taxonomies as $category_taxonomy) {
                    $category_query[] = array(
                        'taxonomy' => $category_taxonomy,
                        'field'    => 'term_id',
                        'terms'    => array_values($category_ids),
                        'operator'    => 'IN',
                    );
                }
                $tax_query[] = $category_query;
            }
        }











        if (!empty($taxQuery)) {
            $tax_query[] = $this->convert_tax_query($taxQuery);
        }







        $query_args['post_status'] = 'publish';

        /*
            This endpoint is public and the storefront uses it, so unpublished
            posts are only listed when an administrator asks for them by name
            (the dashboard's Posts screen sends post_status "any"). An admin
            browsing the shop, who sends no post_status, still sees only
            published posts.
        */
        $requested_status = isset($request['post_status']) ? sanitize_key($request['post_status']) : '';

        if ($requested_status && in_array($requested_status, ['any', 'publish', 'draft', 'pending', 'private', 'future'], true)) {
            if (in_array('administrator', $this->request_user_roles($request), true)) {
                $query_args['post_status'] = $requested_status;
            }
        }

        if (!empty($post_type)) {
            $query_args['post_type'] = $post_type;
        }

        if (!empty($keyword)) {
            $query_args['s'] = $keyword;
        }


        if (!empty($posts_per_page)) {
            $query_args['posts_per_page'] = $posts_per_page;
        }
        if (!empty($paged)) {
            $query_args['paged'] = $paged;
        }
        if (!empty($orderby)) {
            $query_args['orderby'] = $orderby;
        }
        if (!empty($order)) {
            $query_args['order'] = $order;
        }
        if (!empty($meta_query)) {
            $query_args['meta_query'] = $meta_query;
        }
        if (!empty($tax_query)) {
            $query_args['tax_query'] = $tax_query;
        }
        /* post__in / post__not_in were read above but never applied, so a
           query for given posts (e.g. a product's upsells) returned every post. */
        if (!empty($post__in)) {
            $query_args['post__in'] = array_map('absint', (array) $post__in);
        }
        if (!empty($post__not_in)) {
            $query_args['post__not_in'] = array_map('absint', (array) $post__not_in);
        }


        error_log(wp_json_encode($query_args));

        $wp_query = new WP_Query($query_args);


        $entries = [];

        if ($wp_query->have_posts()) :
            $count = 1;

            while ($wp_query->have_posts()) : $wp_query->the_post();

                $post_id = get_the_ID();
                $postData = get_post($post_id);
                $postAuthorID = isset($postData->post_author) ? $postData->post_author : null;

                $post_thumbnail_url = get_the_post_thumbnail_url($post_id);
                $featured = get_post_meta($post_id, 'featured', true);
                $author_name = isset($postAuthorID) ? get_the_author_meta("display_name", $postAuthorID) : null;
                $avatar_url = isset($postAuthorID) ? get_avatar_url($postAuthorID, ["size" => 40]) : null;

                $author_id = get_the_author_meta("ID", $postAuthorID);
                $author =  ["name" => $author_name, "id" => $author_id, "avatar" => $avatar_url];

                $gallery = get_post_meta($post_id, 'gallery', true);
                $gallery = $gallery ? $gallery : [];


                $addons = get_post_meta($post_id, 'addons', true);
                $addons = $addons ? $addons : [];


                $downloads = get_post_meta($post_id, 'downloads', true);

                $voteCount = get_post_meta($post_id, 'voteCount', true);
                // $viewCount = get_post_meta($post_id, 'viewCount', true);
                $downloadCount = get_post_meta($post_id, 'downloadCount', true);
                $faq = get_post_meta($post_id, 'faq', true);
                $relatedPrompts = get_post_meta($post_id, 'relatedPrompts', true);
                $variations = get_post_meta($post_id, 'variations', true);
                $variations = $variations ? $variations : [];

                $categories = get_the_terms($post_id, 'category');
                $categories = $categories ? $categories : [];

                $tags = get_the_terms($post_id, 'post_tag');
                $tags = $tags ? $tags : [];



                $categoriesData = [];
                foreach ($categories as $index => $category) {

                    $categoriesData[$index] = [
                        "term_id" => isset($category->term_id) ? $category->term_id : '',
                        "name" => isset($category->name) ? $category->name : '',
                        "slug" => isset($category->slug) ? $category->slug : '',
                    ];
                }


                $tagsData = [];
                foreach ($tags as $index => $tag) {

                    $tagsData[$index] = [
                        "term_id" => isset($tag->term_id) ? $tag->term_id : '',
                        "name" => isset($tag->name) ? $tag->name : '',
                        "slug" => isset($tag->slug) ? $tag->slug : '',
                    ];
                }

                // $prams = [];
                // $prams['object_id'] = $post_id;
                // $prams['userid'] = $user_id;

                // $ComboStoreViews = new ComboStoreViews();
                // $viewCount = $ComboStoreViews->get_object_view_count($prams);

                // $ComboStoreLove = new ComboStoreLove();
                // $loveCount = $ComboStoreLove->total_loved($prams);
                // $loved = $ComboStoreLove->has_loved($prams);

                $post_thumbnail = [
                    "id" => "",
                    "title" => "",
                    "src" => $post_thumbnail_url,
                ];

                if ($postData->post_type == 'post') {
                    $entries[] = [
                        "id" => isset($postData->ID) ? $postData->ID : null,
                        "title" => isset($postData->post_title) ? $postData->post_title : null,
                        "post_type" => isset($postData->post_type) ? $postData->post_type : null,

                        "slug" => isset($postData->post_name) ? $postData->post_name : null,
                        "content" => isset($postData->post_content) ? $postData->post_content : null,
                        "excerpt" => isset($postData->post_excerpt) ? $postData->post_excerpt : null,
                        "status" => isset($postData->post_status) ? $postData->post_status : null,
                        /* Site-local time (Settings > General timezone), "Y-m-d H:i:s". */
                        "date" => isset($postData->post_date) ? $postData->post_date : null,
                        "modified" => isset($postData->post_modified) ? $postData->post_modified : null,
                        "post_thumbnail" => !empty($post_thumbnail) ? $post_thumbnail : [],

                        "post_thumbnail_url" => $post_thumbnail_url,
                        "featured" => $featured,
                        "author" => $author,

                        "categories" => $categoriesData,
                        "tags" => $tagsData,

                        "gallery" => $gallery,
                        "addons" => $addons,
                        "downloads" => $downloads,
                        "voteCount" => !empty($voteCount) ? $voteCount : 0,
                        "viewCount" => !empty($viewCount) ? $viewCount : 0,
                        "loveCount" => !empty($loveCount) ? $loveCount : 0,
                        "downloadCount" => !empty($downloadCount) ? $downloadCount : 0,
                        // "loved" => $loved,
                        "faq" => $faq,
                        "relatedPrompts" => $relatedPrompts,
                        "variations" => $variations,
                    ];
                }





                if ($postData->post_type == 'cmb_product') {

                    $post_id = get_the_ID();
                    $postData = get_post($post_id);


                    $post_thumbnail_url = get_the_post_thumbnail_url($post_id);
                    $featured = get_post_meta($post_id, 'featured', true);
                    $sku = get_post_meta($post_id, 'sku', true);
                    $bulk_prices = get_post_meta($post_id, 'bulk_prices', true);
                    $price_type = get_post_meta($post_id, 'price_type', true);
                    $price_type = !empty($price_type) ? $price_type : 'simple';


                    $sale_price = get_post_meta($post_id, 'sale_price', true);
                    $regular_price = get_post_meta($post_id, 'regular_price', true);


                    $stock_status = get_post_meta($post_id, 'stock_status', true);
                    $stock_count = get_post_meta($post_id, 'stock_count', true);
                    $gallery = get_post_meta($post_id, 'gallery', true);
                    $addons = get_post_meta($post_id, 'addons', true);
                    $downloads = get_post_meta($post_id, 'downloads', true);

                    $faq = get_post_meta($post_id, 'faq', true);
                    $variations = get_post_meta($post_id, 'variations', true);
                    $attributes = get_post_meta($post_id, 'attributes', true);

                    $categories = get_the_terms($post_id, 'product_cat');
                    $categories = $categories ? $categories : [];

                    $tags = get_the_terms($post_id, 'product_tag');
                    $tags = $tags ? $tags : [];

                    $brands = get_the_terms($post_id, 'product_brand');
                    $brands = $brands ? $brands : [];

                    $visibility = get_the_terms($post_id, 'product_visibility');
                    $visibility = $visibility ? $visibility : [];




                    $categoriesData = [];
                    foreach ($categories as $index => $category) {



                        $categoriesData[$index] = [
                            "term_id" => $category->term_id,
                            "name" => $category->name,
                            "slug" => $category->slug,
                        ];
                    }

                    $visibilityData = [];
                    foreach ($visibility as $index => $category) {



                        $visibilityData[$index] = [
                            "name" => $category->name,
                            "slug" => $category->slug,
                        ];
                    }


                    $tagsData = [];
                    foreach ($tags as $index => $tag) {

                        $tagsData[$index] = [
                            "term_id" => $tag->term_id,
                            "name" => $tag->name
                        ];
                    }

                    $brandsData = [];
                    foreach ($brands as $index => $brand) {

                        $brandsData[$index] = [
                            "term_id" => $brand->term_id,
                            "name" => $brand->name
                        ];
                    }




                    $post_thumbnail = [
                        "id" => get_post_thumbnail_id($post_id),
                        "title" => "",
                        "src" => $post_thumbnail_url,
                    ];




                    $entry = [
                        "id" => isset($postData->ID) ? $postData->ID : null,
                        "post_type" => isset($postData->post_type) ? $postData->post_type : null,
                        "title" => isset($postData->post_title) ? $postData->post_title : null,
                        "slug" => isset($postData->post_name) ? $postData->post_name : null,
                        "status" => isset($postData->post_status) ? $postData->post_status : null,
                        "sku" => $sku,
                        "post_thumbnail" => !empty($post_thumbnail) ? $post_thumbnail : [],
                        "post_thumbnail_url" => $post_thumbnail_url,
                        "featured" => $featured,
                        "categories" => $categoriesData,
                        "tags" => $tagsData,
                        "brands" => $brandsData,
                        "visibility" => $visibilityData,

                    ];


                    $ComboStoreProduct = new ComboStoreProduct();

                    $product_data = $ComboStoreProduct->get_product(['product_id' => $postData->ID]);


                    $json_fields = [
                        'gallery',
                        'bulk_prices',
                        'addons',
                        'downloads',
                        'upsells',
                        'crosssells',
                        'faq',
                        'attributes',
                        'related_products',
                    ];

                    foreach ($json_fields as $field) {

                        if (!array_key_exists($field, $product_data)) {
                            continue;
                        }

                        if (empty($product_data[$field])) {
                            $product_data[$field] = [];
                            continue;
                        }

                        $decoded = json_decode($product_data[$field], true);

                        // If valid JSON, use decoded array/value.
                        // Otherwise keep the original value.
                        if (json_last_error() === JSON_ERROR_NONE) {
                            $product_data[$field] = $decoded;
                        }
                    }



                    $sale_price = !empty($product_data['sale_price']) ? ($product_data['sale_price']) : 0;
                    $regular_price = !empty($product_data['regular_price']) ? ($product_data['regular_price']) : 0;
                    $price =  !empty($sale_price) ? $sale_price : $regular_price;
                    $productData['price'] = $price;


                    unset($product_data['id']);


                    /*
                        Archive cards render ProductPriceView too, which builds the
                        "min - max" range from `variations` when addons has
                        'variations'. Without them the card printed 0 - 0.
                    */
                    $variations = [];
                    if (is_array($product_data['addons'] ?? null) && in_array('variations', $product_data['addons'], true)) {
                        $variations = $ComboStoreProduct->get_variations(['product_id' => $postData->ID]);
                        $variations = is_array($variations) ? $variations : [];

                        foreach ($variations as &$variation) {
                            if (!empty($variation->thumbnail)) {
                                $thumbnail = json_decode($variation->thumbnail, true);
                                if (json_last_error() === JSON_ERROR_NONE) {
                                    $variation->thumbnail = $thumbnail;
                                }
                            } else {
                                $variation->thumbnail = [];
                            }

                            if (!empty($variation->attributes) && is_string($variation->attributes)) {
                                $attributes = json_decode($variation->attributes, true);
                                if (json_last_error() === JSON_ERROR_NONE) {
                                    $variation->attributes = $attributes;
                                }
                            } else {
                                $variation->attributes = $variation->attributes ?? [];
                            }

                            $variation->variation_id = $variation->id;
                        }
                        unset($variation);
                    }


                    $entry['price'] = $price;
                    $entry['variations'] = $variations;


                    $entries[] = array_merge($entry, $product_data);
                }








            endwhile;
            wp_reset_query();

        else:


        endif;

        $total = $wp_query->found_posts;

        $max_pages = ceil($total / $posts_per_page);
        $response['total'] = $total;
        $response['max_pages'] = $max_pages;
        $response['posts'] = $entries;


        die(wp_json_encode($response));
    }

    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function get_terms($request)
    {
        // $token = $request->get_header('Authorization');


        // if (!$token) {
        //     return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        // }

        // // Remove "Bearer " prefix if present
        // $token = str_replace('Bearer ', '', $token);

        // // Decode the token
        // try {
        //     $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        // } catch (Exception $e) {
        //     return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        // }


        // $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        // if (!$user_id) {
        //     return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        // }



        // $user = get_user_by('id', $user_id);

        // if (!$user) {
        //     return new WP_Error('user_not_found', 'User not found', array('status' => 404));
        // }

        // $userRoles = isset($user->roles) ? $user->roles : [];
        // $isAdmin = in_array('administrator', $userRoles) ? true : false;


        $taxonomy     = isset($request['taxonomy']) ? sanitize_text_field($request['taxonomy']) : null;
        $hierarchical     = isset($request['hierarchical']) ? (bool) $request['hierarchical'] : false;
        $page     = isset($request['paged']) ? max(1, absint($request['paged'])) : 1;

        /*
            Page size. `number` still wins when sent. `per_page` is honoured only
            together with `paged` - the dashboard list screens send both - and
            never for a hierarchical request, whose tree has to be built from
            every term. Pickers and menus send a small `per_page` without
            `paged` yet expect every term back (the default of 999), which is
            how this endpoint has always answered them.
        */
        if (isset($request['number'])) {
            $number = absint($request['number']);
        } elseif (isset($request['per_page'], $request['paged']) && !$hierarchical) {
            $number = min(max(absint($request['per_page']), 1), 999);
        } else {
            $number = 999;
        }
        $order     = isset($request['order']) ? sanitize_text_field($request['order']) : 'DESC';
        $parent     = isset($request['parent']) ?  (int) $request['parent'] : 0;
        $keyword     = isset($request['keyword']) ? sanitize_text_field($request['keyword']) : null;
        $hide_empty     = isset($request['hide_empty']) ? sanitize_text_field($request['hide_empty']) : false;
        $slug     = isset($request['slug']) ? stripslashes_deep($request['slug']) : [];








        $response = [];

        if (empty($taxonomy)) {
            die(wp_json_encode($response));
        }

        $tax_obj = get_taxonomy($taxonomy);




        $termsQuery = [];
        if ($taxonomy) {
            $termsQuery['taxonomy'] = $taxonomy;
        }

        $termsQuery['hide_empty'] = $hide_empty;

        if ($number) {
            $termsQuery['number'] = $number;
            $termsQuery['offset'] = ($page - 1) * $number;
        }
        if ($order) {
            $termsQuery['order'] = $order;
        }
        /*
            The builder's terms query (TermsQueryPrams.jsx) saves an orderby;
            it used to be dropped here, so every grid came back by name. Only
            the term orderings the builder offers pass: anything else (an old
            post-style "date" or "rand") keeps WordPress's default.
        */
        $orderby = isset($request['orderby']) ? sanitize_key($request['orderby']) : '';
        if (in_array($orderby, ['name', 'slug', 'count', 'term_id', 'parent'], true)) {
            $termsQuery['orderby'] = $orderby;
        }
        if ($slug) {
            $termsQuery['slug'] = $slug;
        }

        if ($keyword) {
            $termsQuery['search'] = $keyword;
        }
        // if ($hierarchical) {
        //     $termsQuery['hierarchical'] = true;
        // }


        // $termsQuery['parent'] = 0;





        $terms = get_terms($termsQuery);

        /* Same filters without the page window, for the table's pager. */
        $countQuery = $termsQuery;
        unset($countQuery['number'], $countQuery['offset']);
        $total = wp_count_terms($countQuery);
        $total = is_wp_error($total) ? 0 : (int) $total;
        $response['total'] = $total;
        $response['max_pages'] = $number ? (int) ceil($total / $number) : 1;




        if (!is_wp_error($terms)) {
            foreach ($terms as &$term) {
                $thumbnail = get_term_meta($term->term_id, 'thumbnail', true);

                $term->thumbnail = $thumbnail;

                /*
                    The editors save the image as {id, title, src}. Passing that
                    array to wp_get_attachment_url() returned false for every
                    term, so the URL is taken from `src`, falling back to the
                    attachment when only an id is present (and to a bare ID or
                    URL, should older data hold one).
                */
                $thumbnail_url = '';
                if (is_array($thumbnail)) {
                    if (!empty($thumbnail['src'])) {
                        $thumbnail_url = $thumbnail['src'];
                    } elseif (!empty($thumbnail['id'])) {
                        $thumbnail_url = wp_get_attachment_url(absint($thumbnail['id'])) ?: '';
                    }
                } elseif (is_numeric($thumbnail) && $thumbnail > 0) {
                    $thumbnail_url = wp_get_attachment_url(absint($thumbnail)) ?: '';
                } elseif (is_string($thumbnail) && filter_var($thumbnail, FILTER_VALIDATE_URL)) {
                    $thumbnail_url = $thumbnail;
                }
                $term->thumbnail_url = $thumbnail_url;

                // Optional: Get a specific image size
                // $term->thumbnail_url = $thumbnail_id
                //     ? wp_get_attachment_image_url($thumbnail_id, 'medium')
                //     : '';
            }
        }
        unset($term);


        if (!is_wp_error($terms)) {
            $terms = array_values($terms);



            // foreach ($terms as $term) {

            //     $term_id = isset($term->term_id) ? $term->term_id : "";
            //     //$thumbnail = get_term_meta($term_id, "thumbnail", true);

            //     //$term->thumbnail = $thumbnail;
            // }

            if ($hierarchical) {
                $category_tree = build_category_tree($terms);



                $response['terms'] = $category_tree;
            } else {
                $response['terms'] = $terms;
            }
        }











        die(wp_json_encode($response));
    }
    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function add_term($request)
    {
        /* Any caller, signed in or not, could create product terms. */
        $staff = $this->require_term_staff($request);
        if (is_wp_error($staff)) {
            return $staff;
        }

        // $token = $request->get_header('Authorization');


        // if (!$token) {
        //     return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        // }

        // // Remove "Bearer " prefix if present
        // $token = str_replace('Bearer ', '', $token);

        // // Decode the token
        // try {
        //     $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        // } catch (Exception $e) {
        //     return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        // }


        // $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        // if (!$user_id) {
        //     return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        // }



        // $user = get_user_by('id', $user_id);

        // if (!$user) {
        //     return new WP_Error('user_not_found', 'User not found', array('status' => 404));
        // }

        // $userRoles = isset($user->roles) ? $user->roles : [];
        // $isAdmin = in_array('administrator', $userRoles) ? true : false;


        $taxonomy     = isset($request['taxonomy']) ? sanitize_text_field($request['taxonomy']) : null;
        $name     = isset($request['name']) ? sanitize_text_field($request['name']) : '';
        $slug     = isset($request['slug']) ? sanitize_text_field($request['slug']) : '';
        $description     = isset($request['description']) ? sanitize_text_field($request['description']) : '';
        $parent     = isset($request['parent']) ? sanitize_text_field($request['parent']) : '';







        $response = [];

        if (empty($taxonomy)) {
            die(wp_json_encode($response));
        }





        $term = wp_insert_term(
            $name,
            $taxonomy,
            [
                'slug'   => $slug,
                'description' => $description,
                'parent' => $parent, // Parent term ID
            ]
        );








        $response['term'] = $term;









        die(wp_json_encode($response));
    }

    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function delete_terms($request)
    {
        /* Any signed-in user (a customer too) could delete product terms. */
        $staff = $this->require_term_staff($request);
        if (is_wp_error($staff)) {
            return $staff;
        }

        $token = $request->get_header('Authorization');


        if (!$token) {
            return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        }

        // Remove "Bearer " prefix if present
        $token = str_replace('Bearer ', '', $token);

        // Decode the token
        try {
            $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        } catch (Exception $e) {
            return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        }


        // Get user by ID
        // $user = get_user_by('id', $decoded_token->sub);



        $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        if (!$user_id) {
            return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        }


        $ids     = isset($request['ids']) ? ($request['ids']) : [];
        $taxonomy     = isset($request['taxonomy']) ? ($request['taxonomy']) : '';


        $response = [];


        $deleted = false;

        if (!empty($ids)) {

            foreach ($ids as $id) {
                $deleted = wp_delete_term($id, $taxonomy);
            }
        }

        $response['success'] = $deleted;


        // if ($inserted) {
        //     $response['id'] = $inserted;
        //     $response['success'] = true;
        // }

        // if (!$inserted) {
        //     $response['errors'] = true;
        // }

        die(wp_json_encode($response));
    }



    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function get_brands_by_terms($request)
    {
        // $token = $request->get_header('Authorization');


        // if (!$token) {
        //     return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        // }

        // // Remove "Bearer " prefix if present
        // $token = str_replace('Bearer ', '', $token);

        // // Decode the token
        // try {
        //     $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        // } catch (Exception $e) {
        //     return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        // }


        // $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        // if (!$user_id) {
        //     return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        // }



        // $user = get_user_by('id', $user_id);

        // if (!$user) {
        //     return new WP_Error('user_not_found', 'User not found', array('status' => 404));
        // }

        // $userRoles = isset($user->roles) ? $user->roles : [];
        // $isAdmin = in_array('administrator', $userRoles) ? true : false;


        $taxonomy     = isset($request['taxonomy']) ? sanitize_text_field($request['taxonomy']) : '';
        $term_slug     = isset($request['term_slug']) ? sanitize_text_field($request['term_slug']) : '';





        $brands = get_terms([
            'taxonomy' => 'product_brand',
            'hide_empty' => true,
            'object_ids' => get_posts([
                'post_type'   => 'cmb_product',
                'numberposts' => -1,
                'fields'      => 'ids',
                'tax_query'   => [
                    [
                        'taxonomy' => $taxonomy,
                        'field'    => 'slug',
                        'terms'    => $term_slug,
                    ]
                ]
            ])
        ]);





        die(wp_json_encode($brands));
    }









    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function get_term($request)
    {
        // $token = $request->get_header('Authorization');


        // if (!$token) {
        //     return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        // }

        // // Remove "Bearer " prefix if present
        // $token = str_replace('Bearer ', '', $token);

        // // Decode the token
        // try {
        //     $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        // } catch (Exception $e) {
        //     return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        // }


        // $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        // if (!$user_id) {
        //     return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        // }



        // $user = get_user_by('id', $user_id);

        // if (!$user) {
        //     return new WP_Error('user_not_found', 'User not found', array('status' => 404));
        // }

        // $userRoles = isset($user->roles) ? $user->roles : [];
        // $isAdmin = in_array('administrator', $userRoles) ? true : false;


        $term_id     = isset($request['term_id']) ? sanitize_text_field($request['term_id']) : '';
        $term_slug     = isset($request['slug']) ? sanitize_text_field($request['slug']) : '';
        $parent     = isset($request['parent']) ? (bool)$request['parent'] : false;



        $taxonomy     = isset($request['taxonomy']) ? sanitize_text_field($request['taxonomy']) : '';



        if (!empty($term_slug)) {
            $term = get_term_by('slug', $term_slug, $taxonomy);
        } else {
            $term = get_term($term_id, $taxonomy);
        }



        $thumbnail = get_term_meta($term_id, "thumbnail", true);

        if ($term) {
            $term->thumbnail = $thumbnail;
        }

        $response['term'] = $term;


        if (!empty($parent)) {

            $parentTerm = isset($term->parent) ? get_term($term->parent, $taxonomy) : [];

            if (!is_wp_error($parentTerm)) {
                $response['parent'] = $parentTerm;
            }
        }





        die(wp_json_encode($response));
    }
    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function update_term($request)
    {
        /* Any caller, signed in or not, could edit product terms. */
        $staff = $this->require_term_staff($request);
        if (is_wp_error($staff)) {
            return $staff;
        }

        // $token = $request->get_header('Authorization');


        // if (!$token) {
        //     return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        // }

        // // Remove "Bearer " prefix if present
        // $token = str_replace('Bearer ', '', $token);

        // // Decode the token
        // try {
        //     $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        // } catch (Exception $e) {
        //     return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        // }


        // $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        // if (!$user_id) {
        //     return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        // }



        // $user = get_user_by('id', $user_id);

        // if (!$user) {
        //     return new WP_Error('user_not_found', 'User not found', array('status' => 404));
        // }

        // $userRoles = isset($user->roles) ? $user->roles : [];
        // $isAdmin = in_array('administrator', $userRoles) ? true : false;


        $term_id     = isset($request['term_id']) ? sanitize_text_field($request['term_id']) : '';
        $taxonomy     = isset($request['taxonomy']) ? sanitize_text_field($request['taxonomy']) : '';
        $name     = isset($request['name']) ? sanitize_text_field($request['name']) : '';
        $slug     = isset($request['slug']) ? sanitize_text_field($request['slug']) : '';
        $description     = isset($request['description']) ? sanitize_text_field($request['description']) : '';
        $thumbnail     = isset($request['thumbnail']) ? stripslashes_deep($request['thumbnail']) : [];

        $args = array(
            'name' => $name,
            'slug' => $slug,
            'description' => $description
        );

        /*
            Parent, for hierarchical taxonomies only (categories) - brands, tags
            and badges send `parent: 0` from their editors and must not be
            touched. A term cannot be its own parent; deeper loops (parent set to
            one of its own children) are broken up by WordPress's
            wp_check_term_hierarchy_for_loops filter.
        */
        if (isset($request['parent']) && $taxonomy && is_taxonomy_hierarchical($taxonomy)) {
            $parent = absint($request['parent']);
            if ($parent !== absint($term_id)) {
                $args['parent'] = $parent;
            }
        }

        $result = wp_update_term($term_id, $taxonomy, $args);


        if (is_wp_error($result)) {
            $response['errors'] = 'Error: ' . $result->get_error_message();
        } else {
            $response['success'] = 'Term updated successfully!';

            update_term_meta($term_id, "thumbnail", $thumbnail);
        }




        die(wp_json_encode($response));
    }



    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function handle_external_login($request)
    {


        $params = $request->get_json_params();
        $id_token = $params['token'];


        // Validate Google token
        $response = wp_remote_get("https://oauth2.googleapis.com/tokeninfo?id_token=$id_token");
        if (is_wp_error($response)) return new WP_Error('google_error', 'Token validation failed', ['status' => 403]);

        $user_data = json_decode(wp_remote_retrieve_body($response), true);
        if (!isset($user_data['email'])) return new WP_Error('no_email', 'Email not found', ['status' => 403]);

        $email = sanitize_email($user_data['email']);
        $user = get_user_by('email', $email);

        // Auto-create user if not exist
        if (!$user) {
            $username = sanitize_user(current(explode('@', $email)), true);
            $random_password = wp_generate_password();
            $user_id = wp_create_user($username, $random_password, $email);
            if (is_wp_error($user_id)) return $user_id;
            $user = get_user_by('id', $user_id);
        }

        // Generate JWT token
        // $token = jwt_auth_generate_token($user->ID);


        // Generate JWT manually
        $secret_key = defined('JWT_AUTH_SECRET_KEY') ? JWT_AUTH_SECRET_KEY : 'your-secret-key';
        $issued_at = time();
        $not_before = $issued_at;
        $expire = $issued_at + (DAY_IN_SECONDS * 7); // token valid for 7 days

        $payload = [
            'iss' => get_bloginfo('url'),
            'iat' => $issued_at,
            'nbf' => $not_before,
            'exp' => $expire,
            'data' => [
                'user' => [
                    'id' => $user->ID,
                ],
            ],
        ];

        $token = JWT::encode($payload, $secret_key, 'HS256');






        $response = [
            'token' => $token,
            'user' => [
                'id' => $user->ID,
                'name' => $user->display_name,
                'email' => $user->user_email,
            ]
        ];


        die(wp_json_encode($response));
    }













    /** True for the values the dashboard and importers use to mean "featured". */
    private static function is_truthy_featured($value)
    {
        if (is_bool($value)) {
            return $value;
        }
        if (is_int($value) || is_float($value)) {
            return (int) $value === 1;
        }
        return in_array(strtolower(trim((string) $value)), array('1', 'yes', 'true', 'on'), true);
    }

    /**
     * Products are featured with post meta "featured" = '1'; not featured means
     * no meta at all, so get_post_meta() returns '' and the dashboard's
     * truthiness checks keep working.
     */
    private function save_product_featured($post_id, $value)
    {
        if (self::is_truthy_featured($value)) {
            update_post_meta($post_id, 'featured', '1');
        } else {
            delete_post_meta($post_id, 'featured');
        }
    }

    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function get_products($request)
    {
        $token = $request->get_header('Authorization');

        $isAdmin = false;

        if ($token) {
            //return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));

            // Remove "Bearer " prefix if present
            $token = str_replace('Bearer ', '', $token);

            // Decode the token
            try {
                $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
            } catch (Exception $e) {
                return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
            }


            $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

            if (!$user_id) {
                return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
            }



            $user = get_user_by('id', $user_id);

            if (!$user) {
                return new WP_Error('user_not_found', 'User not found', array('status' => 404));
            }

            $userRoles = isset($user->roles) ? $user->roles : [];
            /* The roles the Products menu is open to. Store managers used to see
               published products only - never a draft or pending one. */
            $isAdmin = (bool) array_intersect(['administrator', 'store_manager'], (array) $userRoles);
        }


        $body = $request->get_body();



        $post_type     = isset($request['post_type']) ? stripslashes_deep($request['post_type']) : ['cmb_product'];
        $paged     = isset($request['paged']) ? absint($request['paged']) : 1;
        $posts_per_page     = isset($request['posts_per_page']) ? absint($request['posts_per_page']) : 20;
        $orderby     = isset($request['orderby']) ? sanitize_text_field($request['orderby']) : "";
        $order     = isset($request['order']) ? sanitize_text_field($request['order']) : "";
        $keyword     = isset($request['keyword']) ? sanitize_text_field($request['keyword']) : "";
        $category     = isset($request['category']) ? sanitize_text_field($request['category']) : "";
        $categories     = isset($request['categories']) ? ($request['categories']) : [];
        $brand     = isset($request['brand']) ? sanitize_text_field($request['brand']) : '';
        $brands     = isset($request['brands']) ? stripslashes_deep($request['brands']) : [];
        $tag     = isset($request['tag']) ? sanitize_text_field($request['tag']) : "";
        $tags     = isset($request['tags']) ? stripslashes_deep($request['tags']) : [];
        $post__in     = isset($request['post__in']) ? stripslashes_deep($request['post__in']) : [];
        $post__not_in     = isset($request['post__not_in']) ? stripslashes_deep($request['post__not_in']) : [];
        $stock_status     = isset($request['stock_status']) ? stripslashes_deep($request['stock_status']) : null;
        /* true / 1 / 'yes' = featured only, 'no' = not featured, anything else = no filter. */
        $featured_filter = isset($request['featured']) ? $request['featured'] : null;
        /* Sticky on top: featured products first, then the normal order. Opt-in
           (featured_first, or sticky) so the admin list and existing grids keep their order. */
        $featured_first = self::is_truthy_featured($request['featured_first'] ?? ($request['sticky'] ?? false));

        $is_admin     = isset($request['is_admin']) ? ($request['is_admin']) : false;




        $query_args = [];
        $meta_query = [];
        $tax_query = [];

        $query_args['post_type'] = $post_type;
        $query_args['post_status'] = 'publish';

        if ($isAdmin) {
            $query_args['post_status'] = 'any';

            /* The Products screen's Status filter. It was sent but never read. */
            $wanted_status = isset($request['status']) ? sanitize_key($request['status']) : '';

            if (in_array($wanted_status, array('publish', 'draft', 'pending', 'private', 'future'), true)) {
                $query_args['post_status'] = $wanted_status;
            }
        }




        // if (!empty($post_type)) {
        //     $query_args['post_type'] = $post_type;
        // }

        if (!empty($paged)) {
            $query_args['paged'] = $paged;
        }
        if (!empty($keyword)) {
            $query_args['s'] = $keyword;
        }
        if (!empty($post__in)) {
            $query_args['post__in'] = $post__in;
        }
        if (!empty($post__not_in)) {
            $query_args['post__not_in'] = [$post__not_in];
        }

        if (!empty($tag)) {
            $tax_query[] = array(
                'taxonomy' => 'product_tag',
                'field'    => 'slug',
                'terms'    => [$tag],
                'operator'    => 'IN',
            );
        }
        if (!empty($tags)) {
            $tax_query[] = array(
                'taxonomy' => 'product_tag',
                'field'    => 'slug',
                'terms'    => $tags,
                'operator'    => 'IN',
            );
        }

        if (!empty($brand)) {
            $tax_query[] = array(
                'taxonomy' => 'product_brand',
                'field'    => 'slug',
                'terms'    => [$brand],
                'operator'    => 'IN',
            );
        }
        if (!empty($brands)) {
            $tax_query[] = array(
                'taxonomy' => 'product_brand',
                'field'    => 'slug',
                'terms'    => $brands,
                'operator'    => 'IN',
            );
        }



        if (!empty($category)) {
            $tax_query[] = array(
                'taxonomy' => 'product_cat',
                'field'    => 'slug',
                'terms'    => [$category],
                'operator'    => 'IN',
            );
        }

        if (!empty($categories)) {
            $tax_query[] = array(
                'taxonomy' => 'product_cat',
                'field'    => 'slug',
                'terms'    => $categories,
                'operator'    => 'IN',
            );
        }



        if (!$is_admin) {

            $tax_query[] = array(
                'taxonomy' => 'product_visibility',
                'field'    => 'slug',
                'terms'    => ['exclude-from-search', 'exclude-from-catalog'],
                'operator'    => 'NOT IN',
            );
        }

        /*
           Stock lives in cstore_products. This filtered on a stock_status post
           meta that only one product has, so "In stock" found 1 product of 35.
        */
        if ($stock_status) {
            global $wpdb;

            $wanted_stock = array_values(array_intersect(array_map('sanitize_key', (array) $stock_status), array('instock', 'outofstock')));

            if (!empty($wanted_stock)) {
                $placeholders = implode(',', array_fill(0, count($wanted_stock), '%s'));
                $stock_ids = array_map('intval', $wpdb->get_col($wpdb->prepare("SELECT product_id FROM {$wpdb->prefix}cstore_products WHERE stock_status IN ($placeholders)", $wanted_stock)));

                if (!empty($query_args['post__in'])) {
                    $stock_ids = array_values(array_intersect($stock_ids, array_map('intval', (array) $query_args['post__in'])));
                }

                /* No match must mean no products, not every product. */
                $query_args['post__in'] = !empty($stock_ids) ? $stock_ids : array(0);
            }
        }








        /*
           Featured products: post meta "featured" = '1' (what the editor, bulk
           update and the Woo importer write). Older rows may hold 'yes'/'true'.
        */
        if ($featured_filter !== null && $featured_filter !== '' && $featured_filter !== false) {
            $featured_values = array('1', 'yes', 'true', 'on');
            $wants_not = is_string($featured_filter) && in_array(strtolower($featured_filter), array('no', 'exclude'), true);

            if ($wants_not) {
                $meta_query[] = array(
                    'relation' => 'OR',
                    array('key' => 'featured', 'compare' => 'NOT EXISTS'),
                    array('key' => 'featured', 'value' => $featured_values, 'compare' => 'NOT IN'),
                );
            } elseif (self::is_truthy_featured($featured_filter)) {
                $meta_query[] = array(
                    'key'     => 'featured',
                    'value'   => $featured_values,
                    'compare' => 'IN',
                );
            }
        }
        if (!empty($posts_per_page)) {
            $query_args['posts_per_page'] = $posts_per_page;
        }
        if (!empty($paged)) {
            $query_args['paged'] = $paged;
        }
        if (!empty($orderby)) {
            $query_args['orderby'] = $orderby;
        }
        if (!empty($order)) {
            $query_args['order'] = $order;
        }
        if (!empty($meta_query)) {
            $query_args['meta_query'] = $meta_query;
        }
        if (!empty($tax_query)) {
            $query_args['tax_query'] = $tax_query;
        }



        /*
           Sticky on top. Done in SQL (not by merging two queries) so paging and
           found_posts stay right: featured first, then whatever order was asked for.
           EXISTS, not a JOIN, so a product with two "featured" rows is not listed twice.
        */
        $featured_first_orderby = null;
        if ($featured_first) {
            $featured_first_orderby = function ($orderby, $query) use (&$featured_first_query) {
                if ($query !== $featured_first_query) {
                    return $orderby;
                }
                global $wpdb;
                $sticky = "EXISTS (SELECT 1 FROM {$wpdb->postmeta} cs_featured WHERE cs_featured.post_id = {$wpdb->posts}.ID AND cs_featured.meta_key = 'featured' AND cs_featured.meta_value IN ('1','yes','true','on')) DESC";
                $requested = (string) $orderby;
                $orderby = $requested !== '' ? $sticky . ', ' . $requested : $sticky;

                // Tie-breaker: products saved with the same date would otherwise
                // swap between pages and show up twice. Not for random order.
                if (stripos($requested, 'RAND(') === false && stripos($requested, "{$wpdb->posts}.ID") === false) {
                    $orderby .= ", {$wpdb->posts}.ID DESC";
                }

                return $orderby;
            };
            add_filter('posts_orderby', $featured_first_orderby, 10, 2);
        }

        $featured_first_query = new WP_Query();
        $wp_query = $featured_first_query;
        $wp_query->query($query_args);

        if ($featured_first_orderby) {
            remove_filter('posts_orderby', $featured_first_orderby, 10);
        }


        $entries = [];

        if ($wp_query->have_posts()) :
            $count = 1;

            while ($wp_query->have_posts()) : $wp_query->the_post();

                $post_id = get_the_ID();
                $postData = get_post($post_id);


                $post_thumbnail_url = get_the_post_thumbnail_url($post_id);
                $featured = get_post_meta($post_id, 'featured', true);
                $sku = get_post_meta($post_id, 'sku', true);
                $bulk_prices = get_post_meta($post_id, 'bulk_prices', true);
                $price_type = get_post_meta($post_id, 'price_type', true);

                $price_type = !empty($price_type) ? $price_type : 'simple';

                $sale_price = get_post_meta($post_id, 'sale_price', true);
                $regular_price = get_post_meta($post_id, 'regular_price', true);




                $stock_status = get_post_meta($post_id, 'stock_status', true);

                $variations = get_post_meta($post_id, 'variations', true);
                $attributes = get_post_meta($post_id, 'attributes', true);

                $categories = get_the_terms($post_id, 'product_cat');
                $categories = $categories ? $categories : [];

                $tags = get_the_terms($post_id, 'product_tag');
                $tags = $tags ? $tags : [];

                $brands = get_the_terms($post_id, 'product_brand');
                $brands = $brands ? $brands : [];

                $visibility = get_the_terms($post_id, 'product_visibility');
                $visibility = $visibility ? $visibility : [];





                $categoriesData = [];
                foreach ($categories as $index => $category) {



                    $categoriesData[$index] = [
                        "term_id" => $category->term_id,
                        "name" => $category->name,
                        "slug" => $category->slug,
                    ];
                }

                $visibilityData = [];
                foreach ($visibility as $index => $category) {



                    $visibilityData[$index] = [
                        "name" => $category->name,
                        "slug" => $category->slug,
                    ];
                }


                $tagsData = [];
                foreach ($tags as $index => $tag) {

                    $tagsData[$index] = [
                        "term_id" => $tag->term_id,
                        "name" => $tag->name
                    ];
                }

                $brandsData = [];
                foreach ($brands as $index => $brand) {

                    $brandsData[$index] = [
                        "term_id" => $brand->term_id,
                        "name" => $brand->name
                    ];
                }




                $post_thumbnail = [
                    "id" => get_post_thumbnail_id($post_id),
                    "title" => "",
                    "src" => $post_thumbnail_url,
                ];



                $ComboStoreProduct = new ComboStoreProduct();

                $product_data = $ComboStoreProduct->get_product(['product_id' => $post_id]);

                $entry = [
                    "id" => $post_id,
                    "post_type" => isset($postData->post_type) ? $postData->post_type : null,
                    "title" => isset($postData->post_title) ? $postData->post_title : null,
                    "slug" => isset($postData->post_name) ? $postData->post_name : null,
                    "status" => isset($postData->post_status) ? $postData->post_status : null,
                    "sku" => $sku,
                    "post_thumbnail" => !empty($post_thumbnail) ? $post_thumbnail : [],
                    "post_thumbnail_url" => $post_thumbnail_url,
                    "featured" => $featured,
                    "categories" => $categoriesData,
                    "tags" => $tagsData,
                    "brands" => $brandsData,
                    "visibility" => $visibilityData,

                ];

                /*
                    with_excerpt (the storefront's sitemap.xml): a short plain
                    summary - the product's excerpt, else its description cut
                    to 40 words. Only on request, so product grids (whose
                    postExcerpt element reads post.excerpt) are unchanged.
                */
                if (!empty($request['with_excerpt'])) {
                    $excerpt_raw = isset($postData->post_excerpt) ? trim((string) $postData->post_excerpt) : '';
                    if ($excerpt_raw === '') {
                        $excerpt_raw = isset($postData->post_content) ? (string) $postData->post_content : '';
                    }
                    $entry['excerpt'] = wp_trim_words(wp_strip_all_tags(strip_shortcodes($excerpt_raw)), 40, '…');
                }

                if ($product_data) {


                    $sale_price = !empty($product_data['sale_price']) ? ($product_data['sale_price']) : 0;
                    $regular_price = !empty($product_data['regular_price']) ? ($product_data['regular_price']) : 0;
                    $price =  !empty($sale_price) ? $sale_price : $regular_price;



                    $json_fields = [
                        'gallery',
                        'bulk_prices',
                        'addons',
                        'downloads',
                        'upsells',
                        'crosssells',
                        'faq',
                        'attributes',
                        'related_products',
                    ];

                    foreach ($json_fields as $field) {

                        if (!array_key_exists($field, $product_data)) {
                            continue;
                        }

                        if (empty($product_data[$field])) {
                            $product_data[$field] = [];
                            continue;
                        }

                        $decoded = json_decode($product_data[$field], true);

                        // If valid JSON, use decoded array/value.
                        // Otherwise keep the original value.
                        if (json_last_error() === JSON_ERROR_NONE) {
                            $product_data[$field] = $decoded;
                        }
                    }


                    unset($product_data['id']);


                    $variations = $ComboStoreProduct->get_variations(['product_id' => $postData->ID]);



                    foreach ($variations as &$variation) {



                        // Decode thumbnail JSON
                        if (!empty($variation->thumbnail)) {
                            $thumbnail = json_decode($variation->thumbnail, true);

                            if (json_last_error() === JSON_ERROR_NONE) {
                                $variation->thumbnail = $thumbnail;
                            }
                        } else {
                            $variation->thumbnail = [];
                        }

                        // Decode attributes if they are still JSON strings
                        if (!empty($variation->attributes) && is_string($variation->attributes)) {
                            $attributes = json_decode($variation->attributes, true);

                            if (json_last_error() === JSON_ERROR_NONE) {
                                $variation->attributes = $attributes;
                            }
                        } else {
                            $variation->attributes = $variation->attributes ?? [];
                        }

                        $variation->variation_id = $variation->id;
                    }



                    $entry['price'] = $price;
                    $entry['variations'] = $variations;




                    $entries[] = array_merge($entry, $product_data);
                } else {
                    $entries[] = $entry;
                }





            endwhile;
            wp_reset_query();

        else:


        endif;

        $total = $wp_query->found_posts;


        $max_pages = ceil($total / $posts_per_page);
        $response['total'] = $total;
        $response['max_pages'] = $max_pages;
        $response['posts'] = $entries;



        die(wp_json_encode($response));
    }

    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function query_products_stocks($request)
    {
        global $wpdb;

        $token = $request->get_header('Authorization');

        $isAdmin = false;

        if ($token) {
            //return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));

            // Remove "Bearer " prefix if present
            $token = str_replace('Bearer ', '', $token);

            // Decode the token
            try {
                $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
            } catch (Exception $e) {
                return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
            }


            $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

            if (!$user_id) {
                return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
            }



            $user = get_user_by('id', $user_id);

            if (!$user) {
                return new WP_Error('user_not_found', 'User not found', array('status' => 404));
            }

            $userRoles = isset($user->roles) ? $user->roles : [];
            $isAdmin = in_array('administrator', $userRoles) ? true : false;
        }


        $body = $request->get_body();



        $post_type     = isset($request['post_type']) ? stripslashes_deep($request['post_type']) : ['post'];
        $paged     = isset($request['paged']) ? absint($request['paged']) : 1;
        $posts_per_page     = isset($request['posts_per_page']) ? absint($request['posts_per_page']) : 20;
        $orderby     = isset($request['orderby']) ? sanitize_text_field($request['orderby']) : "";
        $order     = isset($request['order']) ? sanitize_text_field($request['order']) : "";
        $keyword     = isset($request['keyword']) ? sanitize_text_field($request['keyword']) : "";
        $category     = isset($request['category']) ? sanitize_text_field($request['category']) : "";
        $categories     = isset($request['categories']) ? ($request['categories']) : [];
        $brand     = isset($request['brand']) ? sanitize_text_field($request['brand']) : '';
        $brands     = isset($request['brands']) ? stripslashes_deep($request['brands']) : [];
        $tag     = isset($request['tag']) ? sanitize_text_field($request['tag']) : "";
        $tags     = isset($request['tags']) ? stripslashes_deep($request['tags']) : [];
        $post__in     = isset($request['post__in']) ? stripslashes_deep($request['post__in']) : [];
        $post__not_in     = isset($request['post__not_in']) ? stripslashes_deep($request['post__not_in']) : [];
        $stock_status     = isset($request['stock_status']) ? stripslashes_deep($request['stock_status']) : null;

        $is_admin     = isset($request['is_admin']) ? ($request['is_admin']) : false;




        $query_args = [];
        $meta_query = [];
        $tax_query = [];

        $query_args['post_type'] = 'cmb_product';
        $query_args['post_status'] = 'publish';

        if ($isAdmin) {
            $query_args['post_status'] = 'any';
        }




        // if (!empty($post_type)) {
        //     $query_args['post_type'] = $post_type;
        // }

        if (!empty($paged)) {
            $query_args['paged'] = $paged;
        }
        if (!empty($keyword)) {
            $query_args['s'] = $keyword;
        }
        if (!empty($post__in)) {
            $query_args['post__in'] = $post__in;
        }
        if (!empty($post__not_in)) {
            $query_args['post__not_in'] = [$post__not_in];
        }

        if (!empty($tag)) {
            $tax_query[] = array(
                'taxonomy' => 'product_tag',
                'field'    => 'slug',
                'terms'    => [$tag],
                'operator'    => 'IN',
            );
        }
        if (!empty($tags)) {
            $tax_query[] = array(
                'taxonomy' => 'product_tag',
                'field'    => 'slug',
                'terms'    => $tags,
                'operator'    => 'IN',
            );
        }

        if (!empty($brand)) {
            $tax_query[] = array(
                'taxonomy' => 'product_brand',
                'field'    => 'slug',
                'terms'    => [$brand],
                'operator'    => 'IN',
            );
        }
        if (!empty($brands)) {
            $tax_query[] = array(
                'taxonomy' => 'product_brand',
                'field'    => 'slug',
                'terms'    => $brands,
                'operator'    => 'IN',
            );
        }



        if (!empty($category)) {
            $tax_query[] = array(
                'taxonomy' => 'product_cat',
                'field'    => 'slug',
                'terms'    => [$category],
                'operator'    => 'IN',
            );
        }

        if (!empty($categories)) {
            $tax_query[] = array(
                'taxonomy' => 'product_cat',
                'field'    => 'slug',
                'terms'    => $categories,
                'operator'    => 'IN',
            );
        }



        if (!$is_admin) {

            $tax_query[] = array(
                'taxonomy' => 'product_visibility',
                'field'    => 'slug',
                'terms'    => ['exclude-from-search', 'exclude-from-catalog'],
                'operator'    => 'NOT IN',
            );
        }









        if (!empty($posts_per_page)) {
            $query_args['posts_per_page'] = $posts_per_page;
        }
        if (!empty($paged)) {
            $query_args['paged'] = $paged;
        }
        if (!empty($orderby)) {
            $query_args['orderby'] = $orderby;
        }
        if (!empty($order)) {
            $query_args['order'] = $order;
        }
        /*
            Stock lives in the products table, not post meta, so these two filters
            become a list of ids. A number only looks at products that track stock:
            most have a blank status and a count of 0, which is not "low".
        */
        $stock_conditions = [];

        if ($stock_status && is_string($stock_status)) {
            $stock_conditions[] = $wpdb->prepare('stock_status = %s', $stock_status);
        }

        if (isset($request['min_stock']) && is_numeric($request['min_stock'])) {
            $stock_conditions[] = "stock_status <> ''";
            $stock_conditions[] = $wpdb->prepare('stock_count <= %d', (int) $request['min_stock']);
        }

        if (!empty($stock_conditions)) {
            $stock_ids = $wpdb->get_col("SELECT product_id FROM {$wpdb->prefix}cstore_products WHERE " . implode(' AND ', $stock_conditions));

            if (!empty($post__in)) {
                $stock_ids = array_intersect($stock_ids, (array) $post__in);
            }

            /* An empty post__in means "no limit", so nothing matching needs an id that cannot exist. */
            $query_args['post__in'] = !empty($stock_ids) ? $stock_ids : [0];
        }

        if (!empty($meta_query)) {
            $query_args['meta_query'] = $meta_query;
        }
        if (!empty($tax_query)) {
            $query_args['tax_query'] = $tax_query;
        }



        $wp_query = new WP_Query($query_args);


        $entries = [];

        if ($wp_query->have_posts()) :
            $count = 1;

            while ($wp_query->have_posts()) : $wp_query->the_post();

                $post_id = get_the_ID();
                $postData = get_post($post_id);


                $post_thumbnail_url = get_the_post_thumbnail_url($post_id);
                $featured = get_post_meta($post_id, 'featured', true);
                $sku = get_post_meta($post_id, 'sku', true);
                $bulk_prices = get_post_meta($post_id, 'bulk_prices', true);
                $price_type = get_post_meta($post_id, 'price_type', true);

                $price_type = !empty($price_type) ? $price_type : 'simple';

                $sale_price = get_post_meta($post_id, 'sale_price', true);
                $regular_price = get_post_meta($post_id, 'regular_price', true);




                $stock_status = get_post_meta($post_id, 'stock_status', true);

                $variations = get_post_meta($post_id, 'variations', true);
                $attributes = get_post_meta($post_id, 'attributes', true);

                $categories = get_the_terms($post_id, 'product_cat');
                $categories = $categories ? $categories : [];

                $tags = get_the_terms($post_id, 'product_tag');
                $tags = $tags ? $tags : [];

                $brands = get_the_terms($post_id, 'product_brand');
                $brands = $brands ? $brands : [];

                $visibility = get_the_terms($post_id, 'product_visibility');
                $visibility = $visibility ? $visibility : [];





                $categoriesData = [];
                foreach ($categories as $index => $category) {



                    $categoriesData[$index] = [
                        "term_id" => $category->term_id,
                        "name" => $category->name,
                        "slug" => $category->slug,
                    ];
                }

                $visibilityData = [];
                foreach ($visibility as $index => $category) {



                    $visibilityData[$index] = [
                        "name" => $category->name,
                        "slug" => $category->slug,
                    ];
                }


                $tagsData = [];
                foreach ($tags as $index => $tag) {

                    $tagsData[$index] = [
                        "term_id" => $tag->term_id,
                        "name" => $tag->name
                    ];
                }

                $brandsData = [];
                foreach ($brands as $index => $brand) {

                    $brandsData[$index] = [
                        "term_id" => $brand->term_id,
                        "name" => $brand->name
                    ];
                }




                $post_thumbnail = [
                    "id" => get_post_thumbnail_id($post_id),
                    "title" => "",
                    "src" => $post_thumbnail_url,
                ];



                $ComboStoreProduct = new ComboStoreProduct();

                $product_data = $ComboStoreProduct->get_product(['product_id' => $post_id]);

                $entry = [
                    "id" => $post_id,
                    "post_type" => isset($postData->post_type) ? $postData->post_type : null,
                    "title" => isset($postData->post_title) ? $postData->post_title : null,
                    "slug" => isset($postData->post_name) ? $postData->post_name : null,
                    "status" => isset($postData->post_status) ? $postData->post_status : null,
                    "sku" => $sku,
                    "post_thumbnail" => !empty($post_thumbnail) ? $post_thumbnail : [],
                    "post_thumbnail_url" => $post_thumbnail_url,
                    "featured" => $featured,
                    "categories" => $categoriesData,
                    "tags" => $tagsData,
                    "brands" => $brandsData,
                    "visibility" => $visibilityData,

                ];

                if ($product_data) {


                    $sale_price = !empty($product_data['sale_price']) ? ($product_data['sale_price']) : 0;
                    $regular_price = !empty($product_data['regular_price']) ? ($product_data['regular_price']) : 0;
                    $price =  !empty($sale_price) ? $sale_price : $regular_price;



                    $json_fields = [
                        'gallery',
                        'bulk_prices',
                        'addons',
                        'downloads',
                        'upsells',
                        'crosssells',
                        'faq',
                        'attributes',
                        'related_products',
                    ];

                    foreach ($json_fields as $field) {

                        if (!array_key_exists($field, $product_data)) {
                            continue;
                        }

                        if (empty($product_data[$field])) {
                            $product_data[$field] = [];
                            continue;
                        }

                        $decoded = json_decode($product_data[$field], true);

                        // If valid JSON, use decoded array/value.
                        // Otherwise keep the original value.
                        if (json_last_error() === JSON_ERROR_NONE) {
                            $product_data[$field] = $decoded;
                        }
                    }


                    unset($product_data['id']);


                    $variations = $ComboStoreProduct->get_variations(['product_id' => $postData->ID]);



                    foreach ($variations as &$variation) {

                        // Decode thumbnail JSON
                        if (!empty($variation->thumbnail)) {
                            $thumbnail = json_decode($variation->thumbnail, true);

                            if (json_last_error() === JSON_ERROR_NONE) {
                                $variation->thumbnail = $thumbnail;
                            }
                        } else {
                            $variation->thumbnail = [];
                        }

                        // Decode attributes if they are still JSON strings
                        if (!empty($variation->attributes) && is_string($variation->attributes)) {
                            $attributes = json_decode($variation->attributes, true);

                            if (json_last_error() === JSON_ERROR_NONE) {
                                $variation->attributes = $attributes;
                            }
                        } else {
                            $variation->attributes = $variation->attributes ?? [];
                        }

                        $variation->variation_id = $variation->id;
                    }



                    $entry['price'] = $price;
                    $entry['variations'] = $variations;




                    $entries[] = array_merge($entry, $product_data);
                } else {
                    $entries[] = $entry;
                }





            endwhile;
            wp_reset_query();

        else:


        endif;

        $total = $wp_query->found_posts;


        $max_pages = ceil($total / $posts_per_page);
        $response['total'] = $total;
        $response['max_pages'] = $max_pages;
        $response['posts'] = $entries;



        die(wp_json_encode($response));
    }
    /*
        add_stock_histoy() was removed: a public test endpoint that ignored the
        request and always took 2 units from product 10018 / variation 352.
    */










    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function get_low_stock_products($request)
    {
        $token = $request->get_header('Authorization');

        $isAdmin = false;

        if ($token) {
            //return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));

            // Remove "Bearer " prefix if present
            $token = str_replace('Bearer ', '', $token);

            // Decode the token
            try {
                $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
            } catch (Exception $e) {
                return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
            }


            $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

            if (!$user_id) {
                return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
            }



            $user = get_user_by('id', $user_id);

            if (!$user) {
                return new WP_Error('user_not_found', 'User not found', array('status' => 404));
            }

            $userRoles = isset($user->roles) ? $user->roles : [];
            $isAdmin = in_array('administrator', $userRoles) ? true : false;
        }


        $body = $request->get_body();

        $paged     = isset($request['paged']) ? absint($request['paged']) : 1;
        $per_page     = isset($request['per_page']) ? absint($request['per_page']) : 6;
        $orderby     = isset($request['orderby']) ? sanitize_text_field($request['orderby']) : "";
        $order     = isset($request['order']) ? sanitize_text_field($request['order']) : "";
        $keyword     = isset($request['keyword']) ? sanitize_text_field($request['keyword']) : "";
        $category     = isset($request['category']) ? sanitize_text_field($request['category']) : "";
        $categories     = isset($request['categories']) ? ($request['categories']) : [];
        $brand     = isset($request['brand']) ? sanitize_text_field($request['brand']) : "";
        $tag     = isset($request['tag']) ? sanitize_text_field($request['tag']) : "";
        $post__in     = isset($request['post__in']) ? ($request['post__in']) : [];
        $post__not_in     = isset($request['post__not_in']) ? ($request['post__not_in']) : [];

        $is_admin     = isset($request['is_admin']) ? ($request['is_admin']) : false;
        $min_stock     = isset($request['min_stock']) ? sanitize_text_field($request['min_stock']) : 5;



        $query_args = [];
        $meta_query = [];
        $tax_query = [];

        $query_args['post_type'] = 'cmb_product';
        $query_args['post_status'] = 'publish';

        if ($isAdmin) {
            $query_args['post_status'] = 'any';
        }




        if (!empty($paged)) {
            $query_args['paged'] = $paged;
        }
        if (!empty($keyword)) {
            $query_args['s'] = $keyword;
        }
        if (!empty($post__in)) {
            $query_args['post__in'] = $post__in;
        }
        if (!empty($post__not_in)) {
            $query_args['post__not_in'] = [$post__not_in];
        }

        if (!empty($tag)) {
            $tax_query[] = array(
                'taxonomy' => 'product_tag',
                'field'    => 'slug',
                'terms'    => [$tag],
                'operator'    => 'IN',
            );
        }


        if (!empty($brand)) {
            $tax_query[] = array(
                'taxonomy' => 'product_brand',
                'field'    => 'slug',
                'terms'    => [$brand],
                'operator'    => 'IN',
            );
        }



        if (!empty($category)) {
            $tax_query[] = array(
                'taxonomy' => 'product_cat',
                'field'    => 'slug',
                'terms'    => [$category],
                'operator'    => 'IN',
            );
        }

        if (!empty($categories)) {
            $tax_query[] = array(
                'taxonomy' => 'product_cat',
                'field'    => 'slug',
                'terms'    => $categories,
                'operator'    => 'IN',
            );
        }

        if (!$is_admin) {

            $tax_query[] = array(
                'taxonomy' => 'product_visibility',
                'field'    => 'slug',
                'terms'    => ['exclude-from-search', 'exclude-from-catalog'],
                'operator'    => 'NOT IN',
            );
        }




        $meta_query = [
            'relation' => 'AND',
            array(
                'key'     => 'stock_status',
                'value'   => 'instock',
                'compare' => '='
            ),
            array(
                'key'     => 'stock_count',
                'value'   => $min_stock,
                'compare' => '<=',
                'type'    => 'NUMERIC'
            )

        ];








        if (!empty($per_page)) {
            $query_args['posts_per_page'] = $per_page;
        }
        if (!empty($paged)) {
            $query_args['paged'] = $paged;
        }
        if (!empty($orderby)) {
            $query_args['orderby'] = $orderby;
        }
        if (!empty($order)) {
            $query_args['order'] = $order;
        }
        if (!empty($meta_query)) {
            $query_args['meta_query'] = $meta_query;
        }
        if (!empty($tax_query)) {
            $query_args['tax_query'] = $tax_query;
        }



        $wp_query = new WP_Query($query_args);


        $entries = [];

        if ($wp_query->have_posts()) :
            $count = 1;

            while ($wp_query->have_posts()) : $wp_query->the_post();

                $post_id = get_the_ID();
                $postData = get_post($post_id);

                $post_thumbnail_url = get_the_post_thumbnail_url($post_id);
                $featured = get_post_meta($post_id, 'featured', true);
                $sku = get_post_meta($post_id, 'sku', true);
                $bulk_prices = get_post_meta($post_id, 'bulk_prices', true);
                $attributes = get_post_meta($post_id, 'attributes', true);
                $price_type = get_post_meta($post_id, 'price_type', true);
                $sale_price = get_post_meta($post_id, 'sale_price', true);
                $regular_price = get_post_meta($post_id, 'regular_price', true);
                $trade_price = get_post_meta($post_id, 'trade_price', true);




                $stock_status = get_post_meta($post_id, 'stock_status', true);
                $stock_count = get_post_meta($post_id, 'stock_count', true);
                $gallery = get_post_meta($post_id, 'gallery', true);
                $addons = get_post_meta($post_id, 'addons', true);
                $downloads = get_post_meta($post_id, 'downloads', true);
                $weight = get_post_meta($post_id, 'weight', true);
                $length = get_post_meta($post_id, 'length', true);
                $width = get_post_meta($post_id, 'width', true);
                $height = get_post_meta($post_id, 'height', true);
                $upsells = get_post_meta($post_id, 'upsells', true);
                $crosssells = get_post_meta($post_id, 'crosssells', true);
                $faq = get_post_meta($post_id, 'faq', true);
                $related_products = get_post_meta($post_id, 'related_products', true);
                $variations = get_post_meta($post_id, 'variations', true);
                $attributes = get_post_meta($post_id, 'attributes', true);

                $categories = get_the_terms($post_id, 'product_cat');
                $categories = $categories ? $categories : [];

                $tags = get_the_terms($post_id, 'product_tag');
                $tags = $tags ? $tags : [];

                $brands = get_the_terms($post_id, 'product_brand');
                $brands = $brands ? $brands : [];

                $visibility = get_the_terms($post_id, 'product_visibility');
                $visibility = $visibility ? $visibility : [];





                $categoriesData = [];
                foreach ($categories as $index => $category) {



                    $categoriesData[$index] = [
                        "term_id" => $category->term_id,
                        "name" => $category->name,
                        "slug" => $category->slug,
                    ];
                }

                $visibilityData = [];
                foreach ($visibility as $index => $category) {



                    $visibilityData[$index] = [
                        "name" => $category->name,
                        "slug" => $category->slug,
                    ];
                }


                $tagsData = [];
                foreach ($tags as $index => $tag) {

                    $tagsData[$index] = [
                        "term_id" => $tag->term_id,
                        "name" => $tag->name
                    ];
                }

                $brandsData = [];
                foreach ($brands as $index => $brand) {

                    $brandsData[$index] = [
                        "term_id" => $brand->term_id,
                        "name" => $brand->name
                    ];
                }





                $post_thumbnail = [
                    "id" => "",
                    "title" => "",
                    "src" => $post_thumbnail_url,
                ];

                // $new_entry = [];

                // $new_entry['id'] = isset($postData->ID) ? $postData->ID : null;
                // $new_entry['title'] = isset($postData->post_title) ? $postData->post_title : null;
                // $new_entry['slug'] = isset($postData->post_name) ? $postData->post_name : null;
                // $new_entry['status'] = isset($postData->post_status) ? $postData->post_status : null;
                // $new_entry['sku'] = $sku;
                // $new_entry['post_thumbnail'] = !empty($post_thumbnail) ? $post_thumbnail : [];
                // $new_entry['post_thumbnail_url'] = $post_thumbnail_url;
                // $new_entry['featured'] = $featured;
                // $new_entry['sale_price'] = $sale_price;
                // $new_entry['regular_price'] = $regular_price;
                // $new_entry['stock_count'] = $stock_quantity;
                // $new_entry['stock_status'] = $stock_status;
                // $new_entry['categories'] = $categoriesData;
                // $new_entry['tags'] = $tagsData;
                // $new_entry['brands'] = $brandsData;
                // $new_entry['visibility'] = $visibilityData;
                // $new_entry['variations'] = $variations;




                $entries[] = [
                    "id" => isset($postData->ID) ? $postData->ID : null,
                    "title" => isset($postData->post_title) ? $postData->post_title : null,
                    "slug" => isset($postData->post_name) ? $postData->post_name : null,
                    "status" => isset($postData->post_status) ? $postData->post_status : null,
                    "sku" => $sku,
                    "post_thumbnail" => !empty($post_thumbnail) ? $post_thumbnail : [],
                    "post_thumbnail_url" => $post_thumbnail_url,
                    "featured" => $featured,
                    "trade_price" => $trade_price,
                    "sale_price" => $sale_price,
                    "regular_price" => $regular_price,
                    "price" => !empty($sale_price) ? $sale_price : $regular_price,
                    "price_type" => $price_type,
                    "bulk_prices" => $bulk_prices,
                    "categories" => $categoriesData,
                    "tags" => $tagsData,
                    "brands" => $brandsData,
                    "visibility" => $visibilityData,
                    "stock_status" => $stock_status,
                    "stock_count" => $stock_count,
                    "gallery" => $gallery,
                    "addons" => $addons,
                    "downloads" => $downloads,
                    "weight" => $weight,
                    "length" => $length,
                    "width" => $width,
                    "height" => $height,
                    "upsells" => $upsells,
                    "crosssells" => $crosssells,
                    "faq" => $faq,
                    "related_products" => $related_products,
                    "variations" => $variations,
                    "attributes" => $attributes,
                ];



            endwhile;
            wp_reset_query();

        else:


        endif;

        $total = $wp_query->found_posts;


        $max_pages = ceil($total / $per_page);
        $response['total'] = $total;
        $response['max_pages'] = $max_pages;
        $response['posts'] = $entries;


        die(wp_json_encode($response));
    }









    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function get_product_feed($request)
    {
        // $token = $request->get_header('Authorization');


        // if (!$token) {
        //     return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        // }

        // // Remove "Bearer " prefix if present
        // $token = str_replace('Bearer ', '', $token);

        // // Decode the token
        // try {
        //     $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        // } catch (Exception $e) {
        //     return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        // }


        // $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        // if (!$user_id) {
        //     return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        // }



        // $user = get_user_by('id', $user_id);

        // if (!$user) {
        //     return new WP_Error('user_not_found', 'User not found', array('status' => 404));
        // }

        // $userRoles = isset($user->roles) ? $user->roles : [];
        // $isAdmin = in_array('administrator', $userRoles) ? true : false;

        $body = $request->get_body();



        /*
            Feed filters. `category`, `brand` and `tag` take one slug or a
            comma-separated list ("baby,toys"); `include`/`exclude` take post
            IDs the same way. Price and stock live in the cstore_products table,
            not post meta, so they are resolved to a post__in list below.
        */
        $slug_list = function ($value) {
            if (is_array($value)) $value = implode(',', $value);
            return array_values(array_filter(array_map('sanitize_title', explode(',', (string) $value))));
        };
        $id_list = function ($value) {
            if (is_array($value)) $value = implode(',', $value);
            return array_values(array_filter(array_map('absint', explode(',', (string) $value))));
        };

        $paged     = isset($request['paged']) ? max(1, absint($request['paged'])) : 1;
        $per_page     = isset($request['per_page']) ? absint($request['per_page']) : 100;
        $per_page     = $per_page > 0 ? min($per_page, 1000) : 100;



        $orderby     = isset($request['orderby']) ? sanitize_text_field($request['orderby']) : "";
        $orderby     = in_array($orderby, ['date', 'modified', 'title', 'menu_order', 'rand', 'ID'], true) ? $orderby : "";
        $order     = isset($request['order']) && strtoupper($request['order']) === 'ASC' ? 'ASC' : 'DESC';
        $keyword     = isset($request['keyword']) ? sanitize_text_field($request['keyword']) : "";
        $categories     = array_merge(
            $slug_list($request['category'] ?? ''),
            $slug_list($request['categories'] ?? '')
        );
        $brands_in     = $slug_list($request['brand'] ?? '');
        $tags_in     = $slug_list($request['tag'] ?? '');
        $post__in     = array_merge($id_list($request['post__in'] ?? ''), $id_list($request['include'] ?? ''));
        $post__not_in     = array_merge($id_list($request['post__not_in'] ?? ''), $id_list($request['exclude'] ?? ''));
        $stock_status     = isset($request['stock_status']) ? sanitize_key($request['stock_status']) : "";
        $stock_status     = in_array($stock_status, ['instock', 'outofstock'], true) ? $stock_status : "";
        $min_price     = isset($request['min_price']) && $request['min_price'] !== '' ? floatval($request['min_price']) : null;
        $max_price     = isset($request['max_price']) && $request['max_price'] !== '' ? floatval($request['max_price']) : null;
        $on_sale     = !empty($request['on_sale']);
        /* Full descriptions push a 1000-product feed past Next.js's 2 MB fetch
           cache and toward Vercel's 4.5 MB response limit; ads need far less. */
        $description_length     = isset($request['description_length']) ? absint($request['description_length']) : 1000;
        $description_length     = min(max($description_length, 50), 5000);


        $query_args = [];
        $meta_query = [];
        $tax_query = [];

        $query_args['post_type'] = 'cmb_product';
        $query_args['post_status'] = 'publish';


        /* Effective price = sale price when set, else regular price - the same
           rule the entries below use for `price`. */
        if ($stock_status || $min_price !== null || $max_price !== null || $on_sale) {
            global $wpdb;
            $products_table = $wpdb->prefix . 'cstore_products';
            $effective = "(CASE WHEN sale_price > 0 THEN sale_price ELSE regular_price END)";
            $where = ['1=1'];
            $values = [];

            if ($stock_status) {
                $where[] = 'stock_status = %s';
                $values[] = $stock_status;
            }
            if ($min_price !== null) {
                $where[] = "$effective >= %f";
                $values[] = $min_price;
            }
            if ($max_price !== null) {
                $where[] = "$effective <= %f";
                $values[] = $max_price;
            }
            if ($on_sale) {
                $where[] = 'sale_price > 0 AND sale_price < regular_price';
            }

            $sql = "SELECT product_id FROM $products_table WHERE " . implode(' AND ', $where);
            $matched = array_map('absint', $wpdb->get_col($values ? $wpdb->prepare($sql, $values) : $sql));

            $post__in = $post__in ? array_values(array_intersect($post__in, $matched)) : $matched;
            /* No match must mean no products, not "no restriction". */
            if (empty($post__in)) $post__in = [0];
        }


        if (!empty($keyword)) {
            $query_args['s'] = $keyword;
        }
        if (!empty($post__in)) {
            $query_args['post__in'] = $post__in;
        }
        if (!empty($post__not_in)) {
            $query_args['post__not_in'] = $post__not_in;
        }

        if (!empty($tags_in)) {
            $tax_query[] = array(
                'taxonomy' => 'product_tag',
                'field'    => 'slug',
                'terms'    => $tags_in,
                'operator'    => 'IN',
            );
        }
        if (!empty($brands_in)) {
            $tax_query[] = array(
                'taxonomy' => 'product_brand',
                'field'    => 'slug',
                'terms'    => $brands_in,
                'operator'    => 'IN',
            );
        }

        if (!empty($categories)) {
            $tax_query[] = array(
                'taxonomy' => 'product_cat',
                'field'    => 'slug',
                'terms'    => $categories,
                'operator'    => 'IN',
            );
        }

        $tax_query[] = array(
            'taxonomy' => 'product_visibility',
            'field'    => 'slug',
            'terms'    => ['exclude-from-search', 'exclude-from-catalog'],
            'operator'    => 'NOT IN',
        );



        if (!empty($per_page)) {
            $query_args['posts_per_page'] = $per_page;
        }
        if (!empty($paged)) {
            $query_args['paged'] = $paged;
        }
        if (!empty($orderby)) {
            $query_args['orderby'] = $orderby;
        }
        if (!empty($order)) {
            $query_args['order'] = $order;
        }
        if (!empty($meta_query)) {
            $query_args['meta_query'] = $meta_query;
        }
        if (!empty($tax_query)) {
            $query_args['tax_query'] = $tax_query;
        }




        /*
            Feed-sized query. The feed can ask for 1000 products, so nothing here
            runs per product: price/stock/gallery rows come from cstore_products
            in one query, thumbnails and terms are primed in bulk, and only the
            fields the feed uses are returned. The old full-row merge produced
            ~4 MB of JSON for 1000 products - over Next.js's 2 MB fetch-cache
            limit, so the feed was never cached and every hit came back here.
        */
        $query_args['no_found_rows'] = false;
        $query_args['update_post_meta_cache'] = true;
        $query_args['update_post_term_cache'] = true;


        $wp_query = new WP_Query($query_args);
        $posts = $wp_query->posts;

        $entries = [];

        if (!empty($posts)) {
            update_post_thumbnail_cache($wp_query);

            global $wpdb;
            $post_ids = array_map('intval', wp_list_pluck($posts, 'ID'));
            $placeholders = implode(',', array_fill(0, count($post_ids), '%d'));
            $rows = $wpdb->get_results(
                $wpdb->prepare(
                    "SELECT id, product_id, sku, stock_status, stock_count, regular_price, sale_price, gallery
                     FROM {$wpdb->prefix}cstore_products WHERE product_id IN ($placeholders)",
                    $post_ids
                ),
                ARRAY_A
            );
            $rows_by_post = [];
            foreach ($rows as $row) {
                $rows_by_post[(int) $row['product_id']] = $row;
            }

            $term_list = function ($post_id, $taxonomy) {
                $terms = get_the_terms($post_id, $taxonomy);
                if (!$terms || is_wp_error($terms)) return [];
                return array_values(array_map(function ($term) {
                    return ["name" => $term->name, "slug" => $term->slug];
                }, $terms));
            };

            foreach ($posts as $postData) {
                $post_id = (int) $postData->ID;
                $row = $rows_by_post[$post_id] ?? null;

                /* Block tags become spaces first so paragraphs do not run
                   together ("PiecesPotty") once the HTML is stripped. */
                $description = strip_shortcodes(
                    !empty($postData->post_content) ? $postData->post_content : $postData->post_excerpt
                );
                $description = preg_replace('/<\/?(p|br|div|li|ul|ol|h[1-6]|tr|td)\b[^>]*>/i', ' ', (string) $description);
                $description = trim(preg_replace('/\s+/u', ' ', wp_strip_all_tags($description)));
                if (mb_strlen($description) > $description_length) {
                    $description = rtrim(mb_substr($description, 0, $description_length - 1)) . '…';
                }

                $gallery = [];
                if ($row && !empty($row['gallery'])) {
                    $decoded = json_decode($row['gallery'], true);
                    foreach (is_array($decoded) ? $decoded : [] as $image) {
                        if (!empty($image['src'])) $gallery[] = ["src" => $image['src']];
                    }
                }

                $sale_price = $row ? (float) $row['sale_price'] : 0;
                $regular_price = $row ? (float) $row['regular_price'] : 0;

                $entries[] = [
                    /* cstore_products row id - what the Pixel sends as content_ids.
                       Products without a row fall back to the post ID, as before. */
                    "id" => $row ? $row['id'] : (string) $post_id,
                    "product_id" => $post_id,
                    "title" => $postData->post_title,
                    "slug" => $postData->post_name,
                    "description" => $description,
                    "post_thumbnail_url" => get_the_post_thumbnail_url($post_id) ?: '',
                    "gallery" => $gallery,
                    "sku" => $row ? (string) $row['sku'] : '',
                    "stock_status" => $row ? $row['stock_status'] : '',
                    "stock_count" => $row ? $row['stock_count'] : null,
                    "regular_price" => $row ? $row['regular_price'] : '0',
                    "sale_price" => $row ? $row['sale_price'] : '0',
                    "price" => $sale_price > 0 ? $sale_price : $regular_price,
                    "categories" => $term_list($post_id, 'product_cat'),
                    "tags" => $term_list($post_id, 'product_tag'),
                    "brands" => $term_list($post_id, 'product_brand'),
                ];
            }
        }

        $total = $wp_query->found_posts;
        $response = [];
        $response['total'] = $total;
        $response['max_pages'] = $per_page ? ceil($total / $per_page) : 0;
        $response['posts'] = $entries;


        die(wp_json_encode($response));
    }











    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function get_wishlists($request)
    {
        // $token = $request->get_header('Authorization');


        // if (!$token) {
        //     return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        // }

        // // Remove "Bearer " prefix if present
        // $token = str_replace('Bearer ', '', $token);

        // // Decode the token
        // try {
        //     $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        // } catch (Exception $e) {
        //     return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        // }


        // $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        // if (!$user_id) {
        //     return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        // }



        // $user = get_user_by('id', $user_id);

        // if (!$user) {
        //     return new WP_Error('user_not_found', 'User not found', array('status' => 404));
        // }

        // $userRoles = isset($user->roles) ? $user->roles : [];
        // $isAdmin = in_array('administrator', $userRoles) ? true : false;


        $paged     = isset($request['paged']) ? absint($request['paged']) : 1;
        $per_page     = isset($request['per_page']) ? absint($request['per_page']) : 10;
        $orderby     = isset($request['orderby']) ? sanitize_text_field($request['orderby']) : "";
        $order     = isset($request['order']) ? sanitize_text_field($request['order']) : "";
        $keyword     = isset($request['keyword']) ? sanitize_text_field($request['keyword']) : "";
        $post__in     = isset($request['post__in']) ? ($request['post__in']) : [];
        $post__not_in     = isset($request['post__not_in']) ? ($request['post__not_in']) : [];



        $query_args = [];
        $meta_query = [];
        $tax_query = [];

        $query_args['post_type'] = 'wishlist';
        $query_args['post_status'] = 'any';


        if (!empty($paged)) {
            $query_args['paged'] = $paged;
        }
        if (!empty($keyword)) {
            $query_args['s'] = $keyword;
        }
        if (!empty($post__in)) {
            $query_args['post__in'] = $post__in;
        }
        if (!empty($post__not_in)) {
            $query_args['post__not_in'] = $post__not_in;
        }


        if (!empty($per_page)) {
            $query_args['posts_per_page'] = $per_page;
        }
        if (!empty($paged)) {
            $query_args['paged'] = $paged;
        }
        if (!empty($orderby)) {
            $query_args['orderby'] = $orderby;
        }
        if (!empty($order)) {
            $query_args['order'] = $order;
        }
        if (!empty($meta_query)) {
            $query_args['meta_query'] = $meta_query;
        }
        if (!empty($tax_query)) {
            $query_args['tax_query'] = $tax_query;
        }

        $wp_query = new WP_Query($query_args);


        $entries = [];

        if ($wp_query->have_posts()) :
            $count = 1;

            while ($wp_query->have_posts()) : $wp_query->the_post();

                $post_id = get_the_ID();
                $postData = get_post($post_id);


                $post_thumbnail_url = get_the_post_thumbnail_url($post_id);
                $featured = get_post_meta($post_id, 'featured', true);
                $sale_price = get_post_meta($post_id, 'sale_price', true);
                $sku = get_post_meta($post_id, 'sku', true);
                $regular_price = get_post_meta($post_id, 'regular_price', true);
                $stock_status = get_post_meta($post_id, 'stock_status', true);
                $stock_count = get_post_meta($post_id, 'stock_count', true);
                $gallery = get_post_meta($post_id, 'gallery', true);
                $addons = get_post_meta($post_id, 'addons', true);
                $downloads = get_post_meta($post_id, 'downloads', true);
                $weight = get_post_meta($post_id, 'weight', true);
                $length = get_post_meta($post_id, 'length', true);
                $width = get_post_meta($post_id, 'width', true);
                $height = get_post_meta($post_id, 'height', true);
                $upsells = get_post_meta($post_id, 'upsells', true);
                $crosssells = get_post_meta($post_id, 'crosssells', true);
                $faq = get_post_meta($post_id, 'faq', true);
                $related_products = get_post_meta($post_id, 'related_products', true);
                $variations = get_post_meta($post_id, 'variations', true);

                $categories = get_the_terms($post_id, 'product_cat');
                $categories = $categories ? $categories : [];

                $tags = get_the_terms($post_id, 'product_tag');
                $tags = $tags ? $tags : [];

                $categoriesData = [];
                foreach ($categories as $index => $category) {



                    $categoriesData[$index] = [
                        "term_id" => $category->term_id,
                        "name" => $category->name,
                        "slug" => $category->slug,
                    ];
                }


                $tagsData = [];
                foreach ($tags as $index => $tag) {

                    $tagsData[$index] = [
                        "term_id" => $tag->term_id,
                        "name" => $tag->name
                    ];
                }


                $categories = [];
                $tags = [];
                $brands = [];
                $brands = [];

                $entries[] = [
                    "id" => isset($postData->ID) ? $postData->ID : null,
                    "title" => isset($postData->post_title) ? $postData->post_title : null,
                    "status" => isset($postData->post_status) ? $postData->post_status : null,
                    "sku" => $sku,
                    "post_thumbnail_url" => $post_thumbnail_url,
                    "featured" => $featured,
                    "sale_price" => $sale_price,
                    "regular_price" => $regular_price,
                    "categories" => $categoriesData,
                    "tags" => $tagsData,
                    "brands" => $brands,
                    "stock_status" => $stock_status,
                    "stock_count" => $stock_count,
                    "gallery" => $gallery,
                    "addons" => $addons,
                    "downloads" => $downloads,
                    "weight" => $weight,
                    "length" => $length,
                    "width" => $width,
                    "height" => $height,
                    "upsells" => $upsells,
                    "crosssells" => $crosssells,
                    "faq" => $faq,
                    "related_products" => $related_products,
                    "variations" => $variations,
                ];

            endwhile;
            wp_reset_query();

        else:


        endif;

        $total = $wp_query->found_posts;


        $max_pages = ceil($total / $per_page);
        $response['total'] = $total;
        $response['max_pages'] = $max_pages;
        $response['posts'] = $entries;


        die(wp_json_encode($response));
    }
    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function update_coupon($request)
    {
        /* A valid token used to be enough: any customer could edit any coupon. */
        $staff = $this->require_coupon_staff($request);
        if (is_wp_error($staff)) {
            return $staff;
        }



        $token = $request->get_header('Authorization');



        if (!$token) {
            return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        }

        // Remove "Bearer " prefix if present
        $token = str_replace('Bearer ', '', $token);


        // Decode the token
        try {
            $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        } catch (Exception $e) {
            return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        }


        // Get user by ID
        // $user = get_user_by('id', $decoded_token->sub);



        $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        if (!$user_id) {
            return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        }
        $body = $request->get_body();

        // $body_arr = json_decode($body);
        $body_arr = json_decode($body, true);


        $post_id     = isset($request['id']) ? sanitize_text_field($request['id']) : 0;

        /*
            Only coupons. The user, rider, seller and supplier editors were copies
            of the coupon editor and sent their person's user ID here, which read
            (and on save overwrote) whatever post had that number.
        */
        if (empty($post_id) || get_post_type($post_id) !== 'coupon') {
            return new WP_Error('not_a_coupon', 'That is not a coupon', array('status' => 400));
        }

        $post_title = $request->get_param('title');
        $post_status = $request->get_param('postStatus');




        $response = [];

        /* One code, one coupon - checked before anything is saved. Two coupons
           with the same code made the cart pick whichever was newest. */
        $coupon_code = isset($body_arr['couponCode']) ? trim(sanitize_text_field($body_arr['couponCode'])) : '';
        if ($coupon_code !== '') {
            $clash = get_posts([
                'post_type'    => 'coupon',
                'post_status'  => ['publish', 'draft', 'pending', 'private', 'future'],
                'meta_key'     => 'couponCode',
                'meta_value'   => $coupon_code,
                'post__not_in' => [(int) $post_id],
                'fields'       => 'ids',
                'numberposts'  => 1,
            ]);
            if (!empty($clash)) {
                $response['errors'] = true;
                /* translators: 1: coupon code, 2: the other coupon's ID */
                $response['message'] = sprintf(__('The code %1$s is already used by coupon #%2$d. Pick another code.', 'combostore-server'), $coupon_code, $clash[0]);
                die(wp_json_encode($response));
            }
        }

        $postData = [
            "ID" => $post_id,
            "post_title" => $post_title,
            "post_status" => $post_status,
        ];
        wp_update_post($postData);


        if (isset($body_arr['couponType'])) {
            /* percent | fixed | free_shipping - anything else would price as no discount at all. */
            $coupon_type = in_array($body_arr['couponType'], ['percent', 'fixed', 'free_shipping'], true) ? $body_arr['couponType'] : 'percent';
            update_post_meta($post_id, 'couponType', $coupon_type);
        }
        /* limit was shown in the editor but never saved. */
        if (isset($body_arr['limit'])) {
            update_post_meta($post_id, 'limit', $body_arr['limit'] === '' ? '' : absint($body_arr['limit']));
        }
        /*
            Addons: each switches on one restriction. One that is off has its
            fields cleared, so a rule hidden in the editor never keeps applying.
        */
        if (isset($body_arr['addons']) && is_array($body_arr['addons'])) {
            $addons = array_values(array_intersect(self::COUPON_ADDONS, array_map('strval', $body_arr['addons'])));
            update_post_meta($post_id, 'addons', $addons);

            $addon_fields = [
                'products'   => ['products' => []],
                'categories' => ['categories' => []],
                'spend'      => ['minSpend' => '', 'maxSpend' => ''],
                'expiry'     => ['startDate' => '', 'endDate' => ''],
                'customer'   => ['customerRule' => ''],
                'user'       => ['users' => []],
            ];
            foreach ($addon_fields as $addon => $fields) {
                if (!in_array($addon, $addons, true)) {
                    $body_arr = array_merge($body_arr, $fields);
                }
            }
        }

        foreach (['minSpend', 'maxSpend', 'maxDiscount'] as $money_key) {
            if (isset($body_arr[$money_key])) {
                $money = $body_arr[$money_key] === '' ? '' : max(0, (float) $body_arr[$money_key]);
                update_post_meta($post_id, $money_key, $money);
            }
        }
        if (isset($body_arr['freeShipping'])) {
            update_post_meta($post_id, 'freeShipping', rest_sanitize_boolean($body_arr['freeShipping']) ? 'yes' : '');
        }
        if (isset($body_arr['products']) && is_array($body_arr['products'])) {
            $products = [];
            foreach ($body_arr['products'] as $item) {
                $product_id = absint(is_array($item) ? ($item['id'] ?? 0) : $item);
                if ($product_id) {
                    $products[$product_id] = ['id' => $product_id, 'title' => get_the_title($product_id)];
                }
            }
            update_post_meta($post_id, 'products', array_values($products));
        }
        if (isset($body_arr['categories']) && is_array($body_arr['categories'])) {
            $categories = [];
            foreach ($body_arr['categories'] as $item) {
                $term = get_term(absint(is_array($item) ? ($item['term_id'] ?? 0) : $item), 'product_cat');
                if ($term && !is_wp_error($term)) {
                    $categories[$term->term_id] = ['term_id' => $term->term_id, 'name' => $term->name, 'slug' => $term->slug];
                }
            }
            update_post_meta($post_id, 'categories', array_values($categories));
        }
        if (isset($body_arr['users']) && is_array($body_arr['users'])) {
            $users = [];
            foreach ($body_arr['users'] as $item) {
                $person = get_user_by('id', absint(is_array($item) ? ($item['id'] ?? 0) : $item));
                if ($person) {
                    $users[$person->ID] = ['id' => $person->ID, 'name' => $person->display_name, 'email' => $person->user_email];
                }
            }
            update_post_meta($post_id, 'users', array_values($users));
        }
        if (isset($body_arr['customerRule'])) {
            $rule = in_array($body_arr['customerRule'], ['logged_in', 'new', 'returning'], true) ? $body_arr['customerRule'] : '';
            update_post_meta($post_id, 'customerRule', $rule);
        }
        if (isset($body_arr['couponCode'])) {
            /* One code, one coupon. Two published coupons with the same code made
               the cart pick whichever was newest. Codes match case-insensitively,
               as the lookup does. */
            update_post_meta($post_id, 'couponCode', trim(sanitize_text_field($body_arr['couponCode'])));
        }
        if (isset($body_arr['startDate'])) {
            update_post_meta($post_id, 'startDate', $body_arr['startDate']);
        }
        if (isset($body_arr['endDate'])) {
            update_post_meta($post_id, 'endDate', $body_arr['endDate']);
        }
        if (isset($body_arr['per_page'])) {

            update_post_meta($post_id, 'per_page', $body_arr['per_page']);
        }
        if (isset($body_arr['amount'])) {
            update_post_meta($post_id, 'amount', $body_arr['amount']);
        }
        if (isset($body_arr['amountUnit'])) {
            update_post_meta($post_id, 'amountUnit', $body_arr['amountUnit']);
        }



        die(wp_json_encode($response));
    }
    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function get_redx_areas($request)
    {


        $token = $request->get_header('Authorization');



        if (!$token) {
            return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        }

        // Remove "Bearer " prefix if present
        $token = str_replace('Bearer ', '', $token);


        // Decode the token
        try {
            $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        } catch (Exception $e) {
            return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        }


        // Get user by ID
        // $user = get_user_by('id', $decoded_token->sub);



        $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        if (!$user_id) {
            return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        }
        $body = $request->get_body();

        // $body_arr = json_decode($body);
        $body_arr = json_decode($body, true);


        $post_id     = isset($request['id']) ? sanitize_text_field($request['id']) : 0;

        $post_title = $request->get_param('title');
        $post_status = $request->get_param('postStatus');




        $response = [];

        $RedxCourier = new RedxCourier();

        $getAreas = $RedxCourier->getAreas();



        die(wp_json_encode($getAreas));
    }


    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    /**
     * Top referrers for the dashboard. Body: start_date, end_date (yyyy-mm-dd),
     * group (source | medium | campaign | host), paged, per_page. Capability
     * gating (any Stats view cap, staff only) is ComboStoreRolePermissions'.
     */
    /**
     * Top locations for the dashboard. Body: start_date, end_date (yyyy-mm-dd),
     * group (country | city), paged, per_page. Gated like get_top_referrers.
     */
    /**
     * Top products for one city, for the dashboard. Body: start_date, end_date,
     * country, city (codes as stored; empty = the busiest city), paged,
     * per_page. Gated like get_top_locations.
     */
    /**
     * Today's orders for the dashboard. Body: date (yyyy-mm-dd, the viewer's
     * today), time (HH:MM:SS, the viewer's clock - yesterday is compared up to
     * it), paged, per_page. Order view capability, staff only
     * (ComboStoreRolePermissions).
     */
    public function get_today_orders($request)
    {
        $token = $request->get_header('Authorization');
        if (!$token) {
            return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        }
        try {
            $decoded_token = JWT::decode(str_replace('Bearer ', '', $token), new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        } catch (Exception $e) {
            return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        }
        $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;
        if (!$user_id) {
            return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        }

        $body = json_decode($request->get_body(), true);
        if (!is_array($body)) $body = [];

        die(wp_json_encode((new ComboStoreStats())->get_today_orders($body)));
    }

    public function get_top_locations($request)
    {
        $token = $request->get_header('Authorization');
        if (!$token) {
            return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        }
        try {
            $decoded_token = JWT::decode(str_replace('Bearer ', '', $token), new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        } catch (Exception $e) {
            return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        }
        $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;
        if (!$user_id) {
            return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        }

        $body = json_decode($request->get_body(), true);
        if (!is_array($body)) $body = [];

        die(wp_json_encode((new ComboStoreStats())->get_top_locations($body)));
    }

    public function get_top_referrers($request)
    {
        $token = $request->get_header('Authorization');
        if (!$token) {
            return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        }
        try {
            $decoded_token = JWT::decode(str_replace('Bearer ', '', $token), new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        } catch (Exception $e) {
            return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        }
        $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;
        if (!$user_id) {
            return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        }

        $body = json_decode($request->get_body(), true);
        if (!is_array($body)) $body = [];

        die(wp_json_encode((new ComboStoreStats())->get_top_referrers($body)));
    }

    public function get_top_object_from_orders($request)
    {


        $token = $request->get_header('Authorization');



        if (!$token) {
            return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        }

        // Remove "Bearer " prefix if present
        $token = str_replace('Bearer ', '', $token);


        // Decode the token
        try {
            $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        } catch (Exception $e) {
            return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        }


        // Get user by ID
        // $user = get_user_by('id', $decoded_token->sub);



        $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        if (!$user_id) {
            return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        }
        $body = $request->get_body();

        // $body_arr = json_decode($body);
        $body_arr = json_decode($body, true);


        // $post_id     = isset($request['id']) ? sanitize_text_field($request['id']) : 0;

        // $post_title = $request->get_param('title');
        // $post_status = $request->get_param('postStatus');




        $response = [];

        $ComboStoreStats = new ComboStoreStats();

        $getAreas = $ComboStoreStats->get_top_object_from_orders($body_arr);



        die(wp_json_encode($getAreas));
    }
    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function get_top_customers($request)
    {


        $token = $request->get_header('Authorization');



        if (!$token) {
            return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        }

        // Remove "Bearer " prefix if present
        $token = str_replace('Bearer ', '', $token);


        // Decode the token
        try {
            $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        } catch (Exception $e) {
            return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        }


        // Get user by ID
        // $user = get_user_by('id', $decoded_token->sub);



        $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        if (!$user_id) {
            return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        }

        /* This lists customers' contact details and spending, so it is for the roles the sidebar shows it to. */
        $user = get_user_by('id', $user_id);

        if (!$user || !array_intersect(['administrator', 'store_manager'], (array) $user->roles)) {
            return new WP_Error('forbidden', 'You are not allowed to view top customers', array('status' => 403));
        }
        $body = $request->get_body();

        // $body_arr = json_decode($body);
        $body_arr = json_decode($body, true);


        // $post_id     = isset($request['id']) ? sanitize_text_field($request['id']) : 0;

        // $post_title = $request->get_param('title');
        // $post_status = $request->get_param('postStatus');




        $response = [];

        $ComboStoreStats = new ComboStoreStats();

        $getAreas = $ComboStoreStats->get_top_customers($body_arr);



        die(wp_json_encode($getAreas));
    }









    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function get_top_selling_products($request)
    {


        $token = $request->get_header('Authorization');



        if (!$token) {
            return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        }

        // Remove "Bearer " prefix if present
        $token = str_replace('Bearer ', '', $token);


        // Decode the token
        try {
            $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        } catch (Exception $e) {
            return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        }


        // Get user by ID
        // $user = get_user_by('id', $decoded_token->sub);



        $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        if (!$user_id) {
            return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        }

        /* Sales and revenue figures, so it is for the roles the sidebar shows it to. */
        $user = get_user_by('id', $user_id);

        if (!$user || !array_intersect(['administrator', 'store_manager'], (array) $user->roles)) {
            return new WP_Error('forbidden', 'You are not allowed to view top selling products', array('status' => 403));
        }
        $body = $request->get_body();

        // $body_arr = json_decode($body);
        $body_arr = json_decode($body, true);


        // $post_id     = isset($request['id']) ? sanitize_text_field($request['id']) : 0;

        // $post_title = $request->get_param('title');
        // $post_status = $request->get_param('postStatus');




        $response = [];

        $ComboStoreStats = new ComboStoreStats();

        $getTopSellingProducts = $ComboStoreStats->get_top_selling_products($body_arr);



        die(wp_json_encode($getTopSellingProducts));
    }







    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function get_coupon($request)
    {
        /* Any coupon, or any post by ID, used to be readable by anyone. */
        $staff = $this->require_coupon_staff($request);
        if (is_wp_error($staff)) {
            return $staff;
        }

        // $token = $request->get_header('Authorization');


        // if (!$token) {
        //     return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        // }

        // // Remove "Bearer " prefix if present
        // $token = str_replace('Bearer ', '', $token);

        // // Decode the token
        // try {
        //     $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        // } catch (Exception $e) {
        //     return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        // }


        // $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        // if (!$user_id) {
        //     return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        // }



        // $user = get_user_by('id', $user_id);

        // if (!$user) {
        //     return new WP_Error('user_not_found', 'User not found', array('status' => 404));
        // }

        // $userRoles = isset($user->roles) ? $user->roles : [];
        // $isAdmin = in_array('administrator', $userRoles) ? true : false;




        $post_id     = isset($request['id']) ? absint($request['id']) : "";

        /*
            Only coupons. The user, rider, seller and supplier editors were copies
            of the coupon editor and sent their person's user ID here, which read
            (and on save overwrote) whatever post had that number.
        */
        if (empty($post_id) || get_post_type($post_id) !== 'coupon') {
            return new WP_Error('not_a_coupon', 'That is not a coupon', array('status' => 400));
        }

        $postData = get_post($post_id);


        $productData = [];


        $couponCode = get_post_meta($post_id, 'couponCode', true);
        $couponType = get_post_meta($post_id, 'couponType', true);
        $startDate = get_post_meta($post_id, 'startDate', true);
        $endDate = get_post_meta($post_id, 'endDate', true);
        $limit = get_post_meta($post_id, 'limit', true);
        $amount = get_post_meta($post_id, 'amount', true);

        $response = [];

        if (isset($postData->ID)) {
            $productData = [
                "id" => $postData->ID,
                "title" => $postData->post_title,
                "postStatus" => $postData->post_status,
                "couponCode" => $couponCode,
                "amount" => $amount,
                "couponType" => $couponType,
                "startDate" => $startDate,
                "endDate" => $endDate,
                "limit" => $limit,
                "minSpend" => get_post_meta($post_id, 'minSpend', true),
                "maxSpend" => get_post_meta($post_id, 'maxSpend', true),
                "maxDiscount" => get_post_meta($post_id, 'maxDiscount', true),
                "freeShipping" => get_post_meta($post_id, 'freeShipping', true) === 'yes',
                "addons" => $this->coupon_list_meta($post_id, 'addons'),
                "products" => $this->coupon_list_meta($post_id, 'products'),
                "categories" => $this->coupon_list_meta($post_id, 'categories'),
                "customerRule" => get_post_meta($post_id, 'customerRule', true),
                /* Names and emails: this route is staff-only (require_coupon_staff above). */
                "users" => $this->coupon_list_meta($post_id, 'users'),

            ];



            $response['coupon'] = $productData;
        }



        die(wp_json_encode($response));
    }
    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function get_coupon_details($request)
    {
        // $token = $request->get_header('Authorization');


        // if (!$token) {
        //     return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        // }

        // // Remove "Bearer " prefix if present
        // $token = str_replace('Bearer ', '', $token);

        // // Decode the token
        // try {
        //     $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        // } catch (Exception $e) {
        //     return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        // }


        // $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        // if (!$user_id) {
        //     return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        // }



        // $user = get_user_by('id', $user_id);

        // if (!$user) {
        //     return new WP_Error('user_not_found', 'User not found', array('status' => 404));
        // }

        // $userRoles = isset($user->roles) ? $user->roles : [];
        // $isAdmin = in_array('administrator', $userRoles) ? true : false;




        $couponCode     = isset($request['couponCode']) ? sanitize_text_field($request['couponCode']) : "";

        if (!empty($couponCode)) {

            $posts = get_posts([
                'post_type'  => 'coupon', // or your custom post type
                'post_status'  => 'publish', // or your custom post type
                'meta_key'   => 'couponCode',
                'meta_value' => $couponCode,
                'fields'     => 'ids', // return only IDs
            ]);



            if (!empty($posts)) {
                $post_id = $posts[0]; // first matching post ID
            } else {
                /* A draft coupon is not "missing" - say it is not live, so the store owner knows to publish it. */
                $unpublished = get_posts([
                    'post_type'   => 'coupon',
                    'post_status' => ['draft', 'pending', 'private', 'future'],
                    'meta_key'    => 'couponCode',
                    'meta_value'  => $couponCode,
                    'fields'      => 'ids',
                    'numberposts' => 1,
                ]);
                $response['errors'] = true;
                $response['message'] = !empty($unpublished)
                    ? __("This coupon isn't active yet.", 'combostore-server')
                    : __("Coupon doesn't exist.", 'combostore-server');
                die(wp_json_encode($response));
            }
        }


        $postData = get_post($post_id);


        $productData = [];


        $couponCode = get_post_meta($post_id, 'couponCode', true);
        $couponType = get_post_meta($post_id, 'couponType', true);
        $startDate = get_post_meta($post_id, 'startDate', true);
        $endDate = get_post_meta($post_id, 'endDate', true);
        $limit = get_post_meta($post_id, 'limit', true);
        $amount = get_post_meta($post_id, 'amount', true);

        $today = new DateTime(); // current date
        /* An empty date is no bound. new DateTime('') is "now", which put a coupon
           with no start date permanently "waiting" and one with no end date expired. */
        $start = !empty($startDate) ? new DateTime($startDate) : new DateTime('@0');
        $end   = !empty($endDate) ? new DateTime($endDate) : new DateTime('9999-12-31');

        if ($today <= $start) {
            $status = "waiting";

            $response['errors'] = true;
            $response['message'] = __("Oppps sorry! Coupon is waiting to publish.", 'combostore-server');
            die(wp_json_encode($response));
        } else if ($today >= $end) {
            $status = "expired";

            $response['errors'] = true;
            $response['message'] = __("Oppps sorry! Coupon has expired.", 'combostore-server');
            die(wp_json_encode($response));
        } else if ($today >= $start && $today <= $end) {
            $status = "active";
        } else {
            $status = "error";

            $response['errors'] = true;
            $response['message'] = __("There is an error.", 'combostore-server');
            die(wp_json_encode($response));
        }



        $productData = [
            "id" => $postData->ID,
            "title" => $postData->post_title,

            "postStatus" => $postData->post_status,
            "couponCode" => $couponCode,
            "amount" => $amount,
            "couponType" => $couponType,
            "startDate" => $startDate,
            "endDate" => $endDate,
            "limit" => $limit,
            "status" => $status,
            "minSpend" => get_post_meta($post_id, 'minSpend', true),
            "maxSpend" => get_post_meta($post_id, 'maxSpend', true),
            "maxDiscount" => get_post_meta($post_id, 'maxDiscount', true),
            "freeShipping" => get_post_meta($post_id, 'freeShipping', true) === 'yes',
            /* What the cart needs to price only the covered lines. The chosen users stay private. */
            "products" => array_map(function ($p) {
                return ['id' => $p['id'] ?? 0, 'title' => $p['title'] ?? ''];
            }, $this->coupon_list_meta($post_id, 'products')),
            "categories" => array_map(function ($c) {
                return ['term_id' => $c['term_id'] ?? 0, 'name' => $c['name'] ?? '', 'slug' => $c['slug'] ?? ''];
            }, $this->coupon_list_meta($post_id, 'categories')),

        ];

        $refuse = function ($message) {
            die(wp_json_encode(['errors' => true, 'message' => $message]));
        };

        /* A percent / flat coupon with no amount and no free delivery "applied" and took nothing off. */
        if (
            in_array($couponType, ['percent', 'fixed', ''], true) && (float) $amount <= 0
            && get_post_meta($post_id, 'freeShipping', true) !== 'yes'
        ) {
            $refuse(__("This coupon doesn't have a discount set up yet.", 'combostore-server'));
        }

        /* Spend, when the cart sent its subtotal. The cart re-checks as items change. */
        $min_spend = (float) get_post_meta($post_id, 'minSpend', true);
        $max_spend = (float) get_post_meta($post_id, 'maxSpend', true);
        $cart_total = isset($request['cartTotal']) ? (float) $request['cartTotal'] : null;
        if ($min_spend > 0 && $cart_total !== null && $cart_total < $min_spend) {
            /* translators: %s: minimum cart subtotal */
            $refuse(sprintf(__('Add items worth at least %s to use this coupon.', 'combostore-server'), $min_spend));
        }
        if ($max_spend > 0 && $cart_total !== null && $cart_total > $max_spend) {
            /* translators: %s: maximum cart subtotal */
            $refuse(sprintf(__('This coupon is only for carts up to %s.', 'combostore-server'), $max_spend));
        }

        /* Products / categories: at least one cart line has to be covered. Categories
           are read from the product itself, not from what the cart says it has. */
        $coupon_products = array_map('absint', wp_list_pluck($this->coupon_list_meta($post_id, 'products'), 'id'));
        $coupon_categories = array_map('absint', wp_list_pluck($this->coupon_list_meta($post_id, 'categories'), 'term_id'));
        $cart_items = isset($request['cartItems']) && is_array($request['cartItems']) ? $request['cartItems'] : null;
        if ((!empty($coupon_products) || !empty($coupon_categories)) && $cart_items !== null) {
            $covered = false;
            foreach ($cart_items as $item) {
                $product_id = absint(is_array($item) ? ($item['product_id'] ?? 0) : 0);
                if (!$product_id) {
                    continue;
                }
                if (
                    in_array($product_id, $coupon_products, true)
                    || (!empty($coupon_categories) && has_term($coupon_categories, 'product_cat', $product_id))
                ) {
                    $covered = true;
                    break;
                }
            }
            if (!$covered) {
                $refuse(__('None of the items in your cart qualify for this coupon.', 'combostore-server'));
            }
        }

        /* Customer / user rules: who the shopper is comes from their token only. */
        $customer_rule = get_post_meta($post_id, 'customerRule', true);
        $coupon_users = array_map('absint', wp_list_pluck($this->coupon_list_meta($post_id, 'users'), 'id'));
        if (!empty($customer_rule) || !empty($coupon_users)) {
            $shopper = $request->get_header('Authorization') ? $this->get_ticket_user($request) : null;
            if (!$shopper || is_wp_error($shopper)) {
                $refuse(__('Please sign in to use this coupon.', 'combostore-server'));
            }
            if (!empty($coupon_users) && !in_array((int) $shopper->ID, $coupon_users, true)) {
                $refuse(__("This coupon isn't available for your account.", 'combostore-server'));
            }
            if ($customer_rule === 'new' || $customer_rule === 'returning') {
                global $wpdb;
                $past_orders = (int) $wpdb->get_var($wpdb->prepare(
                    "SELECT COUNT(*) FROM {$wpdb->prefix}cstore_orders WHERE userid = %d AND status NOT IN ('incomplete', 'draft', 'failed', 'canceled', 'cancelled', 'refunded', 'trash')",
                    $shopper->ID
                ));
                if ($customer_rule === 'new' && $past_orders > 0) {
                    $refuse(__('This coupon is for your first order only.', 'combostore-server'));
                }
                if ($customer_rule === 'returning' && $past_orders === 0) {
                    $refuse(__('This coupon is for returning customers.', 'combostore-server'));
                }
            }
        }



        $response['coupon'] = $productData;


        die(wp_json_encode($response));
    }

    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $post_data Post data.
     */
    public function get_chart_data($request)
    {

        $token = $request->get_header('Authorization');


        if (!$token) {
            return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        }

        // Remove "Bearer " prefix if present
        $token = str_replace('Bearer ', '', $token);

        // Decode the token
        try {
            $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        } catch (Exception $e) {
            return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        }


        // Get user by ID
        // $user = get_user_by('id', $decoded_token->sub);



        $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        if (!$user_id) {
            return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        }



        $user = get_user_by('id', $user_id);

        if (!$user) {
            return new WP_Error('user_not_found', 'User not found', array('status' => 404));
        }

        $userRoles = isset($user->roles) ? $user->roles : [];
        $isAdmin = in_array('administrator', $userRoles) ? true : false;

        $range     = isset($request['range']) ? sanitize_text_field($request['range']) : "7days";


        if ($range == '7days') {
            $days = 7;
            $first_date = gmdate('Y-m-d 00:00:00', strtotime("-$days days"));
        }
        if ($range == '15days') {
            $days = 15;
            $first_date = gmdate('Y-m-d 00:00:00', strtotime("-$days days"));
        }
        if ($range == '30days') {
            $days = 30;
            $first_date = gmdate('Y-m-d 00:00:00', strtotime("-$days days"));
        }
        if ($range == '6months') {
            $days = 180;
            $first_date = gmdate('Y-m-d 00:00:00', strtotime("-$days days"));
        }
        if ($range == '1year') {
            $days = 365;
            $first_date = gmdate('Y-m-d 00:00:00', strtotime("-$days days"));
        }

        // Get the date range (last 7 days)
        $last_date = gmdate('Y-m-d 23:59:59');



        if ($range == 'custom') {
            $first_date     = isset($request['first_date']) ? sanitize_text_field($request['first_date']) : "";
            $last_date     = isset($request['last_date']) ? sanitize_text_field($request['last_date']) : "";
        }



        $query_args = [
            'start_date' => $first_date,
            'end_date' => $last_date,
            'user_id' => $user_id,
        ];


        $ComboStoreStats = new ComboStoreStats();

        $get_orders_range = $ComboStoreStats->get_orders_range($request);
        $get_purchases_range = $ComboStoreStats->get_purchases_range($request);
        $get_expenses_range = $ComboStoreStats->get_expenses_range($request);
        $get_refunds_range = $ComboStoreStats->get_refunds_range($request);

        $response['labels'] = $get_orders_range['labels'];
        $response['orders'] = $get_orders_range['dataset'];
        $response['purchases'] = $get_purchases_range['dataset'];
        $response['expenses'] = $get_expenses_range['dataset'];
        $response['refunds'] = $get_refunds_range['dataset'];








        die(wp_json_encode($response));
    }

    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $post_data Post data.
     */
    public function get_stats_purchases($request)
    {

        $token = $request->get_header('Authorization');


        if (!$token) {
            return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        }

        // Remove "Bearer " prefix if present
        $token = str_replace('Bearer ', '', $token);

        // Decode the token
        try {
            $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        } catch (Exception $e) {
            return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        }


        // Get user by ID
        // $user = get_user_by('id', $decoded_token->sub);



        $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        if (!$user_id) {
            return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        }



        $user = get_user_by('id', $user_id);

        if (!$user) {
            return new WP_Error('user_not_found', 'User not found', array('status' => 404));
        }

        $userRoles = isset($user->roles) ? $user->roles : [];
        $isAdmin = in_array('administrator', $userRoles) ? true : false;

        $range     = isset($request['range']) ? sanitize_text_field($request['range']) : "7days";


        if ($range == '7days') {
            $days = 7;
            $first_date = gmdate('Y-m-d 00:00:00', strtotime("-$days days"));
        }
        if ($range == '15days') {
            $days = 15;
            $first_date = gmdate('Y-m-d 00:00:00', strtotime("-$days days"));
        }
        if ($range == '30days') {
            $days = 30;
            $first_date = gmdate('Y-m-d 00:00:00', strtotime("-$days days"));
        }
        if ($range == '6months') {
            $days = 180;
            $first_date = gmdate('Y-m-d 00:00:00', strtotime("-$days days"));
        }
        if ($range == '1year') {
            $days = 365;
            $first_date = gmdate('Y-m-d 00:00:00', strtotime("-$days days"));
        }

        // Get the date range (last 7 days)
        $last_date = gmdate('Y-m-d 23:59:59');



        if ($range == 'custom') {
            $first_date     = isset($request['first_date']) ? sanitize_text_field($request['first_date']) : "";
            $last_date     = isset($request['last_date']) ? sanitize_text_field($request['last_date']) : "";
        }



        $query_args = [
            'start_date' => $first_date,
            'end_date' => $last_date,
            'user_id' => $user_id,
        ];


        $ComboStoreStats = new ComboStoreStats();

        $get_purchases_range = $ComboStoreStats->get_purchases_range($request);




        die(wp_json_encode($get_purchases_range));
    }

    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $post_data Post data.
     */
    public function get_stats_expenses($request)
    {

        $token = $request->get_header('Authorization');


        if (!$token) {
            return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        }

        // Remove "Bearer " prefix if present
        $token = str_replace('Bearer ', '', $token);

        // Decode the token
        try {
            $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        } catch (Exception $e) {
            return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        }


        // Get user by ID
        // $user = get_user_by('id', $decoded_token->sub);



        $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        if (!$user_id) {
            return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        }



        $user = get_user_by('id', $user_id);

        if (!$user) {
            return new WP_Error('user_not_found', 'User not found', array('status' => 404));
        }

        $userRoles = isset($user->roles) ? $user->roles : [];
        $isAdmin = in_array('administrator', $userRoles) ? true : false;

        $range     = isset($request['range']) ? sanitize_text_field($request['range']) : "7days";


        if ($range == '7days') {
            $days = 7;
            $first_date = gmdate('Y-m-d 00:00:00', strtotime("-$days days"));
        }
        if ($range == '15days') {
            $days = 15;
            $first_date = gmdate('Y-m-d 00:00:00', strtotime("-$days days"));
        }
        if ($range == '30days') {
            $days = 30;
            $first_date = gmdate('Y-m-d 00:00:00', strtotime("-$days days"));
        }
        if ($range == '6months') {
            $days = 180;
            $first_date = gmdate('Y-m-d 00:00:00', strtotime("-$days days"));
        }
        if ($range == '1year') {
            $days = 365;
            $first_date = gmdate('Y-m-d 00:00:00', strtotime("-$days days"));
        }

        // Get the date range (last 7 days)
        $last_date = gmdate('Y-m-d 23:59:59');



        if ($range == 'custom') {
            $first_date     = isset($request['first_date']) ? sanitize_text_field($request['first_date']) : "";
            $last_date     = isset($request['last_date']) ? sanitize_text_field($request['last_date']) : "";
        }



        $query_args = [
            'first_date' => $first_date,
            'last_date' => $last_date,
            'user_id' => $user_id,
        ];


        $ComboStoreStats = new ComboStoreStats();

        // $get_orders_range = $ComboStoreStats->get_orders_range($request);
        $get_expenses_range = $ComboStoreStats->get_stats_expenses($query_args);

        //$response['labels'] = $get_orders_range['labels'];

        die(wp_json_encode($get_expenses_range));
    }


    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $post_data Post data.
     */
    public function get_stats_all($request)
    {

        $token = $request->get_header('Authorization');


        if (!$token) {
            return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        }

        // Remove "Bearer " prefix if present
        $token = str_replace('Bearer ', '', $token);

        // Decode the token
        try {
            $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        } catch (Exception $e) {
            return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        }


        // Get user by ID
        // $user = get_user_by('id', $decoded_token->sub);



        $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        if (!$user_id) {
            return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        }



        $user = get_user_by('id', $user_id);

        if (!$user) {
            return new WP_Error('user_not_found', 'User not found', array('status' => 404));
        }

        $userRoles = isset($user->roles) ? $user->roles : [];
        $isAdmin = in_array('administrator', $userRoles) ? true : false;

        $range     = isset($request['range']) ? sanitize_text_field($request['range']) : "7days";


        if ($range == '7days') {
            $days = 7;
            $first_date = gmdate('Y-m-d 00:00:00', strtotime("-$days days"));
        }
        if ($range == '15days') {
            $days = 15;
            $first_date = gmdate('Y-m-d 00:00:00', strtotime("-$days days"));
        }
        if ($range == '30days') {
            $days = 30;
            $first_date = gmdate('Y-m-d 00:00:00', strtotime("-$days days"));
        }
        if ($range == '6months') {
            $days = 180;
            $first_date = gmdate('Y-m-d 00:00:00', strtotime("-$days days"));
        }
        if ($range == '1year') {
            $days = 365;
            $first_date = gmdate('Y-m-d 00:00:00', strtotime("-$days days"));
        }

        // Get the date range (last 7 days)
        $last_date = gmdate('Y-m-d 23:59:59');



        if ($range == 'custom') {
            $first_date     = isset($request['first_date']) ? sanitize_text_field($request['first_date']) : "";
            $last_date     = isset($request['last_date']) ? sanitize_text_field($request['last_date']) : "";
        }



        $query_args = [
            'first_date' => $first_date,
            'last_date' => $last_date,
            'user_id' => $user_id,
        ];


        $ComboStoreStats = new ComboStoreStats();

        $get_orders_stats = $ComboStoreStats->get_orders_stats($query_args);
        $get_stats_expenses = $ComboStoreStats->get_stats_expenses($query_args);
        $get_stats_purchases = $ComboStoreStats->get_stats_purchases($query_args);


        // $response['labels'] = $get_orders_range['labels'];
        $response['orders'] = $get_orders_stats;
        $response['purchases'] = $get_stats_purchases;
        $response['expenses'] = $get_stats_expenses;

        die(wp_json_encode($response));
    }








    public function get_store_total_overviews($request)
    {

        $token = $request->get_header('Authorization');


        if (!$token) {
            return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        }

        // Remove "Bearer " prefix if present
        $token = str_replace('Bearer ', '', $token);

        // Decode the token
        try {
            $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        } catch (Exception $e) {
            return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        }


        // Get user by ID
        // $user = get_user_by('id', $decoded_token->sub);



        $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        if (!$user_id) {
            return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        }



        $user = get_user_by('id', $user_id);

        if (!$user) {
            return new WP_Error('user_not_found', 'User not found', array('status' => 404));
        }

        $userRoles = isset($user->roles) ? $user->roles : [];
        $isAdmin = in_array('administrator', $userRoles) ? true : false;

        $range     = isset($request['range']) ? sanitize_text_field($request['range']) : "7days";


        if ($range == '7days') {
            $days = 7;
            $first_date = gmdate('Y-m-d 00:00:00', strtotime("-$days days"));
        }
        if ($range == '15days') {
            $days = 15;
            $first_date = gmdate('Y-m-d 00:00:00', strtotime("-$days days"));
        }
        if ($range == '30days') {
            $days = 30;
            $first_date = gmdate('Y-m-d 00:00:00', strtotime("-$days days"));
        }
        if ($range == '6months') {
            $days = 180;
            $first_date = gmdate('Y-m-d 00:00:00', strtotime("-$days days"));
        }
        if ($range == '1year') {
            $days = 365;
            $first_date = gmdate('Y-m-d 00:00:00', strtotime("-$days days"));
        }

        // Get the date range (last 7 days)
        $last_date = gmdate('Y-m-d 23:59:59');



        if ($range == 'custom') {
            $first_date     = isset($request['first_date']) ? sanitize_text_field($request['first_date']) : "";
            $last_date     = isset($request['last_date']) ? sanitize_text_field($request['last_date']) : "";
        }



        $query_args = [
            'start_date' => $first_date,
            'end_date' => $last_date,
            'user_id' => $user_id,
        ];


        $ComboStoreStats = new ComboStoreStats();



        $total_products = $ComboStoreStats->total_products($user_id);
        $total_customers = $ComboStoreStats->total_customers($user_id);
        $total_orders = $ComboStoreStats->total_orders($query_args);
        $total_subscriptions = $ComboStoreStats->total_subscriptions($query_args);
        $total_orders_amount = $ComboStoreStats->get_orders_total_amount($query_args);
        $total_trade_price = $ComboStoreStats->get_orders_trade_price($query_args);
        $total_discount_amount = $ComboStoreStats->get_total_discount_amount($query_args);
        $total_tax_amount = $ComboStoreStats->get_total_tax_amount($query_args);
        $total_shipping_amount = $ComboStoreStats->get_total_shipping_amount($query_args);
        $total_gross_profit_amount = $ComboStoreStats->get_total_gross_profit_amount($query_args);
        $total_net_profit_amount = $ComboStoreStats->get_total_net_profit_amount($query_args);


        $total_purchase_amount = $ComboStoreStats->get_purchase_total_amount($query_args);
        $total_expenses_amount = $ComboStoreStats->get_expenses_total_amount($query_args);
        $total_orders_due_amount = $ComboStoreStats->get_orders_total_due_amount($query_args);
        $total_orders_pending_amount = $ComboStoreStats->get_orders_total_pending_amount($query_args);



        $response['total_products'] = $total_products;
        $response['total_customers'] = $total_customers;
        $response['total_orders'] = $total_orders;
        $response['total_subscriptions'] = $total_subscriptions;
        $response['total_orders_amount'] = $total_orders_amount;
        $response['total_discount_amount'] = $total_discount_amount;
        $response['total_tax_amount'] = $total_tax_amount;
        $response['total_trade_price'] = $total_trade_price;
        $response['total_gross_profit_amount'] = $total_gross_profit_amount;
        $response['total_net_profit_amount'] = $total_net_profit_amount;

        $response['total_shipping_amount'] = $total_shipping_amount;
        $response['total_purchase_amount'] = $total_purchase_amount;
        $response['total_expenses_amount'] = $total_expenses_amount;
        $response['total_due_amount'] = $total_orders_due_amount;
        $response['total_pending_amount'] = $total_orders_pending_amount;




        die(wp_json_encode($response));
    }




    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $post_data Post data.
     */
    public function get_orders_stats($request)
    {

        $token = $request->get_header('Authorization');


        if (!$token) {
            return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        }

        // Remove "Bearer " prefix if present
        $token = str_replace('Bearer ', '', $token);

        // Decode the token
        try {
            $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        } catch (Exception $e) {
            return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        }


        // Get user by ID
        // $user = get_user_by('id', $decoded_token->sub);



        $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        if (!$user_id) {
            return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        }



        $user = get_user_by('id', $user_id);

        if (!$user) {
            return new WP_Error('user_not_found', 'User not found', array('status' => 404));
        }

        $userRoles = isset($user->roles) ? $user->roles : [];
        $isAdmin = in_array('administrator', $userRoles) ? true : false;

        $range     = isset($request['range']) ? sanitize_text_field($request['range']) : "7days";
        $customer_id     = isset($request['customer_id']) ? sanitize_text_field($request['customer_id']) : null;
        $product_id     = isset($request['product_id']) ? sanitize_text_field($request['product_id']) : null;
        $orderStatus     = isset($request['orderStatus']) ? sanitize_text_field($request['orderStatus']) : null;
        $paymentStatus     = isset($request['paymentStatus']) ? sanitize_text_field($request['paymentStatus']) : null;
        $paymentMethod     = isset($request['paymentMethod']) ? sanitize_text_field($request['paymentMethod']) : null;


        if ($range == '7days') {
            $days = 7;
            $first_date = gmdate('Y-m-d 00:00:00', strtotime("-$days days"));
            $last_date = gmdate('Y-m-d 23:59:59');
        }
        if ($range == '15days') {
            $days = 15;
            $first_date = gmdate('Y-m-d 00:00:00', strtotime("-$days days"));
            $last_date = gmdate('Y-m-d 23:59:59');
        }
        if ($range == '30days') {
            $days = 30;
            $first_date = gmdate('Y-m-d 00:00:00', strtotime("-$days days"));
            $last_date = gmdate('Y-m-d 23:59:59');
        }
        if ($range == '6months') {
            $days = 180;
            $first_date = gmdate('Y-m-d 00:00:00', strtotime("-$days days"));
            $last_date = gmdate('Y-m-d 23:59:59');
        }
        if ($range == '1year') {
            $days = 365;
            $first_date = gmdate('Y-m-d 00:00:00', strtotime("-$days days"));
            $last_date = gmdate('Y-m-d 23:59:59');
        }

        // Get the date range (last 7 days)


        if ($range == 'custom') {


            $first_date     = isset($request['first_date']) ? sanitize_text_field($request['first_date']) : "";
            $last_date     = isset($request['last_date']) ? sanitize_text_field($request['last_date']) : "";
        }



        $query_args = [
            'first_date' => $first_date,
            'last_date' => $last_date,
            'customer_id' => $customer_id,
            'product_id' => $product_id,
            'orderStatus' => $orderStatus,
            'paymentStatus' => $paymentStatus,
            'paymentMethod' => $paymentMethod,
        ];


        $ComboStoreStats = new ComboStoreStats();

        $stats = $ComboStoreStats->get_orders_stats($query_args);



        die(wp_json_encode($stats));
    }







    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $post_data Post data.
     */
    public function get_total_counts($request)
    {

        $token = $request->get_header('Authorization');


        if (!$token) {
            return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        }

        // Remove "Bearer " prefix if present
        $token = str_replace('Bearer ', '', $token);

        // Decode the token
        try {
            $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        } catch (Exception $e) {
            return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        }


        // Get user by ID
        // $user = get_user_by('id', $decoded_token->sub);



        $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        if (!$user_id) {
            return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        }



        $user = get_user_by('id', $user_id);

        if (!$user) {
            return new WP_Error('user_not_found', 'User not found', array('status' => 404));
        }

        $userRoles = isset($user->roles) ? $user->roles : [];
        $isAdmin = in_array('administrator', $userRoles) ? true : false;





        $ComboStoreStats = new ComboStoreStats();

        $total_products = $ComboStoreStats->total_products($user_id);
        $total_customers = $ComboStoreStats->total_customers($user_id);
        $total_orders = $ComboStoreStats->total_orders($user_id);
        $total_subscriptions = $ComboStoreStats->total_subscriptions($user_id);


        $response['total_products'] = $total_products;
        $response['total_customers'] = $total_customers;
        $response['total_orders'] = $total_orders;
        $response['total_subscriptions'] = $total_subscriptions;





        die(wp_json_encode($response));
    }


    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function submit_comment($request)
    {


        $token = $request->get_header('Authorization');



        if (!$token) {
            return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        }

        // Remove "Bearer " prefix if present
        $token = str_replace('Bearer ', '', $token);


        // Decode the token
        try {
            $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        } catch (Exception $e) {
            return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        }


        // Get user by ID
        // $user = get_user_by('id', $decoded_token->sub);



        $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        if (!$user_id) {
            return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        }

        $user = get_user_by('id', $user_id);


        // $user_id = 1;

        // $body = $request->get_body();

        // $body_arr = json_decode($body);
        // $body_arr = json_decode($body, true);




        // $post_id     = isset($request['id']) ? sanitize_text_field($request['id']) : 0;

        $content = $request->get_param('content');
        $postId = absint($request->get_param('postId'));
        $parentId = $request->get_param('parentId');

        /*
            Reviews and blog comments stay open to anyone logged in. A ticket is a
            private conversation, so only staff and the ticket's owner may reply.
            The id is cast above: "123abc" would otherwise pass as "not a ticket"
            here and still be saved against post 123.
        */
        if (get_post_type($postId) === 'ticket') {
            $is_owner = (int) get_post_field('post_author', $postId) === (int) $user_id;

            if (!$user || (!$is_owner && !$this->is_ticket_staff($user))) {
                return new WP_Error('forbidden', 'You are not allowed to reply to this ticket', array('status' => 403));
            }
        }
        $rate = $request->get_param('rate');

        // Only a numeric 1-5 value counts as a rating, anything else is a plain comment.
        $rate = is_numeric($rate) ? floatval($rate) : 0;

        if ($rate < 1 || $rate > 5) {
            $rate = 0;
        }
        /* What the post really is; the client's postType is only a hint. */
        $postType = get_post_type($postId) ?: $request->get_param('postType');
        $response = [];

        /*
            A product with the "Reviews" addon follows its own review settings
            (ComboStoreProduct::sanitize_review_settings). Staff can always reply.
        */
        $review_settings = $postType === 'cmb_product' ? $this->product_review_settings($postId) : null;
        $is_review_staff = $user && array_intersect(['administrator', 'store_manager', 'shop_manager'], (array) $user->roles);
        $hold_for_approval = false;

        if ($review_settings && !$is_review_staff) {
            if (!$review_settings['enabled']) {
                $response['success'] = false;
                $response['errors']['reviews_closed'] = __("Reviews are closed for this product.", 'combostore-server');
                $response['message'] = $response['errors']['reviews_closed'];
                die(wp_json_encode($response));
            }
            if ($review_settings['verified_only'] && empty($parentId) && !$this->user_bought_product($user_id, $postId)) {
                $response['success'] = false;
                $response['errors']['not_verified'] = __("Only customers who bought this product can review it.", 'combostore-server');
                $response['message'] = $response['errors']['not_verified'];
                die(wp_json_encode($response));
            }
            $hold_for_approval = $review_settings['require_approval'];
        }

        if ($rate) {
            $has_rated_prams = [
                "userid" => $user_id,
                "postId" => $postId,
            ];


            $has_rated = combo_store_has_rated($has_rated_prams);
            // $has_rated = 0; // for testing

            if ($has_rated) {
                $response['errors']['already_rate'] = __("You already rated.", 'combostore-server');

                $response['message'] = __("Thanks for trying, you already rated.", 'combostore-server');
                die(wp_json_encode($response));
            }
        }




        if (empty($content)) {
            $response['errors']['content_missing'] = __("Comment Missing", 'combostore-server');
        }

        $display_name = isset($user->display_name) ? $user->display_name : "";
        $user_email = isset($user->user_email) ? $user->user_email : "";



        $commentdata = array(
            'comment_post_ID' => $postId, // Post ID to attach the comment to
            'comment_author' => $display_name,
            'comment_author_email' => $user_email,
            'comment_author_url' => '',
            'comment_content' => $content,
            'comment_type' => '', // Empty for regular comments
            'comment_parent' => $parentId, // 0 if it's not a reply
            'user_id' => $user_id, // 0 for guest, or provide a user ID
            'comment_approved' => $hold_for_approval ? 0 : 1, // held when the product's reviews need approval
            'avatar' => get_avatar_url($user_email),
            'rate' => $rate,

        );

        // Insert the comment into the database
        $comment_id = wp_insert_comment($commentdata);
        $response['pending'] = $hold_for_approval;

        if (!$comment_id) {
            $response['success'] = false;
            $response['errors']['comment_failed'] = __("Could not save your comment.", 'combostore-server');
            die(wp_json_encode($response));
        }

        if ($rate) {
            add_comment_meta($comment_id, 'rate', $rate);
        }

        // Recalculate the rating from the stored ratings, so the average can never drift.
        if ($rate && $postType == 'cmb_product') {
            $response['rating'] = $this->refresh_product_rating($postId);
        }

        $action_prams = array_merge($commentdata, ["comment_id" => $comment_id, 'post_id' => $postId]);

        // do_action("combo_store_comment_submitted", $action_prams);

        $response['comment'] = $commentdata;
        $response['comment_id'] = $comment_id;
        $response['success'] = true;

        $source     = 'action_submit_comment'; // codes. redeem, 
        $credit_type = 'mining';
        $notes = '';
        $amount = 2;


        // if (isset($body_arr['menu_order'])) {
        //     update_post_meta($post_id, 'menu_order', $body_arr['menu_order']);
        // }



        die(wp_json_encode($response));
    }
    /**
     * Rating totals for a post, calculated from the ratings stored on its comments.
     *
     * @since 1.0.0
     * @param int $post_id Post the ratings belong to.
     * @return array Total number of ratings and the average rating.
     */
    public function calculate_post_rating($post_id)
    {

        global $wpdb;

        $post_id = intval($post_id);

        $row = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT COUNT(cm.meta_value) AS total_rate, AVG(cm.meta_value) AS avg_rating
                FROM $wpdb->commentmeta cm
                INNER JOIN $wpdb->comments c ON c.comment_ID = cm.comment_id
                WHERE cm.meta_key = 'rate'
                AND cm.meta_value > 0
                AND c.comment_post_ID = %d
                AND c.comment_approved = '1'",
                $post_id
            ),
            ARRAY_A
        );

        return array(
            'total_rate' => isset($row['total_rate']) ? intval($row['total_rate']) : 0,
            'avg_rating' => isset($row['avg_rating']) ? round(floatval($row['avg_rating']), 2) : 0,
        );
    }

    /**
     * A product's review settings while its "Reviews" addon is on, else null
     * (the store's defaults: open, no purchase needed, published at once).
     */
    private function product_review_settings($post_id)
    {
        global $wpdb;
        $row = $wpdb->get_row($wpdb->prepare("SELECT addons, review_settings FROM {$wpdb->prefix}cstore_products WHERE product_id = %d", $post_id), ARRAY_A);
        $addons = $row && $row['addons'] ? json_decode($row['addons'], true) : [];
        if (!is_array($addons) || !in_array('reviews', $addons, true)) return null;
        return ComboStoreProduct::sanitize_review_settings($row['review_settings'] ? json_decode($row['review_settings'], true) : []);
    }

    /** Whether the user has a completed order with this product in it. */
    private function user_bought_product($user_id, $post_id)
    {
        global $wpdb;
        if (!$user_id || !$post_id) return false;
        return (bool) $wpdb->get_var($wpdb->prepare(
            "SELECT 1 FROM {$wpdb->prefix}cstore_orders o
             INNER JOIN {$wpdb->prefix}cstore_order_items i ON i.order_id = o.id
             WHERE o.userid = %d AND i.product_id = %d AND o.status = 'completed' LIMIT 1",
            $user_id,
            $post_id
        ));
    }

    /**
     * Recalculates a product's stored rating (cstore_products total_rate /
     * avg_rating) from its approved reviews. Written directly: update_product
     * skips empty values, so a rating that drops to 0 would never be saved.
     */
    private function refresh_product_rating($post_id)
    {
        global $wpdb;
        $rating = $this->calculate_post_rating($post_id);
        $wpdb->update(
            $wpdb->prefix . 'cstore_products',
            ['total_rate' => $rating['total_rate'], 'avg_rating' => $rating['avg_rating']],
            ['product_id' => (int) $post_id],
            ['%d', '%f'],
            ['%d']
        );
        return $rating;
    }

    /**
     * How many approved reviews gave each star: { "1": n, ..., "5": n }.
     * Public - the storefront's rating bars (productRatings) and the
     * editor's Reviews card read it.
     */
    private function rating_star_counts($post_id)
    {
        global $wpdb;
        $stars = ['1' => 0, '2' => 0, '3' => 0, '4' => 0, '5' => 0];
        if (!$post_id) return $stars;
        $rows = $wpdb->get_results($wpdb->prepare(
            "SELECT ROUND(cm.meta_value) AS star, COUNT(*) AS n
             FROM $wpdb->commentmeta cm INNER JOIN $wpdb->comments c ON c.comment_ID = cm.comment_id
             WHERE cm.meta_key = 'rate' AND cm.meta_value > 0 AND c.comment_post_ID = %d AND c.comment_approved = '1'
             GROUP BY ROUND(cm.meta_value)",
            $post_id
        ), ARRAY_A);
        foreach ($rows as $row) {
            $star = (string) (int) $row['star'];
            if (isset($stars[$star])) $stars[$star] = (int) $row['n'];
        }
        return $stars;
    }

    /**
     * The product editor's Reviews card (staff): the rating, how many reviews
     * gave each star, how many wait for approval, and the latest reviews of
     * any status. product_id, optional per_page (default 5).
     */
    public function get_review_summary($request)
    {
        global $wpdb;
        $user = $this->get_ticket_user($request);
        if (is_wp_error($user)) return $user;
        if (!array_intersect(['administrator', 'store_manager', 'shop_manager'], (array) $user->roles)) {
            return new WP_Error('forbidden', 'You are not allowed to view this', array('status' => 403));
        }

        $post_id = isset($request['product_id']) ? absint($request['product_id']) : 0;
        if (!$post_id || get_post_type($post_id) !== 'cmb_product') {
            return new WP_Error('not_found', 'Product not found', array('status' => 404));
        }
        $per_page = isset($request['per_page']) ? min(max(absint($request['per_page']), 1), 50) : 5;

        $stars = $this->rating_star_counts($post_id);

        $counts = wp_count_comments($post_id);

        $latest = get_comments([
            'post_id' => $post_id,
            'status'  => 'all',
            'number'  => $per_page,
            'orderby' => 'comment_date_gmt',
            'order'   => 'DESC',
        ]);
        $reviews = [];
        foreach ($latest as $c) {
            $reviews[] = [
                'id'       => (int) $c->comment_ID,
                'author'   => $c->comment_author,
                'avatar'   => get_avatar_url($c->comment_author_email, ['size' => 40]),
                'content'  => $c->comment_content,
                'rate'     => (float) get_comment_meta($c->comment_ID, 'rate', true),
                'status'   => $c->comment_approved === '1' ? 'approved' : ($c->comment_approved === '0' ? 'pending' : $c->comment_approved),
                'parent'   => (int) $c->comment_parent,
                'date'     => $c->comment_date,
                'verified' => $c->user_id ? $this->user_bought_product((int) $c->user_id, $post_id) : false,
            ];
        }

        return array_merge($this->calculate_post_rating($post_id), [
            'stars'    => $stars,
            'approved' => (int) $counts->approved,
            'pending'  => (int) $counts->moderated,
            'reviews'  => $reviews,
        ]);
    }
    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function add_order_note($request)
    {


        $token = $request->get_header('Authorization');



        if (!$token) {
            return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        }

        // Remove "Bearer " prefix if present
        $token = str_replace('Bearer ', '', $token);


        // Decode the token
        try {
            $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        } catch (Exception $e) {
            return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        }


        // Get user by ID
        // $user = get_user_by('id', $decoded_token->sub);



        $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        if (!$user_id) {
            return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        }

        $user = get_user_by('id', $user_id);


        // $user_id = 1;

        // $body = $request->get_body();

        // $body_arr = json_decode($body);
        // $body_arr = json_decode($body, true);




        // $post_id     = isset($request['id']) ? sanitize_text_field($request['id']) : 0;

        $content = $request->get_param('content');
        $postId = $request->get_param('post_id');

        $response = [];


        if (empty($content)) {
            $response['errors']['content_missing'] = __("Comment Missing", 'combostore-server');
        }

        $display_name = isset($user->display_name) ? $user->display_name : "";
        $user_email = isset($user->user_email) ? $user->user_email : "";



        $commentdata = array(
            'comment_post_ID' => $postId, // Post ID to attach the comment to
            'comment_author' => $display_name,
            'comment_author_email' => $user_email,
            'comment_author_url' => '',
            'comment_content' => $content,
            'comment_type' => 'order_note', // Empty for regular comments
            // 'comment_parent' => $parentId, // 0 if it's not a reply
            'user_id' => $user_id, // 0 for guest, or provide a user ID
            'comment_approved' => 1, // 1 to auto-approve
            'avatar' => get_avatar_url($user_email),

        );

        // Insert the comment into the database
        $comment_id = wp_insert_comment($commentdata);

        if (!empty($rate)) {
            add_comment_meta($comment_id, 'rate', $rate);
        }

        $action_prams = array_merge($commentdata, ["comment_id" => $comment_id]);

        // do_action("combo_store_comment_submitted", $action_prams);

        $response['comment'] = $commentdata;


        if ($comment_id) {
            $response['success'] = true;

            $source     = 'action_submit_comment'; // codes. redeem, 
            $credit_type = 'mining';
            $notes = '';
            $amount = 2;
        }
        if (!$comment_id) {
            $response['success'] = false;
            die(wp_json_encode($response));
        }


        // if (isset($body_arr['menu_order'])) {
        //     update_post_meta($post_id, 'menu_order', $body_arr['menu_order']);
        // }



        die(wp_json_encode($response));
    }









    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function get_comments($request)
    {
        // $token = $request->get_header('Authorization');


        // if (!$token) {
        //     return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        // }

        // // Remove "Bearer " prefix if present
        // $token = str_replace('Bearer ', '', $token);


        // // Decode the token
        // try {
        //     $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        // } catch (Exception $e) {
        //     return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        // }


        // $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        // if (!$user_id) {
        //     return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        // }



        // $user = get_user_by('id', $user_id);

        // if (!$user) {
        //     return new WP_Error('user_not_found', 'User not found', array('status' => 404));
        // }

        // $userRoles = isset($user->roles) ? $user->roles : [];
        // $isAdmin = in_array('administrator', $userRoles) ? true : false;


        $body = $request->get_body();
        $body_arr = json_decode($body, true);


        $post_id     = isset($request['post_id']) ? absint($request['post_id']) : 0;
        $paged     = isset($request['paged']) ? absint($request['paged']) : 1;
        $per_page     = isset($request['per_page']) ? absint($request['per_page']) : 12;
        $orderby     = isset($request['orderby']) ? sanitize_text_field($request['orderby']) : "";
        $order     = isset($request['order']) ? sanitize_text_field($request['order']) : "";
        $hierarchical     = isset($request['hierarchical']) ? sanitize_text_field($request['hierarchical']) : false;


        $comment_args = [];
        $meta_query = [];



        $comment_args['status'] = 'approve';
        $comment_args['number'] = $per_page;



        if (!empty($hierarchical)) {
            $comment_args['hierarchical'] = $hierarchical;
        }
        if (!empty($post_id)) {
            $comment_args['post_id'] = $post_id;
        }
        if (!empty($post_id)) {
            $comment_args['post_id'] = $post_id;
        }
        if (!empty($paged)) {
            $comment_args['paged'] = $paged;
        }
        if (!empty($orderby)) {
            $comment_args['orderby'] = $orderby;
        }
        if (!empty($order)) {
            $comment_args['order'] = $order;
        }

        /*
            Optional filters, used by the dashboard's Comments screen. Callers that
            send none of them (the storefront, Reviews) get what they always got.
        */
        $filter_post_type = isset($request['post_type']) ? sanitize_key($request['post_type']) : '';
        $filter_type      = isset($request['type']) ? sanitize_key($request['type']) : '';
        $filter_keyword   = isset($request['keyword']) ? sanitize_text_field($request['keyword']) : '';

        if (!empty($filter_post_type)) {
            $comment_args['post_type'] = $filter_post_type;
        }
        if (!empty($filter_type)) {
            /* WP_Comment_Query's "comment" also matches the empty type older comments carry. */
            $comment_args['type'] = $filter_type;
        }
        if (!empty($filter_keyword)) {
            $comment_args['search'] = $filter_keyword;
        }


        /*
            Reviews and blog comments stay public, so this is not a login check on
            the whole endpoint: only ticket comments need one. Anyone not logged in
            simply counts as not staff here.
        */
        $viewer = $this->get_ticket_user($request);
        $is_staff = !is_wp_error($viewer) && $this->is_ticket_staff($viewer);

        /*
            Pending, spam and trashed comments are for moderators only; everyone
            else keeps seeing approved comments whatever they ask for.
        */
        $is_moderator = !is_wp_error($viewer) && (bool) array_intersect(['administrator', 'store_manager'], (array) $viewer->roles);
        $filter_status = isset($request['status']) ? sanitize_key($request['status']) : '';

        if ($is_moderator && in_array($filter_status, ['all', 'approve', 'hold', 'spam', 'trash'], true)) {
            $comment_args['status'] = $filter_status;
        }

        if (!empty($post_id) && get_post_type($post_id) === 'ticket') {
            if (is_wp_error($viewer)) {
                return $viewer;
            }

            if (!$is_staff && (int) get_post_field('post_author', $post_id) !== (int) $viewer->ID) {
                return new WP_Error('forbidden', 'You are not allowed to view these comments', array('status' => 403));
            }
        }

        /* With no post_id this lists every comment, so tickets must be left out. */
        if (empty($post_id) && !$is_staff) {
            $comment_args['post__not_in'] = get_posts([
                'post_type'      => 'ticket',
                'post_status'    => 'any',
                'posts_per_page' => -1,
                'fields'         => 'ids',
            ]);
        }

        $response = [];

        $comments_query = new WP_Comment_Query;
        $comments = $comments_query->query($comment_args);

        $comments_list = [];

        if ($comments) {
            foreach ($comments as $comment) {


                $rate = get_comment_meta($comment->comment_ID, 'rate', true);

                $comment->avatar = get_avatar_url($comment->comment_author_email);

                /* A commenter's email and IP are for staff, not for the public response. */
                if (!$is_staff) {
                    $comment->comment_author_email = '';
                    $comment->comment_author_IP = '';
                    $comment->comment_agent = '';
                }

                $comment->rate = $rate;

                /* What the comment is on, for the dashboard's list. */
                if ($is_moderator) {
                    $comment->post_title = get_the_title($comment->comment_post_ID);
                    $comment->post_type = get_post_type($comment->comment_post_ID);
                }

                $comments_list[] = $comment;
            }
        }



        $response['comments'] = $comments_list;

        /* The same query counted, so a list can page through it. */
        $count_args = $comment_args;
        unset($count_args['number'], $count_args['paged'], $count_args['offset']);
        $count_args['count'] = true;

        $total = (int) (new WP_Comment_Query)->query($count_args);

        $response['total'] = $total;
        $response['max_pages'] = $per_page > 0 ? (int) ceil($total / $per_page) : 1;


        die(wp_json_encode($response));
    }

    /**
     * Approve, unapprove, spam, trash or restore comments.
     *
     * For the dashboard's Comments screen. Order notes and ticket replies are
     * comments too, but they have their own screens and are left alone here.
     *
     * @param WP_REST_Request $request ids[] and action.
     */
    public function moderate_comments($request)
    {
        $user = $this->get_ticket_user($request);

        if (is_wp_error($user)) {
            return $user;
        }

        if (!array_intersect(['administrator', 'store_manager'], (array) $user->roles)) {
            return new WP_Error('forbidden', 'You are not allowed to moderate comments', array('status' => 403));
        }

        $action = isset($request['action']) ? sanitize_key($request['action']) : '';
        $allowed = ['approve', 'hold', 'spam', 'trash', 'untrash', 'unspam'];

        if (!in_array($action, $allowed, true)) {
            return new WP_Error('invalid_action', 'Unknown action', array('status' => 400));
        }

        $ids = isset($request['ids']) && is_array($request['ids']) ? array_filter(array_map('absint', $request['ids'])) : [];

        $done = 0;
        $skipped = 0;
        $products = [];

        foreach ($ids as $id) {
            $comment = get_comment($id);

            if (!$comment || $comment->comment_type === 'order_note' || get_post_type($comment->comment_post_ID) === 'ticket') {
                $skipped++;
                continue;
            }

            /* trash / spam through WordPress's own functions, which remember the
               status to restore; setting the status directly lost it, so a
               restored review came back pending. */
            if ($action === 'untrash') {
                $ok = wp_untrash_comment($id);
            } elseif ($action === 'unspam') {
                $ok = wp_unspam_comment($id);
            } elseif ($action === 'trash') {
                $ok = wp_trash_comment($id);
            } elseif ($action === 'spam') {
                $ok = wp_spam_comment($id);
            } else {
                $ok = wp_set_comment_status($id, $action);
            }

            $ok ? $done++ : $skipped++;

            if ($ok && get_post_type($comment->comment_post_ID) === 'cmb_product') {
                $products[(int) $comment->comment_post_ID] = true;
            }
        }

        /* Approving, holding or trashing a review changes the product's rating. */
        foreach (array_keys($products) as $product_id) {
            $this->refresh_product_rating($product_id);
        }

        die(wp_json_encode(['success' => true, 'done' => $done, 'skipped' => $skipped]));
    }
    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function get_order_notes($request)
    {
        // $token = $request->get_header('Authorization');


        // if (!$token) {
        //     return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        // }

        // // Remove "Bearer " prefix if present
        // $token = str_replace('Bearer ', '', $token);


        // // Decode the token
        // try {
        //     $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        // } catch (Exception $e) {
        //     return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        // }


        // $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        // if (!$user_id) {
        //     return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        // }



        // $user = get_user_by('id', $user_id);

        // if (!$user) {
        //     return new WP_Error('user_not_found', 'User not found', array('status' => 404));
        // }

        // $userRoles = isset($user->roles) ? $user->roles : [];
        // $isAdmin = in_array('administrator', $userRoles) ? true : false;


        $body = $request->get_body();
        $body_arr = json_decode($body, true);


        $post_id     = isset($request['post_id']) ? absint($request['post_id']) : 0;
        $paged     = isset($request['paged']) ? absint($request['paged']) : 1;
        $per_page     = isset($request['per_page']) ? absint($request['per_page']) : 12;
        $orderby     = isset($request['orderby']) ? sanitize_text_field($request['orderby']) : "";
        $order     = isset($request['order']) ? sanitize_text_field($request['order']) : "";


        $comment_args = [];
        $meta_query = [];



        $comment_args['status'] = 'all';
        $comment_args['comment_type'] = 'order_note';
        $comment_args['number'] = $per_page;




        if (!empty($post_id)) {
            $comment_args['post_id'] = $post_id;
        }

        if (!empty($paged)) {
            $comment_args['paged'] = $paged;
        }
        if (!empty($orderby)) {
            $comment_args['orderby'] = $orderby;
        }
        if (!empty($order)) {
            $comment_args['order'] = $order;
        }


        $response = [];

        $comments_query = new WP_Comment_Query;
        $comments = $comments_query->query($comment_args);

        $comments_list = [];

        if ($comments) {
            foreach ($comments as $comment) {


                $rate = get_comment_meta($comment->comment_ID, 'rate', true);

                $comment->avatar = get_avatar_url($comment->comment_author_email);
                $comment->rate = $rate;
                $comments_list[] = $comment;
            }
        }



        $response['comments'] = $comments_list;


        die(wp_json_encode($response));
    }
    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function delete_order_note($request)
    {
        $token = $request->get_header('Authorization');


        if (!$token) {
            return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        }

        // Remove "Bearer " prefix if present
        $token = str_replace('Bearer ', '', $token);


        // Decode the token
        try {
            $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        } catch (Exception $e) {
            return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        }


        $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        if (!$user_id) {
            return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        }



        $user = get_user_by('id', $user_id);

        if (!$user) {
            return new WP_Error('user_not_found', 'User not found', array('status' => 404));
        }

        $userRoles = isset($user->roles) ? $user->roles : [];
        $isAdmin = in_array('administrator', $userRoles) ? true : false;

        /*
            Any valid token used to be enough, and any comment ID was accepted,
            so a customer could permanently delete any order note, review, blog
            comment or ticket reply. Only the roles the order's Notes tab offers
            Delete to (OrderNotes.jsx) may use it, and only on order notes.
        */
        if (!array_intersect(['administrator', 'rider'], (array) $userRoles)) {
            return new WP_Error('forbidden', 'You are not allowed to delete order notes', array('status' => 403));
        }


        $body = $request->get_body();
        $body_arr = json_decode($body, true);


        $comment_id     = isset($request['comment_id']) ? absint($request['comment_id']) : 0;

        $comment_args = [];
        $meta_query = [];





        if (empty($comment_id)) {
            $response['success'] = false;
            die(wp_json_encode($response));
        }

        $comment = get_comment($comment_id);

        if (!$comment || $comment->comment_type !== 'order_note') {
            return new WP_Error('not_an_order_note', 'That is not an order note', array('status' => 400));
        }



        $response = [];

        $status = wp_delete_comment($comment_id, true);


        if ($status) {
            $response['success'] = true;
        } else {
            $response['success'] = false;
        }


        die(wp_json_encode($response));
    }








    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function add_coupon($request)
    {
        /* Anyone could create coupons; this had no login check at all. */
        $staff = $this->require_coupon_staff($request);
        if (is_wp_error($staff)) {
            return $staff;
        }

        // $token = $request->get_header('Authorization');


        // if (!$token) {
        //     return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        // }

        // // Remove "Bearer " prefix if present
        // $token = str_replace('Bearer ', '', $token);

        // // Decode the token
        // try {
        //     $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        // } catch (Exception $e) {
        //     return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        // }


        // $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        // if (!$user_id) {
        //     return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        // }



        // $user = get_user_by('id', $user_id);

        // if (!$user) {
        //     return new WP_Error('user_not_found', 'User not found', array('status' => 404));
        // }

        // $userRoles = isset($user->roles) ? $user->roles : [];
        // $isAdmin = in_array('administrator', $userRoles) ? true : false;


        $id     = isset($request['id']) ? absint($request['id']) : 1;


        $data = [
            'post_title'      => 'Sample Coupon',
            'post_type'      => 'coupon',
            'post_status'      => 'draft',

        ];



        $inserted = wp_insert_post($data);

        /* The new coupon's ID, so the dashboard can open it straight away. */
        $response['id'] = is_wp_error($inserted) ? 0 : (int) $inserted;

        $response['success'] = true;


        die(wp_json_encode($response));
    }
    /**
     * The logged-in administrator or store manager, for the coupon endpoints.
     *
     * @param WP_REST_Request $request
     * @return WP_User|WP_Error
     */
    /* The coupon editor's addons, each one restriction. */
    const COUPON_ADDONS = ['products', 'categories', 'spend', 'expiry', 'customer', 'user'];

    /**
     * A coupon meta that holds a list (addons, products, categories, users),
     * always as an array - unset or legacy values read as empty.
     */
    private function coupon_list_meta($post_id, $key)
    {
        $value = get_post_meta($post_id, $key, true);
        return is_array($value) ? array_values($value) : [];
    }

    /**
     * Categories, tags, brands, badges and attributes: administrators and
     * store managers only (add_term, update_term, delete_terms).
     */
    private function require_term_staff($request)
    {
        $user = $this->get_ticket_user($request);

        if (is_wp_error($user)) {
            return $user;
        }

        if (!array_intersect(['administrator', 'store_manager'], (array) $user->roles)) {
            return new WP_Error('forbidden', 'You are not allowed to manage categories, tags, brands, badges or attributes', array('status' => 403));
        }

        /* Blog categories / tags belong to the dashboard's Blogs group, which is administrators' only. */
        $taxonomy = (string) ($request['taxonomy'] ?? '');
        if (in_array($taxonomy, ['category', 'post_tag'], true) && !in_array('administrator', (array) $user->roles, true)) {
            return new WP_Error('forbidden', 'Only administrators can manage blog categories and tags', array('status' => 403));
        }

        return $user;
    }

    private function require_coupon_staff($request)
    {
        $user = $this->get_ticket_user($request);

        if (is_wp_error($user)) {
            return $user;
        }

        if (!array_intersect(['administrator', 'store_manager'], (array) $user->roles)) {
            return new WP_Error('forbidden', 'You are not allowed to manage coupons', array('status' => 403));
        }

        return $user;
    }

    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function get_coupons($request)
    {
        /* Every coupon code, drafts included, used to be listed to anyone who asked. */
        $staff = $this->require_coupon_staff($request);
        if (is_wp_error($staff)) {
            return $staff;
        }

        // $token = $request->get_header('Authorization');


        // if (!$token) {
        //     return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        // }

        // // Remove "Bearer " prefix if present
        // $token = str_replace('Bearer ', '', $token);

        // // Decode the token
        // try {
        //     $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        // } catch (Exception $e) {
        //     return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        // }


        // $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        // if (!$user_id) {
        //     return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        // }



        // $user = get_user_by('id', $user_id);

        // if (!$user) {
        //     return new WP_Error('user_not_found', 'User not found', array('status' => 404));
        // }

        // $userRoles = isset($user->roles) ? $user->roles : [];
        // $isAdmin = in_array('administrator', $userRoles) ? true : false;


        $paged     = isset($request['paged']) ? absint($request['paged']) : 1;
        $per_page     = isset($request['per_page']) ? absint($request['per_page']) : 10;
        $orderby     = isset($request['orderby']) ? sanitize_text_field($request['orderby']) : "";
        $order     = isset($request['order']) ? sanitize_text_field($request['order']) : "";
        $keyword     = isset($request['keyword']) ? sanitize_text_field($request['keyword']) : "";


        $query_args = [];
        $meta_query = [];
        $tax_query = [];

        $query_args['post_type'] = 'coupon';
        $query_args['post_status'] = 'any';


        if (!empty($paged)) {
            $query_args['paged'] = $paged;
        }
        if (!empty($keyword)) {
            $query_args['s'] = $keyword;
        }


        if (!empty($per_page)) {
            $query_args['posts_per_page'] = $per_page;
        }

        if (!empty($orderby)) {
            $query_args['orderby'] = $orderby;
        }
        if (!empty($order)) {
            $query_args['order'] = $order;
        }
        if (!empty($meta_query)) {
            $query_args['meta_query'] = $meta_query;
        }
        if (!empty($tax_query)) {
            $query_args['tax_query'] = $tax_query;
        }

        $wp_query = new WP_Query($query_args);


        $entries = [];

        if ($wp_query->have_posts()) :
            $count = 1;

            while ($wp_query->have_posts()) : $wp_query->the_post();

                $post_id = get_the_ID();
                $postData = get_post($post_id);


                $couponType = get_post_meta($post_id, 'couponType', true);
                $couponCode = get_post_meta($post_id, 'couponCode', true);
                $startDate = get_post_meta($post_id, 'startDate', true);
                $endDate = get_post_meta($post_id, 'endDate', true);
                $limit = get_post_meta($post_id, 'limit', true);
                $amount = get_post_meta($post_id, 'amount', true);
                $amountUnit = get_post_meta($post_id, 'amountUnit', true);

                $entries[] = [
                    "id" => $postData->ID,
                    "title" => $postData->post_title,
                    "post_status" => $postData->post_status,
                    "couponCode" => $couponCode,
                    "couponType" => $couponType,
                    "startDate" => $startDate,
                    "endDate" => $endDate,
                    "limit" => $limit,
                    "amount" => $amount,
                    "minSpend" => get_post_meta($post_id, 'minSpend', true),
                    "freeShipping" => get_post_meta($post_id, 'freeShipping', true) === 'yes',

                ];

            endwhile;
            wp_reset_query();

        else:


        endif;

        $total = $wp_query->found_posts;


        $max_pages = ceil($total / $per_page);
        $response['total'] = $total;
        $response['max_pages'] = $max_pages;
        $response['posts'] = $entries;


        die(wp_json_encode($response));
    }



    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function get_product($request)
    {
        // $token = $request->get_header('Authorization');


        // if (!$token) {
        //     return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        // }

        // // Remove "Bearer " prefix if present
        // $token = str_replace('Bearer ', '', $token);

        // // Decode the token
        // try {
        //     $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        // } catch (Exception $e) {
        //     return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        // }


        // $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        // if (!$user_id) {
        //     return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        // }



        // $user = get_user_by('id', $user_id);

        // if (!$user) {
        //     return new WP_Error('user_not_found', 'User not found', array('status' => 404));
        // }

        // $userRoles = isset($user->roles) ? $user->roles : [];
        // $isAdmin = in_array('administrator', $userRoles) ? true : false;


        $post_id     = isset($request['id']) ? absint($request['id']) : 1;
        /* Decoded first, as in get_post(): sanitize_text_field() strips a percent-encoded (Bangla) slug. */
        $post_slug     = isset($request['slug']) ? sanitize_text_field(rawurldecode($request['slug'])) : "";


        /* A slug the product used to have (Automation > Translate slugs): the storefront redirects to the new one. */
        $slug_moved = false;
        if (!empty($post_slug)) {
            $post = get_page_by_path($post_slug, OBJECT, "cmb_product");
            if (!$post) {
                $post = ComboStoreEnglishSlugs::find_by_old_slug($post_slug, 'cmb_product');
                $slug_moved = (bool) $post;
            }
            $post_id = $post ? $post->ID : null;
        }



        $productData = [];

        $postData = get_post($post_id);


        $post_thumbnail_url = get_the_post_thumbnail_url($post_id);
        $featured = get_post_meta($post_id, 'featured', true);


        $categories = get_the_terms($post_id, 'product_cat');
        $categories = $categories ? $categories : [];

        $tags = get_the_terms($post_id, 'product_tag');
        $tags = $tags ? $tags : [];

        $badges = get_the_terms($post_id, 'product_badge');
        $badges = $badges ? $badges : [];

        $brands = get_the_terms($post_id, 'product_brand');
        $brands = $brands ? $brands : [];

        $visibility = get_the_terms($post_id, 'product_visibility');



        $visibility = $visibility ? $visibility : [];



        $categoriesData = [];
        foreach ($categories as $index => $category) {

            $categoriesData[$index] = [
                "term_id" => $category->term_id,
                "name" => $category->name,
                "slug" => $category->slug,
            ];
        }
        $visibilityData = [];
        foreach ($visibility as $index => $category) {

            $visibilityData[$index] = [
                "term_id" => $category->term_id,
                "name" => $category->name,
                "slug" => $category->slug,
            ];
        }


        $tagsData = [];
        foreach ($tags as $index => $tag) {

            $tagsData[$index] = [
                "term_id" => $tag->term_id,
                "name" => $tag->name,
                "slug" => $tag->slug,
            ];
        }

        $badgesData = [];
        foreach ($badges as $index => $tag) {

            $badgesData[$index] = [
                "term_id" => $tag->term_id,
                "name" => $tag->name,
                "slug" => $tag->slug,
            ];
        }

        $brandsData = [];
        foreach ($brands as $index => $brand) {

            $brandsData[$index] = [
                "term_id" => $brand->term_id,
                "name" => $brand->name,
                "slug" => $brand->slug,
            ];
        }


        $post_thumbnail = [
            "id" => "",
            "title" => "",
            "src" => $post_thumbnail_url,
        ];


        $Parsedown = new Parsedown();
        $post_content_html = $Parsedown->text(isset($postData->post_content) ? $postData->post_content : null);





        $productData = [
            "id" => isset($postData->ID) ? $postData->ID : '',
            "product_id" => isset($post_id) ? $post_id : '',
            "post_id" => isset($post_id) ? $post_id : '',
            "post_type" => isset($postData->post_type) ? $postData->post_type : "",

            "title" => isset($postData->post_title) ? $postData->post_title : '',
            "post_content" => isset($postData->post_content) ? $postData->post_content : '',
            "post_content_html" => isset($post_content_html) ? $post_content_html : '',
            "post_excerpt" => isset($postData->post_excerpt) ? $postData->post_excerpt : "",
            "slug" => isset($postData->post_name) ? $postData->post_name : '',
            "slug_moved" => $slug_moved,
            "postStatus" => isset($postData->post_status) ? $postData->post_status : '',
            "featured" => $featured,
            "post_thumbnail" => !empty($post_thumbnail) ? $post_thumbnail : [],
            "tags" => !empty($tagsData) ? $tagsData : [],
            "badges" => !empty($badgesData) ? $badgesData : [],
            "categories" => !empty($categoriesData) ? $categoriesData : [],
            "visibility" => !empty($visibilityData) ? $visibilityData : [],
            "brands" => !empty($brandsData) ? $brandsData : [],

        ];



        if ($postData->ID) {


            $ComboStoreProduct = new ComboStoreProduct();

            $product_data = $ComboStoreProduct->get_product(['product_id' => $postData->ID]);

            if (!$product_data) {

                $response['product'] = $productData;
                die(wp_json_encode($response));
            }

            $variations = $ComboStoreProduct->get_variations([
                'product_id'     => $postData->ID,
                'with_downloads' => $this->is_product_staff($request),
            ]);


            $sale_price = !empty($product_data['sale_price']) ? ($product_data['sale_price']) : 0;
            $regular_price = !empty($product_data['regular_price']) ? ($product_data['regular_price']) : 0;
            $price =  !empty($sale_price) ? $sale_price : $regular_price;



            $json_fields = [
                'gallery',
                'bulk_prices',
                'addons',
                'downloads',
                'upsells',
                'crosssells',
                'faq',
                'size_guide',
                'deal',
                'warranty',
                'seo',
                'review_settings',
                'attributes',
                'related_products',
                'product_template',
                'license',
                'subscription',
            ];

            foreach ($json_fields as $field) {

                if (!array_key_exists($field, $product_data)) {
                    continue;
                }

                if (empty($product_data[$field])) {
                    $product_data[$field] = [];
                    continue;
                }

                $decoded = json_decode($product_data[$field], true);

                // If valid JSON, use decoded array/value.
                // Otherwise keep the original value.
                if (json_last_error() === JSON_ERROR_NONE) {
                    $product_data[$field] = $decoded;
                }
            }



            foreach ($variations as &$variation) {

                // Decode thumbnail JSON
                if (!empty($variation->thumbnail)) {
                    $thumbnail = json_decode($variation->thumbnail, true);

                    if (json_last_error() === JSON_ERROR_NONE) {
                        $variation->thumbnail = $thumbnail;
                    }
                } else {
                    $variation->thumbnail = [];
                }


                $Parsedown = new Parsedown();
                $description_content = $Parsedown->text($variation->description);

                $variation->description = $description_content;


                // Decode attributes if they are still JSON strings
                if (!empty($variation->attributes) && is_string($variation->attributes)) {
                    $attributes = json_decode($variation->attributes, true);

                    if (json_last_error() === JSON_ERROR_NONE) {
                        $variation->attributes = $attributes;
                    }
                } else {
                    $variation->attributes = $variation->attributes ?? [];
                }
            }

            unset($variation);


            $productData['variations'] = $variations;
            $productData['price'] = $price;
            /* How many approved reviews gave each star, for the productRatings bars. */
            $productData['rating_stars'] = $this->rating_star_counts($post_id);
            unset($product_data['id']);

            $response['product'] = array_merge($productData, $product_data);
        } else {
            $response['product'] = $productData;
        }



        die(wp_json_encode($response));
    }




    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function post_vote($request)
    {
        $token = $request->get_header('Authorization');


        if (!$token) {
            return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        }

        // Remove "Bearer " prefix if present
        $token = str_replace('Bearer ', '', $token);

        // Decode the token
        try {
            $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        } catch (Exception $e) {
            return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        }


        // Get user by ID
        // $user = get_user_by('id', $decoded_token->sub);



        $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        if (!$user_id) {
            return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        }


        $vote_type     = isset($request['vote_type']) ? sanitize_text_field($request['vote_type']) : '';
        $object_id     = isset($request['object_id']) ? sanitize_text_field($request['object_id']) : '';



        $response = [];


        $prams = [];

        if (!empty($user_id)) {
            $prams['userid'] = $user_id;
        }
        if (!empty($object_id)) {
            $prams['object_id'] = $object_id;
        }
        if (!empty($vote_type)) {
            $prams['vote_type'] = $vote_type;
        }


        $ComboStoreVote = new ComboStoreVote();
        $has_voted = $ComboStoreVote->has_voted($prams);
        //$get_vote = $ComboStoreVote->get_vote($prams);


        if ($has_voted) {

            $ComboStoreVote->update_vote($prams);

            $response['removed'] = true;
        } else {
            $response = $ComboStoreVote->ceate_vote($prams);

            $source     = 'action_vote'; // codes. redeem, 
            $credit_type = 'mining';
            $notes = '';
            $amount = 1;
        }
        die(wp_json_encode($response));
    }
    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function get_wishlist($request)
    {
        // $token = $request->get_header('Authorization');


        // if (!$token) {
        //     return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        // }

        // // Remove "Bearer " prefix if present
        // $token = str_replace('Bearer ', '', $token);

        // // Decode the token
        // try {
        //     $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        // } catch (Exception $e) {
        //     return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        // }


        // $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        // if (!$user_id) {
        //     return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        // }



        // $user = get_user_by('id', $user_id);

        // if (!$user) {
        //     return new WP_Error('user_not_found', 'User not found', array('status' => 404));
        // }

        // $userRoles = isset($user->roles) ? $user->roles : [];
        // $isAdmin = in_array('administrator', $userRoles) ? true : false;


        $post_id     = isset($request['id']) ? absint($request['id']) : 1;



        $productData = [];

        $postData = get_post($post_id);


        $post_thumbnail_url = get_the_post_thumbnail_url($post_id);
        $featured = get_post_meta($post_id, 'featured', true);
        $price_type = get_post_meta($post_id, 'price_type', true);
        $sale_price = get_post_meta($post_id, 'sale_price', true);
        $regular_price = get_post_meta($post_id, 'regular_price', true);
        $menu_order = get_post_meta($post_id, 'menu_order', true);

        $sku = get_post_meta($post_id, 'sku', true);
        $stock_status = get_post_meta($post_id, 'stock_status', true);
        $stock_count = get_post_meta($post_id, 'stock_count', true);
        $gallery = get_post_meta($post_id, 'gallery', true);
        $addons = get_post_meta($post_id, 'addons', true);


        $downloads = get_post_meta($post_id, 'downloads', true);

        $weight = get_post_meta($post_id, 'weight', true);

        $length = get_post_meta($post_id, 'length', true);
        $width = get_post_meta($post_id, 'width', true);
        $height = get_post_meta($post_id, 'height', true);
        $upsells = get_post_meta($post_id, 'upsells', true);
        $crosssells = get_post_meta($post_id, 'crosssells', true);
        $faq = get_post_meta($post_id, 'faq', true);
        $related_products = get_post_meta($post_id, 'related_products', true);
        $variations = get_post_meta($post_id, 'variations', true);

        $categories = get_the_terms($post_id, 'product_cat');
        $categories = $categories ? $categories : [];

        $tags = get_the_terms($post_id, 'product_tag');
        $tags = $tags ? $tags : [];

        $brands = [];
        $brands = [];


        $categoriesData = [];
        foreach ($categories as $index => $category) {

            $categoriesData[$index] = [
                "term_id" => $category->term_id,
                "name" => $category->name,
                "slug" => $category->slug,
            ];
        }


        $tagsData = [];
        foreach ($tags as $index => $tag) {

            $tagsData[$index] = [
                "term_id" => $tag->term_id,
                "name" => $tag->name,
                "slug" => $tag->slug,
            ];
        }


        $post_thumbnail = [
            "id" => "",
            "title" => "",
            "src" => $post_thumbnail_url,
        ];

        $productData = [
            "id" => isset($postData->ID) ? $postData->ID : null,
            "title" => isset($postData->post_title) ? $postData->post_title : null,
            "post_content" => isset($postData->post_content) ? $postData->post_content : null,
            "post_excerpt" => isset($postData->post_excerpt) ? $postData->post_excerpt : null,
            "slug" => isset($postData->post_name) ? $postData->post_name : null,
            "postStatus" => isset($postData->post_status) ? $postData->post_status : null,
            "featured" => $featured,
            "sku" => $sku,
            "price_type" => $price_type,
            "sale_price" => $sale_price,
            "regular_price" => $regular_price,
            "stock_status" => $stock_status,
            "stock_count" => $stock_count,
            "menu_order" => $menu_order,

            "post_thumbnail" => !empty($post_thumbnail) ? $post_thumbnail : [],
            "tags" => !empty($tagsData) ? $tagsData : [],
            "categories" => !empty($categoriesData) ? $categoriesData : [],
            "brands" => !empty($brands) ? $brands : [],
            "addons" => !empty($addons) ? $addons : ["manageStock", "gallery", "dimensions", "categories", "tags"],
            "faq" => !empty($faq) ? $faq : [],
            "related_products" => !empty($related_products) ? $related_products : [],
            "crosssells" => !empty($crosssells) ? $crosssells : [],
            "upsells" => !empty($upsells) ? $upsells : [],
            "height" => !empty($height) ? $height : [],
            "width" => !empty($width) ? $width : [],
            "length" => !empty($length) ? $length : [],
            "weight" => !empty($weight) ? $weight : [],
            "downloads" => !empty($downloads) ? $downloads : [],
            "gallery" => !empty($gallery) ? $gallery : [],
            "variations" => !empty($variations) ? $variations : [],

        ];



        $response['product'] = $productData;


        die(wp_json_encode($response));
    }



    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function add_product($request)
    {
        $token = $request->get_header('Authorization');


        if (!$token) {
            return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        }

        // Remove "Bearer " prefix if present
        $token = str_replace('Bearer ', '', $token);

        // Decode the token
        try {
            $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        } catch (Exception $e) {
            return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        }


        $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        if (!$user_id) {
            return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        }



        $user = get_user_by('id', $user_id);

        if (!$user) {
            return new WP_Error('user_not_found', 'User not found', array('status' => 404));
        }

        $userRoles = isset($user->roles) ? $user->roles : [];
        $isAdmin = in_array('administrator', $userRoles) ? true : false;

        /* Any valid token used to be enough - a customer's too. Only the roles
           the Products menu is open to may. */
        if (!array_intersect(['administrator', 'store_manager'], (array) $user->roles)) {
            return new WP_Error('forbidden', 'You are not allowed to add products', array('status' => 403));
        }


        $body = $request->get_body();
        $body_arr = json_decode($body, true);





        $data = [
            'post_title'      => 'New product',
            'post_type'      => 'cmb_product',
            'post_status'      => 'draft',

        ];



        $post_id = wp_insert_post($data);

        $ComboStoreProduct = new ComboStoreProduct();

        if (!$post_id || is_wp_error($post_id)) {
            die(wp_json_encode(array('success' => false, 'message' => 'The product could not be created.')));
        }

        /* insert_product reads product_id; this passed post_id, so a new product
           never got its row in cstore_products (prices, stock, SKU). */
        $body_arr = is_array($body_arr) ? $body_arr : array();
        $body_arr['product_id'] = $post_id;
        /* The live table will not take NULL ratings, which is what insert_product sends by default. */
        $body_arr += array('total_rate' => 0, 'avg_rating' => 0);

        $ComboStoreProduct->insert_product($body_arr);
        $response['id'] = (int) $post_id;

        $response['success'] = true;


        die(wp_json_encode($response));
    }


    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function update_product($request)
    {


        $token = $request->get_header('Authorization');



        if (!$token) {
            return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        }

        // Remove "Bearer " prefix if present
        $token = str_replace('Bearer ', '', $token);


        // Decode the token
        try {
            $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        } catch (Exception $e) {
            return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        }


        // Get user by ID
        // $user = get_user_by('id', $decoded_token->sub);



        $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        if (!$user_id) {
            return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        }
        $body = $request->get_body();

        // $body_arr = json_decode($body);
        $body_arr = json_decode($body, true);


        $post_id     = isset($request['id']) ? sanitize_text_field($request['id']) : 0;

        $post_title = $request->get_param('title');
        $post_slug = $request->get_param('slug');
        $post_content = $request->get_param('post_content');
        $post_excerpt = $request->get_param('post_excerpt');
        $post_status = $request->get_param('postStatus');
        $comment_status = $request->get_param('comment_status');
        $post_parent = $request->get_param('post_parent');
        $menu_order = $request->get_param('menu_order');
        $categories = $request->get_param('categories');
        $visibility = $request->get_param('visibility');

        $tags = $request->get_param('tags');
        $brands = $request->get_param('brands');
        $badges = $request->get_param('badges');



        $tags = $tags ? $tags : [];
        $brands = $brands ? $brands : [];
        $badges = $badges ? $badges : [];
        $categories = $categories ? $categories : [];


        $post_thumbnail = $request->get_param('post_thumbnail');
        $post_thumbnail_id = isset($post_thumbnail['id']) ? $post_thumbnail['id'] : '';

        $featured = $request->get_param('featured');


        $categoryIds = [];
        foreach ($categories as $category) {
            $categoryIds[] = $category['term_id'];
        }

        $visibilityIds = [];
        foreach ($visibility as $visibility) {
            $visibilityIds[] = $visibility['term_id'];
        }


        $tagIds = [];
        foreach ($tags as $tag) {
            $tagIds[] = $tag['name'];
        }

        $brandIds = [];
        foreach ($brands as $brand) {
            $brandIds[] = isset($brand['term_id']) ? $brand['term_id'] : $brand['name'];
        }
        $badgeIds = [];
        foreach ($badges as $badge) {
            $badgeIds[] = isset($badge['term_id']) ? $badge['term_id'] : $badge['name'];
        }



        $response = [];
        $postData = [
            "ID" => $post_id,
            "post_title" => $post_title,
            "post_name" => $post_slug,
            "post_content" => $post_content,
            "post_excerpt" => $post_excerpt,
            "post_status" => $post_status,
            "comment_status" => $comment_status,
            "post_parent" => $post_parent,
            "menu_order" => $menu_order,
        ];
        $updated = wp_update_post($postData);

        if ($updated) {
            $response['success'] = true;
            $response['message'] = 'The product has been updated successfully.';
        } else {
            $response['success'] = false;
            $response['message'] = 'The product data could not be updated.';
        }

        wp_set_post_terms($post_id, $categoryIds, 'product_cat');
        wp_set_post_terms($post_id, $tagIds, 'product_tag');
        wp_set_post_terms($post_id, $brandIds, 'product_brand');
        wp_set_post_terms($post_id, $badgeIds, 'product_badge');

        wp_set_post_terms($post_id, $visibilityIds, 'product_visibility');



        set_post_thumbnail($post_id, $post_thumbnail_id);

        /* The editor's star was read but never saved. */
        if ($request->has_param('featured')) {
            $this->save_product_featured($post_id, $featured);
        }


        $body_arr['id'] = $post_id;

        $ComboStoreProduct = new ComboStoreProduct();


        $dataUpdate = $ComboStoreProduct->update_product($body_arr);

        if ($dataUpdate) {
            $response['success'] = true;
            $response['message'] = 'The product data has been updated successfully.';
        } else {
            $response['success'] = false;
            $response['message'] = 'The product data could not be updated.';
        }


        die(wp_json_encode($response));
    }
    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function update_post($request)
    {
        $user = $this->require_blog_admin($request);
        if (is_wp_error($user)) return $user;

        $post_id = absint($request['id'] ?? 0);
        $post = $post_id ? get_post($post_id) : null;
        if (!$post || $post->post_type !== 'post') {
            return new WP_Error('not_found', 'Post not found', array('status' => 404));
        }

        /* So an administrator's embeds are kept (kses follows the current user). */
        wp_set_current_user($user->ID);

        /*
            Only the fields that were sent are changed. A missing one used to go
            to wp_update_post as null, which emptied the content and unpublished
            the post.
        */
        $update = ['ID' => $post_id];
        $fields = [
            'title'          => 'post_title',
            'post_content'   => 'post_content',
            'post_excerpt'   => 'post_excerpt',
            'comment_status' => 'comment_status',
        ];
        foreach ($fields as $param => $field) {
            $value = $request->get_param($param);
            if (is_string($value)) $update[$field] = $value;
        }
        $status = $request->get_param('postStatus');
        if (in_array($status, ['publish', 'draft', 'pending', 'private', 'future'], true)) $update['post_status'] = $status;
        $menu_order = $request->get_param('menu_order');
        if (is_numeric($menu_order)) $update['menu_order'] = (int) $menu_order;
        /* An empty slug keeps the current one. */
        $slug = $request->get_param('slug');
        $slug = is_string($slug) ? sanitize_title($slug) : '';
        if ($slug !== '') $update['post_name'] = $slug;

        $result = wp_update_post(wp_slash($update), true);
        if (is_wp_error($result)) {
            die(wp_json_encode(['errors' => $result->get_error_message()]));
        }

        $categories = $request->get_param('categories');
        if (is_array($categories)) {
            wp_set_post_terms($post_id, array_filter(array_map('absint', array_column($categories, 'term_id'))), 'category');
        }
        $tags = $request->get_param('tags');
        if (is_array($tags)) {
            wp_set_post_terms($post_id, array_map('sanitize_text_field', array_column($tags, 'name')), 'post_tag');
        }

        $thumbnail = $request->get_param('post_thumbnail');
        if (is_array($thumbnail)) {
            $thumbnail_id = absint($thumbnail['id'] ?? 0);
            if ($thumbnail_id) set_post_thumbnail($post_id, $thumbnail_id);
            else delete_post_thumbnail($post_id);
        }

        $featured = $request->get_param('featured');
        if ($featured !== null) $this->save_product_featured($post_id, $featured);

        $gallery = $request->get_param('gallery');
        if (is_array($gallery)) {
            update_post_meta($post_id, 'gallery', wp_slash(array_values(array_map(function ($g) {
                return ['id' => absint($g['id'] ?? 0), 'title' => sanitize_text_field($g['title'] ?? ''), 'src' => esc_url_raw($g['src'] ?? '')];
            }, array_filter($gallery, 'is_array')))));
        }
        $related = $request->get_param('related_posts');
        if (is_array($related)) {
            update_post_meta($post_id, 'relatedPrompts', wp_slash(array_values(array_map(function ($r) {
                return ['id' => absint($r['id'] ?? 0), 'title' => sanitize_text_field($r['title'] ?? '')];
            }, array_filter($related, 'is_array')))));
        }

        die(wp_json_encode(['success' => 'The post has been updated.', 'post' => $this->post_edit_data($post_id)]));
    }

    /** Blog posts are the dashboard's Blogs group: administrators only. */
    private function require_blog_admin($request)
    {
        $user = $this->get_ticket_user($request);
        if (is_wp_error($user)) return $user;
        if (!in_array('administrator', (array) $user->roles, true)) {
            return new WP_Error('forbidden', 'Only administrators can edit blog posts', array('status' => 403));
        }
        return $user;
    }

    /** get_post by id: a blog post's saved fields, for the dashboard's editor. */
    private function get_post_for_edit($request)
    {
        $user = $this->require_blog_admin($request);
        if (is_wp_error($user)) return $user;

        $post_id = absint($request['id']);
        if (!$post_id || get_post_type($post_id) !== 'post') {
            return new WP_Error('not_found', 'Post not found', array('status' => 404));
        }
        die(wp_json_encode(['post' => $this->post_edit_data($post_id)]));
    }

    /** What the post editor shows and update_post takes back, as stored (not rendered). */
    private function post_edit_data($post_id)
    {
        $post = get_post($post_id);
        $terms = function ($taxonomy) use ($post_id) {
            $found = get_the_terms($post_id, $taxonomy);
            return array_map(function ($t) {
                return ['term_id' => $t->term_id, 'name' => html_entity_decode($t->name, ENT_QUOTES), 'slug' => $t->slug];
            }, is_array($found) ? array_values($found) : []);
        };
        $gallery = get_post_meta($post_id, 'gallery', true);
        $related = get_post_meta($post_id, 'relatedPrompts', true);

        return [
            'id'             => $post->ID,
            'title'          => $post->post_title,
            'slug'           => rawurldecode($post->post_name),
            'post_content'   => $post->post_content,
            'post_excerpt'   => $post->post_excerpt,
            'postStatus'     => $post->post_status,
            'comment_status' => $post->comment_status,
            'menu_order'     => (int) $post->menu_order,
            'post_date'      => $post->post_date,
            'featured'       => self::is_truthy_featured(get_post_meta($post_id, 'featured', true)),
            'post_thumbnail' => ['id' => (int) get_post_thumbnail_id($post_id), 'src' => (string) get_the_post_thumbnail_url($post_id)],
            'categories'     => $terms('category'),
            'tags'           => $terms('post_tag'),
            'gallery'        => is_array($gallery) ? array_values($gallery) : [],
            'related_posts'  => is_array($related) ? array_values($related) : [],
        ];
    }

    /**
     * Order tracking for the storefront (the `orderTracking` element).
     *
     * POST { order_id, contact } - the order number, and the phone number or
     * email on the order. A signed-in customer who owns the order may leave
     * contact out. Phones are compared on their last 10 digits (as the Fraud
     * Checker's phone limit does), emails ignoring case.
     *
     * Every miss - no such order, wrong contact, an order never really
     * placed (incomplete, draft, trashed) - gets the same reply, so the form
     * cannot be used to learn which order numbers exist. Lookups are limited
     * per IP address.
     *
     * Only what a tracking page needs is returned: status, dates, total,
     * item names and quantities, and each delivery's courier, tracking code
     * and status history. No address, phone, email, costs or profit, and no
     * rider coordinates.
     *
     * @param WP_REST_Request $request
     */
    public function track_order($request)
    {
        $not_found = array(
            'status'  => 'failed',
            'code'    => 'not_found',
            'message' => "We couldn't find an order with those details. Check the order number and the phone number or email you ordered with.",
        );

        /* 20 lookups per 10 minutes per IP address. */
        $ip = isset($_SERVER['REMOTE_ADDR']) ? sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'])) : 'unknown';
        $rate_key = 'cs_track_order_' . md5($ip);
        $attempts = (int) get_transient($rate_key);

        if ($attempts >= 20) {
            die(wp_json_encode(array(
                'status'  => 'failed',
                'code'    => 'too_many_requests',
                'message' => 'Too many lookups. Please wait a few minutes and try again.',
            )));
        }

        set_transient($rate_key, $attempts + 1, 10 * MINUTE_IN_SECONDS);

        $order_id = isset($request['order_id']) ? absint(preg_replace('/\D+/', '', (string) $request['order_id'])) : 0;
        $contact = isset($request['contact']) ? trim(sanitize_text_field($request['contact'])) : '';

        if (!$order_id) {
            die(wp_json_encode($not_found));
        }

        global $wpdb;
        $prefix = $wpdb->prefix;

        $order = $wpdb->get_row($wpdb->prepare(
            "SELECT id, userid, status, payment_status, payment_method, shipping_method, total_amount, currency, billing_phone, shipping_phone, billing_email, created_at, completed_at FROM {$prefix}cstore_orders WHERE id = %d",
            $order_id
        ), ARRAY_A);

        if (empty($order) || in_array($order['status'], array('incomplete', 'draft', 'trash'), true)) {
            die(wp_json_encode($not_found));
        }

        /* Who may see it: the signed-in owner, or someone who knows its phone or email. */
        $token_user_id = $this->request_user_id($request);
        $allowed = $token_user_id && (int) $order['userid'] === $token_user_id;

        if (!$allowed && $contact !== '') {
            if (strpos($contact, '@') !== false) {
                $allowed = strtolower($contact) === strtolower(trim((string) $order['billing_email']));
            } else {
                $wanted = $this->normalize_order_phone($contact);
                $allowed = $wanted !== '' && (
                    $wanted === $this->normalize_order_phone($order['billing_phone']) ||
                    $wanted === $this->normalize_order_phone($order['shipping_phone'])
                );
            }
        }

        if (!$allowed) {
            die(wp_json_encode($not_found));
        }

        $items = array();
        $ComboStoreOrders = new ComboStoreOrders();

        foreach ((array) $ComboStoreOrders->get_order_items($order_id) as $item) {
            $items[] = array(
                'name'     => isset($item->product_name) ? (string) $item->product_name : '',
                'quantity' => isset($item->quantity) ? (int) $item->quantity : 1,
            );
        }

        $deliveries = array();
        $delivery_rows = $wpdb->get_results($wpdb->prepare(
            "SELECT id, courier, tracking_code, tracking_link, status, datetime FROM {$prefix}cstore_deliveries WHERE order_id = %d ORDER BY id ASC",
            $order_id
        ), ARRAY_A);

        foreach ((array) $delivery_rows as $delivery) {
            $events = $wpdb->get_results($wpdb->prepare(
                "SELECT status, notes, datetime FROM {$prefix}cstore_deliveries_trackings WHERE delivery_id = %d ORDER BY datetime DESC, id DESC",
                $delivery['id']
            ), ARRAY_A);

            /* A stored link if it is a web address; otherwise the courier's public tracking page where one is known. */
            $link = trim((string) $delivery['tracking_link']);
            if (!preg_match('#^https?://#i', $link)) {
                $link = '';
            }
            if ($link === '' && $delivery['courier'] === 'steadfast' && $delivery['tracking_code'] !== '') {
                $link = 'https://steadfast.com.bd/t/' . rawurlencode($delivery['tracking_code']);
            }

            $deliveries[] = array(
                'courier'       => (string) $delivery['courier'],
                'tracking_code' => (string) $delivery['tracking_code'],
                'tracking_link' => $link,
                'status'        => (string) $delivery['status'],
                'datetime'      => (string) $delivery['datetime'],
                'events'        => array_map(function ($event) {
                    return array(
                        'status'   => (string) $event['status'],
                        'notes'    => (string) $event['notes'],
                        'datetime' => (string) $event['datetime'],
                    );
                }, (array) $events),
            );
        }

        /* Checkout saves the shipping method's id; the shopper knows it by name. */
        $shipping_name = '';
        if (ctype_digit((string) $order['shipping_method'])) {
            $shipping_name = (string) $wpdb->get_var($wpdb->prepare(
                "SELECT name FROM {$prefix}cstore_shipping_methods WHERE id = %d",
                $order['shipping_method']
            ));
        }

        die(wp_json_encode(array(
            'status' => 'success',
            'order'  => array(
                'id'              => (int) $order['id'],
                'status'          => (string) $order['status'],
                'payment_status'  => (string) $order['payment_status'],
                'payment_method'  => (string) $order['payment_method'],
                'shipping_method' => $shipping_name !== '' ? $shipping_name : (string) $order['shipping_method'],
                'total_amount'    => (float) $order['total_amount'],
                'currency'        => (string) $order['currency'],
                'created_at'      => (string) $order['created_at'],
                'completed_at'    => (string) $order['completed_at'],
            ),
            'items'      => $items,
            'deliveries' => $deliveries,
        )));
    }

    /**
     * The Fraud Checker extension's config (`fraudCheck` in the store
     * settings), as an array keyed by check id. It may be stored as a JSON
     * string, which WordPress round-trips nested values as.
     *
     * @return array
     */
    private function fraud_check_config()
    {
        $settings = get_option('combo_store_settings', []);
        $config = is_array($settings) && isset($settings['fraudCheck']) ? $settings['fraudCheck'] : [];

        if (is_string($config)) {
            $config = json_decode($config, true);
        }

        return is_array($config) ? $config : [];
    }

    /**
     * A list of two-letter country codes from the Fraud Checker config:
     * uppercased, de-duplicated, anything that is not two letters dropped.
     */
    private function fraud_country_list($value)
    {
        if (is_string($value)) {
            $decoded = json_decode($value, true);
            $value = is_array($decoded) ? $decoded : preg_split('/[\s,]+/', $value);
        }

        $codes = [];

        foreach ((array) $value as $code) {
            $code = strtoupper(trim((string) $code));

            if (preg_match('/^[A-Z]{2}$/', $code)) {
                $codes[$code] = true;
            }
        }

        return array_keys($codes);
    }

    /** Is one fraud check switched on? Stored as true, "1", "true" or "on". */
    private function fraud_check_enabled($config, $id)
    {
        $value = isset($config[$id]['enabled']) ? $config[$id]['enabled'] : false;

        return $value === true || in_array(strtolower((string) $value), ['1', 'true', 'on', 'yes'], true);
    }

    /**
     * The signed-in user the request's token belongs to, or 0.
     *
     * Not the order's `userid`: that comes from the request body, so it
     * proves nothing about who is placing the order.
     */
    private function request_user_id($request)
    {
        $token = $request->get_header('Authorization');

        if (!$token) {
            return 0;
        }

        try {
            $decoded_token = JWT::decode(str_replace('Bearer ', '', $token), new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        } catch (Exception $e) {
            return 0;
        }

        $user_id = intval($decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? 0);

        return ($user_id && get_user_by('id', $user_id)) ? $user_id : 0;
    }

    /**
     * The options of every storefront cart and checkout block, each as
     * ['type' => 'cart'|'checkout', 'options' => [...]]. Checkout settings
     * ("Make Country & City required?", "Enable Shipping Methods?") live in
     * the page builder, so the order routes read them from where the
     * storefront renders them - the active site template's parts (the cart
     * sits in the header) and published pages - never from the order body,
     * which anyone can write. Read once per request.
     */
    private function checkout_block_options()
    {
        static $found = null;
        if ($found !== null) {
            return $found;
        }

        global $wpdb;

        $settings = get_option('combo_store_settings', []);
        $template_id = isset($settings['site_template']['template_id']) ? absint($settings['site_template']['template_id']) : 0;
        $like_cart = '%' . $wpdb->esc_like('"type":"cart"') . '%';
        $like_checkout = '%' . $wpdb->esc_like('"type":"checkout"') . '%';
        $sources = [];

        if ($template_id) {
            $sources = (array) $wpdb->get_col($wpdb->prepare(
                "SELECT content FROM {$wpdb->prefix}cstore_template_parts WHERE template_id = %d AND (content LIKE %s OR content LIKE %s)",
                $template_id,
                $like_cart,
                $like_checkout
            ));
        }

        $sources = array_merge($sources, (array) $wpdb->get_col($wpdb->prepare(
            "SELECT post_content FROM {$wpdb->posts} WHERE post_status = 'publish' AND (post_content LIKE %s OR post_content LIKE %s)",
            $like_cart,
            $like_checkout
        )));

        $found = [];
        $walk = function ($node) use (&$walk, &$found) {
            if (!is_array($node)) {
                return;
            }
            if (isset($node['type']) && in_array($node['type'], ['cart', 'checkout'], true)) {
                $found[] = [
                    'type'    => $node['type'],
                    'options' => isset($node['options']) && is_array($node['options']) ? $node['options'] : [],
                ];
            }
            foreach ($node as $child) {
                if (is_array($child)) {
                    $walk($child);
                }
            }
        };

        foreach ($sources as $content) {
            $walk(json_decode((string) $content, true));
        }

        return $found;
    }

    /**
     * Whether "Make Country & City required?" is on: a cart or checkout block
     * with its country / city fields shown and options.countryCityRequired set.
     */
    private function checkout_country_city_required()
    {
        foreach ($this->checkout_block_options() as $block) {
            $options = $block['options'];
            $shown = !array_key_exists('countryCity', $options) || $options['countryCity'] !== false;
            if ($shown && !empty($options['countryCityRequired'])) {
                return true;
            }
        }
        return false;
    }

    /**
     * The checkout's rules as the cart / checkout blocks set them, so an order
     * prepared outside the checkout (the AI chat) asks for the same details.
     * create_order still enforces its own checks on the order itself.
     */
    public function get_checkout_rules($request)
    {
        $first = function ($key) {
            foreach ($this->checkout_block_options() as $block) {
                if (!empty($block['options'][$key]) && is_scalar($block['options'][$key])) {
                    return sanitize_text_field((string) $block['options'][$key]);
                }
            }
            return '';
        };
        $shown = function ($key) {
            foreach ($this->checkout_block_options() as $block) {
                if (array_key_exists($key, $block['options']) && $block['options'][$key] === false) {
                    return false;
                }
            }
            return true;
        };

        return rest_ensure_response([
            'success'                  => true,
            'phone_field'              => $this->checkout_phone_field_on(),
            'email_field'              => $shown('emailField'),
            'address_field'            => $shown('addressField'),
            'country_city_field'       => $shown('countryCity'),
            'country_city_required'    => $this->checkout_country_city_required(),
            'shipping_method_required' => $this->checkout_shipping_method_required(),
            'default_country'          => $first('defaultCountry'),
            'default_city'             => $first('defaultCity'),
            'default_shipping_method'  => $first('defaultShippingMethod'),
        ]);
    }

    /**
     * Whether the checkout asks for a phone: off only when a cart or checkout
     * block switches "Enable Phone field?" off (options.phoneField false).
     */
    private function checkout_phone_field_on()
    {
        foreach ($this->checkout_block_options() as $block) {
            if (array_key_exists('phoneField', $block['options']) && $block['options']['phoneField'] === false) {
                return false;
            }
        }
        return true;
    }

    /**
     * Whether "Enable Shipping Methods?" is on, which makes a shipping method
     * required. A cart block without the key has it on (CartView's default);
     * a checkout block only shows the methods when it is set.
     */
    private function checkout_shipping_method_required()
    {
        foreach ($this->checkout_block_options() as $block) {
            $options = $block['options'];
            $on = $block['type'] === 'cart'
                ? (!array_key_exists('shippingMethods', $options) || !empty($options['shippingMethods']))
                : !empty($options['shippingMethods']);
            if ($on) {
                return true;
            }
        }
        return false;
    }

    /**
     * Why an order's shipping method does not pass "Enable Shipping
     * Methods?", or '' when it does: it must be one of the methods offered
     * for the address the checkout prices on (shipping country / city when
     * given, else billing - as CheckoutView asks find_shipping_methods).
     * None on offer refuses the order too, as the checkout does.
     */
    private function checkout_shipping_method_error($order)
    {
        $country = trim((string) ($order['shipping_country'] ?? ''));
        $city = trim((string) ($order['shipping_city'] ?? ''));
        if ($country === '') {
            $country = (string) ($order['billing_country'] ?? '');
        }
        if ($city === '') {
            $city = (string) ($order['billing_city'] ?? '');
        }

        $found = (new ComboStoreShipping())->find_shipping_methods(['country' => $country, 'city' => $city]);
        $offered = array_map(function ($method) {
            return (string) (is_array($method) ? ($method['id'] ?? '') : ($method->id ?? ''));
        }, isset($found['methods']) && is_array($found['methods']) ? $found['methods'] : []);

        if (empty($offered)) {
            return 'No shipping method is available for your location.';
        }

        $chosen = is_scalar($order['shipping_method'] ?? null) ? trim((string) $order['shipping_method']) : '';
        if ($chosen === '' || !in_array($chosen, $offered, true)) {
            return 'Please choose a shipping method.';
        }

        return '';
    }

    /**
     * The order's lines priced by the server, the same way the storefront
     * prices them (AddToCartView / CartView):
     *
     * - a variation line: the variation's sale price, else its regular price;
     * - simple (or no price type): sale price, else regular; with bulk prices
     *   the tier the quantity reaches is also accepted, and so is the regular
     *   price (CartView falls back to it below the lowest tier);
     * - bargain / pay what you want: the shopper picks the price, so it only
     *   has to reach the product's minimum;
     * - a "subscription" line of a product with subscriptions on: each of the
     *   above less the subscribe discount (lib/subscriptionCart.js) - the
     *   variation's own when it has one, else the product's;
     * - a setup-fee line (product 0, meta.setup_fee_for and, from newer
     *   storefronts, setup_fee_variation): that subscription's setup fee, and
     *   every subscribed line with a fee needs one.
     *
     * Prices come from cstore_products / cstore_products_variations, never
     * the body. Unknown or unpublished products are errors.
     *
     * @return array { subtotal (server), changed: [{ index, product_id,
     *   variation_id, title, sent, price }], errors: string[] }
     */
    private function reprice_order_items($order)
    {
        global $wpdb;
        $out = ['subtotal' => 0.0, 'changed' => [], 'errors' => []];
        $lines = isset($order['cartItems']) && is_array($order['cartItems']) ? array_values($order['cartItems']) : [];
        if (!$lines) {
            $out['errors'][] = 'Your cart is empty.';
            return $out;
        }

        $money = function ($v) {
            return round((float) $v, 2);
        };
        $products = [];
        $variations = [];
        $load_product = function ($id) use (&$products, $wpdb) {
            if (!array_key_exists($id, $products)) {
                $row = $wpdb->get_row($wpdb->prepare(
                    "SELECT p.product_id, p.price_type, p.regular_price, p.sale_price, p.bulk_prices, p.pwyw_min_price, p.bargain_min_price, p.subscription, w.post_status, w.post_type
                     FROM {$wpdb->prefix}cstore_products p JOIN {$wpdb->posts} w ON w.ID = p.product_id WHERE p.product_id = %d",
                    $id
                ), ARRAY_A);
                $products[$id] = $row ?: null;
            }
            return $products[$id];
        };
        $subscription_of = function ($row, $variation) {
            $s = $variation ? ComboStoreProduct::variation_option($variation['subscription']) : null;
            if ($s === null) $s = json_decode((string) ($row['subscription'] ?? ''), true);
            if (!is_array($s) || empty($s['enable']) || $s['enable'] === 'false') return null;
            return [
                'discount'  => min(100, max(0, (float) ($s['discount'] ?? 0))),
                'setup_fee' => max(0, (float) ($s['setup_fee'] ?? 0)),
            ];
        };

        $fees_owed = [];   // [product_id, variation_id, fee] per subscribed line
        $fees_sent = [];   // "product:variation" (or "product" from an older storefront) => [lines]

        foreach ($lines as $index => $line) {
            if (!is_array($line)) {
                $out['errors'][] = 'Your cart has an invalid item.';
                continue;
            }
            $product_id = absint($line['product_id'] ?? $line['id'] ?? 0);
            $variation_id = absint($line['variation_id'] ?? 0);
            $quantity = (int) ($line['quantity'] ?? 0);
            $sent = $money($line['price'] ?? 0);
            $title = sanitize_text_field((string) ($line['title'] ?? ''));

            if ($quantity < 1) {
                $out['errors'][] = 'Every item needs a quantity of at least 1.';
                continue;
            }

            /* Setup-fee lines (withSetupFeeLines) are checked against the subscribed lines below. */
            if (!$product_id) {
                $fee_for = absint(is_array($line['meta'] ?? null) ? ($line['meta']['setup_fee_for'] ?? 0) : 0);
                if (!$fee_for) {
                    $out['errors'][] = 'Your cart has an item that is not a product.';
                    continue;
                }
                $fee_key = isset($line['meta']['setup_fee_variation']) ? $fee_for . ':' . absint($line['meta']['setup_fee_variation']) : (string) $fee_for;
                $fees_sent[$fee_key][] = ['index' => $index, 'price' => $sent, 'quantity' => $quantity, 'title' => $title];
                continue;
            }

            $product = $load_product($product_id);
            if (!$product || $product['post_type'] !== 'cmb_product' || $product['post_status'] !== 'publish') {
                $out['errors'][] = ($title !== '' ? $title . ' is' : 'An item in your cart is') . ' no longer available.';
                continue;
            }

            $variation = null;
            if ($variation_id) {
                if (!isset($variations[$variation_id])) {
                    $variations[$variation_id] = $wpdb->get_row($wpdb->prepare(
                        "SELECT id, product_id, regular_price, sale_price, subscription FROM {$wpdb->prefix}cstore_products_variations WHERE id = %d",
                        $variation_id
                    ), ARRAY_A) ?: null;
                }
                $variation = $variations[$variation_id];
                if (!$variation || (int) $variation['product_id'] !== $product_id) {
                    $out['errors'][] = ($title !== '' ? $title . ' is' : 'An item in your cart is') . ' no longer available.';
                    continue;
                }
            }

            $subscription = ($line['purchase_type'] ?? '') === 'subscription' ? $subscription_of($product, $variation) : null;
            $discounted = function ($price) use ($subscription, $money) {
                return $subscription ? $money((float) $price * (1 - $subscription['discount'] / 100)) : $money($price);
            };

            $accepted = [];      // exact unit prices that are right
            $minimum = null;     // or: any price at or above this

            if ($variation) {
                $accepted[] = (float) $variation['sale_price'] > 0 ? $variation['sale_price'] : $variation['regular_price'];
            } else {
                $type = (string) $product['price_type'];
                if ($type === 'pwyw') {
                    $minimum = max(0, (float) $product['pwyw_min_price']);
                } elseif ($type === 'bargain') {
                    $minimum = max(0, (float) $product['bargain_min_price']);
                } else {
                    $accepted[] = (float) $product['sale_price'] > 0 ? $product['sale_price'] : $product['regular_price'];

                    $tiers = json_decode((string) $product['bulk_prices'], true);
                    if (is_array($tiers) && $tiers) {
                        $reached = null;
                        foreach ($tiers as $tier) {
                            $tier_qty = (int) ($tier['quantity'] ?? 0);
                            if ($tier_qty > 0 && $quantity >= $tier_qty && ($reached === null || $tier_qty > $reached['q'])) {
                                $reached = ['q' => $tier_qty, 'price' => (float) ($tier['unitPrice'] ?? 0)];
                            }
                        }
                        if ($reached) $accepted[] = $reached['price'];
                        $accepted[] = $product['regular_price'];
                    }
                }
            }

            if ($minimum !== null) {
                $floor = $discounted($minimum);
                $ok = $sent >= $floor - 0.005;
                $right = $ok ? $sent : $floor;
            } else {
                $accepted = array_values(array_unique(array_map($discounted, $accepted)));
                $ok = false;
                foreach ($accepted as $price) {
                    if (abs($price - $sent) < 0.01) $ok = true;
                }
                $right = $ok ? $sent : $accepted[0];
            }

            if (!$ok) {
                $out['changed'][] = [
                    'index'        => $index,
                    'product_id'   => $product_id,
                    'variation_id' => $variation_id,
                    'title'        => $title,
                    'sent'         => $sent,
                    'price'        => $right,
                ];
            }
            $out['subtotal'] += $right * $quantity;

            if ($subscription && $subscription['setup_fee'] > 0) {
                $fees_owed[] = [$product_id, $variation_id, $money($subscription['setup_fee'])];
            }
        }

        /* Setup fees: one per subscribed line, at its subscription's fee; a missing one is a changed total. */
        foreach ($fees_owed as [$product_id, $variation_id, $fee]) {
            $fee_key = $product_id . ':' . $variation_id;
            if (empty($fees_sent[$fee_key])) $fee_key = (string) $product_id;
            $got = !empty($fees_sent[$fee_key]) ? array_shift($fees_sent[$fee_key]) : null;
            if (!$got || abs($got['price'] - $fee) >= 0.01 || $got['quantity'] !== 1) {
                $out['changed'][] = [
                    'index'        => $got ? $got['index'] : -1,
                    'product_id'   => 0,
                    'variation_id' => 0,
                    'title'        => $got ? $got['title'] : 'Setup fee',
                    'sent'         => $got ? $got['price'] : 0,
                    'price'        => $fee,
                    'setup_fee_for' => $product_id,
                    'setup_fee_variation' => $variation_id,
                ];
            }
            $out['subtotal'] += $fee;
        }
        /* A fee line for nothing subscribed only overcharges - refuse it as an invalid cart. */
        if (array_filter($fees_sent)) {
            $out['errors'][] = 'Your cart has a setup fee for an item that is not a subscription.';
        }

        $out['subtotal'] = $money($out['subtotal']);
        return $out;
    }

    /**
     * The order's shipping as the server prices it, or null when there is
     * nothing to price (no method chosen, or the chosen one is not offered for
     * the address - checkout_shipping_method_error refuses that when methods
     * are required).
     *
     * Same inputs the checkout gives find_shipping_methods: the address
     * (shipping, else billing), the lines ({ product_id, variation_id,
     * quantity } - setup-fee lines have no product and are skipped) and the
     * items subtotal (for percent class costs). The method's `total` is its
     * amount plus the class charge (ComboStoreShippingClasses).
     *
     * @return array|null { method_id, method, quoted, class_charge,
     *   parcel_weight, sent, charged, waived_by ('' | coupon | discount_rule),
     *   checked_at }
     */
    private function reprice_order_shipping($order)
    {
        $chosen = is_scalar($order['shipping_method'] ?? null) ? trim((string) $order['shipping_method']) : '';
        if ($chosen === '') {
            return null;
        }

        $country = trim((string) ($order['shipping_country'] ?? ''));
        $city = trim((string) ($order['shipping_city'] ?? ''));
        if ($country === '') {
            $country = (string) ($order['billing_country'] ?? '');
        }
        if ($city === '') {
            $city = (string) ($order['billing_city'] ?? '');
        }

        $items = [];
        foreach ((isset($order['cartItems']) && is_array($order['cartItems']) ? $order['cartItems'] : []) as $line) {
            if (!is_array($line)) continue;
            $product_id = absint($line['product_id'] ?? $line['id'] ?? 0);
            if (!$product_id) continue;
            $items[] = [
                'product_id'   => $product_id,
                'variation_id' => absint($line['variation_id'] ?? 0),
                'quantity'     => max(1, absint($line['quantity'] ?? 1)),
            ];
        }
        $subtotal = max(0, (float) ($order['subtotal_amount'] ?? 0));

        $found = (new ComboStoreShipping())->find_shipping_methods([
            'country'  => $country,
            'city'     => $city,
            'items'    => $items,
            'subtotal' => $subtotal,
        ]);

        $method = null;
        foreach ((isset($found['methods']) && is_array($found['methods']) ? $found['methods'] : []) as $offered) {
            $id = (string) (is_array($offered) ? ($offered['id'] ?? '') : ($offered->id ?? ''));
            if ($id === $chosen) {
                $method = (array) $offered;
                break;
            }
        }
        if (!$method) {
            return null;
        }

        $quoted = round(max(0, (float) ($method['total'] ?? $method['amount'] ?? 0)), 2);
        $sent = round(max(0, (float) ($order['shipping_amount'] ?? 0)), 2);

        /* A shipping_amount of 0 against a priced method is a claimed free delivery. */
        $waived_by = ($quoted > 0 && $sent < 0.01) ? $this->order_shipping_waiver($order, $subtotal) : '';

        return [
            'method_id'     => $chosen,
            'method'        => sanitize_text_field((string) ($method['name'] ?? '')),
            'quoted'        => $quoted,
            'class_charge'  => round((float) ($method['class_charge'] ?? 0), 2),
            'parcel_weight' => (float) ($method['parcel_weight'] ?? 0),
            'sent'          => $sent,
            'charged'       => $waived_by !== '' ? 0.0 : $quoted,
            'waived_by'     => $waived_by,
            'checked_at'    => current_time('mysql'),
        ];
    }

    /**
     * Why this order's shipping may be free, or '' when nothing checkable
     * says so:
     * - `coupon`: coupon_code names a published coupon, inside its dates, that
     *   gives free delivery (type free_shipping or its "also free shipping"
     *   switch), with the subtotal inside its min / max spend.
     * - `discount_rule`: the store has an enabled Discount Rules rule whose
     *   action is free shipping. The rules run in the browser
     *   (extensions/discount-rules), so their conditions are not re-checked
     *   here; the order records which reason was used.
     */
    private function order_shipping_waiver($order, $subtotal)
    {
        $code = is_scalar($order['coupon_code'] ?? null) ? sanitize_text_field((string) $order['coupon_code']) : '';
        if ($code !== '') {
            $ids = get_posts([
                'post_type'   => 'coupon',
                'post_status' => 'publish',
                'meta_key'    => 'couponCode',
                'meta_value'  => $code,
                'fields'      => 'ids',
                'numberposts' => 1,
            ]);
            $coupon_id = $ids ? (int) $ids[0] : 0;

            if ($coupon_id) {
                $free = get_post_meta($coupon_id, 'couponType', true) === 'free_shipping'
                    || get_post_meta($coupon_id, 'freeShipping', true) === 'yes';

                $now = time();
                $start = (string) get_post_meta($coupon_id, 'startDate', true);
                $end = (string) get_post_meta($coupon_id, 'endDate', true);
                $in_dates = ($start === '' || strtotime($start) === false || strtotime($start) < $now)
                    && ($end === '' || strtotime($end) === false || strtotime($end) > $now);

                $min_spend = (float) get_post_meta($coupon_id, 'minSpend', true);
                $max_spend = (float) get_post_meta($coupon_id, 'maxSpend', true);
                $in_spend = !($min_spend > 0 && $subtotal < $min_spend) && !($max_spend > 0 && $subtotal > $max_spend);

                if ($free && $in_dates && $in_spend) {
                    return 'coupon';
                }
            }
        }

        $settings = get_option('combo_store_settings', []);
        $rules = is_array($settings) ? ($settings['discountRules'] ?? []) : [];
        if (is_string($rules)) {
            $rules = json_decode($rules, true);
        }
        foreach (is_array($rules) ? $rules : [] as $rule) {
            if (!is_array($rule) || (isset($rule['enabled']) && $rule['enabled'] === false)) continue;
            if (($rule['action']['type'] ?? '') === 'free_shipping') {
                return 'discount_rule';
            }
        }

        return '';
    }

    /**
     * Why an order's billing country / city do not pass "Make Country & City
     * required?", or '' when they do: a country, and one of its cities when
     * the storefront offers cities for it (includes/checkout-cities.php,
     * generated from the storefront's lib/States.js). Mirrors
     * countryCityError in CheckoutView.jsx.
     */
    private function checkout_country_city_error($country, $city)
    {
        $country = is_scalar($country) ? strtoupper(trim((string) $country)) : '';
        $city = is_scalar($city) ? trim((string) $city) : '';

        if ($country === '') {
            return 'Please choose your country.';
        }

        static $cities = null;
        if ($cities === null) {
            $file = dirname(__DIR__, 2) . '/includes/checkout-cities.php';
            $cities = file_exists($file) ? (array) require $file : [];
        }

        if (!empty($cities[$country]) && !in_array($city, $cities[$country], true)) {
            return 'Please choose your city.';
        }

        return '';
    }

    /**
     * A phone number reduced to its last 10 digits, so "+8801711000000",
     * "8801711000000", "01711000000" and "01711-000000" are the same number.
     * Shorter numbers keep every digit. "" when there are none.
     */
    /**
     * Why a checkout phone is not a phone number, or '' when it is.
     * 7-15 digits, optional leading +, only spaces - . ( ) between; written
     * the Bangladeshi way (01, 880, +880) it must be a real BD mobile
     * (01[3-9] + 8 digits). Mirrors checkoutPhoneError in CheckoutView.jsx.
     */
    private function checkout_phone_error($phone)
    {
        $raw = is_scalar($phone) ? trim((string) $phone) : '';

        if ($raw === '') {
            return 'Phone number is empty';
        }

        if (!preg_match('/^\+?[\d\s\-().]+$/', $raw)) {
            return 'Enter a phone number using digits only (e.g. 01XXXXXXXXX).';
        }

        $digits = preg_replace('/\D+/', '', $raw);

        if (strlen($digits) < 7 || strlen($digits) > 15) {
            return 'Enter a valid phone number (e.g. 01XXXXXXXXX).';
        }

        $bd_local = null;
        if (strpos($digits, '880') === 0) {
            $bd_local = '0' . substr($digits, 3);
        } elseif (strpos($digits, '01') === 0) {
            $bd_local = $digits;
        }

        if ($bd_local !== null && !preg_match('/^01[3-9]\d{8}$/', $bd_local)) {
            return 'Enter a valid 11-digit mobile number (01XXXXXXXXX).';
        }

        return '';
    }

    private function normalize_order_phone($phone)
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);

        return strlen($digits) > 10 ? substr($digits, -10) : $digits;
    }

    /**
     * How many orders a phone number has placed in the last hour.
     *
     * Matched on the billing or shipping phone after normalising both sides,
     * since the same number is typed many ways. Orders that were never
     * really placed - abandoned-checkout captures, drafts, trashed - and ones
     * that failed or were cancelled are not counted, so a shopper retrying a
     * failed payment is not locked out.
     *
     * The window uses the same clock create_order writes created_at with.
     */
    private function phone_orders_last_hour($phone)
    {
        $wanted = $this->normalize_order_phone($phone);

        if ($wanted === '') {
            return 0;
        }

        global $wpdb;
        $table = $wpdb->prefix . 'cstore_orders';

        $now = current_time('mysql');
        $since = date('Y-m-d H:i:s', strtotime($now) - HOUR_IN_SECONDS);

        $rows = $wpdb->get_results($wpdb->prepare(
            "SELECT billing_phone, shipping_phone FROM $table WHERE created_at >= %s AND status NOT IN ('incomplete', 'draft', 'trash', 'failed', 'canceled', 'cancelled')",
            $since
        ), ARRAY_A);

        $count = 0;

        foreach ((array) $rows as $row) {
            if (
                $this->normalize_order_phone($row['billing_phone']) === $wanted ||
                $this->normalize_order_phone($row['shipping_phone']) === $wanted
            ) {
                $count++;
            }
        }

        return $count;
    }

    /**
     * The cart lines below their minimum order quantity.
     *
     * The MOQ is read from the database, never from the request: a
     * variation's own MOQ when it has one, otherwise its product's - the rule
     * the storefront cart uses (productMoq in store/useCounterStore.js). An
     * unset or invalid MOQ is 1. Lines for the same product + variation (a
     * one-time and a subscription line) are added together first, so this
     * checks the total ordered of each item.
     *
     * @param array $cart_items The order's cartItems.
     * @return array[] { product_id, variation_id, title, quantity, moq } per short line.
     */
    private function order_moq_errors($cart_items)
    {
        global $wpdb;

        if (!is_array($cart_items) || empty($cart_items)) {
            return [];
        }

        $products_table = $wpdb->prefix . 'cstore_products';
        $variations_table = $wpdb->prefix . 'cstore_products_variations';

        $lines = [];
        foreach ($cart_items as $item) {
            if (!is_array($item)) {
                continue;
            }
            $product_id = intval($item['product_id'] ?? ($item['id'] ?? 0));
            $variation_id = intval($item['variation_id'] ?? 0);
            if ($product_id <= 0) {
                continue;
            }
            $key = $product_id . ':' . $variation_id;
            if (!isset($lines[$key])) {
                $lines[$key] = array(
                    'product_id'   => $product_id,
                    'variation_id' => $variation_id,
                    'title'        => sanitize_text_field($item['title'] ?? ''),
                    'quantity'     => 0,
                );
            }
            $lines[$key]['quantity'] += max(0, intval($item['quantity'] ?? 0));
        }

        $errors = [];
        foreach ($lines as $line) {
            $moq = null;

            if ($line['variation_id'] > 0) {
                $variation_moq = $wpdb->get_var($wpdb->prepare(
                    "SELECT moq FROM $variations_table WHERE id = %d AND product_id = %d",
                    $line['variation_id'],
                    $line['product_id']
                ));
                if ($variation_moq !== null && $variation_moq !== '') {
                    $moq = intval($variation_moq);
                }
            }

            if ($moq === null) {
                $moq = intval($wpdb->get_var($wpdb->prepare(
                    "SELECT moq FROM $products_table WHERE product_id = %d",
                    $line['product_id']
                )));
            }

            $moq = max(1, $moq);

            if ($line['quantity'] < $moq) {
                $errors[] = array(
                    'product_id'   => $line['product_id'],
                    'variation_id' => $line['variation_id'],
                    'title'        => $line['title'] !== '' ? $line['title'] : get_the_title($line['product_id']),
                    'quantity'     => $line['quantity'],
                    'moq'          => $moq,
                );
            }
        }

        return $errors;
    }

    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function create_order($request)
    {
        // $token = $request->get_header('Authorization');


        // if (!$token) {
        //     return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        // }

        // // Remove "Bearer " prefix if present
        // $token = str_replace('Bearer ', '', $token);

        // // Decode the token
        // try {
        //     $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        // } catch (Exception $e) {
        //     return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        // }


        // // Get user by ID
        // // $user = get_user_by('id', $decoded_token->sub);



        // $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        // if (!$user_id) {
        //     return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        // }

        $body = $request->get_body();
        $body_arr = json_decode($body, true);


        // $user_id = 1;


        $response = [];

        $gmt_offset = get_option('gmt_offset');
        $datetime = gmdate('Y-m-d H:i:s', strtotime('+' . $gmt_offset . ' hour'));
        $ComboStoreOrders = new ComboStoreOrders();
        // $has_purchased = $ComboStoreOrders->has_purchased($prams);


        // if ($has_purchased) {
        //     $response['status'] = "exist";
        //     $response['message'] = "Already Purchased";
        // } else {

        // }

        /*
            Minimum order quantity. The storefront cart holds lines at their MOQ,
            but this route is open, so it is checked here too: an order with a
            line below its MOQ is refused before anything is written. Not
            checked for "incomplete" orders (the checkout's abandoned-cart
            capture, saved while the customer types) or for an administrator /
            store manager, who may enter any quantity by hand.
        */
        $order_status = isset($body_arr['status']) ? sanitize_text_field($body_arr['status']) : 'pending';
        $is_staff = (bool) array_intersect(['administrator', 'store_manager'], $this->request_user_roles($request));

        if ($order_status !== 'incomplete' && !$is_staff) {
            $moq_errors = $this->order_moq_errors(isset($body_arr['cartItems']) ? $body_arr['cartItems'] : []);

            if (!empty($moq_errors)) {
                $lines = array_map(function ($error) {
                    return sprintf('%s: minimum %d (ordered %d)', $error['title'], $error['moq'], $error['quantity']);
                }, $moq_errors);

                die(wp_json_encode(array(
                    'status'  => 'failed',
                    'code'    => 'moq_not_met',
                    'message' => 'Some items are below their minimum order quantity. ' . implode('; ', $lines) . '.',
                    'items'   => $moq_errors,
                )));
            }
        }

        /*
            Phone check: the checkout only used to test for an empty field, so
            an email address or any text was accepted as the phone. Same rule
            as checkoutPhoneError in CheckoutView.jsx. Skipped for staff
            (dashboard orders) and "incomplete" captures, like the MOQ check.
        */
        if ($order_status !== 'incomplete' && !$is_staff) {
            $billing_phone = $body_arr['billing_phone'] ?? '';
            /* "Enable Phone field?" off: no phone is fine, but one that is sent must still be a phone. */
            $phone_error = (!$this->checkout_phone_field_on() && trim((string) $billing_phone) === '')
                ? ''
                : $this->checkout_phone_error($billing_phone);

            if ($phone_error === '' && isset($body_arr['shipping_phone']) && trim((string) $body_arr['shipping_phone']) !== '') {
                $shipping_error = $this->checkout_phone_error($body_arr['shipping_phone']);
                $phone_error = $shipping_error !== '' ? 'Shipping phone: ' . $shipping_error : '';
            }

            if ($phone_error !== '') {
                die(wp_json_encode(array(
                    'status'  => 'failed',
                    'code'    => 'invalid_phone',
                    'message' => $phone_error,
                )));
            }
        }

        /*
            "Make Country & City required?" (the cart / checkout block's
            setting, CartOptions.jsx): the storefront blocks the order without
            them, and so does this open route. Skipped for staff and
            "incomplete" captures, like the checks above.
        */
        if ($order_status !== 'incomplete' && !$is_staff && $this->checkout_country_city_required()) {
            $location_error = $this->checkout_country_city_error($body_arr['billing_country'] ?? '', $body_arr['billing_city'] ?? '');

            if ($location_error !== '') {
                die(wp_json_encode(array(
                    'status'  => 'failed',
                    'code'    => 'country_city_required',
                    'message' => $location_error,
                )));
            }
        }

        /*
            "Enable Shipping Methods?" (the cart / checkout block's setting):
            the order needs one of the methods offered for its address, as the
            checkout requires. Skipped for staff and "incomplete" captures.
        */
        if ($order_status !== 'incomplete' && !$is_staff && $this->checkout_shipping_method_required()) {
            $method_error = $this->checkout_shipping_method_error($body_arr);

            if ($method_error !== '') {
                die(wp_json_encode(array(
                    'status'  => 'failed',
                    'code'    => 'shipping_method_required',
                    'message' => $method_error,
                )));
            }
        }

        /*
            Item re-price: each line's unit price is worked out again from the
            product / variation (reprice_order_items). A line that does not
            match is refused with `prices_changed` and the right prices, which
            the checkout writes into the cart so the shopper sees the new total
            before placing the order again; the subtotal must then add up.
            Skipped for staff and "incomplete" captures, like the checks above.
        */
        $items_check = null;
        if ($order_status !== 'incomplete' && !$is_staff) {
            $items_check = $this->reprice_order_items($body_arr);

            if (!empty($items_check['errors'])) {
                die(wp_json_encode(array(
                    'status'  => 'failed',
                    'code'    => 'invalid_items',
                    'message' => implode(' ', array_unique($items_check['errors'])),
                )));
            }

            if (!empty($items_check['changed'])) {
                die(wp_json_encode(array(
                    'status'  => 'failed',
                    'code'    => 'prices_changed',
                    'message' => 'Some prices in your cart have changed. Your cart has been updated - please review the new total and place the order again.',
                    'lines'   => $items_check['changed'],
                )));
            }

            if (abs($items_check['subtotal'] - round((float) ($body_arr['subtotal_amount'] ?? 0), 2)) >= 0.01) {
                die(wp_json_encode(array(
                    'status'          => 'failed',
                    'code'            => 'prices_changed',
                    'message'         => 'Your cart total has changed. Please review it and place the order again.',
                    'subtotal_amount' => $items_check['subtotal'],
                    'lines'           => [],
                )));
            }
        }

        /*
            Shipping re-price: the chosen method is priced again here (method
            amount + shipping class / weight class charge, from the products
            themselves). A shipping_amount that does not match is refused
            rather than silently changed, so the shopper never pays a total
            they were not shown; the checkout fetches fresh prices on
            `shipping_changed`. A 0 against a priced method passes only with a
            free-shipping reason the server can check. Skipped for staff and
            "incomplete" captures, like the checks above.
        */
        $shipping_check = null;
        if ($order_status !== 'incomplete' && !$is_staff) {
            $shipping_check = $this->reprice_order_shipping($body_arr);

            if ($shipping_check && abs($shipping_check['charged'] - $shipping_check['sent']) >= 0.01) {
                die(wp_json_encode(array(
                    'status'          => 'failed',
                    'code'            => 'shipping_changed',
                    'message'         => sprintf('Shipping for this order is %s, not %s. Please review the updated total and place the order again.', $shipping_check['charged'], $shipping_check['sent']),
                    'shipping_amount' => $shipping_check['charged'],
                )));
            }
        }

        /*
            The total has to be what the checked parts add up to: items +
            shipping - discount, never below 0 (CartView's cartTotalPay).
            discount_amount (coupon + automatic discounts) is still taken as
            sent, but it can no longer hide inside a lowered total.
        */
        if ($items_check) {
            $expected_total = max(0, round(
                $items_check['subtotal'] + max(0, (float) ($body_arr['shipping_amount'] ?? 0)) - max(0, (float) ($body_arr['discount_amount'] ?? 0)),
                2
            ));

            if (abs($expected_total - round((float) ($body_arr['total_amount'] ?? 0), 2)) >= 0.01) {
                die(wp_json_encode(array(
                    'status'       => 'failed',
                    'code'         => 'totals_mismatch',
                    'message'      => 'The order total does not add up. Please review your cart and place the order again.',
                    'total_amount' => $expected_total,
                )));
            }
        }

        /*
            Fraud Checker extension checks (Dashboard -> Store -> Fraud Checker).
            Skipped for "incomplete" orders and for staff, like the MOQ check.
        */
        if ($order_status !== 'incomplete' && !$is_staff) {
            $fraud_config = $this->fraud_check_config();

            /*
                Login required: the order needs a valid customer token, and is
                placed as that customer - the body's `userid` is not trusted,
                since anyone can write any id into it.
            */
            if ($this->fraud_check_enabled($fraud_config, 'loginRequired')) {
                $token_user_id = $this->request_user_id($request);

                if (!$token_user_id) {
                    die(wp_json_encode(array(
                        'status'  => 'failed',
                        'code'    => 'login_required',
                        'message' => 'Please sign in to place an order.',
                    )));
                }

                $body_arr['userid'] = $token_user_id;
            }

            /*
                Country filter: the country of the request placing the order
                (ComboStoreGeoIp: Cloudflare's header, else IPinfo Lite). A
                blocked country is refused; when an allowed list is set, any
                other country is refused. When the country cannot be told (no
                token, lookup failed, private address), `unknown` decides -
                allow by default, so a lookup outage does not stop sales.
            */
            if ($this->fraud_check_enabled($fraud_config, 'countryFilter')) {
                $country_rule = isset($fraud_config['countryFilter']) && is_array($fraud_config['countryFilter']) ? $fraud_config['countryFilter'] : [];
                $allowed_countries = $this->fraud_country_list(isset($country_rule['allow_countries']) ? $country_rule['allow_countries'] : []);
                $blocked_countries = $this->fraud_country_list(isset($country_rule['block_countries']) ? $country_rule['block_countries'] : []);

                if ($allowed_countries || $blocked_countries) {
                    $located = class_exists('ComboStore\Classes\ComboStoreGeoIp') ? ComboStoreGeoIp::request_country() : ['country' => ''];
                    $order_country = $located['country'];

                    if ($order_country === '') {
                        $refuse = isset($country_rule['unknown']) && $country_rule['unknown'] === 'block';
                    } else {
                        $refuse = in_array($order_country, $blocked_countries, true)
                            || ($allowed_countries && !in_array($order_country, $allowed_countries, true));
                    }

                    if ($refuse) {
                        die(wp_json_encode(array(
                            'status'  => 'failed',
                            'code'    => 'country_blocked',
                            'message' => 'Sorry, we can\'t accept orders from your location.',
                            'country' => $order_country,
                        )));
                    }
                }
            }

            /*
                Phone limit: at most `order_count` orders per phone number per
                hour. A limit of 0 or blank is treated as not set, rather than
                as "no orders at all".
            */
            if ($this->fraud_check_enabled($fraud_config, 'limitPhone')) {
                $phone_limit = isset($fraud_config['limitPhone']['order_count']) ? intval($fraud_config['limitPhone']['order_count']) : 0;
                $order_phone = !empty($body_arr['billing_phone']) ? $body_arr['billing_phone'] : (isset($body_arr['shipping_phone']) ? $body_arr['shipping_phone'] : '');

                if ($phone_limit > 0 && $this->normalize_order_phone($order_phone) !== '' && $this->phone_orders_last_hour($order_phone) >= $phone_limit) {
                    die(wp_json_encode(array(
                        'status'  => 'failed',
                        'code'    => 'phone_limit',
                        'message' => 'Too many orders from this phone number. Please try again later.',
                    )));
                }
            }

            /*
                Mobile fraud score: refuse when the phone's courier delivery
                success ratio is below `score` (0-100). Fails open - a lookup
                that errors, times out or is not configured lets the order
                through, and so does a number with no delivery history (a new
                customer is not a bad one). A score of 0 or blank is not set.

                Pathao rating: refuse when Pathao rates the number
                `fraud_customer`, whatever the score and service - checked
                whenever the Pathao login is saved, reusing the score check's
                Pathao answer when it asked. Also fails open.
            */
            if ($this->fraud_check_enabled($fraud_config, 'mobilefraudcheck')) {
                $min_score = isset($fraud_config['mobilefraudcheck']['score']) ? floatval($fraud_config['mobilefraudcheck']['score']) : 0;
                $order_phone = !empty($body_arr['billing_phone']) ? $body_arr['billing_phone'] : (isset($body_arr['shipping_phone']) ? $body_arr['shipping_phone'] : '');
                $refusal = 'We could not accept this order for this phone number. Please contact us to complete your order.';

                if ($order_phone !== '') {
                    if ($min_score > 0) {
                        /* The phone's saved fraud data (user meta) or a fresh report from
                           the picked service and the courier accounts, as the order records
                           it. Nothing answered means no score: the order is let through,
                           and the same services are not asked a second time. */
                        $known = $this->order_phone_fraud($order_phone, $this->order_fraud_user($request, $body_arr, $is_staff));
                        $score = $known
                            ? ['total' => (int) $known['data']['total_parcel'], 'ratio' => (float) $known['data']['success_ratio']]
                            : null;

                        if ($score && $score['total'] > 0 && $score['ratio'] < $min_score) {
                            die(wp_json_encode(array(
                                'status'  => 'failed',
                                'code'    => 'phone_fraud_score',
                                'message' => $refusal,
                            )));
                        }
                    }

                    if (isset($this->courier_fraud_seen['pathao'])) {
                        $pathao = $this->courier_fraud_seen['pathao'];
                    } else {
                        $pathao = $this->own_courier_fraud_checks($order_phone, ['pathao'], false, 6, 10)['pathao'] ?? null;
                    }

                    if (!empty($pathao['success']) && ($pathao['rating'] ?? '') === 'fraud_customer') {
                        die(wp_json_encode(array(
                            'status'  => 'failed',
                            'code'    => 'phone_fraud_rating',
                            'message' => $refusal,
                        )));
                    }
                }
            }
        }

        /*
            The address the order came from, saved as meta.customer_ip. Taken
            from the request, never the body. Staff creating an order from the
            dashboard are not the customer, so their address is not recorded.
        */
        $order_context = [];
        if ($shipping_check) {
            $order_context['shipping_check'] = $shipping_check;
        }
        if (!$is_staff) {
            $located = class_exists('ComboStore\Classes\ComboStoreGeoIp') ? ComboStoreGeoIp::request_country() : ['ip' => $_SERVER['REMOTE_ADDR'] ?? '', 'country' => '', 'source' => 'none'];
            $order_ip = filter_var($located['ip'] ?? '', FILTER_VALIDATE_IP) ? $located['ip'] : '';
            if ($order_ip !== '') {
                $order_context['customer_ip'] = [
                    'ip'          => $order_ip,
                    'country'     => preg_match('/^[A-Z]{2}$/', (string) ($located['country'] ?? '')) ? $located['country'] : '',
                    'source'      => sanitize_key($located['source'] ?? ''),
                    'user_agent'  => substr(sanitize_text_field(wp_unslash($_SERVER['HTTP_USER_AGENT'] ?? '')), 0, 255),
                    'recorded_at' => current_time('mysql'),
                ];
            }
        }

        /*
            The billing phone's delivery history (fraud services), saved as
            meta.phone_fraud. Read from the customer's user meta first - one key
            per phone number - and looked up only when that is missing or old.
            Not for "incomplete" captures, which are saved while the shopper
            types.
        */
        $phone_fraud = null;
        if ($order_status !== 'incomplete') {
            $fraud_phone = !empty($body_arr['billing_phone']) ? $body_arr['billing_phone'] : ($body_arr['shipping_phone'] ?? '');
            if ($this->phone_fraud_meta_key($fraud_phone) !== '') {
                $phone_fraud = $this->order_phone_fraud($fraud_phone, $this->order_fraud_user($request, $body_arr, $is_staff));
                if ($phone_fraud) {
                    $order_context['phone_fraud'] = $phone_fraud['data'] + ['cached' => $phone_fraud['cached']];
                }
            }
        }

        /*
            A customer's order is always in the store currency. The body's
            `currency` is not trusted: gateways charge the order total in the
            order's currency, so a body naming a cheaper currency would be
            charged the same figure in it. Staff may still set one by hand.
        */
        if (!$is_staff || empty($body_arr['currency'])) {
            $body_arr['currency'] = ComboStoreOrders::store_currency_code();
        }

        $order_response = $ComboStoreOrders->create_order($body_arr, $order_context);
        $order_id = isset($order_response['order_id']) ? $order_response['order_id'] : 0;

        /* Kept on the order's customer (a guest's account is made by the order). */
        if ($phone_fraud && $order_id) {
            global $wpdb;
            $order_user = (int) $wpdb->get_var($wpdb->prepare("SELECT userid FROM {$wpdb->prefix}cstore_orders WHERE id = %d", $order_id));
            if ($order_user && (!$phone_fraud['cached'] || $phone_fraud['user_id'] !== $order_user)) {
                update_user_meta($order_user, $this->phone_fraud_meta_key($fraud_phone), $phone_fraud['data']);
            }
        }
        $order_hash = isset($order_response['order_hash']) ? $order_response['order_hash'] : "";


        if (isset($order_response['success'])) {
            $response['status'] = "success";
            $response['order_id'] = $order_id;
            $response['order_hash'] = $order_hash;
            $response['message'] = "Order Created Successful.";
        } else {
            $response['status'] = "failed";
            $response['message'] = "There is an error.";
        }



        die(wp_json_encode($response));
    }
    /**
     * The customer whose user meta holds an order phone's saved fraud data:
     * the signed-in shopper, the customer staff picked in the dashboard, or
     * the account the billing email belongs to (guests). 0 when none yet.
     */
    private function order_fraud_user($request, $body_arr, $is_staff)
    {
        if ($is_staff) {
            $picked = absint($body_arr['userid'] ?? 0);
            if ($picked) {
                return $picked;
            }
        } else {
            $token_user = (int) $this->request_user_id($request);
            if ($token_user) {
                return $token_user;
            }
        }

        $email = sanitize_email((string) ($body_arr['billing_email'] ?? ''));
        $user = $email ? get_user_by('email', $email) : false;

        return $user ? (int) $user->ID : 0;
    }

    /**
     * Run the delivery-history lookups of the store's own courier accounts
     * that are set up, in order, each with its own cache.
     *
     * @param string[] $ids      Any of steadfast, pathao, redx, paperfly, carrybee.
     * @param int|null $timeout  Seconds per request (null: each class's default).
     * @param int|null $budget   Stop starting new couriers after this many seconds.
     * @return array id => result (SteadfastCourier::fraud_check shape); couriers
     *               that are not set up are left out.
     */
    private function own_courier_fraud_checks($phone, $ids, $force = false, $timeout = null, $budget = null)
    {
        $started = microtime(true);
        $out = [];

        foreach ($ids as $id) {
            if ($budget && microtime(true) - $started > $budget - 2) {
                break;
            }

            if ($id === 'steadfast') {
                $courier = new SteadfastCourier();
            } elseif ($id === 'pathao') {
                $courier = new PathaoCourier();
            } elseif ($id === 'redx') {
                $courier = new RedxCourier();
            } elseif ($id === 'paperfly') {
                $courier = new PaperflyCourier();
            } elseif ($id === 'carrybee') {
                $courier = new CarrybeeCourier();
            } else {
                continue;
            }

            if (!$courier->fraud_check_available()) {
                continue;
            }

            if ($timeout) {
                /* Each courier's own limit is ~2.5 x the request timeout;
                   shrink it so the last courier still ends within $budget. */
                $seconds = $timeout;
                if ($budget) {
                    $seconds = min($timeout, (int) floor(($budget - (microtime(true) - $started)) / 2.5));
                }
                $courier->set_request_timeout(max(2, $seconds));
            }

            try {
                $out[$id] = $courier->fraud_check($phone, $force);
            } catch (\Throwable $e) {
                $out[$id] = ['success' => false, 'message' => ucfirst($id) . ': ' . $e->getMessage()];
            }

            /* Remembered for this request, so the checkout's Pathao rating
               check does not ask (or wait on a failing) Pathao twice. */
            $this->courier_fraud_seen[$id] = $out[$id];
        }

        return $out;
    }

    /** Courier lookup results already made in this request, by courier id. */
    private $courier_fraud_seen = [];

    /**
     * The dashboard's JWT, for the PayPal routes that are admin work.
     *
     * The same check the other admin routes inline, factored out because the
     * gateway adds four of them and a credential screen is the wrong place to
     * have a copy of an auth check drift.
     *
     * @param WP_REST_Request $request
     * @return int|WP_Error The user id, or the error to return.
     */
    private function paypal_admin_guard($request)
    {
        $token = $request->get_header('Authorization');

        if (!$token) {
            return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        }

        $token = str_replace('Bearer ', '', $token);

        try {
            $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        } catch (Exception $e) {
            return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        }

        $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        if (!$user_id) {
            return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        }

        return intval($user_id);
    }


    /**
     * PayPal: what the storefront is allowed to know about the gateway - is it
     * on, the client id for the SDK, and the currency it charges in.
     *
     * Deliberately its own route rather than part of get_settings_public: that
     * one returns combo_store_settings whole, and a client secret must never be
     * in anything handed to a browser.
     *
     * @since 1.0.7
     * @param WP_REST_Request $request Post data.
     */
    public function paypal_config($request)
    {
        $ComboStorePayPal = new ComboStorePayPal();

        die(wp_json_encode(array(
            'status' => 'success',
            'config' => $ComboStorePayPal->public_config(),
        )));
    }


    /**
     * PayPal: start a payment for an order that already exists.
     *
     * Takes only the order hash. The amount is read out of the order row, so
     * what the buyer is asked to pay cannot be set by the browser.
     *
     * POST { order_hash }
     *   -> { status, paypal_order_id, approve_url, amount, currency }
     *
     * @since 1.0.7
     * @param WP_REST_Request $request Post data.
     */
    public function paypal_create_order($request)
    {
        $body_arr = json_decode($request->get_body(), true);

        $order_hash = isset($body_arr['order_hash']) ? sanitize_text_field($body_arr['order_hash']) : '';

        $ComboStorePayPal = new ComboStorePayPal();

        try {
            $result = $ComboStorePayPal->create_order($order_hash);
        } catch (Exception $e) {
            die(wp_json_encode(array(
                'status'  => 'failed',
                'message' => $e->getMessage(),
            )));
        }

        $result['status']  = 'success';
        $result['message'] = 'PayPal payment started.';

        die(wp_json_encode($result));
    }


    /**
     * PayPal: capture an approved payment and mark the order paid.
     *
     * Which order the money belongs to comes from PayPal's own response, not
     * from the request; `order_hash` is accepted only as a cross-check. Safe to
     * call twice - a payment already recorded answers success.
     *
     * POST { paypal_order_id, order_hash? }
     *   -> { status, order_id, order_hash, transaction_id, payment_status }
     *
     * @since 1.0.7
     * @param WP_REST_Request $request Post data.
     */
    public function paypal_capture_order($request)
    {
        $body_arr = json_decode($request->get_body(), true);

        $paypal_order_id = isset($body_arr['paypal_order_id']) ? sanitize_text_field($body_arr['paypal_order_id']) : '';
        $order_hash      = isset($body_arr['order_hash']) ? sanitize_text_field($body_arr['order_hash']) : '';

        $ComboStorePayPal = new ComboStorePayPal();

        try {
            $result = $ComboStorePayPal->capture_order($paypal_order_id, $order_hash);
        } catch (Exception $e) {
            die(wp_json_encode(array(
                'status'  => 'failed',
                'message' => $e->getMessage(),
            )));
        }

        $result['status']  = 'success';
        $result['message'] = !empty($result['needs_review'])
            ? 'Payment received, but the amount does not match the order - it is on hold for review.'
            : 'Payment received.';

        die(wp_json_encode($result));
    }


    /**
     * PayPal: the webhook endpoint.
     *
     * Open by necessity - PayPal sends no token - and authenticated instead by
     * asking PayPal to verify the signature it sent. This one returns real
     * status codes rather than a 200 with a body, because PayPal reads the code
     * and retries anything that is not 2xx: a 500 here means the event comes
     * back, which is what should happen if the database was briefly unhappy.
     *
     * @since 1.0.7
     * @param WP_REST_Request $request Post data.
     */
    public function paypal_webhook($request)
    {
        $raw     = $request->get_body();
        $headers = $request->get_headers();

        $ComboStorePayPal = new ComboStorePayPal();

        if (!$ComboStorePayPal->verify_webhook($headers, $raw)) {
            return new \WP_REST_Response(array(
                'status'  => 'failed',
                'message' => 'Signature could not be verified.',
            ), 401);
        }

        $event = json_decode($raw, true);

        if (!is_array($event)) {
            return new \WP_REST_Response(array(
                'status'  => 'failed',
                'message' => 'Event body is not JSON.',
            ), 400);
        }

        try {
            $result = $ComboStorePayPal->handle_webhook($event);
        } catch (Exception $e) {
            error_log('[combostore-paypal] webhook handling failed: ' . $e->getMessage());

            /* Let PayPal retry rather than swallowing a payment event. */
            return new \WP_REST_Response(array(
                'status'  => 'failed',
                'message' => $e->getMessage(),
            ), 500);
        }

        return new \WP_REST_Response(array_merge(array('status' => 'success'), $result), 200);
    }


    /**
     * PayPal: the gateway settings, with the client secret masked.
     *
     * @since 1.0.7
     * @param WP_REST_Request $request Post data.
     */
    public function paypal_get_settings($request)
    {
        $guard = $this->paypal_admin_guard($request);

        if (is_wp_error($guard)) {
            return $guard;
        }

        $ComboStorePayPal = new ComboStorePayPal();

        die(wp_json_encode(array(
            'status'   => 'success',
            'settings' => $ComboStorePayPal->masked_settings(),
        )));
    }


    /**
     * PayPal: save the gateway settings.
     *
     * Send `client_secret` only when it changes - left out or empty, the stored
     * one is kept, which is what lets the settings screen save without ever
     * holding the secret.
     *
     * @since 1.0.7
     * @param WP_REST_Request $request Post data.
     */
    public function paypal_update_settings($request)
    {
        $guard = $this->paypal_admin_guard($request);

        if (is_wp_error($guard)) {
            return $guard;
        }

        $body_arr = json_decode($request->get_body(), true);

        if (!is_array($body_arr)) {
            die(wp_json_encode(array('status' => 'failed', 'message' => 'Request body is not valid JSON.')));
        }

        $ComboStorePayPal = new ComboStorePayPal();

        die(wp_json_encode(array(
            'status'   => 'success',
            'message'  => 'PayPal settings updated.',
            'settings' => $ComboStorePayPal->update_settings($body_arr),
        )));
    }


    /**
     * PayPal: check the stored credentials actually authenticate.
     *
     * @since 1.0.7
     * @param WP_REST_Request $request Post data.
     */
    public function paypal_test_connection($request)
    {
        $guard = $this->paypal_admin_guard($request);

        if (is_wp_error($guard)) {
            return $guard;
        }

        $ComboStorePayPal = new ComboStorePayPal();

        try {
            $result = $ComboStorePayPal->test_connection();
        } catch (Exception $e) {
            die(wp_json_encode(array('status' => 'failed', 'message' => $e->getMessage())));
        }

        die(wp_json_encode(array(
            'status'  => 'success',
            'message' => 'PayPal accepted these credentials (' . $result['mode'] . ').',
        )));
    }


    /**
     * PayPal: refund a captured payment, fully or in part.
     *
     * POST { order_id, amount?, reason? } - amount is in the currency PayPal
     * charged, and the whole payment is refunded when it is left out.
     *
     * @since 1.0.7
     * @param WP_REST_Request $request Post data.
     */
    public function paypal_refund($request)
    {
        $guard = $this->paypal_admin_guard($request);

        if (is_wp_error($guard)) {
            return $guard;
        }

        $body_arr = json_decode($request->get_body(), true);

        $order_id = isset($body_arr['order_id']) ? intval($body_arr['order_id']) : 0;
        $amount   = isset($body_arr['amount']) ? floatval($body_arr['amount']) : 0;
        $reason   = isset($body_arr['reason']) ? sanitize_text_field($body_arr['reason']) : '';

        if (empty($order_id)) {
            die(wp_json_encode(array('status' => 'failed', 'message' => 'An order id is required.')));
        }

        $ComboStorePayPal = new ComboStorePayPal();

        try {
            $result = $ComboStorePayPal->refund($order_id, $amount, $reason);
        } catch (Exception $e) {
            die(wp_json_encode(array('status' => 'failed', 'message' => $e->getMessage())));
        }

        $result['status']  = 'success';
        $result['message'] = 'Refund sent.';

        die(wp_json_encode($result));
    }


    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function create_shipping_zone($request)
    {
        /* Staff only: a valid token alone let any signed-in customer rewrite shipping zones and prices. */
        $denied = $this->shipping_staff_only($request);
        if ($denied) return $denied;

        $token = $request->get_header('Authorization');


        if (!$token) {
            return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        }

        // Remove "Bearer " prefix if present
        $token = str_replace('Bearer ', '', $token);

        // Decode the token
        try {
            $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        } catch (Exception $e) {
            return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        }


        // Get user by ID
        // $user = get_user_by('id', $decoded_token->sub);



        $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        if (!$user_id) {
            return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        }

        $body = $request->get_body();
        $body_arr = json_decode($body, true);


        // $user_id = 1;


        $response = [];

        $gmt_offset = get_option('gmt_offset');
        $datetime = gmdate('Y-m-d H:i:s', strtotime('+' . $gmt_offset . ' hour'));
        $ComboStoreShipping = new ComboStoreShipping();
        // $has_purchased = $ComboStoreShipping->has_purchased($prams);


        // if ($has_purchased) {
        //     $response['status'] = "exist";
        //     $response['message'] = "Already Purchased";
        // } else {

        // }

        $order_response = $ComboStoreShipping->create_shipping_zone($body_arr);
        $order_id = isset($order_response['order_id']) ? $order_response['order_id'] : 0;
        $order_hash = isset($order_response['order_hash']) ? $order_response['order_hash'] : "";


        if (isset($order_response['success'])) {
            $response['status'] = "success";
            $response['order_id'] = $order_id;
            $response['order_hash'] = $order_hash;
            $response['message'] = "Shipping zone created successful.";
        } else {
            $response['status'] = "failed";
            $response['message'] = "There is an error.";
        }



        die(wp_json_encode($response));
    }
    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function create_shipping_method($request)
    {
        /* Staff only: a valid token alone let any signed-in customer rewrite shipping zones and prices. */
        $denied = $this->shipping_staff_only($request);
        if ($denied) return $denied;

        $token = $request->get_header('Authorization');


        if (!$token) {
            return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        }

        // Remove "Bearer " prefix if present
        $token = str_replace('Bearer ', '', $token);

        // Decode the token
        try {
            $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        } catch (Exception $e) {
            return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        }


        // Get user by ID
        // $user = get_user_by('id', $decoded_token->sub);



        $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        if (!$user_id) {
            return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        }

        $body = $request->get_body();
        $body_arr = json_decode($body, true);


        // $user_id = 1;


        $response = [];

        $gmt_offset = get_option('gmt_offset');
        $datetime = gmdate('Y-m-d H:i:s', strtotime('+' . $gmt_offset . ' hour'));
        $ComboStoreShipping = new ComboStoreShipping();
        // $has_purchased = $ComboStoreShipping->has_purchased($prams);


        // if ($has_purchased) {
        //     $response['status'] = "exist";
        //     $response['message'] = "Already Purchased";
        // } else {

        // }

        $order_response = $ComboStoreShipping->create_shipping_method($body_arr);
        $order_id = isset($order_response['order_id']) ? $order_response['order_id'] : 0;
        $order_hash = isset($order_response['order_hash']) ? $order_response['order_hash'] : "";


        if (isset($order_response['success'])) {
            $response['status'] = "success";
            $response['order_id'] = $order_id;
            $response['order_hash'] = $order_hash;
            $response['message'] = "Order Created Successful.";
        } else {
            $response['status'] = "failed";
            $response['message'] = "There is an error.";
        }



        die(wp_json_encode($response));
    }











    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function create_expense($request)
    {
        $token = $request->get_header('Authorization');


        if (!$token) {
            return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        }

        // Remove "Bearer " prefix if present
        $token = str_replace('Bearer ', '', $token);

        // Decode the token
        try {
            $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        } catch (Exception $e) {
            return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        }


        // Get user by ID
        // $user = get_user_by('id', $decoded_token->sub);



        $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        if (!$user_id) {
            return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        }

        /* Any valid token used to be enough, a customer's too. Only the roles the
           Expenses menu is open to may create expenses. */
        $requester = get_user_by('id', $user_id);

        if (!$requester || !array_intersect(['administrator', 'store_manager'], (array) $requester->roles)) {
            return new WP_Error('forbidden', 'You are not allowed to create expenses', array('status' => 403));
        }

        $body = $request->get_body();
        $body_arr = json_decode($body, true);

        $body_arr['created_by'] = $user_id;

        // $user_id = 1;


        $response = [];

        $gmt_offset = get_option('gmt_offset');
        $datetime = gmdate('Y-m-d H:i:s', strtotime('+' . $gmt_offset . ' hour'));
        $ComboStoreExpenses = new ComboStoreExpenses();
        // $has_purchased = $ComboStoreExpenses->has_purchased($prams);


        // if ($has_purchased) {
        //     $response['status'] = "exist";
        //     $response['message'] = "Already Purchased";
        // } else {

        // }

        $order_response = $ComboStoreExpenses->create_expense($body_arr);
        $order_id = isset($order_response['id']) ? $order_response['id'] : 0;


        if (isset($order_response['success'])) {
            $response['status'] = "success";
            $response['id'] = $order_id;
            $response['message'] = "Expense added Successful.";
        } else {
            $response['status'] = "failed";
            $response['message'] = "There is an error.";
        }



        die(wp_json_encode($response));
    }
    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function create_template_part($request)
    {
        $token = $request->get_header('Authorization');


        if (!$token) {
            return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        }

        // Remove "Bearer " prefix if present
        $token = str_replace('Bearer ', '', $token);

        // Decode the token
        try {
            $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        } catch (Exception $e) {
            return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        }


        // Get user by ID
        // $user = get_user_by('id', $decoded_token->sub);



        $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        if (!$user_id) {
            return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        }

        $body = $request->get_body();
        $body_arr = json_decode($body, true);

        $body_arr['created_by'] = $user_id;

        // $user_id = 1;


        $response = [];

        $gmt_offset = get_option('gmt_offset');
        $datetime = gmdate('Y-m-d H:i:s', strtotime('+' . $gmt_offset . ' hour'));
        $ComboStoreTemplateParts = new ComboStoreTemplateParts();
        // $has_purchased = $ComboStoreTemplateParts->has_purchased($prams);


        // if ($has_purchased) {
        //     $response['status'] = "exist";
        //     $response['message'] = "Already Purchased";
        // } else {

        // }

        $order_response = $ComboStoreTemplateParts->create_template_part($body_arr);
        $order_id = isset($order_response['id']) ? $order_response['id'] : 0;


        if (isset($order_response['success'])) {
            $response['status'] = "success";
            $response['id'] = $order_id;
            $response['message'] = "Template Part added Successful.";
        } else {
            $response['status'] = "failed";
            $response['message'] = "There is an error.";
        }



        die(wp_json_encode($response));
    }
    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function create_template($request)
    {
        $token = $request->get_header('Authorization');


        if (!$token) {
            return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        }

        // Remove "Bearer " prefix if present
        $token = str_replace('Bearer ', '', $token);

        // Decode the token
        try {
            $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        } catch (Exception $e) {
            return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        }


        // Get user by ID
        // $user = get_user_by('id', $decoded_token->sub);



        $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        if (!$user_id) {
            return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        }

        $body = $request->get_body();
        $body_arr = json_decode($body, true);

        $body_arr['created_by'] = $user_id;

        // $user_id = 1;


        $response = [];

        $gmt_offset = get_option('gmt_offset');
        $datetime = gmdate('Y-m-d H:i:s', strtotime('+' . $gmt_offset . ' hour'));
        $ComboStoreTemplateParts = new ComboStoreTemplateParts();
        // $has_purchased = $ComboStoreTemplateParts->has_purchased($prams);


        // if ($has_purchased) {
        //     $response['status'] = "exist";
        //     $response['message'] = "Already Purchased";
        // } else {

        // }

        $order_response = $ComboStoreTemplateParts->create_template($body_arr);
        $order_id = isset($order_response['id']) ? $order_response['id'] : 0;


        if (isset($order_response['success'])) {
            $response['status'] = "success";
            $response['id'] = $order_id;
            $response['message'] = "Template Installed Successful.";
        } else {
            $response['status'] = "failed";
            $response['message'] = "There is an error.";
        }



        die(wp_json_encode($response));
    }











    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function create_purchase($request)
    {
        $token = $request->get_header('Authorization');


        if (!$token) {
            return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        }

        // Remove "Bearer " prefix if present
        $token = str_replace('Bearer ', '', $token);

        // Decode the token
        try {
            $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        } catch (Exception $e) {
            return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        }


        // Get user by ID
        // $user = get_user_by('id', $decoded_token->sub);



        $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        if (!$user_id) {
            return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        }

        /* Any valid token used to be enough, a customer's too. Only the roles the
           Purchases menu is open to may create purchases. */
        $requester = get_user_by('id', $user_id);

        if (!$requester || !array_intersect(['administrator', 'store_manager'], (array) $requester->roles)) {
            return new WP_Error('forbidden', 'You are not allowed to create purchases', array('status' => 403));
        }

        $body = $request->get_body();
        $body_arr = json_decode($body, true);

        /* The creator, as create_expense does. It was only stored when the request sent
           it - the page never does - so purchases had no owner and a store manager's
           list (filtered by user_id) stayed empty. */
        $body_arr['user_id'] = $user_id;


        // $user_id = 1;


        $response = [];

        $gmt_offset = get_option('gmt_offset');
        $datetime = gmdate('Y-m-d H:i:s', strtotime('+' . $gmt_offset . ' hour'));
        $ComboStorePurchases = new ComboStorePurchases();
        // $has_purchased = $ComboStorePurchases->has_purchased($prams);


        // if ($has_purchased) {
        //     $response['status'] = "exist";
        //     $response['message'] = "Already Purchased";
        // } else {

        // }

        $order_response = $ComboStorePurchases->create_purchase($body_arr);
        $order_id = isset($order_response['id']) ? $order_response['id'] : 0;


        if (isset($order_response['success'])) {
            $response['status'] = "success";
            $response['id'] = $order_id;
            $response['message'] = "Purchase added Successful.";
        } else {
            $response['status'] = "failed";
            $response['message'] = "There is an error.";
        }



        die(wp_json_encode($response));
    }











    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function create_subscriptions($request)
    {
        // $token = $request->get_header('Authorization');


        // if (!$token) {
        //     return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        // }

        // // Remove "Bearer " prefix if present
        // $token = str_replace('Bearer ', '', $token);

        // // Decode the token
        // try {
        //     $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        // } catch (Exception $e) {
        //     return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        // }


        // // Get user by ID
        // // $user = get_user_by('id', $decoded_token->sub);



        // $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        // if (!$user_id) {
        //     return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        // }

        $body = $request->get_body();
        $body_arr = json_decode($body, true);


        $user_id = 1;


        $response = [];

        $gmt_offset = get_option('gmt_offset');
        $datetime = gmdate('Y-m-d H:i:s', strtotime('+' . $gmt_offset . ' hour'));
        $ComboStoreSubscriptions = new ComboStoreSubscriptions();
        // $has_purchased = $ComboStoreOrders->has_purchased($prams);


        // if ($has_purchased) {
        //     $response['status'] = "exist";
        //     $response['message'] = "Already Purchased";
        // } else {

        // }

        $order_response = $ComboStoreSubscriptions->create_subscription($body_arr);
        $subscription_id = isset($order_response['subscription_id']) ? $order_response['subscription_id'] : 0;


        if ($order_response['success']) {
            $response['status'] = "success";
            $response['subscription_id'] = $subscription_id;
            $response['message'] = "Subscription created.";
        } else {
            $response['status'] = "failed";
            $response['message'] = "There is an error.";
        }



        die(wp_json_encode($response));
    }







    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function update_subscription($request)
    {


        $token = $request->get_header('Authorization');


        if (!$token) {
            return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        }

        // Remove "Bearer " prefix if present
        $token = str_replace('Bearer ', '', $token);

        // Decode the token
        try {
            $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        } catch (Exception $e) {
            return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        }


        // Get user by ID
        // $user = get_user_by('id', $decoded_token->sub);

        $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        if (!$user_id) {
            return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        }



        $body = $request->get_body();

        $body_arr = json_decode($body, true);

        /* Changing a subscription is a staff action. This used to accept any
           signed-in user (and then overwrote the id with `$user_id = 1`). */
        $editor = get_user_by('id', $user_id);
        $editorRoles = $editor ? (array) $editor->roles : [];
        if (!in_array('administrator', $editorRoles, true) && !in_array('store_manager', $editorRoles, true)) {
            return new WP_Error('forbidden', 'Only store staff can update subscriptions', array('status' => 403));
        }

        $response = [];

        $ComboStoreSubscriptions = new ComboStoreSubscriptions();


        $_response = $ComboStoreSubscriptions->update_subscription(is_array($body_arr) ? $body_arr : []);


        if ($_response) {
            $response['status'] = "success";
            $response['message'] = "Subscription updated.";
        } else {
            $response['status'] = "failed";
            $response['message'] = "There is an error.";
        }



        die(wp_json_encode($response));
    }

    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function get_settings($request)
    {



        $token = $request->get_header('Authorization');


        if (!$token) {
            return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        }

        // Remove "Bearer " prefix if present
        $token = str_replace('Bearer ', '', $token);


        // Decode the token
        try {
            $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        } catch (Exception $e) {
            return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        }


        // Get user by ID
        // $user = get_user_by('id', $decoded_token->sub);

        $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;


        if (!$user_id) {
            return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        }


        $body = $request->get_body();
        $body_arr = json_decode($body, true);




        $response = [];

        $settings = get_option('combo_store_settings');


        if (empty($settings)) {
            $settings = [];
        }

        die(wp_json_encode($settings));
    }
    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function get_settings_public($request)
    {


        $response = [];

        $settings = get_option('combo_store_settings');


        if (empty($settings)) {
            $settings = [];
        }

        die(wp_json_encode($settings));
    }












    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function couriers_webhook($request)
    {


        $headers = $request->get_headers();
        $body    = $request->get_body();
        $body_arr = json_decode($body, true);

        if (!is_array($body_arr)) {
            // Some couriers post form-encoded bodies.
            $body_arr = $request->get_body_params();
            $body_arr = is_array($body_arr) ? $body_arr : [];
        }

        $query = $request->get_query_params();
        $query = is_array($query) ? $query : [];

        // First value of each header, keyed the WP way (lowercase, underscores).
        $flat_headers = [];
        foreach ($headers as $key => $values) {
            $flat_headers[$key] = is_array($values) ? (string) reset($values) : (string) $values;
        }

        $user_agent = $flat_headers['user_agent'] ?? '';
        $authorization = $request->get_header('Authorization');

        // Which courier sent this: an explicit ?courier= or X-Combo-Courier wins,
        // then each courier's own fingerprint.
        $courier = sanitize_key($query['courier'] ?? ($flat_headers['x_combo_courier'] ?? ''));

        if ($courier === '') {
            // Steadfast: any "Steadfast-Webhook/x" user agent (not only the exact
            // "Steadfast-Webhook/1.0"), or its payload shape: a notification_type
            // Steadfast sends.
            $steadfast_events = ['delivery_status', 'tracking_update', 'consignment_update', 'return_list_accepted', 'payment_request', 'cancel_request', 'return_request', 'pickup_request', 'user_update'];
            if (
                stripos((string) $user_agent, 'steadfast') !== false
                || (isset($body_arr['notification_type']) && in_array(strtolower((string) $body_arr['notification_type']), $steadfast_events, true))
            ) {
                $courier = 'steadfast';
            } elseif (!empty($flat_headers['x_pathao_signature'])) {
                $courier = 'pathao';
            } elseif (!empty($flat_headers['x_cb_webhook_signature'])) {
                $courier = 'carrybee';
            } elseif (isset($body_arr['tracking_number'], $body_arr['invoice_number'])) {
                $courier = 'redx';
            }
        }

        if ($courier === '' || !has_filter('couriers_webhook_' . $courier)) {
            return new \WP_REST_Response([
                'error'   => true,
                'message' => 'Unknown courier. Add ?courier=<id> to the webhook URL.',
            ], 400);
        }

        $body_arr['authorization'] = $authorization;
        $body_arr['_webhook'] = [
            'headers' => $flat_headers,
            'query'   => $query,
            'raw'     => $body,
        ];

        $response = apply_filters('couriers_webhook_' . $courier, $body_arr);
        $response = is_array($response) ? $response : [];

        // Handlers may ask for a status code / headers (Pathao wants 202 + a header).
        $http_status  = isset($response['_http_status']) ? (int) $response['_http_status'] : 200;
        $http_headers = isset($response['_http_headers']) && is_array($response['_http_headers']) ? $response['_http_headers'] : [];
        unset($response['_http_status'], $response['_http_headers']);

        $rest_response = new \WP_REST_Response($response, $http_status);
        foreach ($http_headers as $name => $value) {
            $rest_response->header($name, $value);
        }

        return $rest_response;
    }



    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function update_settings($request)
    {


        $token = $request->get_header('Authorization');


        if (!$token) {
            return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        }

        // Remove "Bearer " prefix if present
        $token = str_replace('Bearer ', '', $token);

        // Decode the token
        try {
            $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        } catch (Exception $e) {
            return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        }


        // Get user by ID
        // $user = get_user_by('id', $decoded_token->sub);

        $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        if (!$user_id) {
            return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        }



        $body = $request->get_body();


        $body_arr = json_decode($body, true);

        /* The body is not logged: it carries every gateway secret and API key. */

        $response = [];

        /*
            Staff only. A valid token was all this used to ask for, so any
            signed-in customer could rewrite the store settings - payment
            gateways, couriers, or a 100%-off discount rule for everyone.
        */
        $roles = $this->request_user_roles($request);
        if (!array_intersect($roles, ['administrator', 'store_manager'])) {
            return new WP_Error('forbidden', 'You are not allowed to change the store settings.', array('status' => 403));
        }

        if (!is_array($body_arr)) {
            $response['status'] = "failed";
            $response['message'] = "Invalid settings data.";
            die(wp_json_encode($response));
        }

        /*
            Merge into what is stored rather than replacing it. Extension
            screens post only the keys they own ({ fraudCheck: ... },
            { discountRules, discountRuleOptions }), and saving that body as
            the whole option wiped every other setting.

            Top-level only: a posted key replaces its stored value whole, so
            a rule or list item removed on its screen stays removed (a
            recursive merge would bring it back). Keys not posted are kept.
        */
        $current = get_option('combo_store_settings', []);
        if (!is_array($current)) {
            $current = [];
        }

        $merged = array_replace($current, $body_arr);

        /*
            Roles & Permissions is administrator-only: a store manager can save
            the other settings, but must not be able to give back what the
            matrix took from their own role. What is stored is sanitized.
        */
        if (array_key_exists(ComboStoreRolePermissions::SETTING, $body_arr)) {
            if (in_array('administrator', $roles, true)) {
                $merged[ComboStoreRolePermissions::SETTING] = ComboStoreRolePermissions::sanitize($body_arr[ComboStoreRolePermissions::SETTING]);
            } elseif (array_key_exists(ComboStoreRolePermissions::SETTING, $current)) {
                $merged[ComboStoreRolePermissions::SETTING] = $current[ComboStoreRolePermissions::SETTING];
            } else {
                unset($merged[ComboStoreRolePermissions::SETTING]);
            }
        }

        /* update_option() returns false when nothing changed; that is still a successful save. */
        $status = ($merged === $current) ? true : update_option('combo_store_settings', $merged);



        if ($status) {
            $response['status'] = "success";
            $response['message'] = "Settings updated.";
        } else {
            $response['status'] = "failed";
            $response['message'] = "There is an error.";
        }

        die(wp_json_encode($response));
    }
    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function active_template($request)
    {


        $token = $request->get_header('Authorization');


        if (!$token) {
            return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        }

        // Remove "Bearer " prefix if present
        $token = str_replace('Bearer ', '', $token);

        // Decode the token
        try {
            $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        } catch (Exception $e) {
            return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        }


        // Get user by ID
        // $user = get_user_by('id', $decoded_token->sub);

        $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        if (!$user_id) {
            return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        }



        $body = $request->get_body();
        $body_arr = json_decode($body, true);



        $response = [];

        $template_id       = isset($body_arr['id']) ? sanitize_text_field($body_arr['id']) : '';

        $combo_store_settings = get_option('combo_store_settings', []);
        $combo_store_settings['site_template']['template_id'] = $template_id;



        $status = update_option('combo_store_settings', $combo_store_settings);



        if ($status) {
            $response['status'] = "success";
            $response['message'] = "Settings updated.";
        } else {
            $response['status'] = "failed";
            $response['message'] = "There is an error.";
        }




        die(wp_json_encode($response));
    }
    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function active_header($request)
    {


        $token = $request->get_header('Authorization');


        if (!$token) {
            return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        }

        // Remove "Bearer " prefix if present
        $token = str_replace('Bearer ', '', $token);

        // Decode the token
        try {
            $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        } catch (Exception $e) {
            return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        }


        // Get user by ID
        // $user = get_user_by('id', $decoded_token->sub);

        $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        if (!$user_id) {
            return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        }



        $body = $request->get_body();
        $body_arr = json_decode($body, true);




        $response = [];

        $template_id       = isset($body_arr['id']) ? sanitize_text_field($body_arr['id']) : '';

        $combo_store_settings = get_option('combo_store_settings', []);
        $combo_store_settings['site_template']['template_id'] = $template_id;


        $status = update_option('combo_store_settings', $combo_store_settings);



        if ($status) {
            $response['status'] = "success";
            $response['message'] = "Settings updated.";
        } else {
            $response['status'] = "failed";
            $response['message'] = "There is an error.";
        }

        die(wp_json_encode($response));
    }
    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function active_footer($request)
    {


        $token = $request->get_header('Authorization');


        if (!$token) {
            return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        }

        // Remove "Bearer " prefix if present
        $token = str_replace('Bearer ', '', $token);

        // Decode the token
        try {
            $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        } catch (Exception $e) {
            return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        }


        // Get user by ID
        // $user = get_user_by('id', $decoded_token->sub);

        $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        if (!$user_id) {
            return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        }



        $body = $request->get_body();
        $body_arr = json_decode($body, true);




        $response = [];

        $template_id       = isset($params['id']) ? sanitize_text_field($params['id']) : '';

        $combo_store_settings = get_option('combo_store_settings', []);

        $combo_store_settings['site_template']['footer_id'] = $template_id;

        $status = update_option('combo_store_settings', $combo_store_settings);



        if ($status) {
            $response['status'] = "success";
            $response['message'] = "Settings updated.";
        } else {
            $response['status'] = "failed";
            $response['message'] = "There is an error.";
        }

        die(wp_json_encode($response));
    }











    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function steadfast_create_order($request)
    {


        $token = $request->get_header('Authorization');


        if (!$token) {
            return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        }

        // Remove "Bearer " prefix if present
        $token = str_replace('Bearer ', '', $token);

        // Decode the token
        try {
            $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        } catch (Exception $e) {
            return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        }


        // Get user by ID
        // $user = get_user_by('id', $decoded_token->sub);

        $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        if (!$user_id) {
            return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        }

        $settings = get_option('combo_store_settings');


        $body = $request->get_body();
        $body_arr = json_decode($body, true);
        $invoice     = isset($request['invoice']) ? sanitize_text_field($request['invoice']) : '';
        $recipient_name     = isset($request['recipient_name']) ? sanitize_text_field($request['recipient_name']) : '';
        $recipient_phone     = isset($request['recipient_phone']) ? sanitize_text_field($request['recipient_phone']) : '';
        $alternative_phone     = isset($request['alternative_phone']) ? sanitize_text_field($request['alternative_phone']) : '';
        $recipient_email     = isset($request['recipient_email']) ? sanitize_text_field($request['recipient_email']) : '';
        $recipient_address     = isset($request['recipient_address']) ? sanitize_text_field($request['recipient_address']) : '';
        $cod_amount     = isset($request['cod_amount']) ? sanitize_text_field($request['cod_amount']) : '';
        $note     = isset($request['note']) ? sanitize_text_field($request['note']) : '';
        $item_description     = isset($request['item_description']) ? sanitize_text_field($request['item_description']) : '';
        $total_lot     = isset($request['total_lot']) ? sanitize_text_field($request['total_lot']) : '';
        $delivery_type     = isset($request['delivery_type']) ? sanitize_text_field($request['delivery_type']) : '';





        $response = [];

        $steadfast = new SteadfastCourier();
        $status = $steadfast->createOrder([
            'invoice' => $invoice,
            'recipient_name' => $recipient_name,
            'recipient_phone' => $recipient_phone,
            'alternative_phone' => $alternative_phone,
            'recipient_address' => $recipient_address,
            'cod_amount' => $cod_amount,
            'note' => $note,
            'item_description' => $item_description,
            'total_lot' => $total_lot,
            'delivery_type' => $delivery_type,
        ]);




        die(wp_json_encode($status));
    }



    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function update_order($request)
    {
        $token = $request->get_header('Authorization');


        if (!$token) {
            return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        }

        // Remove "Bearer " prefix if present
        $token = str_replace('Bearer ', '', $token);

        // Decode the token
        try {
            $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        } catch (Exception $e) {
            return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        }


        // Get user by ID
        // $user = get_user_by('id', $decoded_token->sub);



        $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        if (!$user_id) {
            return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        }

        $body = $request->get_body();


        $body_arr = json_decode($body, true);




        $response = [];

        $gmt_offset = get_option('gmt_offset');
        $datetime = gmdate('Y-m-d H:i:s', strtotime('+' . $gmt_offset . ' hour'));
        $ComboStoreOrders = new ComboStoreOrders();


        /*
            Staff only. Any valid token used to be enough to change any order -
            its status, payment, totals - so a customer could edit anyone's.
            The callers are dashboard screens (Orders, payments, quotes), all
            opened by these roles; the same rule as bulk_update_orders.
        */
        $requester = $this->require_order_staff($request);
        if (is_wp_error($requester)) {
            return $requester;
        }

        $_response = $ComboStoreOrders->update_order($body_arr);



        if ($_response['success']) {
            $response['status'] = "success";
            $response['message'] = "Order updated.";

            /* Stock notes from completing (shortfalls) or refunding (what went back). */
            if (!empty($_response['stock_notes'])) {
                $response['message'] .= ' Stock: ' . implode(' ', $_response['stock_notes']);
            }
        } else {
            $response['status'] = "failed";
            $response['message'] = $_response['message'] ?? "There is an error.";
        }



        die(wp_json_encode($response));
    }
    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function update_shipping_method($request)
    {
        /* Staff only: a valid token alone let any signed-in customer rewrite shipping zones and prices. */
        $denied = $this->shipping_staff_only($request);
        if ($denied) return $denied;

        $token = $request->get_header('Authorization');


        if (!$token) {
            return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        }

        // Remove "Bearer " prefix if present
        $token = str_replace('Bearer ', '', $token);

        // Decode the token
        try {
            $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        } catch (Exception $e) {
            return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        }


        // Get user by ID
        // $user = get_user_by('id', $decoded_token->sub);



        $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        if (!$user_id) {
            return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        }

        $body = $request->get_body();


        $body_arr = json_decode($body, true);




        $response = [];

        $gmt_offset = get_option('gmt_offset');
        $datetime = gmdate('Y-m-d H:i:s', strtotime('+' . $gmt_offset . ' hour'));
        $ComboStoreShipping = new ComboStoreShipping();


        $_response = $ComboStoreShipping->update_shipping_method($body_arr);



        if ($_response['success']) {
            $response['status'] = "success";
            $response['message'] = "Order updated.";
        } else {
            $response['status'] = "failed";
            $response['message'] = $_response['message'] ?? "There is an error.";
        }



        die(wp_json_encode($response));
    }










    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function update_shipping_zone($request)
    {
        /* Staff only: a valid token alone let any signed-in customer rewrite shipping zones and prices. */
        $denied = $this->shipping_staff_only($request);
        if ($denied) return $denied;

        $token = $request->get_header('Authorization');


        if (!$token) {
            return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        }

        // Remove "Bearer " prefix if present
        $token = str_replace('Bearer ', '', $token);

        // Decode the token
        try {
            $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        } catch (Exception $e) {
            return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        }


        // Get user by ID
        // $user = get_user_by('id', $decoded_token->sub);



        $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        if (!$user_id) {
            return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        }

        $body = $request->get_body();


        $body_arr = json_decode($body, true);




        $response = [];

        $gmt_offset = get_option('gmt_offset');
        $datetime = gmdate('Y-m-d H:i:s', strtotime('+' . $gmt_offset . ' hour'));
        $ComboStoreShipping = new ComboStoreShipping();


        $_response = $ComboStoreShipping->update_shipping_zone($body_arr);



        if ($_response['success']) {
            $response['status'] = "success";
            $response['message'] = "Shipping zone updated.";
        } else {
            $response['status'] = "failed";
            $response['message'] = $_response['message'] ?? "There is an error.";
        }



        die(wp_json_encode($response));
    }








    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function update_order_status($request)
    {
        // $token = $request->get_header('Authorization');


        // if (!$token) {
        //     return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        // }

        // // Remove "Bearer " prefix if present
        // $token = str_replace('Bearer ', '', $token);

        // // Decode the token
        // try {
        //     $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        // } catch (Exception $e) {
        //     return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        // }


        // // Get user by ID
        // // $user = get_user_by('id', $decoded_token->sub);



        // $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        // if (!$user_id) {
        //     return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        // }

        $body = $request->get_body();


        $body_arr = json_decode($body, true);




        $response = [];

        $gmt_offset = get_option('gmt_offset');
        $datetime = gmdate('Y-m-d H:i:s', strtotime('+' . $gmt_offset . ' hour'));
        $ComboStoreOrders = new ComboStoreOrders();


        $_response = $ComboStoreOrders->update_order_status($body_arr);



        if ($_response['success']) {
            $response['status'] = "success";
            $response['message'] = "Order status updated.";
        } else {
            $response['status'] = "failed";
            $response['message'] = $_response['message'] ?? "There is an error.";
        }



        die(wp_json_encode($response));
    }




    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function bulk_update_orders($request)
    {
        $token = $request->get_header('Authorization');


        if (!$token) {
            return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        }

        // Remove "Bearer " prefix if present
        $token = str_replace('Bearer ', '', $token);

        // Decode the token
        try {
            $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        } catch (Exception $e) {
            return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        }


        // Get user by ID
        // $user = get_user_by('id', $decoded_token->sub);



        $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        if (!$user_id) {
            return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        }

        /* Any valid token used to be enough to change any order, a customer's too. */
        $requester = get_user_by('id', $user_id);

        if (!$requester || !$this->is_ticket_staff($requester)) {
            return new WP_Error('forbidden', 'You are not allowed to update orders', array('status' => 403));
        }

        $body = $request->get_body();


        $body_arr = json_decode($body, true);




        $response = [];

        $gmt_offset = get_option('gmt_offset');
        $datetime = gmdate('Y-m-d H:i:s', strtotime('+' . $gmt_offset . ' hour'));
        $ComboStoreOrders = new ComboStoreOrders();


        $_response = $ComboStoreOrders->bulk_update_orders($body_arr);


        if ($_response) {
            $response['status'] = "success";
            $response['message'] = "Order updated.";
            $response['updated'] = isset($_response['updated']) ? (int) $_response['updated'] : null;
        } else {
            $response['status'] = "failed";
            $response['message'] = "There is an error.";
        }



        die(wp_json_encode($response));
    }








    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function update_purchase($request)
    {
        $token = $request->get_header('Authorization');


        if (!$token) {
            return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        }

        // Remove "Bearer " prefix if present
        $token = str_replace('Bearer ', '', $token);

        // Decode the token
        try {
            $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        } catch (Exception $e) {
            return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        }


        // Get user by ID
        // $user = get_user_by('id', $decoded_token->sub);



        $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        if (!$user_id) {
            return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        }

        /* Any valid token used to be enough to change any of these, a customer's
           too - and completing a purchase now moves stock. Only the roles the
           Purchases menu is open to may. */
        $requester = get_user_by('id', $user_id);

        if (!$requester || !array_intersect(['administrator', 'store_manager'], (array) $requester->roles)) {
            return new WP_Error('forbidden', 'You are not allowed to change purchases', array('status' => 403));
        }

        $body = $request->get_body();


        $body_arr = json_decode($body, true);




        $response = [];

        $gmt_offset = get_option('gmt_offset');
        $datetime = gmdate('Y-m-d H:i:s', strtotime('+' . $gmt_offset . ' hour'));
        $ComboStorePurchases = new ComboStorePurchases();


        $_response = $ComboStorePurchases->update_purchase($body_arr);


        if ($_response) {
            $response['status'] = "success";
            $response['message'] = "Purchase updated.";
        } else {
            $response['status'] = "failed";
            $response['message'] = "There is an error.";
        }



        die(wp_json_encode($response));
    }
    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function update_expense($request)
    {
        $token = $request->get_header('Authorization');


        if (!$token) {
            return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        }

        // Remove "Bearer " prefix if present
        $token = str_replace('Bearer ', '', $token);

        // Decode the token
        try {
            $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        } catch (Exception $e) {
            return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        }


        // Get user by ID
        // $user = get_user_by('id', $decoded_token->sub);



        $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        if (!$user_id) {
            return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        }

        /* Any valid token used to be enough to change any of these, a customer's
           too - and completing a purchase now moves stock. Only the roles the
           Expenses menu is open to may. */
        $requester = get_user_by('id', $user_id);

        if (!$requester || !array_intersect(['administrator', 'store_manager'], (array) $requester->roles)) {
            return new WP_Error('forbidden', 'You are not allowed to change expenses', array('status' => 403));
        }

        $body = $request->get_body();


        $body_arr = json_decode($body, true);

        $body_arr['created_by'] = $user_id;


        $response = [];

        $gmt_offset = get_option('gmt_offset');
        $datetime = gmdate('Y-m-d H:i:s', strtotime('+' . $gmt_offset . ' hour'));
        $ComboStoreExpenses = new ComboStoreExpenses();


        $_response = $ComboStoreExpenses->update_expense($body_arr);


        if ($_response) {
            $response['status'] = "success";
            $response['message'] = "Expense updated.";
        } else {
            $response['status'] = "failed";
            $response['message'] = "There is an error.";
        }



        die(wp_json_encode($response));
    }
    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function update_template_part($request)
    {
        $token = $request->get_header('Authorization');


        if (!$token) {
            return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        }

        // Remove "Bearer " prefix if present
        $token = str_replace('Bearer ', '', $token);

        // Decode the token
        try {
            $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        } catch (Exception $e) {
            return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        }


        // Get user by ID
        // $user = get_user_by('id', $decoded_token->sub);



        $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        if (!$user_id) {
            return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        }

        $body = $request->get_body();


        $body_arr = json_decode($body, true);

        $body_arr['created_by'] = $user_id;


        $response = [];

        $gmt_offset = get_option('gmt_offset');
        $datetime = gmdate('Y-m-d H:i:s', strtotime('+' . $gmt_offset . ' hour'));
        $ComboStoreTemplateParts = new ComboStoreTemplateParts();


        $_response = $ComboStoreTemplateParts->update_template_part($body_arr);


        if ($_response) {
            $response['status'] = "success";
            $response['message'] = "Template part updated.";
        } else {
            $response['status'] = "failed";
            $response['message'] = "There is an error.";
        }



        die(wp_json_encode($response));
    }









    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function update_order_items($request)
    {
        // $token = $request->get_header('Authorization');


        // if (!$token) {
        //     return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        // }

        // // Remove "Bearer " prefix if present
        // $token = str_replace('Bearer ', '', $token);

        // // Decode the token
        // try {
        //     $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        // } catch (Exception $e) {
        //     return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        // }


        // // Get user by ID
        // // $user = get_user_by('id', $decoded_token->sub);



        // $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        // if (!$user_id) {
        //     return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        // }

        $body = $request->get_body();


        $body_arr = json_decode($body, true);


        $user_id = 1;


        $response = [];

        $gmt_offset = get_option('gmt_offset');
        $datetime = gmdate('Y-m-d H:i:s', strtotime('+' . $gmt_offset . ' hour'));
        $ComboStoreOrders = new ComboStoreOrders();


        /*
            Staff only. This route checked nothing (its token check was
            commented out), so anyone could replace any order's items without
            signing in. Its callers - order create / edit and the quote screen -
            are dashboard screens that send the staff token.
        */
        $requester = $this->require_order_staff($request);
        if (is_wp_error($requester)) {
            return $requester;
        }

        $_response = $ComboStoreOrders->update_order_items($body_arr);


        if ($_response) {
            $response['status'] = "success";
            $response['message'] = "Order items updated.";
        } else {
            $response['status'] = "failed";
            $response['message'] = "There is an error.";
        }



        die(wp_json_encode($response));
    }









    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function update_delivery($request)
    {
        $token = $request->get_header('Authorization');


        if (!$token) {
            return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        }

        // Remove "Bearer " prefix if present
        $token = str_replace('Bearer ', '', $token);

        // Decode the token
        try {
            $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        } catch (Exception $e) {
            return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        }


        // Get user by ID
        // $user = get_user_by('id', $decoded_token->sub);



        $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        if (!$user_id) {
            return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        }

        $body = $request->get_body();
        $body_arr = json_decode($body, true);
        if (!is_array($body_arr)) $body_arr = [];

        /*
            Any signed-in user, a customer too, could rewrite any delivery: its
            status, courier, tracking and rider. Staff who work with orders may
            change any; a rider only a delivery assigned to them (as before,
            for anything that already saves this way); anyone else, nothing.
        */
        $requester = get_user_by('id', $user_id);
        $roles = $requester ? (array) $requester->roles : [];
        /* Also the status before the save, for cstore_delivery_status_changed below. */
        $current = (new ComboStoreDeliveries())->get_delivery(0, absint($body_arr['id'] ?? 0));
        if (!array_intersect(['administrator', 'store_manager', 'support_agent'], $roles)) {
            $own = in_array('rider', $roles, true) && is_array($current) && absint($current['rider_id'] ?? 0) === absint($user_id);
            if (!$own) {
                return new WP_Error('forbidden', 'You cannot change this delivery', array('status' => 403));
            }
        }

        // $user_id = 1;
        $response = [];
        $gmt_offset = get_option('gmt_offset');
        $datetime = gmdate('Y-m-d H:i:s', strtotime('+' . $gmt_offset . ' hour'));
        $ComboStoreDeliveries = new ComboStoreDeliveries();
        $_response = $ComboStoreDeliveries->update_delivery($body_arr);

        /*
            The same event update_delivery_status fires, so a status changed
            from the order's Delivery tab is noted too. Only for a real change
            to a status: this save writes every column, and an empty status
            here means the body did not carry one.
        */
        $old_status = is_array($current) ? (string) ($current['status'] ?? '') : '';
        $new_status = sanitize_text_field($body_arr['status'] ?? '');
        if ($_response && is_array($current) && !empty($current['id']) && $new_status !== '' && $new_status !== $old_status) {
            do_action('cstore_delivery_status_changed', absint($current['id']), $new_status, $old_status, (int) $user_id);
        }

        if ($_response) {
            $response['status'] = "success";
            $response['message'] = "Delivery updated.";
        } else {
            $response['status'] = "failed";
            $response['message'] = "There is an error.";
        }



        die(wp_json_encode($response));
    }


    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    /**
     * Change a delivery's status, and nothing else.
     *
     * update_delivery writes every column it is given, and blanks the ones it
     * is not, so a status change through it needs the whole delivery. This
     * changes the status alone. Staff may set any known status; a rider only
     * the statuses of their own round, on a delivery assigned to them.
     *
     * Body: { id, status }. Answers { status, message, delivery }.
     */
    public function update_delivery_status($request)
    {
        $token = $request->get_header('Authorization');
        if (!$token) {
            return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        }
        try {
            $decoded_token = JWT::decode(str_replace('Bearer ', '', $token), new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        } catch (Exception $e) {
            return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        }
        $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;
        $user = $user_id ? get_user_by('id', $user_id) : null;
        if (!$user) {
            return new WP_Error('invalid_token', 'User not found', array('status' => 401));
        }
        $roles = (array) $user->roles;

        $body = json_decode($request->get_body(), true);
        if (!is_array($body)) $body = [];
        $id     = absint($body['id'] ?? 0);
        $status = sanitize_key($body['status'] ?? '');

        $staff_statuses = [
            'pending',
            'started',
            'in_review',
            'hold',
            'paused',
            'resumed',
            'in_transit',
            'delivered',
            'partial_delivered',
            'delivered_approval_pending',
            'partial_delivered_approval_pending',
            'cancelled_approval_pending',
            'returned',
            'cancelled',
        ];
        /* Keep in step with RIDER_DELIVERY_STATUSES in the dashboard's deliveryUi.js. */
        $rider_statuses = ['started', 'in_transit', 'hold', 'delivered', 'partial_delivered', 'returned'];

        $Deliveries = new ComboStoreDeliveries();
        $delivery = $id ? $Deliveries->get_delivery(0, $id) : null;
        if (!is_array($delivery) || empty($delivery['id'])) {
            return new WP_Error('not_found', 'Delivery not found', array('status' => 404));
        }

        $is_staff = (bool) array_intersect(['administrator', 'store_manager', 'support_agent'], $roles);
        $is_rider = in_array('rider', $roles, true) && absint($delivery['rider_id'] ?? 0) === absint($user_id);

        if (!$is_staff && !$is_rider) {
            return new WP_Error('forbidden', 'You cannot change this delivery', array('status' => 403));
        }

        $allowed = $is_staff ? $staff_statuses : $rider_statuses;
        if (!in_array($status, $allowed, true)) {
            return new WP_Error('invalid_status', 'That status cannot be set here.', array('status' => 400));
        }

        global $wpdb;
        $updated = $wpdb->update($wpdb->prefix . 'cstore_deliveries', ['status' => $status], ['id' => $id], ['%s'], ['%d']);
        if ($updated === false) {
            return new WP_Error('db_error', 'The status could not be saved.', array('status' => 500));
        }

        /* For anything that follows delivery progress. */
        do_action('cstore_delivery_status_changed', $id, $status, $delivery['status'] ?? '', (int) $user_id);

        $delivery['status'] = $status;
        return rest_ensure_response([
            'status'   => 'success',
            'message'  => 'Delivery status updated.',
            'delivery' => $delivery,
        ]);
    }

    public function delete_subscriptions($request)
    {


        $token = $request->get_header('Authorization');


        if (!$token) {
            return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        }

        // Remove "Bearer " prefix if present
        $token = str_replace('Bearer ', '', $token);

        // Decode the token
        try {
            $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        } catch (Exception $e) {
            return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        }


        // Get user by ID
        // $user = get_user_by('id', $decoded_token->sub);



        $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        if (!$user_id) {
            return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        }


        $body = $request->get_body();
        $body_arr = json_decode($body, true);
        $id = isset($body_arr['id']) ? $body_arr['id'] : '';


        // $user_id = 1;


        $response = [];

        $gmt_offset = get_option('gmt_offset');
        $datetime = gmdate('Y-m-d H:i:s', strtotime('+' . $gmt_offset . ' hour'));
        $ComboStoreSubscriptions = new ComboStoreSubscriptions();
        // $has_purchased = $ComboStoreOrders->has_purchased($prams);


        // if ($has_purchased) {
        //     $response['status'] = "exist";
        //     $response['message'] = "Already Purchased";
        // } else {

        // }

        $_response = $ComboStoreSubscriptions->delete_subscription($id);


        if ($_response['status']) {
            $response['status'] = "success";
            $response['message'] = "Subscription deleted.";
        } else {
            $response['status'] = "failed";
            $response['message'] = "There is an error.";
        }



        die(wp_json_encode($response));
    }
    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function delete_activities($request)
    {
        /* Any signed-in user, a customer too, could clear the log. */
        if (!$this->activity_staff($request)) {
            return new WP_Error('forbidden', 'You cannot delete activity.', array('status' => 403));
        }

        $ids = isset($request['ids']) ? array_values(array_filter(array_map('absint', (array) $request['ids']))) : [];

        if (!$ids) {
            die(wp_json_encode(['status' => 'failed', 'message' => 'Nothing selected.']));
        }

        global $wpdb;
        $table = $wpdb->prefix . 'cstore_activities';
        $placeholders = implode(',', array_fill(0, count($ids), '%d'));
        $deleted = $wpdb->query($wpdb->prepare("DELETE FROM $table WHERE id IN ($placeholders)", $ids));

        if ($deleted === false) {
            die(wp_json_encode(['status' => 'failed', 'message' => 'There is an error.']));
        }

        die(wp_json_encode([
            'status'  => 'success',
            'deleted' => (int) $deleted,
            'message' => sprintf('%d %s deleted.', (int) $deleted, $deleted == 1 ? 'entry' : 'entries'),
        ]));
    }




    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function delete_subscriptions_to_call($request)
    {


        $token = $request->get_header('Authorization');


        if (!$token) {
            return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        }

        // Remove "Bearer " prefix if present
        $token = str_replace('Bearer ', '', $token);

        // Decode the token
        try {
            $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        } catch (Exception $e) {
            return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        }


        // Get user by ID
        // $user = get_user_by('id', $decoded_token->sub);



        $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        if (!$user_id) {
            return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        }


        $body = $request->get_body();
        $body_arr = json_decode($body, true);
        $ids = isset($body_arr['ids']) ? $body_arr['ids'] : [];


        $response = [];



        $ComboStoreSubscriptionsToCall = new ComboStoreSubscriptionsToCall();
        // $has_purchased = $ComboStoreOrders->has_purchased($prams);


        // if ($has_purchased) {
        //     $response['status'] = "exist";
        //     $response['message'] = "Already Purchased";
        // } else {

        // }

        foreach ($ids as $id) {
            $_response = $ComboStoreSubscriptionsToCall->delete_subscription($id, $user_id);
        }




        if ($_response['status']) {
            $response['status'] = "success";
            $response['message'] = "Subscription deleted.";
        } else {
            $response['status'] = "failed";
            $response['message'] = "There is an error.";
        }



        die(wp_json_encode($response));
    }

    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function get_subscription($request)
    {
        $token = $request->get_header('Authorization');


        if (!$token) {
            return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        }

        // Remove "Bearer " prefix if present
        $token = str_replace('Bearer ', '', $token);

        // Decode the token
        try {
            $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        } catch (Exception $e) {
            return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        }


        // Get user by ID
        // $user = get_user_by('id', $decoded_token->sub);



        $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        if (!$user_id) {
            return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        }


        $body = $request->get_body();
        $body_arr = json_decode($body, true);
        $id = isset($body_arr['id']) ? $body_arr['id'] : '';
        $by = isset($body_arr['by']) ? $body_arr['by'] : 'id';

        $response = [];



        $ComboStoreSubscriptions = new ComboStoreSubscriptions();


        $response = $ComboStoreSubscriptions->get_subscription($id, $by === 'order_id' ? 'order_id' : 'id');

        /* Staff see any subscription; anyone else only their own. Without
           this any signed-in customer could read any customer's record. */
        $viewer = get_user_by('id', $user_id);
        $viewerRoles = $viewer ? (array) $viewer->roles : [];
        $isStaff = in_array('administrator', $viewerRoles, true) || in_array('store_manager', $viewerRoles, true);
        $ownerId = isset($response['subscription']['userid']) ? absint($response['subscription']['userid']) : 0;

        if (!$isStaff && !empty($response['subscription']) && $ownerId !== absint($user_id)) {
            return new WP_Error('forbidden', 'You cannot view this subscription', array('status' => 403));
        }

        /* By order: an order can now hold several (one per subscribed product).
           `subscription` stays the first, for older callers. */
        if ($by === 'order_id') {
            $listing = $ComboStoreSubscriptions->get_order_subscriptions(absint($id));
            if (!$isStaff) {
                $listing['subscriptions'] = array_values(array_filter($listing['subscriptions'], function ($row) use ($user_id) {
                    return absint($row['userid']) === absint($user_id);
                }));
            }
            $response = array_merge($response, $listing);
        }

        die(wp_json_encode($response));
    }

    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function request_for_stock($request)
    {
        // $token = $request->get_header('Authorization');


        // if (!$token) {
        //     return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        // }

        // // Remove "Bearer " prefix if present
        // $token = str_replace('Bearer ', '', $token);

        // // Decode the token
        // try {
        //     $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        // } catch (Exception $e) {
        //     return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        // }


        // // Get user by ID
        // // $user = get_user_by('id', $decoded_token->sub);



        // $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        // if (!$user_id) {
        //     return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        // }


        $body = $request->get_body();
        $body_arr = json_decode($body, true);
        $id = isset($body_arr['id']) ? $body_arr['id'] : '';

        $response = [];



        $ComboStoreSubscriptions = new ComboStoreSubscriptions();


        $response = $ComboStoreSubscriptions->get_subscription($id);


        die(wp_json_encode($response));
    }


    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function start_delivery($request)
    {
        $token = $request->get_header('Authorization');


        if (!$token) {
            return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        }

        // Remove "Bearer " prefix if present
        $token = str_replace('Bearer ', '', $token);

        // Decode the token
        try {
            $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        } catch (Exception $e) {
            return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        }


        // Get user by ID
        // $user = get_user_by('id', $decoded_token->sub);



        $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        if (!$user_id) {
            return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        }

        $body = $request->get_body();
        $body_arr = json_decode($body, true);


        $user_id = 1;


        $response = [];

        $gmt_offset = get_option('gmt_offset');
        $datetime = gmdate('Y-m-d H:i:s', strtotime('+' . $gmt_offset . ' hour'));
        $ComboStoreDeliveries = new ComboStoreDeliveries();
        // $has_purchased = $ComboStoreDeliveries->has_purchased($prams);


        // if ($has_purchased) {
        //     $response['status'] = "exist";
        //     $response['message'] = "Already Purchased";
        // } else {

        // }

        $order_response = $ComboStoreDeliveries->create_delivery($body_arr);
        $delivery_id = isset($order_response['delivery_id']) ? $order_response['delivery_id'] : 0;


        if ($order_response['success']) {
            $response['status'] = "success";
            $response['delivery_id'] = $delivery_id;
            $response['message'] = "Delivery created.";
        } else {
            $response['status'] = "failed";
            $response['message'] = "There is an error.";
        }



        die(wp_json_encode($response));
    }

    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function start_subscription($request)
    {
        $token = $request->get_header('Authorization');


        if (!$token) {
            return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        }

        // Remove "Bearer " prefix if present
        $token = str_replace('Bearer ', '', $token);

        // Decode the token
        try {
            $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        } catch (Exception $e) {
            return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        }


        // Get user by ID
        // $user = get_user_by('id', $decoded_token->sub);



        $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        if (!$user_id) {
            return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        }

        $body = $request->get_body();
        $body_arr = json_decode($body, true);


        $user_id = 1;


        $response = [];

        $gmt_offset = get_option('gmt_offset');
        $datetime = gmdate('Y-m-d H:i:s', strtotime('+' . $gmt_offset . ' hour'));
        $ComboStoreSubscriptions = new ComboStoreSubscriptions();
        // $has_purchased = $ComboStoreDeliveries->has_purchased($prams);


        // if ($has_purchased) {
        //     $response['status'] = "exist";
        //     $response['message'] = "Already Purchased";
        // } else {

        // }

        $order_response = $ComboStoreSubscriptions->create_subscription($body_arr);
        $delivery_id = isset($order_response['delivery_id']) ? $order_response['delivery_id'] : 0;


        if ($order_response['success']) {
            $response['status'] = "success";
            $response['delivery_id'] = $delivery_id;
            $response['message'] = "Delivery created.";
        } else {
            $response['status'] = "failed";
            $response['message'] = "There is an error.";
        }



        die(wp_json_encode($response));
    }













    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function add_tracking($request)
    {
        $token = $request->get_header('Authorization');


        if (!$token) {
            return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        }

        // Remove "Bearer " prefix if present
        $token = str_replace('Bearer ', '', $token);

        // Decode the token
        try {
            $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        } catch (Exception $e) {
            return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        }


        // Get user by ID
        // $user = get_user_by('id', $decoded_token->sub);



        $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        if (!$user_id) {
            return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        }

        $body = $request->get_body();
        $body_arr = json_decode($body, true);


        $user_id = 1;


        $response = [];

        $gmt_offset = get_option('gmt_offset');
        $datetime = gmdate('Y-m-d H:i:s', strtotime('+' . $gmt_offset . ' hour'));
        $ComboStoreDeliveries = new ComboStoreDeliveries();
        // $has_purchased = $ComboStoreDeliveries->has_purchased($prams);


        // if ($has_purchased) {
        //     $response['status'] = "exist";
        //     $response['message'] = "Already Purchased";
        // } else {

        // }

        $tracking_response = $ComboStoreDeliveries->insert_tracking($body_arr);
        $tracking_id = isset($order_response['tracking_id']) ? $order_response['tracking_id'] : 0;


        if ($tracking_response['success']) {
            $response['status'] = "success";
            $response['tracking_id'] = $tracking_id;
            $response['message'] = "tracking created.";
        } else {
            $response['status'] = "failed";
            $response['message'] = "There is an error.";
        }



        die(wp_json_encode($response));
    }




    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function add_activity($request)
    {
        /*
            Storefront events (add to cart, ...). Open to guests. The user is
            taken from the sign-in token when there is one, never from the
            body: the body's userid let anyone log events as any customer.
        */
        $body_arr = json_decode($request->get_body(), true);
        if (!is_array($body_arr)) $body_arr = [];

        $body_arr['userid'] = $this->activity_request_user_id($request);
        unset($body_arr['token']);

        $ComboStoreActivitiy = new ComboStoreActivitiy();
        $_response = $ComboStoreActivitiy->create($body_arr);

        $response = [];
        if (isset($_response['success'])) {
            $response['status'] = "success";
            $response['id'] = $_response['id'] ?? 0;
            $response['message'] = "Activity recorded.";
        } else {
            $response['status'] = "failed";
            $response['message'] = $_response['message'] ?? "There is an error.";
        }

        die(wp_json_encode($response));
    }

    /** The signed-in user's id from the Bearer token, or 0 for a guest or a bad token. */
    private function activity_request_user_id($request)
    {
        $token = (string) $request->get_header('Authorization');
        /*
            Events sent as a page closes (time on page) come as a plain-text
            request without headers, so the browser can deliver them after
            the page is gone; their sign-in token is in the body.
        */
        if ($token === '') {
            $body = json_decode($request->get_body(), true);
            if (is_array($body) && is_string($body['token'] ?? null)) $token = $body['token'];
        }
        if ($token === '' || !defined('JWT_AUTH_SECRET_KEY')) return 0;

        try {
            $decoded = JWT::decode(str_replace('Bearer ', '', $token), new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        } catch (Exception $e) {
            return 0;
        }

        $user_id = absint($decoded->sub ?? $decoded->user_id ?? $decoded->data->user->id ?? 0);
        return ($user_id && get_userdata($user_id)) ? $user_id : 0;
    }

    /** Staff who may read and clear the activity log (the Stats section). */
    private function activity_staff($request)
    {
        return (bool) array_intersect(['administrator', 'store_manager'], $this->request_user_roles($request));
    }
    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function create_subscribe_to_call($request)
    {
        // $token = $request->get_header('Authorization');


        // if (!$token) {
        //     return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        // }

        // // Remove "Bearer " prefix if present
        // $token = str_replace('Bearer ', '', $token);

        // // Decode the token
        // try {
        //     $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        // } catch (Exception $e) {
        //     return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        // }


        // // Get user by ID
        // // $user = get_user_by('id', $decoded_token->sub);



        // $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        // if (!$user_id) {
        //     return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        // }

        $body = $request->get_body();
        $body_arr = json_decode($body, true);
        $product_id = isset($body_arr['product_id']) ? $body_arr['product_id'] : '';


        $user_id = 1;


        $response = [];

        $gmt_offset = get_option('gmt_offset');
        $datetime = gmdate('Y-m-d H:i:s', strtotime('+' . $gmt_offset . ' hour'));


        $has_prams = [];
        $has_prams['userid'] = $user_id;
        $has_prams['product_id'] = $product_id;


        $ComboStoreSubscriptionsToCall = new ComboStoreSubscriptionsToCall();
        $has_subscribed = $ComboStoreSubscriptionsToCall->has_subscribed($has_prams);


        if ($has_subscribed) {
            $response['status'] = "exist";
            $response['message'] = "Already subscribed";
            die(wp_json_encode($response));
        }

        $order_response = $ComboStoreSubscriptionsToCall->create($body_arr);
        $id = isset($order_response['id']) ? $order_response['id'] : 0;


        if ($order_response['success']) {
            $response['status'] = "success";
            $response['id'] = $id;
            $response['message'] = "Thank you for your subscription.";
        } else {
            $response['status'] = "failed";
            $response['message'] = "There is an error.";
        }



        die(wp_json_encode($response));
    }
    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function check_subscribe_to_call($request)
    {
        // $token = $request->get_header('Authorization');


        // if (!$token) {
        //     return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        // }

        // // Remove "Bearer " prefix if present
        // $token = str_replace('Bearer ', '', $token);

        // // Decode the token
        // try {
        //     $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        // } catch (Exception $e) {
        //     return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        // }


        // // Get user by ID
        // // $user = get_user_by('id', $decoded_token->sub);



        // $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        // if (!$user_id) {
        //     return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        // }

        $body = $request->get_body();
        $body_arr = json_decode($body, true);
        $product_id = isset($body_arr['product_id']) ? $body_arr['product_id'] : '';


        $user_id = 1;


        $response = [];

        $gmt_offset = get_option('gmt_offset');
        $datetime = gmdate('Y-m-d H:i:s', strtotime('+' . $gmt_offset . ' hour'));


        $has_prams = [];
        $has_prams['userid'] = $user_id;
        $has_prams['product_id'] = $product_id;


        $ComboStoreSubscriptionsToCall = new ComboStoreSubscriptionsToCall();
        $has_subscribed = $ComboStoreSubscriptionsToCall->has_subscribed($has_prams);


        if ($has_subscribed) {
            $response['subscribed'] = true;
        } else {


            $response['subscribed'] = false;
        }
        die(wp_json_encode($response));
    }






    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function post_view($request)
    {
        // $token = $request->get_header('Authorization');


        // if (!$token) {
        //     return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        // }

        // // Remove "Bearer " prefix if present
        // $token = str_replace('Bearer ', '', $token);

        // // Decode the token
        // try {
        //     $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        // } catch (Exception $e) {
        //     return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        // }


        // $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        // if (!$user_id) {
        //     return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        // }



        // $user = get_user_by('id', $user_id);

        // if (!$user) {
        //     return new WP_Error('user_not_found', 'User not found', array('status' => 404));
        // }

        // $userRoles = isset($user->roles) ? $user->roles : [];
        // $isAdmin = in_array('administrator', $userRoles) ? true : false;

        $response = [];

        $post_id     = isset($request['id']) ? absint($request['id']) : '';


        $prams = [];


        if (!empty($post_id)) {
            $prams['object_id'] = $post_id;
        }


        $ComboStoreViews = new ComboStoreViews();
        $response = $ComboStoreViews->add_view($prams);
        $ComboStoreViews->update_object_total_view($prams);


        // if (empty($action)) return;


        // $viewCount = (int) get_post_meta($post_id, 'viewCount', true);

        // $viewCount += 1;

        // $status =  update_post_meta($post_id, 'viewCount', $viewCount);

        // if ($status) {
        //     $response['success'] = true;
        // }
        // if (!$status) {
        //     $response['success'] = true;
        // }


        die(wp_json_encode($response));
    }

    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function get_order($request)
    {



        $token = $request->get_header('Authorization');


        if (!$token) {
            return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        }

        // Remove "Bearer " prefix if present
        $token = str_replace('Bearer ', '', $token);

        // Decode the token
        try {
            $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        } catch (Exception $e) {
            return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        }


        $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        if (!$user_id) {
            return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        }



        $user = get_user_by('id', $user_id);

        if (!$user) {
            return new WP_Error('user_not_found', 'User not found', array('status' => 404));
        }

        $userRoles = isset($user->roles) ? $user->roles : [];
        $isAdmin = in_array('administrator', $userRoles) ? true : false;
        $order_id     = isset($request['id']) ? absint($request['id']) : 0;


        global $wpdb;

        $prefix = $wpdb->prefix;

        $table_orders = $prefix . 'cstore_orders';
        $table_subscriptions = $prefix . 'cstore_subscriptions';
        $table_deliveries = $prefix . 'cstore_deliveries';
        //$table_licenses = $prefix . 'cstore_licenses';

        $response = [];




        $orderRow = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT * FROM $table_orders WHERE id = %d",
                $order_id
            ),
            ARRAY_A
        );

        /*
            Store staff and riders read any order, as before. Anyone else -
            a customer - only their own, and without the store's cost and
            profit. This returned any order to any signed-in user: names,
            phones, addresses and margins included.
        */
        $order_staff = !empty(array_intersect((array) $userRoles, ['administrator', 'store_manager', 'support_agent']));
        $order_full_access = $order_staff || in_array('rider', (array) $userRoles, true);

        if ($orderRow && !$order_full_access && absint($orderRow['userid']) !== absint($user->ID)) {
            return new WP_Error('forbidden', 'You cannot view this order', array('status' => 403));
        }

        $ComboStoreObjectMeta = new ComboStoreObjectMeta();

        $delivery_location = $ComboStoreObjectMeta->get_meta('orders', $order_id, "delivery_location");
        $advance_payment_note = $ComboStoreObjectMeta->get_meta('orders', $order_id, "advance_payment_note");
        $coupons = $ComboStoreObjectMeta->get_meta('orders', $order_id, "coupons");



        $orderRow['delivery_location'] = json_decode($delivery_location);
        $orderRow['advance_payment_note'] = $advance_payment_note;

        // $licenseRow = $wpdb->get_row(
        //     $wpdb->prepare(
        //         "SELECT * FROM $table_licenses WHERE order_id = %d",
        //         $order_id
        //     ),
        //     ARRAY_A
        // );


        $subscriptionRow = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT * FROM $table_subscriptions WHERE order_id = %d",
                $order_id
            ),
            ARRAY_A
        );

        $subscriptionRow = empty($subscriptionRow) ? [] : $subscriptionRow;



        $deliveryRow = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT * FROM $table_deliveries WHERE order_id = %d",
                $order_id
            ),
            ARRAY_A
        );

        $deliveryRow = empty($deliveryRow) ? [] : $deliveryRow;


        $line_items = [];

        $ComboStoreOrders = new ComboStoreOrders();


        $order_items = $ComboStoreOrders->get_order_items($order_id);

        foreach ($order_items as $order_item) {

            $product_id = isset($order_item->product_id) ? $order_item->product_id : 0;

            $product_title = get_the_title($product_id);

            if ($product_id) {
            }
            $post_thumbnail_url = get_the_post_thumbnail_url($product_id);

            $order_item->thumbnail = $post_thumbnail_url;
        }



        $response['line_items'] = $order_items;
        $response['order'] = $orderRow;
        $response['coupons'] = json_decode($coupons);
        $response['subscription'] = $subscriptionRow;
        $response['delivery'] = $deliveryRow;

        if (!$order_staff) {
            $ComboStoreOrdersPrivacy = new ComboStoreOrders();
            $response['order'] = $ComboStoreOrdersPrivacy->strip_private_order_fields($response['order']);
            $response = $ComboStoreOrdersPrivacy->strip_private_order_fields($response);
        }


        die(wp_json_encode($response));
    }
    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function get_shipping_zone($request)
    {



        $token = $request->get_header('Authorization');


        if (!$token) {
            return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        }

        // Remove "Bearer " prefix if present
        $token = str_replace('Bearer ', '', $token);

        // Decode the token
        try {
            $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        } catch (Exception $e) {
            return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        }


        $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        if (!$user_id) {
            return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        }



        $user = get_user_by('id', $user_id);

        if (!$user) {
            return new WP_Error('user_not_found', 'User not found', array('status' => 404));
        }

        $userRoles = isset($user->roles) ? $user->roles : [];
        $isAdmin = in_array('administrator', $userRoles) ? true : false;
        $id     = isset($request['id']) ? absint($request['id']) : 0;



        $response = [];

        $ComboStoreShipping = new ComboStoreShipping();

        $row = $ComboStoreShipping->get_shipping_zone($id);







        $response['zone'] = $row;


        die(wp_json_encode($response));
    }
    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function get_shipping_method($request)
    {



        $token = $request->get_header('Authorization');


        if (!$token) {
            return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        }

        // Remove "Bearer " prefix if present
        $token = str_replace('Bearer ', '', $token);

        // Decode the token
        try {
            $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        } catch (Exception $e) {
            return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        }


        $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        if (!$user_id) {
            return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        }



        $user = get_user_by('id', $user_id);

        if (!$user) {
            return new WP_Error('user_not_found', 'User not found', array('status' => 404));
        }

        $userRoles = isset($user->roles) ? $user->roles : [];
        $isAdmin = in_array('administrator', $userRoles) ? true : false;
        $id     = isset($request['id']) ? absint($request['id']) : 0;


        // global $wpdb;

        // $prefix = $wpdb->prefix;

        // $table_shipping_zones = $prefix . 'cstore_shipping_methods';

        $response = [];

        $ComboStoreShipping = new ComboStoreShipping();

        $orderRow = $ComboStoreShipping->get_shipping_method($id);


        // $orderRow = $wpdb->get_row(
        //     $wpdb->prepare(
        //         "SELECT * FROM $table_shipping_zones WHERE id = %d",
        //         $id
        //     ),
        //     ARRAY_A
        // );





        $response['method'] = $orderRow;


        die(wp_json_encode($response));
    }







    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function combo_store_connection($request)
    {


        $response = [];


        $response = array(
            'success'      => true,

        );



        die(wp_json_encode($response));
    }
    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function send_sms($request)
    {



        $token = $request->get_header('Authorization');


        if (!$token) {
            return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        }

        // Remove "Bearer " prefix if present
        $token = str_replace('Bearer ', '', $token);

        // Decode the token
        try {
            $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        } catch (Exception $e) {
            return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        }


        $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        if (!$user_id) {
            return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        }



        $user = get_user_by('id', $user_id);

        if (!$user) {
            return new WP_Error('user_not_found', 'User not found', array('status' => 404));
        }

        $userRoles = isset($user->roles) ? $user->roles : [];
        $isAdmin = in_array('administrator', $userRoles) ? true : false;
        $number     = isset($request['number']) ? sanitize_text_field($request['number']) : null;
        $message     = isset($request['message']) ? sanitize_text_field($request['message']) : null;




        $response = [];


        $api_key  = 'RISwX1DLM4jw5Ph90ATh';
        $senderid = '8809648908147';

        $url = add_query_arg(
            array(
                'api_key' => $api_key,
                'type'    => 'text',
                'number'  => $number,
                'senderid' => $senderid,
                'message' => $message,
            ),
            'https://bulksmsbd.net/api/smsapi'
        );

        $response = wp_remote_get($url, array(
            'timeout' => 30,
        ));

        if (is_wp_error($response)) {
            return array(
                'success' => false,
                'message' => $response->get_error_message(),
            );
        }

        $status_code = wp_remote_retrieve_response_code($response);
        $body        = wp_remote_retrieve_body($response);

        $response = array(
            'success'      => $status_code >= 200 && $status_code < 300,
            'status_code'  => $status_code,
            'response'     => $body,
        );



        die(wp_json_encode($response));
    }






    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function send_login_otp($request)
    {



        // $token = $request->get_header('Authorization');


        // if (!$token) {
        //     return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        // }

        // // Remove "Bearer " prefix if present
        // $token = str_replace('Bearer ', '', $token);

        // // Decode the token
        // try {
        //     $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        // } catch (Exception $e) {
        //     return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        // }


        // $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        // if (!$user_id) {
        //     return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        // }



        // $user = get_user_by('id', $user_id);

        // if (!$user) {
        //     return new WP_Error('user_not_found', 'User not found', array('status' => 404));
        // }

        // $userRoles = isset($user->roles) ? $user->roles : [];
        // $isAdmin = in_array('administrator', $userRoles) ? true : false;
        $phone     = isset($request['phone']) ? sanitize_text_field($request['phone']) : null;



        $response = [];


        $ComboStoreSMS = new ComboStoreSMS();
        $ComboStoreRegister = new ComboStoreRegister();
        $otp = $ComboStoreRegister->generate_otp($phone);


        $response['otp'] = $otp;

        //$response = $ComboStoreSMS->send_bulksmsbd_sms(['phone' => $phone, 'template' => 'send_login_otp', 'otp' => $otp]);




        die(wp_json_encode($response));
    }

    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function verify_login_otp($request)
    {



        // $token = $request->get_header('Authorization');


        // if (!$token) {
        //     return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        // }

        // // Remove "Bearer " prefix if present
        // $token = str_replace('Bearer ', '', $token);

        // // Decode the token
        // try {
        //     $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        // } catch (Exception $e) {
        //     return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        // }


        // $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        // if (!$user_id) {
        //     return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        // }



        // $user = get_user_by('id', $user_id);

        // if (!$user) {
        //     return new WP_Error('user_not_found', 'User not found', array('status' => 404));
        // }

        // $userRoles = isset($user->roles) ? $user->roles : [];
        // $isAdmin = in_array('administrator', $userRoles) ? true : false;
        $otp     = isset($request['otp']) ? sanitize_text_field($request['otp']) : null;
        $phone     = isset($request['phone']) ? sanitize_text_field($request['phone']) : null;



        $response = [];


        $ComboStoreSMS = new ComboStoreSMS();
        $ComboStoreRegister = new ComboStoreRegister();
        $response = $ComboStoreRegister->verify_otp($phone, $otp);



        //$response = $ComboStoreSMS->send_bulksmsbd_sms(['phone' => $phone, 'template' => 'send_login_otp', 'otp' => $otp]);




        die(wp_json_encode($response));
    }









    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function search_purchase_items($request)
    {



        $token = $request->get_header('Authorization');


        if (!$token) {
            return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        }

        // Remove "Bearer " prefix if present
        $token = str_replace('Bearer ', '', $token);

        // Decode the token
        try {
            $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        } catch (Exception $e) {
            return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        }


        $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        if (!$user_id) {
            return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        }



        $user = get_user_by('id', $user_id);

        if (!$user) {
            return new WP_Error('user_not_found', 'User not found', array('status' => 404));
        }

        $userRoles = isset($user->roles) ? $user->roles : [];
        $isAdmin = in_array('administrator', $userRoles) ? true : false;
        $keyword     = isset($request['keyword']) ? sanitize_text_field($request['keyword']) : 0;




        $response = [];





        $line_items = [];

        $ComboStorePurchases = new ComboStorePurchases();


        $order_items = $ComboStorePurchases->search_purchase_items($keyword);




        die(wp_json_encode($order_items));
    }










    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function search_expense_items($request)
    {



        $token = $request->get_header('Authorization');


        if (!$token) {
            return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        }

        // Remove "Bearer " prefix if present
        $token = str_replace('Bearer ', '', $token);

        // Decode the token
        try {
            $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        } catch (Exception $e) {
            return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        }


        $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        if (!$user_id) {
            return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        }



        $user = get_user_by('id', $user_id);

        if (!$user) {
            return new WP_Error('user_not_found', 'User not found', array('status' => 404));
        }

        $userRoles = isset($user->roles) ? $user->roles : [];
        $isAdmin = in_array('administrator', $userRoles) ? true : false;
        $keyword     = isset($request['keyword']) ? sanitize_text_field($request['keyword']) : 0;




        $response = [];





        $line_items = [];

        $ComboStoreExpenses = new ComboStoreExpenses();


        $order_items = $ComboStoreExpenses->search_expense_items($keyword);




        die(wp_json_encode($order_items));
    }







    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function get_purchase($request)
    {



        $token = $request->get_header('Authorization');


        if (!$token) {
            return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        }

        // Remove "Bearer " prefix if present
        $token = str_replace('Bearer ', '', $token);

        // Decode the token
        try {
            $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        } catch (Exception $e) {
            return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        }


        $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        if (!$user_id) {
            return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        }



        $user = get_user_by('id', $user_id);

        if (!$user) {
            return new WP_Error('user_not_found', 'User not found', array('status' => 404));
        }

        $userRoles = isset($user->roles) ? $user->roles : [];
        $isAdmin = in_array('administrator', $userRoles) ? true : false;
        $purchase_id     = isset($request['id']) ? absint($request['id']) : 0;


        $ComboStorePurchases = new ComboStorePurchases();
        $response = $ComboStorePurchases->get_purchase($purchase_id);

        /*
            Any signed-in user, a customer too, could read any purchase: what
            the store paid, and the supplier's details. Staff who manage
            purchases read any; anyone else only one they created, or - a
            supplier granted Purchases - one made from them.
        */
        if (!array_intersect(['administrator', 'store_manager'], (array) $userRoles)) {
            $row = is_array($response) ? $response : (array) $response;
            $row = isset($row['purchase']) ? (array) $row['purchase'] : $row;

            $is_creator  = absint($row['user_id'] ?? 0) === absint($user_id);
            $is_supplier = in_array('supplier', (array) $userRoles, true)
                && ComboStoreRolePermissions::granted('accounts', 'supplier')
                && absint($row['supplier_id'] ?? 0) === absint($user_id);

            if (!$is_creator && !$is_supplier) {
                return new WP_Error('forbidden', 'You cannot view this purchase', array('status' => 403));
            }

            /* The store's own notes are internal: a supplier sees the purchase, not them. */
            if (!$is_creator && isset($response['purchase']) && is_array($response['purchase'])) {
                unset($response['purchase']['note'], $response['purchase']['advance_payment_note']);
            }
        }

        die(wp_json_encode($response));
    }

    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function get_pages($request)
    {



        $token = $request->get_header('Authorization');


        if (!$token) {
            return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        }

        // Remove "Bearer " prefix if present
        $token = str_replace('Bearer ', '', $token);

        // Decode the token
        try {
            $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        } catch (Exception $e) {
            return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        }


        $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        if (!$user_id) {
            return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        }



        $user = get_user_by('id', $user_id);

        if (!$user) {
            return new WP_Error('user_not_found', 'User not found', array('status' => 404));
        }

        $userRoles = isset($user->roles) ? $user->roles : [];
        $isAdmin = in_array('administrator', $userRoles) ? true : false;
        $purchase_id     = isset($request['id']) ? absint($request['id']) : 0;

        $body = $request->get_body();
        $body_arr = json_decode($body, true);

        $ComboStorePages = new ComboStorePages();
        $response = $ComboStorePages->get_pages($body_arr);

        die(wp_json_encode($response));
    }
    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function create_page($request)
    {



        $token = $request->get_header('Authorization');


        if (!$token) {
            return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        }

        // Remove "Bearer " prefix if present
        $token = str_replace('Bearer ', '', $token);

        // Decode the token
        try {
            $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        } catch (Exception $e) {
            return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        }


        $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        if (!$user_id) {
            return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        }



        $user = get_user_by('id', $user_id);

        if (!$user) {
            return new WP_Error('user_not_found', 'User not found', array('status' => 404));
        }

        $userRoles = isset($user->roles) ? $user->roles : [];
        $isAdmin = in_array('administrator', $userRoles) ? true : false;

        $body = $request->get_body();
        $body_arr = json_decode($body, true);
        $ComboStorePages = new ComboStorePages();

        $response = $ComboStorePages->create_page($body_arr);

        die(wp_json_encode($response));
    }









    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function get_expense($request)
    {



        $token = $request->get_header('Authorization');


        if (!$token) {
            return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        }

        // Remove "Bearer " prefix if present
        $token = str_replace('Bearer ', '', $token);

        // Decode the token
        try {
            $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        } catch (Exception $e) {
            return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        }


        $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        if (!$user_id) {
            return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        }



        $user = get_user_by('id', $user_id);

        if (!$user) {
            return new WP_Error('user_not_found', 'User not found', array('status' => 404));
        }

        $userRoles = isset($user->roles) ? $user->roles : [];
        $isAdmin = in_array('administrator', $userRoles) ? true : false;
        $purchase_id     = isset($request['id']) ? absint($request['id']) : 0;


        $ComboStoreExpenses = new ComboStoreExpenses();
        $response = $ComboStoreExpenses->get_expense($purchase_id);

        die(wp_json_encode($response));
    }
    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function get_template_part($request)
    {


        // $token = $request->get_header('Authorization');


        // if (!$token) {
        //     return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        // }

        // // Remove "Bearer " prefix if present
        // $token = str_replace('Bearer ', '', $token);

        // // Decode the token
        // try {
        //     $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        // } catch (Exception $e) {
        //     return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        // }


        // $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        // if (!$user_id) {
        //     return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        // }



        // $user = get_user_by('id', $user_id);

        // if (!$user) {
        //     return new WP_Error('user_not_found', 'User not found', array('status' => 404));
        // }

        $body = $request->get_body();
        $body_arr = json_decode($body, true);


        $userRoles = isset($user->roles) ? $user->roles : [];
        $isAdmin = in_array('administrator', $userRoles) ? true : false;
        // $purchase_id     = isset($request['id']) ? absint($request['id']) : 0;


        $ComboStoreTemplateParts = new ComboStoreTemplateParts();
        $response = $ComboStoreTemplateParts->get_template_part($body_arr);

        die(wp_json_encode($response));
    }
    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function get_template($request)
    {


        // $token = $request->get_header('Authorization');


        // if (!$token) {
        //     return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        // }

        // // Remove "Bearer " prefix if present
        // $token = str_replace('Bearer ', '', $token);

        // // Decode the token
        // try {
        //     $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        // } catch (Exception $e) {
        //     return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        // }


        // $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        // if (!$user_id) {
        //     return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        // }



        // $user = get_user_by('id', $user_id);

        // if (!$user) {
        //     return new WP_Error('user_not_found', 'User not found', array('status' => 404));
        // }

        // $userRoles = isset($user->roles) ? $user->roles : [];
        // $isAdmin = in_array('administrator', $userRoles) ? true : false;
        $purchase_id     = isset($request['id']) ? absint($request['id']) : 0;


        $ComboStoreTemplateParts = new ComboStoreTemplateParts();
        $response = $ComboStoreTemplateParts->get_template($purchase_id);



        die(wp_json_encode($response));
    }
    /**
     * Save a site template's name, description, thumbnail, style and meta (its
     * fonts and colors, from the builder's Template Settings). Requires a JWT,
     * as update_template_part does.
     *
     * The meta ends up in a <style> on every storefront page, so its strings
     * lose anything that could end a CSS rule or the tag (the storefront cleans
     * each value again, in lib/templateTheme.js).
     *
     * @param WP_REST_Request $request
     */
    public function update_template($request)
    {
        $token = $request->get_header('Authorization');
        if (!$token) {
            return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        }
        $token = str_replace('Bearer ', '', $token);
        try {
            $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        } catch (Exception $e) {
            return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        }
        $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;
        if (!$user_id) {
            return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        }

        $body_arr = json_decode($request->get_body(), true);
        if (!is_array($body_arr) || empty($body_arr['id'])) {
            die(wp_json_encode(['success' => false, 'message' => 'Template id is required.']));
        }

        if (isset($body_arr['meta']) && is_array($body_arr['meta'])) {
            array_walk_recursive($body_arr['meta'], function (&$value) {
                if (is_string($value)) {
                    /* Not ';' - Google Fonts links use it between weights (wght@400;700). */
                    $value = trim(str_replace(['<', '>', '{', '}', '\\'], '', $value));
                }
            });
        }

        $ComboStoreTemplateParts = new ComboStoreTemplateParts();
        $response = $ComboStoreTemplateParts->update_template($body_arr);

        die(wp_json_encode($response));
    }
    /**
     * The active site template's settings: { id, meta }, meta being the
     * template's fonts, typography and colors from the builder's Template
     * Settings. Public and small, for the storefront's <head> on every page.
     *
     * @param WP_REST_Request $request
     */
    public function get_template_settings($request)
    {
        global $wpdb;
        $table = $wpdb->prefix . 'cstore_templates';
        $combo_store_settings = get_option('combo_store_settings', []);
        $template_id = isset($combo_store_settings['site_template']['template_id']) ? absint($combo_store_settings['site_template']['template_id']) : 0;

        $raw = $template_id ? $wpdb->get_var($wpdb->prepare("SELECT meta FROM $table WHERE id = %d", $template_id)) : '';
        $meta = $raw ? json_decode($raw, true) : [];

        die(wp_json_encode([
            'id'   => $template_id,
            'meta' => (object) (is_array($meta) ? $meta : []),
        ], JSON_UNESCAPED_UNICODE));
    }
    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function get_active_template($request)
    {


        // $token = $request->get_header('Authorization');


        // if (!$token) {
        //     return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        // }

        // // Remove "Bearer " prefix if present
        // $token = str_replace('Bearer ', '', $token);

        // // Decode the token
        // try {
        //     $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        // } catch (Exception $e) {
        //     return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        // }


        // $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        // if (!$user_id) {
        //     return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        // }



        // $user = get_user_by('id', $user_id);

        // if (!$user) {
        //     return new WP_Error('user_not_found', 'User not found', array('status' => 404));
        // }

        // $userRoles = isset($user->roles) ? $user->roles : [];
        // $isAdmin = in_array('administrator', $userRoles) ? true : false;


        $ComboStoreTemplateParts = new ComboStoreTemplateParts();
        $response = $ComboStoreTemplateParts->get_active_template();



        die(wp_json_encode($response));
    }
    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function get_page_template($request)
    {


        // $token = $request->get_header('Authorization');


        // if (!$token) {
        //     return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        // }

        // // Remove "Bearer " prefix if present
        // $token = str_replace('Bearer ', '', $token);

        // // Decode the token
        // try {
        //     $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        // } catch (Exception $e) {
        //     return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        // }


        // $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        // if (!$user_id) {
        //     return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        // }



        // $user = get_user_by('id', $user_id);

        // if (!$user) {
        //     return new WP_Error('user_not_found', 'User not found', array('status' => 404));
        // }

        // $userRoles = isset($user->roles) ? $user->roles : [];
        // $isAdmin = in_array('administrator', $userRoles) ? true : false;
        $body = $request->get_body();


        $body_arr = json_decode($body);

        $ComboStoreTemplateParts = new ComboStoreTemplateParts();
        $response = $ComboStoreTemplateParts->get_page_template($body_arr);



        die(wp_json_encode($response));
    }









    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    /**
     * Permission for server-to-server routes: the X-API-KEY header must be
     * the store's API token (settings apiKeys.apiToken), as get_settings_public
     * checks it.
     */
    public function api_key_permission($request)
    {
        $api_key = (string) $request->get_header('x-api-key');
        if ($api_key === '') {
            return new WP_Error('no_api_key', 'API key missing', ['status' => 401]);
        }
        $settings = get_option('combo_store_settings');
        $apiToken = (string) ($settings['apiKeys']['apiToken']['key'] ?? '');
        if ($apiToken === '' || !hash_equals($apiToken, $api_key)) {
            return new WP_Error('invalid_api_key', 'Invalid API key', ['status' => 403]);
        }
        return true;
    }

    /**
     * Record a payment a gateway has verified: the order becomes paid and
     * processing, with the gateway's transaction id. Only these fields
     * change. An order already paid is left alone (the callback and the
     * webhook race; the second one lands here).
     *
     * order_id, payment_method (a known gateway), transaction_id.
     */
    public function record_gateway_payment($request)
    {
        $order_id = isset($request['order_id']) ? absint($request['order_id']) : 0;
        $method = isset($request['payment_method']) ? sanitize_key($request['payment_method']) : '';
        $transaction_id = isset($request['transaction_id']) ? sanitize_text_field((string) $request['transaction_id']) : '';

        if (!in_array($method, ['stripe', 'paddle', 'eps', 'aamarpay', 'bkash', 'nagad', 'shurjopay', 'sslcommerz', 'paystation', 'uddoktapay', 'portwallet'], true)) {
            return new WP_Error('invalid_method', 'Unknown payment gateway', ['status' => 400]);
        }

        global $wpdb;
        $row = $order_id ? $wpdb->get_row($wpdb->prepare("SELECT id, payment_status FROM {$wpdb->prefix}cstore_orders WHERE id = %d", $order_id), ARRAY_A) : null;
        if (!$row) {
            return new WP_Error('not_found', 'Order not found', ['status' => 404]);
        }
        if (strtolower((string) $row['payment_status']) === 'paid') {
            return ['status' => 'success', 'already_paid' => true];
        }

        $ComboStoreOrders = new ComboStoreOrders();
        $result = $ComboStoreOrders->update_order([
            'id'             => $order_id,
            'status'         => 'processing',
            'payment_method' => $method,
            'payment_status' => 'paid',
            'transaction_id' => $transaction_id,
        ]);

        if (empty($result['success'])) {
            return ['status' => 'failed', 'message' => $result['message'] ?? 'The payment could not be recorded.'];
        }
        return ['status' => 'success'];
    }
    public function get_order_by_hash($request)
    {



        // $token = $request->get_header('Authorization');


        // if (!$token) {
        //     return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        // }

        // // Remove "Bearer " prefix if present
        // $token = str_replace('Bearer ', '', $token);

        // // Decode the token
        // try {
        //     $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        // } catch (Exception $e) {
        //     return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        // }


        // $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        // if (!$user_id) {
        //     return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        // }



        // $user = get_user_by('id', $user_id);

        // if (!$user) {
        //     return new WP_Error('user_not_found', 'User not found', array('status' => 404));
        // }

        // $userRoles = isset($user->roles) ? $user->roles : [];
        // $isAdmin = in_array('administrator', $userRoles) ? true : false;
        $order_hash     = isset($request['slug']) ? sanitize_text_field($request['slug']) : 0;


        global $wpdb;

        $prefix = $wpdb->prefix;

        $table_orders = $prefix . 'cstore_orders';
        $table_subscriptions = $prefix . 'cstore_subscriptions';
        $table_deliveries = $prefix . 'cstore_deliveries';
        //$table_licenses = $prefix . 'cstore_licenses';

        $response = [];


        $ComboStoreOrders = new ComboStoreOrders();

        $order_id = $ComboStoreOrders->get_order_id_by_hash($order_hash);



        $orderRow = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT * FROM $table_orders WHERE id = %d",
                $order_id
            ),
            ARRAY_A
        );

        $ComboStoreObjectMeta = new ComboStoreObjectMeta();


        $delivery_location = $ComboStoreObjectMeta->get_meta('orders', $order_id, "delivery_location");


        $orderRow['delivery_location'] = json_decode($delivery_location);

        // $licenseRow = $wpdb->get_row(
        //     $wpdb->prepare(
        //         "SELECT * FROM $table_licenses WHERE order_id = %d",
        //         $order_id
        //     ),
        //     ARRAY_A
        // );


        $subscriptionRow = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT * FROM $table_subscriptions WHERE order_id = %d",
                $order_id
            ),
            ARRAY_A
        );

        $subscriptionRow = empty($subscriptionRow) ? [] : $subscriptionRow;



        $deliveryRow = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT * FROM $table_deliveries WHERE order_id = %d",
                $order_id
            ),
            ARRAY_A
        );

        $deliveryRow = empty($deliveryRow) ? [] : $deliveryRow;


        $line_items = [];

        $ComboStoreOrders = new ComboStoreOrders();


        $order_items = $ComboStoreOrders->get_order_items($order_id);

        foreach ($order_items as $order_item) {

            $product_id = isset($order_item->product_id) ? $order_item->product_id : 0;

            $product_title = get_the_title($product_id);

            $order_item->title = $product_title;
        }



        $response['line_items'] = $order_items;
        $response['order'] = $orderRow;
        // $response['license'] = $licenseRow;
        $response['subscription'] = $subscriptionRow;
        $response['delivery'] = $deliveryRow;

        /* Whoever holds the thank-you link - often a guest - sees the order,
           never the store's cost and profit on it. */
        $ComboStoreOrdersPrivacy = new ComboStoreOrders();
        $response['order'] = $ComboStoreOrdersPrivacy->strip_private_order_fields($response['order']);
        $response = $ComboStoreOrdersPrivacy->strip_private_order_fields($response);


        die(wp_json_encode($response));
    }








    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function get_delivery($request)
    {



        $token = $request->get_header('Authorization');


        if (!$token) {
            return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        }

        // Remove "Bearer " prefix if present
        $token = str_replace('Bearer ', '', $token);

        // Decode the token
        try {
            $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        } catch (Exception $e) {
            return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        }


        $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        if (!$user_id) {
            return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        }



        $user = get_user_by('id', $user_id);

        if (!$user) {
            return new WP_Error('user_not_found', 'User not found', array('status' => 404));
        }

        $userRoles = isset($user->roles) ? $user->roles : [];
        $isAdmin = in_array('administrator', $userRoles) ? true : false;
        $id     = isset($request['id']) ? absint($request['id']) : 0;
        $order_id     = isset($request['order_id']) ? absint($request['order_id']) : 0;
        $delivery_id     = isset($request['delivery_id']) ? absint($request['delivery_id']) : 0;


        $response = [];

        $ComboStoreDeliveries = new ComboStoreDeliveries();

        $delivery = $ComboStoreDeliveries->get_delivery($order_id, $delivery_id);

        /*
            Any signed-in user could read any delivery: the customer, the
            rider, the courier and tracking. Staff who work with orders read
            any; a rider only one assigned to them; anyone else (a customer)
            only one on their own order.
        */
        if (is_array($delivery) && !empty($delivery['id'])) {
            $is_staff = (bool) array_intersect(['administrator', 'store_manager', 'support_agent'], (array) $userRoles);
            $is_rider = in_array('rider', (array) $userRoles, true) && absint($delivery['rider_id'] ?? 0) === absint($user_id);
            $is_owner = absint($delivery['customer_id'] ?? 0) === absint($user_id);

            if (!$is_staff && !$is_rider && !$is_owner) {
                return new WP_Error('forbidden', 'You cannot view this delivery', array('status' => 403));
            }
        }

        $response['delivery'] = ($delivery);


        die(wp_json_encode($response));
    }

    /**
     * Whether the request comes from someone who works with products: an
     * administrator, a store manager or a role that may view or edit them.
     */
    private function is_product_staff($request)
    {
        if (!$request->get_header('Authorization')) return false;

        $auth = $this->license_request_user($request);
        if (is_wp_error($auth)) return false;

        return $auth['is_staff']
            || $auth['user']->has_cap(ComboStoreRolePermissions::cap('view', 'products'))
            || $auth['user']->has_cap(ComboStoreRolePermissions::cap('edit', 'products'));
    }

    /**
     * Resolve the signed-in user for the license endpoints.
     *
     * @return array|WP_Error ['user' => WP_User, 'is_staff' => bool]
     */
    private function license_request_user($request)
    {
        $token = $request->get_header('Authorization');
        if (!$token) {
            return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        }
        $token = str_replace('Bearer ', '', $token);
        try {
            $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        } catch (Exception $e) {
            return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        }
        $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;
        $user = $user_id ? get_user_by('id', $user_id) : null;
        if (!$user) {
            return new WP_Error('invalid_token', 'User not found', array('status' => 401));
        }
        $roles = (array) $user->roles;

        return [
            'user'     => $user,
            'is_staff' => in_array('administrator', $roles, true) || in_array('store_manager', $roles, true),
        ];
    }


    /**
     * List licenses. Staff see every license; anyone else only their own.
     *
     * This used to build its SQL by pasting user_id, offset and order into the
     * query string, and returned the raw rows with JSON columns as strings.
     *
     * @param WP_REST_Request $request Post data.
     */
    public function get_licenses($request)
    {
        $auth = $this->license_request_user($request);
        if (is_wp_error($auth)) return $auth;

        $status = isset($request['status']) ? sanitize_key($request['status']) : '';

        $ComboStoreLicenses = new ComboStoreLicenses();

        $response = $ComboStoreLicenses->get_licenses([
            'isAdmin'      => $auth['is_staff'],
            'user_id'      => $auth['user']->ID,
            'paged'        => isset($request['paged']) ? max(1, absint($request['paged'])) : 1,
            'per_page'     => isset($request['per_page']) ? min(max(absint($request['per_page']), 1), 100) : 10,
            'order'        => isset($request['order']) ? $request['order'] : 'DESC',
            'status'       => in_array($status, ComboStoreLicenses::STATUSES, true) ? $status : '',
            'keyword'      => isset($request['keyword']) ? trim((string) $request['keyword']) : '',
            'product_id'   => isset($request['product_id']) ? $request['product_id'] : 0,
            'variation_id' => isset($request['variation_id']) ? $request['variation_id'] : 0,
            'order_id'     => isset($request['order_id']) ? $request['order_id'] : 0,
            'order_ids'    => isset($request['order_ids']) ? (array) $request['order_ids'] : [],
            'customer'     => isset($request['customer']) ? $request['customer'] : [],
            'expired'      => isset($request['expired']) ? $request['expired'] : null,
            'from_date'    => isset($request['from_date']) ? $request['from_date'] : '',
            'to_date'      => isset($request['to_date']) ? $request['to_date'] : '',
        ]);

        die(wp_json_encode($response));
    }


    /**
     * One license by `id` (or by `license_key`). Customers can only read their own.
     *
     * @param WP_REST_Request $request Post data.
     */
    public function get_license($request)
    {
        $auth = $this->license_request_user($request);
        if (is_wp_error($auth)) return $auth;

        $body_arr = json_decode($request->get_body(), true);
        $body_arr = is_array($body_arr) ? $body_arr : [];

        $ComboStoreLicenses = new ComboStoreLicenses();

        if (!empty($body_arr['license_key'])) {
            $license = $ComboStoreLicenses->get_license_by_key($body_arr['license_key']);
        } else {
            $license = $ComboStoreLicenses->get_license(isset($body_arr['id']) ? absint($body_arr['id']) : 0)['license'];
        }

        if ($license && !$auth['is_staff'] && (int) $license->userid !== (int) $auth['user']->ID) {
            return new WP_Error('forbidden', 'You cannot view this license', array('status' => 403));
        }

        $response = ['license' => $license];

        if ($license && $license->order_id) {
            global $wpdb;
            $table_orders = $wpdb->prefix . 'cstore_orders';
            $response['order'] = $wpdb->get_row($wpdb->prepare(
                "SELECT id, status, payment_status, payment_method, total_amount, billing_name, billing_email, billing_phone, created_at FROM $table_orders WHERE id = %d",
                $license->order_id
            ));
        }

        die(wp_json_encode($response));
    }


    /**
     * Issue a license by hand. Staff only.
     *
     * @param WP_REST_Request $request Post data.
     */
    public function create_license($request)
    {
        $auth = $this->license_request_user($request);
        if (is_wp_error($auth)) return $auth;
        if (!$auth['is_staff']) {
            return new WP_Error('forbidden', 'Only store staff can create licenses', array('status' => 403));
        }

        $body_arr = json_decode($request->get_body(), true);
        $body_arr = is_array($body_arr) ? $body_arr : [];

        if (isset($body_arr['status']) && !in_array($body_arr['status'], ComboStoreLicenses::STATUSES, true)) {
            unset($body_arr['status']);
        }

        if (empty($body_arr['userid']) && empty($body_arr['user_id']) && !empty($body_arr['user_email'])) {
            $owner = get_user_by('email', sanitize_email($body_arr['user_email']));
            if ($owner) $body_arr['userid'] = $owner->ID;
        }

        $ComboStoreLicenses = new ComboStoreLicenses();
        $_response = $ComboStoreLicenses->create_license($body_arr);

        $response = [];
        if (!empty($_response['success'])) {
            $response['status'] = "success";
            $response['message'] = "License created.";
            $response['id'] = $_response['id'];
            $response['license_key'] = $_response['license_key'];
        } else {
            $response['status'] = "failed";
            $response['message'] = !empty($_response['message']) ? $_response['message'] : "There is an error.";
        }

        die(wp_json_encode($response));
    }


    /**
     * Partial update of a license. Staff only.
     *
     * @param WP_REST_Request $request Post data.
     */
    public function update_license($request)
    {
        $auth = $this->license_request_user($request);
        if (is_wp_error($auth)) return $auth;
        if (!$auth['is_staff']) {
            return new WP_Error('forbidden', 'Only store staff can update licenses', array('status' => 403));
        }

        $body_arr = json_decode($request->get_body(), true);
        $body_arr = is_array($body_arr) ? $body_arr : [];

        if (isset($body_arr['status']) && !in_array($body_arr['status'], ComboStoreLicenses::STATUSES, true)) {
            unset($body_arr['status']);
        }

        $ComboStoreLicenses = new ComboStoreLicenses();

        $response = [];
        if (empty($body_arr['id']) || empty($ComboStoreLicenses->get_license(absint($body_arr['id']))['license'])) {
            $response['status'] = "failed";
            $response['message'] = "License not found.";
        } elseif ($ComboStoreLicenses->update_license($body_arr)) {
            $response['status'] = "success";
            $response['message'] = "License updated.";
        } else {
            $response['status'] = "failed";
            $response['message'] = "There is an error. The license key may already be in use.";
        }

        die(wp_json_encode($response));
    }


    /**
     * Delete one license (`id`) or several (`ids`), with their meta. Staff only.
     *
     * @param WP_REST_Request $request Post data.
     */
    public function delete_licenses($request)
    {
        $auth = $this->license_request_user($request);
        if (is_wp_error($auth)) return $auth;
        if (!$auth['is_staff']) {
            return new WP_Error('forbidden', 'Only store staff can delete licenses', array('status' => 403));
        }

        $body_arr = json_decode($request->get_body(), true);
        $body_arr = is_array($body_arr) ? $body_arr : [];

        $ids = isset($body_arr['ids']) ? (array) $body_arr['ids'] : (isset($body_arr['id']) ? [$body_arr['id']] : []);
        $ids = array_filter(array_map('absint', $ids));

        $ComboStoreLicenses = new ComboStoreLicenses();

        $deleted = [];
        foreach ($ids as $id) {
            if ($ComboStoreLicenses->delete_license($id)) $deleted[] = $id;
        }

        $response = [];
        $response['status'] = !empty($deleted) ? "success" : "failed";
        $response['message'] = !empty($deleted) ? count($deleted) . " license(s) deleted." : "There is an error.";
        $response['deleted'] = $deleted;
        $response['failed'] = array_values(array_diff($ids, $deleted));

        die(wp_json_encode($response));
    }
    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function valilast_dateken($request)
    {

        $token = $request->get_header('Authorization');


        if (!$token) {
            return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        }

        // Remove "Bearer " prefix if present
        $token = str_replace('Bearer ', '', $token);

        // Decode the token
        try {
            $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        } catch (Exception $e) {
            return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        }


        // Get user by ID
        // $user = get_user_by('id', $decoded_token->sub);



        $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        if (!$user_id) {
            return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        }



        $user = get_user_by('id', $user_id);

        if (!$user) {
            return new WP_Error('user_not_found', 'User not found', array('status' => 404));
        }        // Return user details
        return rest_ensure_response(array(
            'success' => true,
            'user'    => array(
                'id'    => $user->ID,
                'email' => $user->user_email,
                'name'  => $user->display_name,
                // 'total_credit'  => $total_credit,
                // 'credit_used_cron'  => $total_credit_used,
                // 'credit_used_api'  => $total_credit_used,
                // 'credit_used'  => $total_credit_used,
                'avatar'  => get_avatar_url($user->user_email),
            ),
        ));
    }
    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function get_user($request)
    {

        $token = $request->get_header('Authorization');


        if (!$token) {
            return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        }

        // Remove "Bearer " prefix if present
        $token = str_replace('Bearer ', '', $token);

        // Decode the token
        try {
            $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        } catch (Exception $e) {
            return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        }


        // Get user by ID
        // $user = get_user_by('id', $decoded_token->sub);



        $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        if (!$user_id) {
            return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        }



        $user = get_user_by('id', $user_id);

        if (!$user) {
            return new WP_Error('user_not_found', 'User not found', array('status' => 404));
        }

        $first_name              = get_user_meta($user_id,  "first_name", true);
        $last_name              = get_user_meta($user_id,  "last_name", true);
        $email              = isset($userData->user_email) ? $userData->user_email : '';
        $phone              = get_user_meta($user_id,  "phone", true);
        $billing_address1              = get_user_meta($user_id,  "billing_address1", true);
        $billing_address2              = get_user_meta($user_id,  "billing_address2", true);
        $zip_code              = get_user_meta($user_id,  "zip_code", true);
        $country              = get_user_meta($user_id,  "country", true);
        $city              = get_user_meta($user_id,  "city", true);
        $delivery_location              = get_user_meta($user_id,  "delivery_location", true);
        $addresses              = get_user_meta($user_id,  "addresses", true);
        $phones              = get_user_meta($user_id,  "phones", true);
        $kids              = get_user_meta($user_id,  "kids", true);

        /*
            Orders this customer has actually placed, for cart rules such as
            "first order" (Discount Rules' "Customer's past orders"). Orders
            that never went through - abandoned checkouts, drafts, failed,
            cancelled, refunded or trashed - do not count.
        */
        global $wpdb;
        $orders_count = (int) $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->prefix}cstore_orders WHERE userid = %d AND status NOT IN ('incomplete', 'draft', 'failed', 'canceled', 'cancelled', 'refunded', 'trash')",
            $user->ID
        ));



        // Return user details
        return rest_ensure_response(array(
            'success' => true,
            'user'    => array(
                'id'    => $user->ID,
                'email' => $user->user_email,
                'name'  => $user->display_name,
                //'total_credit'  => $total_credit,
                //'credit_used_api'  => $credit_used_api,
                //'total_credit_used'  => $total_credit_used,
                'avatar'  => get_avatar_url($user->user_email),
                'roles'  => $user->roles,
                'first_name'  => $first_name,
                'last_name'  => $last_name,
                'phone'  => $phone,
                'billing_address1'  => $billing_address1,
                'billing_address2'  => $billing_address2,
                'zip_code'  => $zip_code,
                'country'  => $country,
                'city'  => $city,
                'delivery_location'  => $delivery_location,
                'addresses'  => $addresses,
                'phones'  => $phones,
                'kids'  => $kids,
                'orders_count'  => $orders_count,
                /*
                    Their own affiliate sign-up application (ComboStoreAffiliates
                    "Applications"), or null if they never applied. Shown as a
                    status notice in the customer's account and dashboard.
                    Only the status and dates - not who decided it.
                */
                'affiliate_application' => $this->own_affiliate_application($user->ID),
                /* Whether apply_for_affiliate would accept them now (shopper, store open, no application yet). */
                'affiliate_can_apply' => ComboStoreAffiliates::apply_refusal($user) === '',
                'affiliate_needs_approval' => ComboStoreAffiliates::signup_needs_approval(),
                /* After a rejection: when they may apply again (site time), '' once they may. */
                'affiliate_reapply_from' => ComboStoreAffiliates::reapply_from($user->ID),
                /* Their own rider sign-up application ({status, applied_at, decided_at, message} or null). */
                'rider_application' => ComboStoreRiderApplications::own_application($user->ID),
                /*
                    Whether apply_as_rider would accept them now (a shopper, Rider
                    sign-up open, no application waiting, any rejection's wait over),
                    and after a rejection the date they may apply again from.
                    rider_can_reapply is the same answer limited to rejected applicants.
                */
                'rider_can_apply' => ($rider_can_apply = ComboStoreRiderApplications::apply_refusal($user) === ''),
                'rider_can_reapply' => $rider_can_apply && get_user_meta($user->ID, ComboStoreRiderApplications::APPLICATION_META, true) === 'rejected',
                'rider_reapply_from' => ComboStoreRiderApplications::reapply_from($user->ID),

            ),
        ));
    }



    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function get_user_data($request)
    {

        $token = $request->get_header('Authorization');


        if (!$token) {
            return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        }

        // Remove "Bearer " prefix if present
        $token = str_replace('Bearer ', '', $token);

        // Decode the token
        try {
            $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        } catch (Exception $e) {
            return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        }


        // Get user by ID
        // $user = get_user_by('id', $decoded_token->sub);



        $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        if (!$user_id) {
            return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        }



        $user = get_user_by('id', $user_id);

        if (!$user) {
            return new WP_Error('user_not_found', 'User not found', array('status' => 404));
        }

        $first_name              = get_user_meta($user_id,  "first_name", true);
        $last_name              = get_user_meta($user_id,  "last_name", true);
        $email              = isset($userData->user_email) ? $userData->user_email : '';
        $phone              = get_user_meta($user_id,  "phone", true);
        $billing_address1              = get_user_meta($user_id,  "billing_address1", true);
        $billing_address2              = get_user_meta($user_id,  "billing_address2", true);
        $zip_code              = get_user_meta($user_id,  "zip_code", true);
        $country              = get_user_meta($user_id,  "country", true);
        $city              = get_user_meta($user_id,  "city", true);
        $delivery_location              = get_user_meta($user_id,  "delivery_location", true);


        // Return user details
        return rest_ensure_response(array(
            'success' => true,
            'user'    => array(
                'id'    => $user->ID,
                'email' => $user->user_email,
                'name'  => $user->display_name,
                //'total_credit'  => $total_credit,
                //'credit_used_api'  => $credit_used_api,
                //'total_credit_used'  => $total_credit_used,
                'avatar'  => get_avatar_url($user->user_email),
                'roles'  => $user->roles,
                'first_name'  => $first_name,
                'last_name'  => $last_name,
                'phone'  => $phone,
                'billing_address1'  => $billing_address1,
                'billing_address2'  => $billing_address2,
                'zip_code'  => $zip_code,
                'country'  => $country,
                'city'  => $city,
                'delivery_location'  => $delivery_location,

            ),
        ));
    }

    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function check_mobile_fraud($request)
    {


        $responses = [];

        $token = $request->get_header('Authorization');


        if (!$token) {
            return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        }

        // Remove "Bearer " prefix if present
        $token = str_replace('Bearer ', '', $token);

        // Decode the token
        try {
            $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        } catch (Exception $e) {
            return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        }


        // Get user by ID
        // $user = get_user_by('id', $decoded_token->sub);



        $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        if (!$user_id) {
            return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        }

        /*
            Staff only. It used to take any valid token, so a signed-in
            customer could spend the store's paid BD Courier quota and read
            any phone number's delivery history. Only the dashboard's order
            screens (Orders, Incomplete, Refunds, Shipping Zones) call it.
        */
        $user = $this->get_ticket_user($request);
        if (is_wp_error($user)) {
            return $user;
        }
        if (!$this->is_ticket_staff($user)) {
            return new WP_Error('forbidden', 'You are not allowed to run phone checks.', array('status' => 403));
        }

        $phone     = isset($request['phone']) ? sanitize_text_field($request['phone']) : '';


        if (empty($phone)) {
            $responses['errors'] = true;
            $responses['message'] = 'Phone number is required';
            die(wp_json_encode($responses));
        }



        $response = $this->mobile_fraud_report($phone, !empty($request['force']));

        $responses['errors'] = false;
        $responses['data'] = $response;
        die(wp_json_encode($responses));
    }

    /**
     * Look a phone up for staff and keep the answer on the customer (user meta,
     * one key per number). Without $fresh the customer's saved check is used
     * when recent - the checkout's rule; with it the services are asked again,
     * skipping their caches.
     *
     * @return array { success: true, data, cached } or { success: false, message }
     */
    private function phone_fraud_check_and_save($phone, $user_id, $fresh = false)
    {
        $key = $this->phone_fraud_meta_key($phone);
        if ($key === '') {
            return ['success' => false, 'message' => 'There is no phone number to check.'];
        }

        if (!$fresh && $user_id) {
            $saved = get_user_meta($user_id, $key, true);
            $ttl = (int) apply_filters('cstore_phone_fraud_cache_ttl', DAY_IN_SECONDS);
            $age = is_array($saved) && !empty($saved['checked_at']) ? current_time('timestamp') - strtotime($saved['checked_at']) : null;
            if ($age !== null && $age >= 0 && $age < $ttl && isset($saved['total_parcel'])) {
                return ['success' => true, 'data' => $saved, 'cached' => true];
            }
        }

        /* Staff can wait longer than a shopper at checkout. */
        $report = $this->mobile_fraud_report($phone, $fresh, 10, 30);
        $data = $this->phone_fraud_summary($report, $phone);

        if (!$data) {
            /* Why nothing answered: the setup message, or each service's own error. */
            $decoded = json_decode((string) $report, true);
            $reasons = [];
            if (is_array($decoded)) {
                if (!empty($decoded['message']) && is_scalar($decoded['message'])) {
                    $reasons[] = (string) $decoded['message'];
                }
                if (!empty($decoded['fraudchecker_check']['message']) && empty($decoded['fraudchecker_check']['success'])) {
                    $reasons[] = (string) $decoded['fraudchecker_check']['message'];
                }
                foreach ((array) ($decoded['courier_checks'] ?? []) as $check) {
                    if (empty($check['success']) && !empty($check['message'])) {
                        $reasons[] = (string) $check['message'];
                    }
                }
            }

            return [
                'success' => false,
                'message' => $reasons ? implode(' ', array_unique($reasons)) : 'No fraud service had an answer for this number.',
            ];
        }

        if ($user_id) {
            update_user_meta($user_id, $key, $data);
        }

        return ['success' => true, 'data' => $data, 'cached' => false];
    }

    /**
     * The customers list's "Check & save": looks up one of a customer's phone
     * numbers and saves the answer on the customer (user meta). `phone` must
     * be a number on that account (phone, billing phone, saved phones, a
     * phone-number sign-up's email, or a number on one of their orders); it
     * defaults to the billing phone. Staff only.
     *
     * @return array { success, phone_fraud?, message? }
     */
    public function check_customer_phone_fraud($request)
    {
        $user = $this->get_ticket_user($request);
        if (is_wp_error($user)) {
            return $user;
        }
        if (!$this->is_ticket_staff($user)) {
            return new WP_Error('forbidden', 'You are not allowed to run phone checks.', array('status' => 403));
        }

        $customer = get_user_by('id', absint($request['user_id'] ?? 0));
        if (!$customer) {
            return new WP_Error('not_found', 'Customer not found.', array('status' => 404));
        }

        /* The account's own numbers, keyed by their last 10 digits. */
        $numbers = [];
        $add_number = function ($value) use (&$numbers) {
            $value = trim((string) $value);
            $key = $this->phone_fraud_meta_key($value);
            if ($key !== '' && !isset($numbers[$key])) {
                $numbers[$key] = $value;
            }
        };
        $add_number(get_user_meta($customer->ID, 'billing_phone', true));
        $add_number(get_user_meta($customer->ID, 'phone', true));
        foreach ((array) get_user_meta($customer->ID, 'phones', true) as $row) {
            $add_number(is_array($row) ? ($row['phone'] ?? '') : $row);
        }
        $local = strstr((string) $customer->user_email, '@', true);
        if ($local !== false && preg_match('/^\+?\d[\d\s-]{6,}$/', $local)) {
            $add_number($local);
        }
        /* And the numbers the customer ordered with. */
        global $wpdb;
        foreach (
            $wpdb->get_results($wpdb->prepare(
                "SELECT DISTINCT billing_phone, shipping_phone FROM {$wpdb->prefix}cstore_orders WHERE userid = %d LIMIT 50",
                $customer->ID
            )) as $row
        ) {
            $add_number($row->billing_phone);
            $add_number($row->shipping_phone);
        }

        $asked = trim((string) ($request['phone'] ?? ''));
        if ($asked !== '') {
            $asked_key = $this->phone_fraud_meta_key($asked);
            if ($asked_key === '' || !isset($numbers[$asked_key])) {
                return ['success' => false, 'message' => 'That number is not on this customer\'s account.'];
            }
            $phone = $numbers[$asked_key];
        } else {
            $phone = $numbers ? reset($numbers) : '';
        }

        if ($phone === '') {
            return ['success' => false, 'message' => 'This customer has no phone number to check.'];
        }

        $checked = $this->phone_fraud_check_and_save($phone, (int) $customer->ID, !empty($request['fresh']));
        if (empty($checked['success'])) {
            return $checked;
        }

        return ['success' => true, 'phone_fraud' => $checked['data'] + ['cached' => $checked['cached']]];
    }
    /**
     * The order page's "Check & save": looks up the order's billing phone and
     * saves the answer as the order's meta.phone_fraud and on its customer
     * (user meta, one key per phone number), as placing an order does.
     *
     * Without `fresh` the customer's saved check for the number is used when
     * it is recent, as at checkout; with `fresh` (Recheck) the services are
     * asked again, skipping their caches. Staff only.
     *
     * @return array { success, phone_fraud?, message? }
     */
    public function check_order_phone_fraud($request)
    {
        $user = $this->get_ticket_user($request);
        if (is_wp_error($user)) {
            return $user;
        }
        if (!$this->is_ticket_staff($user)) {
            return new WP_Error('forbidden', 'You are not allowed to run phone checks.', array('status' => 403));
        }

        global $wpdb;
        $order = $wpdb->get_row($wpdb->prepare(
            "SELECT id, userid, billing_phone, shipping_phone, meta FROM {$wpdb->prefix}cstore_orders WHERE id = %d",
            absint($request['order_id'] ?? 0)
        ));
        if (!$order) {
            return new WP_Error('not_found', 'Order not found.', array('status' => 404));
        }

        $phone = trim((string) ($order->billing_phone ?: $order->shipping_phone));
        $key = $this->phone_fraud_meta_key($phone);
        if ($key === '') {
            return ['success' => false, 'message' => 'This order has no phone number to check.'];
        }

        $checked = $this->phone_fraud_check_and_save($phone, absint($order->userid), !empty($request['fresh']));
        if (empty($checked['success'])) {
            return $checked;
        }

        $ComboStoreOrders = new ComboStoreOrders();
        $meta = $ComboStoreOrders->order_meta_array($order->meta);
        $meta['phone_fraud'] = $checked['data'] + ['cached' => $checked['cached']];
        $wpdb->update("{$wpdb->prefix}cstore_orders", ['meta' => wp_json_encode($meta)], ['id' => (int) $order->id], ['%s'], ['%d']);

        return ['success' => true, 'phone_fraud' => $meta['phone_fraud']];
    }

    /**
     * A phone's delivery history from the fraud service picked on the Fraud
     * Checker screen, filled in by the store's own courier accounts - the
     * JSON the dashboard's phone check popover reads (check_mobile_fraud).
     *
     * @param int|null $timeout Seconds per request (null: each service's default).
     * @param int|null $budget  Stop starting new courier lookups after this many seconds.
     * @return string JSON: { status, data: { id: row, summary?: row }, courier_checks?, ... }
     */
    private function mobile_fraud_report($phone, $force = false, $timeout = null, $budget = null)
    {
        $settings = get_option('combo_store_settings');


        $apiKeys = $settings['apiKeys'] ?? [];
        $api_key = $apiKeys['bdcourier']['key'] ?? '';

        /* The service picked on the Fraud Checker screen
           (fraudCheck.mobilefraudcheck.service). `steadfast` asks Steadfast
           alone; anything else keeps BD Courier first, with Steadfast filling
           in when BD Courier is not set up or has no Steadfast row. */
        $service = $settings['fraudCheck']['mobilefraudcheck']['service'] ?? '';


        /* BD Courier (all couriers in one paid call) when its key is set. It
           used to be called with an empty key too. */
        $response = '';
        $decoded = null;

        /* fraudchecker.link when picked: its per-courier rows plus a summary
           row, in the BD Courier shape the popover lists. On failure the
           Steadfast check below still fills in, and the reason is passed on. */
        if ($service === 'fraudchecker') {
            $fcl = new FraudCheckerLink();

            if ($fcl->available()) {
                $fc = $timeout ? $fcl->check($phone, $force, $timeout) : $fcl->check($phone, $force);

                if (!empty($fc['success'])) {
                    $rows = [];
                    foreach ($fc['couriers'] as $id => $row) {
                        $rows[$id] = $row + ['logo' => '', 'source' => 'fraudchecker'];
                    }
                    $rows['summary'] = [
                        'name'             => 'Summary',
                        'total_parcel'     => $fc['total_parcel'],
                        'success_parcel'   => $fc['success_parcel'],
                        'cancelled_parcel' => $fc['cancelled_parcel'],
                        'success_ratio'    => $fc['success_ratio'],
                        'source'           => 'fraudchecker',
                    ];
                    $decoded = ['status' => 'success', 'data' => $rows];
                } else {
                    $decoded = ['status' => 'error', 'data' => []];
                }

                $decoded['fraudchecker_check'] = [
                    'success' => !empty($fc['success']),
                    'message' => $fc['message'] ?? '',
                ];
                $response = wp_json_encode($decoded);
            }
        }

        if ($api_key && !in_array($service, ['steadfast', 'couriers', 'fraudchecker'], true)) {
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, "https://api.bdcourier.com/courier-check");
            curl_setopt($ch, CURLOPT_POST, 1);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode(["phone" => $phone]));
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                "Content-Type: application/json",
                "Authorization: Bearer $api_key"
            ]);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, $timeout ?: 30);
            $response = (string) curl_exec($ch);
            curl_close($ch);

            $decoded = json_decode($response, true);
        }

        /* The dashboard lists every entry of `data` as "name: success/total".
           Older BD Courier answers put the couriers under `courierData`. */
        $list_key = is_array($decoded) && isset($decoded['courierData']) && !isset($decoded['data']) ? 'courierData' : 'data';
        /* The store's own courier accounts (Steadfast, Pathao, RedX, Paperfly,
           Carry Bee; cached
           30 min each) fill in every courier the service above gave no row
           for - or are the whole answer for the `couriers` / `steadfast`
           services. Failures are passed on in `courier_checks`. */
        $only = $service === 'steadfast' ? ['steadfast'] : null;
        $missing = [];
        foreach (['steadfast', 'pathao', 'redx', 'paperfly', 'carrybee'] as $id) {
            $row = is_array($decoded) && isset($decoded[$list_key][$id]) ? $decoded[$list_key][$id] : null;
            if ((!$only || in_array($id, $only, true)) && (!is_array($row) || empty($row['total_parcel']))) {
                $missing[] = $id;
            }
        }

        $own = $missing ? $this->own_courier_fraud_checks($phone, $missing, $force, $timeout, $budget) : [];

        if ($own) {
            if (!is_array($decoded)) {
                $decoded = ['status' => 'success', $list_key => []];
            }
            if (!isset($decoded[$list_key]) || !is_array($decoded[$list_key])) {
                $decoded[$list_key] = [];
            }

            $decoded['courier_checks'] = [];

            foreach ($own as $id => $result) {
                if (!empty($result['success'])) {
                    $decoded[$list_key][$id] = [
                        'name'             => $result['name'],
                        'logo'             => '',
                        'total_parcel'     => $result['total_parcel'],
                        'success_parcel'   => $result['success_parcel'],
                        'cancelled_parcel' => $result['cancelled_parcel'],
                        'success_ratio'    => $result['success_ratio'],
                        'rating'           => $result['rating'] ?? null,
                        'fraud_reports'    => $result['fraud_reports'] ?? null,
                        'frauds'           => $result['frauds'] ?? [],
                        'source'           => $result['source'],
                    ];
                }

                $decoded['courier_checks'][$id] = [
                    'success' => !empty($result['success']),
                    'message' => $result['message'] ?? '',
                ];
            }

            $response = wp_json_encode($decoded);
        }

        if ($response === '') {
            $response = wp_json_encode([
                'status'  => 'error',
                'message' => 'No fraud checker is set up: add a BD Courier or Fraud Checker key, or a Steadfast / Pathao / RedX / Paperfly / Carry Bee login in Settings -> Couriers.',
            ]);
        }

        return $response;
    }

    /** User meta key holding one phone number's saved fraud data (last 10 digits). */
    private function phone_fraud_meta_key($phone)
    {
        $digits = $this->normalize_order_phone($phone);

        return $digits === '' ? '' : 'cstore_phone_fraud_' . $digits;
    }

    /**
     * The fraud report (mobile_fraud_report JSON) cut down to what an order
     * keeps: totals over all couriers plus one row per courier. Null when no
     * courier answered.
     */
    private function phone_fraud_summary($report, $phone)
    {
        $report = is_string($report) ? json_decode($report, true) : $report;
        if (!is_array($report)) {
            return null;
        }

        $rows = isset($report['data']) && is_array($report['data']) ? $report['data']
            : (isset($report['courierData']) && is_array($report['courierData']) ? $report['courierData'] : []);

        $num = function ($value) {
            return is_numeric($value) ? $value + 0 : null;
        };

        $couriers = [];
        foreach ($rows as $id => $row) {
            if ($id === 'summary' || !is_array($row)) {
                continue;
            }
            $couriers[sanitize_key((string) $id)] = [
                'name'             => sanitize_text_field((string) ($row['name'] ?? $id)),
                'total_parcel'     => $num($row['total_parcel'] ?? null),
                'success_parcel'   => $num($row['success_parcel'] ?? null),
                'cancelled_parcel' => $num($row['cancelled_parcel'] ?? null),
                'success_ratio'    => $num($row['success_ratio'] ?? null),
                'rating'           => !empty($row['rating']) ? sanitize_key((string) $row['rating']) : null,
            ];
        }

        /* The service's own summary row when it gave one (BD Courier, Fraud
           Checker), else the couriers added up. */
        $summary = isset($rows['summary']) && is_array($rows['summary']) && is_numeric($rows['summary']['total_parcel'] ?? null) ? $rows['summary'] : null;
        if ($summary) {
            $total = (int) $summary['total_parcel'];
            $success = (int) ($num($summary['success_parcel'] ?? null) ?? 0);
            $cancelled = (int) ($num($summary['cancelled_parcel'] ?? null) ?? max(0, $total - $success));
        } else {
            $total = $success = $cancelled = 0;
            $counted = false;
            foreach ($couriers as $row) {
                if ($row['total_parcel'] === null) {
                    continue;
                }
                $counted = true;
                $total += (int) $row['total_parcel'];
                $success += (int) ($row['success_parcel'] ?? 0);
                $cancelled += (int) ($row['cancelled_parcel'] ?? 0);
            }
            if (!$counted && !$couriers) {
                return null;
            }
        }

        return [
            'phone'            => sanitize_text_field((string) $phone),
            'total_parcel'     => $total,
            'success_parcel'   => $success,
            'cancelled_parcel' => $cancelled,
            'success_ratio'    => $total > 0 ? round($success / $total * 100, 1) : 0,
            'couriers'         => $couriers,
            'checked_at'       => current_time('mysql'),
        ];
    }

    /**
     * An order phone's fraud data: the copy saved in the customer's user meta
     * (one key per phone number) when it is recent, else a fresh lookup.
     * Null when nothing answered - nothing is saved then, so the next order
     * asks again.
     *
     * @return array|null ['data' => phone_fraud_summary shape, 'cached' => bool,
     *                    'user_id' => whose meta it came from (0 for a lookup)]
     */
    private function order_phone_fraud($phone, $user_id)
    {
        $key = $this->phone_fraud_meta_key($phone);
        if ($key === '') {
            return null;
        }

        /* Asked once per request: the score check and the order record share it. */
        if (array_key_exists($key, $this->phone_fraud_seen)) {
            return $this->phone_fraud_seen[$key];
        }

        /* How long a saved check is used before asking the services again. */
        $ttl = (int) apply_filters('cstore_phone_fraud_cache_ttl', DAY_IN_SECONDS);

        $user_id = absint($user_id);
        if ($user_id) {
            $saved = get_user_meta($user_id, $key, true);
            $age = is_array($saved) && !empty($saved['checked_at']) ? current_time('timestamp') - strtotime($saved['checked_at']) : null;

            if ($age !== null && $age >= 0 && $age < $ttl) {
                return $this->phone_fraud_seen[$key] = ['data' => $saved, 'cached' => true, 'user_id' => $user_id];
            }
        }

        /* Kept short: the customer is waiting on the order button. */
        $data = $this->phone_fraud_summary($this->mobile_fraud_report($phone, false, 6, 15), $phone);

        return $this->phone_fraud_seen[$key] = $data ? ['data' => $data, 'cached' => false, 'user_id' => 0] : null;
    }

    /** order_phone_fraud answers already made in this request, by meta key. */
    private $phone_fraud_seen = [];





    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function post_loved($request)
    {
        $token = $request->get_header('Authorization');


        if (!$token) {
            return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        }

        // Remove "Bearer " prefix if present
        $token = str_replace('Bearer ', '', $token);

        // Decode the token
        try {
            $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        } catch (Exception $e) {
            return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        }


        // Get user by ID
        // $user = get_user_by('id', $decoded_token->sub);



        $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        if (!$user_id) {
            return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        }


        $source     = isset($request['source']) ? sanitize_text_field($request['source']) : '';
        $object_id     = isset($request['object_id']) ? sanitize_text_field($request['object_id']) : '';



        $response = [];

        $gmt_offset = get_option('gmt_offset');
        $datetime = gmdate('Y-m-d H:i:s', strtotime('+' . $gmt_offset . ' hour'));

        $prams = [];

        if (!empty($user_id)) {
            $prams['userid'] = $user_id;
        }
        if (!empty($object_id)) {
            $prams['object_id'] = $object_id;
        }
        die(wp_json_encode($response));
    }



    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function get_user_profile($request)
    {


        $response = [];


        $token = $request->get_header('Authorization');



        if (!$token) {
            return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        }

        // Remove "Bearer " prefix if present
        $token = str_replace('Bearer ', '', $token);


        // Decode the token
        try {
            $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        } catch (Exception $e) {
            return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        }


        // Get user by ID
        // $user = get_user_by('id', $decoded_token->sub);



        $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        if (!$user_id) {
            return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        }




        if (empty($user_id)) {
            $response['errors'] = 'User id empty';
            die(wp_json_encode($response));
        }

        $userData = get_user_by('id', $user_id);


        $first_name              = get_user_meta($user_id,  "first_name", true);
        $last_name              = get_user_meta($user_id,  "last_name", true);
        $email              = isset($userData->user_email) ? $userData->user_email : '';
        $name              = isset($userData->display_name) ? $userData->display_name : '';
        $phone              = get_user_meta($user_id,  "phone", true);
        $billing_address1              = get_user_meta($user_id,  "billing_address1", true);
        $billing_address2              = get_user_meta($user_id,  "billing_address2", true);
        $zip_code              = get_user_meta($user_id,  "zip_code", true);
        $country              = get_user_meta($user_id,  "country", true);
        $city              = get_user_meta($user_id,  "city", true);
        $delivery_location              = get_user_meta($user_id,  "delivery_location", true);



        $response['name'] = $name;
        $response['first_name'] = $first_name;
        $response['last_name'] = $last_name;
        $response['email'] = $email;
        $response['phone'] = $phone;
        $response['billing_address1'] = $billing_address1;
        $response['billing_address2'] = $billing_address2;
        $response['zip_code'] = $zip_code;
        $response['country'] = $country;
        $response['city'] = $city;
        $response['delivery_location'] = $delivery_location;



        die(wp_json_encode($response));
    }

    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function get_user_by_id($request)
    {


        $response = [];


        $token = $request->get_header('Authorization');



        if (!$token) {
            return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        }

        // Remove "Bearer " prefix if present
        $token = str_replace('Bearer ', '', $token);


        // Decode the token
        try {
            $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        } catch (Exception $e) {
            return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        }


        // Get user by ID
        // $user = get_user_by('id', $decoded_token->sub);



        $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        if (!$user_id) {
            return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        }




        if (empty($user_id)) {
            $response['errors'] = 'User id empty';
            die(wp_json_encode($response));
        }

        $userData = get_user_by('id', $user_id);


        $first_name              = get_user_meta($user_id,  "first_name", true);
        $last_name              = get_user_meta($user_id,  "last_name", true);
        $email              = isset($userData->user_email) ? $userData->user_email : '';
        $name              = isset($userData->display_name) ? $userData->display_name : '';
        $phone              = get_user_meta($user_id,  "phone", true);
        $billing_address1              = get_user_meta($user_id,  "billing_address1", true);
        $billing_address2              = get_user_meta($user_id,  "billing_address2", true);
        $zip_code              = get_user_meta($user_id,  "zip_code", true);
        $country              = get_user_meta($user_id,  "country", true);
        $city              = get_user_meta($user_id,  "city", true);
        $delivery_location              = get_user_meta($user_id,  "delivery_location", true);



        $response['name'] = $name;
        $response['first_name'] = $first_name;
        $response['last_name'] = $last_name;
        $response['email'] = $email;
        $response['phone'] = $phone;
        $response['billing_address1'] = $billing_address1;
        $response['billing_address2'] = $billing_address2;
        $response['zip_code'] = $zip_code;
        $response['country'] = $country;
        $response['city'] = $city;
        $response['delivery_location'] = $delivery_location;



        die(wp_json_encode($response));
    }







    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function get_rider($request)
    {


        $response = [];


        $token = $request->get_header('Authorization');



        if (!$token) {
            return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        }

        // Remove "Bearer " prefix if present
        $token = str_replace('Bearer ', '', $token);


        // Decode the token
        try {
            $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        } catch (Exception $e) {
            return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        }


        // Get user by ID
        // $user = get_user_by('id', $decoded_token->sub);



        $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        if (!$user_id) {
            return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        }



        //$user_id     = isset($request['id']) ? sanitize_text_field($request['id']) : '';

        // if (empty($user_id)) {
        //     $response['errors'] = 'User id empty';
        //     die(wp_json_encode($response));
        // }

        // $userData = get_user_by('id', $user_id);


        $id     = isset($request['id']) ? sanitize_text_field($request['id']) : '';

        if (empty($id)) {
            $response['errors'] = 'User id empty';
            die(wp_json_encode($response));
        }

        $rider = get_user_by('id', $id);


        $first_name              = get_user_meta($id,  "first_name", true);
        $last_name              = get_user_meta($id,  "last_name", true);
        $phone              = get_user_meta($id,  "phone", true);

        $riderData = [];

        $riderData['id'] = $id;
        $riderData['avatar'] = get_avatar_url($rider->user_email);
        $riderData['name'] = isset($rider->display_name) ? $rider->display_name : "";
        $riderData['phone'] = $phone;
        // $riderData['phone'] = 01537034053;
        $riderData['email'] = isset($rider->user_email) ? $rider->user_email : "";

        $response['rider'] = $riderData;



        die(wp_json_encode($response));
    }
    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function get_customer($request)
    {


        $response = [];


        $token = $request->get_header('Authorization');



        if (!$token) {
            return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        }

        // Remove "Bearer " prefix if present
        $token = str_replace('Bearer ', '', $token);


        // Decode the token
        try {
            $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        } catch (Exception $e) {
            return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        }


        // Get user by ID
        // $user = get_user_by('id', $decoded_token->sub);



        $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        if (!$user_id) {
            return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        }



        //$user_id     = isset($request['id']) ? sanitize_text_field($request['id']) : '';

        // if (empty($user_id)) {
        //     $response['errors'] = 'User id empty';
        //     die(wp_json_encode($response));
        // }

        // $userData = get_user_by('id', $user_id);


        $id     = isset($request['id']) ? sanitize_text_field($request['id']) : '';

        /*
         * Staff look customers up by id from the dashboard. Anyone else gets
         * their own profile, whatever id they send: this used to return any
         * user's details to any logged-in user who asked for their id.
         */
        $requester = get_user_by('id', $user_id);
        if (!$requester || !$this->is_ticket_staff($requester)) {
            $id = $user_id;
        }

        if (empty($id)) {
            $response['errors'] = 'User id empty';
            die(wp_json_encode($response));
        }

        $rider = get_user_by('id', $id);

        if (!$rider) {
            $response['errors'] = 'User not found';
            die(wp_json_encode($response));
        }

        $first_name              = get_user_meta($id,  "first_name", true);
        $last_name              = get_user_meta($id,  "last_name", true);
        $email              = isset($rider->user_email) ? $rider->user_email : '';
        $phone              = get_user_meta($id,  "phone", true);
        $phones              = get_user_meta($id,  "phones", true);
        $billing_address1              = get_user_meta($id,  "billing_address1", true);
        $billing_address2              = get_user_meta($id,  "billing_address2", true);
        $zip_code              = get_user_meta($id,  "zip_code", true);
        $billing_country              = get_user_meta($id,  "billing_country", true);
        $billing_city              = get_user_meta($id,  "billing_city", true);
        $billing_name              = get_user_meta($id,  "billing_name", true);
        $billing_email              = get_user_meta($id,  "billing_email", true);
        $billing_phone              = get_user_meta($id,  "billing_phone", true);
        $delivery_location              = get_user_meta($id,  "delivery_location", true);
        $addresses              = get_user_meta($id,  "addresses", true);
        $phones              = get_user_meta($id,  "phones", true);
        $kids              = get_user_meta($id,  "kids", true);




        $response['customer'] = array(
            'id' => $rider->ID,
            'email' => $rider->user_email,
            'name'  => $rider->display_name,
            'avatar'  => get_avatar_url($rider->user_email),
            'roles'  => $rider->roles,
            'first_name'  => $first_name,
            'last_name'  => $last_name,
            'phone'  => $phone,
            'phones'  => $phones ? $phones : [],
            'addresses'  => $addresses ? $addresses : [],
            'kids'  => $kids ? $kids : [],
            'billing_address1'  => $billing_address1,
            'billing_address2'  => $billing_address2,
            'zip_code'  => $zip_code,
            'billing_phone'  => $billing_phone,
            'billing_name'  => $billing_name,
            'billing_email'  => $billing_email,
            'billing_city'  => $billing_city,
            'billing_country'  => $billing_country,
            'delivery_location'  => $delivery_location,

        );

        /*
            The saved phone fraud checks (one user meta per phone number,
            written when the customer places an order - order_phone_fraud),
            newest first. Store staff only, like the orders' meta.phone_fraud.
        */
        if ($requester && $this->is_ticket_staff($requester)) {
            $checks = [];
            foreach ((array) get_user_meta($id) as $key => $values) {
                if (strpos($key, 'cstore_phone_fraud_') !== 0) {
                    continue;
                }
                $check = maybe_unserialize($values[0] ?? '');
                if (is_array($check) && isset($check['total_parcel'])) {
                    $checks[] = $check;
                }
            }
            usort($checks, function ($x, $y) {
                return strcmp((string) ($y['checked_at'] ?? ''), (string) ($x['checked_at'] ?? ''));
            });
            $response['customer']['phone_fraud'] = $checks;
        }

        die(wp_json_encode($response));
    }








    /**
     * Change a password.
     *
     * The dashboard's and storefront's password boxes (CustomerProfile,
     * UserAccount) posted here for years, but nothing was registered at this
     * route, so every attempt was a 404 and no password ever changed.
     *
     *  - Your own password: the current one is required and checked.
     *  - Someone else's: administrators only, no current password needed,
     *    and never another administrator's.
     *
     * Answers 200 with { success } or { errors } (the boxes show either text);
     * a missing or bad login is a 401.
     *
     * @param WP_REST_Request $request id, old_password, new_password.
     */
    public function update_user_password($request)
    {
        $requester = $this->get_ticket_user($request);

        if (is_wp_error($requester)) {
            return $requester;
        }

        $target_id    = isset($request['id']) ? absint($request['id']) : 0;
        $old_password = isset($request['old_password']) ? (string) $request['old_password'] : '';
        $new_password = isset($request['new_password']) ? (string) $request['new_password'] : '';

        if (!$target_id) {
            $target_id = (int) $requester->ID;
        }

        $answer = function ($errors, $success = '') {
            die(wp_json_encode(['success' => $success, 'errors' => $errors]));
        };

        $target = get_user_by('id', $target_id);

        if (!$target) {
            $answer('User not found.');
        }

        /* Passwords are taken as typed: sanitising them would change them. */
        if (strlen($new_password) < 8) {
            $answer('The new password must be at least 8 characters.');
        }

        $is_self = (int) $target->ID === (int) $requester->ID;

        if ($is_self) {
            if ($old_password === '' || !wp_check_password($old_password, $target->user_pass, $target->ID)) {
                $answer('The current password is not correct.');
            }

            if (hash_equals($old_password, $new_password)) {
                $answer('The new password is the same as the current one.');
            }
        } else {
            if (!in_array('administrator', (array) $requester->roles, true)) {
                $answer("Only an administrator can set another person's password.");
            }

            if (in_array('administrator', (array) $target->roles, true)) {
                $answer("An administrator's password can only be changed by that administrator.");
            }
        }

        /* Also signs the account out of its WordPress sessions. */
        wp_set_password($new_password, $target->ID);

        $answer('', $is_self ? 'Your password was changed.' : 'The password was changed. Let them know their new password.');
    }

    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function update_user_profile($request)
    {
        $response = [];



        $token = $request->get_header('Authorization');



        if (!$token) {
            return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        }

        // Remove "Bearer " prefix if present
        $token = str_replace('Bearer ', '', $token);


        // Decode the token
        try {
            $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        } catch (Exception $e) {
            return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        }


        // Get user by ID
        // $user = get_user_by('id', $decoded_token->sub);



        $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;


        if (!$user_id) {
            return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        }

        $body = $request->get_body();
        $body_arr = json_decode($body, true);






        $id     = isset($body_arr['id']) ? sanitize_text_field($body_arr['id']) : '';
        $userData     = isset($body_arr['userData']) && is_array($body_arr['userData']) ? ($body_arr['userData']) : [];

        /*
         * Staff edit customers by id from the dashboard. Anyone else can only
         * save their own profile: this used to write to whatever id the
         * request named, so one customer could overwrite another's details.
         */
        $requester = get_user_by('id', $user_id);
        if (!$requester || !$this->is_ticket_staff($requester)) {
            $id = $user_id;
        }

        if (empty($id) || !get_user_by('id', $id)) {
            $response['error'] = true;
            $response['message'] = 'User not found';
            die(wp_json_encode($response));
        }

        /*
         * Only the fields the request actually carries are written. Every
         * field used to be saved, with a missing one stored as empty, so a
         * form that sent a few fields blanked all the rest - the storefront
         * profile page wiped shipping details, profession and the like on
         * every save. A field sent empty (or null) is still cleared.
         */
        $has = function ($key) use ($userData) {
            return array_key_exists($key, $userData);
        };

        $text_fields = array(
            'phone',
            'billing_name',
            'billing_address1',
            'billing_address2',
            'billing_phone',
            'billing_email',
            'billing_country',
            'billing_city',
            'shipping_name',
            'shipping_address1',
            'shipping_address2',
            'shipping_phone',
            'shipping_email',
            'shipping_country',
            'shipping_city',
            'zip_code',
            'customer_category',
            'income',
            'profession',
            'has_orderd',
        );

        /*
         * One account per phone number, as at sign-up (ComboStoreRegister
         * phone_taken): phone sign-in refuses a number two accounts share.
         * Checked before anything is written, and only when the number
         * actually changes, so accounts that already share one can still
         * save the rest of their profile.
         */
        if ($has('phone')) {
            $new_phone = trim(sanitize_text_field((string) $userData['phone']));
            $old_phone = (string) get_user_meta($id, 'phone', true);
            if (
                $new_phone !== ''
                && ComboStoreRegister::phone_key($new_phone) !== ComboStoreRegister::phone_key($old_phone)
                && ComboStoreRegister::phone_taken($new_phone, (int) $id)
            ) {
                die(wp_json_encode(array(
                    'error' => true,
                    'field' => 'phone',
                    'message' => 'This phone number is already used by another account.',
                )));
            }
        }

        $userdata = array('ID' => $id);

        if ($has('first_name')) {
            $userdata['first_name'] = sanitize_text_field((string) $userData['first_name']);
        }
        if ($has('last_name')) {
            $userdata['last_name'] = sanitize_text_field((string) $userData['last_name']);
        }
        if ($has('name') && trim((string) $userData['name']) !== '') {
            $userdata['display_name'] = sanitize_text_field((string) $userData['name']);
        }
        /* An empty email is never written: it is the account's login. */
        if ($has('email') && sanitize_email((string) $userData['email']) !== '') {
            $userdata['user_email'] = sanitize_email((string) $userData['email']);
        }

        $result = count($userdata) > 1 ? wp_update_user($userdata) : $id;

        if ($has('first_name')) {
            update_user_meta($id, 'first_name', $userdata['first_name']);
        }
        if ($has('last_name')) {
            update_user_meta($id, 'last_name', $userdata['last_name']);
        }

        foreach ($text_fields as $field) {
            if ($has($field)) {
                update_user_meta($id, $field, sanitize_text_field((string) $userData[$field]));
            }
        }

        if ($has('delivery_location')) {
            update_user_meta($id, 'delivery_location', $userData['delivery_location'] ? stripslashes_deep($userData['delivery_location']) : '');
        }

        if (isset($userData['phones']) && is_array($userData['phones'])) {
            update_user_meta($id, 'phones', $userData['phones']);
        }
        if (isset($userData['addresses']) && is_array($userData['addresses'])) {
            update_user_meta($id, 'addresses', $userData['addresses']);
        }
        if (isset($userData['kids']) && is_array($userData['kids'])) {
            update_user_meta($id, 'kids', $userData['kids']);
        }


        if (is_wp_error($result)) {

            $response['error'] = true;
            $response['message'] = $result->get_error_message();
        } else {








            $response['success'] = true;
        }
        die(wp_json_encode($response));
    }

    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function get_users($request)
    {



        $token = $request->get_header('Authorization');



        if (!$token) {
            return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        }

        // Remove "Bearer " prefix if present
        $token = str_replace('Bearer ', '', $token);


        // Decode the token
        try {
            $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        } catch (Exception $e) {
            return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        }


        // Get user by ID
        // $user = get_user_by('id', $decoded_token->sub);



        $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;


        if (!$user_id) {
            return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        }


        $role     = isset($request['role']) ? sanitize_text_field($request['role']) : 'any';

        /*
            Any valid token used to be enough to list every account, emails
            included. Staff may list any role; a rider may list riders (the
            delivery screen's rider picker); nobody else may list users.
        */
        $requester = get_user_by('id', $user_id);

        if (!$requester || !$this->is_ticket_staff($requester)) {
            $is_rider = $requester && in_array('rider', (array) $requester->roles, true);

            if (!$is_rider || $role !== 'rider') {
                return new WP_Error('forbidden', 'You are not allowed to list users', array('status' => 403));
            }
        }
        $search     = isset($request['search']) ? sanitize_text_field($request['search']) : "";
        $number     = isset($request['number']) ? sanitize_text_field($request['number']) : "";
        $orderby     = isset($request['orderby']) ? sanitize_text_field($request['orderby']) : "";
        $order     = isset($request['order']) ? sanitize_text_field($request['order']) : "";
        $paged      = isset($request['paged']) ? sanitize_text_field($request['paged']) : 1;
        $with_orders = !empty($request['with_orders']);

        $prevText = !empty($request['prevText']) ? $request['prevText'] : "";
        $nextText = !empty($request['nextText']) ? $request['nextText'] : "";
        $maxPageNum = !empty($request['maxPageNum']) ? $request['maxPageNum'] : 0;
        // $paged = 1;
        $query_args = [];


        if ($role) {
            $query_args['role'] = $role;
        }
        /* Name, phone, billing details, address, username or email: ComboStoreUserSearch. */
        if ($number) {
            $query_args['number'] = $number;
        }
        if ($paged) {
            $query_args['paged'] = $paged;
        }
        if ($orderby) {
            $query_args['orderby'] = $orderby;
        }
        if ($order) {
            $query_args['order'] = $order;
        }

        // $query_args['fields'] = array( 'display_name' );



        $posts = [];
        $responses = [];
        // $terms = get_users($query_args);

        $user_search = ComboStoreUserSearch::query($query_args, $search);
        $users = $user_search->get_results();

        if ($users) :
            $responses['noPosts'] = false;
            foreach ($users as  $user) :
                $user_data = new stdClass();
                $user_data->id = $user->ID;
                $user_data->user_login = $user->user_login;
                $user_data->user_nicename = $user->user_nicename;
                $user_data->user_email = $user->user_email;
                //$user_data->registered = $user->user_registered;
                //$user_data->user_status = $user->user_status;
                $user_data->description = $user->description;
                $user_data->display_name = $user->display_name;
                $user_data->name = $user->display_name;
                $user_data->first_name = $user->first_name;
                $user_data->last_name = $user->last_name;
                $user_data->roles = $user->roles;
                //$user_data->caps = $user->caps;
                $user_data->url = $user->user_url;
                $user_data->avatar = get_avatar_url($user->ID);

                $phone = get_user_meta($user->ID, 'phone', true);
                $phones = get_user_meta($user->ID, 'phones', true);
                $addresses = get_user_meta($user->ID, 'addresses', true);
                $billing_name = get_user_meta($user->ID, 'billing_name', true);
                $billing_phone = get_user_meta($user->ID, 'billing_phone', true);
                $billing_email = get_user_meta($user->ID, 'billing_email', true);
                $billing_city = get_user_meta($user->ID, 'billing_city', true);
                $billing_country = get_user_meta($user->ID, 'billing_country', true);

                $billing_address1 = get_user_meta($user->ID,  "billing_address1", true);
                $billing_address2 = get_user_meta($user->ID,  "billing_address2", true);

                $user_data->phone = $phone ? $phone : "";
                $user_data->billing_address1 = $billing_address1 ? $billing_address1 : '';
                $user_data->billing_address2 = $billing_address2 ? $billing_address2 : '';
                $user_data->addresses = $addresses ? $addresses : [];
                $user_data->phones = $phones ? $phones : [];
                $user_data->billing_email = $billing_email ? $billing_email : $user->user_email;
                $user_data->billing_phone = $billing_phone ? $billing_phone : $phone;
                $user_data->billing_name = $billing_name ? $billing_name : $user->display_name;
                $user_data->billing_city = $billing_city ? $billing_city : '';
                $user_data->billing_country = $billing_country ? $billing_country : '';

                if ($with_orders) {
                    $user_data->registered = $user->user_registered;
                }





                $posts[] = $user_data;
            endforeach;

            /* Only the Customers list asks for this, so the pickers do not pay for it. */
            if ($with_orders) {
                global $wpdb;

                $ids = array_map('intval', wp_list_pluck($posts, 'id'));
                $placeholders = implode(',', array_fill(0, count($ids), '%d'));

                $order_counts = $wpdb->get_results($wpdb->prepare(
                    "SELECT userid, COUNT(*) AS total_orders FROM {$wpdb->prefix}cstore_orders WHERE userid IN ($placeholders) GROUP BY userid",
                    $ids
                ), OBJECT_K);

                foreach ($posts as $post) {
                    $post->total_orders = isset($order_counts[$post->id]) ? (int) $order_counts[$post->id]->total_orders : 0;
                }

                /*
                    Each customer's saved phone fraud checks (one user meta per
                    phone number, written at checkout - order_phone_fraud),
                    newest first, in one query for the page. Store staff only.
                */
                if ($requester && $this->is_ticket_staff($requester)) {
                    $fraud_rows = $wpdb->get_results($wpdb->prepare(
                        "SELECT user_id, meta_value FROM {$wpdb->usermeta} WHERE user_id IN ($placeholders) AND meta_key LIKE %s",
                        array_merge($ids, [$wpdb->esc_like('cstore_phone_fraud_') . '%'])
                    ));

                    $fraud_by_user = [];
                    foreach ($fraud_rows as $row) {
                        $check = maybe_unserialize($row->meta_value);
                        if (is_array($check) && isset($check['total_parcel'])) {
                            $fraud_by_user[(int) $row->user_id][] = $check;
                        }
                    }

                    foreach ($posts as $post) {
                        $checks = $fraud_by_user[(int) $post->id] ?? [];
                        usort($checks, function ($x, $y) {
                            return strcmp((string) ($y['checked_at'] ?? ''), (string) ($x['checked_at'] ?? ''));
                        });
                        $post->phone_fraud = $checks;
                    }
                }
            }

            $total = $user_search->get_total();




            /* `number` is optional; dividing by the empty string was a fatal error on PHP 8. */
            $max_pages = absint($number) > 0 ? ceil($total / absint($number)) : 1;


            $responses['total'] = $total;
            $responses['max_pages'] = $max_pages;
            $responses['posts'] = $posts;


        else :
            $responses['noPosts'] = true;
        endif;





        die(wp_json_encode($responses));
    }
    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function update_object_meta($request)
    {
        $token = $request->get_header('Authorization');



        if (!$token) {
            return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        }

        // Remove "Bearer " prefix if present
        $token = str_replace('Bearer ', '', $token);


        // Decode the token
        try {
            $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        } catch (Exception $e) {
            return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        }


        // Get user by ID
        // $user = get_user_by('id', $decoded_token->sub);



        $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        if (!$user_id) {
            return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        }


        $id     = isset($request['id']) ? sanitize_text_field($request['id']) : 0;
        $object     = isset($request['object']) ? sanitize_text_field($request['object']) : 0;
        $key     = isset($request['key']) ? sanitize_text_field($request['key']) : 0;
        $value     = isset($request['value']) ? sanitize_text_field($request['key']) : 0;


        global $wpdb;
        $prefix = $wpdb->prefix;

        $table = $prefix . 'cstore_validation_tasks';

        $response = [];

        $values = [];
        $data = [];



        $updated_data = array(
            // 'status' => $status,

        );
        $where = array('id' => $id);

        $updated = $wpdb->update($table, $updated_data, $where);


        die(wp_json_encode($response));
    }
    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function duplicate_object($request)
    {
        $token = $request->get_header('Authorization');



        if (!$token) {
            return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        }

        // Remove "Bearer " prefix if present
        $token = str_replace('Bearer ', '', $token);


        // Decode the token
        try {
            $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        } catch (Exception $e) {
            return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        }


        // Get user by ID
        // $user = get_user_by('id', $decoded_token->sub);



        $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        if (!$user_id) {
            return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        }


        $id     = isset($request['id']) ? sanitize_text_field($request['id']) : 0;
        $object     = isset($request['object']) ? sanitize_text_field($request['object']) : '';

        global $wpdb;
        $prefix = $wpdb->prefix;

        $table = $prefix . 'cstore_validation_tasks';

        $response = [];

        $values = [];
        $data = [];



        $updated_data = array(
            // 'status' => $status,

        );
        $where = array('id' => $id);

        $updated = $wpdb->update($table, $updated_data, $where);


        die(wp_json_encode($response));
    }




    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function register_user($request)
    {




        $email     = isset($request['email']) ? sanitize_email($request['email']) : '';
        $mobile     = isset($request['mobile']) ? sanitize_text_field($request['mobile']) : '';
        $name     = isset($request['name']) ? sanitize_text_field($request['name']) : '';

        $registerBy     = isset($request['registerBy']) ? sanitize_text_field($request['registerBy']) : '';
        $password     = isset($request['password']) ? sanitize_text_field($request['password']) : '';
        $requested_role     = isset($request['role']) ? sanitize_text_field($request['role']) : '';

        /*
         * Who may choose the new account's role. This endpoint is public (it is
         * the storefront's sign-up), and it used to give the account whatever
         * role the request named - so anyone could post "administrator" and
         * get an admin account. Now:
         *  - without a staff login, the account is always a customer;
         *  - only an administrator may create any other kind of account
         *    (rider, store manager, support agent, seller, supplier...).
         *    Any staff role used to be enough, so a support agent could make
         *    store managers; the dashboard lists that create staff are
         *    administrator-only anyway.
         *  - the one exception is a public sign-up role (PUBLIC_SIGNUP_ROLES,
         *    the storefront Register block's "Join as" choice): anyone may
         *    pick it, but only while the store allows it and the role holds
         *    nothing beyond its own scoped menus (public_signup_refusal).
         */
        $role = 'customer';

        if ($requested_role !== '' && $requested_role !== 'customer') {

            $requester = $request->get_header('Authorization') ? $this->get_ticket_user($request) : null;
            $is_admin = $requester && !is_wp_error($requester) && in_array('administrator', (array) $requester->roles, true);

            if ($is_admin) {
                if (!get_role($requested_role)) {
                    die(wp_json_encode(wp_json_encode(array('error' => true, 'messages' => array('Unknown role.')))));
                }
            } elseif (in_array($requested_role, self::PUBLIC_SIGNUP_ROLES, true)) {
                $refusal = $this->public_signup_refusal($requested_role);
                if ($refusal) {
                    die(wp_json_encode(wp_json_encode(array('error' => true, 'messages' => array($refusal)))));
                }
            } else {
                die(wp_json_encode(wp_json_encode(array('error' => true, 'messages' => array('Only an administrator can create this kind of account.')))));
            }

            $role = $requested_role;
        }

        /*
         * Approval step: while Settings > Affiliates "Approve new affiliate
         * sign-ups" is on (the default), a public affiliate sign-up creates a
         * plain customer and files an application; the affiliate role comes
         * only when a manager approves it (ComboStoreAffiliates
         * decide_affiliate_application). Administrators adding affiliates in
         * the dashboard are not held back.
         */
        $apply_as_affiliate = $role === 'affiliate' && empty($is_admin) && ComboStoreAffiliates::signup_needs_approval();

        /*
         * Riders always go through review: they can read every order, so a
         * public rider sign-up is a customer plus a pending rider application
         * (ComboStoreRiderApplications); there is no switch to skip it.
         */
        $apply_as_rider = $role === 'rider' && empty($is_admin);

        if ($apply_as_affiliate || $apply_as_rider) {
            $role = 'customer';
        }


        $ComboStoreRegister = new ComboStoreRegister();

        $response = [];


        $response = $ComboStoreRegister->create_user([
            'email' => $email,
            "password" => $password,
            "role" => $role,
            "mobile" => $mobile,
            "registerBy" => $registerBy,
            "name" => $name

        ]);

        if ($apply_as_affiliate) {
            $created = json_decode($response, true);
            if (is_array($created) && empty($created['error']) && !empty($created['user_id']) && !is_array($created['user_id'])) {
                ComboStoreAffiliates::open_application((int) $created['user_id']);
                $created['affiliate_application'] = 'pending';
                $created['messages'] = ['Your account is ready and your affiliate application has been sent. We will email you once it is approved.'];
                $response = wp_json_encode($created);
            }
        }

        if ($apply_as_rider) {
            $created = json_decode($response, true);
            if (is_array($created) && empty($created['error']) && !empty($created['user_id']) && !is_array($created['user_id'])) {
                ComboStoreRiderApplications::open_application((int) $created['user_id']);
                $created['rider_application'] = 'pending';
                $created['messages'] = ['Your account is ready and your rider application has been sent. We will email you once it is approved.'];
                $response = wp_json_encode($created);
            }
        }



        die(wp_json_encode($response));
    }

    /*
     * Roles a visitor may give their own new account on the storefront
     * sign-up, besides customer. Never a staff role, and never a custom
     * (cstore_*) role: those act as store manager / support agent in the
     * REST gate, so a public sign-up would hand out staff access.
     */
    const PUBLIC_SIGNUP_ROLES = ['affiliate', 'rider'];

    /**
     * A user's affiliate application for get_user: {status, applied_at,
     * decided_at, message} or null. `message` is the store's note with a
     * rejection ('' otherwise) - addressed to this user, so theirs to see.
     */
    private function own_affiliate_application($user_id)
    {
        $status = (string) get_user_meta($user_id, ComboStoreAffiliates::APPLICATION_META, true);
        if (!in_array($status, ComboStoreAffiliates::APPLICATION_STATUSES, true)) return null;

        return [
            'status'     => $status,
            'applied_at' => (string) get_user_meta($user_id, ComboStoreAffiliates::APPLIED_AT_META, true),
            'decided_at' => (string) get_user_meta($user_id, ComboStoreAffiliates::DECIDED_AT_META, true),
            'message'    => $status === 'rejected' ? (string) get_user_meta($user_id, ComboStoreAffiliates::REJECTION_MESSAGE_META, true) : '',
        ];
    }

    /**
     * Why a visitor may not sign up as $role right now, or '' when they may.
     *
     * - affiliate: only while Settings > Affiliates "Affiliate sign-up" is on
     *   (combo_store_settings[affiliates][allowSignup] === true; off unless set).
     * - the role must exist and hold nothing beyond `read` and the ComboStore
     *   capabilities Roles & Permissions allows that role (its own, server-
     *   scoped menus). If a plugin or a manual edit gave it more, sign-ups
     *   stop rather than hand those powers to anyone with an email address.
     */
    private function public_signup_refusal($role)
    {
        if (!in_array($role, self::PUBLIC_SIGNUP_ROLES, true) || ComboStoreRolePermissions::is_custom_role($role)) {
            return 'Only an administrator can create this kind of account.';
        }

        /* The store switch and the role's capability check, shared with apply_for_affiliate. */
        if ($role === 'affiliate') {
            return ComboStoreAffiliates::self_join_refusal();
        }

        /* Settings > Riders "Rider sign-up" and the rider role's capability check. */
        if ($role === 'rider') {
            return ComboStoreRiderApplications::signup_refusal();
        }

        return 'Only an administrator can create this kind of account.';
    }




    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function delete_orders($request)
    {
        $token = $request->get_header('Authorization');


        if (!$token) {
            return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        }

        // Remove "Bearer " prefix if present
        $token = str_replace('Bearer ', '', $token);

        // Decode the token
        try {
            $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        } catch (Exception $e) {
            return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        }


        // Get user by ID
        // $user = get_user_by('id', $decoded_token->sub);



        $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        if (!$user_id) {
            return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        }

        /*
            Any valid token used to be enough, so a customer could permanently
            delete any order (a hard delete from cstore_orders - orders have no
            trash). Only the roles whose screens delete orders (Orders,
            Incomplete, Refunds) may: administrators and store managers.
        */
        $requester = get_user_by('id', $user_id);

        if (!$requester || !array_intersect(['administrator', 'store_manager'], (array) $requester->roles)) {
            return new WP_Error('forbidden', 'You are not allowed to delete orders', array('status' => 403));
        }


        $ids     = isset($request['ids']) ? ($request['ids']) : [];
        $ids     = is_array($ids) ? array_filter(array_map('absint', $ids)) : [];


        $response = [];

        $gmt_offset = get_option('gmt_offset');
        $datetime = gmdate('Y-m-d H:i:s', strtotime('+' . $gmt_offset . ' hour'));


        global $wpdb;
        $prefix = $wpdb->prefix;

        $table_orders = $prefix . 'cstore_orders';
        // $table_orders_meta = $prefix . 'cstore_orders_meta';
        // $table_subscriptions = $prefix . 'cstore_subscriptions';
        // $table_subscriptions_meta = $prefix . 'cstore_subscriptions_meta';
        // $table_licenses = $prefix . 'cstore_licenses';
        // $table_licenses_meta = $prefix . 'cstore_licenses_meta';

        $deleted = 0;


        if (!empty($ids)) {

            foreach ($ids as $id) {

                //$wpdb->delete($table_subscriptions, array('task_id' => $id), array('%d'));
                $removed = (int) $wpdb->delete($table_orders, array('id' => $id), array('%d'));
                $deleted += $removed;

                /* The order's lines went with it; they used to be left behind. */
                if ($removed) {
                    $wpdb->delete($prefix . 'cstore_order_items', array('order_id' => $id), array('%d'));
                }
            }
        }

        $response['success'] = true;
        $response['deleted'] = $deleted;


        // if ($inserted) {
        //     $response['id'] = $inserted;
        //     $response['success'] = true;
        // }

        // if (!$inserted) {
        //     $response['errors'] = true;
        // }

        die(wp_json_encode($response));
    }









    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function delete_shipping_zones($request)
    {
        /* Staff only: a valid token alone let any signed-in customer rewrite shipping zones and prices. */
        $denied = $this->shipping_staff_only($request);
        if ($denied) return $denied;

        $token = $request->get_header('Authorization');


        if (!$token) {
            return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        }

        // Remove "Bearer " prefix if present
        $token = str_replace('Bearer ', '', $token);

        // Decode the token
        try {
            $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        } catch (Exception $e) {
            return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        }


        // Get user by ID
        // $user = get_user_by('id', $decoded_token->sub);



        $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        if (!$user_id) {
            return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        }


        $ids     = isset($request['ids']) ? ($request['ids']) : [];


        $response = [];

        $gmt_offset = get_option('gmt_offset');
        $datetime = gmdate('Y-m-d H:i:s', strtotime('+' . $gmt_offset . ' hour'));


        global $wpdb;
        $prefix = $wpdb->prefix;

        $table = $prefix . 'cstore_shipping_zones';


        if (!empty($ids)) {

            foreach ($ids as $id) {

                //$wpdb->delete($table_subscriptions, array('task_id' => $id), array('%d'));
                $wpdb->delete($table, array('id' => $id), array('%d'));
            }
        }

        $response['success'] = true;


        // if ($inserted) {
        //     $response['id'] = $inserted;
        //     $response['success'] = true;
        // }

        // if (!$inserted) {
        //     $response['errors'] = true;
        // }

        die(wp_json_encode($response));
    }









    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function duplicate_order($request)
    {
        $token = $request->get_header('Authorization');


        if (!$token) {
            return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        }

        // Remove "Bearer " prefix if present
        $token = str_replace('Bearer ', '', $token);

        // Decode the token
        try {
            $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        } catch (Exception $e) {
            return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        }


        // Get user by ID
        // $user = get_user_by('id', $decoded_token->sub);



        $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        if (!$user_id) {
            return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        }

        /* Any valid token used to be enough to copy any order, a customer's too. */
        $requester = get_user_by('id', $user_id);

        if (!$requester || !$this->is_ticket_staff($requester)) {
            return new WP_Error('forbidden', 'You are not allowed to duplicate orders', array('status' => 403));
        }


        $order_id     = isset($request['id']) ? ($request['id']) : [];



        $gmt_offset = get_option('gmt_offset');
        $datetime = gmdate('Y-m-d H:i:s', strtotime('+' . $gmt_offset . ' hour'));


        $ComboStoreOrders = new ComboStoreOrders();



        $response = $ComboStoreOrders->duplicate_order($order_id);



        die(wp_json_encode($response));
    }


    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function delete_expenses($request)
    {
        $token = $request->get_header('Authorization');


        if (!$token) {
            return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        }

        // Remove "Bearer " prefix if present
        $token = str_replace('Bearer ', '', $token);

        // Decode the token
        try {
            $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        } catch (Exception $e) {
            return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        }


        // Get user by ID
        // $user = get_user_by('id', $decoded_token->sub);



        $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        if (!$user_id) {
            return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        }

        /* Any valid token used to be enough, a customer's too. Only the roles the
           Expenses menu is open to may delete expenses. */
        $requester = get_user_by('id', $user_id);

        if (!$requester || !array_intersect(['administrator', 'store_manager'], (array) $requester->roles)) {
            return new WP_Error('forbidden', 'You are not allowed to delete expenses', array('status' => 403));
        }


        $ids     = isset($request['ids']) && is_array($request['ids']) ? array_filter(array_map('absint', $request['ids'])) : [];


        $response = [];

        $gmt_offset = get_option('gmt_offset');
        $datetime = gmdate('Y-m-d H:i:s', strtotime('+' . $gmt_offset . ' hour'));


        global $wpdb;
        $prefix = $wpdb->prefix;

        $table_orders = $prefix . 'cstore_expenses';
        // $table_orders_meta = $prefix . 'cstore_expenses_meta';
        // $table_subscriptions = $prefix . 'cstore_subscriptions';
        // $table_subscriptions_meta = $prefix . 'cstore_subscriptions_meta';
        // $table_licenses = $prefix . 'cstore_licenses';
        // $table_licenses_meta = $prefix . 'cstore_licenses_meta';

        $deleted = 0;

        if (!empty($ids)) {
            foreach ($ids as $id) {
                $removed = (int) $wpdb->delete($table_orders, array('id' => $id), array('%d'));
                $deleted += $removed;

                /* Its lines go with it; they used to be left behind. */
                if ($removed) {
                    $wpdb->delete($prefix . 'cstore_expenses_items', array('expense_id' => $id), array('%d'));
                }
            }
        }

        $response['success'] = true;
        $response['deleted'] = $deleted;


        // if ($inserted) {
        //     $response['id'] = $inserted;
        //     $response['success'] = true;
        // }

        // if (!$inserted) {
        //     $response['errors'] = true;
        // }

        die(wp_json_encode($response));
    }
    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function delete_template_parts($request)
    {
        $token = $request->get_header('Authorization');


        if (!$token) {
            return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        }

        // Remove "Bearer " prefix if present
        $token = str_replace('Bearer ', '', $token);

        // Decode the token
        try {
            $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        } catch (Exception $e) {
            return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        }


        // Get user by ID
        // $user = get_user_by('id', $decoded_token->sub);



        $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        if (!$user_id) {
            return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        }


        $ids     = isset($request['ids']) ? ($request['ids']) : [];


        $response = [];

        $gmt_offset = get_option('gmt_offset');
        $datetime = gmdate('Y-m-d H:i:s', strtotime('+' . $gmt_offset . ' hour'));


        global $wpdb;
        $prefix = $wpdb->prefix;

        $table_orders = $prefix . 'cstore_template_parts';


        if (!empty($ids)) {

            foreach ($ids as $id) {

                //$wpdb->delete($table_subscriptions, array('task_id' => $id), array('%d'));
                $wpdb->delete($table_orders, array('id' => $id), array('%d'));
            }
        }

        $response['success'] = true;


        // if ($inserted) {
        //     $response['id'] = $inserted;
        //     $response['success'] = true;
        // }

        // if (!$inserted) {
        //     $response['errors'] = true;
        // }

        die(wp_json_encode($response));
    }
    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function delete_template($request)
    {
        $token = $request->get_header('Authorization');


        if (!$token) {
            return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        }

        // Remove "Bearer " prefix if present
        $token = str_replace('Bearer ', '', $token);

        // Decode the token
        try {
            $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        } catch (Exception $e) {
            return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        }


        // Get user by ID
        // $user = get_user_by('id', $decoded_token->sub);



        $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        if (!$user_id) {
            return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        }


        $ids     = isset($request['ids']) ? ($request['ids']) : [];


        $response = [];

        $gmt_offset = get_option('gmt_offset');
        $datetime = gmdate('Y-m-d H:i:s', strtotime('+' . $gmt_offset . ' hour'));


        global $wpdb;
        $prefix = $wpdb->prefix;

        $table_orders = $prefix . 'cstore_templates';


        if (!empty($ids)) {

            foreach ($ids as $id) {

                //$wpdb->delete($table_subscriptions, array('task_id' => $id), array('%d'));
                $wpdb->delete($table_orders, array('id' => $id), array('%d'));
            }
        }

        $response['success'] = true;


        // if ($inserted) {
        //     $response['id'] = $inserted;
        //     $response['success'] = true;
        // }

        // if (!$inserted) {
        //     $response['errors'] = true;
        // }

        die(wp_json_encode($response));
    }
    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function delete_purchases($request)
    {
        $token = $request->get_header('Authorization');


        if (!$token) {
            return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        }

        // Remove "Bearer " prefix if present
        $token = str_replace('Bearer ', '', $token);

        // Decode the token
        try {
            $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        } catch (Exception $e) {
            return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        }


        // Get user by ID
        // $user = get_user_by('id', $decoded_token->sub);



        $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        if (!$user_id) {
            return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        }

        /* Any valid token used to be enough, a customer's too. Only the roles the
           Purchases menu is open to may delete purchases. */
        $requester = get_user_by('id', $user_id);

        if (!$requester || !array_intersect(['administrator', 'store_manager'], (array) $requester->roles)) {
            return new WP_Error('forbidden', 'You are not allowed to delete purchases', array('status' => 403));
        }


        $ids     = isset($request['ids']) && is_array($request['ids']) ? array_filter(array_map('absint', $request['ids'])) : [];


        $response = [];

        $gmt_offset = get_option('gmt_offset');
        $datetime = gmdate('Y-m-d H:i:s', strtotime('+' . $gmt_offset . ' hour'));


        global $wpdb;
        $prefix = $wpdb->prefix;

        $table_orders = $prefix . 'cstore_purchases';
        // $table_orders_meta = $prefix . 'cstore_purchases_meta';
        // $table_subscriptions = $prefix . 'cstore_subscriptions';
        // $table_subscriptions_meta = $prefix . 'cstore_subscriptions_meta';
        // $table_licenses = $prefix . 'cstore_licenses';
        // $table_licenses_meta = $prefix . 'cstore_licenses_meta';

        $deleted = 0;

        if (!empty($ids)) {
            foreach ($ids as $id) {
                $removed = (int) $wpdb->delete($table_orders, array('id' => $id), array('%d'));
                $deleted += $removed;

                /* Its lines go with it; they used to be left behind. */
                if ($removed) {
                    $wpdb->delete($prefix . 'cstore_purchases_items', array('purchase_id' => $id), array('%d'));
                }
            }
        }

        $response['success'] = true;
        $response['deleted'] = $deleted;


        // if ($inserted) {
        //     $response['id'] = $inserted;
        //     $response['success'] = true;
        // }

        // if (!$inserted) {
        //     $response['errors'] = true;
        // }

        die(wp_json_encode($response));
    }














    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function delete_deliveries($request)
    {
        $token = $request->get_header('Authorization');


        if (!$token) {
            return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        }

        // Remove "Bearer " prefix if present
        $token = str_replace('Bearer ', '', $token);

        // Decode the token
        try {
            $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        } catch (Exception $e) {
            return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        }


        // Get user by ID
        // $user = get_user_by('id', $decoded_token->sub);



        $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        if (!$user_id) {
            return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        }


        $ids     = isset($request['ids']) ? ($request['ids']) : [];


        $response = [];

        $gmt_offset = get_option('gmt_offset');
        $datetime = gmdate('Y-m-d H:i:s', strtotime('+' . $gmt_offset . ' hour'));


        global $wpdb;
        $prefix = $wpdb->prefix;

        $table_deliveries = $prefix . 'cstore_deliveries';
        // $table_deliveries_meta = $prefix . 'cstore_orders_meta';
        // $table_subscriptions = $prefix . 'cstore_subscriptions';
        // $table_subscriptions_meta = $prefix . 'cstore_subscriptions_meta';
        // $table_licenses = $prefix . 'cstore_licenses';
        // $table_licenses_meta = $prefix . 'cstore_licenses_meta';

        if (!empty($ids)) {

            foreach ($ids as $id) {


                //$wpdb->delete($table_subscriptions, array('task_id' => $id), array('%d'));
                $wpdb->delete($table_deliveries, array('id' => $id), array('%d'));
            }
        }

        $response['success'] = true;


        // if ($inserted) {
        //     $response['id'] = $inserted;
        //     $response['success'] = true;
        // }

        // if (!$inserted) {
        //     $response['errors'] = true;
        // }

        die(wp_json_encode($response));
    }
    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function delete_trackings($request)
    {
        $token = $request->get_header('Authorization');


        if (!$token) {
            return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        }

        // Remove "Bearer " prefix if present
        $token = str_replace('Bearer ', '', $token);

        // Decode the token
        try {
            $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        } catch (Exception $e) {
            return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        }


        // Get user by ID
        // $user = get_user_by('id', $decoded_token->sub);



        $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        if (!$user_id) {
            return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        }


        $ids     = isset($request['ids']) ? ($request['ids']) : [];


        $response = [];

        $gmt_offset = get_option('gmt_offset');
        $datetime = gmdate('Y-m-d H:i:s', strtotime('+' . $gmt_offset . ' hour'));


        global $wpdb;
        $prefix = $wpdb->prefix;

        $table = $prefix . 'cstore_deliveries_trackings';
        // $table_deliveries_meta = $prefix . 'cstore_orders_meta';
        // $table_subscriptions = $prefix . 'cstore_subscriptions';
        // $table_subscriptions_meta = $prefix . 'cstore_subscriptions_meta';
        // $table_licenses = $prefix . 'cstore_licenses';
        // $table_licenses_meta = $prefix . 'cstore_licenses_meta';

        if (!empty($ids)) {

            foreach ($ids as $id) {


                //$wpdb->delete($table_subscriptions, array('task_id' => $id), array('%d'));
                $wpdb->delete($table, array('id' => $id), array('%d'));
            }
        }

        $response['success'] = true;


        // if ($inserted) {
        //     $response['id'] = $inserted;
        //     $response['success'] = true;
        // }

        // if (!$inserted) {
        //     $response['errors'] = true;
        // }

        die(wp_json_encode($response));
    }




    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function submit_ticket($request)
    {


        // $token = $request->get_header('Authorization');



        // if (!$token) {
        //     return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        // }

        // // Remove "Bearer " prefix if present
        // $token = str_replace('Bearer ', '', $token);


        // // Decode the token
        // try {
        //     $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        // } catch (Exception $e) {
        //     return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        // }


        // // Get user by ID
        // // $user = get_user_by('id', $decoded_token->sub);



        // $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        // if (!$user_id) {
        //     return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        // }
        $body = $request->get_body();

        // $body_arr = json_decode($body);
        $body_arr = json_decode($body, true);




        // $post_id     = isset($request['id']) ? sanitize_text_field($request['id']) : 0;

        $post_title = $request->get_param('title');
        $email = $request->get_param('email');
        $post_content = $request->get_param('post_content');
        $post_excerpt = $request->get_param('post_excerpt');
        $markedAs = $request->get_param('markedAs');
        $comment_status = $request->get_param('comment_status');
        $post_parent = $request->get_param('post_parent');
        $menu_order = $request->get_param('menu_order');
        $priority = $request->get_param('priority');
        $categories = $request->get_param('categories');
        $tags = $request->get_param('tags');

        $phone = $request->get_param('phone');
        $product_id = $request->get_param('product_id');

        $tags = $tags ? $tags : [];
        $categories = $categories ? $categories : [];

        $featured = $request->get_param('featured');


        $ComboStoreRegister = new ComboStoreRegister();
        $user_response = $ComboStoreRegister->create_user($email, "", 'customer');

        $user_response = json_decode($user_response);


        $user_id = isset($user_response->user_id) ? $user_response->user_id : null;


        // $tagNames = [];
        // foreach ($tags as $tag) {
        //     $tagNames[] = $tag;
        // }
        $response = [];

        if (empty($post_title)) {
            $response['errors']['post_title_missing'] = __("Post Title Missing", 'combostore-server');
        }
        if (empty($post_content)) {
            $response['errors']['prompt_missing'] = __("Details Text Missing", 'combostore-server');
        }
        if (empty($email)) {
            $response['errors']['email_missing'] = __("Email address Missing", 'combostore-server');
        }
        $postData = [
            "post_title" => $post_title,
            "post_content" => $post_content,
            "post_author" => $user_id,
            'post_type'      => 'ticket',
            'post_status'      => 'pending',
            "post_excerpt" => $post_excerpt,
            "comment_status" => $comment_status,
            "post_parent" => $post_parent,
            "menu_order" => $menu_order,
        ];
        // wp_update_post($postData);
        $post_id = wp_insert_post($postData);


        if ($post_id) {
            $response['success'] = true;
        }
        if (!$post_id) {
            $response['error'] = true;
            die(wp_json_encode($response));
        }

        wp_set_post_terms($post_id, $categories, 'ticket_cat');
        wp_set_post_terms($post_id, $tags, 'ticket_tag');




        if (!empty($menu_order)) {
            update_post_meta($post_id, 'menu_order', $menu_order);
        }
        if (!empty($featured)) {
            update_post_meta($post_id, 'featured', $featured);
        }
        if (!empty($priority)) {
            update_post_meta($post_id, 'priority', $priority);
        }
        if (!empty($phone)) {
            update_post_meta($post_id, 'phone', $phone);
        }
        if (!empty($product_id)) {
            update_post_meta($post_id, 'product_id', $product_id);
        }


        if (!empty($markedAs)) {
            update_post_meta($post_id, 'markedAs', $markedAs);
        }



        die(wp_json_encode($response));
    }

    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function add_ticket($request)
    {
        // $token = $request->get_header('Authorization');


        // if (!$token) {
        //     return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        // }

        // // Remove "Bearer " prefix if present
        // $token = str_replace('Bearer ', '', $token);

        // // Decode the token
        // try {
        //     $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        // } catch (Exception $e) {
        //     return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        // }


        // $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        // if (!$user_id) {
        //     return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        // }



        // $user = get_user_by('id', $user_id);

        // if (!$user) {
        //     return new WP_Error('user_not_found', 'User not found', array('status' => 404));
        // }

        // $userRoles = isset($user->roles) ? $user->roles : [];
        // $isAdmin = in_array('administrator', $userRoles) ? true : false;


        $id     = isset($request['id']) ? absint($request['id']) : 1;


        $data = [
            'post_title'      => 'Sample Ticket Title',
            'post_type'      => 'ticket',
            'post_status'      => 'draft',

        ];



        $inserted = wp_insert_post($data);

        $response['success'] = true;


        die(wp_json_encode($response));
    }

    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function get_ticket($request)
    {
        $user = $this->get_ticket_user($request);

        if (is_wp_error($user)) {
            return $user;
        }

        $user_id = $user->ID;
        $isAdmin = $this->is_ticket_staff($user);

        $post_id = isset($request['id']) ? absint($request['id']) : 0;
        $postData = $post_id ? get_post($post_id) : null;

        /* Only tickets: this endpoint must not be a way to read any other post. */
        if (!$postData || $postData->post_type !== 'ticket') {
            return new WP_Error('ticket_not_found', 'Ticket not found', array('status' => 404));
        }

        /* Staff read every ticket; a customer only their own. */
        if (!$isAdmin && (int) $postData->post_author !== (int) $user_id) {
            return new WP_Error('forbidden', 'You are not allowed to view this ticket', array('status' => 403));
        }

        $response = [];

        $prams = [];
        $prams['object_id'] = $post_id;
        $prams['userid'] = $user_id;

        // $ComboStoreViews = new ComboStoreViews();
        // $viewCount = $ComboStoreViews->get_object_view_count($prams);

        // $ComboStoreLove = new ComboStoreLove();
        // $loveCount = $ComboStoreLove->total_loved($prams);
        // $loved = $ComboStoreLove->has_loved($prams);


        // $ComboStorePurchase = new ComboStorePurchase();
        // $has_purchased = ($isAdmin) ? true : $ComboStorePurchase->has_purchased($prams);

        // $ComboStoreVote = new ComboStoreVote();
        // $get_vote = $ComboStoreVote->get_vote($prams);


        $promptData = [];

        $postData = get_post($post_id);


        $post_thumbnail_url = get_the_post_thumbnail_url($post_id);
        $post_thumbnail_id = get_post_thumbnail_id($post_id);

        $featured = get_post_meta($post_id, 'featured', true);
        $author_id = $postData->post_author;
        $author_name = get_the_author_meta("display_name", $author_id);
        $avatar_url = get_avatar_url($author_id, ["size" => 40]);

        $author =  ["name" => $author_name, "id" => $author_id, "avatar" => $avatar_url];



        $voteCount = get_post_meta($post_id, 'voteCount', true);
        // $loveCount = get_post_meta($post_id, 'loveCount', true);
        // $viewCount = get_post_meta($post_id, 'viewCount', true);




        $categories = get_the_terms($post_id, 'ticket_cat');
        $categories = $categories ? $categories : [];

        $tags = get_the_terms($post_id, 'ticket_tag');
        $tags = $tags ? $tags : [];



        $categoriesData = [];
        foreach ($categories as $index => $category) {

            $categoriesData[$index] = [
                "term_id" => $category->term_id,
                "name" => $category->name,
                "slug" => $category->slug,
            ];
        }


        $tagsData = [];
        foreach ($tags as $index => $tag) {

            // $tagsData[$index] = $tag->name;

            $tagsData[$index] = [
                "term_id" => $tag->term_id,
                "name" => $tag->name,
                "slug" => $tag->slug,
            ];
        }
        $promptData = [
            "id" => $postData->ID,
            "title" => $postData->post_title,
            "content" =>  $postData->post_content,
            "post_status" => $postData->post_status,
            "excerpt" => $postData->post_excerpt,
            "post_thumbnail" => ['id' => $post_thumbnail_id, 'src' => $post_thumbnail_url],
            "post_thumbnail_url" => $post_thumbnail_url,
            "featured" => $featured,
            "priority" => get_post_meta($post_id, 'priority', true),
            "markedAs" => get_post_meta($post_id, 'markedAs', true),
            "author" => $author,

            "categories" => $categoriesData,
            "tags" => $tagsData,

            "downloadCount" => !empty($downloadCount) ? $downloadCount : 0,
            "voteCount" => !empty($voteCount) ? (int)$voteCount : 0,
            // "has_voted" => !empty($get_vote->vote_type) ? $get_vote->vote_type : 0,
            "loveCount" => !empty($loveCount) ? (int)$loveCount : 0,
            "viewCount" => !empty($viewCount) ? (int)$viewCount : 0,
            // "loved" => $loved,
        ];

        /*
            Assignment (ComboStoreSupportAgents: cstore_assigned_to / _at). Staff
            see who has the ticket; administrators and store managers also get
            the support agents to pick from, with their open workload. A
            customer gets neither.
        */
        if ($isAdmin) {
            $assigned_id = (int) get_post_meta($post_id, 'cstore_assigned_to', true);
            $assignee_user = $assigned_id ? get_userdata($assigned_id) : null;

            $promptData['assignee'] = $assignee_user ? [
                'id' => (int) $assignee_user->ID,
                'name' => (string) $assignee_user->display_name,
                'avatar' => get_avatar_url($assignee_user->ID, ["size" => 40]),
                'availability' => (string) get_user_meta($assignee_user->ID, 'cstore_agent_availability', true) ?: 'offline',
            ] : null;
            $promptData['assigned_at'] = $assignee_user ? (string) get_post_meta($post_id, 'cstore_assigned_at', true) : null;
            $promptData['can_assign'] = (bool) array_intersect(['administrator', 'store_manager'], (array) $user->roles);

            if ($promptData['can_assign']) {
                global $wpdb;
                $open_counts = [];
                $rows = $wpdb->get_results(
                    "SELECT a.meta_value agent, COUNT(*) n FROM {$wpdb->postmeta} a
                     JOIN {$wpdb->posts} p ON p.ID = a.post_id AND p.post_type = 'ticket' AND p.post_status NOT IN ('trash', 'auto-draft')
                     LEFT JOIN {$wpdb->postmeta} s ON s.post_id = a.post_id AND s.meta_key = 'markedAs'
                     WHERE a.meta_key = 'cstore_assigned_to' AND COALESCE(s.meta_value, '') <> 'closed'
                     GROUP BY a.meta_value"
                );
                foreach ((array) $rows as $row) {
                    $open_counts[(int) $row->agent] = (int) $row->n;
                }

                $promptData['agents'] = array_map(function ($agent) use ($open_counts) {
                    return [
                        'id' => (int) $agent->ID,
                        'name' => (string) $agent->display_name,
                        'availability' => (string) get_user_meta($agent->ID, 'cstore_agent_availability', true) ?: 'offline',
                        'open' => $open_counts[(int) $agent->ID] ?? 0,
                    ];
                }, get_users(['role' => 'support_agent', 'number' => 200, 'orderby' => 'display_name']));
            }
        }

        $response['prompt'] = $promptData;


        die(wp_json_encode($response));
    }

    /**
     * The user behind this request's token.
     *
     * @param WP_REST_Request $request Post data.
     * @return WP_User|WP_Error
     */
    private function get_ticket_user($request)
    {
        $token = $request->get_header('Authorization');

        if (!$token) {
            return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        }

        $token = str_replace('Bearer ', '', $token);

        try {
            $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        } catch (Exception $e) {
            return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        }

        $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;
        $user = $user_id ? get_user_by('id', $user_id) : false;

        if (!$user) {
            return new WP_Error('invalid_token', 'User not found for this token', array('status' => 401));
        }

        return $user;
    }

    /**
     * Whether this user is staff who may manage tickets.
     *
     * @param WP_User $user The user.
     * @return bool
     */
    /**
     * The signed-in staff member (is_ticket_staff: administrator, store
     * manager, shop manager, support agent) for the order-changing routes.
     *
     * @param WP_REST_Request $request
     * @return WP_User|WP_Error 401 without a valid token, 403 for any other role.
     */
    private function require_order_staff($request)
    {
        $user = $this->get_ticket_user($request);

        if (is_wp_error($user)) {
            return $user;
        }

        if (!$this->is_ticket_staff($user)) {
            return new WP_Error('forbidden', 'You are not allowed to update orders', array('status' => 403));
        }

        return $user;
    }

    private function is_ticket_staff($user)
    {
        $staff_roles = ['administrator', 'support_agent', 'shop_manager', 'store_manager'];

        return (bool) array_intersect($staff_roles, (array) $user->roles);
    }

    /**
     * The logged-in user, if they are staff who may manage tickets.
     *
     * @param WP_REST_Request $request Post data.
     * @return WP_User|WP_Error
     */
    private function get_ticket_staff_user($request)
    {
        $user = $this->get_ticket_user($request);

        if (is_wp_error($user)) {
            return $user;
        }

        if (!$this->is_ticket_staff($user)) {
            return new WP_Error('forbidden', 'You are not allowed to manage tickets', array('status' => 403));
        }

        return $user;
    }

    /**
     * Update a ticket's status and priority.
     *
     * Staff only, and only the two fields below: the values are fixed lists,
     * and an id that is not a ticket is refused rather than given ticket meta.
     *
     * @param WP_REST_Request $request Post data.
     */
    public function update_ticket($request)
    {
        $user = $this->get_ticket_staff_user($request);

        if (is_wp_error($user)) {
            return $user;
        }

        $post_id = isset($request['id']) ? absint($request['id']) : 0;
        $post = $post_id ? get_post($post_id) : null;

        if (!$post || $post->post_type !== 'ticket') {
            return new WP_Error('ticket_not_found', 'Ticket not found', array('status' => 404));
        }

        $markedAs = $request->get_param('markedAs');
        $priority = $request->get_param('priority');

        if ($markedAs === null && $priority === null) {
            return new WP_Error('nothing_to_update', 'Nothing to update', array('status' => 400));
        }

        if ($markedAs !== null && !in_array($markedAs, ['open', 'processing', 'closed'], true)) {
            return new WP_Error('invalid_status', 'Invalid ticket status', array('status' => 400));
        }

        if ($priority !== null && !in_array((string) $priority, ['1', '10', '90'], true)) {
            return new WP_Error('invalid_priority', 'Invalid ticket priority', array('status' => 400));
        }

        if ($markedAs !== null) {
            update_post_meta($post_id, 'markedAs', $markedAs);
        }

        if ($priority !== null) {
            update_post_meta($post_id, 'priority', (string) $priority);
        }

        $response = [
            'success' => true,
            'markedAs' => get_post_meta($post_id, 'markedAs', true),
            'priority' => get_post_meta($post_id, 'priority', true),
        ];

        die(wp_json_encode($response));
    }


    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function get_tickets($request)
    {
        $user = $this->get_ticket_user($request);

        if (is_wp_error($user)) {
            return $user;
        }

        /* Staff list every ticket; the query below limits anyone else to their own. */
        $user_id = $user->ID;
        $isAdmin = $this->is_ticket_staff($user);

        $body = $request->get_body();
        $body_arr = json_decode($body, true);


        $paged     = isset($request['paged']) ? absint($request['paged']) : 1;
        $per_page     = isset($request['per_page']) ? absint($request['per_page']) : 12;
        $orderby     = isset($request['orderby']) ? sanitize_text_field($request['orderby']) : "";
        $order     = isset($request['order']) ? sanitize_text_field($request['order']) : "";
        $keyword     = isset($request['keyword']) ? sanitize_text_field($request['keyword']) : "";
        $category     = isset($request['category']) ? sanitize_text_field($request['category']) : "";


        $query_args = [];
        $meta_query = [];
        $tax_query = [];


        if (!empty($category)) {
            $tax_query[] = array(
                'taxonomy' => 'ticket_cat',
                'field'    => 'term_id',
                'terms'    => [$category],
                'operator'    => 'IN',
            );
        }


        $query_args['post_type'] = 'ticket';
        $query_args['post_status'] = 'any';

        if (!$isAdmin) {
            $query_args['author'] = $user_id;
        }

        /*
            Staff filter by assignment (ComboStoreSupportAgents' cstore_assigned_to):
            "unassigned", "mine" or a support agent's user id. Customers only
            ever see their own tickets, so it is ignored for them.
        */
        $assigned = isset($request['assigned']) ? sanitize_key((string) $request['assigned']) : '';
        if ($isAdmin && $assigned !== '') {
            if ($assigned === 'unassigned') {
                $meta_query[] = [
                    'relation' => 'OR',
                    ['key' => 'cstore_assigned_to', 'compare' => 'NOT EXISTS'],
                    ['key' => 'cstore_assigned_to', 'value' => ['', '0'], 'compare' => 'IN'],
                ];
            } else {
                $assigned_id = $assigned === 'mine' ? (int) $user_id : absint($assigned);
                if ($assigned_id) {
                    $meta_query[] = ['key' => 'cstore_assigned_to', 'value' => (string) $assigned_id, 'compare' => '='];
                }
            }
        }



        /*
            The list's search box, like the Customers and Orders search: the
            ticket number ("87" or "#87"), title, message or a reply's text,
            the customer who opened it (their account: name, phone, email,
            address - ComboStoreUserSearch) and, for staff, the assigned agent.
            WordPress's own `s` only looked at the title and message.
        */
        $search_filter = null;
        $keyword = trim($keyword);
        if ($keyword !== '') {
            $search_filter = function ($where, $query) use ($keyword, $isAdmin) {
                global $wpdb;

                $keyword = substr($keyword, 0, 100);
                $like    = '%' . $wpdb->esc_like($keyword) . '%';

                $or = [
                    $wpdb->prepare("{$wpdb->posts}.post_title LIKE %s", $like),
                    $wpdb->prepare("{$wpdb->posts}.post_content LIKE %s", $like),
                    $wpdb->prepare("{$wpdb->posts}.ID IN (SELECT comment_post_ID FROM {$wpdb->comments} WHERE comment_content LIKE %s)", $like),
                ];
                if (preg_match('/^#?(\d+)$/', $keyword, $m)) {
                    $or[] = $wpdb->prepare("{$wpdb->posts}.ID = %d", (int) $m[1]);
                }

                $user_where = ComboStoreUserSearch::where_clause($keyword);
                if ($user_where !== '') {
                    $or[] = "({$wpdb->posts}.post_author > 0 AND {$wpdb->posts}.post_author IN (SELECT ID FROM {$wpdb->users} WHERE $user_where))";
                    if ($isAdmin) {
                        $or[] = "{$wpdb->posts}.ID IN (SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = 'cstore_assigned_to'
                            AND meta_value IN (SELECT ID FROM {$wpdb->users} WHERE $user_where))";
                    }
                }

                return $where . ' AND (' . implode(' OR ', $or) . ')';
            };
            add_filter('posts_where', $search_filter, 10, 2);
        }


        if (!empty($per_page)) {
            $query_args['posts_per_page'] = $per_page;
        }
        if (!empty($paged)) {
            $query_args['paged'] = $paged;
        }
        if (!empty($orderby)) {
            $query_args['orderby'] = $orderby;
        }
        if (!empty($order)) {
            $query_args['order'] = $order;
        }
        if (!empty($meta_query)) {
            $query_args['meta_query'] = $meta_query;
        }
        if (!empty($tax_query)) {
            $query_args['tax_query'] = $tax_query;
        }




        $wp_query = new WP_Query($query_args);
        /* The constructor runs the query, so the search filter can go right after. */
        if ($search_filter) {
            remove_filter('posts_where', $search_filter, 10);
        }


        $entries = [];

        if ($wp_query->have_posts()) :
            $count = 1;

            while ($wp_query->have_posts()) : $wp_query->the_post();

                $post_id = get_the_ID();
                $postData = get_post($post_id);
                $postAuthorID = isset($postData->post_author) ? $postData->post_author : null;

                $markedAs = get_post_meta($post_id, 'markedAs', true);
                $priority = get_post_meta($post_id, 'priority', true);
                $featured = get_post_meta($post_id, 'featured', true);
                $author_name = isset($postAuthorID) ? get_the_author_meta("display_name", $postAuthorID) : null;
                $avatar_url = get_avatar_url($postAuthorID, ["size" => 40]);

                $author_id = get_the_author_meta("ID", $postAuthorID);
                $author =  ["name" => $author_name, "id" => $author_id, "avatar" => $avatar_url];


                $voteCount = get_post_meta($post_id, 'voteCount', true);
                // $viewCount = get_post_meta($post_id, 'viewCount', true);

                $categories = get_the_terms($post_id, 'ticket_cat');
                $categories = $categories ? $categories : [];

                $tags = get_the_terms($post_id, 'ticket_tag');
                $tags = $tags ? $tags : [];


                $categoriesData = [];
                foreach ($categories as $index => $category) {

                    $categoriesData[$index] = [
                        "term_id" => $category->term_id,
                        "name" => $category->name
                    ];
                }


                $tagsData = [];
                foreach ($tags as $index => $tag) {

                    $tagsData[$index] = [
                        "term_id" => $tag->term_id,
                        "name" => $tag->name
                    ];
                }
                $prams = [];
                $prams['object_id'] = $post_id;
                $prams['userid'] = $user_id;

                // $ComboStoreViews = new ComboStoreViews();
                // $viewCount = $ComboStoreViews->get_object_view_count($prams);

                // $ComboStoreLove = new ComboStoreLove();
                // $loveCount = $ComboStoreLove->total_loved($prams);
                // $loved = $ComboStoreLove->has_loved($prams);




                /* Who has the ticket (ComboStoreSupportAgents), for staff only. */
                $assignee = null;
                if ($isAdmin) {
                    $assigned_id = (int) get_post_meta($post_id, 'cstore_assigned_to', true);
                    $assigned_user = $assigned_id ? get_userdata($assigned_id) : null;
                    if ($assigned_user) {
                        $assignee = [
                            "id" => (int) $assigned_user->ID,
                            "name" => (string) $assigned_user->display_name,
                            "avatar" => get_avatar_url($assigned_user->ID, ["size" => 40]),
                            "availability" => (string) get_user_meta($assigned_user->ID, 'cstore_agent_availability', true) ?: 'offline',
                        ];
                    }
                }

                $entries[] = [
                    "id" => isset($postData->ID) ? $postData->ID : null,
                    "title" => isset($postData->post_title) ? $postData->post_title : null,
                    "content" => isset($postData->post_content) ? $postData->post_content : null,
                    "excerpt" => isset($postData->post_excerpt) ? $postData->post_excerpt : null,
                    "status" => isset($postData->post_status) ? $postData->post_status : null,
                    "featured" => $featured,
                    "priority" => $priority,
                    "markedAs" => $markedAs,
                    "author" => $author,
                    "assignee" => $assignee,

                    "categories" => $categoriesData,
                    "tags" => $tagsData,

                    "voteCount" => !empty($voteCount) ? $voteCount : 0,
                    "viewCount" => !empty($viewCount) ? $viewCount : 0,
                    "loveCount" => !empty($loveCount) ? $loveCount : 0,
                    // "loved" => $loved,
                ];

            endwhile;
            wp_reset_query();

        else:


        endif;

        $total = $wp_query->found_posts;

        $max_pages = ceil($total / $per_page);
        $response['total'] = $total;
        $response['max_pages'] = $max_pages;
        $response['posts'] = $entries;

        /* The support agents for the list's "Assigned to" filter, when asked (staff only). */
        if ($isAdmin && !empty($request['with_agents'])) {
            $response['agents'] = array_map(function ($agent) {
                return ['id' => (int) $agent->ID, 'name' => (string) $agent->display_name];
            }, get_users(['role' => 'support_agent', 'number' => 200, 'orderby' => 'display_name']));
        }


        die(wp_json_encode($response));
    }

    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function delete_tickets($request)
    {
        $user = $this->get_ticket_staff_user($request);

        if (is_wp_error($user)) {
            return $user;
        }

        $ids = isset($request['ids']) && is_array($request['ids']) ? $request['ids'] : [];

        $deleted = [];

        /* Only tickets: this endpoint must not be a way to delete any other post. */
        foreach ($ids as $id) {
            $post_id = absint($id);
            $post = $post_id ? get_post($post_id) : null;

            if ($post && $post->post_type === 'ticket' && wp_delete_post($post_id, false)) {
                $deleted[] = $post_id;
            }
        }

        $response = [];
        $response['success'] = true;
        $response['deleted'] = $deleted;

        die(wp_json_encode($response));
    }

    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function delete_page($request)
    {
        $token = $request->get_header('Authorization');


        if (!$token) {
            return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        }

        // Remove "Bearer " prefix if present
        $token = str_replace('Bearer ', '', $token);

        // Decode the token
        try {
            $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        } catch (Exception $e) {
            return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        }


        //Get user by ID
        $user = get_user_by('id', $decoded_token->sub);



        $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        if (!$user_id) {
            return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        }


        $id     = isset($request['id']) ? ($request['id']) : null;


        $response = [];



        if (!empty($id)) {

            wp_delete_post($id, false);
        }

        $response['success'] = true;




        die(wp_json_encode($response));
    }

    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function duplicate_page($request)
    {
        $token = $request->get_header('Authorization');


        if (!$token) {
            return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        }

        // Remove "Bearer " prefix if present
        $token = str_replace('Bearer ', '', $token);

        // Decode the token
        try {
            $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        } catch (Exception $e) {
            return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        }


        //Get user by ID
        $user = get_user_by('id', $decoded_token->sub);



        $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        if (!$user_id) {
            return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        }


        $id     = isset($request['id']) ? ($request['id']) : null;


        $response = [];

        $post = get_post($id);

        if ($post) {

            $new_post = array(
                'post_title'   => $post->post_title . ' (Copy)',
                'post_content' => $post->post_content,
                'post_status'  => 'draft',
                'post_type'    => $post->post_type,
                'post_author'  => get_current_user_id(),
                'post_excerpt' => $post->post_excerpt
            );

            $new_post_id = wp_insert_post($new_post);


            // Copy post meta
            $post_meta = get_post_meta($id);
            foreach ($post_meta as $key => $values) {
                foreach ($values as $value) {
                    add_post_meta($new_post_id, $key, maybe_unserialize($value));
                }
            }

            $response['success'] = true;
        }





        die(wp_json_encode($response));
    }









    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function update_page($request)
    {
        $token = $request->get_header('Authorization');



        if (!$token) {
            return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        }

        // Remove "Bearer " prefix if present
        $token = str_replace('Bearer ', '', $token);

        // Decode the token
        try {
            $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        } catch (Exception $e) {
            return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        }


        //Get user by ID
        // $user = get_user_by('id', $decoded_token->sub);


        $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        if (!$user_id) {
            return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        }

        $body = $request->get_body();

        // $body_arr = json_decode($body);
        $body_arr = json_decode($body, true);



        $id     = isset($request['id']) ? ($request['id']) : null;
        $blocks     = isset($request['blocks']) ? ($request['blocks']) : null;
        $css     = isset($request['css']) ? ($request['css']) : null;

        $post_content = wp_json_encode($blocks, JSON_UNESCAPED_UNICODE);

        $response = [];



        if (!empty($id)) {

            $my_post = array(
                'ID'           => $id,
                'post_content' => $post_content,
            );
            wp_update_post($my_post);

            update_post_meta($id, 'css', $css);

            /* The page's settings from the builder (header/footer toggles, SEO).
               They were sent but never stored, so they were lost on reload. Only
               known keys are kept, each sanitized for what it is. */
            if (isset($body_arr['meta']) && is_array($body_arr['meta'])) {
                update_post_meta($id, 'page_meta', $this->sanitize_page_meta($body_arr['meta']));
            }

            $response['success'] = true;
        } else {
            $response['success'] = false;
        }




        die(wp_json_encode($response));
    }



    /**
     * The builder's page settings, keeping only known keys: the header and
     * footer toggles, and `seo` - title, description, image (URL), canonical
     * (URL) and noindex - which the storefront's page metadata reads.
     *
     * @param array $meta Settings as the builder sent them.
     * @return array
     */
    private function sanitize_page_meta($meta)
    {
        $clean = [
            'disableHeader' => !empty($meta['disableHeader']),
            'disableFooter' => !empty($meta['disableFooter']),
        ];

        $seo = isset($meta['seo']) && is_array($meta['seo']) ? $meta['seo'] : [];
        $clean['seo'] = [
            'title'       => isset($seo['title']) ? sanitize_text_field($seo['title']) : '',
            'description' => isset($seo['description']) ? sanitize_textarea_field($seo['description']) : '',
            'image'       => isset($seo['image']) ? esc_url_raw($seo['image']) : '',
            'canonical'   => isset($seo['canonical']) ? esc_url_raw($seo['canonical']) : '',
            'noindex'     => !empty($seo['noindex']),
        ];

        return $clean;
    }


    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function delete_products($request)
    {
        $token = $request->get_header('Authorization');


        if (!$token) {
            return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        }

        // Remove "Bearer " prefix if present
        $token = str_replace('Bearer ', '', $token);

        // Decode the token
        try {
            $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        } catch (Exception $e) {
            return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        }


        //Get user by ID
        // $user = get_user_by('id', $decoded_token->sub);



        $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        if (!$user_id) {
            return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        }


        /*
            Any valid token used to be enough, so a customer could delete any
            post, product or coupon on the site. Only the roles whose dashboard
            screens call this (Products, Coupons, Reviews, Stocks, Posts,
            Comments) may use it.
        */
        $user = get_user_by('id', $user_id);
        $userRoles = ($user && isset($user->roles)) ? (array) $user->roles : [];

        if (!array_intersect(['administrator', 'store_manager'], $userRoles)) {
            return new WP_Error('forbidden', 'You are not allowed to delete these items', array('status' => 403));
        }


        $ids     = isset($request['ids']) ? ($request['ids']) : [];
        $ids     = is_array($ids) ? array_filter(array_map('absint', $ids)) : [];


        $response = [];
        $deleted = 0;



        if (!empty($ids)) {
            foreach ($ids as $id) {
                if (wp_delete_post($id, false)) {
                    $deleted++;
                }
            }
        }

        $response['success'] = true;
        $response['deleted'] = $deleted;


        // if ($inserted) {
        //     $response['id'] = $inserted;
        //     $response['success'] = true;
        // }

        // if (!$inserted) {
        //     $response['errors'] = true;
        // }

        die(wp_json_encode($response));
    }
    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    /**
     * Permanently delete media items, files included (staff).
     *
     * Body: { ids: [..] }. Only attachments are deleted: this used to accept
     * any signed-in user and wp_delete_post() any id, so a customer's token
     * could delete products, orders' posts or pages. Ids that are not
     * attachments are skipped and reported.
     *
     * Response: { success, deleted: [..], skipped: [..] }.
     *
     * @param WP_REST_Request $request Post data.
     */
    public function delete_medias($request)
    {
        $auth = $this->license_request_user($request);
        if (is_wp_error($auth)) return $auth;
        if (!$auth['is_staff']) {
            return new WP_Error('forbidden', 'Only store staff can delete media', array('status' => 403));
        }

        $ids = isset($request['ids']) ? array_unique(array_filter(array_map('absint', (array) $request['ids']))) : [];

        $deleted = [];
        $skipped = [];

        foreach ($ids as $id) {
            if (get_post_type($id) !== 'attachment') {
                $skipped[] = $id;
                continue;
            }
            /* Backups left by the image editor's "Replace" (save_media_edit). */
            $backups = get_post_meta($id, '_cstore_edit_backups', true);
            if (is_array($backups)) {
                $basedir = trailingslashit(wp_get_upload_dir()['basedir']);
                foreach ($backups as $backup) {
                    if (!empty($backup['file'])) wp_delete_file($basedir . $backup['file']);
                }
            }
            if (wp_delete_attachment($id, true)) {
                $deleted[] = $id;
            } else {
                $skipped[] = $id;
            }
        }

        die(wp_json_encode([
            'success' => true,
            'deleted' => array_values($deleted),
            'skipped' => array_values($skipped),
        ]));
    }






    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function delete_users($request)
    {
        $token = $request->get_header('Authorization');


        if (!$token) {
            return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        }

        // Remove "Bearer " prefix if present
        $token = str_replace('Bearer ', '', $token);

        // Decode the token
        try {
            $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        } catch (Exception $e) {
            return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        }


        //Get user by ID
        // $user = get_user_by('id', $decoded_token->sub);



        $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        if (!$user_id) {
            return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        }


        /*
            Any valid token used to be enough, so a customer could permanently
            delete any account that was not an administrator. Now:
             - an administrator may delete anyone but administrators;
             - a store manager may delete customers (and plain subscribers) only;
             - nobody deletes their own account here;
             - everyone else is refused.
        */
        $requester = get_user_by('id', $user_id);
        $requester_roles = $requester ? (array) $requester->roles : [];
        $is_admin = in_array('administrator', $requester_roles, true);
        $is_store_manager = in_array('store_manager', $requester_roles, true);

        if (!$is_admin && !$is_store_manager) {
            return new WP_Error('forbidden', 'You are not allowed to delete users', array('status' => 403));
        }

        $ids     = isset($request['ids']) ? ($request['ids']) : [];
        $ids     = is_array($ids) ? array_filter(array_map('absint', $ids)) : [];


        $response = [];
        $deleted = 0;
        $skipped = 0;



        if (!empty($ids)) {
            require_once(ABSPATH . 'wp-admin/includes/user.php');


            foreach ($ids as $id) {

                $user = get_user_by('id', $id);

                if (!$user || (int) $id === (int) $user_id) {
                    $skipped++;
                    continue;
                }

                $roles = (array) $user->roles;

                if (in_array('administrator', $roles, true)) {
                    $skipped++;
                    continue; // Skip deletion for administrators
                }

                /* A store manager's reach: accounts with no role but customer or subscriber. */
                if (!$is_admin && array_diff($roles, ['customer', 'subscriber'])) {
                    $skipped++;
                    continue;
                }

                if (wp_delete_user($id)) {
                    $deleted++;
                } else {
                    $skipped++;
                }
            }
        }

        $response['success'] = true;
        $response['deleted'] = $deleted;
        $response['skipped'] = $skipped;


        // if ($inserted) {
        //     $response['id'] = $inserted;
        //     $response['success'] = true;
        // }

        // if (!$inserted) {
        //     $response['errors'] = true;
        // }

        die(wp_json_encode($response));
    }








    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function duplicate_product($request)
    {
        $token = $request->get_header('Authorization');


        if (!$token) {
            return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        }

        // Remove "Bearer " prefix if present
        $token = str_replace('Bearer ', '', $token);

        // Decode the token
        try {
            $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        } catch (Exception $e) {
            return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        }


        //Get user by ID
        // $user = get_user_by('id', $decoded_token->sub);



        $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        if (!$user_id) {
            return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        }


        $user = get_user_by('id', $user_id);

        if (!$user) {
            return new WP_Error('user_not_found', 'User not found', array('status' => 404));
        }

        /* Any valid token used to be enough - a customer's too. Only the roles
           the Products menu is open to may. */
        if (!array_intersect(['administrator', 'store_manager'], (array) $user->roles)) {
            return new WP_Error('forbidden', 'You are not allowed to duplicate products', array('status' => 403));
        }

        $post_id     = isset($request['id']) ? absint($request['id']) : 0;

        /* It copied any post of any type - orders' notes, pages, other people's
           private posts. This screen only duplicates products. */
        if (!$post_id || get_post_type($post_id) !== 'cmb_product') {
            die(wp_json_encode(array('success' => false, 'message' => 'Product not found.')));
        }


        $response = [];

        if (!empty($post_id)) {


            $post = get_post($post_id);

            if (isset($post) && $post != null) {

                /*
                * new post data array
                */
                $args = array(
                    'comment_status' => $post->comment_status,
                    'ping_status'    => $post->ping_status,
                    'post_author'    => $user_id,
                    'post_content'   => $post->post_content,
                    'post_excerpt'   => $post->post_excerpt,
                    /* Left empty so WordPress gives the copy its own slug. */
                    'post_name'      => '',
                    'post_parent'    => $post->post_parent,
                    'post_password'  => $post->post_password,
                    'post_status'    => 'draft',
                    'post_title'     => $post->post_title . ' - Copy of #' . $post_id,
                    'post_type'      => $post->post_type,
                    'to_ping'        => $post->to_ping,
                    'menu_order'     => $post->menu_order
                );

                /*
                * insert the post by wp_insert_post() function
                */
                $new_post_id = wp_insert_post($args);

                if (!$new_post_id || is_wp_error($new_post_id)) {
                    die(wp_json_encode(array('success' => false, 'message' => 'The copy could not be created.')));
                }

                /*
                * get all current post terms ad set them to the new post draft
                */
                $taxonomies = get_object_taxonomies($post->post_type); // returns array of taxonomy names for post type, ex array("category", "post_tag");
                foreach ($taxonomies as $taxonomy) {
                    $post_terms = wp_get_object_terms($post_id, $taxonomy, array('fields' => 'slugs'));
                    wp_set_object_terms($new_post_id, $post_terms, $taxonomy, false);
                }

                /*
                * duplicate all post meta just in two SQL queries
                */
                // Copy post metadata
                $data = get_post_custom($post_id);
                foreach ($data as $key => $values) {
                    foreach ($values as $value) {
                        add_post_meta($new_post_id, $key, maybe_unserialize($value)); // it is important to unserialize data to avoid conflicts.
                    }
                }
            }
        }



        /*
           Prices, stock, SKU and variations live in cstore_products and
           cstore_products_variations, not post meta, so the copy used to have
           none of them. Copy them - but not the stock (the units are not
           doubled), the SKU (it has to stay unique) or the ratings.
        */
        if (!empty($new_post_id)) {
            global $wpdb;
            $table_products   = $wpdb->prefix . 'cstore_products';
            $table_variations = $wpdb->prefix . 'cstore_products_variations';

            $row = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table_products WHERE product_id = %d LIMIT 1", $post_id), ARRAY_A);

            if ($row) {
                unset($row['id'], $row['created_at'], $row['updated_at']);
                $row['product_id']  = (int) $new_post_id;
                $row['sku']         = '';
                $row['stock_count'] = 0;
                $row['stock_status'] = $row['stock_status'] === 'instock' ? 'outofstock' : $row['stock_status'];
                $row['total_rate']  = 0;
                $row['avg_rating']  = 0;
                $wpdb->insert($table_products, $row);
            }

            $variations = $wpdb->get_results($wpdb->prepare("SELECT * FROM $table_variations WHERE product_id = %d", $post_id), ARRAY_A);

            foreach ((array) $variations as $variation) {
                unset($variation['id']);
                $variation['product_id']  = (int) $new_post_id;
                $variation['sku']         = '';
                $variation['stock_count'] = 0;
                $variation['stock_status'] = $variation['stock_status'] === 'instock' ? 'outofstock' : $variation['stock_status'];
                $wpdb->insert($table_variations, $variation);
            }

            $response['id'] = (int) $new_post_id;
        }

        $response['success'] = true;


        // if ($inserted) {
        //     $response['id'] = $inserted;
        //     $response['success'] = true;
        // }

        // if (!$inserted) {
        //     $response['errors'] = true;
        // }

        die(wp_json_encode($response));
    }
    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function get_post_type_objects($request)
    {
        global $wp_post_types;
        $postTypes = [];
        $post_types_all = get_post_types('', 'names');
        foreach ($post_types_all as $post_type) {
            $obj = $wp_post_types[$post_type];
            $postTypes[] = $post_type;
        }
        $post_types =  (!empty($request['postTypes'])) ? $request['postTypes'] : $postTypes;
        $search = isset($request['search']) ? $request['search'] : '';
        $taxonomies = get_object_taxonomies($post_types);
        $terms = [];
        $taxonomiesArr = [];
        foreach ($taxonomies as $taxonomy) {
            $taxDetails = get_taxonomy($taxonomy);
            $taxonomiesArr[] = ['label' => $taxDetails->label, 'value' => $taxonomy];
        }
        die(wp_json_encode($taxonomiesArr));
    }


    /**
     * Return terms for taxonomy.
     *
     * @since 1.0.0
     *
     * @param WP_REST_Request $tax_data The tax data.
     */
    public function get_post_types($request)
    {

        $args = array(
            'public'   => true,
        );

        global $wp_post_types;
        $post_types = [];
        $post_types_all = get_post_types($args, 'names');



        foreach ($post_types_all as $post_type) {


            $obj = $wp_post_types[$post_type];
            $post_types[$post_type] = $obj->labels->singular_name;
        }
        die(wp_json_encode($post_types));
    }

    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    /**
     * Duplicate one media item (staff): the file is copied to a new name in the
     * same folder and gets its own attachment, so deleting either one never
     * removes the other's file.
     *
     * This used to accept any signed-in user and copy any post id, and for
     * media it made a "draft" attachment (hidden from the library) whose
     * _wp_attached_file pointed at the original file - deleting that copy
     * deleted the original's file too.
     *
     * Body: { id }. Response: { success, id } (the new attachment).
     *
     * @param WP_REST_Request $request Post data.
     */
    public function duplicate_media($request)
    {
        $auth = $this->license_request_user($request);
        if (is_wp_error($auth)) return $auth;
        if (!$auth['is_staff']) {
            return new WP_Error('forbidden', 'Only store staff can duplicate media', array('status' => 403));
        }

        $post_id = isset($request['id']) ? absint($request['id']) : 0;
        $post = $post_id ? get_post($post_id) : null;
        if (!$post || $post->post_type !== 'attachment') {
            return new WP_Error('not_found', 'Media not found', array('status' => 404));
        }

        $file = get_attached_file($post_id);
        if (!$file || !file_exists($file)) {
            return new WP_Error('file_missing', 'The file of this media item is missing', array('status' => 404));
        }

        $dir = dirname($file);
        $new_file = $dir . '/' . wp_unique_filename($dir, wp_basename($file));
        if (!@copy($file, $new_file)) {
            return new WP_Error('copy_failed', 'Could not copy the file', array('status' => 500));
        }

        $new_id = wp_insert_attachment([
            'post_author'    => $auth['user']->ID,
            'post_title'     => $post->post_title . ' - Copy of #' . $post_id,
            'post_content'   => $post->post_content,
            'post_excerpt'   => $post->post_excerpt,
            'post_mime_type' => $post->post_mime_type,
            'post_status'    => 'inherit',
        ], $new_file, 0, true);

        if (is_wp_error($new_id)) {
            @unlink($new_file);
            return new WP_Error('insert_failed', $new_id->get_error_message(), array('status' => 500));
        }

        /* Alt text, the restricted flag and other plugin meta come along;
           WordPress's own file meta is made fresh for the new file. */
        $skip = ['_wp_attached_file', '_wp_attachment_metadata', '_wp_attachment_backup_sizes', '_edit_lock', '_edit_last'];
        foreach (get_post_custom($post_id) as $key => $values) {
            if (in_array($key, $skip, true)) continue;
            foreach ($values as $value) {
                add_post_meta($new_id, $key, wp_slash(maybe_unserialize($value)));
            }
        }

        if (!function_exists('wp_generate_attachment_metadata')) {
            require_once ABSPATH . 'wp-admin/includes/image.php';
        }
        wp_update_attachment_metadata($new_id, wp_generate_attachment_metadata($new_id, $new_file));

        die(wp_json_encode(['success' => true, 'id' => $new_id]));
    }









    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function update_product_bulk($request)
    {
        $token = $request->get_header('Authorization');



        if (!$token) {
            return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        }

        // Remove "Bearer " prefix if present
        $token = str_replace('Bearer ', '', $token);

        // Decode the token
        try {
            $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        } catch (Exception $e) {
            return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        }


        //Get user by ID
        // $user = get_user_by('id', $decoded_token->sub);


        $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        if (!$user_id) {
            return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        }

        $body = $request->get_body();

        // $body_arr = json_decode($body);
        $body_arr = json_decode($body, true);


        // $ids     = isset($request['ids']) ? ($request['ids']) : [];
        $ids = $request->get_param('ids');
        $post_title = $request->get_param('title');
        $post_content = $request->get_param('post_content');
        $post_excerpt = $request->get_param('post_excerpt');
        $post_status = $request->get_param('postStatus');
        $comment_status = $request->get_param('comment_status');
        $post_parent = $request->get_param('post_parent');
        $menu_order = $request->get_param('menu_order');
        $categories = $request->get_param('categories');
        $visibility = $request->get_param('visibility');
        $tags = $request->get_param('tags');
        $brands = $request->get_param('brands');


        $tags = $tags ? $tags : [];
        $brands = $brands ? $brands : [];
        $categories = $categories ? $categories : [];

        $featured = $request->get_param('featured');


        $categoryIds = [];
        foreach ($categories as $category) {
            $categoryIds[] = $category['term_id'];
        }

        $visibilityIds = [];
        foreach ($visibility as $visibility) {
            $visibilityIds[] = $visibility['term_id'];
        }




        $tagIds = [];
        foreach ($tags as $tag) {
            $tagIds[] = $tag['name'];
        }

        $brandIds = [];
        foreach ($brands as $brand) {
            $brandIds[] = $brand['term_id'];
        }


        $response = [];


        if (!empty($ids)) {

            foreach ($ids as $post_id) {
                //wp_delete_post($id, false);

                $postData = [];
                $postData['ID'] = $post_id;

                if (!empty($post_title)) {
                    $postData['post_title'] = $post_title;
                }
                if (!empty($post_content)) {
                    $postData['post_content'] = $post_content;
                }
                if (!empty($post_excerpt)) {
                    $postData['post_excerpt'] = $post_excerpt;
                }
                if (!empty($post_status)) {
                    $postData['post_status'] = $post_status;
                }
                if (!empty($comment_status)) {
                    $postData['comment_status'] = $comment_status;
                }
                if (!empty($post_status)) {
                    $postData['post_status'] = $post_status;
                }
                if (!empty($post_parent)) {
                    $postData['post_parent'] = $post_parent;
                }

                if (!empty($menu_order)) {
                    $postData['menu_order'] = $menu_order;
                }



                wp_update_post($postData);

                if (!empty($categoryIds)) {
                    wp_set_post_terms($post_id, $categoryIds, 'product_cat');
                }

                if (!empty($tagIds)) {
                    wp_set_post_terms($post_id, $tagIds, 'product_tag');
                }

                if (!empty($brandIds)) {
                    wp_set_post_terms($post_id, $brandIds, 'product_brand');
                }


                if (!empty($visibilityIds)) {
                    wp_set_post_terms($post_id, $visibilityIds, 'product_visibility');
                }


                $body_arr['id'] = $post_id;

                $ComboStoreProduct = new ComboStoreProduct();


                $ComboStoreProduct->update_product($body_arr);




                /* Only when the bulk form touched the star; false now un-features. */
                if (is_array($body_arr) && array_key_exists('featured', $body_arr)) {
                    $this->save_product_featured($post_id, $body_arr['featured']);
                }
            }
        }

        $response['success'] = true;


        // if ($inserted) {
        //     $response['id'] = $inserted;
        //     $response['success'] = true;
        // }

        // if (!$inserted) {
        //     $response['errors'] = true;
        // }

        die(wp_json_encode($response));
    }


    /**
     * Return Posts
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Post data.
     */
    public function email_export($request)
    {




        $token = $request->get_header('Authorization');


        if (!$token) {
            return new WP_Error('missing_token', 'Authorization token is required', array('status' => 401));
        }

        // Remove "Bearer " prefix if present
        $token = str_replace('Bearer ', '', $token);

        // Decode the token
        try {
            $decoded_token = JWT::decode($token, new Key(JWT_AUTH_SECRET_KEY, 'HS256'));
        } catch (Exception $e) {
            return new WP_Error('invalid_token', 'Invalid or expired token', array('status' => 401));
        }


        // Get user by ID
        // $user = get_user_by('id', $decoded_token->sub);



        $user_id = $decoded_token->sub ?? $decoded_token->user_id ?? $decoded_token->data->user->id ?? null;

        if (!$user_id) {
            return new WP_Error('invalid_token', 'User ID not found in token', array('status' => 401));
        }


        $task_id     = isset($request['task_id']) ? ($request['task_id']) : [];
        $queryPrams     = isset($request['queryPrams']) ? ($request['queryPrams']) : [];



        $ComboStoreExport = new ComboStoreExport();

        $url = $ComboStoreExport->export_combo_store_data($task_id, $queryPrams);

        $response['success'] = true;
        $response['file'] = esc_url_raw($url);

        // if ($inserted) {
        //     $response['id'] = $inserted;
        //     $response['success'] = true;
        // }

        // if (!$inserted) {
        //     $response['errors'] = true;
        // }

        die(wp_json_encode($response));
    }




    /**
     * Handle source links from scraper
     *
     * @since 1.0.0
     * @param WP_REST_Request $request Request data.
     */
    public function add_source_links($request)
    {
        $response = [];

        // Get the posted data
        $links = $request->get_json_params();

        if (empty($links) || !is_array($links)) {
            return new WP_Error('invalid_data', 'Invalid or empty data received', array('status' => 400));
        }

        global $wpdb;
        $table = $wpdb->prefix . "cstore_source_links";
        $datetime = current_time('mysql');

        // Prepare batch insert
        $values = [];
        $placeholders = [];
        $query_args = [];

        foreach ($links as $link) {
            if (!empty($link['link'])) {
                $placeholders[] = "(%s, %s, %s)";
                array_push(
                    $query_args,
                    $link['link'],
                    $link['target'],
                    $datetime
                );
            }
        }

        if (!empty($placeholders)) {
            $query = "INSERT INTO " . $table . " 
                     (link, target, datetime) 
                     VALUES " . implode(', ', $placeholders);

            $prepared_query = $wpdb->prepare($query, $query_args);
            $result = $wpdb->query($prepared_query);

            if ($result === false) {
                $response['success'] = false;
                $response['message'] = 'Failed to insert links';
            } else {
                $response['success'] = true;
                $response['message'] = 'Links saved successfully';
                $response['count'] = count($links);
            }
        } else {
            $response['success'] = false;
            $response['message'] = 'No valid links to insert';
        }

        return rest_ensure_response($response);
    }


    function convert_tax_query($data)
    {




        $tax_query = [
            'relation' => 'AND',
        ];

        foreach ($data as $group) {

            $group_query = [
                'relation' => $group['relation'] ?? 'OR',
            ];

            foreach ($group['collections'] ?? [] as $collection) {

                // Skip empty conditions
                if (
                    empty($collection['taxonomy']) ||
                    empty($collection['field']) ||
                    empty($collection['terms'])
                ) {
                    continue;
                }

                $condition = [
                    'taxonomy' => $collection['taxonomy'],
                    'field'    => $collection['field'],
                    'terms'    => $collection['terms'],
                ];

                // Add operator if available
                if (!empty($collection['operator'])) {
                    $condition['operator'] = $collection['operator'];
                }

                $group_query[] = $condition;
            }

            // Only add groups that have conditions
            if (count($group_query) > 1) {
                $tax_query[] = $group_query;
            }
        }

        return $tax_query;
    }
}


new ComboStoreRest();
