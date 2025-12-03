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
	 *               - product_id (int)
	 *               - variation_id (int|null)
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

		return $items;
	}

	/**
	 * Save upgrade items for a product.
	 *
	 * @param int   $product_id The product ID.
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

		// Update the items meta
		$result = update_post_meta( $product_id, self::META_KEY_ITEMS, $items );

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
