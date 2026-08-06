<?php
/**
 * Front-end form handling.
 *
 * Every form posts to admin-post.php, is nonce-checked and honeypot-screened,
 * then stored as a lead and emailed to the dealership.
 *
 * @package CLM_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Contact, trade-in and financing application handlers.
 */
class CLM_Forms {

	/**
	 * Financing fields that are never written to the database unless the
	 * dealership explicitly opts in on the settings screen.
	 *
	 * @var string[]
	 */
	const SENSITIVE_FIELDS = array( 'ssn', 'dl' );

	/**
	 * Financing application field names, grouped as they appear on the form.
	 *
	 * @var array<string, string[]>
	 */
	const FINANCE_FIELDS = array(
		'applicant'  => array( 'fullName', 'dob', 'ssn', 'dl', 'dlState', 'dlExp', 'phone', 'email', 'address', 'city', 'state', 'zip', 'residence' ),
		'employment' => array( 'employer', 'position', 'employLength', 'income', 'employerPhone' ),
		'references' => array( 'refName', 'refPhone', 'refRelationship' ),
		'additional' => array( 'otherIncome', 'otherExpenses', 'hearAbout', 'bestTime' ),
		'housing'    => array( 'housing', 'housingPayment' ),
		'structure'  => array( 'vehicleInterest', 'vehiclePrice', 'downPayment', 'term', 'frequency' ),
		'declaration' => array( 'signature', 'signDate' ),
	);

	/**
	 * Hook registration.
	 */
	public static function init() {
		foreach ( array( 'contact', 'tradein', 'finance' ) as $form ) {
			add_action( 'admin_post_clm_' . $form, array( __CLASS__, 'handle_' . $form ) );
			add_action( 'admin_post_nopriv_clm_' . $form, array( __CLASS__, 'handle_' . $form ) );
		}

		add_action( 'wp_ajax_clm_tradein', array( __CLASS__, 'handle_tradein_ajax' ) );
		add_action( 'wp_ajax_nopriv_clm_tradein', array( __CLASS__, 'handle_tradein_ajax' ) );
	}

