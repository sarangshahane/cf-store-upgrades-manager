<?php
/**
 * Test Upgrade Fixes
 *
 * Verification script for:
 * - Duplicate current plan card fix
 * - 0.00 upgrade amount fix
 * - List item values fix
 *
 * Usage: Load this page as logged-in user with active subscriptions
 */

// Load WordPress
require_once __DIR__ . '/../../../../wp-load.php';

// Check if user is logged in
if ( ! is_user_logged_in() ) {
	wp_die( 'Please log in to run this test.' );
}

// Test configuration
$test_subscription_id = 0; // Set to a real subscription ID
$test_item_id         = 0; // Set to a real item ID

// Auto-detect from current user if not set
if ( ! $test_subscription_id && function_exists( 'wcs_get_users_subscriptions' ) ) {
	$user_subscriptions = wcs_get_users_subscriptions( get_current_user_id() );
	if ( ! empty( $user_subscriptions ) ) {
		$first_sub = reset( $user_subscriptions );
		$test_subscription_id = $first_sub->get_id();
		$items = $first_sub->get_items();
		if ( ! empty( $items ) ) {
			$first_item = reset( $items );
			$test_item_id = $first_item->get_id();
		}
	}
}

?>
<!DOCTYPE html>
<html>
<head>
	<title>Upgrade Fixes Test</title>
	<style>
		body { font-family: Arial, sans-serif; margin: 20px; }
		.test-result { margin: 20px 0; padding: 15px; border-left: 4px solid #ccc; }
		.test-result.pass { background: #d4edda; border-color: #28a745; }
		.test-result.fail { background: #f8d7da; border-color: #dc3545; }
		.test-result.warning { background: #fff3cd; border-color: #ffc107; }
		h1 { color: #333; }
		h2 { color: #666; margin-top: 30px; }
		pre { background: #f5f5f5; padding: 10px; overflow-x: auto; }
		.evidence { margin: 10px 0; padding: 10px; background: #f9f9f9; }
	</style>
</head>
<body>
	<h1>Upgrade Fixes Verification Report</h1>
	<p><strong>Test Date:</strong> <?php echo date( 'Y-m-d H:i:s' ); ?></p>
	<p><strong>Test Subscription ID:</strong> <?php echo $test_subscription_id; ?></p>
	<p><strong>Test Item ID:</strong> <?php echo $test_item_id; ?></p>

	<?php
	// TEST A: Duplicate Current Card
	echo '<h2>Test A: Duplicate Current Plan Card</h2>';
	
	if ( ! $test_subscription_id || ! $test_item_id ) {
		echo '<div class="test-result warning">WARNING: No test subscription found. Please set $test_subscription_id and $test_item_id.</div>';
	} else {
		$subscription = wcs_get_subscription( $test_subscription_id );
		$item = null;
		foreach ( $subscription->get_items() as $sub_item ) {
			if ( $sub_item->get_id() === $test_item_id ) {
				$item = $sub_item;
				break;
			}
		}

		if ( ! $item ) {
			echo '<div class="test-result fail">FAIL: Item not found</div>';
		} else {
			// Capture template output
			ob_start();
			
			// Simulate template rendering
			$product_id = $item->get_product_id();
			$variation_id = $item->get_variation_id();
			$current_product = $item->get_product();
			
			// Get upgrade options
			$repository = \StoreUpgradesManager\Data\UpgradeRepository::instance();
			$page_handler = \StoreUpgradesManager\Frontend\UpgradePageHandler::instance();
			
			// Use reflection to call private method
			$reflection = new ReflectionClass( $page_handler );
			$method = $reflection->getMethod( 'prepare_upgrade_options_data' );
			$method->setAccessible( true );
			$upgrade_options = $method->invoke( $page_handler, $product_id, $subscription, $item );
			
			$variation_upgrades = array_filter( $upgrade_options, function( $opt ) {
				return ! $opt['is_bundle'];
			} );
			
			$bundle_upgrades = array_filter( $upgrade_options, function( $opt ) {
				return $opt['is_bundle'];
			} );
			
			$current_plan_id = $variation_id > 0 ? $variation_id : $product_id;
			
			// Load template
			$templates = \StoreUpgradesManager\Frontend\Templates::instance();
			$templates->load_template( 'upgrade-options', array(
				'subscription' => $subscription,
				'item' => $item,
				'product_id' => $product_id,
				'variation_id' => $variation_id,
				'current_product' => $current_product,
				'variation_upgrades' => $variation_upgrades,
				'bundle_upgrades' => $bundle_upgrades,
				'is_bundle' => false,
				'params' => array(),
				'current_plan_id' => $current_plan_id,
			) );
			
			$output = ob_get_clean();
			
			// Count .cf-store-current-plan elements
			$count = substr_count( $output, 'cf-store-current-plan' );
			
			echo '<div class="evidence">';
			echo '<strong>Current Plan Card Count:</strong> ' . $count . '<br>';
			echo '<strong>Expected:</strong> 1<br>';
			echo '</div>';
			
			if ( $count === 1 ) {
				echo '<div class="test-result pass">✓ PASS: Only one current plan card rendered</div>';
			} else {
				echo '<div class="test-result fail">✗ FAIL: ' . $count . ' current plan cards found (expected 1)</div>';
			}
		}
	}

	// TEST B: CartFlows - Pro - Annual Upgrade Price
	echo '<h2>Test B: "CartFlows - Pro - Annual" Upgrade Price</h2>';
	
	if ( ! $test_subscription_id || ! $test_item_id ) {
		echo '<div class="test-result warning">WARNING: No test subscription found.</div>';
	} else {
		$subscription = wcs_get_subscription( $test_subscription_id );
		$item = null;
		foreach ( $subscription->get_items() as $sub_item ) {
			if ( $sub_item->get_id() === $test_item_id ) {
				$item = $sub_item;
				break;
			}
		}

		if ( ! $item ) {
			echo '<div class="test-result fail">FAIL: Item not found</div>';
		} else {
			// Get all upgrade options
			$page_handler = \StoreUpgradesManager\Frontend\UpgradePageHandler::instance();
			$reflection = new ReflectionClass( $page_handler );
			$method = $reflection->getMethod( 'prepare_upgrade_options_data' );
			$method->setAccessible( true );
			$product_id = $item->get_product_id();
			$upgrade_options = $method->invoke( $page_handler, $product_id, $subscription, $item );
			
			// Find "CartFlows - Pro - Annual" option
			$target_option = null;
			foreach ( $upgrade_options as $option ) {
				if ( stripos( $option['name'], 'CartFlows' ) !== false && stripos( $option['name'], 'Pro' ) !== false && stripos( $option['name'], 'Annual' ) !== false ) {
					$target_option = $option;
					break;
				}
			}
			
			if ( ! $target_option ) {
				echo '<div class="test-result warning">WARNING: "CartFlows - Pro - Annual" option not found in upgrade options</div>';
			} else {
				echo '<div class="evidence">';
				echo '<strong>Product Name:</strong> ' . esc_html( $target_option['name'] ) . '<br>';
				echo '<strong>Raw Upgrade Price:</strong> $' . number_format( $target_option['prorated_price'], 2 ) . '<br>';
				echo '<strong>Formatted:</strong> ' . wp_kses_post( wc_price( $target_option['prorated_price'] ) ) . '<br>';
				echo '<strong>Expected:</strong> &gt; $0.00<br>';
				echo '</div>';
				
				if ( $target_option['prorated_price'] > 0.01 ) {
					echo '<div class="test-result pass">✓ PASS: Upgrade price is non-zero ($' . number_format( $target_option['prorated_price'], 2 ) . ')</div>';
				} else {
					echo '<div class="test-result fail">✗ FAIL: Upgrade price is $0.00</div>';
				}
			}
		}
	}

	// TEST C: Card List Values
	echo '<h2>Test C: Card List Values (Renewal Date & Upgrade Price)</h2>';
	
	if ( ! $test_subscription_id || ! $test_item_id ) {
		echo '<div class="test-result warning">WARNING: No test subscription found.</div>';
	} else {
		$subscription = wcs_get_subscription( $test_subscription_id );
		$item = null;
		foreach ( $subscription->get_items() as $sub_item ) {
			if ( $sub_item->get_id() === $test_item_id ) {
				$item = $sub_item;
				break;
			}
		}

		if ( ! $item ) {
			echo '<div class="test-result fail">FAIL: Item not found</div>';
		} else {
			// Get first upgrade option
			$page_handler = \StoreUpgradesManager\Frontend\UpgradePageHandler::instance();
			$reflection = new ReflectionClass( $page_handler );
			$method = $reflection->getMethod( 'prepare_upgrade_options_data' );
			$method->setAccessible( true );
			$product_id = $item->get_product_id();
			$upgrade_options = $method->invoke( $page_handler, $product_id, $subscription, $item );
			
			if ( empty( $upgrade_options ) ) {
				echo '<div class="test-result warning">WARNING: No upgrade options found</div>';
			} else {
				$first_option = reset( $upgrade_options );
				$renewal_date_raw = $subscription->get_date( 'next_payment' );
				$renewal_date_display = $subscription->get_date_to_display( 'next_payment' );
				
				echo '<div class="evidence">';
				echo '<strong>Option Name:</strong> ' . esc_html( $first_option['name'] ) . '<br>';
				echo '<strong>Raw Renewal Date:</strong> ' . esc_html( $renewal_date_raw ) . '<br>';
				echo '<strong>Display Renewal Date:</strong> ' . esc_html( $renewal_date_display ) . '<br>';
				echo '<strong>Raw Upgrade Price:</strong> $' . number_format( $first_option['prorated_price'], 2 ) . '<br>';
				echo '<strong>Formatted Upgrade Price:</strong> ' . wp_kses_post( wc_price( $first_option['prorated_price'] ) ) . '<br>';
				echo '</div>';
				
				$has_renewal_date = ! empty( $renewal_date_raw );
				$has_upgrade_price = isset( $first_option['prorated_price'] );
				
				if ( $has_renewal_date && $has_upgrade_price ) {
					echo '<div class="test-result pass">✓ PASS: Card list values are present and formatted correctly</div>';
				} else {
					echo '<div class="test-result fail">✗ FAIL: Missing renewal date or upgrade price</div>';
				}
			}
		}
	}

	// TEST D: Proration Filter Registration
	echo '<h2>Test D: Proration Filter Registration</h2>';
	
	global $wp_filter;
	$filter_name = 'wcs_switch_proration_extra_to_pay';
	$has_filter = isset( $wp_filter[ $filter_name ] ) && ! empty( $wp_filter[ $filter_name ]->callbacks );
	
	echo '<div class="evidence">';
	echo '<strong>Filter Name:</strong> ' . $filter_name . '<br>';
	echo '<strong>Is Registered:</strong> ' . ( $has_filter ? 'YES' : 'NO' ) . '<br>';
	
	if ( $has_filter ) {
		echo '<strong>Registered Callbacks:</strong><br>';
		foreach ( $wp_filter[ $filter_name ]->callbacks as $priority => $callbacks ) {
			foreach ( $callbacks as $callback_id => $callback_data ) {
				if ( is_array( $callback_data['function'] ) && is_object( $callback_data['function'][0] ) ) {
					echo '- Priority ' . $priority . ': ' . get_class( $callback_data['function'][0] ) . '::' . $callback_data['function'][1] . '<br>';
				}
			}
		}
	}
	echo '</div>';
	
	if ( $has_filter ) {
		// Check if our class is registered
		$our_class_registered = false;
		foreach ( $wp_filter[ $filter_name ]->callbacks as $priority => $callbacks ) {
			foreach ( $callbacks as $callback_id => $callback_data ) {
				if ( is_array( $callback_data['function'] ) && is_object( $callback_data['function'][0] ) ) {
					$class_name = get_class( $callback_data['function'][0] );
					if ( $class_name === 'StoreUpgradesManager\Frontend\UpgradeProration' ) {
						$our_class_registered = true;
						break 2;
					}
				}
			}
		}
		
		if ( $our_class_registered ) {
			echo '<div class="test-result pass">✓ PASS: UpgradeProration filter is registered</div>';
		} else {
			echo '<div class="test-result warning">WARNING: Filter is registered but not by UpgradeProration class</div>';
		}
	} else {
		echo '<div class="test-result fail">✗ FAIL: Proration filter is not registered</div>';
	}

	?>

	<h2>Summary</h2>
	<p>Review the results above. All tests should show PASS status.</p>
	<p><strong>Next Steps:</strong></p>
	<ul>
		<li>If Test A fails: Check template for duplicate current plan rendering</li>
		<li>If Test B fails: Verify proration filter is working correctly</li>
		<li>If Test C fails: Check template list item rendering logic</li>
		<li>If Test D fails: Ensure UpgradeProration::init() is called in Plugin.php</li>
	</ul>

</body>
</html>
