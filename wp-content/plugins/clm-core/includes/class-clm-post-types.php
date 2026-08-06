<?php
/**
 * Vehicle post type and its taxonomies.
 *
 * @package CLM_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Registers the clm_vehicle post type and the six vehicle taxonomies.
 */
class CLM_Post_Types {

	const POST_TYPE = 'clm_vehicle';

	/**
	 * Taxonomy key => [ singular, plural, query var used in the inventory filters ].
	 *
	 * The query var deliberately matches the search params the original app used
	 * (make, model, body, fuel, drivetrain) so existing links keep working.
	 *
	 * @var array<string, array{0:string,1:string,2:string}>
	 */
	const TAXONOMIES = array(
		'clm_make'         => array( 'Make', 'Makes', 'make' ),
		'clm_model'        => array( 'Model', 'Models', 'model' ),
		'clm_body'         => array( 'Body Style', 'Body Styles', 'body' ),
		'clm_fuel'         => array( 'Fuel Type', 'Fuel Types', 'fuel' ),
		'clm_drivetrain'   => array( 'Drivetrain', 'Drivetrains', 'drivetrain' ),
		'clm_transmission' => array( 'Transmission', 'Transmissions', 'transmission' ),
	);

	/**
	 * Hook registration.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register_post_types' ) );
		add_action( 'init', array( __CLASS__, 'register_taxonomies' ) );
	}

	/**
	 * The clm_vehicle post type.
	 *
	 * Archive lives at /inventory/ and singles at /inventory/{slug}/, matching the
	 * URL structure of the site this replaces.
	 */
	public static function register_post_types() {
		$labels = array(
			'name'                  => __( 'Vehicles', 'clm-core' ),
			'singular_name'         => __( 'Vehicle', 'clm-core' ),
			'menu_name'             => __( 'Inventory', 'clm-core' ),
			'add_new'               => __( 'Add Vehicle', 'clm-core' ),
			'add_new_item'          => __( 'Add New Vehicle', 'clm-core' ),
			'edit_item'             => __( 'Edit Vehicle', 'clm-core' ),
			'new_item'              => __( 'New Vehicle', 'clm-core' ),
			'view_item'             => __( 'View Vehicle', 'clm-core' ),
			'view_items'            => __( 'View Inventory', 'clm-core' ),
			'search_items'          => __( 'Search Inventory', 'clm-core' ),
			'not_found'             => __( 'No vehicles found.', 'clm-core' ),
			'not_found_in_trash'    => __( 'No vehicles found in Trash.', 'clm-core' ),
			'all_items'             => __( 'All Vehicles', 'clm-core' ),
			'featured_image'        => __( 'Main Photo', 'clm-core' ),
			'set_featured_image'    => __( 'Set main photo', 'clm-core' ),
			'remove_featured_image' => __( 'Remove main photo', 'clm-core' ),
			'use_featured_image'    => __( 'Use as main photo', 'clm-core' ),
		);

		register_post_type(
			self::POST_TYPE,
			array(
				'labels'             => $labels,
				'public'             => true,
				'publicly_queryable' => true,
				'show_ui'            => true,
				'show_in_menu'       => true,
				'show_in_rest'       => true,
				'menu_position'      => 5,
				'menu_icon'          => 'dashicons-dashboard',
				'has_archive'        => 'inventory',
				'rewrite'            => array(
					'slug'       => 'inventory',
					'with_front' => false,
				),
				'hierarchical'       => false,
				'supports'           => array( 'title', 'editor', 'thumbnail', 'excerpt', 'revisions' ),
				'taxonomies'         => array_keys( self::TAXONOMIES ),
			)
		);
	}

	/**
	 * The six flat vehicle taxonomies.
	 */
	public static function register_taxonomies() {
		foreach ( self::TAXONOMIES as $key => $config ) {
			list( $singular, $plural, $query_var ) = $config;

			register_taxonomy(
				$key,
				array( self::POST_TYPE ),
				array(
					'labels'             => array(
						'name'          => $plural,
						'singular_name' => $singular,
						'search_items'  => sprintf( /* translators: %s: taxonomy plural label. */ __( 'Search %s', 'clm-core' ), $plural ),
						'all_items'     => sprintf( /* translators: %s: taxonomy plural label. */ __( 'All %s', 'clm-core' ), $plural ),
						'edit_item'     => sprintf( /* translators: %s: taxonomy singular label. */ __( 'Edit %s', 'clm-core' ), $singular ),
						'update_item'   => sprintf( /* translators: %s: taxonomy singular label. */ __( 'Update %s', 'clm-core' ), $singular ),
						'add_new_item'  => sprintf( /* translators: %s: taxonomy singular label. */ __( 'Add New %s', 'clm-core' ), $singular ),
						'new_item_name' => sprintf( /* translators: %s: taxonomy singular label. */ __( 'New %s Name', 'clm-core' ), $singular ),
						'menu_name'     => $plural,
					),
					'public'             => true,
					// Filtering happens through query args on the /inventory/ archive
					// (?make=Ford), exactly as before. Standalone term archives are off so
					// their rewrite rules cannot shadow /inventory/{vehicle-slug}/.
					'publicly_queryable' => false,
					'rewrite'            => false,
					'query_var'          => false,
					'hierarchical'       => false,
					'show_ui'            => true,
					'show_admin_column'  => in_array( $key, array( 'clm_make', 'clm_model', 'clm_body' ), true ),
					'show_in_rest'       => true,
				)
			);
		}
	}

	/**
	 * Taxonomy key for a filter query var, or empty string when unknown.
	 *
	 * @param string $query_var Public query var, e.g. "make".
	 * @return string
	 */
	public static function taxonomy_for_query_var( $query_var ) {
		foreach ( self::TAXONOMIES as $key => $config ) {
			if ( $config[2] === $query_var ) {
				return $key;
			}
		}

		return '';
	}
}
