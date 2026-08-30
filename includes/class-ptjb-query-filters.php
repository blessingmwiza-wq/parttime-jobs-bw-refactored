<?php
/**
 * Query filters to ensure frontend safety.
 * Prevents expired listings from appearing on the frontend.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class PTJB_Query_Filters {

	public function __construct() {
		add_action( 'pre_get_posts', array( $this, 'ensure_only_published_on_frontend' ), 10, 1 );
	}

	/**
	 * Ensure only published listings appear on the frontend.
	 * Expired listings are moved to draft status and should never appear
	 * in public directory queries, even if accidentally queried by slug.
	 *
	 * @param WP_Query $query The query object.
	 */
	public function ensure_only_published_on_frontend( $query ) {
		// Only modify the frontend, non-admin queries
		if ( is_admin() ) {
			return;
		}

		// Only filter our custom post type
		if ( 'ptjb_listing' !== $query->get( 'post_type' ) ) {
			return;
		}

		// Force only published posts visible on frontend
		$query->set( 'post_status', 'publish' );
	}
}
