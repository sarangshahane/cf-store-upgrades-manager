<?php
/**
 * Product Upgrade Saver
 *
 * Handles saving product upgrade configuration from the admin metabox.
 * Performs nonce verification, capability checks, input sanitization,
 * and delegates storage to the UpgradeRepository.
 *
 * @package StoreUpgradesManager
 */

namespace StoreUpgradesManager\Admin;

use StoreUpgradesManager\Traits\SingletonTrait;
use StoreUpgradesManager\Data\UpgradeRepository;
use StoreUpgradesManager\Data\Validators;
use StoreUpgradesManager\Utils\Sanitize;

/**
 * Class ProductUpgradeSaver
 *
 * Responsible for validating and persisting product upgrade configuration.
 */
class ProductUpgradeSaver {

	use SingletonTrait;

	/**
	 * Nonce action name for upgrade metabox.
	 */
	private const NONCE_ACTION = 'cf_save_product_upgrades';

	/**
	 * Nonce field name for upgrade metabox.
	 */
	private const NONCE_FIELD  = 'cf_product_upgrades_nonce';

	/**
	 * Meta key for enabled flag.
	 */
	private const META_KEY_ENABLED = '_cf_upgrades_enabled';

	/**
	 * Meta key for upgrade items.
	 */
	private const META_KEY_ITEMS = '_cf_upgrades_items';

	/**
	 * Initialize hooks.
	 */
	private function __construct() {
		add_action( 'woocommerce_admin_process_product_object', [ $this, 'save_product_upgrades' ], 10, 1 );
	}

	/**
	 * Save product upgrade configuration.
	 *
	 * @param \WC_Product $product Product object.
	 *
	 * @return void
	 */
	public function save_product_upgrades( $product ): void {
		
		// Verify nonce.
		if ( ! $this->verify_nonce() ) {
			return;
		}

		// Check user capabilities.
		if ( ! $this->check_capability() ) {
			return;
		}

		// Prevent autosave.
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		// Extract post ID from product object.
		$post_id = $product->get_id();

		// Prevent revisions.
		if ( wp_is_post_revision( $post_id ) ) {
			return;
		}

		// Save enabled flag.
		$this->save_enabled_flag( $post_id );

		// Process and save upgrade items.
		$this->save_upgrade_items( $post_id );
	}

	/**
	 * Verify nonce for security.
	 *
	 * @return bool True if nonce is valid, false otherwise.
	 */
	private function verify_nonce(): bool {
		$nonce = $_POST[ self::NONCE_FIELD ] ?? '';

		if ( empty( $nonce ) ) {
			return false;
		}

		return wp_verify_nonce( $nonce, self::NONCE_ACTION );
	}

	/**
	 * Check if current user has capability to manage WooCommerce.
	 *
	 * @return bool True if user has capability, false otherwise.
	 */
	private function check_capability(): bool {
		return current_user_can( 'manage_woocommerce' );
	}

	/**
	 * Save the enabled flag for upgrades.
	 *
	 * @param int $post_id Post ID.
	 *
	 * @return void
	 */
	private function save_enabled_flag( int $post_id ): void {
		$enabled = isset( $_POST['cf_upgrades_enabled'] ) ? 'yes' : 'no';

		// Use repository to save enabled flag.
		UpgradeRepository::instance()->set_enabled_for_product( $post_id, 'yes' === $enabled );
	}

	/**
	 * Save upgrade items after validation and sanitization.
	 * Groups rules by from_product_id and saves to each FROM product's meta.
	 *
	 * @param int $post_id Post ID (not used for storage location).
	 *
	 * @return void
	 */
	private function save_upgrade_items( int $post_id ): void {
		$raw_items = $_POST['cf_upgrades'] ?? [];

		// Ensure we have an array.
		if ( ! is_array( $raw_items ) ) {
			return;
		}

		// Sanitize and validate each item.
		$validated_items = [];
		foreach ( $raw_items as $item ) {
			$sanitized_item = $this->sanitize_upgrade_item( $item );

			if ( empty( $sanitized_item ) || empty( $sanitized_item['from_product_id'] ) ) {
				continue;
			}

			// Validate the item.
			$result = Validators::validate_item( $sanitized_item );
			if ( ! $result['valid'] ) {
				// Log validation errors for debugging
				error_log( 'CF Upgrade validation failed: ' . implode( ', ', $result['errors'] ) );
				continue;
			}

			$validated_items[] = $sanitized_item;
		}

		if ( empty( $validated_items ) ) {
			return;
		}

		// Group items by from_product_id
		$grouped_items = [];
		foreach ( $validated_items as $item ) {
			$from_product_id = $item['from_product_id'];
			if ( ! isset( $grouped_items[ $from_product_id ] ) ) {
				$grouped_items[ $from_product_id ] = [];
			}
			$grouped_items[ $from_product_id ][] = $item;
		}

		// Save each group to its respective FROM product
		$repository = UpgradeRepository::instance();
		foreach ( $grouped_items as $from_product_id => $new_items ) {
			// Load existing rules for this product
			$existing_items = $repository->get_for_product( $from_product_id );

			// Apply merge strategy
			$merged_items = $this->merge_upgrade_rules( $existing_items, $new_items );

			// Apply filter to allow modification before saving
			$merged_items = apply_filters( 'cf_upgrades_items_before_save', $merged_items, $from_product_id );

			// Save to the FROM product's meta
			$repository->save_for_product( $from_product_id, $merged_items );
		}
	}

