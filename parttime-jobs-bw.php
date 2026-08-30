<?php
/**
 * Plugin Name: Part-Time Jobs Botswana
 * Plugin URI:  https://github.com/blessingmwiza-wq/parttime-jobs-bw-refactored
 * Description: Directory of part-time job listings in Botswana. Search by town/area and job type, contact via WhatsApp. Includes a fast admin entry screen for keying in listings received via WhatsApp, a responsive 4-column desktop grid, and a Bumble-style swipe stack on mobile with infinite scroll support.
 * Version:     2.0.0
 * Author:      Mwizah
 * Author URI:  https://github.com/blessingmwiza-wq
 * Text Domain: ptjb
 * Domain Path: /languages
 * License:     GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Requires:    5.0
 * Requires PHP: 7.4
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // No direct access.
}

/* ---------- Constants ---------- */
if ( ! defined( 'PTJB_VERSION' ) ) {
	define( 'PTJB_VERSION', '2.0.0' );
}
if ( ! defined( 'PTJB_PATH' ) ) {
	define( 'PTJB_PATH', plugin_dir_path( __FILE__ ) );
}
if ( ! defined( 'PTJB_URL' ) ) {
	define( 'PTJB_URL', plugin_dir_url( __FILE__ ) );
}
if ( ! defined( 'PTJB_INCLUDES' ) ) {
	define( 'PTJB_INCLUDES', PTJB_PATH . 'includes/' );
}

/* ---------- Internationalization ---------- */
add_action( 'plugins_loaded', function () {
	load_plugin_textdomain( 'ptjb', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
} );

/* ---------- Load plugin classes ---------- */
require_once PTJB_INCLUDES . 'class-ptjb-utils.php';
require_once PTJB_INCLUDES . 'class-ptjb-cache-manager.php';
require_once PTJB_INCLUDES . 'class-ptjb-validator.php';
require_once PTJB_INCLUDES . 'class-ptjb-post-type.php';
require_once PTJB_INCLUDES . 'class-ptjb-query-filters.php';
require_once PTJB_INCLUDES . 'class-ptjb-admin.php';
require_once PTJB_INCLUDES . 'class-ptjb-frontend.php';
require_once PTJB_INCLUDES . 'class-ptjb-expiry.php';
require_once PTJB_INCLUDES . 'class-ptjb-import.php';
require_once PTJB_INCLUDES . 'class-ptjb-landing.php';

/**
 * Boot the plugin. Runs on every request (admin and front end).
 * The CPT/taxonomies and Admin menu must load in wp-admin too, not
 * just on the front end, or Add Listing/All Listings disappear.
 */
function ptjb_init() {
	new PTJB_Post_Type();
	new PTJB_Query_Filters();
	new PTJB_Admin();
	new PTJB_Frontend();
	new PTJB_Expiry();
	new PTJB_Import();
	new PTJB_Landing();
	new PTJB_Cache_Manager();
}
add_action( 'plugins_loaded', 'ptjb_init' );

/**
 * Cache-busting asset version: uses the file's last-modified time
 * when available, so browsers/hosts pick up CSS/JS changes on
 * deploy without needing a manual version bump. Falls back to
 * PTJB_VERSION if the file can't be read for some reason.
 */
function ptjb_asset_version( $relative_path ) {
	$full_path = PTJB_PATH . ltrim( $relative_path, '/' );
	if ( file_exists( $full_path ) ) {
		return filemtime( $full_path );
	}
	return PTJB_VERSION;
}

/**
 * Activation: register CPT/taxonomies, schedule expiry check, flush rewrite rules.
 */
function ptjb_activate() {
	$post_type = new PTJB_Post_Type();
	$post_type->register_post_type();
	$post_type->register_taxonomies();
	PTJB_Expiry::activate();
	flush_rewrite_rules();
}
register_activation_hook( __FILE__, 'ptjb_activate' );

/**
 * Deactivation: clean up rewrite rules and the scheduled expiry check.
 */
function ptjb_deactivate() {
	PTJB_Expiry::deactivate();
	flush_rewrite_rules();
}
register_deactivation_hook( __FILE__, 'ptjb_deactivate' );