	/**
	 * Nonce + honeypot gate shared by every handler.
	 *
	 * @param string $action Nonce action.
	 * @return bool
	 */
	protected static function passes_checks( $action ) {
		$nonce = isset( $_POST['clm_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['clm_nonce'] ) ) : '';

		if ( ! wp_verify_nonce( $nonce, $action ) ) {
			return false;
		}

		// Honeypot: a real browser leaves this empty because it is visually hidden.
		$trap = isset( $_POST['clm_website'] ) ? trim( (string) wp_unslash( $_POST['clm_website'] ) ) : '';

		return '' === $trap;
	}

	/**
	 * Read and sanitise a posted field.
	 *
	 * @param string $key      Field name.
	 * @param bool   $textarea Preserve line breaks.
	 * @return string
	 */
	protected static function field( $key, $textarea = false ) {
		if ( ! isset( $_POST[ $key ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			return '';
		}

		$raw = wp_unslash( $_POST[ $key ] ); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized

		return $textarea ? sanitize_textarea_field( $raw ) : sanitize_text_field( $raw );
	}

	/**
	 * Read and sanitise a posted list of checkbox values.
	 *
	 * @param string $key Field name.
	 * @return string[]
	 */
	protected static function field_list( $key ) {
		if ( empty( $_POST[ $key ] ) || ! is_array( $_POST[ $key ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			return array();
		}

		$raw = wp_unslash( $_POST[ $key ] ); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized

		return array_values( array_map( 'sanitize_text_field', (array) $raw ) );
	}

	/**
	 * Send the visitor back where they came from.
	 *
	 * @param array<string, string> $args     Query args to append.
	 * @param string                $fragment Optional anchor.
	 */
	protected static function redirect_back( $args, $fragment = '' ) {
		$referer = wp_get_referer();
		$url     = $referer ? $referer : home_url( '/' );
		$url     = remove_query_arg( array( 'clm_sent', 'clm_error' ), $url );
		$url     = add_query_arg( $args, $url );

		if ( $fragment ) {
			$url .= '#' . $fragment;
		}

		wp_safe_redirect( $url );
		exit;
	}

	/**
	 * Email the dealership about a new lead.
	 *
	 * @param string               $type    Lead type.
	 * @param array<string, mixed> $payload Stored payload.
	 */
	protected static function notify( $type, $payload ) {
		$to = clm_setting( 'lead_email', get_option( 'admin_email' ) );

		if ( ! is_email( $to ) ) {
			return;
		}

		$label   = CLM_Leads::TYPES[ $type ] ?? __( 'Website Lead', 'clm-core' );
		$subject = sprintf(
			/* translators: 1: lead type label, 2: site name. */
			__( '[%1$s] New submission on %2$s', 'clm-core' ),
			$label,
			wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES )
		);

		$lines = array( $label, str_repeat( '=', strlen( $label ) ), '' );

		foreach ( $payload as $key => $value ) {
			if ( is_array( $value ) ) {
				$value = implode( ', ', $value );
			}

			if ( '' === trim( (string) $value ) ) {
				continue;
			}

			$lines[] = sprintf( '%s: %s', $key, $value );
		}

		$lines[] = '';
		$lines[] = sprintf( /* translators: %s: admin URL. */ __( 'Manage leads: %s', 'clm-core' ), admin_url( 'edit.php?post_type=' . CLM_Post_Types::POST_TYPE . '&page=clm-leads' ) );

		wp_mail( $to, $subject, implode( "\n", $lines ) );
	}

	/**
	 * Contact form.
	 */
	public static function handle_contact() {
		if ( ! self::passes_checks( 'clm_contact' ) ) {
			self::redirect_back( array( 'clm_error' => 'security' ), 'contact-form' );
		}

		$payload = array(
			'name'    => self::field( 'name' ),
			'phone'   => self::field( 'phone' ),
			'email'   => sanitize_email( self::field( 'email' ) ),
			'message' => self::field( 'message', true ),
		);

		if ( '' === $payload['name'] || ( '' === $payload['email'] && '' === $payload['phone'] ) ) {
			self::redirect_back( array( 'clm_error' => 'required' ), 'contact-form' );
		}

		CLM_Leads::insert( 'contact', $payload );
		self::notify( 'contact', $payload );

		self::redirect_back( array( 'clm_sent' => 'contact' ), 'contact-form' );
	}

	/**
	 * Trade-in valuation request, non-JavaScript path.
	 */
	public static function handle_tradein() {
		if ( ! self::passes_checks( 'clm_tradein' ) ) {
			self::redirect_back( array( 'clm_error' => 'security' ), 'trade-in' );
		}

		$payload = self::tradein_payload();

		CLM_Leads::insert( 'tradein', $payload );
		self::notify( 'tradein', $payload );

		self::redirect_back(
			array(
				'clm_sent'  => 'tradein',
				'clm_value' => (string) $payload['estimate'],
			),
			'trade-in'
		);
	}

	/**
	 * Trade-in valuation request, background path used when JavaScript has
	 * already shown the estimate.
	 */
	public static function handle_tradein_ajax() {
		if ( ! self::passes_checks( 'clm_tradein' ) ) {
			wp_send_json_error( array( 'message' => __( 'Security check failed.', 'clm-core' ) ), 403 );
		}

		$payload = self::tradein_payload();

		CLM_Leads::insert( 'tradein', $payload );
		self::notify( 'tradein', $payload );

		wp_send_json_success( array( 'estimate' => $payload['estimate'] ) );
	}

	/**
	 * Normalised trade-in submission.
	 *
	 * @return array<string, mixed>
	 */
	protected static function tradein_payload() {
		$vin = self::field( 'vin' );

		return array(
			'vin'      => $vin,
			'plate'    => self::field( 'plate' ),
			'details'  => self::field( 'details', true ),
			'name'     => self::field( 'name' ),
			'phone'    => self::field( 'phone' ),
			'email'    => sanitize_email( self::field( 'email' ) ),
			'estimate' => clm_tradein_estimate( $vin ),
		);
	}

	/**
	 * Financing application.
	 */
	public static function handle_finance() {
		if ( ! self::passes_checks( 'clm_finance' ) ) {
			self::redirect_back( array( 'clm_error' => 'security' ), 'application' );
		}

		$store_sensitive = '1' === (string) clm_setting( 'store_sensitive_ids', '0' );
		$payload         = array();

		foreach ( self::FINANCE_FIELDS as $fields ) {
			foreach ( $fields as $name ) {
				if ( in_array( $name, self::SENSITIVE_FIELDS, true ) && ! $store_sensitive ) {
					// Deliberately not stored. The applicant keeps these on the copy
					// they download or print, and supplies them in person.
					$payload[ $name ] = '[not stored]';
					continue;
				}

				$payload[ $name ] = self::field( $name, 'address' === $name );
			}
		}

		$payload['creditHistory'] = self::field_list( 'creditHistory' );
		$payload['agree']         = isset( $_POST['agree'] ) ? 'yes' : 'no'; // phpcs:ignore WordPress.Security.NonceVerification.Missing

		if ( '' === $payload['fullName'] ) {
			self::redirect_back( array( 'clm_error' => 'required' ), 'application' );
		}

		CLM_Leads::insert( 'finance', $payload );
		self::notify( 'finance', $payload );

		self::redirect_back( array( 'clm_sent' => 'finance' ), 'application' );
	}
}

/**
 * Instant trade-in estimate.
 *
 * Mirrors the arithmetic the previous site used so the figure a returning
 * visitor sees does not change. It is an indicative number only — the real
 * appraisal happens at the dealership.
 *
 * @param string $vin Submitted VIN.
 * @return int
 */
function clm_tradein_estimate( $vin ) {
	$vin = trim( (string) $vin );

	return 8500 + ( strlen( $vin ) % 7 ) * 1250;
}
