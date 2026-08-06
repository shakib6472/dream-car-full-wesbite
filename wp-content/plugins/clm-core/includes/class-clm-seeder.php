<?php
/**
 * One-time import of the launch inventory.
 *
 * Carries the four vehicles from the previous site into WordPress, photos and
 * all, so the dealership starts with real content instead of an empty archive.
 * Runs once; re-activating the plugin will not duplicate or overwrite anything.
 *
 * @package CLM_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Seeds vehicles, their taxonomy terms and their photos.
 */
class CLM_Seeder {

	const DONE_OPTION = 'clm_seed_complete';

	/**
	 * The launch inventory.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function vehicles() {
		return array(
			array(
				'slug'         => '2022-honda-accord-ex-l-sedan',
				'year'         => 2022,
				'make'         => 'Honda',
				'model'        => 'Accord',
				'trim'         => 'EX-L Sedan',
				'price'        => 24995,
				'monthly'      => 339,
				'mileage'      => 27150,
				'transmission' => 'Automatic',
				'fuel'         => 'Hybrid',
				'body'         => 'Sedan',
				'drivetrain'   => 'FWD',
				'engine'       => '2.0L Hybrid',
				'exterior'     => 'Modern Steel',
				'interior'     => 'Ivory Leather',
				'vin'          => '1HGCV3F58NA10233',
				'stock'        => 'CLM-1023',
				'popularity'   => 5,
				'arrival'      => 4,
				'image'        => 'car-sedan.jpg',
				'description'  => 'Low-mileage Accord Hybrid EX-L returning exceptional fuel economy. Leather seating, sunroof and the full Honda Sensing safety suite.',
				'features'     => array(
					'Honda Sensing driver assistance',
					'Leather-trimmed heated seats',
					'Power moonroof',
					'Wireless phone charging',
					'Dual-zone climate control',
					'Adaptive cruise control',
				),
			),
			array(
				'slug'         => '2021-ford-f-150-xlt-4x4',
				'year'         => 2021,
				'make'         => 'Ford',
				'model'        => 'F-150',
				'trim'         => 'XLT 4x4',
				'price'        => 32995,
				'monthly'      => 449,
				'mileage'      => 42350,
				'transmission' => 'Automatic',
				'fuel'         => 'Gasoline',
				'body'         => 'Truck',
				'drivetrain'   => '4x4',
				'engine'       => '3.5L V6 EcoBoost',
				'exterior'     => 'Agate Black',
				'interior'     => 'Charcoal Cloth',
				'vin'          => '1FTEW1EP8MFA10021',
				'stock'        => 'CLM-1021',
				'popularity'   => 4,
				'arrival'      => 3,
				'image'        => 'car-truck.jpg',
				'description'  => 'A one-owner XLT SuperCrew with the 3.5L EcoBoost, tow package and factory running boards. Fully serviced, new all-terrain tires and a clean history report on file.',
				'features'     => array(
					'Tow package with integrated brake controller',
					'Apple CarPlay & Android Auto',
					'Heated front seats',
					'Rear view camera with hitch assist',
					'Spray-in bedliner',
					'LED box lighting',
				),
			),
			array(
				'slug'         => '2020-jeep-grand-cherokee-laredo-4x4',
				'year'         => 2020,
				'make'         => 'Jeep',
				'model'        => 'Grand Cherokee',
				'trim'         => 'Laredo 4x4',
				'price'        => 26995,
				'monthly'      => 369,
				'mileage'      => 38720,
				'transmission' => 'Automatic',
				'fuel'         => 'Gasoline',
				'body'         => 'SUV',
				'drivetrain'   => '4x4',
				'engine'       => '3.6L V6 Pentastar',
				'exterior'     => 'Diamond Black',
				'interior'     => 'Black Leatherette',
				'vin'          => '1C4RJFAG3LC10488',
				'stock'        => 'CLM-1048',
				'popularity'   => 3,
				'arrival'      => 2,
				'image'        => 'car-suv.jpg',
				'description'  => 'Well-kept Laredo 4x4 with the Altitude appearance group, all-season floor liners and a full multi-point inspection completed in our service bay.',
				'features'     => array(
					'Selec-Terrain traction management',
					'8.4-inch Uconnect touchscreen',
					'Blind spot monitoring',
					'Power liftgate',
					'Remote start',
					'20-inch gloss black alloys',
				),
			),
			array(
				'slug'         => '2021-toyota-camry-se',
				'year'         => 2021,
				'make'         => 'Toyota',
				'model'        => 'Camry',
				'trim'         => 'SE',
				'price'        => 22495,
				'monthly'      => 309,
				'mileage'      => 31980,
				'transmission' => 'Automatic',
				'fuel'         => 'Gasoline',
				'body'         => 'Sedan',
				'drivetrain'   => 'FWD',
				'engine'       => '2.5L 4-Cylinder',
				'exterior'     => 'Predawn Grey',
				'interior'     => 'Black SofTex',
				'vin'          => '4T1G11AK4MU10877',
				'stock'        => 'CLM-1087',
				'popularity'   => 2,
				'arrival'      => 1,
				'image'        => 'car-camry.jpg',
				'description'  => 'Sport-tuned Camry SE with sport seats, 18-inch alloys and a documented dealer service history. An easy, efficient daily driver.',
				'features'     => array(
					'Toyota Safety Sense 2.5+',
					'Sport-tuned suspension',
					'8-inch touchscreen with CarPlay',
					'Dual-zone automatic climate',
					'18-inch machined alloys',
					'Blind spot monitor',
				),
			),
		);
	}

	/**
	 * Import the launch inventory, once.
	 */
	public static function run() {
		if ( get_option( self::DONE_OPTION ) ) {
			return;
		}

		// Taxonomies and the post type must exist before we can attach terms.
		CLM_Post_Types::register_post_types();
		CLM_Post_Types::register_taxonomies();

		foreach ( self::vehicles() as $vehicle ) {
			self::import( $vehicle );
		}

		update_option( self::DONE_OPTION, current_time( 'mysql' ) );
	}

