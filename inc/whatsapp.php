<?php
/**
 * WhatsApp order buttons.
 *
 * - "Պատվիրել WhatsApp-ով" button on every product page, with a ready message
 *   (product name, code, price, link) so the manager sees at once what is asked.
 * - Floating WhatsApp button on every page (bottom right).
 *
 * Number: Appearance → Customize → WhatsApp. Empty = buttons hidden.
 * Clicks are tracked in GA as `messenger_click` (see assets/scripts/analytics.js).
 *
 * @package Full_group
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Keep digits only (international format without +), e.g. 37495045150.
 */
function full_group_sanitize_whatsapp_number( $value ) {
	$digits = preg_replace( '/\D+/', '', (string) $value );

	// 095045150 → 37495045150 (local Armenian format).
	if ( 9 === strlen( $digits ) && '0' === $digits[0] ) {
		$digits = '374' . substr( $digits, 1 );
	}

	return ( strlen( $digits ) >= 8 && strlen( $digits ) <= 15 ) ? $digits : '';
}

function full_group_whatsapp_number() {
	return full_group_sanitize_whatsapp_number( get_theme_mod( 'full_group_whatsapp_number', '37495045150' ) );
}

/**
 * Customizer field.
 */
function full_group_whatsapp_customize_register( $wp_customize ) {
	$wp_customize->add_section(
		'full_group_whatsapp',
		array(
			'title'    => 'WhatsApp',
			'priority' => 161,
		)
	);

	$wp_customize->add_setting(
		'full_group_whatsapp_number',
		array(
			'default'           => '37495045150',
			'sanitize_callback' => 'full_group_sanitize_whatsapp_number',
			'transport'         => 'refresh',
		)
	);

	$wp_customize->add_control(
		'full_group_whatsapp_number',
		array(
			'label'       => 'WhatsApp համար',
			'description' => 'Օրինակ՝ 37495045150 (առանց +-ի և բացատների)։ Դատարկ թողնելու դեպքում WhatsApp կոճակները թաքցված են։',
			'section'     => 'full_group_whatsapp',
			'type'        => 'text',
		)
	);
}
add_action( 'customize_register', 'full_group_whatsapp_customize_register' );

/**
 * Ready-to-send message text.
 */
function full_group_whatsapp_message() {
	if ( function_exists( 'is_product' ) && is_product() ) {
		$product = wc_get_product( get_queried_object_id() );

		if ( $product ) {
			$lines   = array( 'Բարև Ձեզ, ցանկանում եմ պատվիրել՝' );
			$lines[] = $product->get_name();

			if ( $product->get_sku() ) {
				$lines[] = 'Կոդ՝ ' . $product->get_sku();
			}

			$price = (float) wc_get_price_to_display( $product );
			if ( $price > 0 ) {
				$lines[] = 'Գին՝ ' . number_format( $price, 0, '.', ',' ) . ' ֏';
			}

			$lines[] = get_permalink( $product->get_id() );

			return implode( "\n", $lines );
		}
	}

	return 'Բարև Ձեզ, հարց ունեմ fullgroup.am կայքից';
}

function full_group_whatsapp_url() {
	$number = full_group_whatsapp_number();

	if ( '' === $number ) {
		return '';
	}

	return 'https://wa.me/' . $number . '?text=' . rawurlencode( full_group_whatsapp_message() );
}

function full_group_whatsapp_icon() {
	return '<svg class="fg-wa-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path fill="currentColor" d="M17.47 14.38c-.3-.15-1.76-.87-2.03-.97-.27-.1-.47-.15-.67.15-.2.3-.77.97-.94 1.17-.17.2-.35.22-.64.07-.3-.15-1.26-.46-2.39-1.48-.88-.79-1.48-1.76-1.65-2.06-.17-.3-.02-.46.13-.6.13-.14.3-.35.45-.52.15-.17.2-.3.3-.5.1-.2.05-.37-.02-.52-.08-.15-.67-1.6-.92-2.2-.24-.58-.49-.5-.67-.51h-.57c-.2 0-.52.07-.79.37-.27.3-1.04 1.02-1.04 2.48s1.07 2.88 1.21 3.08c.15.2 2.1 3.2 5.08 4.49.71.31 1.26.49 1.7.63.71.22 1.36.19 1.87.12.57-.09 1.76-.72 2.01-1.41.25-.7.25-1.29.17-1.41-.07-.13-.27-.2-.57-.35zM12.04 21.5h-.01a9.45 9.45 0 0 1-4.82-1.32l-.35-.21-3.58.94.96-3.49-.23-.36a9.43 9.43 0 0 1-1.45-5.03c0-5.22 4.25-9.47 9.48-9.47 2.53 0 4.91.99 6.7 2.78a9.4 9.4 0 0 1 2.77 6.7c0 5.22-4.25 9.46-9.47 9.46zm8.06-17.53A11.33 11.33 0 0 0 12.04.63C5.76.63.65 5.74.65 12.02c0 2.01.52 3.97 1.52 5.69L.55 23.6l6.04-1.58a11.36 11.36 0 0 0 5.44 1.39h.01c6.28 0 11.39-5.11 11.39-11.39 0-3.04-1.18-5.9-3.33-8.05z"/></svg>';
}

/**
 * Button inside the product phone box (called from full_group_product_phone_button()).
 */
function full_group_whatsapp_product_button() {
	$url = full_group_whatsapp_url();

	if ( '' === $url ) {
		return;
	}

	printf(
		'<a href="%1$s" class="fg-wa-button" target="_blank" rel="noopener">%2$s<span>Պատվիրել WhatsApp-ով</span></a>',
		esc_url( $url ),
		full_group_whatsapp_icon() // phpcs:ignore WordPress.Security.EscapeOutput -- static SVG.
	);
}

/**
 * Floating button on all pages.
 */
function full_group_whatsapp_floating_button() {
	$url = full_group_whatsapp_url();

	if ( '' === $url || is_admin() ) {
		return;
	}

	printf(
		'<a href="%1$s" class="fg-wa-float" target="_blank" rel="noopener" aria-label="Գրել WhatsApp-ով">%2$s</a>',
		esc_url( $url ),
		full_group_whatsapp_icon() // phpcs:ignore WordPress.Security.EscapeOutput -- static SVG.
	);
}
add_action( 'wp_footer', 'full_group_whatsapp_floating_button', 5 );

function full_group_whatsapp_styles() {
	if ( '' === full_group_whatsapp_number() ) {
		return;
	}

	$path = '/assets/styles/whatsapp.css';

	wp_enqueue_style(
		'full-group-whatsapp',
		get_template_directory_uri() . $path,
		array( 'full-group-style' ),
		(string) filemtime( get_template_directory() . $path )
	);
}
add_action( 'wp_enqueue_scripts', 'full_group_whatsapp_styles' );
