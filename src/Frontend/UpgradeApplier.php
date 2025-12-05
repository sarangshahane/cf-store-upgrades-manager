<?php
/**
 * Upgrade Applier
 *
 * Detects upgrade pairs in WooCommerce cart and applies discounts.
 *
 * @package StoreUpgradesManager
 */

namespace StoreUpgradesManager\Frontend;

use StoreUpgradesManager\Data\UpgradeRepository;
use StoreUpgradesManager\Traits\SingletonTrait;

/**
 * Class UpgradeApplier
 *
 * Applies upgrade discounts to cart items when eligible upgrade pairs are detected.
 */
class UpgradeApplier {

	use SingletonTrait;

	/**
	 * Upgrade repository instance.
	 *
	 * @var UpgradeRepository
	 */
	private UpgradeRepository $repository;

	/**
	 * Flag to prevent recursive hook execution.
	 *
	 * @var bool
	 */
	private bool $is_processing = false;

	/**
	 * Cache for upgrade configurations by product ID.
	 *
	 * @var array<int, array>
	 */
	private array $upgrade_cache = array();

	/**
	 * Constructor.
	 */
	private function __construct() {
		$this->repository = UpgradeRepository::instance();
	}

	/**
	 * Initialize hooks.
	 *
	 * @return void
	 */
	public function init(): void {
		add_action( 'woocommerce_before_calculate_totals', array( $this, 'apply_upgrade_discounts' ), 10, 1 );
		add_filter( 'woocommerce_cart_item_price', array( $this, 'display_discounted_price' ), 10, 3 );
		add_filter( 'woocommerce_cart_item_subtotal', array( $this, 'display_discounted_subtotal' ), 10, 3 );
	}

	/**
	 * Apply upgrade discounts to cart items.
	 *
	 * Hooks into woocommerce_before_calculate_totals to modify cart item prices
	 * when eligible upgrade pairs are detected.
	 *
	 * @param \WC_Cart $cart WooCommerce cart instance.
	 * @return void
	 */
	public function apply_upgrade_discounts( $cart ): void {
		// Prevent recursive execution
		if ( $this->is_processing || did_action( 'woocommerce_before_calculate_totals' ) >= 2 ) {
			return;
		}

		$this->is_processing = true;

		try {
			$cart_items = $cart->get_cart();
			$base_products = $this->extract_base_products_from_cart( $cart_items );

			if ( empty( $base_products ) ) {
				return;
			}

			foreach ( $cart_items as $cart_item_key => $cart_item ) {
				$this->process_cart_item_for_upgrade( $cart_item, $base_products );
			}
		} finally {
			$this->is_processing = false;
		}
	}

	/**
	 * Extract base products from cart items.
	 *
	 * Returns an array of product IDs that have upgrade configurations enabled.
	 *
	 * @param array $cart_items Cart items array.
	 * @return array<int, array> Map of product_id => upgrade_items.
	 */
	private function extract_base_products_from_cart( array $cart_items ): array {
		$base_products = array();

		foreach ( $cart_items as $cart_item ) {
			$product_id = $this->get_product_id_from_cart_item( $cart_item );

			if ( $product_id <= 0 ) {
				continue;
			}

			$upgrades = $this->get_upgrades_for_product( $product_id );

			if ( ! empty( $upgrades ) && $this->repository->is_enabled_for_product( $product_id ) ) {
				$base_products[ $product_id ] = $upgrades;
			}
		}

		return $base_products;
	}

	/**
	 * Process a cart item to check if it qualifies for an upgrade discount.
	 *
	 * @param array $cart_item     Cart item data.
	 * @param array $base_products Map of base product IDs to their upgrade items.
	 * @return void
	 */
	private function process_cart_item_for_upgrade( array $cart_item, array $base_products ): void {
		$product = $cart_item['data'] ?? null;

		if ( ! $product instanceof \WC_Product ) {
			return;
		}

		$upgrade_product_id   = $this->get_product_id_from_cart_item( $cart_item );
		$upgrade_variation_id = $this->get_variation_id_from_cart_item( $cart_item );

		if ( $upgrade_product_id <= 0 ) {
			return;
		}

		// Check each base product to see if current item is an upgrade
		foreach ( $base_products as $base_product_id => $upgrades ) {
			$discount_config = $this->find_matching_upgrade( $upgrades, $upgrade_product_id, $upgrade_variation_id );

			if ( null !== $discount_config ) {
				$this->apply_discount_to_product( $product, $discount_config );
				break; // Apply only first matching discount
			}
		}
	}

