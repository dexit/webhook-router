<?php
/**
 * Settings View
 *
 * @package WebhookRouter
 */

defined( 'ABSPATH' ) || exit;
?>

<div class="wrap webhook-router-wrap">
	<h1><?php esc_html_e( 'Webhook Router Settings', 'webhook-router' ); ?></h1>

	<?php
	if ( isset( $_GET['settings-updated'] ) ) {
		?>
		<div class="notice notice-success is-dismissible">
			<p><?php esc_html_e( 'Settings saved successfully.', 'webhook-router' ); ?></p>
		</div>
		<?php
	}
	?>

	<form method="post" action="options.php">
		<?php
		settings_fields( 'webhook_router_settings' );
		?>

		<!-- General Settings -->
		<div class="postbox" style="margin-top:20px;">
			<div class="postbox-header">
				<h2><?php esc_html_e( 'General Settings', 'webhook-router' ); ?></h2>
			</div>
			<div class="inside">
				<table class="form-table">
					<tr>
						<th scope="row">
							<label for="webhook_router_enable_debug"><?php esc_html_e( 'Debug Mode', 'webhook-router' ); ?></label>
						</th>
						<td>
							<label>
								<input type="checkbox" id="webhook_router_enable_debug" name="webhook_router_enable_debug" value="1" <?php checked( get_option( 'webhook_router_enable_debug' ), 1 ); ?>>
								<?php esc_html_e( 'Enable debug logging', 'webhook-router' ); ?>
							</label>
							<p class="description"><?php esc_html_e( 'Log additional debug information (use for troubleshooting only)', 'webhook-router' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<label for="webhook_router_log_retention_days"><?php esc_html_e( 'Log Retention', 'webhook-router' ); ?></label>
						</th>
						<td>
							<input type="number" id="webhook_router_log_retention_days" name="webhook_router_log_retention_days" value="<?php echo absint( get_option( 'webhook_router_log_retention_days', 30 ) ); ?>" min="1" max="365" class="small-text">
							<span><?php esc_html_e( 'days', 'webhook-router' ); ?></span>
							<p class="description"><?php esc_html_e( 'Automatically delete logs older than this many days', 'webhook-router' ); ?></p>
						</td>
					</tr>
				</table>
			</div>
		</div>

		<!-- Security Settings -->
		<div class="postbox">
			<div class="postbox-header">
				<h2><?php esc_html_e( 'Security Settings', 'webhook-router' ); ?></h2>
			</div>
			<div class="inside">
				<table class="form-table">
					<tr>
						<th scope="row">
							<label for="webhook_router_require_signature"><?php esc_html_e( 'Signature Verification', 'webhook-router' ); ?></label>
						</th>
						<td>
							<label>
								<input type="checkbox" id="webhook_router_require_signature" name="webhook_router_require_signature" value="1" <?php checked( get_option( 'webhook_router_require_signature' ), 1 ); ?>>
								<?php esc_html_e( 'Require valid signature for all webhooks', 'webhook-router' ); ?>
							</label>
							<p class="description"><?php esc_html_e( 'Reject webhooks with invalid or missing signatures', 'webhook-router' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<label for="webhook_router_enable_rate_limiting"><?php esc_html_e( 'Rate Limiting', 'webhook-router' ); ?></label>
						</th>
						<td>
							<label>
								<input type="checkbox" id="webhook_router_enable_rate_limiting" name="webhook_router_enable_rate_limiting" value="1" <?php checked( get_option( 'webhook_router_enable_rate_limiting' ), 1 ); ?>>
								<?php esc_html_e( 'Enable rate limiting', 'webhook-router' ); ?>
							</label>
							<p class="description"><?php esc_html_e( 'Limit the number of requests per endpoint', 'webhook-router' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<label for="webhook_router_rate_limit_requests"><?php esc_html_e( 'Rate Limit', 'webhook-router' ); ?></label>
						</th>
						<td>
							<input type="number" id="webhook_router_rate_limit_requests" name="webhook_router_rate_limit_requests" value="<?php echo absint( get_option( 'webhook_router_rate_limit_requests', 60 ) ); ?>" min="1" max="1000" class="small-text">
							<span><?php esc_html_e( 'requests per minute', 'webhook-router' ); ?></span>
							<p class="description"><?php esc_html_e( 'Maximum number of requests allowed per endpoint per minute', 'webhook-router' ); ?></p>
						</td>
					</tr>
				</table>
			</div>
		</div>

		<!-- Forwarding Settings -->
		<div class="postbox">
			<div class="postbox-header">
				<h2><?php esc_html_e( 'Forwarding Settings', 'webhook-router' ); ?></h2>
			</div>
			<div class="inside">
				<table class="form-table">
					<tr>
						<th scope="row">
							<label for="webhook_router_enable_forwarding"><?php esc_html_e( 'Enable Forwarding', 'webhook-router' ); ?></label>
						</th>
						<td>
							<label>
								<input type="checkbox" id="webhook_router_enable_forwarding" name="webhook_router_enable_forwarding" value="1" <?php checked( get_option( 'webhook_router_enable_forwarding', 1 ), 1 ); ?>>
								<?php esc_html_e( 'Allow webhooks to be forwarded to external URLs', 'webhook-router' ); ?>
							</label>
							<p class="description"><?php esc_html_e( 'Disable this to prevent any external forwarding', 'webhook-router' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<label for="webhook_router_enable_cors_proxy"><?php esc_html_e( 'CORS Proxy', 'webhook-router' ); ?></label>
						</th>
						<td>
							<label>
								<input type="checkbox" id="webhook_router_enable_cors_proxy" name="webhook_router_enable_cors_proxy" value="1" <?php checked( get_option( 'webhook_router_enable_cors_proxy' ), 1 ); ?>>
								<?php esc_html_e( 'Enable CORS proxy support', 'webhook-router' ); ?>
							</label>
							<p class="description"><?php esc_html_e( 'Allow webhooks to use CORS proxy for cross-origin requests', 'webhook-router' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<label for="webhook_router_cors_proxy_url"><?php esc_html_e( 'CORS Proxy URL', 'webhook-router' ); ?></label>
						</th>
						<td>
							<input type="url" id="webhook_router_cors_proxy_url" name="webhook_router_cors_proxy_url" value="<?php echo esc_url( get_option( 'webhook_router_cors_proxy_url', 'https://cors-anywhere.herokuapp.com/' ) ); ?>" class="regular-text">
							<p class="description">
								<?php esc_html_e( 'CORS proxy service URL (e.g., https://cors-anywhere.herokuapp.com/)', 'webhook-router' ); ?>
							</p>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<label for="webhook_router_default_retry_attempts"><?php esc_html_e( 'Default Retry Attempts', 'webhook-router' ); ?></label>
						</th>
						<td>
							<input type="number" id="webhook_router_default_retry_attempts" name="webhook_router_default_retry_attempts" value="<?php echo absint( get_option( 'webhook_router_default_retry_attempts', 3 ) ); ?>" min="0" max="10" class="small-text">
							<p class="description"><?php esc_html_e( 'Default number of retry attempts for new webhooks', 'webhook-router' ); ?></p>
						</td>
					</tr>
				</table>
			</div>
		</div>

		<!-- Notification Settings -->
		<div class="postbox">
			<div class="postbox-header">
				<h2><?php esc_html_e( 'Notification Settings', 'webhook-router' ); ?></h2>
			</div>
			<div class="inside">
				<table class="form-table">
					<tr>
						<th scope="row">
							<label for="webhook_router_admin_email_notifications"><?php esc_html_e( 'Email Notifications', 'webhook-router' ); ?></label>
						</th>
						<td>
							<label>
								<input type="checkbox" id="webhook_router_admin_email_notifications" name="webhook_router_admin_email_notifications" value="1" <?php checked( get_option( 'webhook_router_admin_email_notifications' ), 1 ); ?>>
								<?php esc_html_e( 'Send email notifications for failed webhooks', 'webhook-router' ); ?>
							</label>
							<p class="description">
								<?php
								printf(
									/* translators: %s: admin email */
									esc_html__( 'Send notifications to: %s', 'webhook-router' ),
									'<strong>' . esc_html( get_option( 'admin_email' ) ) . '</strong>'
								);
								?>
							</p>
						</td>
					</tr>
				</table>
			</div>
		</div>

		<!-- System Information -->
		<div class="postbox">
			<div class="postbox-header">
				<h2><?php esc_html_e( 'System Information', 'webhook-router' ); ?></h2>
			</div>
			<div class="inside">
				<?php
				global $wpdb;
				$stats_repo     = new \WebhookRouter\Database\LogRepository();
				$stats          = $stats_repo->get_statistics();
				$webhooks_repo  = new \WebhookRouter\Database\WebhookRepository();
				$webhook_counts = $webhooks_repo->get_count_by_status();
				?>
				<table class="widefat">
					<tbody>
						<tr>
							<th width="250"><?php esc_html_e( 'Plugin Version', 'webhook-router' ); ?></th>
							<td><code><?php echo esc_html( WEBHOOK_ROUTER_VERSION ); ?></code></td>
						</tr>
						<tr>
							<th><?php esc_html_e( 'WordPress Version', 'webhook-router' ); ?></th>
							<td><code><?php echo esc_html( get_bloginfo( 'version' ) ); ?></code></td>
						</tr>
						<tr>
							<th><?php esc_html_e( 'PHP Version', 'webhook-router' ); ?></th>
							<td><code><?php echo esc_html( PHP_VERSION ); ?></code></td>
						</tr>
						<tr>
							<th><?php esc_html_e( 'Total Webhooks', 'webhook-router' ); ?></th>
							<td>
								<?php
								printf(
									'%d (%d active, %d inactive)',
									absint( $webhook_counts['all'] ),
									absint( $webhook_counts['active'] ),
									absint( $webhook_counts['inactive'] )
								);
								?>
							</td>
						</tr>
						<tr>
							<th><?php esc_html_e( 'Total Log Entries', 'webhook-router' ); ?></th>
							<td><?php echo number_format_i18n( $stats['total'] ); ?></td>
						</tr>
						<tr>
							<th><?php esc_html_e( 'Successful Webhooks', 'webhook-router' ); ?></th>
							<td>
								<?php
								$success_count = $stats['by_status']['success'] ?? 0;
								$success_rate  = $stats['total'] > 0 ? ( $success_count / $stats['total'] ) * 100 : 0;
								printf(
									'%s (%.1f%%)',
									number_format_i18n( $success_count ),
									$success_rate
								);
								?>
							</td>
						</tr>
						<tr>
							<th><?php esc_html_e( 'Failed Webhooks', 'webhook-router' ); ?></th>
							<td>
								<?php
								$failed_count = $stats['by_status']['failed'] ?? 0;
								echo number_format_i18n( $failed_count );
								?>
							</td>
						</tr>
						<tr>
							<th><?php esc_html_e( 'Average Processing Time', 'webhook-router' ); ?></th>
							<td><?php echo esc_html( $stats['avg_processing_time'] ?? '0.000' ); ?> seconds</td>
						</tr>
						<tr>
							<th><?php esc_html_e( 'Database Tables', 'webhook-router' ); ?></th>
							<td>
								<?php
								$tables = array(
									$wpdb->prefix . 'webhook_router_webhooks',
									$wpdb->prefix . 'webhook_router_logs',
									$wpdb->prefix . 'webhook_router_queue',
								);
								foreach ( $tables as $table ) {
									$exists = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ) === $table;
									printf(
										'<span style="color:%s;">%s %s</span><br>',
										$exists ? '#46b450' : '#dc3232',
										$exists ? '✓' : '✗',
										esc_html( $table )
									);
								}
								?>
							</td>
						</tr>
					</tbody>
				</table>
			</div>
		</div>

		<?php submit_button( __( 'Save Settings', 'webhook-router' ) ); ?>
	</form>

	<!-- Maintenance Actions -->
	<div class="postbox">
		<div class="postbox-header">
			<h2><?php esc_html_e( 'Maintenance', 'webhook-router' ); ?></h2>
		</div>
		<div class="inside">
			<p class="description"><?php esc_html_e( 'Dangerous actions - use with caution!', 'webhook-router' ); ?></p>
			<p>
				<button type="button" class="button webhook-router-clear-logs" data-confirm="<?php esc_attr_e( 'Are you sure you want to delete all logs? This cannot be undone.', 'webhook-router' ); ?>">
					<?php esc_html_e( 'Clear All Logs', 'webhook-router' ); ?>
				</button>
			</p>
			<p>
				<button type="button" class="button webhook-router-reset-stats" data-confirm="<?php esc_attr_e( 'Are you sure you want to reset all statistics?', 'webhook-router' ); ?>">
					<?php esc_html_e( 'Reset Statistics', 'webhook-router' ); ?>
				</button>
			</p>
		</div>
	</div>
</div>
