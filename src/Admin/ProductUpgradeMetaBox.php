<?php
/**
 * Product Upgrade MetaBox
 *
 * @package StoreUpgradesManager
 */

namespace StoreUpgradesManager\Admin;

use StoreUpgradesManager\Traits\SingletonTrait;

/**
 * Class ProductUpgradeMetaBox
 *
 * Handles the display and setup of the product upgrade meta box in WooCommerce product admin.
 */
class ProductUpgradeMetaBox {

	use SingletonTrait;

	/**
	 * Meta box ID
	 */
	const META_BOX_ID = 'cf_product_upgrades';

	/**
	 * Nonce action name
	 */
	const NONCE_ACTION = 'cf_save_product_upgrades';

	/**
	 * Nonce field name
	 */
	const NONCE_FIELD = 'cf_product_upgrades_nonce';

	/**
	 * Initialize the meta box
	 */
	public function init(): void {
		add_action( 'add_meta_boxes', array( $this, 'add_meta_box' ) );
		add_action( 'wp_ajax_cf_get_product_variations', array( $this, 'ajax_get_product_variations' ) );
		add_action( 'wp_ajax_cf_search_products_variations', array( $this, 'ajax_search_products_variations' ) );
		add_action( 'wp_ajax_cf_search_coupons', array( $this, 'ajax_search_coupons' ) );
	}

	/**
	 * Add the meta box to product edit screen
	 */
	public function add_meta_box(): void {
		
		add_meta_box(
			self::META_BOX_ID,
			__( 'Product Upgrades', 'cf-store-upgrades-manager' ),
			array( $this, 'render' ),
			'product',
			'normal',
			'high'
		);
	}

