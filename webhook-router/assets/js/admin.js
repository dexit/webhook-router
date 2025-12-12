/**
 * Webhook Router Admin JavaScript
 */

(function($) {
	'use strict';

	/**
	 * Initialize on document ready
	 */
	$(document).ready(function() {
		WebhookRouter.init();
	});

	/**
	 * Main WebhookRouter Object
	 */
	const WebhookRouter = {
		/**
		 * Initialize all components
		 */
		init: function() {
			this.copyToClipboard();
			this.generateSecret();
			this.testWebhook();
			this.deleteWebhook();
			this.deleteLog();
			this.retryLog();
			this.manageHeaders();
			this.confirmActions();
			this.maintenanceActions();
			this.autoSave();
			this.validateForm();
		},

		/**
		 * Copy URL to clipboard
		 */
		copyToClipboard: function() {
			$(document).on('click', '.webhook-router-copy', function(e) {
				e.preventDefault();

				const $button = $(this);
				const url = $button.data('url');

				// Create temporary input
				const $temp = $('<input>');
				$('body').append($temp);
				$temp.val(url).select();

				try {
					document.execCommand('copy');

					// Visual feedback
					const originalText = $button.text();
					$button.addClass('copied').text('Copied!');

					setTimeout(function() {
						$button.removeClass('copied').text(originalText);
					}, 2000);
				} catch (err) {
					console.error('Failed to copy:', err);
					alert('Failed to copy URL. Please copy manually: ' + url);
				}

				$temp.remove();
			});

			// Copy JSON button
			$(document).on('click', '.webhook-router-copy-json', function(e) {
				e.preventDefault();

				const $button = $(this);
				const content = $button.data('content');

				const $temp = $('<textarea>');
				$('body').append($temp);
				$temp.val(content).select();

				try {
					document.execCommand('copy');
					const originalText = $button.text();
					$button.text('Copied!');
					setTimeout(function() {
						$button.text(originalText);
					}, 2000);
				} catch (err) {
					console.error('Failed to copy:', err);
				}

				$temp.remove();
			});
		},

		/**
		 * Generate secret key
		 */
		generateSecret: function() {
			$(document).on('click', '.webhook-router-generate-secret', function(e) {
				e.preventDefault();

				const $button = $(this);
				const $input = $('#secret');

				$button.prop('disabled', true).text('Generating...');

				$.ajax({
					url: ajaxurl,
					method: 'POST',
					data: {
						action: 'webhook_router_generate_secret',
						nonce: webhookRouterAdmin.nonce
					},
					success: function(response) {
						if (response.success) {
							$input.val(response.data.secret);
							WebhookRouter.showMessage('Secret key generated successfully', 'success');
						} else {
							WebhookRouter.showMessage(response.data.message || 'Failed to generate secret', 'error');
						}
					},
					error: function() {
						WebhookRouter.showMessage('Failed to generate secret key', 'error');
					},
					complete: function() {
						$button.prop('disabled', false).text('Generate Secret');
					}
				});
			});
		},

		/**
		 * Test webhook
		 */
		testWebhook: function() {
			$(document).on('click', '.webhook-router-test', function(e) {
				e.preventDefault();

				const $button = $(this);
				const webhookId = $button.data('webhook-id');

				if (!webhookId) {
					WebhookRouter.showMessage('Invalid webhook ID', 'error');
					return;
				}

				$button.prop('disabled', true).text('Testing...');

				$.ajax({
					url: ajaxurl,
					method: 'POST',
					data: {
						action: 'webhook_router_test_webhook',
						nonce: webhookRouterAdmin.nonce,
						webhook_id: webhookId
					},
					success: function(response) {
						if (response.success) {
							WebhookRouter.showMessage(response.data.message || 'Test webhook sent successfully', 'success');

							if (response.data.result) {
								console.log('Test result:', response.data.result);
							}
						} else {
							WebhookRouter.showMessage(response.data.message || 'Test failed', 'error');
						}
					},
					error: function(xhr) {
						WebhookRouter.showMessage('Failed to send test webhook', 'error');
						console.error('Test error:', xhr);
					},
					complete: function() {
						$button.prop('disabled', false).text('Test Webhook');
					}
				});
			});
		},

		/**
		 * Delete webhook
		 */
		deleteWebhook: function() {
			$(document).on('click', '.webhook-router-delete', function(e) {
				e.preventDefault();

				if (!confirm('Are you sure you want to delete this webhook? This cannot be undone.')) {
					return;
				}

				const $button = $(this);
				const webhookId = $button.data('webhook-id');

				if (!webhookId) {
					return;
				}

				$button.addClass('webhook-router-loading');

				$.ajax({
					url: ajaxurl,
					method: 'POST',
					data: {
						action: 'webhook_router_delete_webhook',
						nonce: webhookRouterAdmin.nonce,
						webhook_id: webhookId
					},
					success: function(response) {
						if (response.success) {
							WebhookRouter.showMessage(response.data.message || 'Webhook deleted successfully', 'success');

							// Redirect to list page
							setTimeout(function() {
								window.location.href = webhookRouterAdmin.listUrl;
							}, 1000);
						} else {
							WebhookRouter.showMessage(response.data.message || 'Failed to delete webhook', 'error');
							$button.removeClass('webhook-router-loading');
						}
					},
					error: function() {
						WebhookRouter.showMessage('Failed to delete webhook', 'error');
						$button.removeClass('webhook-router-loading');
					}
				});
			});
		},

		/**
		 * Delete log
		 */
		deleteLog: function() {
			$(document).on('click', '.webhook-router-delete-log', function(e) {
				e.preventDefault();

				if (!confirm('Are you sure you want to delete this log entry?')) {
					return;
				}

				const $button = $(this);
				const logId = $button.data('log-id');

				$button.prop('disabled', true).text('Deleting...');

				$.ajax({
					url: ajaxurl,
					method: 'POST',
					data: {
						action: 'webhook_router_delete_log',
						nonce: webhookRouterAdmin.nonce,
						log_id: logId
					},
					success: function(response) {
						if (response.success) {
							WebhookRouter.showMessage('Log deleted successfully', 'success');
							setTimeout(function() {
								window.location.href = webhookRouterAdmin.logsUrl;
							}, 1000);
						} else {
							WebhookRouter.showMessage(response.data.message || 'Failed to delete log', 'error');
						}
					},
					error: function() {
						WebhookRouter.showMessage('Failed to delete log', 'error');
					},
					complete: function() {
						$button.prop('disabled', false).text('Delete Log');
					}
				});
			});
		},

		/**
		 * Retry failed log
		 */
		retryLog: function() {
			$(document).on('click', '.webhook-router-retry-log', function(e) {
				e.preventDefault();

				const $button = $(this);
				const logId = $button.data('log-id');

				$button.prop('disabled', true).text('Retrying...');

				$.ajax({
					url: ajaxurl,
					method: 'POST',
					data: {
						action: 'webhook_router_retry_log',
						nonce: webhookRouterAdmin.nonce,
						log_id: logId
					},
					success: function(response) {
						if (response.success) {
							WebhookRouter.showMessage('Webhook queued for retry', 'success');
							setTimeout(function() {
								location.reload();
							}, 1500);
						} else {
							WebhookRouter.showMessage(response.data.message || 'Failed to retry webhook', 'error');
						}
					},
					error: function() {
						WebhookRouter.showMessage('Failed to queue webhook for retry', 'error');
					},
					complete: function() {
						$button.prop('disabled', false).text('Retry Webhook');
					}
				});
			});
		},

		/**
		 * Manage custom headers
		 */
		manageHeaders: function() {
			// Add header row
			$(document).on('click', '.webhook-router-add-header', function(e) {
				e.preventDefault();

				const $table = $('#webhook-headers-list');
				const $row = $('<tr></tr>');

				$row.html(
					'<td><input type="text" name="header_keys[]" value="" class="regular-text" placeholder="Header-Name"></td>' +
					'<td><input type="text" name="header_values[]" value="" class="regular-text" placeholder="Header Value"></td>' +
					'<td><button type="button" class="button webhook-router-remove-header">×</button></td>'
				);

				$table.append($row);
				$row.find('input:first').focus();
			});

			// Remove header row
			$(document).on('click', '.webhook-router-remove-header', function(e) {
				e.preventDefault();

				const $table = $('#webhook-headers-list');
				const $row = $(this).closest('tr');

				// Keep at least one row
				if ($table.find('tr').length > 1) {
					$row.remove();
				} else {
					// Clear the last row instead of removing
					$row.find('input').val('');
				}
			});
		},

		/**
		 * Confirm dangerous actions
		 */
		confirmActions: function() {
			$(document).on('click', '[data-confirm]', function(e) {
				const message = $(this).data('confirm');
				if (!confirm(message)) {
					e.preventDefault();
					return false;
				}
			});
		},

		/**
		 * Maintenance actions
		 */
		maintenanceActions: function() {
			// Clear all logs
			$(document).on('click', '.webhook-router-clear-logs', function(e) {
				e.preventDefault();

				if (!confirm($(this).data('confirm'))) {
					return;
				}

				const $button = $(this);
				$button.prop('disabled', true).text('Clearing...');

				$.ajax({
					url: ajaxurl,
					method: 'POST',
					data: {
						action: 'webhook_router_clear_logs',
						nonce: webhookRouterAdmin.nonce
					},
					success: function(response) {
						if (response.success) {
							WebhookRouter.showMessage('All logs cleared successfully', 'success');
							setTimeout(function() {
								location.reload();
							}, 1500);
						} else {
							WebhookRouter.showMessage(response.data.message || 'Failed to clear logs', 'error');
						}
					},
					error: function() {
						WebhookRouter.showMessage('Failed to clear logs', 'error');
					},
					complete: function() {
						$button.prop('disabled', false).text('Clear All Logs');
					}
				});
			});

			// Reset statistics
			$(document).on('click', '.webhook-router-reset-stats', function(e) {
				e.preventDefault();

				if (!confirm($(this).data('confirm'))) {
					return;
				}

				const $button = $(this);
				$button.prop('disabled', true).text('Resetting...');

				$.ajax({
					url: ajaxurl,
					method: 'POST',
					data: {
						action: 'webhook_router_reset_stats',
						nonce: webhookRouterAdmin.nonce
					},
					success: function(response) {
						if (response.success) {
							WebhookRouter.showMessage('Statistics reset successfully', 'success');
							setTimeout(function() {
								location.reload();
							}, 1500);
						} else {
							WebhookRouter.showMessage(response.data.message || 'Failed to reset statistics', 'error');
						}
					},
					error: function() {
						WebhookRouter.showMessage('Failed to reset statistics', 'error');
					},
					complete: function() {
						$button.prop('disabled', false).text('Reset Statistics');
					}
				});
			});
		},

		/**
		 * Auto-save functionality
		 */
		autoSave: function() {
			let saveTimeout;

			$('.webhook-router-form input, .webhook-router-form textarea, .webhook-router-form select').on('change input', function() {
				clearTimeout(saveTimeout);

				// Show save indicator
				if (!$('.webhook-router-autosave-indicator').length) {
					$('.webhook-router-form').prepend('<div class="webhook-router-autosave-indicator">Changes pending...</div>');
				}
			});
		},

		/**
		 * Validate form before submission
		 */
		validateForm: function() {
			$('.webhook-router-form').on('submit', function(e) {
				const $form = $(this);
				let hasErrors = false;
				let errorMessages = [];

				// Validate name
				const name = $('#name').val().trim();
				if (!name) {
					errorMessages.push('Name is required');
					hasErrors = true;
				}

				// Validate endpoint
				const endpoint = $('#endpoint').val().trim();
				if (!endpoint) {
					errorMessages.push('Endpoint slug is required');
					hasErrors = true;
				} else if (!/^[a-z0-9-]+$/.test(endpoint)) {
					errorMessages.push('Endpoint slug can only contain lowercase letters, numbers, and hyphens');
					hasErrors = true;
				}

				// Validate secret
				const secret = $('#secret').val().trim();
				if (!secret) {
					errorMessages.push('Secret key is required');
					hasErrors = true;
				} else if (secret.length < 16) {
					errorMessages.push('Secret key must be at least 16 characters');
					hasErrors = true;
				}

				// Validate forward URL if provided
				const forwardUrl = $('#forward_to_url').val().trim();
				if (forwardUrl && !WebhookRouter.isValidUrl(forwardUrl)) {
					errorMessages.push('Forward URL must be a valid URL');
					hasErrors = true;
				}

				// Validate retry attempts
				const retryAttempts = parseInt($('#retry_attempts').val());
				if (isNaN(retryAttempts) || retryAttempts < 0 || retryAttempts > 10) {
					errorMessages.push('Retry attempts must be between 0 and 10');
					hasErrors = true;
				}

				// Validate timeout
				const timeout = parseInt($('#timeout').val());
				if (isNaN(timeout) || timeout < 5 || timeout > 300) {
					errorMessages.push('Timeout must be between 5 and 300 seconds');
					hasErrors = true;
				}

				if (hasErrors) {
					e.preventDefault();
					WebhookRouter.showMessage(errorMessages.join('<br>'), 'error');

					// Scroll to top to show error
					$('html, body').animate({
						scrollTop: 0
					}, 500);

					return false;
				}
			});
		},

		/**
		 * Validate URL
		 */
		isValidUrl: function(string) {
			try {
				const url = new URL(string);
				return url.protocol === 'http:' || url.protocol === 'https:';
			} catch (_) {
				return false;
			}
		},

		/**
		 * Show message to user
		 */
		showMessage: function(message, type) {
			type = type || 'success';

			// Remove existing messages
			$('.webhook-router-message').remove();

			const $message = $('<div></div>')
				.addClass('webhook-router-message')
				.addClass('webhook-router-message-' + type)
				.html('<p>' + message + '</p>');

			$('.webhook-router-wrap h1').after($message);

			// Scroll to message
			$('html, body').animate({
				scrollTop: $message.offset().top - 50
			}, 300);

			// Auto-remove after 5 seconds
			setTimeout(function() {
				$message.fadeOut(function() {
					$(this).remove();
				});
			}, 5000);
		}
	};

})(jQuery);
