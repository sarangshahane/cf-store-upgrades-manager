<?php
/**
 * Plugin Core Class
 *
 * Bootstrapper for the Store Upgrades Manager plugin.
 * Handles plugin initialization, constant definitions, and subsystem registration.
 *
 * @package StoreUpgradesManager
 */

namespace StoreUpgradesManager\Core;

use StoreUpgradesManager\Traits\SingletonTrait;
use StoreUpgradesManager\Admin\ProductUpgradeMetaBox;
use StoreUpgradesManager\Admin\ProductUpgradeSaver;
use StoreUpgradesManager\Admin\Assets;
use StoreUpgradesManager\Frontend\UpgradeApplier;
use StoreUpgradesManager\Frontend\UpgradePageHandler;
use StoreUpgradesManager\Frontend\UpgradeCartHandler;
use StoreUpgradesManager\Frontend\BundleSwitchingHandler;
use StoreUpgradesManager\Frontend\UtmTracker;
use StoreUpgradesManager\Frontend\UpgradeProration;
use StoreUpgradesManager\REST\UpgradeRestController;

/**
 * Class Plugin
 *
 * Main plugin class that bootstraps all subsystems.
 */
class Plugin {

	use SingletonTrait;

	/**
	 * Initialization flag.
	 *
	 * @var bool
	 */
	private bool $initialized = false;

	/**
	 * Get singleton instance and auto-initialize.
	 *
	 * @return static
	 */
	public static function instance(): static {
		if ( null === self::$instance ) {
			self::$instance = new static();
		}

		if ( ! self::$instance->initialized ) {
			self::$instance->init();
		}

		return self::$instance;
	}

	/**
	 * Plugin version.
	 */
	private const VERSION = '0.0.1';

	/**
	 * Plugin text domain.
	 */
	private const TEXT_DOMAIN = 'cf-store-upgrades-manager';

	/**
	 * Minimum required PHP version.
	 */
	private const MIN_PHP_VERSION = '8.0';

	/**
	 * Minimum required WooCommerce version.
	 */
	private const MIN_WC_VERSION = '5.0';

	/**
	 * Plugin file path.
	 *
	 * @var string
	 */
	private string $plugin_file;

	/**
	 * Plugin directory path.
	 *
	 * @var string
	 */
	private string $plugin_dir;

	/**
	 * Plugin URL.
	 *
	 * @var string
	 */
	private string $plugin_url;

	/**
	 * Constructor.
	 */
	private function __construct() {
		// Initialize plugin paths using the defined constant
		$this->plugin_file = CF_STORE_UPGRADES_MANAGER_FILE;
		$this->plugin_dir  = dirname( $this->plugin_file );
		$this->plugin_url  = plugin_dir_url( $this->plugin_file );
	}

	/**
	 * Define plugin constants.
	 *
	 * @return void
	 */
	private function define_constants(): void {
		// Additional constants can be defined here if needed in the future
	}

	/**
	 * Load all PHP files from plugin directories.
	 *
	 * @return void
	 */
	private function load_files(): void {
		$base_path = CF_STORE_UPGRADES_MANAGER_DIR . '/src/';
		$folders   = array( 'Traits', 'Admin', 'Data', 'Frontend', 'REST', 'Utils' );

		foreach ( $folders as $folder ) {
			$folder_path = $base_path . $folder . '/';
			$files       = glob( $folder_path . '*.php' );

			if ( is_array( $files ) ) {
				foreach ( $files as $file ) {
					require_once $file;
				}
			}
		}
	}

	/**
	 * Initialize the plugin.
	 *
	 * @return void
	 */
	public function init(): void {
		// Mark as initialized
		$this->initialized = true;

		// 1. Define constants
		$this->define_constants();

		// 2. Load all plugin files
		$this->load_files();

		// 3. Check requirements
		if ( ! $this->check_requirements() ) {
			return;
		}

		// 4. Load subsystems
		$this->load_subsystems();

		// 5. Load text domain
		add_action( 'init', array( $this, 'load_textdomain' ) );

	}



	/**
	 * Check plugin requirements.
	 *
	 * @return bool True if requirements are met, false otherwise.
	 */
	private function check_requirements(): bool {
		// Check PHP version
		if ( version_compare( PHP_VERSION, self::MIN_PHP_VERSION, '<' ) ) {
			add_action( 'admin_notices', array( $this, 'php_version_notice' ) );
			return false;
		}

		// Check if WooCommerce is active
		if ( ! $this->is_woocommerce_active() ) {
			add_action( 'admin_notices', array( $this, 'woocommerce_missing_notice' ) );
			return false;
		}

		// Check WooCommerce version
		if ( defined( 'WC_VERSION' ) && version_compare( WC_VERSION, self::MIN_WC_VERSION, '<' ) ) {
			add_action( 'admin_notices', array( $this, 'woocommerce_version_notice' ) );
			return false;
		}

		return true;
	}

	/**
	 * Check if WooCommerce is active.
	 *
	 * @return bool True if WooCommerce is active, false otherwise.
	 */
	private function is_woocommerce_active(): bool {
		return class_exists( 'WooCommerce' );
	}

