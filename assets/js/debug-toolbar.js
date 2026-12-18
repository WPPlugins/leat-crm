/**
 * Leat Debug Toolbar JavaScript
 * @package
 */

jQuery(document).ready(function($) {
	var $toolbar = $('#leat-debug-toolbar');

	// Resolve the AJAX endpoint. The global `ajaxurl` only exists in wp-admin,
	// but the toolbar also renders on front-end order pages, so prefer the
	// URL localized via wp_localize_script and fall back to the admin global.
	var leatDebugAjaxUrl = (typeof leatDebugToolbar !== 'undefined' && leatDebugToolbar.ajaxUrl)
		? leatDebugToolbar.ajaxUrl
		: (typeof ajaxurl !== 'undefined' ? ajaxurl : '');

	// Check if we're on an order page and reposition toolbar inline
	var $orderHeading = $('.woocommerce-order-data__heading, h2.woocommerce-order-data__heading');
	if ($orderHeading.length > 0) {
		// Move toolbar to be inline with the heading
		$toolbar.insertAfter($orderHeading);

		// Remove positioning class to show toolbar (prevents flash)
		$toolbar.removeClass('leat-debug-positioning');
	}

	// Check if we're on a user edit/profile page and reposition toolbar inline
	var $addUserButton = $('.page-title-action');
	var $userPageHeading = $('h1, h2').filter(function() {
		return $(this).text().match(/Profile|Edit User/i);
	});

	if ($addUserButton.length > 0 || $userPageHeading.length > 0) {
		// Try to position after Add User button first, otherwise after heading
		if ($addUserButton.length > 0) {
			$toolbar.insertAfter($addUserButton);
		} else if ($userPageHeading.length > 0) {
			$toolbar.insertAfter($userPageHeading);
		}

		// Remove positioning class to show toolbar (prevents flash)
		$toolbar.removeClass('leat-debug-positioning');
	}

	// Safety fallback: ensure toolbar is visible after a short delay
	// (in case the positioning logic didn't run for some reason)
	setTimeout(function() {
		$toolbar.removeClass('leat-debug-positioning');
	}, 100);

	// Open panel
	$('.leat-debug-launcher').on('click', function(e) {
		e.stopPropagation();
		$('.leat-debug-toolbar').removeClass('leat-debug-collapsed');
	});

	// Close panel
	$('.leat-debug-close').on('click', function(e) {
		e.stopPropagation();
		$('.leat-debug-toolbar').addClass('leat-debug-collapsed');
	});

	// Prevent panel clicks from closing
	$('.leat-debug-panel').on('click', function(e) {
		e.stopPropagation();
	});

	// Close panel when clicking outside
	$(document).on('click', function(e) {
		if (!$('.leat-debug-toolbar').hasClass('leat-debug-collapsed')) {
			if (!$(e.target).closest('.leat-debug-toolbar').length) {
				$('.leat-debug-toolbar').addClass('leat-debug-collapsed');
			}
		}
	});

	// Close panel when pressing Escape
	$(document).on('keydown', function(e) {
		if (e.key === 'Escape' || e.keyCode === 27) {
			if (!$('.leat-debug-toolbar').hasClass('leat-debug-collapsed')) {
				$('.leat-debug-toolbar').addClass('leat-debug-collapsed');
			}
		}
	});

	// Toggle collapsible sections
	$('.leat-debug-toggle-section').on('click', function(e) {
		e.stopPropagation();
		var content = $(this).next('.leat-debug-section-content');
		content.slideToggle(200);
		$(this).find('.leat-debug-toggle-icon').css('transform',
			content.is(':visible') ? 'rotate(180deg)' : 'rotate(0deg)'
		);
	});

	// Copy to clipboard
	$('.leat-debug-copy').on('click', function(e) {
		e.stopPropagation();
		var button = $(this);
		var text = button.data('copy');

		// Use modern clipboard API if available
		if (navigator.clipboard && navigator.clipboard.writeText) {
			navigator.clipboard.writeText(text).then(function() {
				button.addClass('copied');
				setTimeout(function() {
					button.removeClass('copied');
				}, 2000);
			}).catch(function(err) {
				console.error('Failed to copy:', err);
			});
		} else {
			// Fallback for older browsers
			var textarea = $('<textarea>').val(text).css({
				position: 'fixed',
				opacity: 0
			}).appendTo('body');
			textarea[0].select();
			try {
				document.execCommand('copy');
				button.addClass('copied');
				setTimeout(function() {
					button.removeClass('copied');
				}, 2000);
			} catch (err) {
				console.error('Failed to copy:', err);
			}
			textarea.remove();
		}
	});

	// Handle settings reset actions
	$('.leat-debug-action-button').on('click', function(e) {
		e.preventDefault();
		e.stopPropagation();

		var button = $(this);
		var action = button.data('action');

		var confirmMessage = action === 'reset-all'
			? 'Are you sure you want to reset ALL settings to their defaults? This will:\n\n• Clear the API key and Shop UUID\n• Delete all Earn Rules, Spend Rules, and Promotions (hard delete)\n\nThis action cannot be undone!'
			: 'Are you sure you want to reset all settings except the API key and Shop UUID?\n\nThis will:\n• Reset all other settings to defaults\n• Delete all Earn Rules, Spend Rules, and Promotions (hard delete)\n\nThis action cannot be undone!';

		if (!confirm(confirmMessage)) {
			return;
		}

		button.addClass('leat-debug-action-loading');
		button.text('Resetting...');

		$.ajax({
			url: leatDebugAjaxUrl,
			method: 'POST',
			data: {
				action: 'leat_reset_settings',
				reset_type: action,
				nonce: leat_debug_nonce
			},
			success: function(response) {
				if (response.success) {
					alert('Settings have been reset successfully!');
					window.location.reload();
				} else {
					alert('Error: ' + (response.data || 'Failed to reset settings'));
					button.removeClass('leat-debug-action-loading');
					button.html(button.data('original-html'));
				}
			},
			error: function() {
				alert('Error: Failed to reset settings');
				button.removeClass('leat-debug-action-loading');
				button.html(button.data('original-html'));
			}
		});
	});

	// Store original button HTML
	$('.leat-debug-action-button').each(function() {
		$(this).data('original-html', $(this).html());
	});

	// Retry normal Leat sync for a single order.
	$(document).on('click', '.leat-debug-order-sync', function(e) {
		e.preventDefault();
		e.stopPropagation();

		var button = $(this);
		var orderId = button.data('order-id');
		var $result = button.closest('.leat-debug-actions').find('.leat-debug-order-sync-result');
		var originalText = button.text();

		button.prop('disabled', true);
		button.text('Syncing…');
		$result.text('');

		$.ajax({
			url: leatDebugAjaxUrl,
			method: 'POST',
			data: {
				action: 'leat_retry_order_sync',
				order_id: orderId,
				nonce: leat_debug_nonce
			},
			success: function(response) {
				var data = response && response.data ? response.data : {};

				if (response && response.success) {
					$result.text(data.message || 'Sync complete.');
					window.location.reload();
					return;
				}

				$result.text(data.message || 'Failed to sync order.');
				button.prop('disabled', false);
				button.text(originalText);
			},
			error: function() {
				$result.text('Failed to sync order.');
				button.prop('disabled', false);
				button.text(originalText);
			}
		});
	});
});
