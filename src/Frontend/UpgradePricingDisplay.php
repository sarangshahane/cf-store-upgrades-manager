<?php
/**
 * Upgrade Pricing Display
 *
 * Unified pricing calculation layer for annual proration, lifetime, and bundle upgrades.
 * Implements production-ready pricing logic using WCS_Switch_Cart_Item for accurate proration.
 *
 * @package StoreUpgradesManager
 */

namespace StoreUpgradesManager\Frontend;

use StoreUpgradesManager\Traits\SingletonTrait;

/**
 * Class UpgradePricingDisplay
 *
 * Handles all pricing calculations for upgrade scenarios:
 * - Annual subscription proration using WCS_Switch_Cart_Item
 * - Lifetime product catalog price differences
 * - Bundle pricing with subscription credits
 */
class UpgradePricingDisplay {

	use SingletonTrait;

	/**
	 * Get complete display pricing data for an upgrade.
	 *
	 * @param int $subscription_id Subscription ID.
	 * @param int $item_id         Subscription item ID.
	 * @param int $product_id      Target product ID.
	 * @param int $variation_id    Target variation ID (0 for simple products).
	 * @return array Pricing breakdown array with raw and formatted values.
	 */
	public function get_display_pricing( int $subscription_id, int $item_id, int $product_id, int $variation_id = 0 ): array {
		// Get subscription and item
		if ( ! function_exists( 'wcs_get_subscription' ) ) {
			return $this->get_fallback_pricing( $product_id, $variation_id );
		}

		$subscription = wcs_get_subscription( $subscription_id );
		if ( ! $subscription ) {
			return $this->get_fallback_pricing( $product_id, $variation_id );
		}

		$order_item = function_exists( 'wcs_get_order_item' ) ? wcs_get_order_item( $item_id, $subscription ) : null;
		if ( ! $order_item ) {
			return $this->get_fallback_pricing( $product_id, $variation_id );
		}

		// Get target product
		$target_product = $variation_id > 0 ? wc_get_product( $variation_id ) : wc_get_product( $product_id );
		if ( ! $target_product ) {
			return $this->get_fallback_pricing( $product_id, $variation_id );
		}

		// Get current product
		$current_product = $order_item->get_product();
		if ( ! $current_product ) {
			return $this->get_fallback_pricing( $product_id, $variation_id );
		}

		// Determine pricing type
		if ( $this->is_lifetime_product( $product_id, $variation_id ) ) {
			return $this->get_lifetime_amount( $subscription, $order_item, $target_product, $current_product );
		}

		if ( $this->is_bundle_product( $product_id ) ) {
			return $this->get_bundle_amount( $subscription, $order_item, $target_product, $current_product );
		}

		// Default: Annual proration
		return $this->get_prorated_amount( $subscription, $order_item, $target_product, $current_product, $product_id, $variation_id );
	}