	/**
	 * Load plugin subsystems.
	 *
	 * @return void
	 */
	public function load_subsystems(): void {

		// Initialize Admin subsystem
		if ( is_admin() ) {
			$this->init_admin();
		}

		// Initialize Frontend subsystem
		if ( ! is_admin() || wp_doing_ajax() ) {
			$this->init_frontend();
		}

		// Initialize REST API subsystem
		$this->init_rest_api();
	}

	/**
	 * Initialize Admin subsystem.
	 *
	 * @return void
	 */
	private function init_admin(): void {
		// Initialize metabox
		ProductUpgradeMetaBox::instance()->init();

		// Initialize saver (uses singleton pattern)
		ProductUpgradeSaver::instance();

		// Initialize admin assets
		Assets::instance()->init();
	}

	/**
	 * Initialize Frontend subsystem.
	 *
	 * @return void
	 */
	private function init_frontend(): void {
		// Initialize upgrade applier (uses singleton pattern)
		UpgradeApplier::instance()->init();

		// Initialize upgrade page handler (uses singleton pattern)
		UpgradePageHandler::instance()->init();

		// Initialize upgrade cart handler (uses singleton pattern)
		UpgradeCartHandler::instance()->init();

		// Initialize bundle switching handler (uses singleton pattern)
		BundleSwitchingHandler::instance()->init();

		// Initialize upgrade proration (uses singleton pattern)
		UpgradeProration::instance()->init();
	}

	/**
	 * Initialize REST API subsystem.
	 *
	 * @return void
	 */
	private function init_rest_api(): void {
		// Initialize REST controller (uses singleton pattern)
		UpgradeRestController::instance();
	}

	/**
	 * Load plugin text domain for translations.
	 *
	 * @return void
	 */
	public function load_textdomain(): void {
		load_plugin_textdomain(
			self::TEXT_DOMAIN,
			false,
			dirname( plugin_basename( $this->plugin_file ) ) . '/languages'
		);
	}

	/**
	 * Plugin activation hook.
	 *
	 * @return void
	 */
	public function activate(): void {
		// Check requirements on activation
		if ( ! $this->check_requirements() ) {
			deactivate_plugins( plugin_basename( $this->plugin_file ) );
			wp_die(
				esc_html__( 'Store Upgrades Manager requires PHP version ' . self::MIN_PHP_VERSION . ' or higher and WooCommerce version ' . self::MIN_WC_VERSION . ' or higher.', self::TEXT_DOMAIN )
			);
		}

		// Set default options if needed
		$this->set_default_options();

		// Flush rewrite rules for REST API
		flush_rewrite_rules();
	}

	/**
	 * Plugin deactivation hook.
	 *
	 * @return void
	 */
	public function deactivate(): void {
		// Flush rewrite rules
		flush_rewrite_rules();
	}

	/**
	 * Set default plugin options.
	 *
	 * @return void
	 */
	private function set_default_options(): void {
		// Add default options if they don't exist
		if ( false === get_option( 'cf_upgrades_version' ) ) {
			update_option( 'cf_upgrades_version', self::VERSION );
		}
	}

	/**
	 * Display PHP version notice.
	 *
	 * @return void
	 */
	public function php_version_notice(): void {
		$message = sprintf(
			/* translators: %s: Required PHP version */
			esc_html__( 'Store Upgrades Manager requires PHP version %s or higher. Please upgrade PHP.', self::TEXT_DOMAIN ),
			self::MIN_PHP_VERSION
		);

		printf(
			'<div class="notice notice-error"><p>%s</p></div>',
			esc_html( $message )
		);
	}

	/**
	 * Display WooCommerce missing notice.
	 *
	 * @return void
	 */
	public function woocommerce_missing_notice(): void {
		$message = esc_html__( 'Store Upgrades Manager requires WooCommerce to be installed and activated.', self::TEXT_DOMAIN );

		printf(
			'<div class="notice notice-error"><p>%s</p></div>',
			esc_html( $message )
		);
	}

	/**
	 * Display WooCommerce version notice.
	 *
	 * @return void
	 */
	public function woocommerce_version_notice(): void {
		$message = sprintf(
			/* translators: %s: Required WooCommerce version */
			esc_html__( 'Store Upgrades Manager requires WooCommerce version %s or higher. Please update WooCommerce.', self::TEXT_DOMAIN ),
			self::MIN_WC_VERSION
		);

		printf(
			'<div class="notice notice-error"><p>%s</p></div>',
			esc_html( $message )
		);
	}

	/**
	 * Get plugin version.
	 *
	 * @return string Plugin version.
	 */
	public function get_version(): string {
		return self::VERSION;
	}

	/**
	 * Get plugin directory path.
	 *
	 * @return string Plugin directory path.
	 */
	public function get_plugin_dir(): string {
		return $this->plugin_dir;
	}

	/**
	 * Get plugin URL.
	 *
	 * @return string Plugin URL.
	 */
	public function get_plugin_url(): string {
		return $this->plugin_url;
	}
}
