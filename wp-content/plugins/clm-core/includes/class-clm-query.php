<?php
/**
 * Server-side inventory filtering and sorting.
 *
 * Reproduces the filter semantics of the site being replaced (src/lib/vehicle-filters.ts)
 * but as real SQL, so filtered results are crawlable and work without JavaScript.
 *
 * @package CLM_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Turns /inventory/?make=Ford&price=$25,000 into a WP_Query.
 */
class CLM_Query {

	/**
	 * Public query vars used by the inventory filters.
	 *
	 * @var string[]
	 */
	const FILTER_VARS = array( 'make', 'model', 'year', 'price', 'body', 'mileage', 'drivetrain', 'fuel' );

	/**
	 * Sort key => human label. Order defines the button order in the theme.
	 *
	 * @var array<string, string>
	 */
	const SORTS = array(
		'price-asc'  => 'Lowest Price',
		'price-desc' => 'Highest Price',
		'newest'     => 'Newest Arrivals',
		'mileage'    => 'Mileage',
		'popular'    => 'Popular Vehicles',
	);

	/**
	 * Hook registration.
	 */
	public static function init() {
		add_filter( 'query_vars', array( __CLASS__, 'register_query_vars' ) );
		add_action( 'pre_get_posts', array( __CLASS__, 'apply_to_archive' ) );
	}

	/**
	 * Whitelist our query vars.
	 *
	 * @param string[] $vars Existing query vars.
	 * @return string[]
	 */
	public static function register_query_vars( $vars ) {
		foreach ( self::FILTER_VARS as $var ) {
			$vars[] = $var;
		}

		$vars[] = 'sort';

		return $vars;
	}

	/**
	 * True when the value means "no filter" — matches the ANY() sentinel of the
	 * original app, which treated anything starting with "Any", plus the two
	 * placeholder labels, as unset.
	 *
	 * @param string $value Raw filter value.
	 * @return bool
	 */
	public static function is_any( $value ) {
		$value = trim( (string) $value );

		return '' === $value
			|| 0 === stripos( $value, 'any' )
			|| 'Max Price' === $value
			|| 'Max Mileage' === $value;
	}

	/**
	 * Upper price bound for a select caption such as "$25,000" or "$50,000+".
	 *
	 * @param string $value Caption.
	 * @return int|null Null means unbounded.
	 */
	public static function price_cap( $value ) {
		if ( false !== strpos( $value, '50,000' ) || false !== strpos( $value, '50000' ) ) {
			return null;
		}

		$digits = (int) preg_replace( '/[^0-9]/', '', $value );

		return $digits > 0 ? $digits : null;
	}

	/**
	 * Upper mileage bound for a caption such as "Under 50k" — the number is
	 * expressed in thousands.
	 *
	 * @param string $value Caption.
	 * @return int|null Null means unbounded.
	 */
	public static function mileage_cap( $value ) {
		$digits = (int) preg_replace( '/[^0-9]/', '', $value );

		return $digits > 0 ? $digits * 1000 : null;
	}

	/**
	 * Currently applied filters, keyed by query var.
	 *
	 * @return array<string, string>
	 */
	public static function active_filters() {
		$active = array();

		foreach ( self::FILTER_VARS as $var ) {
			$value = get_query_var( $var );

			if ( ! self::is_any( $value ) ) {
				$active[ $var ] = sanitize_text_field( wp_unslash( (string) $value ) );
			}
		}

		return $active;
	}

	/**
	 * Current sort key.
	 *
	 * @return string
	 */
	public static function active_sort() {
		$sort = sanitize_key( (string) get_query_var( 'sort' ) );

		return isset( self::SORTS[ $sort ] ) ? $sort : 'price-asc';
	}

	/**
	 * Build the tax_query / meta_query / orderby clauses for a filter set.
	 *
	 * @param array<string, string> $filters Filter values keyed by query var.
	 * @param string                $sort    Sort key.
	 * @return array<string, mixed> WP_Query argument fragment.
	 */
	public static function build_args( $filters, $sort = 'price-asc' ) {
		$args = array();

		$tax_query  = array();
		$meta_query = array();

		foreach ( $filters as $var => $value ) {
			if ( self::is_any( $value ) ) {
				continue;
			}

			$taxonomy = CLM_Post_Types::taxonomy_for_query_var( $var );

			if ( $taxonomy ) {
				// Accept either the term name ("Ford") or its slug ("ford"), so links
				// built by hand and links built from term data both resolve.
				$term = get_term_by( 'name', $value, $taxonomy );

				if ( ! $term ) {
					$term = get_term_by( 'slug', sanitize_title( $value ), $taxonomy );
				}

				$tax_query[] = array(
					'taxonomy' => $taxonomy,
					'field'    => 'term_id',
					'terms'    => $term ? array( $term->term_id ) : array( 0 ),
				);
				continue;
			}

			if ( 'year' === $var ) {
				$meta_query[] = array(
					'key'     => '_clm_year',
					'value'   => (int) $value,
					'compare' => '=',
					'type'    => 'NUMERIC',
				);
				continue;
			}

			if ( 'price' === $var ) {
				$cap = self::price_cap( $value );

				if ( null !== $cap ) {
					$meta_query[] = array(
						'key'     => '_clm_price',
						'value'   => $cap,
						'compare' => '<=',
						'type'    => 'NUMERIC',
					);
				}
				continue;
			}

			if ( 'mileage' === $var ) {
				$cap = self::mileage_cap( $value );

				if ( null !== $cap ) {
					$meta_query[] = array(
						'key'     => '_clm_mileage',
						'value'   => $cap,
						'compare' => '<=',
						'type'    => 'NUMERIC',
					);
				}
			}
		}

		if ( $tax_query ) {
			$tax_query['relation'] = 'AND';
			$args['tax_query']     = $tax_query; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
		}

		if ( $meta_query ) {
			$meta_query['relation'] = 'AND';
			$args['meta_query']     = $meta_query; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
		}

		return array_merge( $args, self::sort_args( $sort ) );
	}

