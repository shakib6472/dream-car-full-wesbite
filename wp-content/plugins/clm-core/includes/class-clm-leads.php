<?php
/**
 * Lead storage.
 *
 * @package CLM_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Owns the wp_clm_leads table: schema, writes and reads.
 */
class CLM_Leads {

	const DB_VERSION       = '1.0.0';
	const DB_VERSION_OPTION = 'clm_leads_db_version';

	/**
	 * Lead type => label.
	 *
	 * @var array<string, string>
	 */
	const TYPES = array(
		'contact' => 'Contact Message',
		'tradein' => 'Trade-In Valuation',
		'finance' => 'Financing Application',
	);

	/**
	 * Hook registration.
	 */
	public static function init() {
		add_action( 'admin_init', array( __CLASS__, 'maybe_upgrade' ) );
	}

	/**
	 * Fully-qualified table name.
	 *
	 * @return string
	 */
	public static function table() {
		global $wpdb;

		return $wpdb->prefix . 'clm_leads';
	}

	/**
	 * Create or update the table.
	 */
	public static function create_table() {
		global $wpdb;

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$table   = self::table();
		$collate = $wpdb->get_charset_collate();

		$sql = "CREATE TABLE {$table} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			type VARCHAR(20) NOT NULL DEFAULT 'contact',
			name VARCHAR(200) NOT NULL DEFAULT '',
			email VARCHAR(200) NOT NULL DEFAULT '',
			phone VARCHAR(50) NOT NULL DEFAULT '',
			payload LONGTEXT NULL,
			status VARCHAR(20) NOT NULL DEFAULT 'new',
			ip VARCHAR(100) NOT NULL DEFAULT '',
			created_at DATETIME NOT NULL DEFAULT '0000-00-00 00:00:00',
			PRIMARY KEY  (id),
			KEY type (type),
			KEY status (status),
			KEY created_at (created_at)
		) {$collate};";

		dbDelta( $sql );

		update_option( self::DB_VERSION_OPTION, self::DB_VERSION );
	}

	/**
	 * Run the schema when the stored version is behind.
	 */
	public static function maybe_upgrade() {
		if ( get_option( self::DB_VERSION_OPTION ) !== self::DB_VERSION ) {
			self::create_table();
		}
	}

	/**
	 * Store a lead.
	 *
	 * @param string               $type    One of self::TYPES.
	 * @param array<string, mixed> $payload Full submitted data.
	 * @return int|false Inserted ID, or false on failure.
	 */
	public static function insert( $type, $payload ) {
		global $wpdb;

		$type = isset( self::TYPES[ $type ] ) ? $type : 'contact';

		$inserted = $wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			self::table(),
			array(
				'type'       => $type,
				'name'       => sanitize_text_field( (string) ( $payload['name'] ?? $payload['fullName'] ?? '' ) ),
				'email'      => sanitize_email( (string) ( $payload['email'] ?? '' ) ),
				'phone'      => sanitize_text_field( (string) ( $payload['phone'] ?? '' ) ),
				'payload'    => wp_json_encode( $payload ),
				'status'     => 'new',
				'ip'         => self::client_ip(),
				'created_at' => current_time( 'mysql' ),
			),
			array( '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s' )
		);

		return $inserted ? (int) $wpdb->insert_id : false;
	}

	/**
	 * Read leads.
	 *
	 * @param array<string, mixed> $args type, per_page, page.
	 * @return object[]
	 */
	public static function get( $args = array() ) {
		global $wpdb;

		$args = wp_parse_args(
			$args,
			array(
				'type'     => '',
				'per_page' => 25,
				'page'     => 1,
			)
		);

		$table    = self::table();
		$per_page = max( 1, (int) $args['per_page'] );
		$offset   = ( max( 1, (int) $args['page'] ) - 1 ) * $per_page;

		if ( $args['type'] && isset( self::TYPES[ $args['type'] ] ) ) {
			return (array) $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$wpdb->prepare(
					"SELECT * FROM {$table} WHERE type = %s ORDER BY created_at DESC LIMIT %d OFFSET %d",
					$args['type'],
					$per_page,
					$offset
				)
			);
		}

		return (array) $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$wpdb->prepare(
				"SELECT * FROM {$table} ORDER BY created_at DESC LIMIT %d OFFSET %d",
				$per_page,
				$offset
			)
		);
	}

	/**
	 * Total lead count, optionally by type.
	 *
	 * @param string $type Lead type.
	 * @return int
	 */
	public static function count( $type = '' ) {
		global $wpdb;

		$table = self::table();

		if ( $type && isset( self::TYPES[ $type ] ) ) {
			return (int) $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE type = %s", $type )
			);
		}

		return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table}" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	/**
	 * Delete a lead.
	 *
	 * @param int $id Lead ID.
	 * @return bool
	 */
	public static function delete( $id ) {
		global $wpdb;

		return (bool) $wpdb->delete( self::table(), array( 'id' => (int) $id ), array( '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}

	/**
	 * Requesting IP, truncated to something reasonable.
	 *
	 * @return string
	 */
	protected static function client_ip() {
		$ip = isset( $_SERVER['REMOTE_ADDR'] )
			? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) )
			: '';

		return substr( $ip, 0, 100 );
	}
}
