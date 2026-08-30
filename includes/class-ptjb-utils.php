<?php
/**
 * Utility functions for the Part-Time Jobs plugin.
 * Centralizes common operations: WhatsApp normalization, text processing, etc.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class PTJB_Utils {

	/**
	 * Normalize a Botswana phone number to +267XXXXXXXX for wa.me links.
	 * Accepts: 071234567, +267 71 234 567, 267 71234567, 00267 71234567, etc.
	 *
	 * @param string $raw The raw phone number input.
	 * @return string Normalized number in +267XXXXXXXX format.
	 */
	public static function normalize_whatsapp( $raw ) {
		$digits = preg_replace( '/\D/', '', $raw );

		// Strip leading 00 (international dial prefix).
		if ( substr( $digits, 0, 2 ) === '00' ) {
			$digits = substr( $digits, 2 );
		}

		// Already has country code.
		if ( substr( $digits, 0, 3 ) === '267' ) {
			return $digits;
		}

		// Local format starting with 0 (e.g. 071234567) -> drop leading 0.
		if ( substr( $digits, 0, 1 ) === '0' ) {
			$digits = substr( $digits, 1 );
		}

		return '267' . $digits;
	}

	/**
	 * Extract initials from a name for avatar placeholder.
	 * Returns first letters of up to the first two words.
	 *
	 * @param string $name The person's name.
	 * @return string Initials (e.g. "JD" for "John Doe").
	 */
	public static function get_initials( $name ) {
		$words    = preg_split( '/\s+/', trim( $name ) );
		$initials = '';
		foreach ( array_slice( $words, 0, 2 ) as $word ) {
			$initials .= mb_strtoupper( mb_substr( $word, 0, 1 ) );
		}
		return $initials ?: '?';
	}

	/**
	 * Get the cached directory page URL, or find and cache it.
	 * Centralized function used by both Landing and Import classes.
	 *
	 * @return string The directory page URL, or home URL if not found.
	 */
	public static function get_directory_page_url() {
		$cached = get_transient( 'ptjb_directory_page_url' );
		if ( $cached ) {
			return $cached;
		}

		$pages = get_posts( array(
			'post_type'      => 'page',
			'post_status'    => 'publish',
			'posts_per_page' => 20,
			'orderby'        => 'ID',
			'order'          => 'ASC',
		) );

		$url = home_url( '/' );
		foreach ( $pages as $page ) {
			if ( false !== strpos( $page->post_content, '[ptjb_directory' ) ) {
				$url = get_permalink( $page->ID );
				break;
			}
		}

		set_transient( 'ptjb_directory_page_url', $url, DAY_IN_SECONDS );
		return $url;
	}

	/**
	 * Log a message for debugging (if WP_DEBUG_LOG is enabled).
	 *
	 * @param string $message The message to log.
	 * @param string $level   The log level (info, warning, error).
	 */
	public static function log( $message, $level = 'info' ) {
		if ( defined( 'WP_DEBUG_LOG' ) && WP_DEBUG_LOG ) {
			error_log( '[PTJB ' . strtoupper( $level ) . '] ' . $message );
		}
	}
}
