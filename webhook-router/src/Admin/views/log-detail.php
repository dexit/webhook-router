<?php
/**
 * Log Detail View
 *
 * @package WebhookRouter
 *
 * @var array $log Log entry data
 */

defined( 'ABSPATH' ) || exit;
?>

<div class="wrap webhook-router-wrap">
	<h1><?php esc_html_e( 'Webhook Log Details', 'webhook-router' ); ?></h1>

	<a href="<?php echo esc_url( admin_url( 'admin.php?page=' . WebhookRouter\Admin\Settings::MENU_SLUG . '-logs' ) ); ?>" class="button">
		&larr; <?php esc_html_e( 'Back to Logs', 'webhook-router' ); ?>
	</a>

	<div id="poststuff" style="margin-top:20px;">
		<div id="post-body" class="metabox-holder columns-2">
			<div id="post-body-content">
				<!-- Overview -->
				<div class="postbox">
					<div class="postbox-header">
						<h2><?php esc_html_e( 'Log Overview', 'webhook-router' ); ?></h2>
					</div>
					<div class="inside">
						<table class="widefat">
							<tbody>
								<tr>
									<th width="200"><?php esc_html_e( 'Log ID', 'webhook-router' ); ?></th>
									<td><code><?php echo absint( $log['id'] ); ?></code></td>
								</tr>
								<tr>
									<th><?php esc_html_e( 'Webhook', 'webhook-router' ); ?></th>
									<td>
										<?php
										$repo    = new \WebhookRouter\Database\WebhookRepository();
										$webhook = $repo->get( $log['webhook_id'] );
										if ( $webhook ) {
											printf(
												'<a href="%s">%s</a>',
												esc_url( admin_url( 'admin.php?page=' . WebhookRouter\Admin\Settings::MENU_SLUG . '-edit&webhook=' . $webhook['id'] ) ),
												esc_html( $webhook['name'] )
											);
										} else {
											echo esc_html__( 'Unknown', 'webhook-router' );
										}
										?>
									</td>
								</tr>
								<tr>
									<th><?php esc_html_e( 'Event Type', 'webhook-router' ); ?></th>
									<td><code><?php echo esc_html( $log['event_type'] ?? __( 'N/A', 'webhook-router' ) ); ?></code></td>
								</tr>
								<tr>
									<th><?php esc_html_e( 'Status', 'webhook-router' ); ?></th>
									<td>
										<?php
										$status_badges = array(
											'success'    => '<span class="webhook-router-badge webhook-router-badge-success">Success</span>',
											'failed'     => '<span class="webhook-router-badge webhook-router-badge-error">Failed</span>',
											'processing' => '<span class="webhook-router-badge webhook-router-badge-warning">Processing</span>',
										);
										echo $status_badges[ $log['status'] ] ?? esc_html( $log['status'] );
										?>
									</td>
								</tr>
								<tr>
									<th><?php esc_html_e( 'IP Address', 'webhook-router' ); ?></th>
									<td><code><?php echo esc_html( $log['ip_address'] ?? __( 'Unknown', 'webhook-router' ) ); ?></code></td>
								</tr>
								<tr>
									<th><?php esc_html_e( 'Signature Valid', 'webhook-router' ); ?></th>
									<td>
										<?php
										if ( ! empty( $log['signature_valid'] ) ) {
											echo '<span class="dashicons dashicons-shield" style="color:#46b450;"></span> ' . esc_html__( 'Yes', 'webhook-router' );
										} else {
											echo '<span class="dashicons dashicons-shield" style="color:#dc3232;"></span> ' . esc_html__( 'No', 'webhook-router' );
										}
										?>
									</td>
								</tr>
								<tr>
									<th><?php esc_html_e( 'Processing Time', 'webhook-router' ); ?></th>
									<td>
										<?php
										$time  = (float) $log['processing_time'];
										$color = $time < 1 ? '#46b450' : ( $time < 3 ? '#ffb900' : '#dc3232' );
										printf(
											'<span style="color:%s;">%.3f seconds</span>',
											esc_attr( $color ),
											$time
										);
										?>
									</td>
								</tr>
								<tr>
									<th><?php esc_html_e( 'Created At', 'webhook-router' ); ?></th>
									<td>
										<?php
										echo esc_html( $log['created_at'] );
										echo ' <span class="description">(' . esc_html( human_time_diff( strtotime( $log['created_at'] ), current_time( 'timestamp' ) ) ) . ' ago)</span>';
										?>
									</td>
								</tr>
							</tbody>
						</table>
					</div>
				</div>

				<!-- Forwarding Details -->
				<?php if ( ! empty( $log['forwarded_to'] ) ) : ?>
					<div class="postbox">
						<div class="postbox-header">
							<h2><?php esc_html_e( 'Forwarding Details', 'webhook-router' ); ?></h2>
						</div>
						<div class="inside">
							<table class="widefat">
								<tbody>
									<tr>
										<th width="200"><?php esc_html_e( 'Forwarded To', 'webhook-router' ); ?></th>
										<td><a href="<?php echo esc_url( $log['forwarded_to'] ); ?>" target="_blank"><?php echo esc_html( $log['forwarded_to'] ); ?></a></td>
									</tr>
									<tr>
										<th><?php esc_html_e( 'Forwarding Status', 'webhook-router' ); ?></th>
										<td>
											<?php
											$fw_status = $log['forwarding_status'] ?? '';
											if ( $fw_status === 'success' ) {
												echo '<span class="webhook-router-badge webhook-router-badge-success">Success</span>';
											} elseif ( $fw_status === 'failed' ) {
												echo '<span class="webhook-router-badge webhook-router-badge-error">Failed</span>';
											} else {
												echo esc_html( $fw_status );
											}
											?>
										</td>
									</tr>
									<tr>
										<th><?php esc_html_e( 'Forwarding Time', 'webhook-router' ); ?></th>
										<td>
											<?php
											$fw_time = (float) ( $log['forwarding_time'] ?? 0 );
											if ( $fw_time > 0 ) {
												printf( '%.3f seconds', $fw_time );
											} else {
												echo esc_html__( 'N/A', 'webhook-router' );
											}
											?>
										</td>
									</tr>
									<tr>
										<th><?php esc_html_e( 'Forwarding Response', 'webhook-router' ); ?></th>
										<td>
											<?php if ( ! empty( $log['forwarding_response'] ) ) : ?>
												<pre style="background:#f5f5f5;padding:10px;overflow-x:auto;max-height:300px;"><?php echo esc_html( $log['forwarding_response'] ); ?></pre>
											<?php else : ?>
												<span class="description"><?php esc_html_e( 'No response data', 'webhook-router' ); ?></span>
											<?php endif; ?>
										</td>
									</tr>
								</tbody>
							</table>
						</div>
					</div>
				<?php endif; ?>

				<!-- Request Payload -->
				<div class="postbox">
					<div class="postbox-header">
						<h2><?php esc_html_e( 'Request Payload', 'webhook-router' ); ?></h2>
					</div>
					<div class="inside">
						<?php
						$payload = $log['payload'] ?? '';
						if ( ! empty( $payload ) ) :
							$payload_array = is_string( $payload ) ? json_decode( $payload, true ) : $payload;
							if ( json_last_error() === JSON_ERROR_NONE && is_array( $payload_array ) ) {
								$formatted_payload = wp_json_encode( $payload_array, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES );
							} else {
								$formatted_payload = $payload;
							}
							?>
							<pre style="background:#f5f5f5;padding:15px;overflow-x:auto;max-height:500px;"><code><?php echo esc_html( $formatted_payload ); ?></code></pre>
							<button type="button" class="button webhook-router-copy-json" data-content="<?php echo esc_attr( $formatted_payload ); ?>">
								<?php esc_html_e( 'Copy JSON', 'webhook-router' ); ?>
							</button>
						<?php else : ?>
							<p class="description"><?php esc_html_e( 'No payload data', 'webhook-router' ); ?></p>
						<?php endif; ?>
					</div>
				</div>

				<!-- Request Headers -->
				<div class="postbox">
					<div class="postbox-header">
						<h2><?php esc_html_e( 'Request Headers', 'webhook-router' ); ?></h2>
					</div>
					<div class="inside">
						<?php
						$headers = $log['headers'] ?? '';
						if ( ! empty( $headers ) ) :
							$headers_array = is_string( $headers ) ? json_decode( $headers, true ) : $headers;
							if ( json_last_error() === JSON_ERROR_NONE && is_array( $headers_array ) ) :
								?>
								<table class="widefat striped">
									<thead>
										<tr>
											<th><?php esc_html_e( 'Header', 'webhook-router' ); ?></th>
											<th><?php esc_html_e( 'Value', 'webhook-router' ); ?></th>
										</tr>
									</thead>
									<tbody>
										<?php foreach ( $headers_array as $key => $value ) : ?>
											<tr>
												<td><strong><?php echo esc_html( $key ); ?></strong></td>
												<td><code><?php echo esc_html( $value ); ?></code></td>
											</tr>
										<?php endforeach; ?>
									</tbody>
								</table>
							<?php else : ?>
								<pre style="background:#f5f5f5;padding:10px;overflow-x:auto;"><?php echo esc_html( $headers ); ?></pre>
							<?php endif; ?>
						<?php else : ?>
							<p class="description"><?php esc_html_e( 'No header data', 'webhook-router' ); ?></p>
						<?php endif; ?>
					</div>
				</div>

				<!-- Error Details -->
				<?php if ( ! empty( $log['error_message'] ) ) : ?>
					<div class="postbox">
						<div class="postbox-header">
							<h2><?php esc_html_e( 'Error Details', 'webhook-router' ); ?></h2>
						</div>
						<div class="inside">
							<div class="notice notice-error inline">
								<p><strong><?php esc_html_e( 'Error Message:', 'webhook-router' ); ?></strong></p>
								<pre style="white-space:pre-wrap;word-wrap:break-word;"><?php echo esc_html( $log['error_message'] ); ?></pre>
							</div>
						</div>
					</div>
				<?php endif; ?>
			</div>

			<!-- Sidebar -->
			<div id="postbox-container-1" class="postbox-container">
				<div class="postbox">
					<div class="postbox-header">
						<h2><?php esc_html_e( 'Actions', 'webhook-router' ); ?></h2>
					</div>
					<div class="inside">
						<p>
							<a href="<?php echo esc_url( admin_url( 'admin.php?page=' . WebhookRouter\Admin\Settings::MENU_SLUG . '-logs&webhook=' . $log['webhook_id'] ) ); ?>" class="button button-secondary">
								<?php esc_html_e( 'View All Logs for This Webhook', 'webhook-router' ); ?>
							</a>
						</p>
						<?php if ( $log['status'] === 'failed' ) : ?>
							<p>
								<button type="button" class="button button-primary webhook-router-retry-log" data-log-id="<?php echo absint( $log['id'] ); ?>">
									<?php esc_html_e( 'Retry This Webhook', 'webhook-router' ); ?>
								</button>
							</p>
						<?php endif; ?>
						<p>
							<button type="button" class="button webhook-router-delete-log" data-log-id="<?php echo absint( $log['id'] ); ?>">
								<?php esc_html_e( 'Delete Log', 'webhook-router' ); ?>
							</button>
						</p>
					</div>
				</div>
			</div>
		</div>
	</div>
</div>
