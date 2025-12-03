<?php
/**
 * Validators
 *
 * @package StoreUpgradesManager
 */

namespace StoreUpgradesManager\Data;

/**
 * Class Validators
 *
 * Validates upgrade configuration data including:
 * - Product and variation existence
 * - Discount types and values
 * - Self-referential mappings
 * - Duplicate entries
 */
class Validators {

	/**
	 * Validate a single upgrade item.
	 *
	 * @param array $item The upgrade item to validate.
	 * @param int   $source_product_id The product ID this upgrade belongs to.
	 * @return array Array with 'valid' (bool) and 'errors' (array) keys.
	 */
	public static function validate_item( array $item, int $source_product_id ): array {
		$errors = array();

		// Validate product_id exists and is a valid product.
		if ( empty( $item['product_id'] ) ) {
			$errors[] = __( 'Product ID is required.', 'cf-store-upgrades-manager' );
		} else {
			$product_id = absint( $item['product_id'] );
			if ( ! self::is_valid_product( $product_id ) ) {
				$errors[] = sprintf(
					/* translators: %d: product ID */
					__( 'Product ID %d does not exist or is not a valid product.', 'cf-store-upgrades-manager' ),
					$product_id
				);
			}

			// Check for self-referential mapping.
			if ( $product_id === $source_product_id ) {
				$errors[] = __( 'A product cannot be an upgrade to itself.', 'cf-store-upgrades-manager' );
			}
		}

		// Validate variation_id if provided.
		if ( ! empty( $item['variation_id'] ) ) {
			$variation_id = absint( $item['variation_id'] );
			if ( ! self::is_valid_variation( $variation_id, $item['product_id'] ?? 0 ) ) {
				$errors[] = sprintf(
					/* translators: %d: variation ID */
					__( 'Variation ID %d does not exist or does not belong to the selected product.', 'cf-store-upgrades-manager' ),
					$variation_id
				);
			}
		}

		// Validate discount_type.
		if ( empty( $item['discount_type'] ) ) {
			$errors[] = __( 'Discount type is required.', 'cf-store-upgrades-manager' );
		} elseif ( ! in_array( $item['discount_type'], array( 'percent', 'fixed' ), true ) ) {
			$errors[] = __( 'Discount type must be either "percent" or "fixed".', 'cf-store-upgrades-manager' );
		}

		// Validate discount_value.
		if ( ! isset( $item['discount_value'] ) ) {
			$errors[] = __( 'Discount value is required.', 'cf-store-upgrades-manager' );
		} else {
			$discount_value = floatval( $item['discount_value'] );
			$discount_type  = $item['discount_type'] ?? '';

			if ( $discount_value < 0 ) {
				$errors[] = __( 'Discount value cannot be negative.', 'cf-store-upgrades-manager' );
			}

			if ( 'percent' === $discount_type && $discount_value > 100 ) {
				$errors[] = __( 'Percentage discount cannot exceed 100%.', 'cf-store-upgrades-manager' );
			}
		}

		return array(
			'valid'  => empty( $errors ),
			'errors' => $errors,
		);
	}

	/**
	 * Validate an array of upgrade items.
	 *
	 * @param array $items Array of upgrade items.
	 * @param int   $source_product_id The product ID these upgrades belong to.
	 * @return array Array with 'valid' (bool) and 'errors' (array) keys.
	 */
	public static function validate_items( array $items, int $source_product_id ): array {
		$errors         = array();
		$seen_upgrades  = array();

		foreach ( $items as $index => $item ) {
			// Validate individual item.
			$result = self::validate_item( $item, $source_product_id );

			if ( ! $result['valid'] ) {
				foreach ( $result['errors'] as $error ) {
					$errors[] = sprintf(
						/* translators: 1: item index, 2: error message */
						__( 'Item #%1$d: %2$s', 'cf-store-upgrades-manager' ),
						$index + 1,
						$error
					);
				}
				continue;
			}

			// Check for duplicates.
			$product_id   = absint( $item['product_id'] );
			$variation_id = ! empty( $item['variation_id'] ) ? absint( $item['variation_id'] ) : 0;
			$upgrade_key  = $product_id . '-' . $variation_id;

			if ( in_array( $upgrade_key, $seen_upgrades, true ) ) {
				$errors[] = sprintf(
					/* translators: %d: item index */
					__( 'Item #%d: Duplicate upgrade entry detected.', 'cf-store-upgrades-manager' ),
					$index + 1
				);
			} else {
				$seen_upgrades[] = $upgrade_key;
			}
		}

		return array(
			'valid'  => empty( $errors ),
			'errors' => $errors,
		);
	}

	/**
	 * Check if a product ID is valid.
	 *
	 * @param int $product_id The product ID to check.
	 * @return bool True if valid, false otherwise.
	 */
	public static function is_valid_product( int $product_id ): bool {
		if ( $product_id <= 0 ) {
			return false;
		}

		$product = wc_get_product( $product_id );

		if ( ! $product || ! is_a( $product, 'WC_Product' ) ) {
			return false;
		}

		return true;
	}

	/**
	 * Check if a variation ID is valid and belongs to the specified product.
	 *
	 * @param int $variation_id The variation ID to check.
	 * @param int $product_id The parent product ID.
	 * @return bool True if valid, false otherwise.
	 */
	public static function is_valid_variation( int $variation_id, int $product_id ): bool {
		if ( $variation_id <= 0 ) {
			return false;
		}

		$variation = wc_get_product( $variation_id );

		if ( ! $variation || ! is_a( $variation, 'WC_Product_Variation' ) ) {
			return false;
		}

		// Verify the variation belongs to the specified product.
		if ( $variation->get_parent_id() !== $product_id ) {
			return false;
		}

		return true;
	}

	/**
	 * Sanitize and prepare a single upgrade item for storage.
	 *
	 * @param array $item Raw upgrade item data.
	 * @return array Sanitized upgrade item.
	 */
	public static function sanitize_item( array $item ): array {
		return array(
			'product_id'     => isset( $item['product_id'] ) ? absint( $item['product_id'] ) : 0,
			'variation_id'   => ! empty( $item['variation_id'] ) ? absint( $item['variation_id'] ) : null,
			'discount_type'  => isset( $item['discount_type'] ) && in_array( $item['discount_type'], array( 'percent', 'fixed' ), true )
				? sanitize_text_field( $item['discount_type'] )
				: 'percent',
			'discount_value' => isset( $item['discount_value'] ) ? floatval( $item['discount_value'] ) : 0.0,
			'sort_order'     => isset( $item['sort_order'] ) ? absint( $item['sort_order'] ) : 0,
		);
	}

	/**
	 * Sanitize an array of upgrade items.
	 *
	 * @param array $items Array of raw upgrade items.
	 * @return array Array of sanitized upgrade items.
	 */
	public static function sanitize_items( array $items ): array {
		return array_map( array( self::class, 'sanitize_item' ), $items );
	}
}