	/**
	 * Calculate prorated upgrade amount using WCS_Switch_Cart_Item.
	 *
	 * @param \WC_Subscription $subscription    Subscription object.
	 * @param \WC_Order_Item   $order_item      Current subscription item.
	 * @param \WC_Product      $target_product  Target upgrade product.
	 * @param \WC_Product      $current_product Current subscription product.
	 * @param int              $product_id      Product ID.
	 * @param int              $variation_id    Variation ID.
	 * @return array Pricing breakdown.
	 */
	public function get_prorated_amount( $subscription, $order_item, $target_product, $current_product, int $product_id, int $variation_id ): array {
		// Check if WCS_Switch_Cart_Item is available
		if ( ! class_exists( 'WCS_Switch_Cart_Item' ) ) {
			return $this->get_fallback_pricing_from_product( $target_product );
		}

		// Prepare cart item structure for switch calculation
		$cart_item = array(
			'product_id'   => $product_id,
			'variation_id' => $variation_id,
			'quantity'     => 1,
			'data'         => $target_product,
			'subscription_switch' => array(
				'subscription_id' => $subscription->get_id(),
				'item_id'         => $order_item->get_id(),
			),
		);

		try {
			// Create switch item for proration calculation
			$switch_item = new \WCS_Switch_Cart_Item( $cart_item, $subscription, $order_item );

			// Ensure timestamps are set
			if ( empty( $switch_item->next_payment_timestamp ) ) {
				$next_payment = $subscription->get_time( 'next_payment' );
				if ( $next_payment ) {
					$switch_item->next_payment_timestamp = $next_payment;
				}
			}

			if ( empty( $switch_item->end_timestamp ) ) {
				$end_time = $subscription->get_time( 'end' );
				if ( $end_time ) {
					$switch_item->end_timestamp = $end_time;
				}
			}

			// Get pricing components
			$new_price        = (float) $target_product->get_price();
			$current_price    = (float) $current_product->get_price();
			$price_difference = $new_price - $current_price;

			// Calculate proration using WCS filter (CRITICAL: matches OLD plugin)
			$days_in_old_cycle = max( 1, (int) $switch_item->get_days_in_old_cycle() );
			$upgrade_amount = apply_filters(
				'wcs_switch_proration_extra_to_pay',
				0,
				$switch_item->subscription,
				$switch_item->cart_item,
				$days_in_old_cycle
			);

			// Fallback to product price if filter returns invalid value
			if ( ! is_numeric( $upgrade_amount ) || $upgrade_amount < 0.01 ) {
				$upgrade_amount = $new_price;
			}

			// Calculate proration credit for display purposes
			$days_until_next_payment = $switch_item->get_days_until_next_payment();
			$amount_paid_this_period = $switch_item->get_total_paid_for_current_period();

			$proration_credit = 0.0;
			if ( $days_in_old_cycle > 0 && $days_until_next_payment > 0 ) {
				$proration_credit = ( $current_price * $days_until_next_payment ) / $days_in_old_cycle;
			}

			// Get next payment date
			$next_payment_date = $subscription->get_date( 'next_payment' );
			$renewal_date      = $next_payment_date ? $next_payment_date : '';

			// Build comprehensive breakdown
			return array(
				'raw_price'           => $upgrade_amount,
				'formatted_price'     => wc_price( $upgrade_amount ),
				'breakdown'           => array(
					'type'                => 'annual_proration',
					'new_price'           => $new_price,
					'new_price_formatted' => wc_price( $new_price ),
					'current_price'       => $current_price,
					'current_price_formatted' => wc_price( $current_price ),
					'price_difference'    => $price_difference,
					'price_difference_formatted' => wc_price( abs( $price_difference ) ),
					'proration_credit'    => $proration_credit,
					'proration_credit_formatted' => wc_price( $proration_credit ),
					'amount_paid'         => $amount_paid_this_period,
					'amount_paid_formatted' => wc_price( $amount_paid_this_period ),
					'next_payment'        => $renewal_date,
					'renewal_date'        => $renewal_date,
					'days_remaining'      => $days_until_next_payment,
					'days_in_cycle'       => $days_in_old_cycle,
					'billing_interval'    => $subscription->get_billing_interval(),
					'billing_period'      => $subscription->get_billing_period(),
				),
			);

		} catch ( \Exception $e ) {
			// Fallback to simple calculation if WCS_Switch_Cart_Item fails
			return $this->get_simple_proration_fallback( $subscription, $target_product, $current_product );
		}
	}

	/**
	 * Calculate lifetime product upgrade amount.
	 *
	 * Uses catalog price difference without proration.
	 *
	 * @param \WC_Subscription $subscription    Subscription object.
	 * @param \WC_Order_Item   $order_item      Current subscription item.
	 * @param \WC_Product      $target_product  Target lifetime product.
	 * @param \WC_Product      $current_product Current subscription product.
	 * @return array Pricing breakdown.
	 */
	public function get_lifetime_amount( $subscription, $order_item, $target_product, $current_product ): array {
		$new_price     = (float) $target_product->get_price();
		$current_price = (float) $current_product->get_price();
		$upgrade_fee   = $new_price - $current_price;

		// Ensure minimum upgrade fee
		if ( $upgrade_fee < 0.01 ) {
			$upgrade_fee = $new_price;
		}

		$upgrade_fee = max( 0, $upgrade_fee );

		return array(
			'raw_price'       => $upgrade_fee,
			'formatted_price' => wc_price( $upgrade_fee ),
			'breakdown'       => array(
				'type'                => 'lifetime',
				'new_price'           => $new_price,
				'new_price_formatted' => wc_price( $new_price ),
				'current_price'       => $current_price,
				'current_price_formatted' => wc_price( $current_price ),
				'upgrade_fee'         => $upgrade_fee,
				'upgrade_fee_formatted' => wc_price( $upgrade_fee ),
				'payment_date'        => date_i18n( 'F j, Y' ),
				'is_one_time'         => true,
			),
		);
	}

