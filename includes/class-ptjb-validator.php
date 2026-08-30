<?php
/**
 * Validation for listing data.
 * Centralizes validation logic for DRY principle and easier testing.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class PTJB_Validator {

	/**
	 * Validate listing data before saving.
	 *
	 * @param array $data The listing data to validate.
	 * @return array Empty array if valid, array of error messages if invalid.
	 */
	public static function validate_listing_data( $data ) {
		$errors = array();

		// Name validation
		if ( empty( $data['name'] ) ) {
			$errors[] = __( 'Name is required.', 'ptjb' );
		} elseif ( strlen( $data['name'] ) < 2 ) {
			$errors[] = __( 'Name must be at least 2 characters.', 'ptjb' );
		} elseif ( strlen( $data['name'] ) > 100 ) {
			$errors[] = __( 'Name must not exceed 100 characters.', 'ptjb' );
		}

		// WhatsApp validation
		if ( empty( $data['whatsapp'] ) ) {
			$errors[] = __( 'WhatsApp number is required.', 'ptjb' );
		} else {
			$normalized = PTJB_Utils::normalize_whatsapp( $data['whatsapp'] );
			if ( strlen( $normalized ) < 10 || strlen( $normalized ) > 20 ) {
				$errors[] = __( 'WhatsApp number appears invalid.', 'ptjb' );
			}
		}

		// Town validation
		if ( empty( $data['town'] ) ) {
			$errors[] = __( 'Town is required.', 'ptjb' );
		}

		// Job types validation
		if ( empty( $data['job_types'] ) || ! is_array( $data['job_types'] ) ) {
			$errors[] = __( 'At least one job type is required.', 'ptjb' );
		} elseif ( count( $data['job_types'] ) > 4 ) {
			$errors[] = __( 'Maximum 4 job types allowed.', 'ptjb' );
		}

		// Photo validation
		if ( empty( $data['photo_id'] ) ) {
			$errors[] = __( 'Photo is required.', 'ptjb' );
		} elseif ( ! wp_attachment_is_image( $data['photo_id'] ) ) {
			$errors[] = __( 'Photo must be a valid image file (JPG, PNG, GIF, WebP).', 'ptjb' );
		}

		// Area validation (optional)
		if ( ! empty( $data['area'] ) && strlen( $data['area'] ) > 100 ) {
			$errors[] = __( 'Area must not exceed 100 characters.', 'ptjb' );
		}

		return $errors;
	}
}
