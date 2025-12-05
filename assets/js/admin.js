/**
 * Store Upgrades Manager - Admin JavaScript
 * Handles dynamic repeater rows and Select2 initialization
 */
(function($) {
	'use strict';

	let upgradeIndex = 0;

	/**
	 * Initialize Select2 on product select fields
	 */
	function initSelect2($container) {
		$container = $container || $(document);
		
		// Initialize TO product/variation search with enhanced AJAX
		$container.find('.cf-to-product-select').each(function() {
			if ($(this).hasClass('select2-hidden-accessible')) {
				return; // Already initialized
			}
			
			const $select = $(this);
			const rowIndex = $select.closest('.cf-upgrade-row').data('index');
			const uniqueId = 'cf-to-product-' + rowIndex;
			
			// Set unique ID to prevent duplicates
			$select.attr('id', uniqueId);
			$select.siblings('label[data-field="to-product-label"]').attr('for', uniqueId);
			
			$select.select2({
				placeholder: cfUpgradesAdmin.selectPlaceholder,
				allowClear: true,
				width: '100%',
				ajax: {
					url: cfUpgradesAdmin.ajaxUrl,
					dataType: 'json',
					delay: 250,
					data: function(params) {
						return {
							action: 'cf_search_products_variations',
							term: params.term,
							nonce: cfUpgradesAdmin.nonce
						};
					},
					processResults: function(data) {
						const results = [];
						if (data && data.success && data.data) {
							data.data.forEach(function(item) {
								results.push({
									id: item.id,
									text: item.text,
									variation_id: item.variation_id || 0,
									product_id: item.product_id || item.id
								});
							});
						}
						return { results: results };
					},
					cache: true
				},
				minimumInputLength: 2
			});
		});

		// Initialize coupon search Select2
		$container.find('.cf-coupon-select').each(function() {
			if ($(this).hasClass('select2-hidden-accessible')) {
				return; // Already initialized
			}
			
			const $select = $(this);
			const rowIndex = $select.closest('.cf-upgrade-row').data('index');
			const uniqueId = 'cf-coupon-' + rowIndex;
			
			// Set unique ID to prevent duplicates
			$select.attr('id', uniqueId);
			$select.siblings('label[data-field="coupon-label"]').attr('for', uniqueId);
			
			$select.select2({
				placeholder: 'Search coupons...',
				allowClear: true,
				width: '100%',
				ajax: {
					url: cfUpgradesAdmin.ajaxUrl,
					dataType: 'json',
					delay: 250,
					data: function(params) {
						return {
							action: 'cf_search_coupons',
							term: params.term,
							nonce: cfUpgradesAdmin.nonce
						};
					},
					processResults: function(data) {
						const results = [];
						if (data && data.success && data.data) {
							data.data.forEach(function(item) {
								results.push({
									id: item.id,
									text: item.text
								});
							});
						}
						return { results: results };
					},
					cache: true
				},
				minimumInputLength: 2
			});
		});
		
		// Initialize FROM variation dropdowns with unique IDs
		$container.find('.cf-from-variation-select').each(function() {
			const $select = $(this);
			const rowIndex = $select.closest('.cf-upgrade-row').data('index');
			const uniqueId = 'cf-from-variation-' + rowIndex;
			
			// Set unique ID to prevent duplicates
			$select.attr('id', uniqueId);
			$select.siblings('label[data-field="from-variation-label"]').attr('for', uniqueId);
		});
		
		// Set unique IDs for discount type fields
		$container.find('.cf-upgrade-discount-type').each(function() {
			const $select = $(this);
			const rowIndex = $select.closest('.cf-upgrade-row').data('index');
			const uniqueId = 'cf-discount-type-' + rowIndex;
			
			$select.attr('id', uniqueId);
			$select.siblings('label[data-field="discount-type-label"]').attr('for', uniqueId);
		});
		
		// Set unique IDs for discount value fields
		$container.find('.cf-upgrade-discount').each(function() {
			const $input = $(this);
			const rowIndex = $input.closest('.cf-upgrade-row').data('index');
			const uniqueId = 'cf-discount-value-' + rowIndex;
			
			$input.attr('id', uniqueId);
			$input.siblings('label[data-field="discount-value-label"]').attr('for', uniqueId);
		});
	}

	/**
	 * Handle discount type change to show/hide fields
	 */
	function handleDiscountTypeChange($select) {
		const $row = $select.closest('.cf-upgrade-row');
		const discountType = $select.val();
		const $discountValueField = $row.find('.cf-discount-value-field');
		const $couponField = $row.find('.cf-coupon-field');

		if (discountType === 'coupon') {
			$discountValueField.hide();
			$couponField.show();
		} else {
			$discountValueField.show();
			$couponField.hide();
		}
	}

	/**
	 * Handle TO product selection to store variation ID
	 */
	function handleToProductChange($select) {
		const $row = $select.closest('.cf-upgrade-row');
		const selectedData = $select.select2('data')[0];
		const $variationIdField = $row.find('.cf-to-variation-id');

		if (selectedData && selectedData.variation_id) {
			$variationIdField.val(selectedData.variation_id);
		} else {
			$variationIdField.val('0');
		}
	}

	/**
	 * Add new upgrade row from template
	 */
	function addUpgradeRow() {
		const $hiddenTemplate = $('#cf-hidden-upgrade-template');
		
		if (!$hiddenTemplate.length) {
			console.error('Hidden upgrade template not found');
			return;
		}
		
		// Replace ALL occurrences of __INDEX__ with the current index
		// This includes field names like cf_upgrades[__INDEX__][...]
		const row = $hiddenTemplate.html()
			.replace(/__INDEX__/g, upgradeIndex)
			.replace(/__DISPLAY__/g, upgradeIndex + 1);
		
		$('#cf-upgrades-list').append(row);
		
		// Get the newly added row
		const $newRow = $('#cf-upgrades-list .cf-upgrade-row').last();
		
		// Initialize all Select2 instances and unique IDs
		initSelect2($newRow);
		
		// Load FROM variations for current product
		const $fromProductIdField = $newRow.find('.cf-from-product-id');
		const currentProductId = $fromProductIdField.val();
		const $fromVariationSelect = $newRow.find('.cf-from-variation-select');
		if (currentProductId) {
			loadVariations(currentProductId, $fromVariationSelect, null);
		}
		
		// Initialize discount type toggle
		const $discountTypeSelect = $newRow.find('.cf-upgrade-discount-type');
		handleDiscountTypeChange($discountTypeSelect);
		
		upgradeIndex++;
	}

	/**
	 * Remove upgrade row
	 */
	function removeUpgradeRow(button) {
		const $row = $(button).closest('.cf-upgrade-row');
		
		// Destroy all Select2/SelectWoo instances within the row before removal
		// Use defensive guards to prevent errors when instance doesn't exist
		$row.find('.cf-to-product-select').each(function() {
			if ($(this).hasClass('select2-hidden-accessible')) {
				try {
					$(this).select2('destroy');
				} catch (e) {
					console.warn('Failed to destroy to-product select2:', e);
				}
			}
		});
		
		$row.find('.cf-coupon-select').each(function() {
			if ($(this).hasClass('select2-hidden-accessible')) {
				try {
					$(this).select2('destroy');
				} catch (e) {
					console.warn('Failed to destroy coupon select2:', e);
				}
			}
		});
		
		$row.find('.cf-from-variation-select').each(function() {
			if ($(this).hasClass('select2-hidden-accessible')) {
				try {
					$(this).select2('destroy');
				} catch (e) {
					console.warn('Failed to destroy from-variation select2:', e);
				}
			}
		});
		
		// Remove the row
		$row.fadeOut(300, function() {
			$(this).remove();
			updateRowNumbers();
		});
	}

	/**
	 * Update row display numbers after removal
	 */
	function updateRowNumbers() {
		$('#cf-upgrades-list .cf-upgrade-row').each(function(index) {
			$(this).find('.cf-upgrade-row-header h4').text(
				cfUpgradesAdmin.upgradeOptionText + ' #' + (index + 1)
			);
		});
	}

	/**
	 * Load variations for a product via AJAX
	 */
	function loadVariations(productId, $targetSelector, selectedVariationId) {
		if (!productId || productId == 0) {
			$targetSelector.html('<option value="">Select variation or leave empty for all</option>');
			return;
		}

		// Show loading state
		$targetSelector.html('<option value="">Loading...</option>');

		$.ajax({
			url: cfUpgradesAdmin.ajaxUrl,
			method: 'POST',
			data: {
				action: 'cf_get_product_variations',
				product_id: productId,
				nonce: cfUpgradesAdmin.nonce
			},
			success: function(response) {
				if (response.success && response.data && response.data.length > 0) {
					// Start with empty option (no auto-selection)
					let options = '<option value="">Select variation or leave empty for all</option>';
					response.data.forEach(function(v) {
						options += `<option value="${v.id}">${v.text}</option>`;
					});
					$targetSelector.html(options);
					
					// Set selected variation if provided and not 0
					if (selectedVariationId && selectedVariationId != 0) {
						$targetSelector.val(selectedVariationId);
					}
				} else {
					$targetSelector.html('<option value="">No variations available</option>');
				}
			},
			error: function() {
				$targetSelector.html('<option value="">Error loading variations</option>');
			}
		});
	}

	/**
	 * Load existing upgrade data
	 */
	function loadExistingUpgrades() {
		if (typeof cfUpgradesData === 'undefined' || !cfUpgradesData.upgrades || cfUpgradesData.upgrades.length === 0) {
			return;
		}

		// Existing upgrades are now rendered by PHP, so we just need to:
		// 1. Initialize Select2 on existing rows
		// 2. Load variations for existing products
		// 3. Set the upgradeIndex for new rows

		$('#cf-upgrades-list .cf-upgrade-row').each(function(index) {
			const $row = $(this);
			const rule = cfUpgradesData.upgrades[index];
			
			if (!rule) {
				return;
			}
			
			// Initialize Select2 and set unique IDs for this row
			initSelect2($row);
			
			// Load FROM variations and set selected variation
			if (rule.from_product_id) {
				const $fromVariationSelect = $row.find('.cf-from-variation-select');
				const fromVariationId = rule.from_variation_id || 0;
				loadVariations(rule.from_product_id, $fromVariationSelect, fromVariationId);
			}
			
			// Initialize discount type toggle
			const $discountTypeSelect = $row.find('.cf-upgrade-discount-type');
			handleDiscountTypeChange($discountTypeSelect);
		});
		
		// Set upgradeIndex to the number of existing rows
		upgradeIndex = cfUpgradesData.upgrades.length;
	}

	/**
	 * Initialize everything on document ready
	 */
	$(document).ready(function() {
		// Add upgrade row button
		$('#cf-add-upgrade-btn').on('click', function(e) {
			e.preventDefault();
			addUpgradeRow();
		});

		// Remove upgrade row button (delegated event)
		$(document).on('click', '.cf-remove-upgrade', function(e) {
			e.preventDefault();
			removeUpgradeRow(this);
		});

		// Handle TO product change to store variation ID
		$(document).on('change', '.cf-to-product-select', function() {
			handleToProductChange($(this));
		});

		// Handle discount type change
		$(document).on('change', '.cf-upgrade-discount-type', function() {
			handleDiscountTypeChange($(this));
		});

		// Load existing upgrades
		loadExistingUpgrades();

		// Initialize Select2 on existing page load rows
		initSelect2($('#cf-upgrades-list'));
	});

})(jQuery);
