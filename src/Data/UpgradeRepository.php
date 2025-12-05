<?php
/**
 * Upgrade Repository
 *
 * @package StoreUpgradesManager
 */

namespace StoreUpgradesManager\Data;

use StoreUpgradesManager\Traits\SingletonTrait;

/**
 * Class UpgradeRepository
 *
 * Wrapper around get_post_meta / update_post_meta for upgrade data.
 * Handles reading, writing, and deleting upgrade configuration for products.
 */
class UpgradeRepository {

	use SingletonTrait;

	/**
	 * Meta key for storing upgrade items.
	 */
	private const META_KEY_ITEMS = '_cf_upgrades_items';

	/**
	 * Meta key for storing upgrade enabled status.
	 */
	private const META_KEY_ENABLED = '_cf_upgrades_enabled';

	/**
	 * Get upgrade items for a product.
	 *
	 * @param int $product_id The product ID.
	 * @return array Array of upgrade items. Each item contains:
	 *               - from_product_id (int)
	 *               - from_variation_id (int)
	 *               - to_product_id (int)
	 *               - to_variation_id (int)
	 *               - discount_type (string) 'percent' or 'fixed'
	 *               - discount_value (float)
	 *               - sort_order (int)
	 */
	public function get_for_product( int $product_id ): array {
		if ( $product_id <= 0 ) {
			return array();
		}

		$items = get_post_meta( $product_id, self::META_KEY_ITEMS, true );

		if ( ! is_array( $items ) ) {
			return array();
		}

		// Handle backward compatibility - add from_product_id if missing
		foreach ( $items as $index => $item ) {
			if ( ! isset( $item['from_product_id'] ) ) {
				$items[ $index ]['from_product_id'] = $product_id;
			}
			if ( ! isset( $item['from_variation_id'] ) ) {
				$items[ $index ]['from_variation_id'] = 0;
			}
			// Map old keys to new keys for backward compatibility
			if ( isset( $item['product_id'] ) && ! isset( $item['to_product_id'] ) ) {
				$items[ $index ]['to_product_id'] = $item['product_id'];
			}
			if ( isset( $item['variation_id'] ) && ! isset( $item['to_variation_id'] ) ) {
				$items[ $index ]['to_variation_id'] = $item['variation_id'];
			}
		}

		return $items;
	}

	/**
	 * Get upgrade items for a specific variation.
	 *
	 * @param int $variation_id The variation ID.
	 * @return array Array of upgrade items matching the variation.
	 */
	public function get_for_variation( int $variation_id ): array {
		if ( $variation_id <= 0 ) {
			return array();
		}

		// Get parent product ID
		$variation = wc_get_product( $variation_id );
		if ( ! $variation || ! is_a( $variation, 'WC_Product_Variation' ) ) {
			return array();
		}

		$parent_product_id = $variation->get_parent_id();
		if ( ! $parent_product_id ) {
			return array();
		}

		// Load all rules from parent product
		$all_items = $this->get_for_product( $parent_product_id );

		// Filter rules for this specific variation or product-wide rules
		$filtered_items = array();
		foreach ( $all_items as $item ) {
			$from_variation_id = isset( $item['from_variation_id'] ) ? absint( $item['from_variation_id'] ) : 0;
			$from_product_id   = isset( $item['from_product_id'] ) ? absint( $item['from_product_id'] ) : 0;

			// Match if: exact variation match OR product-wide rule (from_variation_id = 0)
			if ( $from_variation_id === $variation_id || ( $from_variation_id === 0 && $from_product_id === $parent_product_id ) ) {
				$filtered_items[] = $item;
			}
		}

		return $filtered_items;
	}

