<?php
/**
 * Bundle Switching Handler
 *
 * Enables bundle product switching for WooCommerce Subscriptions.
 * Implements filters to allow bundle products to bypass WCS restrictions.
 *
 * @package StoreUpgradesManager
 */

namespace StoreUpgradesManager\Frontend;

use StoreUpgradesManager\Traits\SingletonTrait;

/**
 * Class BundleSwitchingHandler
 *
 * Handles bundle product switching validation and cart processing.
 */
class BundleSwitchingHandler {

	use SingletonTrait;

	/**
	 * Known bundle product IDs.
	 *
	 * @var array
	 */
	private array $bundle_product_ids = array();

	/**
	 * Initialize hooks.
	 *
	 * @return void
	 */
	public function init(): void {
		// CRITICAL FIX #4: Add bundle product add-to-cart validation (matches OLD plugin)
		add_filter( 'woocommerce_add_to_cart_validation', array( $this, 'allow_bundle_add_to_cart' ), 10, 3 );
		
		// Allow bundle products to be added during subscription switch
		add_filter( 'woocommerce_is_subscription', array( $this, 'mark_bundle_as_subscription' ), 10, 3 );
		
		// Allow bundle switching validation
		add_filter( 'woocommerce_subscriptions_is_switch_valid', array( $this, 'validate_bundle_switch' ), 10, 6 );
		
		// Allow bundle products to pass WCS switch checks
		add_filter( 'woocommerce_subscriptions_can_item_be_switched', array( $this, 'allow_bundle_switching' ), 10, 3 );
		
		// Inject bundle switch context into cart item data
		add_filter( 'woocommerce_add_cart_item_data', array( $this, 'inject_bundle_switch_context' ), 10, 3 );
		
		// Mark bundle as subscription during add-to-cart validation
		add_filter( 'woocommerce_add_to_cart_validation', array( $this, 'enable_bundle_subscription_filter' ), 9 );
		add_filter( 'woocommerce_add_to_cart_validation', array( $this, 'disable_bundle_subscription_filter' ), 11 );
	}

	/**
	 * Enable bundle subscription filter during add-to-cart.
	 *
	 * @param bool $is_valid Validation status.
	 * @return bool Unchanged validation status.
	 */
	public function enable_bundle_subscription_filter( bool $is_valid ): bool {
		if ( $this->is_switch_request() ) {
			add_filter( 'woocommerce_is_subscription', array( $this, 'mark_bundle_as_subscription' ), 11, 3 );
		}
		return $is_valid;
	}

	/**
	 * Disable bundle subscription filter after add-to-cart.
	 *
	 * @param bool $is_valid Validation status.
	 * @return bool Unchanged validation status.
	 */
	public function disable_bundle_subscription_filter( bool $is_valid ): bool {
		if ( $this->is_switch_request() ) {
			remove_filter( 'woocommerce_is_subscription', array( $this, 'mark_bundle_as_subscription' ), 11, 3 );
		}
		return $is_valid;
	}

	/**
	 * Mark bundle products as subscriptions during switch validation.
	 *
	 * @param bool $is_subscription Whether product is a subscription.
	 * @param int  $product_id      Product ID.
	 * @param mixed $product        Product object.
	 * @return bool Modified subscription status.
	 */
	public function mark_bundle_as_subscription( bool $is_subscription, int $product_id, $product ): bool {
		// If already a subscription, don't modify
		if ( $is_subscription ) {
			return $is_subscription;
		}

		// Check if this is a bundle product
		if ( $this->is_bundle_product( $product_id ) ) {
			return true;
		}

		return $is_subscription;
	}

	/**
	 * Validate bundle product switching.
	 *
	 * @param bool   $is_valid      Whether switch is valid.
	 * @param int    $product_id    Product ID.
	 * @param int    $quantity      Quantity.
	 * @param int    $variation_id  Variation ID.
	 * @param mixed  $subscription  Subscription object.
	 * @param mixed  $item          Item object.
	 * @return bool Modified validation status.
	 */
	public function validate_bundle_switch( bool $is_valid, int $product_id, int $quantity, int $variation_id, $subscription, $item ): bool {
		// If already valid, don't modify
		if ( $is_valid ) {
			return $is_valid;
		}

		// Check if this is a bundle product
		$check_id = $variation_id > 0 ? $variation_id : $product_id;
		
		if ( $this->is_bundle_product( $check_id ) ) {
			// Verify subscription ownership
			if ( ! $subscription || $subscription->get_user_id() !== get_current_user_id() ) {
				return false;
			}

			// Allow bundle switching
			return true;
		}

		return $is_valid;
	}

	/**
	 * Allow bundle item switching.
	 *
	 * @param bool  $can_switch   Whether item can be switched.
	 * @param mixed $item         Order item.
	 * @param mixed $subscription Subscription object.
	 * @return bool Modified switch permission.
	 */
	public function allow_bundle_switching( bool $can_switch, $item, $subscription ): bool {
		// If already allowed, don't modify
		if ( $can_switch ) {
			return $can_switch;
		}

		// Check if we're on the upgrades page viewing bundle options
		if ( ! $this->is_upgrades_page() ) {
			return $can_switch;
		}

		// Allow viewing bundle options (not actual switching)
		return true;
	}