	/**
	 * Create a single vehicle.
	 *
	 * @param array<string, mixed> $vehicle Vehicle definition.
	 * @return int Post ID, or 0 on failure.
	 */
	protected static function import( $vehicle ) {
		if ( get_page_by_path( $vehicle['slug'], OBJECT, CLM_Post_Types::POST_TYPE ) ) {
			return 0;
		}

		// Newer arrivals get more recent dates so "Newest Arrivals" sorts the way
		// it did before, where a higher arrival number meant a fresher listing.
		$days_ago  = ( 5 - (int) $vehicle['arrival'] ) * 6;
		$post_date = gmdate( 'Y-m-d H:i:s', strtotime( current_time( 'mysql', true ) . ' -' . $days_ago . ' days' ) );

		$post_id = wp_insert_post(
			array(
				'post_type'     => CLM_Post_Types::POST_TYPE,
				'post_status'   => 'publish',
				'post_title'    => sprintf( '%d %s %s', $vehicle['year'], $vehicle['make'], $vehicle['model'] ),
				'post_name'     => $vehicle['slug'],
				'post_content'  => $vehicle['description'],
				'post_excerpt'  => $vehicle['description'],
				'post_date_gmt' => $post_date,
				'post_date'     => get_date_from_gmt( $post_date ),
			),
			true
		);

		if ( is_wp_error( $post_id ) || ! $post_id ) {
			return 0;
		}

		$meta = array(
			'_clm_year'       => (int) $vehicle['year'],
			'_clm_trim'       => $vehicle['trim'],
			'_clm_price'      => (int) $vehicle['price'],
			'_clm_monthly'    => (int) $vehicle['monthly'],
			'_clm_mileage'    => (int) $vehicle['mileage'],
			'_clm_popularity' => (int) $vehicle['popularity'],
			'_clm_engine'     => $vehicle['engine'],
			'_clm_exterior'   => $vehicle['exterior'],
			'_clm_interior'   => $vehicle['interior'],
			'_clm_vin'        => $vehicle['vin'],
			'_clm_stock'      => $vehicle['stock'],
			'_clm_features'   => $vehicle['features'],
		);

		foreach ( $meta as $key => $value ) {
			update_post_meta( $post_id, $key, $value );
		}

		$terms = array(
			'clm_make'         => $vehicle['make'],
			'clm_model'        => $vehicle['model'],
			'clm_body'         => $vehicle['body'],
			'clm_fuel'         => $vehicle['fuel'],
			'clm_drivetrain'   => $vehicle['drivetrain'],
			'clm_transmission' => $vehicle['transmission'],
		);

		foreach ( $terms as $taxonomy => $name ) {
			wp_set_object_terms( $post_id, $name, $taxonomy, false );
		}

		$attachment_id = self::sideload_photo( $vehicle['image'], $post_id, $vehicle['slug'] );

		if ( $attachment_id ) {
			set_post_thumbnail( $post_id, $attachment_id );
		}

		return (int) $post_id;
	}

	/**
	 * Copy a bundled photo into the Media Library.
	 *
	 * @param string $filename Photo filename inside assets/seed/.
	 * @param int    $post_id  Vehicle to attach it to.
	 * @param string $slug     Slug used for the alt text and file name.
	 * @return int Attachment ID, or 0 on failure.
	 */
	protected static function sideload_photo( $filename, $post_id, $slug ) {
		$source = CLM_CORE_PATH . 'assets/seed/' . $filename;

		if ( ! file_exists( $source ) ) {
			return 0;
		}

		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		$upload = wp_upload_bits( $slug . '.jpg', null, file_get_contents( $source ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents

		if ( ! empty( $upload['error'] ) ) {
			return 0;
		}

		$attachment_id = wp_insert_attachment(
			array(
				'post_mime_type' => 'image/jpeg',
				'post_title'     => str_replace( '-', ' ', $slug ),
				'post_content'   => '',
				'post_status'    => 'inherit',
			),
			$upload['file'],
			$post_id
		);

		if ( is_wp_error( $attachment_id ) || ! $attachment_id ) {
			return 0;
		}

		wp_update_attachment_metadata(
			$attachment_id,
			wp_generate_attachment_metadata( $attachment_id, $upload['file'] )
		);

		update_post_meta( $attachment_id, '_wp_attachment_image_alt', str_replace( '-', ' ', $slug ) );

		return (int) $attachment_id;
	}
}
