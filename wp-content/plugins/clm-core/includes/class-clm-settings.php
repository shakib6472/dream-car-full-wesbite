<?php
/**
 * Dealership settings — the single source of truth for business information.
 *
 * @package CLM_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Stores NAP data, finance defaults and lead routing in one option row.
 */
class CLM_Settings {

	const OPTION = 'clm_settings';
	const GROUP  = 'clm_settings_group';

	/**
	 * Cached option value.
	 *
	 * @var array<string, mixed>|null
	 */
	protected static $cache = null;

	/**
	 * Shipping defaults, matching the copy of the site being replaced.
	 *
	 * @return array<string, mixed>
	 */
	public static function defaults() {
		return array(
			'dealer_name'          => 'Crescent Line Motors',
			'legal_name'           => 'Crescent Line Motors LLC',
			'phone'                => '(800) 746-4014',
			'email'                => 'info@crescentlinemotorsllc.com',
			'street'               => '4405 Crescent Road',
			'city_state_zip'       => 'Irondale, Alabama 35210, USA',
			'hours_weekday'        => 'Mon – Sat: 9:00 AM – 7:00 PM',
			'hours_weekend'        => 'Sunday: Closed',
			'dealer_license'       => 'D036044811',
			'facebook_url'         => '',
			'instagram_url'        => '',
			'google_maps_url'      => '',
			'lender_badges'        => "Capital One Auto Finance\nIn-House Financing",
			'default_apr'          => '8.49',
			'default_term'         => '72',
			'default_down_percent' => '10',
			'default_tax_rate'     => '6.5',
			'lead_email'           => get_option( 'admin_email' ),
			'store_sensitive_ids'  => '0',
		);
	}

	/**
	 * Hook registration.
	 */
	public static function init() {
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_menu', array( __CLASS__, 'add_page' ) );
	}

	/**
	 * Write defaults for any key that has never been set.
	 */
	public static function install_defaults() {
		$current = get_option( self::OPTION, array() );
		$current = is_array( $current ) ? $current : array();

		update_option( self::OPTION, array_merge( self::defaults(), $current ) );
		self::$cache = null;
	}

	/**
	 * Read a single setting.
	 *
	 * @param string $key     Setting key.
	 * @param mixed  $default Fallback when the stored value is empty.
	 * @return mixed
	 */
	public static function get( $key, $default = '' ) {
		if ( null === self::$cache ) {
			$stored      = get_option( self::OPTION, array() );
			self::$cache = array_merge( self::defaults(), is_array( $stored ) ? $stored : array() );
		}

		if ( ! isset( self::$cache[ $key ] ) || '' === self::$cache[ $key ] ) {
			return '' !== $default ? $default : ( self::defaults()[ $key ] ?? '' );
		}

		return self::$cache[ $key ];
	}

	/**
	 * Setting split into non-empty trimmed lines.
	 *
	 * @param string $key Setting key.
	 * @return string[]
	 */
	public static function get_lines( $key ) {
		$raw   = (string) self::get( $key );
		$lines = preg_split( '/\r\n|\r|\n/', $raw );
		$lines = array_map( 'trim', (array) $lines );

		return array_values( array_filter( $lines, static fn( $line ) => '' !== $line ) );
	}

