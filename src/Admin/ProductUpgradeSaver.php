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
	 *
	 * @param int $post_id Post ID.
	 *
	 * @return void
	 */
	private function save_upgrade_items( int $post_id ): void {
		$raw_items = $_POST['cf_upgrades'] ?? [];

		// Ensure we have an array.
		if ( ! is_array( $raw_items ) ) {
			UpgradeRepository::instance()->save_for_product( $post_id, [] );
			return;
		}

		// Sanitize and validate each item.
		$sanitized_items = [];
		foreach ( $raw_items as $item ) {
			$sanitized_item = $this->sanitize_upgrade_item( $item );

			if ( empty( $sanitized_item ) ) {
				continue;
			}

			// Validate the item.
			$result = Validators::validate_item( $sanitized_item, $post_id );
			if ( ! $result['valid'] ) {
				continue;
			}

			$sanitized_items[] = $sanitized_item;
		}

		// Apply filter to allow modification before saving.
		$sanitized_items = apply_filters( 'cf_upgrades_items_before_save', $sanitized_items, $post_id );

		// Save via repository.
		UpgradeRepository::instance()->save_for_product( $post_id, $sanitized_items );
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

		$product_id = isset( $item['product_id'] ) ? absint( $item['product_id'] ) : 0;

		// Product ID is required.
		if ( empty( $product_id ) ) {
			return [];
		}

		$variation_id    = isset( $item['variation_id'] ) ? absint( $item['variation_id'] ) : 0;
		$discount_type   = isset( $item['discount_type'] ) ? Sanitize::instance()->sanitize_discount_type( $item['discount_type'] ) : 'percent';
		$discount_value  = isset( $item['discount_value'] ) ? floatval( $item['discount_value'] ) : 0.0;
		$sort_order      = isset( $item['sort_order'] ) ? absint( $item['sort_order'] ) : 0;

		return [
			'product_id'     => $product_id,
			'variation_id'   => $variation_id > 0 ? $variation_id : null,
			'discount_type'  => $discount_type,
			'discount_value' => $discount_value,
			'sort_order'     => $sort_order,
		];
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
