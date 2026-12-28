<?php
/*
 * Plugin Name: morkva Payment Gateway for LiqPay
 * Description: LiqPay Payment Gateway with callback by morkva
 * Version: 1.1.0
 * Requires at least: 5.2
 * Requires PHP: 7.4
 * Author: morkva
 * Author URI: https://morkva.co.ua
 * Text Domain: mrkv-liqpay-extended
 * WC requires at least: 5.4.0
 * WC tested up to: 11.3
 * Domain Path: /i18n
 * Requires Plugins: woocommerce
 * License: GPLv2
 * License URI: http://www.gnu.org/licenses/gpl-2.0.html
 */

defined( 'ABSPATH' ) || exit;

add_action( 'before_woocommerce_init', function() {
    if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', __FILE__, true );
    }
} );

define( 'LIQPAY_VERSION', '1.1.0' );
define( 'LIQPAY_PLUGIN_PATH', plugin_dir_path( __FILE__ ) );
define( 'LIQPAY_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'LIQPAY_PLUGIN_FILE_NAME', basename( __FILE__ ) );
define( 'LIQPAY_PLUGIN_NAME', plugin_basename( __DIR__ ) );

register_activation_hook( __FILE__, 'mrkv_liqpay_check_woocommerce_installed' );
add_action( 'plugins_loaded', 'mrkv_liqpay_true_load_plugin_textdomain', 11 );
add_action( 'wp_enqueue_scripts', 'mrkv_liqpay_styles_and_scripts_front' );

add_filter( 'woocommerce_payment_gateways', function ( $methods ) {
    if ( ! class_exists( 'WC_Payment_Gateway' ) ) {
        return $methods;
    }

    require_once LIQPAY_PLUGIN_PATH . 'includes/class-wc-gateway-morkva-liqpay.php';
    $methods[] = WC_Gateway_Morkva_Liqpay::class;
    return $methods;
} );

add_action( 'woocommerce_blocks_payment_method_type_registration', function ( $registry ) {
    if ( ! class_exists( \Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType::class ) ) {
        return;
    }

    require_once LIQPAY_PLUGIN_PATH . 'includes/blocks/class-wc-gateway-liqpay-blocks.php';
    $registry->register( new WC_Gateway_Morkva_Liqpay_Blocks() );
} );

add_action( 'init', function () {
    if ( ! wp_next_scheduled( 'mrkv_liqpay_delete_old_logs_event' ) ) {
        wp_schedule_event( time(), 'twicedaily', 'mrkv_liqpay_delete_old_logs_event' );
    }
} );

add_action( 'mrkv_liqpay_delete_old_logs_event', function () {
    require_once LIQPAY_PLUGIN_PATH . 'includes/class-mrkv-liqpay-logs.php';
    ( new MRKV_LIQPAY_LOGS() )->clean();
} );

add_action( 'mrkv_liqpay_settings_sidebar', function () {
    require_once LIQPAY_PLUGIN_PATH . 'includes/class-mrkv-liqpay-sidebar.php';
    ( new MRKV_LIQPAY_SIDEBAR() )->render();
} );

add_action( 'woocommerce_order_status_changed', function ( $order_id, $old_status, $new_status, $order ) {
    if ( 'morkva-liqpay' !== $order->get_payment_method() ) {
        return;
    }
    require_once LIQPAY_PLUGIN_PATH . 'includes/class-mrkv-liqpay-order-status.php';
    ( new MRKV_LIQPAY_ORDER_STATUS() )->mrkv_liqpay_finalize_hold( $order_id, $old_status, $new_status, $order );
}, 10, 4 );

if ( is_admin() ) {
    add_action( 'admin_enqueue_scripts', 'mrkv_liqpay_styles_and_scripts' );
    add_action( 'admin_menu', function () {
        require_once LIQPAY_PLUGIN_PATH . 'includes/class-morkva-liqpay-menu.php';
        ( new MorkvaLiqpayMenu() )->register_admin_menu();
    } );

    add_action( 'add_meta_boxes', function ( $screen, $post ) {
        if ( 'shop_order' !== $screen && ! ( $post instanceof WC_Order ) ) {
            return;
        }
        require_once LIQPAY_PLUGIN_PATH . 'includes/class-morkva-liqpay-orders.php';
        ( new MRKV_LIQPAY_ORDERS() )->mrkv_liqpay_add_meta_boxes( $screen, $post );
    }, 10, 2 );

    add_action( 'wp_ajax_mrkv_liqpay_cancel_payment_hold', function () {
        require_once LIQPAY_PLUGIN_PATH . 'includes/class-morkva-liqpay-orders.php';
        ( new MRKV_LIQPAY_ORDERS() )->mrkv_liqpay_cancel_payment_hold_func();
    } );

    add_action( 'wp_ajax_mrkv_liqpay_final_payment_hold', function () {
        require_once LIQPAY_PLUGIN_PATH . 'includes/class-morkva-liqpay-orders.php';
        ( new MRKV_LIQPAY_ORDERS() )->mrkv_liqpay_final_payment_hold_func();
    } );
}

function mrkv_liqpay_styles_and_scripts()
{
    if ( ! class_exists( 'WooCommerce' ) ) {
        return;
    }
    $section = filter_input( INPUT_GET, 'section', FILTER_DEFAULT );

    $allowed_sections = array( 'morkva-liqpay' );

    if ( in_array( $section, $allowed_sections, true ) ) {
        wp_enqueue_style('admin-mrkv-liqpay', LIQPAY_PLUGIN_URL . 'css/morkva-liqpay-admin.css', array(), LIQPAY_VERSION);
        wp_enqueue_script('admin-mrkv-liqpay', LIQPAY_PLUGIN_URL . 'js/admin/admin-mrkv-liqpay.js', array('jquery'), LIQPAY_VERSION, true);
    }
}

function mrkv_liqpay_styles_and_scripts_front()
{
    if ( class_exists( 'WooCommerce' ) && function_exists( 'is_checkout' ) && is_checkout() )
    {
        wp_enqueue_style('front-mrkv-liqpay', LIQPAY_PLUGIN_URL . 'css/morkva-liqpay-front.css', array(), LIQPAY_VERSION);
    }
}

function mrkv_liqpay_check_woocommerce_installed() {
    if ( ! class_exists( 'WooCommerce' ) ) {
        wp_die( wp_kses(
            __( '<a href="https://wordpress.org/plugins/woocommerce/">WooCommerce</a> is not installed. Please install and activate WooCommerce before activating this plugin.', 'mrkv-liqpay-extended' ),
            'mrkv-liqpay-extended'
        ), array( 'link' => array( 'href' => array() ) ) );
    }
}

function mrkv_liqpay_true_load_plugin_textdomain()
{
    $plugin_path = dirname( plugin_basename( __FILE__ ) ) . '/i18n/';
    // phpcs:ignore PluginCheck.CodeAnalysis.DiscouragedFunctions.load_plugin_textdomainFound
    load_plugin_textdomain( 'mrkv-liqpay-extended', false, $plugin_path );
}
