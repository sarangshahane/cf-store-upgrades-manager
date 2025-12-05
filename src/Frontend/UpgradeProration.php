<?php
/**
 * Upgrade Proration Filter Handler
 *
 * Implements the wcs_switch_proration_extra_to_pay filter to calculate
 * upgrade fees matching OLD plugin logic for cart/checkout consistency.
 *
 * @package StoreUpgradesManager
 */

namespace StoreUpgradesManager\Frontend;

use StoreUpgradesManager\Traits\SingletonTrait;

/**
 * Class UpgradeProration
 *
 * Handles proration calculations for subscription switches.
 */
class UpgradeProration {

	use SingletonTrait;

	/**
	 * Lifetime product IDs.
	 *
	 * @var array
	 */
	private array $lifetime_product_ids = array( 145, 121257, 159967, 161617, 160044 );

	/**
	 * Initialize hooks.
	 *
	 * @return void
	 */
	public function init(): void {
		// Register proration filter (CRITICAL: matches OLD plugin)
		add_filter( 'wcs_switch_proration_extra_to_pay', array( $this, 'calculate_upgrade_fee' ), 10, 4 );
	}

	/**
	 * Calculate upgrade fee for subscription switch.
	 *
	 * Implements OLD plugin logic from CF_Store_Upgrade_Proration::compute_switch_upgrade_fee
	 *
	 * @param float            $extra_to_pay      Default extra to pay.
	 * @param \WC_Subscription $subscription      Subscription object.
	 * @param array            $cart_item         Cart item data.
	 * @param int              $days_in_old_cycle Days in old billing cycle.
	 * @return float Calculated upgrade fee.
	 */
	public function calculate_upgrade_fee( $extra_to_pay, $subscription, $cart_item, $days_in_old_cycle ): float {
		// Validate inputs
		if ( empty( $cart_item ) || empty( $cart_item['subscription_switch'] ) ) {
			return $extra_to_pay;
		}

		$new_product = isset( $cart_item['data'] ) ? $cart_item['data'] : false;
		if ( ! $new_product || ! is_a( $new_product, 'WC_Product' ) ) {
			return $extra_to_pay;
		}

		// Skip proration for bundle upgrades
		if ( ! empty( $cart_item['bundle_upgrade'] ) ) {
			return $extra_to_pay;
		}

		$existing_item = isset( $cart_item['subscription_switch']['item_id'] ) 
			? wcs_get_order_item( $cart_item['subscription_switch']['item_id'], $subscription ) 
			: null;

		if ( ! $existing_item ) {
			return $extra_to_pay;
		}

		// Compute upgrade fee using OLD plugin logic
		$computed = $this->compute_switch_upgrade_fee( 
			$subscription, 
			$cart_item, 
			$existing_item, 
			$new_product, 
			$days_in_old_cycle 
		);

		return $computed;
	}