	/**
	 * Calculate bundle upgrade amount with subscription credits.
	 *
	 * @param \WC_Subscription $subscription    Subscription object.
	 * @param \WC_Order_Item   $order_item      Current subscription item.
	 * @param \WC_Product      $target_product  Target bundle product.
	 * @param \WC_Product      $current_product Current subscription product.
	 * @return array Pricing breakdown.
	 */
	public function get_bundle_amount( $subscription, $order_item, $target_product, $current_product ): array {
		$bundle_price     = (float) $target_product->get_price();
		$current_price    = (float) $current_product->get_price();
		$subscription_total = (float) $subscription->get_total();

		// Calculate subscription credit (time-based)
		$next_payment_date = $subscription->get_date( 'next_payment' );
		$next_payment_timestamp = $next_payment_date ? strtotime( $next_payment_date ) : 0;

		$subscription_credit = 0.0;
		if ( $next_payment_timestamp > time() ) {
			$days_remaining = max( 0, ( $next_payment_timestamp - time() ) / DAY_IN_SECONDS );
			
			// Calculate billing cycle in days
			$billing_interval = $subscription->get_billing_interval();
			$billing_period   = $subscription->get_billing_period();
			
			$days_in_cycle = $billing_interval;
			if ( 'month' === $billing_period ) {
				$days_in_cycle = $billing_interval * 30;
			} elseif ( 'year' === $billing_period ) {
				$days_in_cycle = $billing_interval * 365;
			} elseif ( 'week' === $billing_period ) {
				$days_in_cycle = $billing_interval * 7;
			}

			if ( $days_in_cycle > 0 ) {
				$subscription_credit = ( $current_price * $days_remaining ) / $days_in_cycle;
			}
		}

		// Calculate bundle upgrade price
		$bundle_upgrade_price = max( 0, $bundle_price - $subscription_credit );

		// Get overlapping subscriptions (for multi-subscription bundles)
		$overlapping_credits = $this->calculate_overlapping_subscription_credits( $subscription );

		// Apply overlapping credits if any
		$total_credits = $subscription_credit + $overlapping_credits;
		$final_price = max( 0, $bundle_price - $total_credits );

		return array(
			'raw_price'       => $final_price,
			'formatted_price' => wc_price( $final_price ),
			'breakdown'       => array(
				'type'                => 'bundle',
				'bundle_price'        => $bundle_price,
				'bundle_price_formatted' => wc_price( $bundle_price ),
				'subscription_credit' => $subscription_credit,
				'subscription_credit_formatted' => wc_price( $subscription_credit ),
				'overlapping_credits' => $overlapping_credits,
				'overlapping_credits_formatted' => wc_price( $overlapping_credits ),
				'total_credits'       => $total_credits,
				'total_credits_formatted' => wc_price( $total_credits ),
				'payment_date'        => date_i18n( 'F j, Y' ),
				'next_payment'        => $subscription->get_date_to_display( 'next_payment' ),
				'renewal_date'        => $subscription->get_date( 'next_payment' ),
			),
		);
	}

	/**
	 * Check if product is a lifetime product.
	 *
	 * @param int $product_id   Product ID.
	 * @param int $variation_id Variation ID.
	 * @return bool True if lifetime product.
	 */
	private function is_lifetime_product( int $product_id, int $variation_id ): bool {
		// Check variation first
		if ( $variation_id > 0 ) {
			$is_lifetime = get_post_meta( $variation_id, '_is_lifetime', true );
			if ( 'yes' === $is_lifetime ) {
				return true;
			}
		}

		// Check parent product
		$is_lifetime = get_post_meta( $product_id, '_is_lifetime', true );
		return 'yes' === $is_lifetime;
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
	 * Calculate credits from overlapping subscriptions (for bundle upgrades).
	 *
	 * @param \WC_Subscription $subscription Current subscription.
	 * @return float Total credits from overlapping subscriptions.
	 */
	private function calculate_overlapping_subscription_credits( $subscription ): float {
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

			// Calculate billing cycle
			$billing_interval = $other_subscription->get_billing_interval();
			$billing_period   = $other_subscription->get_billing_period();
			
			$days_in_cycle = $billing_interval;
			if ( 'month' === $billing_period ) {
				$days_in_cycle = $billing_interval * 30;
			} elseif ( 'year' === $billing_period ) {
				$days_in_cycle = $billing_interval * 365;
			} elseif ( 'week' === $billing_period ) {
				$days_in_cycle = $billing_interval * 7;
			}

			if ( $days_in_cycle > 0 ) {
				$credit = ( $subscription_total * $days_remaining ) / $days_in_cycle;
				$total_credits += $credit;
			}
		}

		return max( 0, $total_credits );
	}

