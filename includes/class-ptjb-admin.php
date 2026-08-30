<?php
/**
 * Admin panel for managing job listings.
 * Handles: Add Listing form, All Listings table, Settings page.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class PTJB_Admin {

	public function __construct() {
		add_action( 'admin_menu', array( $this, 'add_menu' ) );
		add_action( 'admin_post_ptjb_save_listing', array( $this, 'save_listing' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'admin_init', array( $this, 'maybe_delete_listing' ) );
		add_action( 'admin_init', array( $this, 'maybe_renew_listing' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
	}

	/**
	 * Register admin menu and submenus.
	 */
	public function add_menu() {
		add_menu_page(
			__( 'Part-Time Jobs', 'ptjb' ),
			__( 'Part-Time Jobs', 'ptjb' ),
			'edit_posts',
			'ptjb-add-listing',
			array( $this, 'render_add_listing_page' ),
			'dashicons-groups',
			26
		);

		add_submenu_page(
			'ptjb-add-listing',
			__( 'Add Listing', 'ptjb' ),
			__( 'Add Listing', 'ptjb' ),
			'edit_posts',
			'ptjb-add-listing',
			array( $this, 'render_add_listing_page' )
		);

		add_submenu_page(
			'ptjb-add-listing',
			__( 'All Listings', 'ptjb' ),
			__( 'All Listings', 'ptjb' ),
			'edit_posts',
			'ptjb-all-listings',
			array( $this, 'render_all_listings_page' )
		);

		add_submenu_page(
			'ptjb-add-listing',
			__( 'Settings', 'ptjb' ),
			__( 'Settings', 'ptjb' ),
			'manage_options',
			'ptjb-settings',
			array( $this, 'render_settings_page' )
		);
	}

	/**
	 * Register plugin settings.
	 */
	public function register_settings() {
		register_setting( 'ptjb_settings_group', 'ptjb_per_page', array(
			'type'              => 'integer',
			'sanitize_callback' => array( $this, 'sanitize_per_page' ),
			'default'           => 12,
		) );

		register_setting( 'ptjb_settings_group', 'ptjb_support_whatsapp', array(
			'type'              => 'string',
			'sanitize_callback' => array( $this, 'sanitize_support_whatsapp' ),
			'default'           => '',
		) );

		register_setting( 'ptjb_settings_group', 'ptjb_enable_infinite_scroll', array(
			'type'              => 'boolean',
			'sanitize_callback' => 'rest_sanitize_boolean',
			'default'           => false,
		) );
	}

	/**
	 * Sanitize listings per page setting.
	 */
	public function sanitize_per_page( $value ) {
		$value = absint( $value );
		if ( ! $value || $value < 4 ) {
			$value = 4;
		}
		if ( $value > 48 ) {
			$value = 48;
		}
		return $value;
	}

	/**
	 * Sanitize support WhatsApp number.
	 */
	public function sanitize_support_whatsapp( $value ) {
		$value = sanitize_text_field( $value );
		if ( empty( $value ) ) {
			return '';
		}
		return PTJB_Utils::normalize_whatsapp( $value );
	}

	/**
	 * Render the Settings page.
	 */
	public function render_settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		?>
		<div class="wrap ptjb-wrap">
			<h1><?php esc_html_e( 'Part-Time Jobs Settings', 'ptjb' ); ?></h1>
			<form method="post" action="options.php">
				<?php settings_fields( 'ptjb_settings_group' ); ?>
				<table class="form-table">
					<tr>
						<th scope="row"><label for="ptjb_per_page"><?php esc_html_e( 'Listings Per Page', 'ptjb' ); ?></label></th>
						<td>
							<input type="number" id="ptjb_per_page" name="ptjb_per_page"
								value="<?php echo esc_attr( get_option( 'ptjb_per_page', 12 ) ); ?>"
								min="4" max="48" style="width:100px;" />
							<p class="description">
								<?php esc_html_e( 'How many listings show per page/batch on the public directory (4-48 recommended).', 'ptjb' ); ?>
							</p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="ptjb_support_whatsapp"><?php esc_html_e( 'Support WhatsApp Number', 'ptjb' ); ?></label></th>
						<td>
							<input type="text" id="ptjb_support_whatsapp" name="ptjb_support_whatsapp"
								value="<?php echo esc_attr( get_option( 'ptjb_support_whatsapp', '' ) ); ?>"
								class="regular-text" placeholder="e.g. 71234567 or +267 71234567" />
							<p class="description">
								<?php esc_html_e( 'Your WhatsApp number for the floating button and "get listed" link.', 'ptjb' ); ?>
							</p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="ptjb_enable_infinite_scroll"><?php esc_html_e( 'Enable Infinite Scroll', 'ptjb' ); ?></label></th>
						<td>
							<input type="checkbox" id="ptjb_enable_infinite_scroll" name="ptjb_enable_infinite_scroll"
								value="1" <?php checked( get_option( 'ptjb_enable_infinite_scroll' ), 1 ); ?> />
							<label for="ptjb_enable_infinite_scroll"><?php esc_html_e( 'Auto-load more listings when user scrolls near the button', 'ptjb' ); ?></label>
							<p class="description">
								<?php esc_html_e( 'Requires IntersectionObserver support (modern browsers only).', 'ptjb' ); ?>
							</p>
						</td>
					</tr>
				</table>
				<?php submit_button(); ?>
			</form>
		</div>
		<?php
	}

	/**
	 * Enqueue admin assets (CSS, JS).
	 */
	public function enqueue_assets( $hook ) {
		if ( strpos( $hook, 'ptjb-' ) === false ) {
			return;
		}
		wp_enqueue_style( 'ptjb-admin', PTJB_URL . 'assets/css/ptjb-style.css', array(), ptjb_asset_version( 'assets/css/ptjb-style.css' ) );

		if ( strpos( $hook, 'ptjb-add-listing' ) !== false ) {
			wp_enqueue_media();
			wp_enqueue_script( 'ptjb-admin', PTJB_URL . 'assets/js/ptjb-admin.js', array( 'jquery' ), ptjb_asset_version( 'assets/js/ptjb-admin.js' ), true );
		}
	}

	/**
	 * Handle the "Add Listing" form submission.
	 * Includes validation, photo checks, and error handling.
	 */
	public function save_listing() {
		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_die( esc_html__( 'Not allowed.', 'ptjb' ) );
		}
		check_admin_referer( 'ptjb_save_listing' );

		// Gather and sanitize input
		$name     = isset( $_POST['ptjb_name'] ) ? sanitize_text_field( wp_unslash( $_POST['ptjb_name'] ) ) : '';
		$whatsapp = isset( $_POST['ptjb_whatsapp'] ) ? sanitize_text_field( wp_unslash( $_POST['ptjb_whatsapp'] ) ) : '';
		$area     = isset( $_POST['ptjb_area'] ) ? sanitize_text_field( wp_unslash( $_POST['ptjb_area'] ) ) : '';
		$photo_id = isset( $_POST['ptjb_photo_id'] ) ? absint( $_POST['ptjb_photo_id'] ) : 0;

		$town = isset( $_POST['ptjb_town'] ) ? sanitize_text_field( wp_unslash( $_POST['ptjb_town'] ) ) : '';
		if ( 'ptjb_new_town' === $town && ! empty( $_POST['ptjb_new_town'] ) ) {
			$town = sanitize_text_field( wp_unslash( $_POST['ptjb_new_town'] ) );
		}

		$job_types = array();
		if ( ! empty( $_POST['ptjb_types'] ) && is_array( $_POST['ptjb_types'] ) ) {
			foreach ( wp_unslash( $_POST['ptjb_types'] ) as $type ) { // phpcs:ignore WordPress.Security.ValidatedInput.InputNotSanitized -- sanitized below
				$job_types[] = sanitize_text_field( $type );
			}
		}
		if ( ! empty( $_POST['ptjb_new_type'] ) ) {
			$job_types[] = sanitize_text_field( wp_unslash( $_POST['ptjb_new_type'] ) );
		}
		$job_types = array_slice( array_unique( array_filter( $job_types ) ), 0, 4 );

		// Prepare validation data
		$listing_data = array(
			'name'       => $name,
			'whatsapp'   => $whatsapp,
			'town'       => $town,
			'job_types'  => $job_types,
			'photo_id'   => $photo_id,
			'area'       => $area,
		);

		// Validate listing data
		$errors = PTJB_Validator::validate_listing_data( $listing_data );
		if ( ! empty( $errors ) ) {
			set_transient( 'ptjb_form_errors', $errors, 30 );
			wp_safe_redirect( add_query_arg( array(
				'page'       => 'ptjb-add-listing',
				'ptjb_error' => '1',
			), admin_url( 'admin.php' ) ) );
			exit;
		}

		// All validation passed - create the listing
		$post_id = wp_insert_post( array(
			'post_type'   => 'ptjb_listing',
			'post_title'  => $name,
			'post_status' => 'publish',
		) );

		if ( is_wp_error( $post_id ) || ! $post_id ) {
			wp_die( esc_html__( 'Could not save listing.', 'ptjb' ) );
		}

		// Save meta
		update_post_meta( $post_id, '_ptjb_whatsapp', PTJB_Utils::normalize_whatsapp( $whatsapp ) );
		update_post_meta( $post_id, '_ptjb_area', $area );
		update_post_meta( $post_id, '_ptjb_photo_id', $photo_id );
		update_post_meta( $post_id, PTJB_Expiry::META_KEY, PTJB_Expiry::default_expiry_timestamp() );

		// Assign taxonomies
		wp_set_object_terms( $post_id, $town, 'ptjb_town' );
		wp_set_object_terms( $post_id, $job_types, 'ptjb_type' );

		PTJB_Utils::log( 'Listing created: ' . $post_id . ' (' . $name . ')' );

		wp_safe_redirect( add_query_arg( array(
			'page'      => 'ptjb-add-listing',
			'ptjb_added' => '1',
		), admin_url( 'admin.php' ) ) );
		exit;
	}

	/**
	 * Handle listing deletion via GET parameter.
	 */
	public function maybe_delete_listing() {
		if ( empty( $_GET['ptjb_delete'] ) || empty( $_GET['_wpnonce'] ) ) {
			return;
		}
		$post_id = absint( $_GET['ptjb_delete'] );
		if ( ! wp_verify_nonce( $_GET['_wpnonce'], 'ptjb_delete_' . $post_id ) ) {
			return;
		}
		if ( ! current_user_can( 'delete_post', $post_id ) ) {
			return;
		}
		wp_trash_post( $post_id );
		PTJB_Utils::log( 'Listing deleted: ' . $post_id );
		wp_safe_redirect( admin_url( 'admin.php?page=ptjb-all-listings&ptjb_deleted=1' ) );
		exit;
	}

	/**
	 * Handle listing renewal via GET parameter.
	 * Prevents double-renewal with status check.
	 */
	public function maybe_renew_listing() {
		if ( empty( $_GET['ptjb_renew'] ) || empty( $_GET['_wpnonce'] ) ) {
			return;
		}
		$post_id = absint( $_GET['ptjb_renew'] );
		if ( ! wp_verify_nonce( $_GET['_wpnonce'], 'ptjb_renew_' . $post_id ) ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		// Check if already published (prevent double-renewal)
		$post = get_post( $post_id );
		if ( $post && 'publish' === $post->post_status ) {
			wp_safe_redirect( admin_url( 'admin.php?page=ptjb-all-listings&ptjb_already_active=1' ) );
			exit;
		}

		wp_update_post( array(
			'ID'          => $post_id,
			'post_status' => 'publish',
		) );
		update_post_meta( $post_id, PTJB_Expiry::META_KEY, PTJB_Expiry::default_expiry_timestamp() );
		delete_post_meta( $post_id, '_ptjb_expired' );

		PTJB_Utils::log( 'Listing renewed: ' . $post_id );

		wp_safe_redirect( admin_url( 'admin.php?page=ptjb-all-listings&ptjb_renewed=1' ) );
		exit;
	}

	/**
	 * Render the Add Listing page with form.
	 */
	public function render_add_listing_page() {
		if ( ! current_user_can( 'edit_posts' ) ) {
			return;
		}

		$towns     = get_terms( array( 'taxonomy' => 'ptjb_town', 'hide_empty' => false ) );
		$job_types = get_terms( array( 'taxonomy' => 'ptjb_type', 'hide_empty' => false ) );
		$errors    = get_transient( 'ptjb_form_errors' );
		delete_transient( 'ptjb_form_errors' );
		?>
		<div class="wrap ptjb-wrap">
			<h1><?php esc_html_e( 'Add Job Listing', 'ptjb' ); ?></h1>

			<?php if ( isset( $_GET['ptjb_added'] ) ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Listing added successfully.', 'ptjb' ); ?></p></div>
			<?php endif; ?>

			<?php if ( isset( $_GET['ptjb_error'] ) && ! empty( $errors ) ) : ?>
				<div class="notice notice-error is-dismissible">
					<?php foreach ( $errors as $error ) : ?>
						<p><?php echo esc_html( $error ); ?></p>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>

			<?php if ( isset( $_GET['ptjb_towns_added'] ) ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php echo esc_html( (int) $_GET['ptjb_towns_added'] ) . ' ' . esc_html__( 'town(s) added.', 'ptjb' ); ?></p></div>
			<?php endif; ?>

			<?php if ( isset( $_GET['ptjb_types_added'] ) ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php echo esc_html( (int) $_GET['ptjb_types_added'] ) . ' ' . esc_html__( 'job type(s) added.', 'ptjb' ); ?></p></div>
			<?php endif; ?>

			<?php if ( isset( $_GET['ptjb_menu_built'] ) ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( '"Part-Time Jobs Categories" menu built. Go to Appearance → Menus to assign it to a menu location.', 'ptjb' ); ?></p></div>
			<?php endif; ?>

			<?php if ( isset( $_GET['ptjb_menu_error'] ) ) : ?>
				<div class="notice notice-error is-dismissible"><p><?php esc_html_e( 'Couldn\'t create the menu — try again, or create it manually under Appearance → Menus.', 'ptjb' ); ?></p></div>
			<?php endif; ?>

			<?php
			$import_towns_url = wp_nonce_url(
				add_query_arg( array( 'ptjb_import_towns' => '1', 'page' => 'ptjb-add-listing' ), admin_url( 'admin.php' ) ),
				'ptjb_import_towns'
			);
			$import_types_url = wp_nonce_url(
				add_query_arg( array( 'ptjb_import_types' => '1', 'page' => 'ptjb-add-listing' ), admin_url( 'admin.php' ) ),
				'ptjb_import_types'
			);
			$build_menu_url = wp_nonce_url(
				add_query_arg( array( 'ptjb_build_menu' => '1', 'page' => 'ptjb-add-listing' ), admin_url( 'admin.php' ) ),
				'ptjb_build_menu'
			);
			?>
			<p>
				<a href="<?php echo esc_url( $import_towns_url ); ?>" class="button"><?php esc_html_e( 'Import all Botswana towns', 'ptjb' ); ?></a>
				<a href="<?php echo esc_url( $import_types_url ); ?>" class="button"><?php esc_html_e( 'Import standard job types', 'ptjb' ); ?></a>
				<a href="<?php echo esc_url( $build_menu_url ); ?>" class="button button-primary"><?php esc_html_e( 'Build Categorized Menu', 'ptjb' ); ?></a>
				<br />
				<span class="description"><?php esc_html_e( 'One-click, safe to run more than once — only adds what\'s not already there.', 'ptjb' ); ?></span>
			</p>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="ptjb-form">
				<?php wp_nonce_field( 'ptjb_save_listing' ); ?>
				<input type="hidden" name="action" value="ptjb_save_listing" />

				<table class="form-table">
					<tr>
						<th><label for="ptjb_name"><?php esc_html_e( 'Name', 'ptjb' ); ?></label></th>
						<td><input type="text" id="ptjb_name" name="ptjb_name" class="regular-text" required /></td>
					</tr>
					<tr>
						<th><label><?php esc_html_e( 'Photo', 'ptjb' ); ?> <span class="ptjb-required">*</span></label></th>
						<td>
							<div class="ptjb-photo-picker">
								<img id="ptjb_photo_preview" src="" alt="" style="display:none; width:80px; height:80px; border-radius:50%; object-fit:cover; margin-bottom:8px;" />
								<br />
								<input type="hidden" id="ptjb_photo_id" name="ptjb_photo_id" value="" />
								<button type="button" class="button" id="ptjb_photo_select"><?php esc_html_e( 'Choose Photo', 'ptjb' ); ?></button>
								<button type="button" class="button" id="ptjb_photo_remove" style="display:none;"><?php esc_html_e( 'Remove', 'ptjb' ); ?></button>
								<p class="description"><?php esc_html_e( 'Required — must be a valid image (JPG, PNG, GIF, WebP).', 'ptjb' ); ?></p>
							</div>
						</td>
					</tr>
					<tr>
						<th><label for="ptjb_whatsapp"><?php esc_html_e( 'WhatsApp Number', 'ptjb' ); ?></label></th>
						<td>
							<input type="text" id="ptjb_whatsapp" name="ptjb_whatsapp" class="regular-text" placeholder="e.g. 71234567 or +267 71234567" required />
							<p class="description"><?php esc_html_e( 'Any format fine — auto-converted to WhatsApp link.', 'ptjb' ); ?></p>
						</td>
					</tr>
					<tr>
						<th><label for="ptjb_town"><?php esc_html_e( 'Town', 'ptjb' ); ?></label></th>
						<td>
							<select id="ptjb_town" name="ptjb_town" class="ptjb-select-with-other" required>
								<?php foreach ( $towns as $town ) : ?>
									<option value="<?php echo esc_attr( $town->name ); ?>"><?php echo esc_html( $town->name ); ?></option>
								<?php endforeach; ?>
								<option value="ptjb_new_town">+ <?php esc_html_e( 'Add new town', 'ptjb' ); ?>…</option>
							</select>
							<input type="text" name="ptjb_new_town" class="regular-text ptjb-other-field" placeholder="<?php esc_attr_e( 'New town name', 'ptjb' ); ?>" style="display:none;" />
						</td>
					</tr>
					<tr>
						<th><label for="ptjb_area"><?php esc_html_e( 'Area (optional)', 'ptjb' ); ?></label></th>
						<td>
							<input type="text" id="ptjb_area" name="ptjb_area" class="regular-text" placeholder="e.g. Block 8, Extension 9" />
							<p class="description"><?php esc_html_e( 'Only for towns with named areas like Gaborone.', 'ptjb' ); ?></p>
						</td>
					</tr>
					<tr>
						<th><label><?php esc_html_e( 'Job Type', 'ptjb' ); ?> <span class="ptjb-required">*</span></label></th>
						<td>
							<p class="description" style="margin-top:0;"><?php esc_html_e( 'Choose up to 4.', 'ptjb' ); ?></p>
							<div class="ptjb-type-checkboxes">
								<?php foreach ( $job_types as $type ) : ?>
									<label class="ptjb-type-checkbox">
										<input type="checkbox" name="ptjb_types[]" value="<?php echo esc_attr( $type->name ); ?>" />
										<?php echo esc_html( $type->name ); ?>
									</label>
								<?php endforeach; ?>
							</div>
							<p>
								<label for="ptjb_new_type">+ <?php esc_html_e( 'Add other job type (optional)', 'ptjb' ); ?>:</label><br />
								<input type="text" id="ptjb_new_type" name="ptjb_new_type" class="regular-text" placeholder="e.g. Pool Cleaner" />
							</p>
							<p class="description" id="ptjb_type_count">0 / 4 <?php esc_html_e( 'selected', 'ptjb' ); ?></p>
						</td>
					</tr>
				</table>

				<?php submit_button( __( 'Add Listing', 'ptjb' ) ); ?>
			</form>
		</div>
		<?php
	}

	/**
	 * Render the All Listings table.
	 */
	public function render_all_listings_page() {
		if ( ! current_user_can( 'edit_posts' ) ) {
			return;
		}

		$listings = get_posts( array(
			'post_type'      => 'ptjb_listing',
			'post_status'    => array( 'publish', 'draft' ),
			'posts_per_page' => 100,
			'orderby'        => 'date',
			'order'          => 'DESC',
		) );
		$now = current_time( 'timestamp' );
		?>
		<div class="wrap ptjb-wrap">
			<h1><?php esc_html_e( 'All Listings', 'ptjb' ); ?></h1>

			<?php if ( isset( $_GET['ptjb_deleted'] ) ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Listing deleted.', 'ptjb' ); ?></p></div>
			<?php endif; ?>

			<?php if ( isset( $_GET['ptjb_renewed'] ) ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Listing renewed for another 6 months.', 'ptjb' ); ?></p></div>
			<?php endif; ?>

			<?php if ( isset( $_GET['ptjb_already_active'] ) ) : ?>
				<div class="notice notice-info is-dismissible"><p><?php esc_html_e( 'This listing is already active.', 'ptjb' ); ?></p></div>
			<?php endif; ?>

			<table class="wp-list-table widefat fixed striped">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Photo', 'ptjb' ); ?></th>
						<th><?php esc_html_e( 'Name', 'ptjb' ); ?></th>
						<th><?php esc_html_e( 'WhatsApp', 'ptjb' ); ?></th>
						<th><?php esc_html_e( 'Town', 'ptjb' ); ?></th>
						<th><?php esc_html_e( 'Area', 'ptjb' ); ?></th>
						<th><?php esc_html_e( 'Job Type', 'ptjb' ); ?></th>
						<th><?php esc_html_e( 'Added', 'ptjb' ); ?></th>
						<th><?php esc_html_e( 'Expires', 'ptjb' ); ?></th>
						<th></th>
					</tr>
				</thead>
				<tbody>
				<?php if ( empty( $listings ) ) : ?>
					<tr><td colspan="9"><?php esc_html_e( 'No listings yet. Add your first one above.', 'ptjb' ); ?></td></tr>
				<?php else : ?>
					<?php foreach ( $listings as $listing ) :
						$whatsapp   = get_post_meta( $listing->ID, '_ptjb_whatsapp', true );
						$area       = get_post_meta( $listing->ID, '_ptjb_area', true );
						$photo_id   = get_post_meta( $listing->ID, '_ptjb_photo_id', true );
						$expires_at = get_post_meta( $listing->ID, PTJB_Expiry::META_KEY, true );
						$towns      = wp_get_object_terms( $listing->ID, 'ptjb_town', array( 'fields' => 'names' ) );
						$types      = wp_get_object_terms( $listing->ID, 'ptjb_type', array( 'fields' => 'names' ) );
						$edit_url   = get_edit_post_link( $listing->ID, 'raw' );
						$delete_url = wp_nonce_url(
							add_query_arg( array( 'ptjb_delete' => $listing->ID, 'page' => 'ptjb-all-listings' ), admin_url( 'admin.php' ) ),
							'ptjb_delete_' . $listing->ID
						);
						$renew_url = wp_nonce_url(
							add_query_arg( array( 'ptjb_renew' => $listing->ID, 'page' => 'ptjb-all-listings' ), admin_url( 'admin.php' ) ),
							'ptjb_renew_' . $listing->ID
						);

						$is_expired    = 'draft' === $listing->post_status;
						$days_left     = $expires_at ? ceil( ( $expires_at - $now ) / DAY_IN_SECONDS ) : null;
						$expiring_soon = ! $is_expired && null !== $days_left && $days_left <= 14 && $days_left > 0;
						?>
						<tr<?php echo $is_expired ? ' class="ptjb-row-expired"' : ''; ?>>
							<td>
								<?php if ( $photo_id ) : ?>
									<?php echo wp_get_attachment_image( $photo_id, array( 40, 40 ), false, array( 'style' => 'border-radius:50%; object-fit:cover;' ) ); ?>
								<?php else : ?>
									&mdash;
								<?php endif; ?>
							</td>
							<td><?php echo esc_html( $listing->post_title ); ?></td>
							<td><?php echo esc_html( $whatsapp ); ?></td>
							<td><?php echo esc_html( implode( ', ', $towns ) ); ?></td>
							<td><?php echo esc_html( $area ); ?></td>
							<td><?php echo esc_html( implode( ', ', $types ) ); ?></td>
							<td><?php echo esc_html( get_the_date( 'j M Y', $listing ) ); ?></td>
							<td>
								<?php if ( $is_expired ) : ?>
									<span class="ptjb-badge ptjb-badge-expired"><?php esc_html_e( 'Expired', 'ptjb' ); ?></span>
								<?php elseif ( $expiring_soon ) : ?>
									<span class="ptjb-badge ptjb-badge-soon"><?php echo esc_html( $days_left . ' ' . ( 1 === $days_left ? __( 'day', 'ptjb' ) : __( 'days', 'ptjb' ) ) . ' left' ); ?></span>
								<?php elseif ( $expires_at ) : ?>
									<?php echo esc_html( date_i18n( 'j M Y', $expires_at ) ); ?>
								<?php else : ?>
									&mdash;
								<?php endif; ?>
							</td>
							<td>
								<a href="<?php echo esc_url( $edit_url ); ?>"><?php esc_html_e( 'Edit', 'ptjb' ); ?></a> |
								<?php if ( $is_expired || $expiring_soon ) : ?>
									<a href="<?php echo esc_url( $renew_url ); ?>"><?php esc_html_e( 'Renew', 'ptjb' ); ?></a> |
								<?php endif; ?>
								<a href="<?php echo esc_url( $delete_url ); ?>" onclick="return confirm('<?php esc_attr_e( 'Delete this listing?', 'ptjb' ); ?>');">Delete</a>
							</td>
						</tr>
					<?php endforeach; ?>
				<?php endif; ?>
				</tbody>
			</table>
		</div>
		<?php
	}
}
