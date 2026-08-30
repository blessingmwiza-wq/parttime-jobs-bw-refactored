<?php
/**
 * Landing page shortcode [ptjb_landing]
 * Displays: hero search, popular categories, featured listings, how-it-works, trust stats, WhatsApp button
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class PTJB_Landing {

	public function __construct() {
		add_shortcode( 'ptjb_landing', array( $this, 'render' ) );
	}

	public function render( $atts ) {
		$atts = shortcode_atts( array(
			'preview_count' => 4,
		), $atts, 'ptjb_landing' );

		wp_enqueue_style( 'ptjb-frontend' );

		$directory_url = PTJB_Utils::get_directory_page_url();

		// Cache taxonomy queries
		$towns = get_transient( 'ptjb_towns_dropdown' );
		if ( false === $towns ) {
			$towns = get_terms( array( 'taxonomy' => 'ptjb_town', 'hide_empty' => false ) );
			set_transient( 'ptjb_towns_dropdown', $towns, DAY_IN_SECONDS );
		}

		$job_types = get_transient( 'ptjb_types_dropdown' );
		if ( false === $job_types ) {
			$job_types = get_terms( array( 'taxonomy' => 'ptjb_type', 'hide_empty' => false ) );
			set_transient( 'ptjb_types_dropdown', $job_types, DAY_IN_SECONDS );
		}

		$quick_types   = array_slice( $job_types, 0, 8 );
		$support_number = get_option( 'ptjb_support_whatsapp', '' );

		$listing_count = wp_count_posts( 'ptjb_listing' );
		$listing_count = isset( $listing_count->publish ) ? (int) $listing_count->publish : 0;
		$town_count    = is_array( $towns ) ? count( $towns ) : 0;

		ob_start();
		?>
		<div class="ptjb-landing">

			<!-- 1. HERO -->
			<section class="ptjb-hero">
				<h1 class="ptjb-hero-title"><?php esc_html_e( 'Find Reliable Part-Time Help — One WhatsApp Away', 'ptjb' ); ?></h1>
				<p class="ptjb-hero-subtitle">
					<?php esc_html_e( 'Browse photo-verified job-seekers across Botswana, filter by town and job type, and message them directly. No forms, no waiting.', 'ptjb' ); ?>
				</p>

				<form method="get" action="<?php echo esc_url( $directory_url ); ?>" class="ptjb-hero-search">
					<select name="ptjb_town">
						<option value=""><?php esc_html_e( 'Any Town', 'ptjb' ); ?></option>
						<?php foreach ( $towns as $town ) : ?>
							<option value="<?php echo esc_attr( $town->slug ); ?>"><?php echo esc_html( $town->name ); ?></option>
						<?php endforeach; ?>
					</select>
					<select name="ptjb_type">
						<option value=""><?php esc_html_e( 'Any Job Type', 'ptjb' ); ?></option>
						<?php foreach ( $job_types as $type ) : ?>
							<option value="<?php echo esc_attr( $type->slug ); ?>"><?php echo esc_html( $type->name ); ?></option>
						<?php endforeach; ?>
					</select>
					<button type="submit" class="ptjb-btn ptjb-btn-hero-search"><?php esc_html_e( 'Search Listings', 'ptjb' ); ?></button>
				</form>

				<?php if ( $support_number ) : ?>
					<p class="ptjb-hero-secondary">
						<?php esc_html_e( 'Looking for work yourself?', 'ptjb' ); ?>
						<a href="<?php echo esc_url( 'https://wa.me/' . rawurlencode( $support_number ) . '?text=' . rawurlencode( 'Hi, I\'d like to get listed on Part-Time Jobs Botswana.' ) ); ?>" target="_blank" rel="noopener noreferrer">
							<?php esc_html_e( 'Message us on WhatsApp to get listed', 'ptjb' ); ?> &rarr;
						</a>
					</p>
				<?php endif; ?>
			</section>

			<!-- 2. QUICK CATEGORIES -->
			<?php if ( ! empty( $quick_types ) ) : ?>
				<section class="ptjb-quick-categories">
					<h2 class="ptjb-section-title"><?php esc_html_e( 'Popular Categories', 'ptjb' ); ?></h2>
					<div class="ptjb-category-row">
						<?php foreach ( $quick_types as $type ) : ?>
							<a class="ptjb-category-pill" href="<?php echo esc_url( add_query_arg( 'ptjb_type', $type->slug, $directory_url ) ); ?>">
								<?php echo esc_html( $type->name ); ?>
							</a>
						<?php endforeach; ?>
					</div>
				</section>
			<?php endif; ?>

			<!-- 3. FEATURED LISTINGS PREVIEW -->
			<section class="ptjb-featured">
				<h2 class="ptjb-section-title"><?php esc_html_e( 'Recent Listings', 'ptjb' ); ?></h2>
				<?php
				$frontend = new PTJB_Frontend();
				echo $frontend->render_preview( absint( $atts['preview_count'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				?>
				<p class="ptjb-view-all-wrap">
					<a class="ptjb-btn ptjb-btn-search" href="<?php echo esc_url( $directory_url ); ?>"><?php esc_html_e( 'Browse All Listings', 'ptjb' ); ?></a>
				</p>
			</section>

			<!-- 4. HOW IT WORKS -->
			<section class="ptjb-how-it-works">
				<h2 class="ptjb-section-title"><?php esc_html_e( 'How It Works', 'ptjb' ); ?></h2>
				<div class="ptjb-steps">
					<div class="ptjb-step">
						<div class="ptjb-step-icon">🔍</div>
						<h3>1. <?php esc_html_e( 'Search', 'ptjb' ); ?></h3>
						<p><?php esc_html_e( 'Filter listings by town and job type to find people near you.', 'ptjb' ); ?></p>
					</div>
					<div class="ptjb-step">
						<div class="ptjb-step-icon">👆</div>
						<h3>2. <?php esc_html_e( 'Browse', 'ptjb' ); ?></h3>
						<p><?php esc_html_e( 'Swipe through profiles on your phone, or scan the grid on desktop.', 'ptjb' ); ?></p>
					</div>
					<div class="ptjb-step">
						<div class="ptjb-step-icon">💬</div>
						<h3>3. <?php esc_html_e( 'Chat & Hire', 'ptjb' ); ?></h3>
						<p><?php esc_html_e( 'Message directly on WhatsApp and arrange to meet — every listing includes a photo so you know who to expect.', 'ptjb' ); ?></p>
					</div>
				</div>
			</section>

			<!-- 5. TRUST STATS -->
			<section class="ptjb-trust">
				<div class="ptjb-trust-stats">
					<div class="ptjb-trust-stat">
						<span class="ptjb-trust-number"><?php echo esc_html( $listing_count ); ?>+</span>
						<span class="ptjb-trust-label"><?php esc_html_e( 'Active Listings', 'ptjb' ); ?></span>
					</div>
					<div class="ptjb-trust-stat">
						<span class="ptjb-trust-number"><?php echo esc_html( $town_count ); ?></span>
						<span class="ptjb-trust-label"><?php esc_html_e( 'Towns Covered', 'ptjb' ); ?></span>
					</div>
					<div class="ptjb-trust-stat">
						<span class="ptjb-trust-number">📷</span>
						<span class="ptjb-trust-label"><?php esc_html_e( 'Photo-Verified Profiles', 'ptjb' ); ?></span>
					</div>
				</div>
			</section>

		</div>

		<?php if ( $support_number ) : ?>
			<a class="ptjb-whatsapp-float"
			   href="<?php echo esc_url( 'https://wa.me/' . rawurlencode( $support_number ) ); ?>"
			   target="_blank" rel="noopener noreferrer" aria-label="<?php esc_attr_e( 'Chat with us on WhatsApp', 'ptjb' ); ?>">
				💬
			</a>
		<?php endif; ?>
		<?php
		return ob_get_clean();
	}
}
