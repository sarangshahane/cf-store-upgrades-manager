<?php
/**
 * Upgrade Cart Handler
 *
 * Handles cart modifications for subscription upgrades including:
 * - Price calculation with proration
 * - WooCommerce Subscriptions switch metadata
 * - Bundle support with overlapping subscription credits
 * - Cart redirect to checkout
 * - Custom upgrade buttons in My Account
 *
 * @package StoreUpgradesManager
 */

namespace StoreUpgradesManager\Frontend;

use StoreUpgradesManager\Traits\SingletonTrait;
use StoreUpgradesManager\Data\UpgradeRepository;

/**
 * Class UpgradeCartHandler
 *
 * Manages cart operations for subscription upgrades.
 */
class UpgradeCartHandler {

	use SingletonTrait;

	/**
	 * Upgrade repository instance.
	 *
	 * @var UpgradeRepository
	 */
	private UpgradeRepository $repository;

	/**
	 * Pricing display instance.
	 *
	 * @var UpgradePricingDisplay
	 */
	private UpgradePricingDisplay $pricing_display;

	/**
	 * Flag to prevent recursive hook execution.
	 *
	 * @var bool
	 */
	private bool $is_processing = false;

	/**
	 * Constructor.
	 */
	private function __construct() {
		$this->repository      = UpgradeRepository::instance();
		$this->pricing_display = UpgradePricingDisplay::instance();
	}

	/**
	 * Initialize hooks.
	 *
	 * @return void
	 */
	public function init(): void {
		// Cart price modification (high priority to run before WCS)
		add_action( 'woocommerce_before_calculate_totals', array( $this, 'apply_upgrade_pricing' ), 5, 1 );

		// Add to cart redirect
		add_filter( 'woocommerce_add_to_cart_redirect', array( $this, 'redirect_to_checkout' ), 10, 1 );

		// My Subscriptions upgrade button
		add_filter( 'wcs_view_subscription_actions', array( $this, 'add_upgrade_button' ), 10, 2 );

		// Override switch URL
		add_filter( 'wcs_switch_url', array( $this, 'override_switch_url' ), 10, 4 );

		// Add upgrade metadata to cart items
		add_filter( 'woocommerce_add_cart_item_data', array( $this, 'add_upgrade_metadata' ), 10, 3 );
	}

	/**
	 * Apply upgrade pricing to cart items.
	 *
	 * Detects subscription switch metadata and calculates prorated upgrade price
	 * with metabox discount applied AFTER proration.
	 *
	 * @param \WC_Cart $cart WooCommerce cart instance.
	 * @return void
	 */
	public function apply_upgrade_pricing( $cart ): void {
		// Prevent recursive execution
		if ( $this->is_processing || did_action( 'woocommerce_before_calculate_totals' ) >= 2 ) {
			return;
		}

		// Don't run in admin unless doing AJAX
		if ( is_admin() && ! wp_doing_ajax() ) {
			return;
		}

		$this->is_processing = true;

		try {
			foreach ( $cart->get_cart() as $cart_item_key => $cart_item ) {
				$this->process_cart_item_pricing( $cart_item );
			}
		} finally {
			$this->is_processing = false;
		}
	}

