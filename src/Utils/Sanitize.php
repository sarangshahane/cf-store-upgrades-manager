<?php
/**
 * Sanitize Utilities
 *
 * @package StoreUpgradesManager
 */

namespace StoreUpgradesManager\Utils;

use StoreUpgradesManager\Traits\SingletonTrait;

/**
 * Class Sanitize
 */
class Sanitize {

	use SingletonTrait;

	/**
	 * Sanitize discount value
	 *
	 * @param mixed $value The discount value to sanitize.
	 * @return float The sanitized discount value.
	 */
	public function sanitize_discount_value( $value ) {
		// Convert to float and ensure non-negative
		$sanitized = floatval( $value );
		return max( 0, $sanitized );
	}

	/**
	 * Sanitize product ID
	 *
	 * @param mixed $id The product ID to sanitize.
	 * @return int The sanitized product ID.
	 */
	public function sanitize_product_id( $id ) {
		// Convert to integer and ensure positive
		$sanitized = absint( $id );
		return $sanitized;
	}

	/**
	 * Sanitize variation ID
	 *
	 * @param mixed $id The variation ID to sanitize.
	 * @return int The sanitized variation ID.
	 */
	public function sanitize_variation_id( $id ) {
		// Convert to integer and ensure non-negative (0 allowed for simple products)
		$sanitized = absint( $id );
		return $sanitized;
	}

	/**
	 * Sanitize discount type
	 *
	 * @param mixed $type The discount type to sanitize.
	 * @return string The sanitized discount type ('percent', 'fixed', 'price', or 'coupon').
	 */
	public function sanitize_discount_type( $type ) {
		$sanitized = sanitize_text_field( $type );

		// Normalize 'percentage' to 'percent'
		if ( 'percentage' === $sanitized ) {
			$sanitized = 'percent';
		}

		$allowed_types = array( 'fixed', 'percent', 'price', 'coupon' );
		return in_array( $sanitized, $allowed_types, true ) ? $sanitized : 'percent';
	}
}
