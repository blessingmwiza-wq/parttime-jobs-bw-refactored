<?php
/**
 * Expiry handler for job listings.
 * Moves expired listings to draft status. Processes in batches to avoid timeouts.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class PTJB_Expiry {

	const CRON_HOOK   = 'ptjb_check_expired_listings';
	const META_KEY    = '_ptjb_expires_at';
	const LIFESPAN    = '+6 months';
	const BATCH_SIZE  = 200;

	public function __construct() {
		add_action( self::CRON_HOOK, array( $this, 'expire_due_listings' ) );
	}

	public static function activate() {
		if ( ! wp_next_scheduled( self::CRON_HOOK ) ) {
			wp_schedule_event( time(), 'daily', self::CRON_HOOK );
		}
	}

	public static function deactivate() {
		wp_clear_scheduled_hook( self::CRON_HOOK );
	}

	/**
	 * Compute the expiry timestamp for a listing created "now".
	 */
	public static function default_expiry_timestamp() {
		return strtotime( self::LIFESPAN, current_time( 'timestamp' ) );
	}

	/**
	 * Move expired listings to draft status.
	 * Processes in batches of BATCH_SIZE to avoid memory/timeout issues.
	 * Nothing is deleted — expired listings stay in admin for renewal/deletion.
	 */
	public function expire_due_listings() {
		$now = current_time( 'timestamp' );
		$paged = 1;
		$total_expired = 0;

		do {
			$expired = get_posts( array(
				'post_type'      => 'ptjb_listing',
				'post_status'    => 'publish',
				'posts_per_page' => self::BATCH_SIZE,
				'paged'          => $paged,
				'fields'         => 'ids',
				'meta_query'     => array(
					array(
						'key'     => self::META_KEY,
						'value'   => $now,
						'compare' => '<=',
						'type'    => 'NUMERIC',
					),
				),
				'orderby'        => 'ID',
				'order'          => 'ASC',
			) );

			if ( empty( $expired ) ) {
				break;
			}

			foreach ( $expired as $post_id ) {
				wp_update_post( array(
					'ID'          => $post_id,
					'post_status' => 'draft',
				) );
				update_post_meta( $post_id, '_ptjb_expired', 1 );
				$total_expired++;
			}

			$paged++;

			// Small delay to reduce database lock duration
			usleep( 100000 ); // 0.1 seconds

		} while ( count( $expired ) === self::BATCH_SIZE );

		if ( $total_expired > 0 ) {
			PTJB_Utils::log( 'Expired ' . $total_expired . ' listings in batch processing.' );
		}
	}
}