	/**
	 * Process individual cart item for upgrade pricing.
	 *
	 * @param array $cart_item Cart item data.
	 * @return void
	 */
	private function process_cart_item_pricing( array $cart_item ): void {
		$product = $cart_item['data'] ?? null;

		if ( ! $product instanceof \WC_Product ) {
			return;
		}

		// Check if this is a subscription switch
		$switch_data = $this->get_switch_data( $cart_item );

		if ( ! $switch_data ) {
			return;
		}

		// Get subscription and item
		$subscription = $this->get_subscription( $switch_data['subscription_id'] );
		$order_item   = $this->get_subscription_item( $subscription, $switch_data['item_id'] );

		if ( ! $subscription || ! $order_item ) {
			return;
		}

		// Get product IDs
		$product_id   = $cart_item['product_id'] ?? 0;
		$variation_id = $cart_item['variation_id'] ?? 0;

		// Check if this upgrade has a metabox discount configured
		$discount_config = $this->get_upgrade_discount_config( $order_item, $product_id, $variation_id );

		// Calculate pricing using the pricing display layer
		$pricing_data = $this->pricing_display->get_display_pricing(
			$switch_data['subscription_id'],
			$switch_data['item_id'],
			$product_id,
			$variation_id
		);

		// Get the prorated base price
		$prorated_price = $pricing_data['raw_price'];

		// Apply metabox discount AFTER proration
		if ( $discount_config ) {
			$prorated_price = $this->apply_discount(
				$prorated_price,
				$discount_config['discount_type'],
				$discount_config['discount_value']
			);
		}

		// Ensure price is non-negative
		$prorated_price = max( 0, $prorated_price );

		// Set the calculated price on the product
		$product->set_price( $prorated_price );

		// Store pricing breakdown in cart item meta for display purposes
		$cart_item['cf_upgrade_pricing'] = array(
			'prorated_price'   => $prorated_price,
			'pricing_breakdown' => $pricing_data['breakdown'],
			'discount_applied' => $discount_config ? true : false,
		);
	}

	/**
	 * Get subscription switch data from cart item.
	 *
	 * @param array $cart_item Cart item data.
	 * @return array|null Switch data or null.
	 */
	private function get_switch_data( array $cart_item ): ?array {
		// Check for WCS switch metadata
		if ( ! isset( $cart_item['subscription_switch'] ) ) {
			return null;
		}

		$switch = $cart_item['subscription_switch'];

		if ( empty( $switch['subscription_id'] ) || empty( $switch['item_id'] ) ) {
			return null;
		}

		return array(
			'subscription_id' => absint( $switch['subscription_id'] ),
			'item_id'         => absint( $switch['item_id'] ),
		);
	}

	/**
	 * Get subscription object.
	 *
	 * @param int $subscription_id Subscription ID.
	 * @return \WC_Subscription|null Subscription object or null.
	 */
	private function get_subscription( int $subscription_id ): ?\WC_Subscription {
		if ( ! function_exists( 'wcs_get_subscription' ) ) {
			return null;
		}

		$subscription = wcs_get_subscription( $subscription_id );

		return $subscription ?: null;
	}

	/**
	 * Get subscription item.
	 *
	 * @param \WC_Subscription|null $subscription Subscription object.
	 * @param int                   $item_id      Item ID.
	 * @return \WC_Order_Item_Product|null Order item or null.
	 */
	private function get_subscription_item( $subscription, int $item_id ): ?\WC_Order_Item_Product {
		if ( ! $subscription ) {
			return null;
		}

		if ( ! function_exists( 'wcs_get_order_item' ) ) {
			$items = $subscription->get_items();
			return isset( $items[ $item_id ] ) ? $items[ $item_id ] : null;
		}

		$order_item = wcs_get_order_item( $item_id, $subscription );

		return $order_item ?: null;
	}

	/**
	 * Get upgrade discount configuration.
	 *
	 * @param \WC_Order_Item_Product $order_item   Current subscription item.
	 * @param int                    $product_id   Target product ID.
	 * @param int                    $variation_id Target variation ID.
	 * @return array|null Discount config or null.
	 */
	private function get_upgrade_discount_config( $order_item, int $product_id, int $variation_id ): ?array {
		$current_product_id = $order_item->get_product_id();

		// Get upgrades for current product
		$upgrades = $this->repository->get_for_product( $current_product_id );

		if ( empty( $upgrades ) ) {
			return null;
		}

		// Find matching upgrade
		foreach ( $upgrades as $upgrade ) {
			$upgrade_product_id   = isset( $upgrade['product_id'] ) ? (int) $upgrade['product_id'] : 0;
			$upgrade_variation_id = isset( $upgrade['variation_id'] ) ? (int) $upgrade['variation_id'] : 0;

			// Match product ID and variation ID
			if ( $upgrade_product_id === $product_id && $upgrade_variation_id === $variation_id ) {
				return array(
					'discount_type'  => $upgrade['discount_type'] ?? 'percent',
					'discount_value' => (float) ( $upgrade['discount_value'] ?? 0 ),
				);
			}
		}

		return null;
	}

