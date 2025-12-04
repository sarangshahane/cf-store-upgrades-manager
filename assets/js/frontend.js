/**
 * Store Upgrades Manager - Frontend JavaScript
 * Handles coupon copy functionality and interactive elements
 */
(function($) {
	'use strict';

	/**
	 * Initialize frontend functionality
	 */
	const CFStoreUpgrades = {
		
		/**
		 * Initialize all components
		 */
		init: function() {
			this.initCouponCopy();
			this.initTooltips();
			this.initUpgradeButtons();
		},

		/**
		 * Initialize coupon copy functionality
		 */
		initCouponCopy: function() {
			$(document).on('click', '.cf-copy-coupon-btn', function(e) {
				e.preventDefault();
				
				const $btn = $(this);
				const couponCode = $btn.data('coupon');
				
				if (!couponCode) {
					return;
				}

				// Try to copy to clipboard
				if (navigator.clipboard && navigator.clipboard.writeText) {
					navigator.clipboard.writeText(couponCode).then(function() {
						CFStoreUpgrades.showCopySuccess($btn);
					}).catch(function(err) {
						console.error('Failed to copy coupon:', err);
						CFStoreUpgrades.fallbackCopy(couponCode, $btn);
					});
				} else {
					CFStoreUpgrades.fallbackCopy(couponCode, $btn);
				}
			});
		},

		/**
		 * Fallback copy method for older browsers
		 */
		fallbackCopy: function(text, $btn) {
			const $temp = $('<input>');
			$('body').append($temp);
			$temp.val(text).select();
			
			try {
				document.execCommand('copy');
				this.showCopySuccess($btn);
			} catch (err) {
				console.error('Failed to copy coupon:', err);
			}
			
			$temp.remove();
		},

		/**
		 * Show copy success feedback
		 */
		showCopySuccess: function($btn) {
			const originalText = $btn.text();
			$btn.text('Copied!').addClass('copied');
			
			setTimeout(function() {
				$btn.text(originalText).removeClass('copied');
			}, 2000);
		},

		/**
		 * Initialize tooltips
		 */
		initTooltips: function() {
			// Handle tooltip click for mobile
			$(document).on('click', '.cf-store-price-tooltip', function(e) {
				if (window.innerWidth <= 768) {
					e.stopPropagation();
					$(this).toggleClass('active');
				}
			});

			// Close tooltips when clicking outside
			$(document).on('click', function(e) {
				if (!$(e.target).closest('.cf-store-price-tooltip').length) {
					$('.cf-store-price-tooltip').removeClass('active');
				}
			});
		},

		/**
		 * Initialize upgrade buttons
		 */
		initUpgradeButtons: function() {
			// Add loading state when upgrade button is clicked
			$(document).on('click', '.cf-store-upgrade-card .upgrade-button', function() {
				const $btn = $(this);
				$btn.text('Processing...').addClass('loading');
			});
		},

		/**
		 * Show loading overlay
		 */
		showLoading: function() {
			if (!$('.cf-store-loading-overlay').length) {
				$('body').append('<div class="cf-store-loading-overlay"><div class="spinner"></div></div>');
			}
			$('.cf-store-loading-overlay').fadeIn(200);
		},

		/**
		 * Hide loading overlay
		 */
		hideLoading: function() {
			$('.cf-store-loading-overlay').fadeOut(200);
		}
	};

	/**
	 * Initialize on document ready
	 */
	$(document).ready(function() {
		CFStoreUpgrades.init();
	});

	// Make available globally
	window.CFStoreUpgrades = CFStoreUpgrades;

})(jQuery);
