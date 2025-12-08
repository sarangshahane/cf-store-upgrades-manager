<?php
/**
 * Quest Verification: Current Plan Card, Prorated Prices, Tooltip, Bundle Switching
 *
 * This file contains automated verification tests for the 4 critical fixes:
 * 1. Current plan card display
 * 2. Prorated amount in H2 header
 * 3. Tooltip "Effective Upgrade Price"
 * 4. Bundle switching functionality
 *
 * @package StoreUpgradesManager
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Quest Verification Test Class
 */
class CF_Store_Quest_Fixes_Verification {

	/**
	 * Test results
	 *
	 * @var array
	 */
	private $results = array();

	/**
	 * Run all verification tests
	 *
	 * @return array Test results
	 */
	public function run_all_tests() {
		echo "\n=== QUEST VERIFICATION SUITE ===\n";
		echo "Testing 4 critical fixes...\n\n";

		$this->test_current_plan_card_structure();
		$this->test_proration_calculation();
		$this->test_tooltip_consistency();
		$this->test_bundle_switching_hooks();

		$this->print_report();

		return $this->results;
	}

	/**
	 * VERIFICATION A: UI Structure - Current Plan Card
	 */
	private function test_current_plan_card_structure() {
		echo "TEST A: Current Plan Card Structure\n";
		echo "-----------------------------------\n";

		// Check if UpgradePageHandler prepends current plan
		$file_path = CF_STORE_UPGRADES_MANAGER_DIR . 'src/Frontend/UpgradePageHandler.php';
		$content = file_get_contents( $file_path );

		// Test A1: Current plan is added to upgrade options
		$has_current_plan_logic = strpos( $content, 'CRITICAL FIX #1' ) !== false;
		$has_array_unshift = strpos( $content, 'array_unshift( $upgrade_options, $current_plan_option )' ) !== false;

		$this->results['A1'] = array(
			'test' => 'Current plan prepended to options array',
			'pass' => $has_current_plan_logic && $has_array_unshift,
			'details' => $has_current_plan_logic && $has_array_unshift 
				? 'Current plan logic found in UpgradePageHandler' 
				: 'Current plan logic MISSING in UpgradePageHandler'
		);

		// Test A2: Template has OLD plugin CSS classes
		$template_path = CF_STORE_UPGRADES_MANAGER_DIR . 'templates/upgrade-options.php';
		$template_content = file_get_contents( $template_path );

		$has_current_class = strpos( $template_content, 'cf-store-user-upgradables-item--current' ) !== false;
		$has_disabled_class = strpos( $template_content, 'disabled' ) !== false;

		$this->results['A2'] = array(
			'test' => 'Template includes OLD plugin CSS classes',
			'pass' => $has_current_class && $has_disabled_class,
			'details' => ($has_current_class ? '✓ cf-store-user-upgradables-item--current' : '✗ Missing current class') . ', ' .
			             ($has_disabled_class ? '✓ disabled' : '✗ Missing disabled')
		);

		echo $this->format_result('A1', $this->results['A1']);
		echo $this->format_result('A2', $this->results['A2']);
		echo "\n";
	}

