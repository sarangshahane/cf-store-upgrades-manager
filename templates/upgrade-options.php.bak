<?php
/**
 * Template: Upgrade Options
 *
 * Displays upgrade options for a subscription item.
 * Includes subscription variation section, bundle section, card grid layout,
 * tooltip breakdown, coupon code blocks, and current-plan highlighting.
 *
 * Available variables:
 * @var WC_Subscription $subscription        The subscription object
 * @var WC_Order_Item   $item                The subscription item
 * @var int             $product_id          The product ID
 * @var int             $variation_id        The variation ID (if applicable)
 * @var WC_Product      $current_product     Current product object
 * @var array           $variation_upgrades  Array of variation upgrade options
 * @var array           $bundle_upgrades     Array of bundle upgrade options
 * @var bool            $is_bundle           Whether this is a bundle upgrade
 * @var array           $params              URL parameters
 * @var int             $current_plan_id     Current plan ID (variation or product)
 *
 * @package StoreUpgradesManager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

use StoreUpgradesManager\Frontend\UrlBuilder;

// Get URL builder instance for secure URL generation
$url_builder = UrlBuilder::instance();

$current_name = $current_product ? $current_product->get_name() : __( 'Unknown Product', 'cf-store-upgrades-manager' );
?>

<div class="cf-store-upgrade-options">
	
	<!-- Current Subscription Info -->
	<div class="cf-store-current-subscription">
		<h2><?php esc_html_e( 'Upgrade Your Subscription', 'cf-store-upgrades-manager' ); ?></h2>
		<p class="current-plan">
			<?php
			printf(
				/* translators: %s: Current subscription product name */
				esc_html__( 'Current Plan: %s', 'cf-store-upgrades-manager' ),
				'<strong>' . esc_html( $current_name ) . '</strong>'
			);
			?>
		</p>
		<p class="subscription-details">
			<?php
			printf(
				/* translators: 1: Subscription ID, 2: Next payment date */
				esc_html__( 'Subscription #%1$s | Next Payment: %2$s', 'cf-store-upgrades-manager' ),
				'<span class="subscription-id">' . esc_html( $subscription->get_id() ) . '</span>',
				'<span class="next-payment">' . esc_html( $subscription->get_date_to_display( 'next_payment' ) ) . '</span>'
			);
			?>
		</p>
	</div>

	<?php if ( ! empty( $variation_upgrades ) ) : ?>
		<!-- Subscription Variations Section -->
		<div class="cf-store-upgrades-section variation-upgrades-section">
			<h3 class="section-title"><?php esc_html_e( 'Upgrade to a Higher Plan', 'cf-store-upgrades-manager' ); ?></h3>
			
			<div class="cf-store-upgrade-cards">
				<?php foreach ( $variation_upgrades as $option ) : ?>
					<?php
					$upgrade_id   = $option['upgrade_id'];
					$is_current   = ( $upgrade_id === $current_plan_id );
					$card_classes = 'cf-store-upgrade-card';
					
					if ( $is_current ) {
						$card_classes .= ' current-plan';
					}
					
					// Build upgrade URL using UrlBuilder for security and UTM tracking
					$add_to_cart_url = $url_builder->build_upgrade_url(
						$subscription->get_id(),
						$item->get_id(),
						$option['product_id'],
						$option['variation_id'],
						'variation'
					);
					
					// Apply filters to URL
					$add_to_cart_url = apply_filters( 'cf_upgrades_add_to_cart_url', $add_to_cart_url, $option, $subscription, $item );
					?>
					
					<div class="<?php echo esc_attr( $card_classes ); ?>" data-product-id="<?php echo esc_attr( $upgrade_id ); ?>">
						
						<?php if ( $is_current ) : ?>
							<div class="current-plan-badge">
								<span><?php esc_html_e( 'Current Plan', 'cf-store-upgrades-manager' ); ?></span>
							</div>
						<?php endif; ?>
						
						<h3 class="plan-title"><?php echo esc_html( $option['name'] ); ?></h3>
						
						<?php if ( ! empty( $option['description'] ) ) : ?>
							<p class="plan-description"><?php echo wp_kses_post( $option['description'] ); ?></p>
						<?php endif; ?>
						
						<!-- Pricing Display -->
						<div class="price-container">
							<div class="price">
								<?php echo wp_kses_post( wc_price( $option['prorated_price'] ) ); ?>
								<span class="price-label"><?php esc_html_e( 'today', 'cf-store-upgrades-manager' ); ?></span>
								
								<!-- Price Breakdown Tooltip -->
								<span class="cf-store-price-tooltip">
									<span class="tooltip-icon">?</span>
									<div class="tooltip-content">
										<div class="tooltip-breakdown">
											<?php
											// Use enhanced pricing breakdown if available
											if ( ! empty( $option['pricing_breakdown'] ) ) :
												$breakdown = $option['pricing_breakdown'];
												$pricing_type = $breakdown['type'] ?? 'annual_proration';
												?>
												<div class="breakdown-row">
													<span class="label"><?php esc_html_e( 'New Plan Price:', 'cf-store-upgrades-manager' ); ?></span>
													<span class="value"><?php echo wp_kses_post( $breakdown['new_price_formatted'] ?? wc_price( $option['upgrade_price'] ) ); ?></span>
												</div>
												<?php if ( ! empty( $breakdown['proration_credit'] ) && $breakdown['proration_credit'] > 0 ) : ?>
													<div class="breakdown-row credit">
														<span class="label"><?php esc_html_e( 'Proration Credit:', 'cf-store-upgrades-manager' ); ?></span>
														<span class="value">-<?php echo wp_kses_post( $breakdown['proration_credit_formatted'] ?? wc_price( $breakdown['proration_credit'] ) ); ?></span>
													</div>
												<?php endif; ?>
												<?php if ( ! empty( $breakdown['days_remaining'] ) ) : ?>
													<div class="breakdown-row info">
														<span class="label"><?php esc_html_e( 'Days Remaining:', 'cf-store-upgrades-manager' ); ?></span>
														<span class="value"><?php echo esc_html( number_format( $breakdown['days_remaining'], 0 ) ); ?></span>
													</div>
												<?php endif; ?>
											<?php else : ?>
												<!-- Fallback to basic breakdown -->
												<div class="breakdown-row">
													<span class="label"><?php esc_html_e( 'New Plan Price:', 'cf-store-upgrades-manager' ); ?></span>
													<span class="value"><?php echo wp_kses_post( wc_price( $option['upgrade_price'] ) ); ?></span>
												</div>
												<?php if ( $option['proration_credit'] > 0 ) : ?>
													<div class="breakdown-row credit">
														<span class="label"><?php esc_html_e( 'Proration Credit:', 'cf-store-upgrades-manager' ); ?></span>
														<span class="value">-<?php echo wp_kses_post( wc_price( $option['proration_credit'] ) ); ?></span>
													</div>
												<?php endif; ?>
											<?php endif; ?>
											<?php if ( $option['discount_value'] > 0 ) : ?>
												<div class="breakdown-row discount">
													<span class="label">
														<?php
														if ( 'percent' === $option['discount_type'] ) {
															printf(
																/* translators: %s: Discount percentage */
																esc_html__( 'Upgrade Discount (%s%%):', 'cf-store-upgrades-manager' ),
																esc_html( number_format( $option['discount_value'], 0 ) )
															);
														} else {
															esc_html_e( 'Upgrade Discount:', 'cf-store-upgrades-manager' );
														}
														?>
													</span>
													<span class="value discount-value">
														<?php
														if ( 'percent' === $option['discount_type'] ) {
															$discount_amount = $option['price_difference'] * ( $option['discount_value'] / 100 );
															echo '-' . wp_kses_post( wc_price( $discount_amount ) );
														} else {
															echo '-' . wp_kses_post( wc_price( $option['discount_value'] ) );
														}
														?>
													</span>
												</div>
											<?php endif; ?>
											<div class="breakdown-row total">
												<span class="label"><strong><?php esc_html_e( 'You Pay Today:', 'cf-store-upgrades-manager' ); ?></strong></span>
												<span class="value"><strong><?php echo wp_kses_post( wc_price( $option['prorated_price'] ) ); ?></strong></span>
											</div>
										</div>
									</div>
								</span>
							</div>
						</div>
						
						<!-- Recurring Price Display -->
						<?php if ( ! empty( $option['is_subscription'] ) ) : ?>
							<div class="recurring-price">
								<?php echo wp_kses_post( $option['price_string'] ); ?>
							</div>
						<?php endif; ?>
						
						<!-- Features List -->
						<?php if ( ! empty( $option['features'] ) ) : ?>
							<ul class="upgrade-features">
								<?php foreach ( $option['features'] as $feature ) : ?>
									<li><?php echo esc_html( $feature ); ?></li>
								<?php endforeach; ?>
							</ul>
						<?php endif; ?>
						
						<!-- Coupon Code Block -->
						<?php if ( ! empty( $option['coupon_code'] ) ) : ?>
							<div class="coupon-code-block">
								<div class="coupon-label"><?php esc_html_e( 'Special Offer Code:', 'cf-store-upgrades-manager' ); ?></div>
								<div class="coupon-code-wrapper">
									<code class="coupon-code"><?php echo esc_html( $option['coupon_code'] ); ?></code>
									<button class="cf-copy-coupon-btn" data-coupon="<?php echo esc_attr( $option['coupon_code'] ); ?>">
										<?php esc_html_e( 'Copy', 'cf-store-upgrades-manager' ); ?>
									</button>
								</div>
							</div>
						<?php endif; ?>
						
						<!-- Action Hook Before Button -->
						<?php do_action( 'cf_upgrades_before_upgrade_button', $option, $subscription, $item ); ?>
						
						<!-- Upgrade Button -->
						<?php if ( $is_current ) : ?>
							<button class="button upgrade-button current-plan-button" disabled>
								<?php esc_html_e( 'Your Current Plan', 'cf-store-upgrades-manager' ); ?>
							</button>
						<?php else : ?>
							<a href="<?php echo esc_url( $add_to_cart_url ); ?>" 
							   class="button upgrade-button"
							   data-product-id="<?php echo esc_attr( $upgrade_id ); ?>">
								<?php esc_html_e( 'Upgrade Now', 'cf-store-upgrades-manager' ); ?>
							</a>
						<?php endif; ?>
						
					</div>
					
				<?php endforeach; ?>
			</div>
		</div>
	<?php endif; ?>

	<?php if ( ! empty( $bundle_upgrades ) ) : ?>
		<!-- Bundle Upgrades Section -->
		<div class="cf-store-upgrades-section bundle-upgrades-section">
			<h3 class="section-title"><?php esc_html_e( 'Upgrade to a Bundle', 'cf-store-upgrades-manager' ); ?></h3>
			<p class="section-description">
				<?php esc_html_e( 'Get more value with our bundle packages. Bundle upgrades replace your current subscription.', 'cf-store-upgrades-manager' ); ?>
			</p>
			
			<div class="cf-store-upgrade-cards bundle-cards">
				<?php foreach ( $bundle_upgrades as $option ) : ?>
					<?php
					$upgrade_id = $option['upgrade_id'];
					
					// Build bundle upgrade URL using UrlBuilder for security and UTM tracking
					$add_to_cart_url = $url_builder->build_upgrade_url(
						$subscription->get_id(),
						$item->get_id(),
						$option['product_id'],
						$upgrade_id,
						'bundle'
					);
					
					// Apply filters
					$add_to_cart_url = apply_filters( 'cf_upgrades_bundle_add_to_cart_url', $add_to_cart_url, $option, $subscription, $item );
					?>
					
					<div class="cf-store-upgrade-card bundle-card" data-product-id="<?php echo esc_attr( $upgrade_id ); ?>">
						
						<div class="bundle-badge">
							<span><?php esc_html_e( 'Bundle', 'cf-store-upgrades-manager' ); ?></span>
						</div>
						
						<h3 class="plan-title"><?php echo esc_html( $option['name'] ); ?></h3>
						
						<?php if ( ! empty( $option['description'] ) ) : ?>
							<p class="plan-description"><?php echo wp_kses_post( $option['description'] ); ?></p>
						<?php endif; ?>
						
						<!-- Bundle Pricing Display -->
						<div class="price-container">
							<div class="price">
								<?php echo wp_kses_post( wc_price( $option['prorated_price'] ) ); ?>
								<span class="price-label"><?php esc_html_e( 'today', 'cf-store-upgrades-manager' ); ?></span>
								
								<!-- Price Breakdown Tooltip -->
								<span class="cf-store-price-tooltip">
									<span class="tooltip-icon">?</span>
									<div class="tooltip-content">
										<div class="tooltip-breakdown">
											<?php
											// Use enhanced pricing breakdown if available
											if ( ! empty( $option['pricing_breakdown'] ) ) :
												$breakdown = $option['pricing_breakdown'];
												?>
												<div class="breakdown-row">
													<span class="label"><?php esc_html_e( 'Bundle Price:', 'cf-store-upgrades-manager' ); ?></span>
													<span class="value"><?php echo wp_kses_post( $breakdown['bundle_price_formatted'] ?? $breakdown['new_price_formatted'] ?? wc_price( $option['upgrade_price'] ) ); ?></span>
												</div>
												<?php if ( ! empty( $breakdown['subscription_credit'] ) && $breakdown['subscription_credit'] > 0 ) : ?>
													<div class="breakdown-row credit">
														<span class="label"><?php esc_html_e( 'Subscription Credit:', 'cf-store-upgrades-manager' ); ?></span>
														<span class="value">-<?php echo wp_kses_post( $breakdown['subscription_credit_formatted'] ?? wc_price( $breakdown['subscription_credit'] ) ); ?></span>
													</div>
												<?php endif; ?>
												<?php if ( ! empty( $breakdown['overlapping_credits'] ) && $breakdown['overlapping_credits'] > 0 ) : ?>
													<div class="breakdown-row credit">
														<span class="label"><?php esc_html_e( 'Other Subscriptions Credit:', 'cf-store-upgrades-manager' ); ?></span>
														<span class="value">-<?php echo wp_kses_post( $breakdown['overlapping_credits_formatted'] ?? wc_price( $breakdown['overlapping_credits'] ) ); ?></span>
													</div>
												<?php endif; ?>
											<?php else : ?>
												<!-- Fallback to basic breakdown -->
												<div class="breakdown-row">
													<span class="label"><?php esc_html_e( 'Bundle Price:', 'cf-store-upgrades-manager' ); ?></span>
													<span class="value"><?php echo wp_kses_post( wc_price( $option['upgrade_price'] ) ); ?></span>
												</div>
												<?php if ( $option['proration_credit'] > 0 ) : ?>
													<div class="breakdown-row credit">
														<span class="label"><?php esc_html_e( 'Subscription Credit:', 'cf-store-upgrades-manager' ); ?></span>
														<span class="value">-<?php echo wp_kses_post( wc_price( $option['proration_credit'] ) ); ?></span>
													</div>
												<?php endif; ?>
											<?php endif; ?>
											<?php if ( $option['discount_value'] > 0 ) : ?>
												<div class="breakdown-row discount">
													<span class="label"><?php esc_html_e( 'Bundle Discount:', 'cf-store-upgrades-manager' ); ?></span>
													<span class="value discount-value">
														<?php
														if ( 'percent' === $option['discount_type'] ) {
															$discount_amount = $option['price_difference'] * ( $option['discount_value'] / 100 );
															echo '-' . wp_kses_post( wc_price( $discount_amount ) );
														} else {
															echo '-' . wp_kses_post( wc_price( $option['discount_value'] ) );
														}
														?>
													</span>
												</div>
											<?php endif; ?>
											<div class="breakdown-row total">
												<span class="label"><strong><?php esc_html_e( 'You Pay Today:', 'cf-store-upgrades-manager' ); ?></strong></span>
												<span class="value"><strong><?php echo wp_kses_post( wc_price( $option['prorated_price'] ) ); ?></strong></span>
											</div>
										</div>
									</div>
								</span>
							</div>
						</div>
						
						<!-- Recurring Price Display -->
						<?php if ( ! empty( $option['is_subscription'] ) ) : ?>
							<div class="recurring-price">
								<?php echo wp_kses_post( $option['price_string'] ); ?>
							</div>
						<?php endif; ?>
						
						<!-- Bundle Features List -->
						<?php if ( ! empty( $option['features'] ) ) : ?>
							<ul class="upgrade-features bundle-features">
								<?php foreach ( $option['features'] as $feature ) : ?>
									<li><?php echo esc_html( $feature ); ?></li>
								<?php endforeach; ?>
							</ul>
						<?php endif; ?>
						
						<!-- Coupon Code Block -->
						<?php if ( ! empty( $option['coupon_code'] ) ) : ?>
							<div class="coupon-code-block">
								<div class="coupon-label"><?php esc_html_e( 'Bundle Offer Code:', 'cf-store-upgrades-manager' ); ?></div>
								<div class="coupon-code-wrapper">
									<code class="coupon-code"><?php echo esc_html( $option['coupon_code'] ); ?></code>
									<button class="cf-copy-coupon-btn" data-coupon="<?php echo esc_attr( $option['coupon_code'] ); ?>">
										<?php esc_html_e( 'Copy', 'cf-store-upgrades-manager' ); ?>
									</button>
								</div>
							</div>
						<?php endif; ?>
						
						<!-- Action Hook Before Button -->
						<?php do_action( 'cf_upgrades_before_bundle_button', $option, $subscription, $item ); ?>
						
						<!-- Upgrade to Bundle Button -->
						<a href="<?php echo esc_url( $add_to_cart_url ); ?>" 
						   class="button upgrade-button bundle-upgrade-button"
						   data-product-id="<?php echo esc_attr( $upgrade_id ); ?>">
							<?php esc_html_e( 'Upgrade to Bundle', 'cf-store-upgrades-manager' ); ?>
						</a>
						
					</div>
					
				<?php endforeach; ?>
			</div>
		</div>
	<?php endif; ?>
	
	<?php if ( empty( $variation_upgrades ) && empty( $bundle_upgrades ) ) : ?>
		<!-- No Upgrades Available -->
		<div class="cf-store-no-upgrades">
			<p><?php esc_html_e( 'No upgrade options are currently available for this product.', 'cf-store-upgrades-manager' ); ?></p>
		</div>
	<?php endif; ?>
	
	<!-- Back to Subscriptions Link -->
	<div class="cf-store-back-link">
		<a href="<?php echo esc_url( get_permalink() ); ?>" class="button">
			<?php esc_html_e( '&larr; Back to Subscriptions', 'cf-store-upgrades-manager' ); ?>
		</a>
	</div>
	
</div>

<?php
// Allow adding custom content after upgrade options
do_action( 'cf_upgrades_after_upgrade_options', $subscription, $item, $variation_upgrades, $bundle_upgrades );
?>
