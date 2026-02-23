<?php
/**
 * Plugin Name:       Tupate Categories
 * Plugin URI:        https://tupate-learnings.local
 * Description:       Hierarchical category system for Tupate Learnings educational marketplace — creates WooCommerce product categories (by content type → grade) and subject product tags.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      8.0
 * Author:            Tupate Learnings
 * License:           GPL-2.0-or-later
 * Text Domain:       tupate-categories
 * WC requires at least: 8.0
 * WC tested up to:      8.9
 */

defined( 'ABSPATH' ) || exit;

define( 'TUPATE_CAT_VERSION', '1.0.0' );
define( 'TUPATE_CAT_DIR',     plugin_dir_path( __FILE__ ) );
define( 'TUPATE_CAT_URL',     plugin_dir_url( __FILE__ ) );
define( 'TUPATE_CAT_SETUP_OPTION', 'tupate_categories_setup_done' );

// HPOS compatibility declaration.
add_action( 'before_woocommerce_init', function () {
    if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
            'custom_order_tables',
            __FILE__,
            true
        );
    }
} );

// ─────────────────────────────────────────────────────────────────────────────
// Activation / deactivation hooks
// ─────────────────────────────────────────────────────────────────────────────

register_activation_hook( __FILE__, function () {
    // Flag that setup should run; actual insertion happens in admin_init
    // so WooCommerce taxonomies are guaranteed to be registered.
    update_option( TUPATE_CAT_SETUP_OPTION, '0' );
} );

register_deactivation_hook( __FILE__, function () {
    delete_transient( 'tupate_cat_stats' );
} );

// ─────────────────────────────────────────────────────────────────────────────
// Load classes & run deferred setup
// ─────────────────────────────────────────────────────────────────────────────

add_action( 'plugins_loaded', function () {
    if ( ! class_exists( 'WooCommerce' ) ) {
        add_action( 'admin_notices', function () {
            echo '<div class="notice notice-error"><p>'
                . esc_html__( 'Tupate Categories requires WooCommerce to be installed and active.', 'tupate-categories' )
                . '</p></div>';
        } );
        return;
    }

    require_once TUPATE_CAT_DIR . 'includes/class-category-hierarchy.php';
    require_once TUPATE_CAT_DIR . 'includes/class-tupate-categories.php';
    require_once TUPATE_CAT_DIR . 'includes/class-admin-display.php';

    Tupate_Admin_Display::init();
} );

// Run setup the first time an admin page loads after activation (ensures
// WooCommerce taxonomies such as product_cat are registered).
add_action( 'admin_init', function () {
    if ( get_option( TUPATE_CAT_SETUP_OPTION ) === '0' ) {
        if ( taxonomy_exists( 'product_cat' ) ) {
            $result = Tupate_Categories::get_instance()->create_all();
            update_option( TUPATE_CAT_SETUP_OPTION, '1' );

            // Show admin notice on next page load.
            set_transient( 'tupate_cat_activation_notice', $result, 60 );
        }
    }
} );

// Display the post-activation notice once.
add_action( 'admin_notices', function () {
    $result = get_transient( 'tupate_cat_activation_notice' );
    if ( ! $result ) {
        return;
    }
    delete_transient( 'tupate_cat_activation_notice' );

    $type = empty( $result['errors'] ) ? 'success' : 'warning';
    echo '<div class="notice notice-' . esc_attr( $type ) . ' is-dismissible"><p>'
        . sprintf(
            /* translators: 1: categories created, 2: tags created */
            esc_html__( 'Tupate Categories: created %1$d categories and %2$d subject tags successfully.', 'tupate-categories' ),
            (int) $result['categories_created'],
            (int) $result['tags_created']
        )
        . '</p>';

    if ( ! empty( $result['errors'] ) ) {
        echo '<ul style="margin:.4em 0 0 1em;list-style:disc;">';
        foreach ( $result['errors'] as $e ) {
            echo '<li>' . esc_html( $e ) . '</li>';
        }
        echo '</ul>';
    }

    echo '</div>';
} );