	/**
	 * Orderby fragment for a sort key.
	 *
	 * @param string $sort Sort key.
	 * @return array<string, mixed>
	 */
	public static function sort_args( $sort ) {
		switch ( $sort ) {
			case 'price-desc':
				return array(
					'meta_key' => '_clm_price', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
					'orderby'  => 'meta_value_num',
					'order'    => 'DESC',
				);

			case 'newest':
				return array(
					'orderby' => 'date',
					'order'   => 'DESC',
				);

			case 'mileage':
				return array(
					'meta_key' => '_clm_mileage', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
					'orderby'  => 'meta_value_num',
					'order'    => 'ASC',
				);

			case 'popular':
				return array(
					'meta_key' => '_clm_popularity', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
					'orderby'  => 'meta_value_num',
					'order'    => 'DESC',
				);

			case 'price-asc':
			default:
				return array(
					'meta_key' => '_clm_price', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
					'orderby'  => 'meta_value_num',
					'order'    => 'ASC',
				);
		}
	}

	/**
	 * Apply filters and sorting to the main inventory archive query.
	 *
	 * @param WP_Query $query Query being prepared.
	 */
	public static function apply_to_archive( $query ) {
		if ( is_admin() || ! $query->is_main_query() ) {
			return;
		}

		if ( ! $query->is_post_type_archive( CLM_Post_Types::POST_TYPE ) ) {
			return;
		}

		foreach ( self::build_args( self::active_filters(), self::active_sort() ) as $key => $value ) {
			$query->set( $key, $value );
		}

		$query->set( 'posts_per_page', (int) apply_filters( 'clm_inventory_per_page', 24 ) );
	}

	/**
	 * Standalone vehicle query, used for the homepage grid and "similar vehicles".
	 *
	 * @param array<string, mixed> $args Overrides.
	 * @return WP_Query
	 */
	public static function get_vehicles( $args = array() ) {
		$defaults = array(
			'post_type'      => CLM_Post_Types::POST_TYPE,
			'post_status'    => 'publish',
			'posts_per_page' => 4,
			'no_found_rows'  => true,
		);

		$sort = isset( $args['sort'] ) ? $args['sort'] : 'price-asc';
		unset( $args['sort'] );

		return new WP_Query( array_merge( $defaults, self::sort_args( $sort ), $args ) );
	}

	/**
	 * Distinct select options for a filter, derived from published inventory.
	 *
	 * @param string $var Filter query var.
	 * @return string[]
	 */
	public static function options_for( $var ) {
		if ( 'price' === $var ) {
			return array( '$15,000', '$25,000', '$35,000', '$50,000+' );
		}

		if ( 'mileage' === $var ) {
			return array( 'Under 20k', 'Under 50k', 'Under 100k' );
		}

		if ( 'year' === $var ) {
			global $wpdb;

			$years = $wpdb->get_col(
				$wpdb->prepare(
					"SELECT DISTINCT pm.meta_value + 0 AS y
					 FROM {$wpdb->postmeta} pm
					 INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
					 WHERE pm.meta_key = %s AND p.post_type = %s AND p.post_status = 'publish'
					 ORDER BY y DESC",
					'_clm_year',
					CLM_Post_Types::POST_TYPE
				)
			);

			return array_values( array_filter( array_map( 'strval', (array) $years ) ) );
		}

		$taxonomy = CLM_Post_Types::taxonomy_for_query_var( $var );

		if ( ! $taxonomy ) {
			return array();
		}

		$terms = get_terms(
			array(
				'taxonomy'   => $taxonomy,
				'hide_empty' => true,
				'orderby'    => 'name',
			)
		);

		if ( is_wp_error( $terms ) ) {
			return array();
		}

		return wp_list_pluck( $terms, 'name' );
	}
}
