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
	function initSelect2() {
		$('.cf-upgrade-product-select').select2({
			placeholder: cfUpgradesAdmin.selectPlaceholder,
			allowClear: true,
			width: '100%',
			ajax: {
				url: cfUpgradesAdmin.ajaxUrl,
				dataType: 'json',
				delay: 250,
				data: function(params) {
					return {
						action: 'woocommerce_json_search_products',
						term: params.term,
						security: cfUpgradesAdmin.searchNonce
					};
				},
				processResults: function(data) {
					const results = [];
					if (data) {
						$.each(data, function(id, text) {
							results.push({
								id: id,
								text: text
							});
						});
					}
					return { results: results };
				},
				cache: true
			},
			minimumInputLength: 3
		});
	}

	/**
	 * Add new upgrade row from template
	 */
	function addUpgradeRow() {
		const template = $('#cf-upgrade-row-template').html();
		const row = template
			.replace(/{{INDEX}}/g, upgradeIndex)
			.replace(/{{INDEX_DISPLAY}}/g, upgradeIndex + 1);
		
		$('#cf-upgrades-list').append(row);
		initSelect2();
		upgradeIndex++;
	}

	/**
	 * Remove upgrade row
	 */
	function removeUpgradeRow(button) {
		$(button).closest('.cf-upgrade-row').fadeOut(300, function() {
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
	 * Load existing upgrade data
	 */
	function loadExistingUpgrades() {
		if (typeof cfUpgradesData !== 'undefined' && cfUpgradesData.upgrades) {
			$.each(cfUpgradesData.upgrades, function(index, upgrade) {
				addUpgradeRow();
				
				const $row = $('#cf-upgrades-list .cf-upgrade-row').last();
				
				// Set product ID
				if (upgrade.product_id) {
					const $select = $row.find('.cf-upgrade-product-select');
					const option = new Option(upgrade.product_name, upgrade.product_id, true, true);
					$select.append(option).trigger('change');
				}
				
				// Set discount values
				$row.find('.cf-upgrade-discount').val(upgrade.discount_amount || '');
				$row.find('.cf-upgrade-discount-type').val(upgrade.discount_type || 'fixed');
			});
		}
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

		// Handle product change to load variations
		$(document).on('change', '.cf-upgrade-product-select', function() {
			const $row = $(this).closest('.cf-upgrade-row');
			const productId = $(this).val();
			const $variationDropdown = $row.find('.cf-upgrade-variation-selector');

			// Reset dropdown
			$variationDropdown.html('<option value="0">Loading variations…</option>');

			if (!productId) {
				$variationDropdown.html('<option value="0">All Variations / Not Applicable</option>');
				return;
			}

			$.ajax({
				url: ajaxurl,
				method: 'POST',
				data: {
					action: 'cf_get_product_variations',
					product_id: productId,
					nonce: cfUpgradesAdmin.nonce
				},
				success: function(response) {
					if (!response.success || !response.data.length) {
						$variationDropdown.html('<option value="0">No variations available</option>');
						return;
					}

					let options = '<option value="0">Select Variation</option>';
					response.data.forEach(function(v) {
						options += `<option value="${v.id}">${v.text}</option>`;
					});

					$variationDropdown.html(options);
				},
				error: function() {
					$variationDropdown.html('<option value="0">Error loading variations</option>');
				}
			});
		});

		// Load existing upgrades
		loadExistingUpgrades();

		// Initialize Select2 on page load
		initSelect2();
	});

})(jQuery);
