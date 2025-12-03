<?php
/**
 * Plugin Name: CF Store Upgrades Manager
 * Plugin URI: https://www.sarangshahane.in
 * Description: WooCommerce plugin that enables store owners to map upgrade options and assign per-upgrade discounts on the product edit screen.
 * Version: 0.0.1
 * Author: Sarang Shahane
 * Author URI: https://www.sarangshahane.in
 * Text Domain: cf-store-upgrades-manager
 * Domain Path: /languages
 * Requires at least: 5.8
 * Requires PHP: 8.0
 * WC requires at least: 5.0
 * WC tested up to: 10.0.0
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * 
 * @package StoreUpgradesManager
 */

namespace StoreUpgradesManager;

use StoreUpgradesManager\Core\Plugin;

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Define plugin file constant.
if ( ! defined( 'CF_STORE_UPGRADES_MANAGER_FILE' ) ) {
	define( 'CF_STORE_UPGRADES_MANAGER_FILE', __FILE__ );
}

// Define plugin directory constant.
if ( ! defined( 'CF_STORE_UPGRADES_MANAGER_DIR' ) ) {
	define( 'CF_STORE_UPGRADES_MANAGER_DIR', plugin_dir_path( __FILE__ ) );
}

// Define plugin URL constant.
if ( ! defined( 'CF_STORE_UPGRADES_MANAGER_URL' ) ) {
	define( 'CF_STORE_UPGRADES_MANAGER_URL', plugin_dir_url( __FILE__ ) );
}

// Define plugin version constant.
if ( ! defined( 'CF_STORE_UPGRADES_MANAGER_VERSION' ) ) {
	define( 'CF_STORE_UPGRADES_MANAGER_VERSION', '0.0.1' );
}

/**
 * PSR-4 Autoloader for the plugin.
 *
 * @param string $class The fully-qualified class name.
 * @return void
 */
spl_autoload_register(
	function ( $class ) {
		// Project-specific namespace prefix.
		$prefix = 'StoreUpgradesManager\\';

		// Base directory for the namespace prefix.
		$base_dir = __DIR__ . '/src/';

		// Does the class use the namespace prefix?
		$len = strlen( $prefix );
		if ( strncmp( $prefix, $class, $len ) !== 0 ) {
			return;
		}

		// Get the relative class name.
		$relative_class = substr( $class, $len );

		// Replace the namespace prefix with the base directory, replace namespace
		// separators with directory separators in the relative class name, append
		// with .php.
		$file = $base_dir . str_replace( '\\', '/', $relative_class ) . '.php';

		// If the file exists, require it.
		if ( file_exists( $file ) ) {
			require $file;
		}
	}
);

// Register activation/deactivation hooks
register_activation_hook( __FILE__, function() {
    \StoreUpgradesManager\Core\Plugin::instance()->activate();
} );

register_deactivation_hook( __FILE__, function() {
    \StoreUpgradesManager\Core\Plugin::instance()->deactivate();
} );

// Initialize the plugin on plugins_loaded hook.
add_action('plugins_loaded', [Plugin::class, 'instance']);
