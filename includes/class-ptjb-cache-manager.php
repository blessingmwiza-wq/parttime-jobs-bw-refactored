<?php
/**
 * Cache management for transients and computed values.
 * Handles clearing caches when relevant data changes.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class PTJB_Cache_Manager {

	public function __construct() {
		// Clear directory URL cache when pages change
		add_action( 'save_post_page', array( $this, 'clear_directory_cache' ) );
		add_action( 'delete_post', array( $this, 'clear_directory_cache' ) );

		// Clear taxonomy caches when terms are created/edited/deleted
		add_action( 'created_ptjb_town', array( $this, 'clear_tax_cache' ) );
		add_action( 'edited_ptjb_town', array( $this, 'clear_tax_cache' ) );
		add_action( 'delete_ptjb_town', array( $this, 'clear_tax_cache' ) );

		add_action( 'created_ptjb_type', array( $this, 'clear_tax_cache' ) );
		add_action( 'edited_ptjb_type', array( $this, 'clear_tax_cache' ) );
		add_action( 'delete_ptjb_type', array( $this, 'clear_tax_cache' ) );

		// Clear menu cache when listings are added/modified
		add_action( 'save_post_ptjb_listing', array( $this, 'clear_tax_cache' ) );
	}

	/**
	 * Clear directory page URL cache if the page contains [ptjb_directory].
	 *
	 * @param int $post_id The post ID being saved/deleted.
	 */
	public function clear_directory_cache( $post_id ) {
		$post = get_post( $post_id );

		if ( $post && false !== strpos( $post->post_content, '[ptjb_directory' ) ) {
			delete_transient( 'ptjb_directory_page_url' );
			PTJB_Utils::log( 'Cleared directory cache for post ' . $post_id );
		}
	}

	/**
	 * Clear taxonomy dropdowns cache.
	 * Called when towns or job types are created/edited/deleted.
	 */
	public function clear_tax_cache() {
		delete_transient( 'ptjb_towns_dropdown' );
		delete_transient( 'ptjb_types_dropdown' );
		PTJB_Utils::log( 'Cleared taxonomy cache' );
	}
}
