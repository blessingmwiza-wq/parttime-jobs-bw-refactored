<?php
/**
 * Register custom post type and taxonomies for job listings.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class PTJB_Post_Type {

	public function __construct() {
		add_action( 'init', array( $this, 'register_post_type' ) );
		add_action( 'init', array( $this, 'register_taxonomies' ) );
	}

	/**
	 * Register custom post type: ptjb_listing
	 * Supports: title, custom fields (via post meta)
	 * Does not show in REST API for security.
	 */
	public function register_post_type() {
		$labels = array(
			'name'          => __( 'Job Listings', 'ptjb' ),
			'singular_name' => __( 'Job Listing', 'ptjb' ),
			'add_new_item'  => __( 'Add New Listing', 'ptjb' ),
			'edit_item'     => __( 'Edit Listing', 'ptjb' ),
			'all_items'     => __( 'All Listings', 'ptjb' ),
			'search_items'  => __( 'Search Listings', 'ptjb' ),
			'not_found'     => __( 'No listings found', 'ptjb' ),
		);

		register_post_type( 'ptjb_listing', array(
			'labels'       => $labels,
			'public'       => true,
			'show_ui'      => true,
			'show_in_menu' => false, // Menu is built manually in PTJB_Admin for a cleaner UX.
			'supports'     => array( 'title' ),
			'has_archive'  => false,
			'rewrite'      => false,
			'menu_icon'    => 'dashicons-groups',
			'show_in_rest' => false,
		) );
	}

	/**
	 * Register taxonomies: town and job type.
	 * Both are non-hierarchical (tag-style) for easy admin management.
	 *
	 * IMPORTANT: 'public' and 'query_var' are false on both to avoid URL collision
	 * with WordPress's built-in taxonomy routing. The frontend form uses
	 * 'ptjb_town' and 'ptjb_type' as its own query parameter names.
	 */
	public function register_taxonomies() {
		register_taxonomy( 'ptjb_town', 'ptjb_listing', array(
			'labels'            => array(
				'name'          => __( 'Towns', 'ptjb' ),
				'singular_name' => __( 'Town', 'ptjb' ),
			),
			'hierarchical'      => false,
			'public'            => false,
			'publicly_queryable' => false,
			'query_var'         => false,
			'show_ui'           => true,
			'show_admin_column' => true,
			'show_in_menu'      => false,
			'rewrite'           => false,
			'show_in_rest'      => false,
		) );

		register_taxonomy( 'ptjb_type', 'ptjb_listing', array(
			'labels'            => array(
				'name'          => __( 'Job Types', 'ptjb' ),
				'singular_name' => __( 'Job Type', 'ptjb' ),
			),
			'hierarchical'      => false,
			'public'            => false,
			'publicly_queryable' => false,
			'query_var'         => false,
			'show_ui'           => true,
			'show_admin_column' => true,
			'show_in_menu'      => false,
			'rewrite'           => false,
			'show_in_rest'      => false,
		) );
	}
}