	/**
	 * Check if product is a bundle.
	 *
	 * @param int $product_id Product ID.
	 * @return bool True if bundle product.
	 */
	private function is_bundle_product( int $product_id ): bool {
		// Check cached list
		if ( in_array( $product_id, $this->bundle_product_ids, true ) ) {
			return true;
		}

		$product = wc_get_product( $product_id );

		if ( ! $product ) {
			return false;
		}

		// Check if it's a bundle product type
		if ( $product->is_type( 'bundle' ) || $product->is_type( 'woocommerce-bundle' ) ) {
			$this->bundle_product_ids[] = $product_id;
			return true;
		}

		// Check for bundle meta
		$is_bundle = get_post_meta( $product_id, '_is_bundle', true );

		if ( 'yes' === $is_bundle ) {
			$this->bundle_product_ids[] = $product_id;
			return true;
		}

		return false;
	}

	/**
	 * Check if this is a subscription switch request.
	 *
	 * @return bool True if switch request.
	 */
	private function is_switch_request(): bool {
		return isset( $_GET['switch-subscription'] ) || isset( $_GET['bundle-subscription'] );
	}

	/**
	 * Check if currently on upgrades page.
	 *
	 * @return bool True if on upgrades page.
	 */
	private function is_upgrades_page(): bool {
		// Check for switch-subscription parameter
		if ( ! isset( $_GET['switch-subscription'] ) && ! isset( $_GET['bundle-subscription'] ) ) {
			return false;
		}

		// Check if page contains upgrades shortcode
		global $post;
		
		if ( ! $post || ! isset( $post->post_content ) ) {
			return false;
		}

		return has_shortcode( $post->post_content, 'store_upgrades' );
	}

	/**
	 * Inject bundle switch context into cart item data.
	 *
	 * Maps bundle-specific URL parameters to WCS switch metadata.
	 *
	 * @param array $cart_item_data Cart item data.
	 * @param int   $product_id     Product ID.
	 * @param int   $variation_id   Variation ID.
	 * @return array Modified cart item data.
	 */
	public function inject_bundle_switch_context( array $cart_item_data, int $product_id, int $variation_id ): array {
		// Check if this is a bundle upgrade request
		if ( ! isset( $_GET['bundle-subscription'] ) || ! isset( $_GET['bundle-item'] ) ) {
			return $cart_item_data;
		}

		$check_id = $variation_id > 0 ? $variation_id : $product_id;
		
		if ( ! $this->is_bundle_product( $check_id ) ) {
			return $cart_item_data;
		}

		// Verify nonce
		if ( empty( $_GET['_wcsnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wcsnonce'] ) ), 'wcs_switch_request' ) ) {
			return $cart_item_data;
		}

		$subscription_id = absint( $_GET['bundle-subscription'] );
		$item_id         = absint( $_GET['bundle-item'] );

		// Verify subscription ownership
		if ( function_exists( 'wcs_get_subscription' ) ) {
			$subscription = wcs_get_subscription( $subscription_id );
			
			if ( ! $subscription || $subscription->get_user_id() !== get_current_user_id() ) {
				return $cart_item_data;
			}
		}

		// Inject WCS-compatible switch metadata
		$cart_item_data['subscription_switch'] = array(
			'subscription_id' => $subscription_id,
			'item_id'         => $item_id,
		);

		// Flag as bundle upgrade
		$cart_item_data['bundle_upgrade'] = true;

		return $cart_item_data;
	}

	/**
	 * Allow bundle products to be added to cart during upgrade.
	 *
	 * Bypasses WooToolkit/WCS restrictions when adding bundles as subscription switches.
	 *
	 * @param bool $passed      Validation status.
	 * @param int  $product_id  Product ID.
	 * @param int  $quantity    Quantity.
	 * @return bool Modified validation status.
	 */
	public function allow_bundle_add_to_cart( bool $passed, int $product_id, int $quantity ): bool {
		// Only intercept during bundle upgrade requests
		if ( ! isset( $_GET['bundle-subscription'] ) || ! isset( $_GET['bundle-item'] ) ) {
			return $passed;
		}

		// Check if this is a bundle product
		if ( ! $this->is_bundle_product( $product_id ) ) {
			return $passed;
		}

		// Verify nonce for security
		if ( empty( $_GET['_wcsnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wcsnonce'] ) ), 'wcs_switch_request' ) ) {
			return $passed;
		}

		$subscription_id = absint( $_GET['bundle-subscription'] );

		// Verify subscription exists and belongs to current user
		if ( function_exists( 'wcs_get_subscription' ) ) {
			$subscription = wcs_get_subscription( $subscription_id );
			
			if ( ! $subscription || $subscription->get_user_id() !== get_current_user_id() ) {
				return false; // Deny if subscription doesn't belong to user
			}

			// Allow the bundle to be added
			return true;
		}

		return $passed;
	}
}