	/**
	 * Simple proration fallback when WCS_Switch_Cart_Item fails.
	 *
	 * @param \WC_Subscription $subscription    Subscription object.
	 * @param \WC_Product      $target_product  Target product.
	 * @param \WC_Product      $current_product Current product.
	 * @return array Pricing breakdown.
	 */
	private function get_simple_proration_fallback( $subscription, $target_product, $current_product ): array {
		$new_price     = (float) $target_product->get_price();
		$current_price = (float) $current_product->get_price();
		$price_difference = $new_price - $current_price;

		// Simple time-based proration
		$next_payment_date = $subscription->get_date( 'next_payment' );
		$proration_credit = 0.0;

		if ( $next_payment_date ) {
			$next_payment_timestamp = strtotime( $next_payment_date );
			if ( $next_payment_timestamp > time() ) {
				$days_remaining = ( $next_payment_timestamp - time() ) / DAY_IN_SECONDS;
				
				$billing_interval = $subscription->get_billing_interval();
				$billing_period   = $subscription->get_billing_period();
				
				$days_in_cycle = $billing_interval;
				if ( 'month' === $billing_period ) {
					$days_in_cycle = $billing_interval * 30;
				} elseif ( 'year' === $billing_period ) {
					$days_in_cycle = $billing_interval * 365;
				}

				if ( $days_in_cycle > 0 ) {
					$proration_credit = ( $current_price * $days_remaining ) / $days_in_cycle;
				}
			}
		}

		$upgrade_amount = max( 0, $price_difference - $proration_credit );

		return array(
			'raw_price'       => $upgrade_amount,
			'formatted_price' => wc_price( $upgrade_amount ),
			'breakdown'       => array(
				'type'                => 'annual_proration_fallback',
				'new_price'           => $new_price,
				'new_price_formatted' => wc_price( $new_price ),
				'current_price'       => $current_price,
				'current_price_formatted' => wc_price( $current_price ),
				'price_difference'    => $price_difference,
				'price_difference_formatted' => wc_price( abs( $price_difference ) ),
				'proration_credit'    => $proration_credit,
				'proration_credit_formatted' => wc_price( $proration_credit ),
				'next_payment'        => $next_payment_date ? $next_payment_date : '',
			),
		);
	}

	/**
	 * Get fallback pricing when subscription/item not found.
	 *
	 * @param int $product_id   Product ID.
	 * @param int $variation_id Variation ID.
	 * @return array Pricing breakdown.
	 */
	private function get_fallback_pricing( int $product_id, int $variation_id ): array {
		$product = $variation_id > 0 ? wc_get_product( $variation_id ) : wc_get_product( $product_id );
		
		if ( ! $product ) {
			return array(
				'raw_price'       => 0.0,
				'formatted_price' => wc_price( 0 ),
				'breakdown'       => array(
					'type'  => 'fallback',
					'error' => 'Product not found',
				),
			);
		}

		return $this->get_fallback_pricing_from_product( $product );
	}

	/**
	 * Get fallback pricing from product object.
	 *
	 * @param \WC_Product $product Product object.
	 * @return array Pricing breakdown.
	 */
	private function get_fallback_pricing_from_product( $product ): array {
		$price = (float) $product->get_price();

		return array(
			'raw_price'       => $price,
			'formatted_price' => wc_price( $price ),
			'breakdown'       => array(
				'type'                => 'fallback',
				'price'               => $price,
				'price_formatted'     => wc_price( $price ),
			),
		);
	}

	/**
	 * Get raw numeric price for an upgrade.
	 *
	 * Convenience method that returns only the calculated price as a float.
	 *
	 * @param int $subscription_id Subscription ID.
	 * @param int $item_id         Subscription item ID.
	 * @param int $product_id      Target product ID.
	 * @param int $variation_id    Target variation ID (0 for simple products).
	 * @return float Raw numeric price.
	 */
	public function get_raw_price( int $subscription_id, int $item_id, int $product_id, int $variation_id = 0 ): float {
		$pricing_data = $this->get_display_pricing( $subscription_id, $item_id, $product_id, $variation_id );
		return $pricing_data['raw_price'];
	}
}
