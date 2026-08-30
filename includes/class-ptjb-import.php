<?php
/**
 * Import functionality for pre-populating towns and job types.
 * Safely builds the categorized navigation menu, preserving custom items.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class PTJB_Import {

	/**
	 * Botswana towns list for pre-population.
	 */
	public static function towns() {
		return array(
			'Bobonong', 'Bokaa', 'Chadibe', 'Francistown', 'Gabane', 'Gaborone',
			'Ghanzi', 'Good Hope', 'Gweta', 'Hukuntsi', 'Jwaneng', 'Kanye',
			'Kasane', 'Kopong', 'Kumakwane', 'Lekala', 'Lentsweletau', 'Letlhakane',
			'Letlhakeng', 'Letsheng', 'Lobatse', 'Lotlhakane', 'Mahalapye', 'Maitengwe',
			'Manyana', 'Masunga', 'Mathambgwane', 'Matshelagabedi', 'Maun', 'Maunatlala',
			'Metsemotlhaba', 'Mmadinare', 'Mmankgodi', 'Mmopone', 'Mochudi', 'Mogoditshane',
			'Molepolole', 'Mosopa', 'Nata', 'Nkange', 'Otse', 'Palapye', 'Ramokgonami',
			'Ramotswa', 'Sebina', 'Selibe Phikwe', 'Serowe', 'Shakawe', 'Shashe Mooke',
			'Shoshong', 'Sowa Town', 'Thamaga', 'Tlokweng', 'Tsetsebjwe', 'Tshabong',
		);
	}

	/**
	 * Standard job types list.
	 */
	public static function job_types() {
		return array(
			'General Cleaning', 'Gardener', 'Farm Labourer', 'Livestock Herder', 'Baby Sitter',
			'Painter', 'Mechanic', 'Auto Electrician', 'Pet Sitter', 'Laundry', 'Welders',
			'Site Clearance', 'Tree Cutting', 'Event Cleanup', 'Carpenter', 'Electricians',
			'Horse Keepers', 'Poultry Keeper', 'Site Security', 'Satellite Dish Installer',
			'Starlink Installer', 'Event Cleaning', 'Mobile Car Wash', 'Key Programmer',
			'Diagnostic Technician', 'Farm Worker', 'Livestock Keeper', 'Farm Fencing',
			'Rubble Removal', 'Plumber', 'Roof Leaks',
		);
	}

	/**
	 * Categorized menu structure: category => job types.
	 */
	public static function categories() {
		return array(
			'General Home'    => array( 'General Cleaning', 'Laundry', 'Baby Sitter', 'Pet Sitter', 'Event Cleaning' ),
			'Automotive'      => array( 'Auto Electrician', 'Mechanic', 'Mobile Car Wash', 'Key Programmer', 'Diagnostic Technician' ),
			'Farms'           => array( 'Farm Worker', 'Horse Keepers', 'Poultry Keeper', 'Livestock Keeper', 'Farm Fencing' ),
			'Gardening/Sites' => array( 'Gardener', 'Site Security', 'Rubble Removal', 'Site Clearance', 'Tree Cutting' ),
			'Specialised'     => array( 'Electricians', 'Plumber', 'Starlink Installer', 'Satellite Dish Installer', 'Carpenter', 'Roof Leaks' ),
		);
	}

	public function __construct() {
		add_action( 'admin_init', array( $this, 'maybe_import' ) );
		add_action( 'admin_init', array( $this, 'maybe_build_menu' ) );
	}

	public function maybe_import() {
		if ( ! empty( $_GET['ptjb_import_towns'] ) && ! empty( $_GET['_wpnonce'] ) && wp_verify_nonce( $_GET['_wpnonce'], 'ptjb_import_towns' ) ) {
			$this->import_terms( self::towns(), 'ptjb_town', 'ptjb_towns_added' );
		}

		if ( ! empty( $_GET['ptjb_import_types'] ) && ! empty( $_GET['_wpnonce'] ) && wp_verify_nonce( $_GET['_wpnonce'], 'ptjb_import_types' ) ) {
			$this->import_terms( self::job_types(), 'ptjb_type', 'ptjb_types_added' );
		}
	}

	/**
	 * Build or rebuild the categorized navigation menu.
	 * Safely deletes only auto-generated items, preserves custom menu items.
	 */
	public function maybe_build_menu() {
		if ( empty( $_GET['ptjb_build_menu'] ) || empty( $_GET['_wpnonce'] ) ) {
			return;
		}
		if ( ! wp_verify_nonce( $_GET['_wpnonce'], 'ptjb_build_menu' ) ) {
			return;
		}
		if ( ! current_user_can( 'edit_theme_options' ) ) {
			return;
		}

		// Ensure all job types exist as terms
		$this->import_terms_silently( self::job_types(), 'ptjb_type' );

		$menu_name = __( 'Part-Time Jobs Categories', 'ptjb' );
		$menu      = wp_get_nav_menu_object( $menu_name );
		$menu_id   = $menu ? $menu->term_id : wp_create_nav_menu( $menu_name );

		if ( is_wp_error( $menu_id ) ) {
			wp_safe_redirect( add_query_arg( array( 'page' => 'ptjb-add-listing', 'ptjb_menu_error' => '1' ), admin_url( 'admin.php' ) ) );
			exit;
		}

		// Delete only auto-generated items, preserve custom ones
		$existing_items = wp_get_nav_menu_items( $menu_id );
		if ( $existing_items ) {
			foreach ( $existing_items as $item ) {
				$is_auto_generated = get_post_meta( $item->ID, '_ptjb_auto_generated', true );
				if ( $is_auto_generated ) {
					wp_delete_post( $item->ID, true );
				}
			}
		}

		$directory_url = PTJB_Utils::get_directory_page_url();
		$position      = 1;

		// Add Home link
		$home_id = wp_update_nav_menu_item( $menu_id, 0, array(
			'menu-item-title'    => __( 'Home', 'ptjb' ),
			'menu-item-url'      => home_url( '/' ),
			'menu-item-status'   => 'publish',
			'menu-item-type'     => 'custom',
			'menu-item-position' => $position++,
		) );
		if ( ! is_wp_error( $home_id ) ) {
			update_post_meta( $home_id, '_ptjb_auto_generated', 1 );
		}

		// Add Find Help link
		$find_id = wp_update_nav_menu_item( $menu_id, 0, array(
			'menu-item-title'    => __( 'Find Help', 'ptjb' ),
			'menu-item-url'      => $directory_url,
			'menu-item-status'   => 'publish',
			'menu-item-type'     => 'custom',
			'menu-item-position' => $position++,
		) );
		if ( ! is_wp_error( $find_id ) ) {
			update_post_meta( $find_id, '_ptjb_auto_generated', 1 );
		}

		// Add category dropdowns
		foreach ( self::categories() as $category_name => $job_type_names ) {
			$parent_id = wp_update_nav_menu_item( $menu_id, 0, array(
				'menu-item-title'    => $category_name,
				'menu-item-url'      => '#',
				'menu-item-status'   => 'publish',
				'menu-item-type'     => 'custom',
				'menu-item-position' => $position++,
			) );

			if ( ! is_wp_error( $parent_id ) ) {
				update_post_meta( $parent_id, '_ptjb_auto_generated', 1 );

				$child_position = 1;
				foreach ( $job_type_names as $job_type_name ) {
					$term = get_term_by( 'name', $job_type_name, 'ptjb_type' );
					$url  = $term ? add_query_arg( 'ptjb_type', $term->slug, $directory_url ) : '#';

					$child_id = wp_update_nav_menu_item( $menu_id, 0, array(
						'menu-item-title'     => $job_type_name,
						'menu-item-url'       => $url,
						'menu-item-status'    => 'publish',
						'menu-item-type'      => 'custom',
						'menu-item-parent-id' => $parent_id,
						'menu-item-position'  => $child_position++,
					) );
					if ( ! is_wp_error( $child_id ) ) {
						update_post_meta( $child_id, '_ptjb_auto_generated', 1 );
					}
				}
			}
		}

		PTJB_Utils::log( 'Menu built: ' . $menu_name );

		wp_safe_redirect( add_query_arg( array(
			'page'            => 'ptjb-add-listing',
			'ptjb_menu_built' => '1',
		), admin_url( 'admin.php' ) ) );
		exit;
	}

	/**
	 * Import terms silently without redirect (used internally).
	 */
	private function import_terms_silently( $terms, $taxonomy ) {
		foreach ( $terms as $term ) {
			if ( ! term_exists( $term, $taxonomy ) ) {
				wp_insert_term( $term, $taxonomy );
			}
		}
	}

	/**
	 * Import terms with redirect and message.
	 */
	private function import_terms( $terms, $taxonomy, $redirect_key ) {
		if ( ! current_user_can( 'manage_categories' ) ) {
			return;
		}

		$added = 0;
		foreach ( $terms as $term ) {
			if ( ! term_exists( $term, $taxonomy ) ) {
				$result = wp_insert_term( $term, $taxonomy );
				if ( ! is_wp_error( $result ) ) {
					$added++;
				}
			}
		}

		PTJB_Utils::log( 'Imported ' . $added . ' terms to ' . $taxonomy );

		wp_safe_redirect( add_query_arg( array(
			'page'        => 'ptjb-add-listing',
			$redirect_key => $added,
		), admin_url( 'admin.php' ) ) );
		exit;
	}
}
