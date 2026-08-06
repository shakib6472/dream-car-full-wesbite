<?php
/**
 * Theme-facing helper API.
 *
 * Templates should only ever talk to these functions, never to meta keys
 * directly — that keeps the theme swappable.
 *
 * @package CLM_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Every field of a vehicle, normalised and ready to print.
 *
 * @param int|WP_Post|null $post Vehicle post, defaults to the current one.
 * @return array<string, mixed>
 */
function clm_vehicle( $post = null ) {
	$post = get_post( $post );

	if ( ! $post || CLM_Post_Types::POST_TYPE !== $post->post_type ) {
		return array();
	}

	$price   = (int) get_post_meta( $post->ID, '_clm_price', true );
	$monthly = (int) get_post_meta( $post->ID, '_clm_monthly', true );

	$make  = clm_vehicle_term( $post->ID, 'clm_make' );
	$model = clm_vehicle_term( $post->ID, 'clm_model' );
	$year  = (int) get_post_meta( $post->ID, '_clm_year', true );
	$trim  = (string) get_post_meta( $post->ID, '_clm_trim', true );

	$features = get_post_meta( $post->ID, '_clm_features', true );

	return array(
		'id'           => $post->ID,
		'permalink'    => get_permalink( $post ),
		'year'         => $year,
		'make'         => $make,
		'model'        => $model,
		'trim'         => $trim,
		'headline'     => trim( sprintf( '%s %s %s', $year ? $year : '', $make, $model ) ),
		'full_name'    => trim( sprintf( '%s %s %s %s', $year ? $year : '', $make, $model, $trim ) ),
		'price'        => $price,
		'monthly'      => $monthly ? $monthly : clm_estimate_monthly( $price ),
		'mileage'      => (int) get_post_meta( $post->ID, '_clm_mileage', true ),
		'popularity'   => (int) get_post_meta( $post->ID, '_clm_popularity', true ),
		'transmission' => clm_vehicle_term( $post->ID, 'clm_transmission' ),
		'fuel'         => clm_vehicle_term( $post->ID, 'clm_fuel' ),
		'body_style'   => clm_vehicle_term( $post->ID, 'clm_body' ),
		'drivetrain'   => clm_vehicle_term( $post->ID, 'clm_drivetrain' ),
		'engine'       => (string) get_post_meta( $post->ID, '_clm_engine', true ),
		'exterior'     => (string) get_post_meta( $post->ID, '_clm_exterior', true ),
		'interior'     => (string) get_post_meta( $post->ID, '_clm_interior', true ),
		'vin'          => (string) get_post_meta( $post->ID, '_clm_vin', true ),
		'stock'        => (string) get_post_meta( $post->ID, '_clm_stock', true ),
		'description'  => $post->post_content,
		'features'     => is_array( $features ) ? $features : array(),
		'image'        => clm_vehicle_image( $post->ID, 'clm-card' ),
		'image_large'  => clm_vehicle_image( $post->ID, 'clm-hero' ),
	);
}

/**
 * First term name in a vehicle taxonomy.
 *
 * @param int    $post_id  Vehicle ID.
 * @param string $taxonomy Taxonomy key.
 * @return string
 */
function clm_vehicle_term( $post_id, $taxonomy ) {
	$terms = get_the_terms( $post_id, $taxonomy );

	if ( is_wp_error( $terms ) || empty( $terms ) ) {
		return '';
	}

	return $terms[0]->name;
}

/**
 * Featured image URL with a placeholder fallback.
 *
 * @param int    $post_id Vehicle ID.
 * @param string $size    Image size.
 * @return string
 */
function clm_vehicle_image( $post_id, $size = 'clm-card' ) {
	$url = get_the_post_thumbnail_url( $post_id, $size );

	if ( $url ) {
		return $url;
	}

	return get_theme_file_uri( 'assets/img/car-sedan.jpg' );
}

/**
 * Format a whole-dollar amount, e.g. 32995 -> "$32,995".
 *
 * @param float|int $amount Amount.
 * @return string
 */
function clm_money( $amount ) {
	return '$' . number_format( (float) $amount, 0, '.', ',' );
}

/**
 * Format a plain number with thousands separators.
 *
 * @param float|int $number Number.
 * @return string
 */
function clm_num( $number ) {
	return number_format( (float) $number, 0, '.', ',' );
}

/**
 * Standard amortised monthly payment.
 *
 * @param float $principal Amount financed.
 * @param float $apr       Annual rate as a percentage, e.g. 8.49.
 * @param int   $term      Number of monthly payments.
 * @return float
 */
function clm_amortise( $principal, $apr, $term ) {
	$principal = max( 0, (float) $principal );
	$term      = max( 1, (int) $term );

	if ( $apr <= 0 ) {
		return $principal / $term;
	}

	$monthly_rate = ( (float) $apr / 100 ) / 12;
	$growth       = pow( 1 + $monthly_rate, $term );
	$denominator  = $growth - 1;

	if ( $denominator <= 0 ) {
		return $principal / $term;
	}

	return $principal * ( ( $monthly_rate * $growth ) / $denominator );
}

/**
 * Advertised monthly estimate for a vehicle price, using the dealer defaults.
 *
 * @param int $price Vehicle price.
 * @return int
 */
function clm_estimate_monthly( $price ) {
	$price = (int) $price;

	if ( $price <= 0 ) {
		return 0;
	}

	$apr      = (float) clm_setting( 'default_apr', 8.49 );
	$term     = (int) clm_setting( 'default_term', 72 );
	$down_pct = (float) clm_setting( 'default_down_percent', 10 );

	$financed = $price * ( 1 - ( $down_pct / 100 ) );

	return (int) round( clm_amortise( $financed, $apr, $term ) );
}

/**
 * A dealership setting.
 *
 * @param string $key     Setting key.
 * @param mixed  $default Fallback when unset.
 * @return mixed
 */
function clm_setting( $key, $default = '' ) {
	return CLM_Settings::get( $key, $default );
}

/**
 * Echo an escaped dealership setting.
 *
 * @param string $key     Setting key.
 * @param mixed  $default Fallback when unset.
 */
function clm_the_setting( $key, $default = '' ) {
	echo esc_html( clm_setting( $key, $default ) );
}

/**
 * Phone number stripped to digits, for tel: links.
 *
 * @return string
 */
function clm_phone_href() {
	return 'tel:' . preg_replace( '/[^0-9+]/', '', (string) clm_setting( 'phone' ) );
}

/**
 * URL of the inventory archive.
 *
 * @param array<string, string> $args Optional query args.
 * @return string
 */
function clm_inventory_url( $args = array() ) {
	$base = get_post_type_archive_link( CLM_Post_Types::POST_TYPE );

	if ( ! $base ) {
		$base = home_url( '/inventory/' );
	}

	return $args ? add_query_arg( $args, $base ) : $base;
}

/**
 * Permalink of a page by its slug, falling back to the home page.
 *
 * @param string $slug Page slug.
 * @return string
 */
function clm_page_url( $slug ) {
	$page = get_page_by_path( $slug );

	return $page ? get_permalink( $page ) : home_url( '/' . ltrim( $slug, '/' ) );
}