	/**
	 * Find matching upgrade configuration.
	 *
	 * @param array    $upgrades           Upgrade items array.
	 * @param int      $upgrade_product_id Product ID to match.
	 * @param int|null $upgrade_variation_id Variation ID to match (optional).
	 * @return array|null Discount configuration or null if no match.
	 */
	private function find_matching_upgrade( array $upgrades, int $upgrade_product_id, ?int $upgrade_variation_id ): ?array {
		foreach ( $upgrades as $upgrade ) {
			// Support both new format (to_product_id/to_variation_id) and legacy format (product_id/variation_id)
			$to_product_id = isset( $upgrade['to_product_id'] ) ? (int) $upgrade['to_product_id'] : ( isset( $upgrade['product_id'] ) ? (int) $upgrade['product_id'] : 0 );
			$to_variation_id = isset( $upgrade['to_variation_id'] ) ? (int) $upgrade['to_variation_id'] : ( isset( $upgrade['variation_id'] ) ? (int) $upgrade['variation_id'] : 0 );
			
			$matches_product   = $to_product_id === $upgrade_product_id;
			$upgrade_var_id    = $to_variation_id > 0 ? $to_variation_id : null;
			$matches_variation = $upgrade_var_id === $upgrade_variation_id;

			if ( $matches_product && $matches_variation ) {
				return $upgrade;
			}
		}

		return null;
	}

	/**
	 * Apply discount to a product.
	 *
	 * @param \WC_Product $product         Product instance.
	 * @param array       $discount_config Discount configuration.
	 * @return void
	 */
	private function apply_discount_to_product( \WC_Product $product, array $discount_config ): void {
		$original_price = (float) $product->get_price( 'edit' );

		if ( $original_price <= 0 ) {
			return;
		}

		$discount_type  = $discount_config['discount_type'] ?? 'percent';
		$discount_value = (float) ( $discount_config['discount_value'] ?? 0 );

		if ( $discount_value <= 0 ) {
			return;
		}

		$new_price = $this->calculate_discounted_price( $original_price, $discount_type, $discount_value );

		// Allow filtering of the calculated discount
		$new_price = apply_filters( 'cf_upgrades_apply_discount', $new_price, $original_price, $discount_config, $product );

		// Ensure price doesn't go negative
		$new_price = max( 0, $new_price );

		if ( $new_price !== $original_price ) {
			$product->set_price( $new_price );
		}
	}

	/**
	 * Calculate discounted price based on discount type.
	 *
	 * @param float  $original_price Original price.
	 * @param string $discount_type  Discount type ('percent' or 'fixed').
	 * @param float  $discount_value Discount value.
	 * @return float Discounted price.
	 */
	private function calculate_discounted_price( float $original_price, string $discount_type, float $discount_value ): float {
		if ( 'percent' === $discount_type ) {
			// Percentage discount: subtract percentage from original price
			$discount_amount = $original_price * ( $discount_value / 100 );
			return $original_price - $discount_amount;
		} elseif ( 'fixed' === $discount_type ) {
			// Fixed discount: subtract fixed amount from original price
			return $original_price - $discount_value;
		}

		return $original_price;
	}

	/**
	 * Get upgrades for a product (with caching).
	 *
	 * @param int $product_id Product ID.
	 * @return array Upgrade items array.
	 */
	private function get_upgrades_for_product( int $product_id ): array {
		if ( ! isset( $this->upgrade_cache[ $product_id ] ) ) {
			$this->upgrade_cache[ $product_id ] = $this->repository->get_for_product( $product_id );
		}

		return $this->upgrade_cache[ $product_id ];
	}

