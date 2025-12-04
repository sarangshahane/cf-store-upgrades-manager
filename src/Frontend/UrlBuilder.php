<?php
/**
 * URL Builder
 *
 * Builds upgrade URLs with proper parameters and security nonces.
 * Handles both regular upgrades and bundle upgrades.
 *
 * @package StoreUpgradesManager
 */

namespace StoreUpgradesManager\Frontend;

use StoreUpgradesManager\Traits\SingletonTrait;

/**
 * Class UrlBuilder
 *
 * Builds secure upgrade URLs with proper parameters.
 */
class UrlBuilder {

	use SingletonTrait;

	/**
	 * UTM tracker instance.
	 *
	 * @var UtmTracker
	 */
	private UtmTracker $utm_tracker;

	/**
	 * Constructor.
	 */
	private function __construct() {
		$this->utm_tracker = UtmTracker::instance();
	}

	/**
	 * Build upgrade URL for a subscription item.
	 *
	 * @param int         $subscription_id Subscription ID.
	 * @param int         $item_id         Subscription item ID.
	 * @param int         $product_id      Target product ID.
	 * @param int         $variation_id    Target variation ID (0 for simple products).
	 * @param string      $product_type    Product type ('variation' or 'bundle').
	 * @param string|null $base_url        Base URL (defaults to current page permalink).
	 * @return string Upgrade URL.
	 */
	public function build_upgrade_url(
		int $subscription_id,
		int $item_id,
		int $product_id,
		int $variation_id = 0,
		string $product_type = 'variation',
		?string $base_url = null
	): string {
		// Validate subscription ownership
		if ( ! $this->validate_subscription_ownership( $subscription_id ) ) {
			return '';
		}

		// Use current page URL as base if not provided
		if ( null === $base_url ) {
			$base_url = get_permalink();
		}

		// Determine the product ID to add to cart
		$add_to_cart_id = $variation_id > 0 ? $variation_id : $product_id;

		// Build parameters based on product type
		if ( 'bundle' === $product_type ) {
			$params = $this->build_bundle_params( $subscription_id, $item_id, $add_to_cart_id );
		} else {
			$params = $this->build_variation_params( $subscription_id, $item_id, $add_to_cart_id );
		}

		// Build URL with parameters
		$url = add_query_arg( $params, $base_url );

		// Add UTM parameters if available
		$url = $this->utm_tracker->add_utm_to_url( $url );

		// Apply filters for extensibility
		$url = apply_filters( 'cf_upgrades_build_upgrade_url', $url, $subscription_id, $item_id, $product_id, $variation_id, $product_type );

		// Escape the URL for safe output
		return esc_url_raw( $url );
	}

	/**
	 * Build parameters for variation upgrade.
	 *
	 * @param int $subscription_id Subscription ID.
	 * @param int $item_id         Subscription item ID.
	 * @param int $add_to_cart_id  Product/variation ID to add to cart.
	 * @return array URL parameters.
	 */
	private function build_variation_params( int $subscription_id, int $item_id, int $add_to_cart_id ): array {
		return array(
			'add-to-cart'         => $add_to_cart_id,
			'switch-subscription' => $subscription_id,
			'item'                => $item_id,
			'_wcsnonce'           => wp_create_nonce( 'wcs_switch_request' ),
		);
	}

	/**
	 * Build parameters for bundle upgrade.
	 *
	 * @param int $subscription_id Subscription ID.
	 * @param int $item_id         Subscription item ID.
	 * @param int $add_to_cart_id  Bundle product ID to add to cart.
	 * @return array URL parameters.
	 */
	private function build_bundle_params( int $subscription_id, int $item_id, int $add_to_cart_id ): array {
		return array(
			'add-to-cart'         => $add_to_cart_id,
			'bundle-upgrade'      => 1,
			'bundle-subscription' => $subscription_id,
			'bundle-item'         => $item_id,
			'_wcsnonce'           => wp_create_nonce( 'wcs_switch_request' ),
		);
	}

	/**
	 * Build URL for viewing upgrade options (not adding to cart).
	 *
	 * @param int         $subscription_id Subscription ID.
	 * @param int         $item_id         Subscription item ID.
	 * @param bool        $is_bundle       Whether this is a bundle upgrade view.
	 * @param string|null $base_url        Base URL (defaults to current page permalink).
	 * @return string Upgrade options page URL.
	 */
	public function build_upgrade_options_url(
		int $subscription_id,
		int $item_id,
		bool $is_bundle = false,
		?string $base_url = null
	): string {
		// Validate subscription ownership
		if ( ! $this->validate_subscription_ownership( $subscription_id ) ) {
			return '';
		}

		// Use current page URL as base if not provided
		if ( null === $base_url ) {
			$base_url = get_permalink();
		}

		// Build parameters
		if ( $is_bundle ) {
			$params = array(
				'bundle-subscription' => $subscription_id,
				'bundle-item'         => $item_id,
				'_wcsnonce'           => wp_create_nonce( 'wcs_switch_request' ),
			);
		} else {
			$params = array(
				'switch-subscription' => $subscription_id,
				'item'                => $item_id,
				'_wcsnonce'           => wp_create_nonce( 'wcs_switch_request' ),
			);
		}

		// Build URL
		$url = add_query_arg( $params, $base_url );

		// Add UTM parameters
		$url = $this->utm_tracker->add_utm_to_url( $url );

		// Apply filter
		$url = apply_filters( 'cf_upgrades_build_upgrade_options_url', $url, $subscription_id, $item_id, $is_bundle );

		return esc_url_raw( $url );
	}

