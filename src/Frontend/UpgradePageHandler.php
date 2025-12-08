<?php
/**
 * Upgrade Page Handler
 *
 * Handles the [store_upgrades] shortcode and frontend upgrade page logic.
 *
 * @package StoreUpgradesManager
 */

namespace StoreUpgradesManager\Frontend;

use StoreUpgradesManager\Traits\SingletonTrait;
use StoreUpgradesManager\Data\UpgradeRepository;
use StoreUpgradesManager\Utils\Sanitize;
use StoreUpgradesManager\Frontend\UrlBuilder;
use StoreUpgradesManager\Frontend\UtmTracker;

/**
 * Class UpgradePageHandler
 *
 * Manages the frontend upgrade page shortcode and routing logic.
 */
class UpgradePageHandler {

	use SingletonTrait;

	/**
	 * Upgrade repository instance.
	 *
	 * @var UpgradeRepository
	 */
	private UpgradeRepository $repository;

	/**
	 * Sanitize utility instance.
	 *
	 * @var Sanitize
	 */
	private Sanitize $sanitize;

	/**
	 * Templates helper instance.
	 *
	 * @var Templates
	 */
	private Templates $templates;

	/**
	 * Pricing display instance.
	 *
	 * @var UpgradePricingDisplay
	 */
	private UpgradePricingDisplay $pricing_display;

	/**
	 * URL builder instance.
	 *
	 * @var UrlBuilder
	 */
	private UrlBuilder $url_builder;

	/**
	 * UTM tracker instance.
	 *
	 * @var UtmTracker
	 */
	private UtmTracker $utm_tracker;

	/**
	 * Upgrade page ID from settings.
	 *
	 * @var int|null
	 */
	private ?int $upgrade_page_id = null;

	/**
	 * Constructor.
	 */
	private function __construct() {
		$this->repository      = UpgradeRepository::instance();
		$this->sanitize        = Sanitize::instance();
		$this->templates       = Templates::instance();
		$this->pricing_display = UpgradePricingDisplay::instance();
		$this->url_builder     = UrlBuilder::instance();
		$this->utm_tracker     = UtmTracker::instance();
	}

	/**
	 * Initialize hooks.
	 *
	 * @return void
	 */
	public function init(): void {
		// Register shortcode
		add_shortcode( 'store_upgrades', array( $this, 'render_shortcode' ) );

		// Enqueue frontend assets on upgrade page
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );

