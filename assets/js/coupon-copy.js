/**
 * Coupon Copy Functionality
 * Handles clipboard operations for coupon codes
 */
(function($) {
	'use strict';

	/**
	 * Coupon Copy Handler
	 */
	const CouponCopy = {
		
		/**
		 * Initialize coupon copy functionality
		 */
		init: function() {
			this.bindEvents();
		},

		/**
		 * Bind event handlers
		 */
		bindEvents: function() {
			$(document).on('click', '.cf-copy-coupon-btn', this.handleCopyClick.bind(this));
		},

		/**
		 * Handle copy button click
		 * @param {Event} e Click event
		 */
		handleCopyClick: function(e) {
			e.preventDefault();
			
			const $btn = $(e.currentTarget);
			const couponCode = $btn.data('coupon');
			
			if (!couponCode) {
				console.warn('No coupon code found');
				return;
			}

			// Try modern clipboard API first
			if (this.supportsClipboardAPI()) {
				this.copyWithClipboardAPI(couponCode, $btn);
			} else {
				// Fallback to execCommand
				this.copyWithExecCommand(couponCode, $btn);
			}
		},

		/**
		 * Check if modern Clipboard API is supported
		 * @returns {boolean}
		 */
		supportsClipboardAPI: function() {
			return navigator.clipboard && typeof navigator.clipboard.writeText === 'function';
		},

		/**
		 * Copy using modern Clipboard API
		 * @param {string} text Text to copy
		 * @param {jQuery} $btn Button element
		 */
		copyWithClipboardAPI: function(text, $btn) {
			navigator.clipboard.writeText(text)
				.then(() => {
					this.showSuccess($btn);
				})
				.catch((err) => {
					console.error('Clipboard API failed:', err);
					// Fallback to execCommand
					this.copyWithExecCommand(text, $btn);
				});
		},

		/**
		 * Copy using legacy execCommand (fallback)
		 * @param {string} text Text to copy
		 * @param {jQuery} $btn Button element
		 */
		copyWithExecCommand: function(text, $btn) {
			// Create temporary input element
			const $temp = $('<input>', {
				type: 'text',
				value: text,
				css: {
					position: 'fixed',
					top: '-9999px',
					left: '-9999px',
					opacity: 0
				}
			});
			
			$('body').append($temp);
			
			// Select and copy
			$temp[0].select();
			$temp[0].setSelectionRange(0, text.length);
			
			try {
				const successful = document.execCommand('copy');
				if (successful) {
					this.showSuccess($btn);
				} else {
					this.showError($btn);
				}
			} catch (err) {
				console.error('execCommand failed:', err);
				this.showError($btn);
			}
			
			// Clean up
			$temp.remove();
		},

		/**
		 * Show success feedback
		 * @param {jQuery} $btn Button element
		 */
		showSuccess: function($btn) {
			const originalText = $btn.text();
			const originalClass = $btn.attr('class');
			
			// Update button state
			$btn
				.text('Copied!')
				.addClass('copied success')
				.prop('disabled', true);
			
			// Reset after delay
			setTimeout(() => {
				$btn
					.text(originalText)
					.attr('class', originalClass)
					.prop('disabled', false);
			}, 2000);
		},

		/**
		 * Show error feedback
		 * @param {jQuery} $btn Button element
		 */
		showError: function($btn) {
			const originalText = $btn.text();
			const originalClass = $btn.attr('class');
			
			// Update button state
			$btn
				.text('Failed')
				.addClass('error')
				.prop('disabled', true);
			
			// Reset after delay
			setTimeout(() => {
				$btn
					.text(originalText)
					.attr('class', originalClass)
					.prop('disabled', false);
			}, 2000);
		},

		/**
		 * Manually trigger copy (for programmatic use)
		 * @param {string} text Text to copy
		 * @returns {Promise<boolean>}
		 */
		copyText: function(text) {
			return new Promise((resolve, reject) => {
				if (this.supportsClipboardAPI()) {
					navigator.clipboard.writeText(text)
						.then(() => resolve(true))
						.catch(reject);
				} else {
					// Fallback
					const $temp = $('<input>', {
						type: 'text',
						value: text,
						css: { position: 'fixed', top: '-9999px', left: '-9999px' }
					});
					
					$('body').append($temp);
					$temp[0].select();
					
					try {
						const successful = document.execCommand('copy');
						$temp.remove();
						resolve(successful);
					} catch (err) {
						$temp.remove();
						reject(err);
					}
				}
			});
		}
	};

	/**
	 * Initialize on document ready
	 */
	$(document).ready(function() {
		CouponCopy.init();
	});

	/**
	 * Expose globally for external use
	 */
	window.CFCouponCopy = CouponCopy;

})(jQuery);
