<?php
/**
 * Quick Test Script for Frontend Entry Subsystem
 *
 * Place this file in wp-content/plugins/cf-store-upgrades-manager/tests/
 * Access via: wp-admin/admin.php?page=cf-upgrades-test
 *
 * DO NOT USE IN PRODUCTION - FOR TESTING ONLY
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Add test menu item
add_action( 'admin_menu', function() {
	add_submenu_page(
		'tools.php',
		'CF Upgrades Test',
		'CF Upgrades Test',
		'manage_options',
		'cf-upgrades-test',
		'cf_upgrades_render_test_page'
	);
} );

/**
 * Render test page
 */
function cf_upgrades_render_test_page() {
	?>
	<div class="wrap">
		<h1>CF Store Upgrades Manager - Frontend Test</h1>
		
		<div class="card">
			<h2>System Check</h2>
			<?php cf_upgrades_run_system_checks(); ?>
		</div>
		
		<div class="card">
			<h2>Shortcode Test</h2>
			<?php cf_upgrades_test_shortcode(); ?>
		</div>
		
		<div class="card">
			<h2>Template System Test</h2>
			<?php cf_upgrades_test_templates(); ?>
		</div>
		
		<div class="card">
			<h2>Asset Loading Test</h2>
			<?php cf_upgrades_test_assets(); ?>
		</div>
	</div>
	
	<style>
		.cf-test-pass { color: green; }
		.cf-test-fail { color: red; }
		.cf-test-item { padding: 5px 0; }
	</style>
	<?php
}

/**
 * Run system checks
 */
function cf_upgrades_run_system_checks() {
	$checks = array(
		'PHP Version >= 8.0' => version_compare( PHP_VERSION, '8.0', '>=' ),
		'WooCommerce Active' => class_exists( 'WooCommerce' ),
		'WC Subscriptions Active' => function_exists( 'wcs_get_users_subscriptions' ),
		'Plugin Core Loaded' => class_exists( 'StoreUpgradesManager\Core\Plugin' ),
		'UpgradePageHandler Exists' => class_exists( 'StoreUpgradesManager\Frontend\UpgradePageHandler' ),
		'Templates Class Exists' => class_exists( 'StoreUpgradesManager\Frontend\Templates' ),
		'UpgradeRepository Exists' => class_exists( 'StoreUpgradesManager\Data\UpgradeRepository' ),
	);
	
	echo '<ul>';
	foreach ( $checks as $label => $passed ) {
		$class = $passed ? 'cf-test-pass' : 'cf-test-fail';
		$icon = $passed ? '✓' : '✗';
		echo '<li class="cf-test-item"><span class="' . $class . '">' . $icon . ' ' . esc_html( $label ) . '</span></li>';
	}
	echo '</ul>';
}

/**
 * Test shortcode registration
 */
function cf_upgrades_test_shortcode() {
	global $shortcode_tags;
	
	$shortcode_exists = isset( $shortcode_tags['store_upgrades'] );
	
	if ( $shortcode_exists ) {
		echo '<p class="cf-test-pass">✓ Shortcode [store_upgrades] is registered</p>';
		
		// Test shortcode execution
		$handler = \StoreUpgradesManager\Frontend\UpgradePageHandler::instance();
		echo '<p>Handler instance: ' . esc_html( get_class( $handler ) ) . '</p>';
		
		// Check public methods
		$methods = get_class_methods( $handler );
		echo '<p>Available methods: ' . esc_html( implode( ', ', $methods ) ) . '</p>';
	} else {
		echo '<p class="cf-test-fail">✗ Shortcode [store_upgrades] is NOT registered</p>';
	}
}

/**
 * Test template system
 */
function cf_upgrades_test_templates() {
	$templates = \StoreUpgradesManager\Frontend\Templates::instance();
	
	echo '<p class="cf-test-pass">✓ Templates class instantiated</p>';
	
	// Check if template file exists
	$template_path = CF_STORE_UPGRADES_MANAGER_DIR . 'templates/upgrade-options.php';
	$template_exists = file_exists( $template_path );
	
	if ( $template_exists ) {
		echo '<p class="cf-test-pass">✓ Template file exists: templates/upgrade-options.php</p>';
		echo '<p>Template path: ' . esc_html( $template_path ) . '</p>';
	} else {
		echo '<p class="cf-test-fail">✗ Template file NOT found</p>';
	}
	
	// Check methods
	$methods = get_class_methods( $templates );
	echo '<p>Template methods: ' . esc_html( implode( ', ', $methods ) ) . '</p>';
}

/**
 * Test asset loading
 */
function cf_upgrades_test_assets() {
	$css_path = CF_STORE_UPGRADES_MANAGER_DIR . 'assets/css/frontend.css';
	$js_path = CF_STORE_UPGRADES_MANAGER_DIR . 'assets/js/frontend.js';
	
	$css_exists = file_exists( $css_path );
	$js_exists = file_exists( $js_path );
	
	if ( $css_exists ) {
		echo '<p class="cf-test-pass">✓ Frontend CSS exists</p>';
		echo '<p>CSS URL: ' . esc_url( CF_STORE_UPGRADES_MANAGER_URL . 'assets/css/frontend.css' ) . '</p>';
	} else {
		echo '<p class="cf-test-fail">✗ Frontend CSS NOT found</p>';
	}
	
	if ( $js_exists ) {
		echo '<p class="cf-test-pass">✓ Frontend JS exists</p>';
		echo '<p>JS URL: ' . esc_url( CF_STORE_UPGRADES_MANAGER_URL . 'assets/js/frontend.js' ) . '</p>';
	} else {
		echo '<p class="cf-test-fail">✗ Frontend JS NOT found</p>';
	}
}
