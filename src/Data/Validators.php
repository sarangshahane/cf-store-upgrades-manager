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
	 * @param int   $source_product_id The product ID this upgrade belongs to (deprecated, no longer used).
	 * @return array Array with 'valid' (bool) and 'errors' (array) keys.
	 */
	public static function validate_item( array $item, int $source_product_id = 0 ): array {
		$errors = array();

		// Validate FROM product_id exists and is a valid product.
		if ( empty( $item['from_product_id'] ) ) {
			$errors[] = __( 'FROM Product ID is required.', 'cf-store-upgrades-manager' );
		} else {
			$from_product_id = absint( $item['from_product_id'] );
			if ( ! self::is_valid_product( $from_product_id ) ) {
				$errors[] = sprintf(
					/* translators: %d: product ID */
					__( 'FROM Product ID %d does not exist or is not a valid product.', 'cf-store-upgrades-manager' ),
					$from_product_id
				);
			}
		}

		// Validate TO product_id exists and is a valid product.
		if ( empty( $item['to_product_id'] ) ) {
			$errors[] = __( 'TO Product ID is required.', 'cf-store-upgrades-manager' );
		} else {
			$to_product_id = absint( $item['to_product_id'] );
			if ( ! self::is_valid_product( $to_product_id ) ) {
				$errors[] = sprintf(
					/* translators: %d: product ID */
					__( 'TO Product ID %d does not exist or is not a valid product.', 'cf-store-upgrades-manager' ),
					$to_product_id
				);
			}
		}

		// Validate FROM variation_id if provided.
		if ( ! empty( $item['from_variation_id'] ) ) {
			$from_variation_id = absint( $item['from_variation_id'] );
			$from_product_id   = absint( $item['from_product_id'] ?? 0 );
			if ( ! self::is_valid_variation( $from_variation_id, $from_product_id ) ) {
				$errors[] = sprintf(
					/* translators: %d: variation ID */
					__( 'FROM Variation ID %d does not exist or does not belong to the selected FROM product.', 'cf-store-upgrades-manager' ),
					$from_variation_id
				);
			}
		}

		// Validate TO variation_id if provided.
		// if ( ! empty( $item['to_variation_id'] ) ) {
		// 	$to_variation_id = absint( $item['to_variation_id'] );
		// 	$to_product_id   = absint( $item['to_product_id'] ?? 0 );
		// 	if ( ! self::is_valid_variation( $to_variation_id, $to_product_id ) ) {
		// 		$errors[] = sprintf(
		// 			/* translators: %d: variation ID */
		// 			__( 'TO Variation ID %d does not exist or does not belong to the selected TO product.', 'cf-store-upgrades-manager' ),
		// 			$to_variation_id
		// 		);
		// 	}
		// }

		// Check for self-referential mapping (only block same variation to itself).
		$from_variation_id = ! empty( $item['from_variation_id'] ) ? absint( $item['from_variation_id'] ) : 0;
		$to_variation_id   = ! empty( $item['to_variation_id'] ) ? absint( $item['to_variation_id'] ) : 0;

		if ( $from_variation_id > 0 && $to_variation_id > 0 && $from_variation_id === $to_variation_id ) {
			$errors[] = __( 'Cannot upgrade a variation to itself.', 'cf-store-upgrades-manager' );
		}

		// Validate discount_type.
		if ( empty( $item['discount_type'] ) ) {
			$errors[] = __( 'Discount type is required.', 'cf-store-upgrades-manager' );
		} elseif ( ! in_array( $item['discount_type'], array( 'percent', 'fixed', 'price', 'coupon' ), true ) ) {
			$errors[] = __( 'Discount type must be one of: "percent", "fixed", "price", or "coupon".', 'cf-store-upgrades-manager' );
		}

		$discount_type = $item['discount_type'] ?? '';

		// Validate coupon-specific requirements.
		if ( 'coupon' === $discount_type ) {
			if ( empty( $item['coupon_id'] ) ) {
				$errors[] = __( 'Coupon ID is required when discount type is "coupon".', 'cf-store-upgrades-manager' );
			} else {
				$coupon_id = absint( $item['coupon_id'] );
				$coupon    = new \WC_Coupon( $coupon_id );
				if ( ! $coupon || ! $coupon->get_id() ) {
					$errors[] = sprintf(
						/* translators: %d: coupon ID */
						__( 'Coupon ID %d does not exist or is not a valid coupon.', 'cf-store-upgrades-manager' ),
						$coupon_id
					);
				}
			}
		} else {
			// Validate discount_value for non-coupon types.
			if ( ! isset( $item['discount_value'] ) ) {
				$errors[] = __( 'Discount value is required.', 'cf-store-upgrades-manager' );
			} else {
				$discount_value = floatval( $item['discount_value'] );

				if ( $discount_value < 0 ) {
					$errors[] = __( 'Discount value cannot be negative.', 'cf-store-upgrades-manager' );
				}

				if ( 'percent' === $discount_type && $discount_value > 100 ) {
					$errors[] = __( 'Percentage discount cannot exceed 100%.', 'cf-store-upgrades-manager' );
				}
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

			// Check for duplicates using composite key (from_product_id, from_variation_id, to_product_id, to_variation_id).
			$from_product_id   = absint( $item['from_product_id'] ?? 0 );
			$from_variation_id = ! empty( $item['from_variation_id'] ) ? absint( $item['from_variation_id'] ) : 0;
			$to_product_id     = absint( $item['to_product_id'] ?? 0 );
			$to_variation_id   = ! empty( $item['to_variation_id'] ) ? absint( $item['to_variation_id'] ) : 0;
			$upgrade_key       = $from_product_id . '-' . $from_variation_id . '-' . $to_product_id . '-' . $to_variation_id;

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
		$sanitized = array(
			'from_product_id'   => isset( $item['from_product_id'] ) ? absint( $item['from_product_id'] ) : 0,
			'from_variation_id' => ! empty( $item['from_variation_id'] ) ? absint( $item['from_variation_id'] ) : 0,
			'to_product_id'     => isset( $item['to_product_id'] ) ? absint( $item['to_product_id'] ) : 0,
			'to_variation_id'   => ! empty( $item['to_variation_id'] ) ? absint( $item['to_variation_id'] ) : 0,
			'discount_type'     => isset( $item['discount_type'] ) && in_array( $item['discount_type'], array( 'percent', 'fixed', 'price', 'coupon' ), true )
				? sanitize_text_field( $item['discount_type'] )
				: 'percent',
			'discount_value'    => isset( $item['discount_value'] ) ? floatval( $item['discount_value'] ) : 0.0,
			'sort_order'        => isset( $item['sort_order'] ) ? absint( $item['sort_order'] ) : 0,
		);
		
		// Include coupon_id if present
		if ( isset( $item['coupon_id'] ) ) {
			$sanitized['coupon_id'] = absint( $item['coupon_id'] );
		}
		
		return $sanitized;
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