	/**
	 * Apply discount to price.
	 *
	 * @param float  $price          Base price.
	 * @param string $discount_type  Discount type ('percent' or 'fixed').
	 * @param float  $discount_value Discount value.
	 * @return float Discounted price.
	 */
	private function apply_discount( float $price, string $discount_type, float $discount_value ): float {
		if ( $discount_value <= 0 ) {
			return $price;
		}

		if ( 'percent' === $discount_type ) {
			$discount_amount = $price * ( $discount_value / 100 );
			return $price - $discount_amount;
		} elseif ( 'fixed' === $discount_type ) {
			return $price - $discount_value;
		}

		return $price;
	}

	/**
	 * Add upgrade metadata to cart items.
	 *
	 * Injects subscription switch metadata and bundle context when adding to cart.
	 *
	 * @param array $cart_item_data Existing cart item data.
	 * @param int   $product_id     Product ID.
	 * @param int   $variation_id   Variation ID.
	 * @return array Modified cart item data.
	 */
	public function add_upgrade_metadata( array $cart_item_data, int $product_id, int $variation_id ): array {
		// Check for subscription switch parameters
		if ( isset( $_GET['switch-subscription'] ) && isset( $_GET['item'] ) ) {
			$subscription_id = absint( $_GET['switch-subscription'] );
			$item_id         = absint( $_GET['item'] );

			// Verify nonce
			if ( ! isset( $_GET['_wcsnonce'] ) || ! wp_verify_nonce( $_GET['_wcsnonce'], 'wcs_switch_request' ) ) {
				return $cart_item_data;
			}

			// Get subscription to verify access
			$subscription = $this->get_subscription( $subscription_id );

			if ( ! $subscription || $subscription->get_user_id() !== get_current_user_id() ) {
				return $cart_item_data;
			}

			// Add WCS switch metadata
			$cart_item_data['subscription_switch'] = array(
				'subscription_id' => $subscription_id,
				'item_id'         => $item_id,
				'upgraded_or_downgraded' => 'upgraded', // Always treat as upgrade
			);

			// Add bundle context if applicable
			if ( $this->is_bundle_product( $product_id ) ) {
				$cart_item_data['cf_bundle_upgrade'] = array(
					'is_bundle'          => true,
					'subscription_id'    => $subscription_id,
					'overlapping_credits' => $this->calculate_overlapping_credits( $subscription ),
				);
			}

			// Mark this as a CF upgrade for tracking
			$cart_item_data['cf_store_upgrade'] = true;
		}

		// Check for bundle upgrade parameters
		if ( isset( $_GET['bundle-subscription'] ) && isset( $_GET['bundle-item'] ) ) {
			$subscription_id = absint( $_GET['bundle-subscription'] );
			$item_id         = absint( $_GET['bundle-item'] );

			// Verify nonce
			if ( ! isset( $_GET['_wcsnonce'] ) || ! wp_verify_nonce( $_GET['_wcsnonce'], 'wcs_switch_request' ) ) {
				return $cart_item_data;
			}

			// Get subscription to verify access
			$subscription = $this->get_subscription( $subscription_id );

			if ( ! $subscription || $subscription->get_user_id() !== get_current_user_id() ) {
				return $cart_item_data;
			}

			// Add bundle metadata
			$cart_item_data['cf_bundle_upgrade'] = array(
				'is_bundle'          => true,
				'subscription_id'    => $subscription_id,
				'item_id'            => $item_id,
				'overlapping_credits' => $this->calculate_overlapping_credits( $subscription ),
			);

			// Mark this as a CF upgrade
			$cart_item_data['cf_store_upgrade'] = true;
		}

		return $cart_item_data;
	}

