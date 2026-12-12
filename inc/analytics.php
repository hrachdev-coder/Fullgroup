<?php
/**
 * Google Analytics 4 (gtag.js) + lead event tracking.
 *
 * Measurement ID-ն դրվում է admin-ից՝
 * Արտաքին տեսք → Customize → Google Analytics (Appearance → Customize).
 *
 * Լոկալ (localhost) GA-ն անջատված է։ Լոկալ ստուգելու համար wp-config.php-ում ավելացրեք՝
 *     define( 'FULL_GROUP_GA_LOCAL', true );
 * Այդ դեպքում event-ները կերևան GA → Admin → DebugView-ում։
 *
 * @package Full_group
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Sanitize a GA4 Measurement ID (G-XXXXXXXXXX).
 */
function full_group_sanitize_ga_id( $value ) {
	$value = strtoupper( trim( (string) $value ) );
	return preg_match( '/^G-[A-Z0-9]{4,}$/', $value ) ? $value : '';
}

/**
 * Current Measurement ID, or '' if not set.
 */
function full_group_ga_id() {
	return full_group_sanitize_ga_id( get_theme_mod( 'full_group_ga_id', '' ) );
}

/**
 * Is this a local XAMPP copy?
 */
function full_group_ga_is_local() {
	$host = (string) wp_parse_url( home_url(), PHP_URL_HOST );
	return in_array( $host, array( 'localhost', '127.0.0.1', '::1' ), true )
		|| '.test' === substr( $host, -5 )
		|| '.local' === substr( $host, -6 );
}

/**
 * Should GA load on this request?
 */
function full_group_ga_enabled() {
	$enabled = true;

	if ( '' === full_group_ga_id() || is_admin() || is_customize_preview() ) {
		$enabled = false;
	}

	// Կայքի աշխատակիցներին (admin, editor, shop manager) չենք հաշվում։
	if ( $enabled && is_user_logged_in() && current_user_can( 'edit_posts' ) ) {
		$enabled = false;
	}

	if ( $enabled && full_group_ga_is_local() && ! ( defined( 'FULL_GROUP_GA_LOCAL' ) && FULL_GROUP_GA_LOCAL ) ) {
		$enabled = false;
	}

	return (bool) apply_filters( 'full_group_ga_enabled', $enabled );
}

/**
 * Customizer field.
 */
function full_group_ga_customize_register( $wp_customize ) {
	$wp_customize->add_section(
		'full_group_analytics',
		array(
			'title'    => 'Google Analytics',
			'priority' => 160,
		)
	);

	$wp_customize->add_setting(
		'full_group_ga_id',
		array(
			'default'           => '',
			'sanitize_callback' => 'full_group_sanitize_ga_id',
			'transport'         => 'refresh',
		)
	);

	$wp_customize->add_control(
		'full_group_ga_id',
		array(
			'label'       => 'Measurement ID',
			'description' => 'Օրինակ՝ G-ABC123XYZ9 (Google Analytics → Admin → Data streams)։ Դատարկ թողնելու դեպքում GA-ն անջատված է։',
			'section'     => 'full_group_analytics',
			'type'        => 'text',
			'input_attrs' => array( 'placeholder' => 'G-XXXXXXXXXX' ),
		)
	);
}
add_action( 'customize_register', 'full_group_ga_customize_register' );

/**
 * Page context passed to analytics.js (page type + product data).
 */
function full_group_ga_context() {
	$ctx = array(
		'currency'  => function_exists( 'get_woocommerce_currency' ) ? get_woocommerce_currency() : 'AMD',
		'page_type' => 'other',
	);

	if ( is_front_page() ) {
		$ctx['page_type'] = 'home';
	} elseif ( function_exists( 'is_product' ) && is_product() ) {
		$ctx['page_type'] = 'product';
	} elseif ( function_exists( 'is_product_category' ) && is_product_category() ) {
		$ctx['page_type'] = 'category';
	} elseif ( function_exists( 'is_shop' ) && is_shop() ) {
		$ctx['page_type'] = 'shop';
	} elseif ( is_search() ) {
		$ctx['page_type'] = 'search';
	} elseif ( is_page() ) {
		$ctx['page_type'] = 'page_' . get_post_field( 'post_name', get_queried_object_id() );
	}

	if ( 'product' === $ctx['page_type'] ) {
		$product = wc_get_product( get_queried_object_id() );

		if ( $product ) {
			$cats  = wp_get_post_terms( $product->get_id(), 'product_cat', array( 'fields' => 'names' ) );
			$price = wc_get_price_to_display( $product );

			$item = array(
				'item_id'       => $product->get_sku() ? $product->get_sku() : (string) $product->get_id(),
				'item_name'     => $product->get_name(),
				'item_category' => ( ! is_wp_error( $cats ) && ! empty( $cats ) ) ? $cats[0] : '',
				'price'         => $price ? (float) $price : 0,
			);

			$brand = $product->get_attribute( 'pa_brand' );
			if ( $brand ) {
				$item['item_brand'] = $brand;
			}

			$ctx['item'] = $item;
		}
	} elseif ( 'category' === $ctx['page_type'] ) {
		$term = get_queried_object();
		if ( $term && ! empty( $term->name ) ) {
			$ctx['category'] = $term->name;
		}
	}

	return $ctx;
}

/**
 * gtag.js snippet in <head>.
 */
function full_group_ga_head() {
	if ( ! full_group_ga_enabled() ) {
		return;
	}

	$id     = full_group_ga_id();
	$config = array();

	if ( full_group_ga_is_local() ) {
		$config['debug_mode'] = true;
	}
	?>
<!-- Google Analytics 4 -->
<script async src="https://www.googletagmanager.com/gtag/js?id=<?php echo esc_attr( $id ); ?>"></script>
<script>
window.dataLayer = window.dataLayer || [];
function gtag(){dataLayer.push(arguments);}
gtag('js', new Date());
gtag('config', <?php echo wp_json_encode( $id ); ?>, <?php echo wp_json_encode( (object) $config ); ?>);
</script>
	<?php
}
add_action( 'wp_head', 'full_group_ga_head', 1 );

/**
 * Event tracking script.
 */
function full_group_ga_scripts() {
	if ( ! full_group_ga_enabled() ) {
		return;
	}

	$path = '/assets/scripts/analytics.js';

	wp_enqueue_script(
		'full-group-analytics',
		get_template_directory_uri() . $path,
		array(),
		(string) filemtime( get_template_directory() . $path ),
		true
	);

	wp_add_inline_script(
		'full-group-analytics',
		'window.fgAnalytics = ' . wp_json_encode( full_group_ga_context() ) . ';',
		'before'
	);
}
add_action( 'wp_enqueue_scripts', 'full_group_ga_scripts' );
