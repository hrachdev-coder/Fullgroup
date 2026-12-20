<?php
/**
 * Functions which enhance the theme by hooking into WordPress
 *
 * @package Full_group
 */

/**
 * Adds custom classes to the array of body classes.
 *
 * @param array $classes Classes for the body element.
 * @return array
 */
function full_group_body_classes( $classes ) {
	// Adds a class of hfeed to non-singular pages.
	if ( ! is_singular() ) {
		$classes[] = 'hfeed';
	}

	// Adds a class of no-sidebar when there is no sidebar present.
	if ( ! is_active_sidebar( 'sidebar-1' ) ) {
		$classes[] = 'no-sidebar';
	}

	return $classes;
}
add_filter( 'body_class', 'full_group_body_classes' );

/**
 * Add a pingback url auto-discovery header for single posts, pages, or attachments.
 */
function full_group_pingback_header() {
	if ( is_singular() && pings_open() ) {
		printf( '<link rel="pingback" href="%s">', esc_url( get_bloginfo( 'pingback_url' ) ) );
	}
}
add_action( 'wp_head', 'full_group_pingback_header' );

/**
 * Show the Armenian dram sign (֏) instead of "AMD" in prices.
 *
 * Runs at the latest priority so the Currency Switcher plugin
 * cannot put "AMD" back.
 *
 * @param string $symbol   Currency symbol.
 * @param string $currency Currency code.
 * @return string
 */
function full_group_amd_symbol( $symbol, $currency ) {
	if ( 'AMD' === $currency ) {
		return '֏';
	}

	return $symbol;
}
add_filter( 'woocommerce_currency_symbol', 'full_group_amd_symbol', PHP_INT_MAX, 2 );
