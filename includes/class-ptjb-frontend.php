<?php
/**
 * Frontend directory display and AJAX load more handler.
 * Handles: directory shortcode, card rendering, AJAX pagination with rate limiting.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class PTJB_Frontend {

	const PER_PAGE_DEFAULT = 12;
	const RATE_LIMIT_KEY_PREFIX = 'ptjb_load_more_';
	const RATE_LIMIT_MAX = 100; // requests per hour
	const RATE_LIMIT_DURATION = HOUR_IN_SECONDS;

	private function per_page() {
		return absint( get_option( 'ptjb_per_page', self::PER_PAGE_DEFAULT ) );
	}

	public function __construct() {
		add_shortcode( 'ptjb_directory', array( $this, 'render_directory' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'wp_ajax_ptjb_load_more', array( $this, 'ajax_load_more' ) );
		add_action( 'wp_ajax_nopriv_ptjb_load_more', array( $this, 'ajax_load_more' ) );
	}

	public function enqueue_assets() {
		wp_register_style( 'ptjb-frontend', PTJB_URL . 'assets/css/ptjb-style.css', array(), ptjb_asset_version( 'assets/css/ptjb-style.css' ) );
		wp_register_script( 'ptjb-frontend', PTJB_URL . 'assets/js/ptjb-frontend.js', array(), ptjb_asset_version( 'assets/js/ptjb-frontend.js' ), true );
	}

	/**
	 * Render featured listings preview (used by landing page).
	 */
	public function render_preview( $limit = 8 ) {
		wp_enqueue_style( 'ptjb-frontend' );

		$listings = new WP_Query( array(
			'post_type'      => 'ptjb_listing',
			'posts_per_page' => absint( $limit ),
			'orderby'        => 'date',
			'order'          => 'DESC',
		) );

		if ( ! $listings->have_posts() ) {
			return '<p class="ptjb-empty">' . esc_html__( 'New listings are being added soon — check back shortly.', 'ptjb' ) . '</p>';
		}

		ob_start();
		?>
		<div class="ptjb-grid ptjb-grid-preview">
			<?php
			while ( $listings->have_posts() ) {
				$listings->the_post();
				echo $this->render_card( get_the_ID() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			}
			wp_reset_postdata();
			?>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * Build tax query for filtering by town/job type.
	 */
	private function build_tax_query( $town_slug, $type_slug ) {
		$tax_query = array();
		if ( $town_slug ) {
			$tax_query[] = array(
				'taxonomy' => 'ptjb_town',
				'field'    => 'slug',
				'terms'    => $town_slug,
			);
		}
		if ( $type_slug ) {
			$tax_query[] = array(
				'taxonomy' => 'ptjb_type',
				'field'    => 'slug',
				'terms'    => $type_slug,
			);
		}
		if ( count( $tax_query ) > 1 ) {
			$tax_query['relation'] = 'AND';
		}
		return $tax_query;
	}

	/**
	 * Render a single listing card.
	 *
	 * @param int $post_id The listing post ID.
	 * @return string HTML markup (already escaped).
	 */
	private function render_card( $post_id ) {
		$whatsapp   = get_post_meta( $post_id, '_ptjb_whatsapp', true );
		$area       = get_post_meta( $post_id, '_ptjb_area', true );
		$photo_id   = get_post_meta( $post_id, '_ptjb_photo_id', true );
		$town_names = wp_get_post_terms( $post_id, 'ptjb_town', array( 'fields' => 'names' ) );
		$type_names = wp_get_post_terms( $post_id, 'ptjb_type', array( 'fields' => 'names' ) );
		$town_name  = ! empty( $town_names ) ? $town_names[0] : '';
		$location   = $area ? $area . ', ' . $town_name : $town_name;
		$title      = get_the_title( $post_id );

		ob_start();
		?>
		<div class="ptjb-card">
			<?php if ( $photo_id ) : ?>
				<div class="ptjb-card-photo">
					<?php echo wp_get_attachment_image( $photo_id, array( 300, 300 ), false, array( 'class' => 'ptjb-photo-img' ) ); ?>
				</div>
			<?php else : ?>
				<div class="ptjb-card-photo ptjb-card-photo-placeholder">
					<?php echo esc_html( PTJB_Utils::get_initials( $title ) ); ?>
				</div>
			<?php endif; ?>
			<div class="ptjb-card-body">
				<div class="ptjb-card-types">
					<?php foreach ( $type_names as $type_name ) : ?>
						<span class="ptjb-card-type"><?php echo esc_html( $type_name ); ?></span>
					<?php endforeach; ?>
				</div>
				<h3 class="ptjb-card-name"><?php echo esc_html( $title ); ?></h3>
				<div class="ptjb-card-location">
					<span class="dashicons dashicons-location"></span>
					<?php echo esc_html( $location ); ?>
				</div>
				<?php if ( $whatsapp ) : ?>
					<a class="ptjb-btn ptjb-btn-whatsapp"
					   href="<?php echo esc_url( 'https://wa.me/' . rawurlencode( $whatsapp ) ); ?>"
					   target="_blank" rel="noopener noreferrer">
						<?php esc_html_e( 'Chat on WhatsApp', 'ptjb' ); ?>
					</a>
				<?php endif; ?>
			</div>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * Check rate limiting for AJAX requests.
	 *
	 * @return bool True if within rate limit, false if exceeded.
	 */
	private function check_rate_limit() {
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		$rate_key = self::RATE_LIMIT_KEY_PREFIX . md5( $ip );
		$rate_count = (int) get_transient( $rate_key );

		if ( $rate_count >= self::RATE_LIMIT_MAX ) {
			return false;
		}

		set_transient( $rate_key, $rate_count + 1, self::RATE_LIMIT_DURATION );
		return true;
	}

	/**
	 * Render the main directory shortcode.
	 */
	public function render_directory() {
		wp_enqueue_style( 'ptjb-frontend' );
		wp_enqueue_script( 'ptjb-frontend' );

		// Get settings
		$enable_infinite_scroll = (bool) get_option( 'ptjb_enable_infinite_scroll', false );

		wp_localize_script( 'ptjb-frontend', 'ptjbData', array(
			'ajaxUrl'                => admin_url( 'admin-ajax.php' ),
			'nonce'                  => wp_create_nonce( 'ptjb_load_more' ),
			'breakpoint'             => apply_filters( 'ptjb_mobile_breakpoint', 767 ),
			'perPage'                => $this->per_page(),
			'enableInfiniteScroll'   => $enable_infinite_scroll,
		) );

		$towns     = get_terms( array( 'taxonomy' => 'ptjb_town', 'hide_empty' => true ) );
		$job_types = get_terms( array( 'taxonomy' => 'ptjb_type', 'hide_empty' => true ) );

		$selected_town = isset( $_GET['ptjb_town'] ) ? sanitize_text_field( wp_unslash( $_GET['ptjb_town'] ) ) : '';
		$selected_type = isset( $_GET['ptjb_type'] ) ? sanitize_text_field( wp_unslash( $_GET['ptjb_type'] ) ) : '';

		$query_args = array(
			'post_type'      => 'ptjb_listing',
			'posts_per_page' => $this->per_page(),
			'paged'          => 1,
			'orderby'        => 'date',
			'order'          => 'DESC',
		);
		$tax_query = $this->build_tax_query( $selected_town, $selected_type );
		if ( ! empty( $tax_query ) ) {
			$query_args['tax_query'] = $tax_query;
		}

		$listings = new WP_Query( $query_args );
		$has_more = 1 < $listings->max_num_pages;

		ob_start();
		?>
		<div class="ptjb-directory">
			<form method="get" class="ptjb-filters">
				<select name="ptjb_town">
					<option value=""><?php esc_html_e( 'All Towns', 'ptjb' ); ?></option>
					<?php foreach ( $towns as $town ) : ?>
						<option value="<?php echo esc_attr( $town->slug ); ?>" <?php selected( $selected_town, $town->slug ); ?>>
							<?php echo esc_html( $town->name ); ?>
						</option>
					<?php endforeach; ?>
				</select>

				<select name="ptjb_type">
					<option value=""><?php esc_html_e( 'All Job Types', 'ptjb' ); ?></option>
					<?php foreach ( $job_types as $type ) : ?>
						<option value="<?php echo esc_attr( $type->slug ); ?>" <?php selected( $selected_type, $type->slug ); ?>>
							<?php echo esc_html( $type->name ); ?>
						</option>
					<?php endforeach; ?>
				</select>

				<button type="submit" class="ptjb-btn ptjb-btn-search"><?php esc_html_e( 'Search', 'ptjb' ); ?></button>
			</form>

			<?php if ( ! $listings->have_posts() ) : ?>
				<p class="ptjb-empty"><?php esc_html_e( 'No listings match your search yet. Try a different town or job type.', 'ptjb' ); ?></p>
			<?php else : ?>

				<div class="ptjb-results">
					<div class="ptjb-grid">
						<?php while ( $listings->have_posts() ) : $listings->the_post();
							echo $this->render_card( get_the_ID() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
						 endwhile; ?>
						<?php wp_reset_postdata(); ?>
					</div>

					<!-- Swipe controls: shown on mobile only (see CSS). JS also binds touch drag on .ptjb-card. -->
					<div class="ptjb-swipe-nav">
						<button type="button" class="ptjb-swipe-btn ptjb-swipe-prev" aria-label="<?php esc_attr_e( 'Previous', 'ptjb' ); ?>">&larr;</button>
						<span class="ptjb-swipe-counter"><span class="ptjb-swipe-current">1</span> / <span class="ptjb-swipe-total"><?php echo esc_html( $listings->post_count ); ?></span></span>
						<button type="button" class="ptjb-swipe-btn ptjb-swipe-next" aria-label="<?php esc_attr_e( 'Next', 'ptjb' ); ?>">&rarr;</button>
					</div>
				</div>

				<?php if ( $has_more ) : ?>
					<p class="ptjb-load-more-wrap">
						<button type="button" class="ptjb-btn ptjb-btn-load-more"
							data-next-page="2"
							data-town="<?php echo esc_attr( $selected_town ); ?>"
							data-type="<?php echo esc_attr( $selected_type ); ?>">
							<?php esc_html_e( 'Load More', 'ptjb' ); ?>
						</button>
					</p>
				<?php endif; ?>

			<?php endif; ?>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * AJAX: Load next page of listings.
	 * Includes rate limiting and strict nonce verification.
	 */
	public function ajax_load_more() {
		// Verify nonce
		if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( $_POST['nonce'], 'ptjb_load_more' ) ) {
			wp_send_json_error( array( 'message' => __( 'Security check failed', 'ptjb' ) ), 403 );
		}

		// Rate limiting
		if ( ! $this->check_rate_limit() ) {
			wp_send_json_error( array( 'message' => __( 'Too many requests. Please wait a moment.', 'ptjb' ) ), 429 );
		}

		$paged         = isset( $_POST['paged'] ) ? max( 1, absint( $_POST['paged'] ) ) : 1;
		$selected_town = isset( $_POST['ptjb_town'] ) ? sanitize_text_field( wp_unslash( $_POST['ptjb_town'] ) ) : '';
		$selected_type = isset( $_POST['ptjb_type'] ) ? sanitize_text_field( wp_unslash( $_POST['ptjb_type'] ) ) : '';

		$query_args = array(
			'post_type'      => 'ptjb_listing',
			'posts_per_page' => $this->per_page(),
			'paged'          => $paged,
			'orderby'        => 'date',
			'order'          => 'DESC',
		);
		$tax_query = $this->build_tax_query( $selected_town, $selected_type );
		if ( ! empty( $tax_query ) ) {
			$query_args['tax_query'] = $tax_query;
		}

		$listings = new WP_Query( $query_args );

		$html = '';
		while ( $listings->have_posts() ) {
			$listings->the_post();
			$html .= $this->render_card( get_the_ID() );
		}
		wp_reset_postdata();

		wp_send_json_success( array(
			'html'     => $html,
			'has_more' => $paged < $listings->max_num_pages,
			'count'    => $listings->post_count,
		) );
	}
}