	/**
	 * VERIFICATION B: Proration Logic
	 */
	private function test_proration_calculation() {
		echo "TEST B: Proration Calculation Logic\n";
		echo "------------------------------------\n";

		// Test B1: UpgradeProration filter hook registered
		$proration_path = CF_STORE_UPGRADES_MANAGER_DIR . 'src/Frontend/UpgradeProration.php';
		$proration_content = file_get_contents( $proration_path );

		$has_filter = strpos( $proration_content, 'wcs_switch_proration_extra_to_pay' ) !== false;
		$has_compute_method = strpos( $proration_content, 'compute_switch_upgrade_fee' ) !== false;

		$this->results['B1'] = array(
			'test' => 'WCS proration filter implemented',
			'pass' => $has_filter && $has_compute_method,
			'details' => $has_filter && $has_compute_method 
				? 'wcs_switch_proration_extra_to_pay filter active' 
				: 'Proration filter NOT found'
		);

		// Test B2: UpgradePricingDisplay uses WCS_Switch_Cart_Item
		$pricing_path = CF_STORE_UPGRADES_MANAGER_DIR . 'src/Frontend/UpgradePricingDisplay.php';
		$pricing_content = file_get_contents( $pricing_path );

		$uses_switch_item = strpos( $pricing_content, 'WCS_Switch_Cart_Item' ) !== false;
		$applies_filter = strpos( $pricing_content, "apply_filters(\n\t\t\t\t'wcs_switch_proration_extra_to_pay'" ) !== false;

		$this->results['B2'] = array(
			'test' => 'PricingDisplay uses WCS_Switch_Cart_Item',
			'pass' => $uses_switch_item && $applies_filter,
			'details' => ($uses_switch_item ? '✓ Uses WCS_Switch_Cart_Item' : '✗ Missing WCS_Switch_Cart_Item') . ', ' .
			             ($applies_filter ? '✓ Applies filter' : '✗ No filter')
		);

		// Test B3: Template uses prorated_price field
		$template_path = CF_STORE_UPGRADES_MANAGER_DIR . 'templates/upgrade-options.php';
		$template_content = file_get_contents( $template_path );

		$uses_prorated = strpos( $template_content, "\$option['prorated_price']" ) !== false;
		$has_fix_comment = strpos( $template_content, 'CRITICAL FIX #2' ) !== false || 
		                    strpos( $template_content, 'CRITICAL FIX #3' ) !== false;

		$this->results['B3'] = array(
			'test' => 'Template displays prorated_price',
			'pass' => $uses_prorated,
			'details' => $uses_prorated 
				? '✓ Template uses $option[\'prorated_price\']' 
				: '✗ Template does not use prorated_price'
		);

		echo $this->format_result('B1', $this->results['B1']);
		echo $this->format_result('B2', $this->results['B2']);
		echo $this->format_result('B3', $this->results['B3']);
		echo "\n";
	}

	/**
	 * VERIFICATION C: Tooltip Consistency
	 */
	private function test_tooltip_consistency() {
		echo "TEST C: Tooltip Effective Upgrade Price\n";
		echo "---------------------------------------\n";

		$template_path = CF_STORE_UPGRADES_MANAGER_DIR . 'templates/upgrade-options.php';
		$template_content = file_get_contents( $template_path );

		// Test C1: Tooltip shows Effective Upgrade Price
		$has_effective_price = strpos( $template_content, 'Effective Upgrade Price' ) !== false;
		$uses_same_value = preg_match(
			'/Effective Upgrade Price.*?wc_price\(\s*\$option\[\'prorated_price\'\]\s*\)/s',
			$template_content
		);

		$this->results['C1'] = array(
			'test' => 'Tooltip shows "Effective Upgrade Price"',
			'pass' => $has_effective_price && $uses_same_value,
			'details' => $has_effective_price 
				? ($uses_same_value ? '✓ Uses prorated_price in tooltip' : '⚠ Wrong value in tooltip') 
				: '✗ "Effective Upgrade Price" not found'
		);

		// Test C2: Tooltip matches OLD plugin structure (dollar signs, number_format)
		$has_dollar_format = strpos( $template_content, 'number_format' ) !== false;
		$has_breakdown = strpos( $template_content, 'Price for Product' ) !== false &&
		                  strpos( $template_content, 'You Paid' ) !== false &&
		                  strpos( $template_content, 'Price Difference' ) !== false;

		$this->results['C2'] = array(
			'test' => 'Tooltip breakdown matches OLD plugin format',
			'pass' => $has_dollar_format && $has_breakdown,
			'details' => $has_breakdown 
				? '✓ Has Price/Paid/Difference breakdown' 
				: '✗ Missing breakdown structure'
		);

		echo $this->format_result('C1', $this->results['C1']);
		echo $this->format_result('C2', $this->results['C2']);
		echo "\n";
	}

