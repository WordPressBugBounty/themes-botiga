<?php
/**
 * Single Ajax Add to Cart
 *
 * @package Botiga
 */

/**
 * Track whether WooCommerce added a product during the single-product AJAX request.
 *
 * @since 2.5.3
 * @var bool
 */
$GLOBALS['botiga_single_ajax_add_to_cart_was_added'] = false;

/**
 * Check whether the current request uses Botiga's single-product AJAX endpoint.
 *
 * @since 2.5.3
 * @return bool
 */
function botiga_single_ajax_add_to_cart_is_request() {
	$wc_ajax = isset( $_GET['wc-ajax'] ) && is_string( $_GET['wc-ajax'] ) ? sanitize_text_field( wp_unslash( $_GET['wc-ajax'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

	return 'botiga_single_ajax_add_to_cart' === $wc_ajax;
}

/**
 * Record successful cart additions made through Botiga's single-product AJAX endpoint.
 *
 * @since 2.5.3
 * @return void
 */
function botiga_single_ajax_add_to_cart_track_success() {
	if ( ! botiga_single_ajax_add_to_cart_is_request() ) {
		return;
	}

	$GLOBALS['botiga_single_ajax_add_to_cart_was_added'] = true;
}
add_action( 'woocommerce_add_to_cart', 'botiga_single_ajax_add_to_cart_track_success' );

/**
 * Enqueue script.
 *
 * @return void
 */
function botiga_single_ajax_add_to_cart_script() {
	if ( ! is_product() ) {
		return;
	}

	$enable = get_theme_mod( 'single_ajax_add_to_cart', 0 );

	if ( empty( $enable ) ) {
		return;
	}

	if ( 'yes' !== get_option( 'woocommerce_enable_ajax_add_to_cart' ) ) {
		return;
	}

	wp_enqueue_script( 'botiga-single-ajax-add-to-cart', get_template_directory_uri() . '/assets/js/botiga-ajax-add-to-cart.min.js', array( 'jquery' ), BOTIGA_VERSION, true );
}
add_action( 'wp_enqueue_scripts', 'botiga_single_ajax_add_to_cart_script' );

/**
 * Handle single-product AJAX add to cart requests.
 *
 * @return void
 */
function botiga_single_ajax_add_to_cart() {
	WC_AJAX::get_refreshed_fragments();
}
add_action( 'wc_ajax_botiga_single_ajax_add_to_cart', 'botiga_single_ajax_add_to_cart' );
add_action( 'wc_ajax_nopriv_botiga_single_ajax_add_to_cart', 'botiga_single_ajax_add_to_cart' );

/**
 * Add notices and the add-to-cart result to the refreshed cart fragments.
 *
 * @param array $fragments Cart fragments.
 * @return array
 */
function botiga_single_ajax_add_to_cart_add_fragments( $fragments ) {
	if ( ! botiga_single_ajax_add_to_cart_is_request() ) {
		return $fragments;
	}

	$was_added = ! empty( $GLOBALS['botiga_single_ajax_add_to_cart_was_added'] );

	if ( ! $was_added && 0 === wc_notice_count( 'error' ) ) {
		wc_add_notice( __( 'Unable to add this product to your cart. Please try again.', 'botiga' ), 'error' );
	}

	$notices = wc_get_notices();

	if ( ! empty( $notices ) ) {
		ob_start();

		foreach ( $notices as $notice_type => $notice_data ) {
			wc_get_template( 'notices/' . $notice_type . '.php', array( 'notices' => array_filter( $notice_data ) ) );
		}

		$fragments['notices'] = ob_get_clean();
		wc_clear_notices();
	}

	$fragments['botiga_single_ajax_add_to_cart_error'] = $was_added ? '0' : '1';

	return $fragments;
}
add_filter( 'woocommerce_add_to_cart_fragments', 'botiga_single_ajax_add_to_cart_add_fragments' );
