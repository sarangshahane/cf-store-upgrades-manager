<?php
/**
 * Admin Upgrade Row Template
 *
 * @var int|string $data['index'] Row index
 * @var int|string $data['index_display'] Display index (1-based)
 * @var array|null $data['upgrade'] Upgrade rule data
 */

$index         = $data['index'];
$index_display = $data['index_display'];
$upgrade       = $data['upgrade'];
?>
<div class="cf-upgrade-row" data-index="<?php echo esc_attr( $index ); ?>">
	<div class="cf-upgrade-row-header">
		<h4><?php esc_html_e( 'Upgrade Mapping Rule', 'cf-store-upgrades-manager' ); ?> #<?php echo esc_html( $index_display ); ?></h4>
		<button type="button" class="button-link cf-remove-upgrade" aria-label="<?php esc_attr_e( 'Remove upgrade option', 'cf-store-upgrades-manager' ); ?>">
			<span class="dashicons dashicons-no-alt"></span>
		</button>
	</div>

	<div class="cf-upgrade-row-content">
		<input type="hidden" name="cf_upgrades[<?php echo esc_attr( $index ); ?>][sort_order]" value="<?php echo esc_attr( $index ); ?>" />
		<?php
		global $post;
		$from_product_id = ( $post && $post->ID ) ? $post->ID : ( $upgrade['from_product_id'] ?? 0 );
		?>
		<input type="hidden" name="cf_upgrades[<?php echo esc_attr( $index ); ?>][from_product_id]" value="<?php echo esc_attr( $from_product_id ); ?>" class="cf-from-product-id" />

		<!-- FROM Section -->
		<div class="cf-mapping-section cf-from-section">
			<h5 class="cf-section-title"><?php esc_html_e( 'FROM (Source)', 'cf-store-upgrades-manager' ); ?></h5>

			<div class="cf-field-group">
				<label data-field="from-variation-label">
					<?php esc_html_e( 'FROM Variation', 'cf-store-upgrades-manager' ); ?>
					<span class="cf-help-tip" title="<?php esc_attr_e( 'Leave this empty to apply upgrade rule to the whole product (all variations).', 'cf-store-upgrades-manager' ); ?>">?</span>
				</label>
				<select 
					name="cf_upgrades[<?php echo esc_attr( $index ); ?>][from_variation_id]" 
					data-field="from-variation"
					class="cf-from-variation-select cf-variation-dropdown"
					style="width: 100%;">
					<option value=""><?php esc_html_e( 'Select variation or leave empty for all', 'cf-store-upgrades-manager' ); ?></option>
				</select>
			</div>
		</div>

		<!-- Arrow -->
		<div class="cf-mapping-arrow">
			<span class="dashicons dashicons-arrow-right-alt"></span>
		</div>

		<!-- TO Section -->
		<div class="cf-mapping-section cf-to-section">
			<h5 class="cf-section-title"><?php esc_html_e( 'TO (Target)', 'cf-store-upgrades-manager' ); ?></h5>

			<div class="cf-field-group">
				<label data-field="to-product-label">
					<?php esc_html_e( 'TO Product / Variation', 'cf-store-upgrades-manager' ); ?>
					<span class="required">*</span>
				</label>
				<select 
					name="cf_upgrades[<?php echo esc_attr( $index ); ?>][to_product_id]" 
					data-field="to-product"
					class="cf-to-product-select cf-product-variation-search" 
					style="width: 100%;" 
					data-placeholder="<?php esc_attr_e( 'Search products and variations...', 'cf-store-upgrades-manager' ); ?>"
					data-allow_clear="true">
					<option value=""><?php esc_html_e( 'Search products and variations...', 'cf-store-upgrades-manager' ); ?></option>
					<?php if ( $upgrade && isset( $upgrade['to_product_id'] ) ) : 
						$to_product = wc_get_product( $upgrade['to_product_id'] );
						if ( $to_product ) {
							// Use get_formatted_name() for both simple and variation products
							if ( $to_product->is_type( 'variation' ) ) {
								$to_product_name = wp_strip_all_tags( $to_product->get_formatted_name() );
							} else {
								$to_product_name = $to_product->get_name();
							}
						} else {
							// Fallback if product doesn't exist
							$to_product_name = 'Product #' . $upgrade['to_product_id'];
						}
					?>
						<option value="<?php echo esc_attr( $upgrade['to_product_id'] ); ?>" selected="selected">
							<?php echo esc_html( $to_product_name ); ?>
						</option>
					<?php endif; ?>
				</select>
				<input type="hidden" name="cf_upgrades[<?php echo esc_attr( $index ); ?>][to_variation_id]" class="cf-to-variation-id" value="<?php echo $upgrade && isset( $upgrade['to_variation_id'] ) ? esc_attr( $upgrade['to_variation_id'] ) : '0'; ?>" />
			</div>
		</div>

		<!-- Discount Section -->
		<div class="cf-discount-section">
			<h5 class="cf-section-title"><?php esc_html_e( 'Discount', 'cf-store-upgrades-manager' ); ?></h5>

			<div class="cf-discount-fields">
				<div class="cf-field-group">
					<label data-field="discount-type-label">
						<?php esc_html_e( 'Type', 'cf-store-upgrades-manager' ); ?>
					</label>
					<select 
						name="cf_upgrades[<?php echo esc_attr( $index ); ?>][discount_type]" 
						data-field="discount-type"
						class="cf-upgrade-discount-type">
						<option value="percent" <?php selected( $upgrade && isset( $upgrade['discount_type'] ) ? $upgrade['discount_type'] : 'percent', 'percent' ); ?>>
							<?php esc_html_e( 'Percentage', 'cf-store-upgrades-manager' ); ?>
						</option>
						<option value="price" <?php selected( $upgrade && isset( $upgrade['discount_type'] ) ? $upgrade['discount_type'] : '', 'price' ); ?>>
							<?php esc_html_e( 'Price', 'cf-store-upgrades-manager' ); ?>
						</option>
						<option value="fixed" <?php selected( $upgrade && isset( $upgrade['discount_type'] ) ? $upgrade['discount_type'] : '', 'fixed' ); ?>>
							<?php esc_html_e( 'Fixed Amount', 'cf-store-upgrades-manager' ); ?>
						</option>
						<option value="coupon" <?php selected( $upgrade && isset( $upgrade['discount_type'] ) ? $upgrade['discount_type'] : '', 'coupon' ); ?>>
							<?php esc_html_e( 'Coupon', 'cf-store-upgrades-manager' ); ?>
						</option>
					</select>
				</div>

				<div class="cf-field-group cf-discount-value-field">
					<label data-field="discount-value-label">
						<?php esc_html_e( 'Amount', 'cf-store-upgrades-manager' ); ?>
					</label>
					<input 
						type="number" 
						name="cf_upgrades[<?php echo esc_attr( $index ); ?>][discount_value]" 
						data-field="discount-value"
						class="cf-upgrade-discount" 
						step="0.01" 
						min="0" 
						placeholder="0.00"
						value="<?php echo $upgrade && isset( $upgrade['discount_value'] ) ? esc_attr( $upgrade['discount_value'] ) : ''; ?>" />
				</div>

				<div class="cf-field-group cf-coupon-field" style="display:none;">
					<label data-field="coupon-label">
						<?php esc_html_e( 'Coupon', 'cf-store-upgrades-manager' ); ?>
					</label>
					<select 
						name="cf_upgrades[<?php echo esc_attr( $index ); ?>][coupon_id]" 
						data-field="coupon"
						class="cf-coupon-select wc-enhanced-select" 
						style="width: 100%;" 
						data-placeholder="<?php esc_attr_e( 'Search coupons...', 'cf-store-upgrades-manager' ); ?>"
						data-allow_clear="true">
						<option value=""><?php esc_html_e( 'Search coupons...', 'cf-store-upgrades-manager' ); ?></option>
						<?php if ( $upgrade && isset( $upgrade['coupon_id'] ) && $upgrade['coupon_id'] ) : ?>
							<option value="<?php echo esc_attr( $upgrade['coupon_id'] ); ?>" selected="selected">
								<?php echo esc_html( get_the_title( $upgrade['coupon_id'] ) ); ?>
							</option>
						<?php endif; ?>
					</select>
				</div>
			</div>
		</div>
	</div>
</div>