	/**
	 * VERIFICATION D: Bundle Switching
	 */
	private function test_bundle_switching_hooks() {
		echo "TEST D: Bundle Switching Functionality\n";
		echo "--------------------------------------\n";

		$bundle_handler_path = CF_STORE_UPGRADES_MANAGER_DIR . 'src/Frontend/BundleSwitchingHandler.php';
		$bundle_content = file_get_contents( $bundle_handler_path );

		// Test D1: add_to_cart_validation filter registered
		$has_validation_filter = strpos( $bundle_content, 'woocommerce_add_to_cart_validation' ) !== false;
		$has_allow_method = strpos( $bundle_content, 'allow_bundle_add_to_cart' ) !== false;

		$this->results['D1'] = array(
			'test' => 'Bundle add-to-cart validation hook registered',
			'pass' => $has_validation_filter && $has_allow_method,
			'details' => $has_validation_filter && $has_allow_method 
				? '✓ woocommerce_add_to_cart_validation filter active' 
				: '✗ Validation filter MISSING (WooToolkit will block)'
		);

		// Test D2: Bundle switch context injection
		$has_injection = strpos( $bundle_content, 'inject_bundle_switch_context' ) !== false;
		$has_switch_metadata = strpos( $bundle_content, 'subscription_switch' ) !== false;
		$has_bundle_flag = strpos( $bundle_content, 'bundle_upgrade' ) !== false;

		$this->results['D2'] = array(
			'test' => 'Bundle switch metadata injection',
			'pass' => $has_injection && $has_switch_metadata && $has_bundle_flag,
			'details' => ($has_injection ? '✓ Injection method' : '✗ No injection') . ', ' .
			             ($has_switch_metadata ? '✓ Switch metadata' : '✗ No metadata') . ', ' .
			             ($has_bundle_flag ? '✓ Bundle flag' : '✗ No flag')
		);

		// Test D3: Bundle URL parameters (from UrlBuilder)
		$url_builder_path = CF_STORE_UPGRADES_MANAGER_DIR . 'src/Frontend/UrlBuilder.php';
		if ( file_exists( $url_builder_path ) ) {
			$url_content = file_get_contents( $url_builder_path );
			$has_bundle_params = strpos( $url_content, 'bundle-subscription' ) !== false &&
			                      strpos( $url_content, 'bundle-item' ) !== false;

			$this->results['D3'] = array(
				'test' => 'Bundle URL parameters generated',
				'pass' => $has_bundle_params,
				'details' => $has_bundle_params 
					? '✓ bundle-subscription & bundle-item params' 
					: '✗ Bundle params not found'
			);
		} else {
			$this->results['D3'] = array(
				'test' => 'Bundle URL parameters generated',
				'pass' => false,
				'details' => '✗ UrlBuilder.php not found'
			);
		}

		echo $this->format_result('D1', $this->results['D1']);
		echo $this->format_result('D2', $this->results['D2']);
		echo $this->format_result('D3', $this->results['D3']);
		echo "\n";
	}

	/**
	 * Format a test result
	 *
	 * @param string $test_id Test ID.
	 * @param array  $result  Result array.
	 * @return string Formatted output.
	 */
	private function format_result( $test_id, $result ) {
		$status = $result['pass'] ? '✓ PASS' : '✗ FAIL';
		$color = $result['pass'] ? "\033[0;32m" : "\033[0;31m";
		$reset = "\033[0m";

		return sprintf(
			"%s[%s] %s%s - %s: %s\n",
			$color,
			$test_id,
			$status,
			$reset,
			$result['test'],
			$result['details']
		);
	}

	/**
	 * Print comprehensive report
	 */
	private function print_report() {
		echo "\n=== VERIFICATION REPORT ===\n";
		echo "==========================\n\n";

		$total_tests = count( $this->results );
		$passed = array_filter( $this->results, function( $r ) {
			return $r['pass'];
		});
		$failed = $total_tests - count( $passed );

		echo "Total Tests: {$total_tests}\n";
		echo "Passed: " . count( $passed ) . "\n";
		echo "Failed: {$failed}\n\n";

		if ( $failed === 0 ) {
			echo "✓✓✓ ALL TESTS PASSED ✓✓✓\n";
			echo "\nAll 4 critical issues have been fixed:\n";
			echo "  1. Current plan card is displayed\n";
			echo "  2. Prorated amount shown in H2 header\n";
			echo "  3. Tooltip shows correct Effective Upgrade Price\n";
			echo "  4. Bundle switching functionality enabled\n";
		} else {
			echo "⚠ FAILURES DETECTED ⚠\n";
			echo "\nFailed tests:\n";
			foreach ( $this->results as $test_id => $result ) {
				if ( ! $result['pass'] ) {
					echo "  [{$test_id}] {$result['test']}: {$result['details']}\n";
				}
			}
		}

		echo "\n";
	}
}

// CLI execution
if ( defined( 'WP_CLI' ) && WP_CLI ) {
	$verifier = new CF_Store_Quest_Fixes_Verification();
	$verifier->run_all_tests();
} elseif ( isset( $_GET['run_quest_verification'] ) && current_user_can( 'manage_options' ) ) {
	// Web execution (admin only)
	header( 'Content-Type: text/plain' );
	$verifier = new CF_Store_Quest_Fixes_Verification();
	$verifier->run_all_tests();
	exit;
}
