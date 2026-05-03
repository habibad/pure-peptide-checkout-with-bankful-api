<?php
/**
 * Plugin Name: Pure Peptides Checkout
 * Plugin URI:  https://purepeptides.com
 * Description: Custom checkout page design + Bankful payment gateway for Pure Peptides.
 * Version:     1.0.0
 * Author:      Pure Peptides
 * Text Domain: pp-checkout
 * Requires WooCommerce: yes
 */

if ( ! defined( 'ABSPATH' ) ) exit;

define( 'PP_CHECKOUT_VERSION', '1.0.0' );
define( 'PP_CHECKOUT_PATH',    plugin_dir_path( __FILE__ ) );
define( 'PP_CHECKOUT_URL',     plugin_dir_url( __FILE__ ) );

/* ── 1. Boot ───────────────────────────────────────── */
add_action( 'plugins_loaded', 'pp_checkout_init', 20 );
function pp_checkout_init() {
    if ( ! class_exists( 'WooCommerce' ) ) {
        add_action( 'admin_notices', function () {
            echo '<div class="error"><p><strong>Pure Peptides Checkout</strong> requires WooCommerce to be active.</p></div>';
        } );
        return;
    }

    // Load Bankful gateway
    require_once PP_CHECKOUT_PATH . 'includes/class-pp-bankful-gateway.php';

    // Load checkout template controller
    require_once PP_CHECKOUT_PATH . 'includes/class-pp-checkout-template.php';

    // Load admin settings page
    require_once PP_CHECKOUT_PATH . 'includes/class-pp-admin-settings.php';

    // Register gateway with WooCommerce
    add_filter( 'woocommerce_payment_gateways', 'pp_register_bankful_gateway' );
    function pp_register_bankful_gateway( $gateways ) {
        $gateways[] = 'PP_Bankful_Gateway';
        return $gateways;
    }

    // Enqueue frontend assets on checkout
    add_action( 'wp_enqueue_scripts', 'pp_checkout_enqueue' );
}

function pp_checkout_enqueue() {
    if ( ! is_checkout() ) return;

    wp_enqueue_style(
        'pp-checkout-style',
        PP_CHECKOUT_URL . 'assets/css/checkout.css',
        [],
        PP_CHECKOUT_VERSION
    );

    wp_enqueue_script(
        'pp-checkout-script',
        PP_CHECKOUT_URL . 'assets/js/checkout.js',
        [ 'jquery' ],
        PP_CHECKOUT_VERSION,
        true
    );

    wp_localize_script( 'pp-checkout-script', 'ppCheckout', [
        'ajaxUrl'   => admin_url( 'admin-ajax.php' ),
        'nonce'     => wp_create_nonce( 'pp_checkout_nonce' ),
        'currency'  => get_woocommerce_currency(),
        'homeUrl'   => home_url(),
    ] );
}

/* ── 2. Force custom template for checkout page ─────── */
add_filter( 'template_include', 'pp_checkout_template_include', 99 );
function pp_checkout_template_include( $template ) {
    if ( is_checkout() && ! is_order_received_page() ) {
        $custom = PP_CHECKOUT_PATH . 'templates/checkout.php';
        if ( file_exists( $custom ) ) {
            return $custom;
        }
    }
    return $template;
}

/* ── 3. Hide WP admin bar on checkout ───────────────── */
add_action( 'after_setup_theme', function () {
    if ( is_checkout() ) show_admin_bar( false );
} );

/* ── 4. Override WC order button text ───────────────── */
add_filter( 'woocommerce_order_button_text', function () {
    return '🔒  Complete order';
} );

/* ── 5. AJAX: Apply coupon from summary panel ────────── */
add_action( 'wp_ajax_pp_apply_coupon',        'pp_ajax_apply_coupon' );
add_action( 'wp_ajax_nopriv_pp_apply_coupon', 'pp_ajax_apply_coupon' );
function pp_ajax_apply_coupon() {
    check_ajax_referer( 'pp_checkout_nonce', 'nonce' );
    $code = sanitize_text_field( $_POST['coupon_code'] ?? '' );
    if ( ! $code ) wp_send_json_error( [ 'message' => 'No coupon code provided.' ] );

    $result = WC()->cart->apply_coupon( $code );
    if ( $result ) {
        WC()->cart->calculate_totals();
        wp_send_json_success( [
            'subtotal' => wc_price( WC()->cart->get_subtotal() ),
            'total'    => wc_price( WC()->cart->get_total( '' ) ),
            'discount' => wc_price( WC()->cart->get_discount_total() ),
        ] );
    } else {
        $notices = wc_get_notices( 'error' );
        $msg = ! empty( $notices ) ? wp_strip_all_tags( $notices[0]['notice'] ) : 'Invalid coupon.';
        wc_clear_notices();
        wp_send_json_error( [ 'message' => $msg ] );
    }
}