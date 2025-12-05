<?php
/**
 * Admin Assets
 *
 * @package StoreUpgradesManager
 */

namespace StoreUpgradesManager\Admin;

use StoreUpgradesManager\Traits\SingletonTrait;

/**
 * Class Assets
 */
class Assets {

	use SingletonTrait;

	/**
	 * Initialize assets
	 */
	public function init(): void {
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
	}

	/**
	 * Enqueue admin assets
	 *
	 * @param string $hook The current admin page hook.
	 */
	public function enqueue_admin_assets( string $hook ): void {
		// Only load on product edit pages
		if ( 'post.php' !== $hook && 'post-new.php' !== $hook ) {
			return;
		}

		global $post;
		if ( ! $post || 'product' !== $post->post_type ) {
			return;
		}

		// Enqueue Select2 (from WooCommerce)
		wp_enqueue_script( 'select2' );
		wp_enqueue_style( 'select2' );
		wp_enqueue_script( 'wc-enhanced-select' );

		// Enqueue custom admin JS
		wp_enqueue_script(
			'cf-upgrades-admin',
			plugin_dir_url( dirname( __DIR__, 1 ) ) . 'assets/js/admin.js',
			array( 'jquery', 'select2', 'wc-enhanced-select' ),
			filemtime( plugin_dir_path( dirname( __DIR__, 1 ) ) . 'assets/js/admin.js' ),
			true
		);

		// Enqueue custom admin CSS
		wp_enqueue_style(
			'cf-upgrades-admin',
			plugin_dir_url( dirname( __DIR__, 1 ) ) . 'assets/css/admin.css',
			array( 'select2' ),
			filemtime( plugin_dir_path( dirname( __DIR__, 1 ) ) . 'assets/css/admin.css' )
		);

		// Load existing rules for this product
		$repository = \StoreUpgradesManager\Data\UpgradeRepository::instance();
		$all_rules = $repository->list_all_rules();
		$product_rules = array_filter( $all_rules, function( $rule ) use ( $post ) {
			return isset( $rule['from_product_id'] ) && absint( $rule['from_product_id'] ) === absint( $post->ID );
		} );

		// Localize script with upgrade data
		wp_localize_script(
			'cf-upgrades-admin',
			'cfUpgradesData',
			array(
				'upgrades'  => array_values( $product_rules ),
				'productId' => $post->ID,
			)
		);

		// Localize script with translations and AJAX data
		wp_localize_script(
			'cf-upgrades-admin',
			'cfUpgradesAdmin',
			array(
				'ajaxUrl'            => admin_url( 'admin-ajax.php' ),
				'searchNonce'        => wp_create_nonce( 'search-products' ),
				'nonce'              => wp_create_nonce( 'cf_upgrades_admin' ),
				'selectPlaceholder'  => __( 'Select a product...', 'cf-store-upgrades-manager' ),
				'upgradeOptionText'  => __( 'Upgrade Option', 'cf-store-upgrades-manager' ),
			)
		);
	}
}
