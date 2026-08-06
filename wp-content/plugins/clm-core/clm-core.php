<?php
/**
 * Plugin Name:       Crescent Line Motors Core
 * Plugin URI:        https://crescentlinemotorsllc.com
 * Description:       Vehicle inventory, dealership settings and lead capture for Crescent Line Motors. Theme-independent — all data survives a theme change.
 * Version:           1.0.0
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Author:            Crescent Line Motors
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       clm-core
 *
 * @package CLM_Core
 */

defined( 'ABSPATH' ) || exit;

define( 'CLM_CORE_VERSION', '1.0.0' );
define( 'CLM_CORE_FILE', __FILE__ );
define( 'CLM_CORE_PATH', plugin_dir_path( __FILE__ ) );
define( 'CLM_CORE_URL', plugin_dir_url( __FILE__ ) );

require_once CLM_CORE_PATH . 'includes/helpers.php';
require_once CLM_CORE_PATH . 'includes/class-clm-post-types.php';
require_once CLM_CORE_PATH . 'includes/class-clm-meta.php';
require_once CLM_CORE_PATH . 'includes/class-clm-settings.php';
require_once CLM_CORE_PATH . 'includes/class-clm-query.php';
require_once CLM_CORE_PATH . 'includes/class-clm-leads.php';
require_once CLM_CORE_PATH . 'includes/class-clm-forms.php';
require_once CLM_CORE_PATH . 'includes/class-clm-seeder.php';

if ( is_admin() ) {
	require_once CLM_CORE_PATH . 'admin/class-clm-metaboxes.php';
	require_once CLM_CORE_PATH . 'admin/class-clm-admin-columns.php';
	require_once CLM_CORE_PATH . 'admin/class-clm-leads-screen.php';
}

/**
 * Boot every subsystem.
 */
function clm_core_bootstrap() {
	CLM_Post_Types::init();
	CLM_Meta::init();
	CLM_Settings::init();
	CLM_Query::init();
	CLM_Leads::init();
	CLM_Forms::init();

	if ( is_admin() ) {
		CLM_Metaboxes::init();
		CLM_Admin_Columns::init();
		CLM_Leads_Screen::init();
	}
}
add_action( 'plugins_loaded', 'clm_core_bootstrap' );

/**
 * Activation: register rewrite-bearing objects, create tables, seed demo inventory.
 */
function clm_core_activate() {
	CLM_Post_Types::register_post_types();
	CLM_Post_Types::register_taxonomies();
	CLM_Leads::create_table();
	CLM_Settings::install_defaults();
	CLM_Seeder::run();
	flush_rewrite_rules();
}
register_activation_hook( __FILE__, 'clm_core_activate' );

/**
 * Deactivation: only drop rewrite rules. Content and settings are never touched.
 */
function clm_core_deactivate() {
	flush_rewrite_rules();
}
register_deactivation_hook( __FILE__, 'clm_core_deactivate' );