	/**
	 * Compute upgrade fee (OLD plugin logic).
	 *
	 * @param \WC_Subscription $subscription      Subscription object.
	 * @param array            $cart_item         Cart item data.
	 * @param \WC_Order_Item   $existing_item     Existing subscription item.
	 * @param \WC_Product      $new_product       New product.
	 * @param int              $days_in_old_cycle Days in old cycle.
	 * @return float Upgrade fee.
	 */
	private function compute_switch_upgrade_fee( $subscription, $cart_item, $existing_item, $new_product, $days_in_old_cycle ): float {
		if ( empty( $cart_item ) || ! $subscription || ! $new_product ) {
			return 0.0;
		}

		// Check if new product is lifetime
		$is_new_lifetime = in_array( $new_product->get_id(), $this->lifetime_product_ids, true );

		if ( $is_new_lifetime ) {
			// Get current product from subscription
			$current_product = null;
			foreach ( $subscription->get_items() as $item ) {
				$current_product_id = $item->get_variation_id() ? $item->get_variation_id() : $item->get_product_id();
				$current_product = wc_get_product( $current_product_id );
				if ( $current_product ) {
					break;
				}
			}

			if ( $current_product ) {
				$new_price     = (float) $new_product->get_price();
				$current_price = (float) $current_product->get_price();
				$upgrade_fee   = $new_price - $current_price;

				return max( 0.0, $upgrade_fee );
			}
		}

		// Get current product from subscription items
		$old_product = null;
		foreach ( $subscription->get_items() as $item ) {
			$current_product_id = $item->get_variation_id() ? $item->get_variation_id() : $item->get_product_id();
			$old_product = wc_get_product( $current_product_id );
			if ( $old_product ) {
				break;
			}
		}

		// Fallback to existing item
		if ( ! $old_product && $existing_item && method_exists( $existing_item, 'get_id' ) ) {
			$old_product_id = (int) wc_get_order_item_meta( $existing_item->get_id(), '_variation_id', true );
			if ( ! $old_product_id ) {
				$old_product_id = (int) wc_get_order_item_meta( $existing_item->get_id(), '_product_id', true );
			}
			$old_product = $old_product_id ? wc_get_product( $old_product_id ) : null;
		}

		if ( ! $old_product ) {
			return 0.0;
		}

		// Get regular prices
		$new_regular = (float) $new_product->get_regular_price();
		$old_regular = (float) $old_product->get_regular_price();

		if ( $new_regular <= 0 ) {
			return 0.0;
		}

		// Get billing periods
		$old_period = \WC_Subscriptions_Product::get_period( $old_product );
		$new_period = \WC_Subscriptions_Product::get_period( $new_product );

		// Monthly period handling
		if ( 'month' === $old_period ) {
			$now_ts = (int) gmdate( 'U' );
			$next_payment_ts = isset( $cart_item['subscription_switch']['next_payment_timestamp'] ) 
				? (int) $cart_item['subscription_switch']['next_payment_timestamp'] 
				: 0;

			if ( ! $next_payment_ts ) {
				$next_payment_ts = (int) $subscription->get_time( 'next_payment' );
			}

			if ( $next_payment_ts && $now_ts >= $next_payment_ts ) {
				return $new_regular;
			}

			if ( class_exists( 'WCS_Switch_Cart_Item' ) ) {
				$switch_item = new \WCS_Switch_Cart_Item( $cart_item, $subscription, $existing_item );
				$amount_paid_this_period = (float) $switch_item->get_total_paid_for_current_period();
				$qty = ! empty( $cart_item['quantity'] ) ? max( 1, (int) $cart_item['quantity'] ) : 1;
				return max( 0.0, $new_regular - ( $amount_paid_this_period / $qty ) );
			}

			return $new_regular;
		}

		// Annual/yearly proration
		$base_diff = max( 0.0, $new_regular - $old_regular );
		if ( $base_diff <= 0 ) {
			return 0.0;
		}

		// Check if purchase is today (no proration needed)
		$parent_order = $subscription->get_parent();
		$purchase_date = $parent_order && $parent_order->get_date_paid() 
			? $parent_order->get_date_paid() 
			: $subscription->get_date_created();
		$purchase_day = $purchase_date ? $purchase_date->date_i18n( 'Y-m-d' ) : gmdate( 'Y-m-d', $subscription->get_time( 'start' ) );
		$now_ts = (int) gmdate( 'U' );
		$today  = gmdate( 'Y-m-d', $now_ts );

		if ( $purchase_day === $today ) {
			return $base_diff;
		}

		// Calculate days until next payment
		$next_payment_ts = isset( $cart_item['subscription_switch']['next_payment_timestamp'] ) 
			? (int) $cart_item['subscription_switch']['next_payment_timestamp'] 
			: 0;
		$days_until_next = 0;
		if ( $next_payment_ts > $now_ts ) {
			$days_until_next = (int) ceil( ( $next_payment_ts - $now_ts ) / DAY_IN_SECONDS );
		}

		// Get days in new billing cycle
		$new_interval = \WC_Subscriptions_Product::get_interval( $new_product );
		$days_in_new  = 0;
		if ( $new_period && $new_interval ) {
			$days_in_new = ( wcs_add_time( $new_interval, $new_period, $now_ts ) - $now_ts ) / DAY_IN_SECONDS;
		}
		$days_in_new = $days_in_new > 0 ? $days_in_new : ( $days_in_old_cycle > 0 ? $days_in_old_cycle : 365 );

		// Calculate prorated upgrade fee
		return $base_diff * ( $days_until_next / $days_in_new );
	}

	/**
	 * Set lifetime product IDs.
	 *
	 * @param array $product_ids Array of lifetime product IDs.
	 * @return void
	 */
	public function set_lifetime_product_ids( array $product_ids ): void {
		$this->lifetime_product_ids = array_map( 'intval', $product_ids );
	}

	/**
	 * Get lifetime product IDs.
	 *
	 * @return array Lifetime product IDs.
	 */
	public function get_lifetime_product_ids(): array {
		return $this->lifetime_product_ids;
	}
}