	/**
	 * Render the meta box content
	 *
	 * @param \WP_Post $post The post object.
	 */
	public function render( $post ): void {
		// Enqueue Select2 for better product selection
		$this->enqueue_scripts();

		// Load existing rules for this product
		$repository = \StoreUpgradesManager\Data\UpgradeRepository::instance();
		$all_rules = $repository->list_all_rules();
		$product_rules = array_filter( $all_rules, function( $rule ) use ( $post ) {
			return isset( $rule['from_product_id'] ) && absint( $rule['from_product_id'] ) === absint( $post->ID );
		} );

		?>
		<div class="cf-upgrades-metabox-wrapper">
			<!-- Single nonce field for the entire metabox -->
			<?php wp_nonce_field( self::NONCE_ACTION, self::NONCE_FIELD ); ?>
			
			<div class="cf-upgrades-description">
				<p><?php esc_html_e( 'Configure upgrade options for this product. Customers who own this product can upgrade to the selected products with optional discounts.', 'cf-store-upgrades-manager' ); ?></p>
			</div>

			<p>
				<label>
					<input type="checkbox" name="cf_upgrades_enabled" value="yes" checked="checked" />
					Enable Upgrade Paths for this Product
				</label>
			</p>

			<div class="cf-upgrades-container">
				<div id="cf-upgrades-list">
					<?php
					// Render existing upgrade rules
					if ( ! empty( $product_rules ) ) :
						$index = 0;
						foreach ( $product_rules as $upgrade ) :
							$data = array(
								'index'         => $index,
								'index_display' => $index + 1,
								'upgrade'       => $upgrade,
							);
							include CF_STORE_UPGRADES_MANAGER_DIR . 'templates/admin-upgrade-row-template.php';
							$index++;
						endforeach;
					endif;
					?>
				</div>

				<!-- Hidden template for JavaScript cloning -->
				<div id="cf-hidden-upgrade-template" style="display: none;">
					<?php
					$data = array(
						'index'         => '__INDEX__',
						'index_display' => '__DISPLAY__',
						'upgrade'       => null,
					);
					include CF_STORE_UPGRADES_MANAGER_DIR . 'templates/admin-upgrade-row-template.php';
					?>
				</div>

				<div class="cf-upgrades-actions">
					<button type="button" class="button cf-add-upgrade" id="cf-add-upgrade-btn">
						<?php esc_html_e( 'Add Upgrade Option', 'cf-store-upgrades-manager' ); ?>
					</button>
				</div>
			</div>

		</div>

		<style>
			.cf-upgrades-metabox-wrapper {
				padding: 10px;
			}
			.cf-upgrades-description {
				margin-bottom: 20px;
				padding: 10px;
				background: #f0f0f1;
				border-left: 4px solid #2271b1;
			}
			.cf-upgrade-row {
				margin-bottom: 15px;
				padding: 15px;
				background: #fff;
				border: 1px solid #dcdcde;
				border-radius: 4px;
			}
			.cf-upgrade-row-header {
				display: flex;
				justify-content: space-between;
				align-items: center;
				margin-bottom: 15px;
				padding-bottom: 10px;
				border-bottom: 1px solid #dcdcde;
			}
			.cf-upgrade-row-header h4 {
				margin: 0;
				font-size: 14px;
			}
			.cf-remove-upgrade {
				color: #b32d2e;
				text-decoration: none;
			}
			.cf-remove-upgrade:hover {
				color: #dc3232;
			}
			.cf-upgrade-row-content {
				display: grid;
				grid-template-columns: 360px 360px 360px;
				gap: 20px;
				align-items: center;
			}
			.cf-mapping-section {
				display: flex;
				flex-direction: column;
				gap: 10px;
			}
			.cf-section-title {
				margin: 0 0 10px 0;
				font-size: 12px;
				font-weight: 600;
				color: #2271b1;
				text-transform: uppercase;
			}
			.cf-mapping-arrow {
				display: none;
				align-items: center;
				justify-content: center;
				font-size: 32px;
				color: #2271b1;
				padding-top: 30px;
			}
			.cf-discount-section {
				display: flex;
				flex-direction: column;
				gap: 10px;
			}
			.cf-discount-fields {
				display: flex;
				gap: 10px;
			}
			.cf-field-group {
				display: flex;
				flex-direction: column;
				flex: 1;
			}
			.cf-field-group label {
				margin-bottom: 5px;
				font-weight: 600;
				font-size: 13px;
			}
			.cf-field-group .required {
				color: #dc3232;
			}
			.cf-help-tip {
				display: inline-block;
				width: 16px;
				height: 16px;
				line-height: 16px;
				text-align: center;
				border-radius: 50%;
				background: #2271b1;
				color: #fff;
				font-size: 12px;
				cursor: help;
				margin-left: 4px;
			}
			.cf-upgrades-actions {
				margin-top: 15px;
			}
			#cf-upgrade-row-template {
				display: none;
			}
		</style>
		<?php
	}

	/**
	 * Enqueue necessary scripts and styles for Select2
	 */
	private function enqueue_scripts(): void {
		// Enqueue Select2 (WooCommerce includes Select2)
		if ( ! wp_script_is( 'select2', 'enqueued' ) ) {
			wp_enqueue_script( 'select2' );
		}

		if ( ! wp_style_is( 'select2', 'enqueued' ) ) {
			wp_enqueue_style( 'select2' );
		}

		// Enqueue WooCommerce enhanced select
		if ( ! wp_script_is( 'wc-enhanced-select', 'enqueued' ) ) {
			wp_enqueue_script( 'wc-enhanced-select' );
		}
	}

	/**
	 * AJAX handler to fetch product variations
	 */
	public function ajax_get_product_variations() {
		check_ajax_referer( 'cf_upgrades_admin', 'nonce' );

		$product_id = absint( $_POST['product_id'] ?? 0 );
		if ( ! $product_id ) {
			wp_send_json_error( [], 400 );
		}

		$product = wc_get_product( $product_id );
		if ( ! $product || ! $product->is_type( 'variable' ) ) {
			wp_send_json_error( [], 404 );
		}

		$variations = [];
		foreach ( $product->get_children() as $variation_id ) {
			$variation = wc_get_product( $variation_id );

			if ( $variation ) {
				$variations[] = [
					'id'   => $variation_id,
					'text' => $variation->get_formatted_name(),
				];
			}
		}

		wp_send_json_success( $variations );
	}

	/**
	 * AJAX handler to search products and variations
	 */
	public function ajax_search_products_variations() {
		check_ajax_referer( 'cf_upgrades_admin', 'nonce' );

		$term = sanitize_text_field( $_GET['term'] ?? '' );
		if ( strlen( $term ) < 2 ) {
			wp_send_json_success( [] );
		}

		$results = [];
		$added_ids = []; // Track added IDs to prevent duplicates

		// Helper function to add result if not duplicate
		$add_result = function( $product, $include_sku = false ) use ( &$results, &$added_ids ) {
			if ( ! $product || in_array( $product->get_id(), $added_ids ) ) {
				return;
			}
			
			$added_ids[] = $product->get_id();
			
			if ( $product->is_type( 'variation' ) ) {
				$text = wp_strip_all_tags( $product->get_formatted_name() );
				if ( $include_sku && $product->get_sku() ) {
					$text .= ' (SKU: ' . $product->get_sku() . ')';
				}
				$results[] = [
					'id'           => $product->get_id(),
					'text'         => $text,
					'product_id'   => $product->get_parent_id(),
					'variation_id' => $product->get_id(),
				];
			} else {
				$text = $product->get_name();
				if ( $include_sku && $product->get_sku() ) {
					$text .= ' (SKU: ' . $product->get_sku() . ')';
				}
				$results[] = [
					'id'           => $product->get_id(),
					'text'         => $text,
					'product_id'   => $product->get_id(),
					'variation_id' => 0,
				];
			}
		};

		// 1. Direct ID search if numeric
		if ( is_numeric( $term ) ) {
			$product = wc_get_product( absint( $term ) );
			if ( $product ) {
				$add_result( $product );
				
				// If variable, also add all variations
				if ( $product->is_type( 'variable' ) ) {
					foreach ( $product->get_children() as $variation_id ) {
						$variation = wc_get_product( $variation_id );
						if ( $variation ) {
							$add_result( $variation );
						}
					}
				}
			}
		}

		// 2. Search by product title (substring match)
		$args = [
			'post_type'      => 'product',
			'post_status'    => 'publish',
			's'              => $term,
			'posts_per_page' => 20,
		];

		$products = get_posts( $args );

		foreach ( $products as $product_post ) {
			$product = wc_get_product( $product_post->ID );
			
			if ( ! $product ) {
				continue;
			}

			$add_result( $product );

			// If variable product, add matching variations
			if ( $product->is_type( 'variable' ) ) {
				foreach ( $product->get_children() as $variation_id ) {
					$variation = wc_get_product( $variation_id );
					
					if ( ! $variation ) {
						continue;
					}
					
					// Check if variation name/attributes match search term (substring)
					$formatted_name = wp_strip_all_tags( $variation->get_formatted_name() );
					if ( stripos( $formatted_name, $term ) !== false ) {
						$add_result( $variation );
					}
				}
			}
		}
		
		// 3. Search by SKU (substring match)
		global $wpdb;
		$sku_search = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT post_id FROM {$wpdb->postmeta} 
				 WHERE meta_key = '_sku' 
				 AND meta_value LIKE %s 
				 LIMIT 20",
				'%' . $wpdb->esc_like( $term ) . '%'
			)
		);
		
		foreach ( $sku_search as $sku_result ) {
			$product = wc_get_product( $sku_result->post_id );
			if ( $product ) {
				$add_result( $product, true ); // Include SKU in display
			}
		}

		wp_send_json_success( $results );
	}

	/**
	 * AJAX handler to search coupons
	 */
	public function ajax_search_coupons() {
		check_ajax_referer( 'cf_upgrades_admin', 'nonce' );

		$term = sanitize_text_field( $_GET['term'] ?? '' );
		if ( strlen( $term ) < 2 ) {
			wp_send_json_success( [] );
		}

		$args = [
			'post_type'      => 'shop_coupon',
			'post_status'    => 'publish',
			's'              => $term,
			'posts_per_page' => 20,
		];

		$coupons = get_posts( $args );
		$results = [];

		foreach ( $coupons as $coupon_post ) {
			$results[] = [
				'id'   => $coupon_post->ID,
				'text' => $coupon_post->post_title,
			];
		}

		wp_send_json_success( $results );
	}
}
