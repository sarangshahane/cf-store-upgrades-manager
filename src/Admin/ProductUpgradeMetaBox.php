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
		// Output nonce field for security
		wp_nonce_field( self::NONCE_ACTION, self::NONCE_FIELD );

		// Enqueue Select2 for better product selection
		$this->enqueue_scripts();

		?>
		<div class="cf-upgrades-metabox-wrapper">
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
				<!-- Upgrades will be dynamically added here -->
				<div id="cf-upgrades-list">
					<!-- Placeholder for upgrade rows -->
				</div>

				<div class="cf-upgrades-actions">
					<button type="button" class="button cf-add-upgrade" id="cf-add-upgrade-btn">
						<?php esc_html_e( 'Add Upgrade Option', 'cf-store-upgrades-manager' ); ?>
					</button>
				</div>
			</div>

			<!-- Template for upgrade row -->
			<script type="text/html" id="cf-upgrade-row-template">
				<div class="cf-upgrade-row" data-index="{{INDEX}}">
					<div class="cf-upgrade-row-header">
						<h4><?php esc_html_e( 'Upgrade Option', 'cf-store-upgrades-manager' ); ?> #{{INDEX_DISPLAY}}</h4>
						<button type="button" class="button-link cf-remove-upgrade" aria-label="<?php esc_attr_e( 'Remove upgrade option', 'cf-store-upgrades-manager' ); ?>">
							<span class="dashicons dashicons-no-alt"></span>
						</button>
					</div>

					<div class="cf-upgrade-row-content">
						<input type="hidden" name="cf_upgrades[{{INDEX}}][sort_order]" value="{{INDEX}}" />

						<div class="cf-field-group">
							<label for="cf_upgrade_product_{{INDEX}}">
								<?php esc_html_e( 'Upgrade To Product', 'cf-store-upgrades-manager' ); ?>
								<span class="required">*</span>
							</label>
							<select 
								name="cf_upgrades[{{INDEX}}][product_id]" 
								id="cf_upgrade_product_{{INDEX}}" 
								class="cf-upgrade-product-select wc-product-search" 
								style="width: 100%;" 
								data-placeholder="<?php esc_attr_e( 'Select a product...', 'cf-store-upgrades-manager' ); ?>"
								data-allow_clear="true">
								<option value=""><?php esc_html_e( 'Select a product...', 'cf-store-upgrades-manager' ); ?></option>
							</select>
						</div>

						<div class="cf-field-group">
							<label for="cf_upgrade_variation_{{INDEX}}">
								<?php esc_html_e( 'Variation (optional)', 'cf-store-upgrades-manager' ); ?>
							</label>
							<select 
								name="cf_upgrades[{{INDEX}}][variation_id]" 
								id="cf_upgrade_variation_{{INDEX}}" 
								class="cf-upgrade-variation-selector">
								<option value="0"><?php esc_html_e( 'All Variations / Not Applicable', 'cf-store-upgrades-manager' ); ?></option>
							</select>
						</div>

						<div class="cf-field-group">
							<label for="cf_upgrade_discount_{{INDEX}}">
								<?php esc_html_e( 'Discount Amount', 'cf-store-upgrades-manager' ); ?>
							</label>
							<input 
								type="number" 
								name="cf_upgrades[{{INDEX}}][discount_value]" 
								id="cf_upgrade_discount_{{INDEX}}" 
								class="cf-upgrade-discount" 
								step="0.01" 
								min="0" 
								placeholder="0.00" />
						</div>

						<div class="cf-field-group">
							<label for="cf_upgrade_discount_type_{{INDEX}}">
								<?php esc_html_e( 'Discount Type', 'cf-store-upgrades-manager' ); ?>
							</label>
							<select 
								name="cf_upgrades[{{INDEX}}][discount_type]" 
								id="cf_upgrade_discount_type_{{INDEX}}" 
								class="cf-upgrade-discount-type">
								<option value="fixed"><?php esc_html_e( 'Fixed Amount', 'cf-store-upgrades-manager' ); ?></option>
								<option value="percent"><?php esc_html_e( 'Percentage', 'cf-store-upgrades-manager' ); ?></option>
							</select>
						</div>
					</div>
				</div>
			</script>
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
				grid-template-columns: 2fr 1fr 150px 150px;
				gap: 15px;
			}
			.cf-field-group {
				display: flex;
				flex-direction: column;
			}
			.cf-field-group label {
				margin-bottom: 5px;
				font-weight: 600;
				font-size: 13px;
			}
			.cf-field-group .required {
				color: #dc3232;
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

		// Add inline script for Select2 initialization
		wp_add_inline_script(
			'wc-enhanced-select',
			$this->get_inline_script(),
			'after'
		);
	}

	/**
	 * Get inline JavaScript for Select2 and dynamic row management
	 *
	 * @return string JavaScript code
	 */
	private function get_inline_script(): string {
		return "
			jQuery(document).ready(function($) {
				let upgradeIndex = 0;

				// Initialize Select2 on existing selects
				function initSelect2() {
					$('.cf-upgrade-product-select').select2({
						placeholder: '" . esc_js( __( 'Select a product...', 'cf-store-upgrades-manager' ) ) . "',
						allowClear: true,
						width: '100%'
					});
				}

				// Add new upgrade row
				$('#cf-add-upgrade-btn').on('click', function(e) {
					e.preventDefault();
					
					const template = $('#cf-upgrade-row-template').html();
					const row = template
						.replace(/{{INDEX}}/g, upgradeIndex)
						.replace(/{{INDEX_DISPLAY}}/g, upgradeIndex + 1);
					
					$('#cf-upgrades-list').append(row);
					initSelect2();
					upgradeIndex++;
				});

				// Remove upgrade row
				$(document).on('click', '.cf-remove-upgrade', function(e) {
					e.preventDefault();
					$(this).closest('.cf-upgrade-row').remove();
				});

				// Initialize on page load
				initSelect2();
			});
		";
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
}