	/**
	 * Get product ID from cart item.
	 *
	 * Handles both simple and variable products.
	 *
	 * @param array $cart_item Cart item data.
	 * @return int Product ID.
	 */
	private function get_product_id_from_cart_item( array $cart_item ): int {
		if ( isset( $cart_item['variation_id'] ) && $cart_item['variation_id'] > 0 ) {
			// For variable products, get parent product ID
			return (int) ( $cart_item['product_id'] ?? 0 );
		}

		return (int) ( $cart_item['product_id'] ?? 0 );
	}

	/**
	 * Get variation ID from cart item.
	 *
	 * @param array $cart_item Cart item data.
	 * @return int|null Variation ID or null if not a variation.
	 */
	private function get_variation_id_from_cart_item( array $cart_item ): ?int {
		$variation_id = $cart_item['variation_id'] ?? 0;

		return $variation_id > 0 ? (int) $variation_id : null;
	}

	/**
	 * Display discounted price in cart.
	 *
	 * @param string $price     Original price HTML.
	 * @param array  $cart_item Cart item data.
	 * @param string $cart_item_key Cart item key.
	 * @return string Modified price HTML.
	 */
	public function display_discounted_price( string $price, array $cart_item, string $cart_item_key ): string {
		$product = $cart_item['data'] ?? null;

		if ( ! $product instanceof \WC_Product ) {
			return $price;
		}

		$original_price = (float) $product->get_regular_price();
		$current_price  = (float) $product->get_price();

		// If prices differ, show strikethrough original price
		if ( $original_price > $current_price && $current_price > 0 ) {
			return sprintf(
				'<del>%s</del> <ins>%s</ins>',
				wc_price( $original_price ),
				wc_price( $current_price )
			);
		}

		return $price;
	}

	/**
	 * Display discounted subtotal in cart.
	 *
	 * @param string $subtotal  Original subtotal HTML.
	 * @param array  $cart_item Cart item data.
	 * @param string $cart_item_key Cart item key.
	 * @return string Modified subtotal HTML.
	 */
	public function display_discounted_subtotal( string $subtotal, array $cart_item, string $cart_item_key ): string {
		$product = $cart_item['data'] ?? null;

		if ( ! $product instanceof \WC_Product ) {
			return $subtotal;
		}

		$quantity       = (int) ( $cart_item['quantity'] ?? 1 );
		$original_price = (float) $product->get_regular_price();
		$current_price  = (float) $product->get_price();

		// If prices differ, show strikethrough original subtotal
		if ( $original_price > $current_price && $current_price > 0 ) {
			$original_subtotal = $original_price * $quantity;
			$current_subtotal  = $current_price * $quantity;

			return sprintf(
				'<del>%s</del> <ins>%s</ins>',
				wc_price( $original_subtotal ),
				wc_price( $current_subtotal )
			);
		}

		return $subtotal;
	}

	/**
	 * Clear upgrade cache.
	 *
	 * Useful for testing or when upgrade configurations change.
	 *
	 * @return void
	 */
	public function clear_cache(): void {
		$this->upgrade_cache = array();
	}

	/**
	 * Check if an upgrade pair exists in cart.
	 *
	 * Public method for testing and external integrations.
	 *
	 * @param int      $base_product_id Base product ID.
	 * @param int      $upgrade_product_id Upgrade product ID.
	 * @param int|null $upgrade_variation_id Upgrade variation ID (optional).
	 * @return bool True if upgrade pair exists.
	 */
	public function has_upgrade_pair_in_cart( int $base_product_id, int $upgrade_product_id, ?int $upgrade_variation_id = null ): bool {
		if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
			return false;
		}

		$cart_items    = WC()->cart->get_cart();
		$has_base      = false;
		$has_upgrade   = false;

		foreach ( $cart_items as $cart_item ) {
			$product_id   = $this->get_product_id_from_cart_item( $cart_item );
			$variation_id = $this->get_variation_id_from_cart_item( $cart_item );

			if ( $product_id === $base_product_id ) {
				$has_base = true;
			}

			if ( $product_id === $upgrade_product_id && $variation_id === $upgrade_variation_id ) {
				$has_upgrade = true;
			}

			if ( $has_base && $has_upgrade ) {
				return true;
			}
		}

		return false;
	}
}
