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

<div class="cf-store-user-upgradables" role="region" aria-label="Available Upgrades">
	<div class="cf-store-user-upgradables-container">

	<?php if ( ! empty( $variation_upgrades ) ) : ?>
		<!-- Section 1: Subscription Variations -->
		<h3 class="cf-store-upgrades-card--heading"><?php echo esc_html( $current_product->get_title() ); ?></h3>
		
		<div class="cf-store-user-upgradables-items-wrapper" role="list">
			<div class="cf-store-pricing-table">
				<?php foreach ( $variation_upgrades as $option ) : ?>
					<?php
					$upgrade_id   = $option['upgrade_id'];
					$is_current   = ( $upgrade_id === $current_plan_id );
					
					// Get payment date for pricing breakdown
					$payment_date = '';
					if ( ! empty( $option['pricing_breakdown']['payment_date'] ) ) {
						$payment_date = $option['pricing_breakdown']['payment_date'];
					} elseif ( $subscription->get_date_created() ) {
						$payment_date = $subscription->get_date_created()->date_i18n( 'F j, Y' );
					} else {
						$payment_date = date_i18n( 'F j, Y' );
					}
					
					// Build card classes matching OLD plugin structure
					$buo_column_classes = array();
					$buo_column_classes[] = 'cf-store-user-upgradables-item';
					$buo_column_classes[] = 'cf-store-price-column';
					$buo_column_classes[] = 'cf-store-annual';
					$buo_column_classes[] = 'cf-store-' . (int) $option['product_id'] . '-' . (int) $upgrade_id;
					
					if ( $is_current ) {
						$buo_column_classes[] = 'cf-store-current-plan';
						$buo_column_classes[] = 'cf-store-user-upgradables-item--current'; // OLD plugin class
						$buo_column_classes[] = 'disabled';
					}
					
					if ( (int) floor( $option['prorated_price'] ) === 0 ) {
						$buo_column_classes[] = 'cf-store-zero-amount-upgrade';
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
					
					<div class="<?php echo esc_attr( implode( ' ', $buo_column_classes ) ); ?>" role="listitem">
						<div class="cf-store-price">
							<!-- Title Section -->
							<div class="cf-store-title-wrap">
								<div class="cf-store-header"><?php echo esc_html( $option['name'] ); ?></div>
							</div>
							
							<!-- Pricing Display -->
							<div class="cf-store-purchase-wrap">
								<h2 class="cf-store-purchase-cost ptable-price cf-store-h2">
									<?php echo wp_kses_post( wc_price( $option['prorated_price'] ) ); ?>
								</h2>
								<?php if ( ! $is_current ) : ?>
									<!-- Price Breakdown Tooltip (BSF Style) -->
									<span class="bsf-tooltip">
										<span class="bsf-exclamatory">i</span>
										<div class="bsf-tooltip-content">
											<ul>
												<?php
												// CRITICAL FIX #3: Match OLD plugin tooltip structure exactly
												if ( ! empty( $option['pricing_breakdown'] ) ) {
													$breakdown = $option['pricing_breakdown'];
													$new_price = $breakdown['new_price'] ?? $option['upgrade_price'];
													$current_price = $breakdown['current_price'] ?? $breakdown['amount_paid'] ?? 0;
													$price_diff = abs( $breakdown['price_difference'] ?? ( $new_price - $current_price ) );
																											
													echo '<li>Price for Product: <strong>$' . number_format( $new_price, 0 ) . '</strong></li>';
													echo '<li>You Paid: <strong>$' . number_format( $current_price, 0 ) . '</strong> (on ' . esc_html( $payment_date ) . ')</li>';
													echo '<li>Price Difference: <strong>$' . number_format( $price_diff, 0 ) . '</strong> ($' . number_format( $new_price, 0 ) . ' - $' . number_format( $current_price, 0 ) . ')</li>';
												} else {
													echo '<li>Price for Product: <strong>' . wp_kses_post( wc_price( $option['upgrade_price'] ) ) . '</strong></li>';
												}
																										
												// Use same formatted value as H2 header
												echo '<li>Effective Upgrade Price: <strong>' . wp_kses_post( wc_price( $option['prorated_price'] ) ) . '</strong></li>';
												?>
											</ul>
										</div>
									</span>
								<?php endif; ?>
							</div>
							
							<!-- Button Section -->
							<div class="cf-store-grey">
								<a href="<?php echo $is_current ? 'javascript:void(0);' : esc_url( $add_to_cart_url ); ?>" 
								   class="cf-store-upgrade button <?php echo $is_current ? 'cf-store-disabled-link' : ''; ?>">
									<?php echo $is_current ? esc_html__( 'Current Plan', 'cf-store-upgrades-manager' ) : esc_html__( 'Upgrade', 'cf-store-upgrades-manager' ); ?>
								</a>
							</div>
							
							<!-- Divider -->
							<hr class="cf-store-divider">
							
							<!-- Renewal/Features Section -->
							<div class="cf-store-renewal">
								<ul class="cf-store-list">
									<?php if ( ! empty( $option['price_string'] ) ) : ?>
										<li class="cf-store-list-item"><?php echo wp_kses_post( $option['price_string'] ); ?></li>
									<?php endif; ?>
									<?php
									$renewal_date = $subscription->get_date_to_display( 'next_payment' );
									if ( $renewal_date && '-' !== $renewal_date ) {
										echo '<li class="cf-store-list-item">Renewal on ' . esc_html( $renewal_date ) . '</li>';
									}
									?>
									<?php if ( ! empty( $option['coupon_code'] ) && ! $is_current ) : ?>
										<li class="cf-store-list-item">
											<?php
											// Extract discount percentage if available
											$discount_percent = '';
											if ( ! empty( $option['discount_value'] ) && 'percent' === $option['discount_type'] ) {
												$discount_percent = number_format( $option['discount_value'], 0 ) . '% OFF';
											} else {
												$discount_percent = 'DISCOUNT';
											}
											?>
											Get additional <span class="cf-store-coupon--discount"><?php echo esc_html( $discount_percent ); ?></span> on upgrade 
											<span class="cf-store-coupon--code" data-coupon="<?php echo esc_attr( $option['coupon_code'] ); ?>">
												Use: <?php echo esc_html( $option['coupon_code'] ); ?>
											</span>
										</li>
									<?php endif; ?>
								</ul>
							</div>
						</div>
					</div>
					
				<?php endforeach; ?>
			</div>
		</div><!-- .cf-store-user-upgradables-items-wrapper -->
	<?php endif; ?>

	<?php if ( ! empty( $bundle_upgrades ) ) : ?>
		<!-- Section 2: Bundle Products -->
		<h3 class="cf-store-upgrades-card--heading">Woo Toolkit</h3>
		
		<div class="cf-store-user-upgradables-items-wrapper" role="list">
			<div class="cf-store-pricing-table">
				<?php foreach ( $bundle_upgrades as $option ) : ?>
					<?php
					$upgrade_id = $option['upgrade_id'];
					
					// Build bundle card classes
					$buo_column_classes = array();
					$buo_column_classes[] = 'cf-store-user-upgradables-item';
					$buo_column_classes[] = 'cf-store-price-column';
					$buo_column_classes[] = 'cf-store-annual';
					$buo_column_classes[] = 'cf-store-' . (int) $option['product_id'] . '-' . (int) $upgrade_id;
					$buo_column_classes[] = 'bundle-card';
					
					if ( $option['prorated_price'] < 0.01 ) {
						$buo_column_classes[] = 'cf-store-zero-amount-upgrade';
					}
					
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
					
					<div class="<?php echo esc_attr( implode( ' ', $buo_column_classes ) ); ?>" data-product-id="<?php echo esc_attr( $upgrade_id ); ?>" role="listitem">
						<div class="cf-store-price">
							<div class="bundle-badge">
								<span><?php esc_html_e( 'Bundle', 'cf-store-upgrades-manager' ); ?></span>
							</div>
							
							<!-- Title Section -->
							<div class="cf-store-title-wrap">
								<div class="cf-store-header"><?php echo esc_html( $option['name'] ); ?></div>
							</div>
							
							<!-- Bundle Pricing Display -->
							<div class="cf-store-purchase-wrap">
								<h2 class="cf-store-purchase-cost ptable-price cf-store-h2">
									<?php echo wp_kses_post( wc_price( $option['prorated_price'] ) ); ?>
								</h2>
								<!-- Price Breakdown Tooltip (BSF Style) -->
								<span class="bsf-tooltip">
									<span class="bsf-exclamatory">i</span>
									<div class="bsf-tooltip-content">
										<ul>
											<?php
											if ( ! empty( $option['pricing_breakdown'] ) ) {
												$breakdown = $option['pricing_breakdown'];
												echo '<li>Bundle Price: <strong>' . wp_kses_post( wc_price( $breakdown['bundle_price'] ?? $option['upgrade_price'] ) ) . '</strong></li>';
												
												if ( ! empty( $breakdown['subscription_credit'] ) && $breakdown['subscription_credit'] > 0 ) {
													echo '<li>Subscription Credit: <strong>-' . wp_kses_post( wc_price( $breakdown['subscription_credit'] ) ) . '</strong></li>';
												}
												
												if ( ! empty( $breakdown['overlapping_credits'] ) && $breakdown['overlapping_credits'] > 0 ) {
													echo '<li>Other Subscriptions Credit: <strong>-' . wp_kses_post( wc_price( $breakdown['overlapping_credits'] ) ) . '</strong></li>';
												}
											} else {
												echo '<li>Bundle Price: <strong>' . wp_kses_post( wc_price( $option['upgrade_price'] ) ) . '</strong></li>';
											}
											
											echo '<li>You Pay Today: <strong>' . wp_kses_post( wc_price( $option['prorated_price'] ) ) . '</strong></li>';
											?>
										</ul>
									</div>
								</span>
							</div>
							
							<!-- Button Section -->
							<div class="cf-store-grey">
								<a href="<?php echo esc_url( $add_to_cart_url ); ?>" 
								   class="cf-store-upgrade button">
									<?php esc_html_e( 'Upgrade', 'cf-store-upgrades-manager' ); ?>
								</a>
							</div>
							
							<!-- Divider -->
							<hr class="cf-store-divider">
							
							<!-- Bundle Features Section -->
							<div class="cf-store-renewal">
								<ul class="cf-store-list">
									<?php if ( ! empty( $option['price_string'] ) ) : ?>
										<li class="cf-store-list-item"><?php echo wp_kses_post( $option['price_string'] ); ?></li>
									<?php endif; ?>
									<?php
									$renewal_date = $subscription->get_date_to_display( 'next_payment' );
									if ( $renewal_date && '-' !== $renewal_date ) {
										echo '<li class="cf-store-list-item">Renewal on ' . esc_html( $renewal_date ) . '</li>';
									}
									?>
									<?php if ( ! empty( $option['coupon_code'] ) ) : ?>
										<li class="cf-store-list-item">
											<?php
											// Extract discount percentage if available
											$discount_percent = '';
											if ( ! empty( $option['discount_value'] ) && 'percent' === $option['discount_type'] ) {
												$discount_percent = number_format( $option['discount_value'], 0 ) . '% OFF';
											} else {
												$discount_percent = 'DISCOUNT';
											}
											?>
											Get additional <span class="cf-store-coupon--discount"><?php echo esc_html( $discount_percent ); ?></span> on upgrade 
											<span class="cf-store-coupon--code" data-coupon="<?php echo esc_attr( $option['coupon_code'] ); ?>">
												Use: <?php echo esc_html( $option['coupon_code'] ); ?>
											</span>
										</li>
									<?php endif; ?>
								</ul>
							</div>
						</div>
					</div>
					
				<?php endforeach; ?>
			</div>
		</div><!-- .cf-store-user-upgradables-items-wrapper -->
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
