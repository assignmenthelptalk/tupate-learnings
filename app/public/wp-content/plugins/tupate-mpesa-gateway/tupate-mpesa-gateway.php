<?php
/**
 * Plugin Name:       Tupate M-Pesa Gateway
 * Plugin URI:        https://tupate-learnings.local
 * Description:       WooCommerce payment gateway for Safaricom M-Pesa (Lipa na M-Pesa / Buy Goods) — Kenya.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      8.0
 * Author:            Tupate Learnings
 * License:           GPL-2.0-or-later
 * Text Domain:       tupate-mpesa
 * WC requires at least: 7.0
 * WC tested up to:      8.9
 */

defined( 'ABSPATH' ) || exit;

define( 'TUPATE_MPESA_VERSION', '1.0.0' );
define( 'TUPATE_MPESA_DIR',     plugin_dir_path( __FILE__ ) );
define( 'TUPATE_MPESA_URL',     plugin_dir_url( __FILE__ ) );

// Declare HPOS compatibility.
add_action( 'before_woocommerce_init', function () {
    if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
            'custom_order_tables',
            __FILE__,
            true
        );
    }
} );

// Register the gateway with WooCommerce.
add_filter( 'woocommerce_payment_gateways', function ( array $gateways ): array {
    $gateways[] = 'Tupate_WC_Gateway_Mpesa';
    return $gateways;
} );

// Load classes after WooCommerce is ready.
add_action( 'plugins_loaded', function () {
    if ( ! class_exists( 'WC_Payment_Gateway' ) ) {
        add_action( 'admin_notices', function () {
            echo '<div class="notice notice-error"><p>'
                . esc_html__( 'Tupate M-Pesa Gateway requires WooCommerce to be installed and active.', 'tupate-mpesa' )
                . '</p></div>';
        } );
        return;
    }

    require_once TUPATE_MPESA_DIR . 'includes/class-mpesa-api.php';
    require_once TUPATE_MPESA_DIR . 'includes/class-mpesa-webhook.php';
    require_once TUPATE_MPESA_DIR . 'includes/class-wc-gateway-mpesa.php';

    // Boot the webhook listener.
    Tupate_Mpesa_Webhook::init();
} );