	/**
	 * Validate subscription ownership.
	 *
	 * Ensures current user owns the subscription.
	 *
	 * @param int $subscription_id Subscription ID.
	 * @return bool True if user owns subscription.
	 */
	private function validate_subscription_ownership( int $subscription_id ): bool {
		// Must be logged in
		if ( ! is_user_logged_in() ) {
			return false;
		}

		// Check if WooCommerce Subscriptions is active
		if ( ! function_exists( 'wcs_get_subscription' ) ) {
			return false;
		}

		// Get subscription
		$subscription = wcs_get_subscription( $subscription_id );

		if ( ! $subscription ) {
			return false;
		}

		// Verify ownership
		return $subscription->get_user_id() === get_current_user_id();
	}

	/**
	 * Build URL for WooCommerce "My Account" subscription upgrade button.
	 *
	 * @param int $subscription_id Subscription ID.
	 * @param int $item_id         Subscription item ID.
	 * @return string Upgrade button URL.
	 */
	public function build_my_account_upgrade_url( int $subscription_id, int $item_id ): string {
		// Get the upgrade page URL from settings or use default
		$upgrade_page_url = $this->get_upgrade_page_url();

		if ( empty( $upgrade_page_url ) ) {
			// Fallback to current page
			$upgrade_page_url = get_permalink();
		}

		return $this->build_upgrade_options_url( $subscription_id, $item_id, false, $upgrade_page_url );
	}

	/**
	 * Get upgrade page URL from settings or find it automatically.
	 *
	 * @return string|null Upgrade page URL.
	 */
	private function get_upgrade_page_url(): ?string {
		// Try to get from WooCommerce settings
		$page_id = get_option( 'cf_upgrades_page_id', 0 );

		if ( $page_id > 0 ) {
			$url = get_permalink( $page_id );
			if ( $url ) {
				return $url;
			}
		}

		// Try to find a page with the [store_upgrades] shortcode
		$pages = get_posts(
			array(
				'post_type'      => 'page',
				'post_status'    => 'publish',
				'posts_per_page' => 1,
				's'              => '[store_upgrades]',
			)
		);

		if ( ! empty( $pages ) ) {
			return get_permalink( $pages[0]->ID );
		}

		return null;
	}

	/**
	 * Parse upgrade URL parameters.
	 *
	 * Extracts and validates upgrade-related parameters from a URL.
	 *
	 * @param string|null $url URL to parse (null for current request).
	 * @return array Parsed parameters.
	 */
	public function parse_upgrade_url( ?string $url = null ): array {
		$params = array();

		if ( null === $url ) {
			// Parse from current request
			if ( isset( $_GET['switch-subscription'] ) ) {
				$params['switch-subscription'] = absint( $_GET['switch-subscription'] );
			}
			if ( isset( $_GET['item'] ) ) {
				$params['item'] = absint( $_GET['item'] );
			}
			if ( isset( $_GET['bundle-subscription'] ) ) {
				$params['bundle-subscription'] = absint( $_GET['bundle-subscription'] );
			}
			if ( isset( $_GET['bundle-item'] ) ) {
				$params['bundle-item'] = absint( $_GET['bundle-item'] );
			}
			if ( isset( $_GET['_wcsnonce'] ) ) {
				$params['_wcsnonce'] = sanitize_text_field( wp_unslash( $_GET['_wcsnonce'] ) );
			}
		} else {
			// Parse from URL
			$parsed_url = wp_parse_url( $url );
			if ( isset( $parsed_url['query'] ) ) {
				parse_str( $parsed_url['query'], $query_params );
				if ( isset( $query_params['switch-subscription'] ) ) {
					$params['switch-subscription'] = absint( $query_params['switch-subscription'] );
				}
				if ( isset( $query_params['item'] ) ) {
					$params['item'] = absint( $query_params['item'] );
				}
				if ( isset( $query_params['bundle-subscription'] ) ) {
					$params['bundle-subscription'] = absint( $query_params['bundle-subscription'] );
				}
				if ( isset( $query_params['bundle-item'] ) ) {
					$params['bundle-item'] = absint( $query_params['bundle-item'] );
				}
				if ( isset( $query_params['_wcsnonce'] ) ) {
					$params['_wcsnonce'] = sanitize_text_field( $query_params['_wcsnonce'] );
				}
			}
		}

		return $params;
	}

	/**
	 * Check if current request is an upgrade request.
	 *
	 * @return bool True if this is an upgrade request.
	 */
	public function is_upgrade_request(): bool {
		$params = $this->parse_upgrade_url();

		// Check for regular upgrade
		if ( ! empty( $params['switch-subscription'] ) && ! empty( $params['item'] ) ) {
			return true;
		}

		// Check for bundle upgrade
		if ( ! empty( $params['bundle-subscription'] ) && ! empty( $params['bundle-item'] ) ) {
			return true;
		}

		return false;
	}

	/**
	 * Get upgrade type from current request.
	 *
	 * @return string 'variation', 'bundle', or 'none'.
	 */
	public function get_upgrade_type(): string {
		$params = $this->parse_upgrade_url();

		if ( ! empty( $params['bundle-subscription'] ) && ! empty( $params['bundle-item'] ) ) {
			return 'bundle';
		}

		if ( ! empty( $params['switch-subscription'] ) && ! empty( $params['item'] ) ) {
			return 'variation';
		}

		return 'none';
	}
}