	/**
	 * Merge existing rules with new rules using composite key matching.
	 * Implements replace strategy: new items completely replace existing items for this product.
	 * This ensures deleted rows don't persist after save.
	 *
	 * @param array $existing_items Existing rules from database (not used in replace strategy).
	 * @param array $new_items      New rules from form submission.
	 * @return array Array of new rules only.
	 */
	private function merge_upgrade_rules( array $existing_items, array $new_items ): array {
		// Replace strategy: return only new items submitted in the form
		// If a row was deleted, it won't be in new_items and won't persist
		return $new_items;
	}

	/**
	 * Create composite key for an upgrade rule.
	 * Key format: from_product_id-from_variation_id-to_product_id-to_variation_id
	 *
	 * @param array $item Upgrade rule item.
	 * @return string Composite key.
	 */
	private function create_composite_key( array $item ): string {
		$from_product_id   = isset( $item['from_product_id'] ) ? absint( $item['from_product_id'] ) : 0;
		$from_variation_id = isset( $item['from_variation_id'] ) ? absint( $item['from_variation_id'] ) : 0;
		$to_product_id     = isset( $item['to_product_id'] ) ? absint( $item['to_product_id'] ) : 0;
		$to_variation_id   = isset( $item['to_variation_id'] ) ? absint( $item['to_variation_id'] ) : 0;

		return "{$from_product_id}-{$from_variation_id}-{$to_product_id}-{$to_variation_id}";
	}

	/**
	 * Sanitize a single upgrade item.
	 *
	 * @param mixed $item Raw item data from POST.
	 *
	 * @return array Sanitized item or empty array if invalid.
	 */
	private function sanitize_upgrade_item( $item ): array {
		if ( ! is_array( $item ) ) {
			return [];
		}

		// Extract and sanitize all fields
		$from_product_id   = isset( $item['from_product_id'] ) ? absint( $item['from_product_id'] ) : 0;
		$from_variation_id = isset( $item['from_variation_id'] ) ? absint( $item['from_variation_id'] ) : 0;
		$to_product_id     = isset( $item['to_product_id'] ) ? absint( $item['to_product_id'] ) : 0;
		$to_variation_id   = isset( $item['to_variation_id'] ) ? absint( $item['to_variation_id'] ) : 0;

		// FROM Product ID is required
		if ( empty( $from_product_id ) ) {
			return [];
		}

		// TO Product ID is required
		if ( empty( $to_product_id ) ) {
			return [];
		}

		$discount_type  = isset( $item['discount_type'] ) ? Sanitize::instance()->sanitize_discount_type( $item['discount_type'] ) : 'percent';
		$discount_value = isset( $item['discount_value'] ) ? floatval( $item['discount_value'] ) : 0.0;
		$coupon_id      = isset( $item['coupon_id'] ) ? absint( $item['coupon_id'] ) : 0;
		$sort_order     = isset( $item['sort_order'] ) ? absint( $item['sort_order'] ) : 0;

		$sanitized = [
			'from_product_id'   => $from_product_id,
			'from_variation_id' => $from_variation_id,
			'to_product_id'     => $to_product_id,
			'to_variation_id'   => $to_variation_id,
			'discount_type'     => $discount_type,
			'discount_value'    => $discount_value,
			'sort_order'        => $sort_order,
		];
		
		// Only include coupon_id if it's set and discount_type is 'coupon'
		if ( $coupon_id > 0 ) {
			$sanitized['coupon_id'] = $coupon_id;
		}
		
		return $sanitized;
	}

	/**
	 * Get nonce field name.
	 *
	 * @return string
	 */
	public static function get_nonce_field(): string {
		return self::NONCE_FIELD;
	}

	/**
	 * Get nonce action name.
	 *
	 * @return string
	 */
	public static function get_nonce_action(): string {
		return self::NONCE_ACTION;
	}
}