	/**
	 * Save upgrade items for a product.
	 *
	 * @param int   $product_id The product ID (represents FROM product).
	 * @param array $items      Array of upgrade items to save.
	 * @return bool True on success, false on failure.
	 */
	public function save_for_product( int $product_id, array $items ): bool {
		if ( $product_id <= 0 ) {
			return false;
		}

		// If items array is empty, delete the meta instead of storing empty array
		if ( empty( $items ) ) {
			return $this->delete_for_product( $product_id );
		}

		// Filter out legacy keys to prevent corrupted mixed-format arrays
		$cleaned_items = array();
		foreach ( $items as $item ) {
			$cleaned_item = array();

			// Only keep new-format keys
			if ( isset( $item['from_product_id'] ) ) {
				$cleaned_item['from_product_id'] = $item['from_product_id'];
			}
			if ( isset( $item['from_variation_id'] ) ) {
				$cleaned_item['from_variation_id'] = $item['from_variation_id'];
			}
			if ( isset( $item['to_product_id'] ) ) {
				$cleaned_item['to_product_id'] = $item['to_product_id'];
			}
			if ( isset( $item['to_variation_id'] ) ) {
				$cleaned_item['to_variation_id'] = $item['to_variation_id'];
			}
			if ( isset( $item['discount_type'] ) ) {
				$cleaned_item['discount_type'] = $item['discount_type'];
			}
			if ( isset( $item['discount_value'] ) ) {
				$cleaned_item['discount_value'] = $item['discount_value'];
			}
			if ( isset( $item['coupon_id'] ) ) {
				$cleaned_item['coupon_id'] = $item['coupon_id'];
			}
			if ( isset( $item['sort_order'] ) ) {
				$cleaned_item['sort_order'] = $item['sort_order'];
			}

			// Only add if it has required keys
			if ( ! empty( $cleaned_item['from_product_id'] ) && ! empty( $cleaned_item['to_product_id'] ) ) {
				$cleaned_items[] = $cleaned_item;
			}
		}

		// Update the items meta
		$result = update_post_meta( $product_id, self::META_KEY_ITEMS, $cleaned_items );

		// Set enabled flag to 'yes' when saving items
		update_post_meta( $product_id, self::META_KEY_ENABLED, 'yes' );

		return false !== $result;
	}

	/**
	 * Delete upgrade items for a product.
	 *
	 * @param int $product_id The product ID.
	 * @return bool True on success, false on failure.
	 */
	public function delete_for_product( int $product_id ): bool {
		if ( $product_id <= 0 ) {
			return false;
		}

		// Delete both the items and enabled flag
		$items_deleted   = delete_post_meta( $product_id, self::META_KEY_ITEMS );
		$enabled_deleted = delete_post_meta( $product_id, self::META_KEY_ENABLED );

		return $items_deleted || $enabled_deleted;
	}

	/**
	 * List all upgrade rules across all products.
	 * Admin-only utility method for validation and viewing all mappings.
	 *
	 * @return array Array of all upgrade rules with product_id context.
	 */
	public function list_all_rules(): array {
		global $wpdb;

		// Query all products containing upgrade rules
		$results = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT post_id, meta_value FROM {$wpdb->postmeta} WHERE meta_key = %s",
				self::META_KEY_ITEMS
			),
			ARRAY_A
		);

		if ( empty( $results ) ) {
			return array();
		}

		$all_rules = array();
		foreach ( $results as $row ) {
			$product_id = absint( $row['post_id'] );
			$items      = maybe_unserialize( $row['meta_value'] );

			if ( is_array( $items ) ) {
				foreach ( $items as $item ) {
					$item['_source_product_id'] = $product_id;
					$all_rules[]                = $item;
				}
			}
		}

		return $all_rules;
	}

	/**
	 * Check if upgrades are enabled for a product.
	 *
	 * @param int $product_id The product ID.
	 * @return bool True if enabled, false otherwise.
	 */
	public function is_enabled_for_product( int $product_id ): bool {
		if ( $product_id <= 0 ) {
			return false;
		}

		$enabled = get_post_meta( $product_id, self::META_KEY_ENABLED, true );

		return 'yes' === $enabled;
	}

	/**
	 * Set enabled status for a product.
	 *
	 * @param int  $product_id The product ID.
	 * @param bool $enabled    Whether upgrades should be enabled.
	 * @return bool True on success, false on failure.
	 */
	public function set_enabled_for_product( int $product_id, bool $enabled ): bool {
		if ( $product_id <= 0 ) {
			return false;
		}

		$value  = $enabled ? 'yes' : 'no';
		$result = update_post_meta( $product_id, self::META_KEY_ENABLED, $value );

		return false !== $result;
	}
}
