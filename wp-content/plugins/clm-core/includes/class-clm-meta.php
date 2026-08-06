<?php
/**
 * Vehicle meta registration.
 *
 * @package CLM_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Declares every vehicle meta field once, so the metabox, the seeder, the
 * REST API and the theme all read from a single definition.
 */
class CLM_Meta {

	/**
	 * Field definitions keyed by meta key.
	 *
	 * type:  scalar type used for sanitising and for register_post_meta.
	 * label: admin label.
	 * group: metabox the field renders in.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function fields() {
		return array(
			'_clm_year'       => array(
				'type'  => 'integer',
				'label' => __( 'Year', 'clm-core' ),
				'group' => 'identity',
			),
			'_clm_trim'       => array(
				'type'  => 'string',
				'label' => __( 'Trim', 'clm-core' ),
				'group' => 'identity',
				'help'  => __( 'Shown under the vehicle title, e.g. "XLT 4x4".', 'clm-core' ),
			),
			'_clm_stock'      => array(
				'type'  => 'string',
				'label' => __( 'Stock #', 'clm-core' ),
				'group' => 'identity',
			),
			'_clm_vin'        => array(
				'type'  => 'string',
				'label' => __( 'VIN', 'clm-core' ),
				'group' => 'identity',
			),
			'_clm_price'      => array(
				'type'  => 'integer',
				'label' => __( 'Price ($)', 'clm-core' ),
				'group' => 'pricing',
			),
			'_clm_monthly'    => array(
				'type'  => 'integer',
				'label' => __( 'Monthly estimate ($)', 'clm-core' ),
				'group' => 'pricing',
				'help'  => __( 'Leave blank to calculate automatically from the price.', 'clm-core' ),
			),
			'_clm_mileage'    => array(
				'type'  => 'integer',
				'label' => __( 'Mileage (mi)', 'clm-core' ),
				'group' => 'pricing',
			),
			'_clm_popularity' => array(
				'type'  => 'integer',
				'label' => __( 'Popularity', 'clm-core' ),
				'group' => 'pricing',
				'help'  => __( 'Higher sorts first under "Popular Vehicles".', 'clm-core' ),
			),
			'_clm_engine'     => array(
				'type'  => 'string',
				'label' => __( 'Engine', 'clm-core' ),
				'group' => 'specs',
			),
			'_clm_exterior'   => array(
				'type'  => 'string',
				'label' => __( 'Exterior colour', 'clm-core' ),
				'group' => 'specs',
			),
			'_clm_interior'   => array(
				'type'  => 'string',
				'label' => __( 'Interior', 'clm-core' ),
				'group' => 'specs',
			),
			'_clm_features'   => array(
				'type'  => 'array',
				'label' => __( 'Features', 'clm-core' ),
				'group' => 'features',
				'help'  => __( 'One feature per line.', 'clm-core' ),
			),
		);
	}

	/**
	 * Hook registration.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register_meta' ) );
	}

	/**
	 * Register every field with core so REST and meta queries behave.
	 */
	public static function register_meta() {
		foreach ( self::fields() as $key => $field ) {
			if ( 'array' === $field['type'] ) {
				register_post_meta(
					CLM_Post_Types::POST_TYPE,
					$key,
					array(
						'type'              => 'array',
						'single'            => true,
						'show_in_rest'      => array(
							'schema' => array(
								'type'  => 'array',
								'items' => array( 'type' => 'string' ),
							),
						),
						'sanitize_callback' => array( __CLASS__, 'sanitize_list' ),
						'auth_callback'     => array( __CLASS__, 'can_edit' ),
					)
				);
				continue;
			}

			register_post_meta(
				CLM_Post_Types::POST_TYPE,
				$key,
				array(
					'type'              => $field['type'],
					'single'            => true,
					'show_in_rest'      => true,
					'sanitize_callback' => 'integer' === $field['type']
						? 'absint'
						: 'sanitize_text_field',
					'auth_callback'     => array( __CLASS__, 'can_edit' ),
				)
			);
		}
	}

	/**
	 * Sanitise a list of strings.
	 *
	 * @param mixed $value Raw value.
	 * @return string[]
	 */
	public static function sanitize_list( $value ) {
		if ( ! is_array( $value ) ) {
			return array();
		}

		$clean = array_map( 'sanitize_text_field', $value );
		$clean = array_filter( $clean, static fn( $line ) => '' !== trim( $line ) );

		return array_values( $clean );
	}

	/**
	 * Meta auth callback.
	 *
	 * @return bool
	 */
	public static function can_edit() {
		return current_user_can( 'edit_posts' );
	}
}