	/**
	 * Check if product is a bundle.
	 *
	 * @param int $product_id Product ID.
	 * @return bool True if bundle product.
	 */
	private function is_bundle_product( int $product_id ): bool {
		$product = wc_get_product( $product_id );

		if ( ! $product ) {
			return false;
		}

		// Check if it's a bundle product type
		if ( $product->is_type( 'bundle' ) || $product->is_type( 'woocommerce-bundle' ) ) {
			return true;
		}

		// Check for bundle meta
		$is_bundle = get_post_meta( $product_id, '_is_bundle', true );

		return 'yes' === $is_bundle;
	}

	/**
	 * Calculate overlapping subscription credits for bundle upgrades.
	 *
	 * @param \WC_Subscription $subscription Current subscription.
	 * @return float Total credits from overlapping subscriptions.
	 */
	private function calculate_overlapping_credits( $subscription ): float {
		if ( ! $subscription ) {
			return 0.0;
		}

		$user_id = $subscription->get_user_id();

		if ( ! $user_id || ! function_exists( 'wcs_get_users_subscriptions' ) ) {
			return 0.0;
		}

		$all_subscriptions = wcs_get_users_subscriptions( $user_id );
		$total_credits = 0.0;

		foreach ( $all_subscriptions as $other_subscription ) {
			// Skip the current subscription
			if ( $other_subscription->get_id() === $subscription->get_id() ) {
				continue;
			}

			// Only count active subscriptions
			if ( ! $other_subscription->has_status( array( 'active', 'pending-cancel' ) ) ) {
				continue;
			}

			// Calculate credit for this subscription
			$next_payment_date = $other_subscription->get_date( 'next_payment' );

			if ( ! $next_payment_date ) {
				continue;
			}

			$next_payment_timestamp = strtotime( $next_payment_date );

			if ( $next_payment_timestamp <= time() ) {
				continue;
			}

			$subscription_total = (float) $other_subscription->get_total();
			$days_remaining = ( $next_payment_timestamp - time() ) / DAY_IN_SECONDS;

			// Calculate billing cycle in days
			$billing_interval = $other_subscription->get_billing_interval();
			$billing_period   = $other_subscription->get_billing_period();

			$days_in_cycle = $this->calculate_days_in_cycle( $billing_interval, $billing_period );

			if ( $days_in_cycle > 0 ) {
				$credit = ( $subscription_total * $days_remaining ) / $days_in_cycle;
				$total_credits += $credit;
			}
		}

		return max( 0, $total_credits );
	}

	/**
	 * Calculate days in billing cycle.
	 *
	 * @param int    $interval Billing interval.
	 * @param string $period   Billing period (day/week/month/year).
	 * @return int Days in cycle.
	 */
	private function calculate_days_in_cycle( int $interval, string $period ): int {
		$days = $interval;

		switch ( $period ) {
			case 'day':
				$days = $interval;
				break;
			case 'week':
				$days = $interval * 7;
				break;
			case 'month':
				$days = $interval * 30;
				break;
			case 'year':
				$days = $interval * 365;
				break;
		}

		return $days;
	}

	/**
	 * Redirect to checkout after adding upgrade to cart.
	 *
	 * @param string $url Default redirect URL.
	 * @return string Modified redirect URL.
	 */
	public function redirect_to_checkout( string $url ): string {
		// Check if this is an upgrade add-to-cart
		if ( isset( $_REQUEST['switch-subscription'] ) || isset( $_REQUEST['bundle-subscription'] ) ) {
			return wc_get_checkout_url();
		}

		return $url;
	}

	/**
	 * Add custom upgrade button to My Subscriptions actions.
	 *
	 * @param array            $actions      Existing actions.
	 * @param \WC_Subscription $subscription Subscription object.
	 * @return array Modified actions.
	 */
	public function add_upgrade_button( array $actions, $subscription ): array {
		// Check if subscription has items with upgrade options
		$items = $subscription->get_items();

		foreach ( $items as $item_id => $item ) {
			$product_id = $item->get_product_id();

			// Check if this product has upgrades enabled
			if ( ! $this->repository->is_enabled_for_product( $product_id ) ) {
				continue;
			}

			$upgrades = $this->repository->get_for_product( $product_id );

			if ( empty( $upgrades ) ) {
				continue;
			}

			// Add upgrade action
			$upgrade_url = $this->build_upgrade_url( $subscription->get_id(), $item_id );

			$actions['cf_upgrade'] = array(
				'url'  => $upgrade_url,
				'name' => __( 'Upgrade', 'cf-store-upgrades-manager' ),
			);

			// Only add one upgrade button per subscription
			break;
		}

		return $actions;
	}