	/**
	 * Register the option and its fields.
	 */
	public static function register() {
		register_setting(
			self::GROUP,
			self::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize' ),
				'default'           => self::defaults(),
			)
		);
	}

	/**
	 * Sanitise the whole option payload.
	 *
	 * @param mixed $input Raw submitted value.
	 * @return array<string, mixed>
	 */
	public static function sanitize( $input ) {
		$input  = is_array( $input ) ? $input : array();
		$clean  = array();
		$urls   = array( 'facebook_url', 'instagram_url', 'google_maps_url' );
		$multi  = array( 'lender_badges' );
		$emails = array( 'email', 'lead_email' );

		foreach ( self::defaults() as $key => $default ) {
			$value = $input[ $key ] ?? $default;

			if ( in_array( $key, $urls, true ) ) {
				$clean[ $key ] = esc_url_raw( trim( (string) $value ) );
			} elseif ( in_array( $key, $emails, true ) ) {
				$clean[ $key ] = sanitize_email( (string) $value );
			} elseif ( in_array( $key, $multi, true ) ) {
				$clean[ $key ] = sanitize_textarea_field( (string) $value );
			} else {
				$clean[ $key ] = sanitize_text_field( (string) $value );
			}
		}

		self::$cache = null;

		return $clean;
	}

	/**
	 * Add the settings screen under the Inventory menu.
	 */
	public static function add_page() {
		add_submenu_page(
			'edit.php?post_type=' . CLM_Post_Types::POST_TYPE,
			__( 'Dealership Settings', 'clm-core' ),
			__( 'Settings', 'clm-core' ),
			'manage_options',
			'clm-settings',
			array( __CLASS__, 'render_page' )
		);
	}

	/**
	 * Settings screen markup.
	 */
	public static function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$sections = array(
			__( 'Business Information', 'clm-core' ) => array(
				'dealer_name'    => array( __( 'Dealership name', 'clm-core' ), 'text' ),
				'legal_name'     => array( __( 'Legal name', 'clm-core' ), 'text' ),
				'phone'          => array( __( 'Phone', 'clm-core' ), 'text' ),
				'email'          => array( __( 'Email', 'clm-core' ), 'email' ),
				'street'         => array( __( 'Street address', 'clm-core' ), 'text' ),
				'city_state_zip' => array( __( 'City, state, ZIP', 'clm-core' ), 'text' ),
				'hours_weekday'  => array( __( 'Weekday hours', 'clm-core' ), 'text' ),
				'hours_weekend'  => array( __( 'Weekend hours', 'clm-core' ), 'text' ),
				'dealer_license' => array( __( 'Dealer license #', 'clm-core' ), 'text' ),
			),
			__( 'Social Profiles', 'clm-core' ) => array(
				'facebook_url'    => array( __( 'Facebook URL', 'clm-core' ), 'url' ),
				'instagram_url'   => array( __( 'Instagram URL', 'clm-core' ), 'url' ),
				'google_maps_url' => array( __( 'Google Maps URL', 'clm-core' ), 'url' ),
			),
			__( 'Financing Defaults', 'clm-core' ) => array(
				'lender_badges'        => array( __( 'Lender badges (one per line)', 'clm-core' ), 'textarea' ),
				'default_apr'          => array( __( 'Default APR (%)', 'clm-core' ), 'text' ),
				'default_term'         => array( __( 'Default term (months)', 'clm-core' ), 'text' ),
				'default_down_percent' => array( __( 'Assumed down payment (%)', 'clm-core' ), 'text' ),
				'default_tax_rate'     => array( __( 'Default tax rate (%)', 'clm-core' ), 'text' ),
			),
			__( 'Leads', 'clm-core' ) => array(
				'lead_email'          => array( __( 'Notification email', 'clm-core' ), 'email' ),
				'store_sensitive_ids' => array( __( 'Store SSN and licence numbers in the database', 'clm-core' ), 'checkbox' ),
			),
		);
		?>
		<div class="wrap">
			<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>
			<p class="description">
				<?php esc_html_e( 'These values feed the header, footer, contact page and every policy page. Changing them here updates the whole site.', 'clm-core' ); ?>
			</p>

			<form action="options.php" method="post">
				<?php settings_fields( self::GROUP ); ?>

				<?php foreach ( $sections as $heading => $fields ) : ?>
					<h2><?php echo esc_html( $heading ); ?></h2>
					<table class="form-table" role="presentation">
						<tbody>
						<?php foreach ( $fields as $key => $config ) : ?>
							<?php
							list( $label, $type ) = $config;
							$value = self::get( $key );
							$name  = self::OPTION . '[' . $key . ']';
							?>
							<tr>
								<th scope="row">
									<label for="clm-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></label>
								</th>
								<td>
									<?php if ( 'textarea' === $type ) : ?>
										<textarea id="clm-<?php echo esc_attr( $key ); ?>"
											name="<?php echo esc_attr( $name ); ?>"
											rows="4" class="large-text code"><?php echo esc_textarea( $value ); ?></textarea>
									<?php elseif ( 'checkbox' === $type ) : ?>
										<input type="hidden" name="<?php echo esc_attr( $name ); ?>" value="0" />
										<label>
											<input type="checkbox" id="clm-<?php echo esc_attr( $key ); ?>"
												name="<?php echo esc_attr( $name ); ?>" value="1"
												<?php checked( '1', (string) $value ); ?> />
											<?php esc_html_e( 'Enabled', 'clm-core' ); ?>
										</label>
										<?php if ( 'store_sensitive_ids' === $key ) : ?>
											<p class="description">
												<?php esc_html_e( 'Off by default, and recommended. When off, Social Security and driver licence numbers are never written to the database — applicants keep them on their downloaded or printed copy instead.', 'clm-core' ); ?>
											</p>
										<?php endif; ?>
									<?php else : ?>
										<input type="<?php echo esc_attr( $type ); ?>"
											id="clm-<?php echo esc_attr( $key ); ?>"
											name="<?php echo esc_attr( $name ); ?>"
											value="<?php echo esc_attr( $value ); ?>"
											class="regular-text" />
									<?php endif; ?>
								</td>
							</tr>
						<?php endforeach; ?>
						</tbody>
					</table>
				<?php endforeach; ?>

				<?php submit_button(); ?>
			</form>
		</div>
		<?php
	}
}