		// Initialize UTM tracker
		$this->utm_tracker->init();
	}

	/**
	 * Render the store upgrades shortcode.
	 *
	 * @param array  $atts    Shortcode attributes.
	 * @param string $content Shortcode content.
	 * @return string Rendered HTML output.
	 */
	public function render_shortcode( $atts = array(), $content = '' ): string {
		// Start output buffering
		ob_start();

		// Check if user is logged in
		if ( ! is_user_logged_in() ) {
			$this->render_login_form();
			return ob_get_clean();
		}

		// Parse URL parameters
		$params = $this->parse_url_params();

		// Route based on parameters
		if ( $this->is_upgrade_options_view( $params ) ) {
			$this->render_upgrade_options( $params );
		} else {
			$this->render_subscription_list();
		}

		return ob_get_clean();
	}

	/**
	 * Enqueue frontend assets.
	 *
	 * @return void
	 */
	public function enqueue_assets(): void {
		// Only load on the configured upgrade page
		if ( ! $this->is_upgrade_page() ) {
			return;
		}

		// Enqueue CSS
		wp_enqueue_style(
			'cf-store-upgrades-frontend',
			CF_STORE_UPGRADES_MANAGER_URL . 'assets/css/frontend.css',
			array(),
			CF_STORE_UPGRADES_MANAGER_VERSION
		);

		// Enqueue JS
		wp_enqueue_script(
			'cf-store-upgrades-frontend',
			CF_STORE_UPGRADES_MANAGER_URL . 'assets/js/frontend.js',
			array( 'jquery' ),
			CF_STORE_UPGRADES_MANAGER_VERSION,
			true
		);

		// Enqueue coupon copy JS
		wp_enqueue_script(
			'cf-store-upgrades-coupon-copy',
			CF_STORE_UPGRADES_MANAGER_URL . 'assets/js/coupon-copy.js',
			array( 'jquery' ),
			CF_STORE_UPGRADES_MANAGER_VERSION,
			true
		);

		// Localize script
		wp_localize_script(
			'cf-store-upgrades-frontend',
			'cfStoreUpgrades',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'cf-store-upgrades' ),
			)
		);
	}

	/**
	 * Render login form.
	 *
	 * @return void
	 */
	private function render_login_form(): void {
		echo '<div class="cf-store-user--login-form">';
		echo '<p>' . esc_html__( 'Please log in to view upgrade options.', 'cf-store-upgrades-manager' ) . '</p>';
		
		// Use WordPress login form
		wp_login_form(
			array(
				'echo'           => true,
				'redirect'       => get_permalink(),
				'form_id'        => 'cf-store-login-form',
				'label_username' => __( 'Username or Email', 'cf-store-upgrades-manager' ),
				'label_password' => __( 'Password', 'cf-store-upgrades-manager' ),
				'label_remember' => __( 'Remember Me', 'cf-store-upgrades-manager' ),
				'label_log_in'   => __( 'Log In', 'cf-store-upgrades-manager' ),
				'remember'       => true,
			)
		);
		
		echo '</div>';
	}

	/**
	 * Render subscription list view.
	 *
	 * @return void
	 */
	private function render_subscription_list(): void {
		// Check if WooCommerce Subscriptions is active
		if ( ! function_exists( 'wcs_get_users_subscriptions' ) ) {
			echo '<p>' . esc_html__( 'WooCommerce Subscriptions is required.', 'cf-store-upgrades-manager' ) . '</p>';
			return;
		}

		$user_id       = get_current_user_id();
		$subscriptions = wcs_get_users_subscriptions( $user_id );

		if ( empty( $subscriptions ) ) {
			echo '<div class="cf-store-no-subscriptions">';
			echo '<p>' . esc_html__( 'You have no active subscriptions.', 'cf-store-upgrades-manager' ) . '</p>';
			echo '</div>';
			return;
		}

		echo '<div class="cf-store-subscriptions-list">';
		echo '<h2>' . esc_html__( 'Your Subscriptions', 'cf-store-upgrades-manager' ) . '</h2>';

		foreach ( $subscriptions as $subscription ) {
			$this->render_subscription_item( $subscription );
		}

		echo '</div>';
	}

	/**
	 * Render a single subscription item.
	 *
	 * @param \WC_Subscription $subscription Subscription object.
	 * @return void
	 */
	private function render_subscription_item( $subscription ): void {
		$subscription_id = $subscription->get_id();
		$items           = $subscription->get_items();

		echo '<div class="cf-store-subscription-item">';
		echo '<h3>' . sprintf(
			/* translators: %s: Subscription ID */
			esc_html__( 'Subscription #%s', 'cf-store-upgrades-manager' ),
			esc_html( $subscription_id )
		) . '</h3>';

		echo '<ul class="cf-store-subscription-products">';

		foreach ( $items as $item_id => $item ) {
			$product_id   = $item->get_product_id();
			$variation_id = $item->get_variation_id();
			$product      = $item->get_product();

			if ( ! $product ) {
				continue;
			}

			// Check if this product has upgrade options
			$has_upgrades = $this->has_available_upgrades( $product_id );

			echo '<li>';
			echo '<span class="product-name">' . esc_html( $product->get_name() ) . '</span>';

			if ( $has_upgrades ) {
				$upgrade_url = $this->url_builder->build_upgrade_options_url( $subscription_id, $item_id );
				if ( ! empty( $upgrade_url ) ) {
					echo ' <a href="' . esc_url( $upgrade_url ) . '" class="button cf-upgrade-button">' . 
						esc_html__( 'Upgrade', 'cf-store-upgrades-manager' ) . 
						'</a>';
				}
			}

			echo '</li>';
		}

		echo '</ul>';
		echo '</div>';
	}

	/**
	 * Render upgrade options view.
	 *
	 * @param array $params URL parameters.
	 * @return void
	 */
	private function render_upgrade_options( array $params ): void {
		// Determine if this is a bundle upgrade or regular upgrade
		$is_bundle = ! empty( $params['bundle-subscription'] );

		if ( $is_bundle ) {
			$subscription_id = $params['bundle-subscription'];
			$item_id         = $params['bundle-item'];
		} else {
			$subscription_id = $params['switch-subscription'];
			$item_id         = $params['item'];
		}

		// Verify nonce
		if ( ! isset( $params['_wcsnonce'] ) || ! wp_verify_nonce( $params['_wcsnonce'], 'wcs_switch_request' ) ) {
			echo '<p class="cf-store-error">' . esc_html__( 'Invalid security token.', 'cf-store-upgrades-manager' ) . '</p>';
			return;
		}

		// Get subscription
		if ( ! function_exists( 'wcs_get_subscription' ) ) {
			echo '<p>' . esc_html__( 'WooCommerce Subscriptions is required.', 'cf-store-upgrades-manager' ) . '</p>';
			return;
		}

		$subscription = wcs_get_subscription( $subscription_id );

		if ( ! $subscription || $subscription->get_user_id() !== get_current_user_id() ) {
			echo '<p class="cf-store-error">' . esc_html__( 'Subscription not found or access denied.', 'cf-store-upgrades-manager' ) . '</p>';
			return;
		}

		// Get subscription item
		$items = $subscription->get_items();
		$item  = isset( $items[ $item_id ] ) ? $items[ $item_id ] : null;

		if ( ! $item ) {
			echo '<p class="cf-store-error">' . esc_html__( 'Subscription item not found.', 'cf-store-upgrades-manager' ) . '</p>';
			return;
		}

		// Get current product details
		$product_id      = $item->get_product_id();
		$variation_id    = $item->get_variation_id();
		$current_product = $item->get_product();

		if ( ! $current_product ) {
			echo '<p class="cf-store-error">' . esc_html__( 'Current product not found.', 'cf-store-upgrades-manager' ) . '</p>';
			return;
		}

		// Get upgrade options with full pricing data
		$upgrade_options = $this->prepare_upgrade_options_data( $product_id, $subscription, $item );

		if ( empty( $upgrade_options ) ) {
			echo '<p>' . esc_html__( 'No upgrade options available for this product.', 'cf-store-upgrades-manager' ) . '</p>';
			return;
		}

		// Separate upgrades into variations and bundles
		$variation_upgrades = array();
		$bundle_upgrades    = array();

		foreach ( $upgrade_options as $option ) {
			if ( $option['is_bundle'] ) {
				$bundle_upgrades[] = $option;
			} else {
				$variation_upgrades[] = $option;
			}
		}

		// Prepare data for template
		$template_data = array(
			'subscription'        => $subscription,
			'item'                => $item,
			'product_id'          => $product_id,
			'variation_id'        => $variation_id,
			'current_product'     => $current_product,
			'variation_upgrades'  => $variation_upgrades,
			'bundle_upgrades'     => $bundle_upgrades,
			'is_bundle'           => $is_bundle,
			'params'              => $params,
			'current_plan_id'     => $variation_id > 0 ? $variation_id : $product_id,
		);

		// Load template
		$this->templates->load_template( 'upgrade-options', $template_data );
	}

	/**
	 * Parse URL parameters.
	 *
	 * @return array Sanitized URL parameters.
	 */
	private function parse_url_params(): array {
		$params = array();

		// Regular upgrade parameters
		if ( isset( $_GET['switch-subscription'] ) ) {
			$params['switch-subscription'] = absint( $_GET['switch-subscription'] );
		}

		if ( isset( $_GET['item'] ) ) {
			$params['item'] = absint( $_GET['item'] );
		}

		// Bundle upgrade parameters
		if ( isset( $_GET['bundle-subscription'] ) ) {
			$params['bundle-subscription'] = absint( $_GET['bundle-subscription'] );
		}

		if ( isset( $_GET['bundle-item'] ) ) {
			$params['bundle-item'] = absint( $_GET['bundle-item'] );
		}

		// Nonce
		if ( isset( $_GET['_wcsnonce'] ) ) {
			$params['_wcsnonce'] = sanitize_text_field( wp_unslash( $_GET['_wcsnonce'] ) );
		}

		return $params;
	}

	/**
	 * Check if the current view should show upgrade options.
	 *
	 * @param array $params URL parameters.
	 * @return bool True if upgrade options should be shown.
	 */
	private function is_upgrade_options_view( array $params ): bool {
		// Regular upgrade view
		if ( ! empty( $params['switch-subscription'] ) && ! empty( $params['item'] ) ) {
			return true;
		}

		// Bundle upgrade view
		if ( ! empty( $params['bundle-subscription'] ) && ! empty( $params['bundle-item'] ) ) {
			return true;
		}

		return false;
	}

	/**
	 * Check if current page is the upgrade page.
	 *
	 * @return bool True if current page is the upgrade page.
	 */
	private function is_upgrade_page(): bool {
		// Check if we're on a page with the shortcode
		global $post;

		if ( ! $post ) {
			return false;
		}

		return has_shortcode( $post->post_content, 'store_upgrades' );
	}

	/**
	 * Check if a product has available upgrades.
	 *
	 * @param int $product_id Product ID.
	 * @return bool True if product has upgrades.
	 */
	private function has_available_upgrades( int $product_id ): bool {
		if ( ! $this->repository->is_enabled_for_product( $product_id ) ) {
			return false;
		}

		$upgrades = $this->repository->get_for_product( $product_id );

		return ! empty( $upgrades );
	}

	/**
	 * Get upgrade options for a product.
	 * Returns product-wide upgrade rules (where from_variation_id == 0).
	 *
	 * @param int $product_id Product ID.
	 * @return array Array of upgrade options with product details.
	 */
	private function get_upgrade_options( int $product_id ): array {
		$upgrades = $this->repository->get_for_product( $product_id );

		if ( empty( $upgrades ) ) {
			return array();
		}

		$options = array();

		foreach ( $upgrades as $upgrade ) {
			// Support both old and new field names for backward compatibility
			$to_product_id   = isset( $upgrade['to_product_id'] ) ? (int) $upgrade['to_product_id'] : ( isset( $upgrade['product_id'] ) ? (int) $upgrade['product_id'] : 0 );
			$to_variation_id = isset( $upgrade['to_variation_id'] ) ? (int) $upgrade['to_variation_id'] : ( isset( $upgrade['variation_id'] ) ? (int) $upgrade['variation_id'] : 0 );
			$from_variation_id = isset( $upgrade['from_variation_id'] ) ? (int) $upgrade['from_variation_id'] : 0;

			if ( $to_product_id <= 0 ) {
				continue;
			}

			// Only include product-wide rules (from_variation_id == 0)
			if ( $from_variation_id !== 0 ) {
				continue;
			}

			// Get product object
			$product = $to_variation_id > 0 
				? wc_get_product( $to_variation_id ) 
				: wc_get_product( $to_product_id );

			if ( ! $product ) {
				continue;
			}

			$options[] = array(
				'product_id'      => $to_product_id,
				'variation_id'    => $to_variation_id,
				'product'         => $product,
				'discount_type'   => $upgrade['discount_type'] ?? 'percent',
				'discount_value'  => (float) ( $upgrade['discount_value'] ?? 0 ),
				'sort_order'      => (int) ( $upgrade['sort_order'] ?? 0 ),
			);
		}

		// Sort by sort_order
		usort( $options, function( $a, $b ) {
			return $a['sort_order'] <=> $b['sort_order'];
		} );

		return $options;
	}

	/**
	 * Get upgrade options for a specific variation.
	 * Returns upgrade rules matching the variation or product-wide rules.
	 *
	 * @param int $variation_id Variation ID.
	 * @return array Array of upgrade options with product details.
	 */
	private function get_upgrade_options_for_variation( int $variation_id ): array {
		if ( $variation_id <= 0 ) {
			// Fallback for simple products - get product-wide rules
			return array();
		}

		$upgrades = $this->repository->get_for_variation( $variation_id );

		if ( empty( $upgrades ) ) {
			return array();
		}

		$options = array();

		foreach ( $upgrades as $upgrade ) {
			// Support both old and new field names for backward compatibility
			$to_product_id   = isset( $upgrade['to_product_id'] ) ? (int) $upgrade['to_product_id'] : ( isset( $upgrade['product_id'] ) ? (int) $upgrade['product_id'] : 0 );
			$to_variation_id = isset( $upgrade['to_variation_id'] ) ? (int) $upgrade['to_variation_id'] : ( isset( $upgrade['variation_id'] ) ? (int) $upgrade['variation_id'] : 0 );

			if ( $to_product_id <= 0 ) {
				continue;
			}

			// Get product object
			$product = $to_variation_id > 0 
				? wc_get_product( $to_variation_id ) 
				: wc_get_product( $to_product_id );

			if ( ! $product ) {
				continue;
			}

			$options[] = array(
				'product_id'      => $to_product_id,
				'variation_id'    => $to_variation_id,
				'product'         => $product,
				'discount_type'   => $upgrade['discount_type'] ?? 'percent',
				'discount_value'  => (float) ( $upgrade['discount_value'] ?? 0 ),
				'sort_order'      => (int) ( $upgrade['sort_order'] ?? 0 ),
			);
		}

		// Sort by sort_order
		usort( $options, function( $a, $b ) {
			return $a['sort_order'] <=> $b['sort_order'];
		} );

		return $options;
	}

	/**
	 * Prepare upgrade options with full pricing data.
	 *
	 * @param int              $product_id   Current product ID.
	 * @param WC_Subscription $subscription Subscription object.
	 * @param WC_Order_Item   $item         Subscription item.
	 * @return array Prepared upgrade options with pricing.
	 */
	private function prepare_upgrade_options_data( int $product_id, $subscription, $item ): array {
		// Get variation ID if this is a variation
		$variation_id = $item->get_variation_id();
	
		// Use appropriate method based on whether this is a variation
		if ( $variation_id > 0 ) {
			$upgrade_options = $this->get_upgrade_options_for_variation( $variation_id );
		} else {
			$upgrade_options = $this->get_upgrade_options( $product_id );
		}

		$prepared_options = array();
		$current_product  = $item->get_product();

		if ( ! $current_product ) {
			return array();
		}

		$subscription_id = $subscription->get_id();
		$item_id        = $item->get_id();

		// CRITICAL FIX #1: Add current plan as first option (matching OLD plugin)
		$current_plan_id = $variation_id > 0 ? $variation_id : $product_id;
		$current_plan_option = array(
			'product_id'      => $product_id,
			'variation_id'    => $variation_id,
			'product'         => $current_product,
			'discount_type'   => 'percent',
			'discount_value'  => 0,
			'sort_order'      => -1, // Always first
		);
		array_unshift( $upgrade_options, $current_plan_option );

		foreach ( $upgrade_options as $option ) {
			$upgrade_product = $option['product'];
			$upgrade_id      = $option['variation_id'] > 0 ? $option['variation_id'] : $option['product_id'];

			// Get comprehensive pricing data using the pricing display layer
			$pricing_data = $this->pricing_display->get_display_pricing(
				$subscription_id,
				$item_id,
				$option['product_id'],
				$option['variation_id']
			);

			// Extract pricing values from breakdown
			$raw_price       = $pricing_data['raw_price'];
			$breakdown       = $pricing_data['breakdown'];
			$upgrade_price   = isset( $breakdown['new_price'] ) ? $breakdown['new_price'] : (float) $upgrade_product->get_price();
			$regular_price   = (float) $upgrade_product->get_regular_price();
			$proration_credit = isset( $breakdown['proration_credit'] ) ? $breakdown['proration_credit'] : 0.0;
			$price_difference = isset( $breakdown['price_difference'] ) ? $breakdown['price_difference'] : 0.0;

			// Apply metabox discount to the calculated price
			$prorated_price = $raw_price;
			if ( $option['discount_value'] > 0 ) {
				$prorated_price = $this->apply_discount( $prorated_price, $option['discount_type'], $option['discount_value'] );
			}

			$prorated_price = max( 0, $prorated_price );

			// Check if this is a bundle product
			$is_bundle = $this->is_bundle_product( $option['product_id'] );

			// Get product features/description
			$features = $this->extract_product_features( $upgrade_product );

			// Build the option data
			$prepared_option = array(
				'product_id'       => $option['product_id'],
				'variation_id'     => $option['variation_id'],
				'upgrade_id'       => $upgrade_id,
				'product'          => $upgrade_product,
				'name'             => $upgrade_product->get_name(),
				'description'      => $upgrade_product->get_short_description(),
				'regular_price'    => $regular_price,
				'upgrade_price'    => $upgrade_price,
				'proration_credit' => $proration_credit,
				'price_difference' => $price_difference,
				'prorated_price'   => $prorated_price,
				'discount_type'    => $option['discount_type'],
				'discount_value'   => $option['discount_value'],
				'features'         => $features,
				'is_bundle'        => $is_bundle,
				'sort_order'       => $option['sort_order'],
				'coupon_code'      => $this->get_upgrade_coupon_code( $upgrade_id ),
				'pricing_breakdown' => $breakdown, // Full breakdown for advanced display
			);

			// Add recurring info for subscription products
			if ( class_exists( 'WC_Subscriptions_Product' ) && \WC_Subscriptions_Product::is_subscription( $upgrade_product ) ) {
				$prepared_option['is_subscription'] = true;
				$prepared_option['recurring_price'] = $upgrade_price;
				$prepared_option['price_string']    = \WC_Subscriptions_Product::get_price_string( $upgrade_product );
			} else {
				$prepared_option['is_subscription'] = false;
			}

			$prepared_options[] = $prepared_option;
		}

		return $prepared_options;
	}

	/**
	 * Calculate proration credit.
	 *
	 * @param \WC_Subscription $subscription           Subscription object.
	 * @param float            $current_price           Current price.
	 * @param int              $next_payment_timestamp  Next payment timestamp.
	 * @return float Proration credit amount.
	 */
	private function calculate_proration_credit( $subscription, float $current_price, int $next_payment_timestamp ): float {
		if ( $next_payment_timestamp <= time() ) {
			return 0.0;
		}

		// Get days remaining
		$days_remaining = max( 0, ( $next_payment_timestamp - time() ) / DAY_IN_SECONDS );

		// Get billing interval in days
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

		if ( $days_in_cycle <= 0 ) {
			return 0.0;
		}

		// Calculate prorated credit
		$credit = ( $current_price * $days_remaining ) / $days_in_cycle;

		return max( 0, $credit );
	}

	/**
	 * Apply discount to price.
	 *
	 * @param float  $price          Price to discount.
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

		// Check for bundle meta or custom taxonomy
		$is_bundle = get_post_meta( $product_id, '_is_bundle', true );

		return 'yes' === $is_bundle;
	}

	/**
	 * Extract product features from description.
	 *
	 * @param \WC_Product $product Product object.
	 * @return array Array of features.
	 */
	private function extract_product_features( $product ): array {
		$features    = array();
		$description = $product->get_description();

		if ( empty( $description ) ) {
			return $features;
		}

		// Extract list items from description
		if ( preg_match_all( '/<li[^>]*>(.*?)<\/li>/is', $description, $matches ) ) {
			foreach ( $matches[1] as $feature ) {
				$features[] = wp_strip_all_tags( $feature );
			}
		}

		// If no list items found, try splitting by newlines
		if ( empty( $features ) ) {
			$lines = explode( "\n", wp_strip_all_tags( $description ) );
			foreach ( $lines as $line ) {
				$line = trim( $line );
				if ( ! empty( $line ) && strlen( $line ) < 200 ) {
					$features[] = $line;
				}
			}
		}

		// Limit to first 5 features
		return array_slice( $features, 0, 5 );
	}

	/**
	 * Get upgrade coupon code if available.
	 *
	 * @param int $product_id Product ID.
	 * @return string|null Coupon code or null.
	 */
	private function get_upgrade_coupon_code( int $product_id ): ?string {
		// Check for product-specific coupon code
		$coupon_code = get_post_meta( $product_id, '_upgrade_coupon_code', true );

		if ( ! empty( $coupon_code ) ) {
			return $coupon_code;
		}

		return null;
	}

	/**
	 * Build upgrade URL.
	 *
	 * @deprecated Use UrlBuilder::build_upgrade_options_url() instead.
	 * @param int $subscription_id Subscription ID.
	 * @param int $item_id         Subscription item ID.
	 * @return string Upgrade URL.
	 */
	private function build_upgrade_url( int $subscription_id, int $item_id ): string {
		return $this->url_builder->build_upgrade_options_url( $subscription_id, $item_id );
	}

	/**
	 * Set upgrade page ID from settings.
	 *
	 * @param int $page_id Page ID.
	 * @return void
	 */
	public function set_upgrade_page_id( int $page_id ): void {
		$this->upgrade_page_id = $page_id;
	}

	/**
	 * Get upgrade page ID.
	 *
	 * @return int|null Page ID or null if not set.
	 */
	public function get_upgrade_page_id(): ?int {
		return $this->upgrade_page_id;
	}
}