	/**
	 * Override WCS switch URL to point to custom upgrade page.
	 *
	 * @param string           $url          Switch URL.
	 * @param int              $item_id      Item ID.
	 * @param int              $product_id   Product ID.
	 * @param \WC_Subscription $subscription Subscription object.
	 * @return string Modified URL.
	 */
	public function override_switch_url( string $url, int $item_id, int $product_id, $subscription ): string {
		// Check if this product has custom upgrades configured
		if ( ! $this->repository->is_enabled_for_product( $product_id ) ) {
			return $url;
		}

		$upgrades = $this->repository->get_for_product( $product_id );

		if ( empty( $upgrades ) ) {
			return $url;
		}

		// Build custom upgrade page URL
		return $this->build_upgrade_url( $subscription->get_id(), $item_id );
	}

	/**
	 * Build upgrade URL for subscription item.
	 *
	 * @param int $subscription_id Subscription ID.
	 * @param int $item_id         Item ID.
	 * @return string Upgrade URL.
	 */
	private function build_upgrade_url( int $subscription_id, int $item_id ): string {
		// Get upgrade page URL (from settings or default)
		$upgrade_page_url = $this->get_upgrade_page_url();

		$params = array(
			'switch-subscription' => $subscription_id,
			'item'                => $item_id,
			'_wcsnonce'           => wp_create_nonce( 'wcs_switch_request' ),
		);

		return add_query_arg( $params, $upgrade_page_url );
	}

	/**
	 * Get upgrade page URL.
	 *
	 * @return string Upgrade page URL.
	 */
	private function get_upgrade_page_url(): string {
		// Try to find page with [store_upgrades] shortcode
		$pages = get_posts(
			array(
				'post_type'      => 'page',
				'post_status'    => 'publish',
				's'              => '[store_upgrades]',
				'posts_per_page' => 1,
			)
		);

		if ( ! empty( $pages ) ) {
			return get_permalink( $pages[0]->ID );
		}

		// Fallback to My Account page
		if ( function_exists( 'wc_get_account_endpoint_url' ) ) {
			return wc_get_account_endpoint_url( 'subscriptions' );
		}

		return home_url();
	}

	/**
	 * Get raw numeric price for an upgrade.
	 *
	 * Public method to expose pricing data for external use.
	 *
	 * @param int $subscription_id Subscription ID.
	 * @param int $item_id         Item ID.
	 * @param int $product_id      Product ID.
	 * @param int $variation_id    Variation ID.
	 * @return float Raw numeric price.
	 */
	public function get_upgrade_price( int $subscription_id, int $item_id, int $product_id, int $variation_id = 0 ): float {
		$pricing_data = $this->pricing_display->get_display_pricing(
			$subscription_id,
			$item_id,
			$product_id,
			$variation_id
		);

		return $pricing_data['raw_price'];
	}

	/**
	 * Get complete pricing breakdown for an upgrade.
	 *
	 * Public method to expose full pricing data.
	 *
	 * @param int $subscription_id Subscription ID.
	 * @param int $item_id         Item ID.
	 * @param int $product_id      Product ID.
	 * @param int $variation_id    Variation ID.
	 * @return array Complete pricing breakdown.
	 */
	public function get_upgrade_pricing_breakdown( int $subscription_id, int $item_id, int $product_id, int $variation_id = 0 ): array {
		return $this->pricing_display->get_display_pricing(
			$subscription_id,
			$item_id,
			$product_id,
			$variation_id
		);
	}
}
