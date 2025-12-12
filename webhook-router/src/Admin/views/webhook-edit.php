<?php
/**
 * Webhook Edit View
 *
 * @package WebhookRouter
 *
 * @var array  $data Webhook data
 * @var string $mode 'add' or 'edit'
 */

defined( 'ABSPATH' ) || exit;

$is_new = ( $mode === 'add' );
$title  = $is_new ? __( 'Add New Webhook', 'webhook-router' ) : __( 'Edit Webhook', 'webhook-router' );
?>

<div class="wrap webhook-router-wrap">
	<h1><?php echo esc_html( $title ); ?></h1>

	<?php
	if ( isset( $_GET['error'] ) ) {
		printf(
			'<div class="notice notice-error is-dismissible"><p>%s</p></div>',
			wp_kses_post( wp_unslash( $_GET['error'] ) )
		);
	}
	?>

	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="webhook-router-form">
		<?php wp_nonce_field( 'webhook_router_save_webhook', 'webhook_router_nonce' ); ?>
		<input type="hidden" name="action" value="webhook_router_save_webhook">
		<input type="hidden" name="webhook_id" value="<?php echo absint( $data['id'] ); ?>">

		<div id="poststuff">
			<div id="post-body" class="metabox-holder columns-2">
				<div id="post-body-content">
					<!-- Basic Settings -->
					<div class="postbox">
						<div class="postbox-header">
							<h2><?php esc_html_e( 'Basic Settings', 'webhook-router' ); ?></h2>
						</div>
						<div class="inside">
							<table class="form-table">
								<tr>
									<th scope="row">
										<label for="name"><?php esc_html_e( 'Name', 'webhook-router' ); ?> <span class="required">*</span></label>
									</th>
									<td>
										<input type="text" id="name" name="name" value="<?php echo esc_attr( $data['name'] ); ?>" class="regular-text" required>
										<p class="description"><?php esc_html_e( 'A descriptive name for this webhook', 'webhook-router' ); ?></p>
									</td>
								</tr>
								<tr>
									<th scope="row">
										<label for="description"><?php esc_html_e( 'Description', 'webhook-router' ); ?></label>
									</th>
									<td>
										<textarea id="description" name="description" rows="3" class="large-text"><?php echo esc_textarea( $data['description'] ); ?></textarea>
										<p class="description"><?php esc_html_e( 'Optional description of this webhook', 'webhook-router' ); ?></p>
									</td>
								</tr>
								<tr>
									<th scope="row">
										<label for="endpoint"><?php esc_html_e( 'Endpoint Slug', 'webhook-router' ); ?> <span class="required">*</span></label>
									</th>
									<td>
										<input type="text" id="endpoint" name="endpoint" value="<?php echo esc_attr( $data['endpoint'] ); ?>" class="regular-text" required pattern="[a-z0-9-]+" <?php echo $is_new ? '' : 'readonly'; ?>>
										<p class="description">
											<?php
											esc_html_e( 'URL-safe slug (lowercase letters, numbers, hyphens only)', 'webhook-router' );
											if ( ! $is_new ) {
												echo '<br><strong>' . esc_html__( 'Endpoint cannot be changed after creation', 'webhook-router' ) . '</strong>';
											}
											?>
										</p>
										<?php if ( ! $is_new ) : ?>
											<p class="webhook-router-endpoint-url">
												<strong><?php esc_html_e( 'Full URL:', 'webhook-router' ); ?></strong>
												<code><?php echo esc_html( rest_url( 'webhook-router/v1/receive/' . $data['endpoint'] ) ); ?></code>
												<button type="button" class="button button-small webhook-router-copy" data-url="<?php echo esc_attr( rest_url( 'webhook-router/v1/receive/' . $data['endpoint'] ) ); ?>">
													<?php esc_html_e( 'Copy URL', 'webhook-router' ); ?>
												</button>
											</p>
										<?php endif; ?>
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
										<label for="secret"><?php esc_html_e( 'Secret Key', 'webhook-router' ); ?> <span class="required">*</span></label>
									</th>
									<td>
										<input type="text" id="secret" name="secret" value="<?php echo esc_attr( $data['secret'] ); ?>" class="regular-text" required minlength="16">
										<button type="button" class="button button-secondary webhook-router-generate-secret">
											<?php esc_html_e( 'Generate Secret', 'webhook-router' ); ?>
										</button>
										<p class="description"><?php esc_html_e( 'Secret key for signature verification (minimum 16 characters)', 'webhook-router' ); ?></p>
									</td>
								</tr>
								<tr>
									<th scope="row">
										<label for="signature_method"><?php esc_html_e( 'Signature Method', 'webhook-router' ); ?></label>
									</th>
									<td>
										<select id="signature_method" name="signature_method" class="regular-text">
											<?php
											foreach ( $this->get_signature_methods() as $method => $label ) :
												?>
												<option value="<?php echo esc_attr( $method ); ?>" <?php selected( $data['signature_method'], $method ); ?>>
													<?php echo esc_html( $label ); ?>
												</option>
											<?php endforeach; ?>
										</select>
										<p class="description"><?php esc_html_e( 'Signature verification method (auto-detect recommended)', 'webhook-router' ); ?></p>
									</td>
								</tr>
							</table>
						</div>
					</div>

					<!-- Event Filtering -->
					<div class="postbox">
						<div class="postbox-header">
							<h2><?php esc_html_e( 'Event Filtering', 'webhook-router' ); ?></h2>
						</div>
						<div class="inside">
							<table class="form-table">
								<tr>
									<th scope="row">
										<label for="event_types"><?php esc_html_e( 'Event Types', 'webhook-router' ); ?></label>
									</th>
									<td>
										<input type="text" id="event_types" name="event_types" value="<?php echo esc_attr( implode( ', ', $data['event_types'] ) ); ?>" class="large-text">
										<p class="description"><?php esc_html_e( 'Comma-separated list of event types to process (leave empty for all)', 'webhook-router' ); ?></p>
										<p class="description"><em><?php esc_html_e( 'Examples: user.created, order.paid, issue.opened', 'webhook-router' ); ?></em></p>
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
										<label for="forward_to_url"><?php esc_html_e( 'Forward To URL', 'webhook-router' ); ?></label>
									</th>
									<td>
										<input type="url" id="forward_to_url" name="forward_to_url" value="<?php echo esc_url( $data['forward_to_url'] ); ?>" class="large-text">
										<p class="description"><?php esc_html_e( 'Forward received webhooks to this external URL', 'webhook-router' ); ?></p>
									</td>
								</tr>
								<tr>
									<th scope="row">
										<label for="enable_cors_proxy"><?php esc_html_e( 'CORS Proxy', 'webhook-router' ); ?></label>
									</th>
									<td>
										<label>
											<input type="checkbox" id="enable_cors_proxy" name="enable_cors_proxy" value="1" <?php checked( $data['enable_cors_proxy'], 1 ); ?>>
											<?php esc_html_e( 'Enable CORS proxy for forwarding', 'webhook-router' ); ?>
										</label>
										<p class="description"><?php esc_html_e( 'Use a CORS proxy to bypass cross-origin restrictions', 'webhook-router' ); ?></p>
									</td>
								</tr>
							</table>

							<h3><?php esc_html_e( 'Custom Headers', 'webhook-router' ); ?></h3>
							<table class="widefat striped webhook-router-headers-table">
								<thead>
									<tr>
										<th><?php esc_html_e( 'Header Name', 'webhook-router' ); ?></th>
										<th><?php esc_html_e( 'Header Value', 'webhook-router' ); ?></th>
										<th width="50"><?php esc_html_e( 'Remove', 'webhook-router' ); ?></th>
									</tr>
								</thead>
								<tbody id="webhook-headers-list">
									<?php
									if ( ! empty( $data['headers'] ) ) :
										foreach ( $data['headers'] as $key => $value ) :
											?>
											<tr>
												<td><input type="text" name="header_keys[]" value="<?php echo esc_attr( $key ); ?>" class="regular-text"></td>
												<td><input type="text" name="header_values[]" value="<?php echo esc_attr( $value ); ?>" class="regular-text"></td>
												<td><button type="button" class="button webhook-router-remove-header">×</button></td>
											</tr>
											<?php
										endforeach;
									else :
										?>
										<tr>
											<td><input type="text" name="header_keys[]" value="" class="regular-text" placeholder="Authorization"></td>
											<td><input type="text" name="header_values[]" value="" class="regular-text" placeholder="Bearer token123"></td>
											<td><button type="button" class="button webhook-router-remove-header">×</button></td>
										</tr>
									<?php endif; ?>
								</tbody>
								<tfoot>
									<tr>
										<td colspan="3">
											<button type="button" class="button webhook-router-add-header"><?php esc_html_e( 'Add Header', 'webhook-router' ); ?></button>
										</td>
									</tr>
								</tfoot>
							</table>
						</div>
					</div>

					<!-- Payload Transformation -->
					<div class="postbox">
						<div class="postbox-header">
							<h2><?php esc_html_e( 'Payload Transformation', 'webhook-router' ); ?></h2>
						</div>
						<div class="inside">
							<table class="form-table">
								<tr>
									<th scope="row">
										<label for="payload_mapping"><?php esc_html_e( 'Mapping Rules', 'webhook-router' ); ?></label>
									</th>
									<td>
										<textarea id="payload_mapping" name="payload_mapping" rows="10" class="large-text code"><?php echo esc_textarea( $data['payload_mapping'] ); ?></textarea>
										<p class="description">
											<?php esc_html_e( 'Transform payload before forwarding. Format: target_path => source_path (one per line)', 'webhook-router' ); ?>
										</p>
										<details>
											<summary><?php esc_html_e( 'View Examples', 'webhook-router' ); ?></summary>
											<pre style="background:#f5f5f5;padding:10px;margin-top:10px;overflow-x:auto;">
# GitHub Example
event => action
repository_name => repository.name
repository_url => repository.html_url
sender => sender.login

# Stripe Example
event => type
customer_id => data.object.customer
amount => data.object.amount
currency => data.object.currency</pre>
										</details>
									</td>
								</tr>
								<tr>
									<th scope="row">
										<label for="custom_script"><?php esc_html_e( 'Custom Script', 'webhook-router' ); ?></label>
									</th>
									<td>
										<textarea id="custom_script" name="custom_script" rows="10" class="large-text code"><?php echo esc_textarea( $data['custom_script'] ); ?></textarea>
										<p class="description">
											<?php esc_html_e( 'PHP code to execute when webhook is received (advanced users only)', 'webhook-router' ); ?>
										</p>
										<p class="description">
											<strong><?php esc_html_e( 'Available variables:', 'webhook-router' ); ?></strong>
											<code>$payload</code>, <code>$webhook</code>, <code>$headers</code>
										</p>
									</td>
								</tr>
							</table>
						</div>
					</div>

					<!-- Processing Settings -->
					<div class="postbox">
						<div class="postbox-header">
							<h2><?php esc_html_e( 'Processing Settings', 'webhook-router' ); ?></h2>
						</div>
						<div class="inside">
							<table class="form-table">
								<tr>
									<th scope="row">
										<label for="retry_attempts"><?php esc_html_e( 'Retry Attempts', 'webhook-router' ); ?></label>
									</th>
									<td>
										<input type="number" id="retry_attempts" name="retry_attempts" value="<?php echo absint( $data['retry_attempts'] ); ?>" min="0" max="10" class="small-text">
										<p class="description"><?php esc_html_e( 'Number of retry attempts for failed webhooks (0-10)', 'webhook-router' ); ?></p>
									</td>
								</tr>
								<tr>
									<th scope="row">
										<label for="timeout"><?php esc_html_e( 'Timeout', 'webhook-router' ); ?></label>
									</th>
									<td>
										<input type="number" id="timeout" name="timeout" value="<?php echo absint( $data['timeout'] ); ?>" min="5" max="300" class="small-text">
										<span><?php esc_html_e( 'seconds', 'webhook-router' ); ?></span>
										<p class="description"><?php esc_html_e( 'Request timeout for forwarding (5-300 seconds)', 'webhook-router' ); ?></p>
									</td>
								</tr>
							</table>
						</div>
					</div>
				</div>

				<!-- Sidebar -->
				<div id="postbox-container-1" class="postbox-container">
					<div class="postbox">
						<div class="postbox-header">
							<h2><?php esc_html_e( 'Publish', 'webhook-router' ); ?></h2>
						</div>
						<div class="inside">
							<div class="submitbox">
								<div id="minor-publishing">
									<div class="misc-pub-section">
										<label for="status"><?php esc_html_e( 'Status:', 'webhook-router' ); ?></label>
										<select id="status" name="status">
											<option value="active" <?php selected( $data['status'], 'active' ); ?>><?php esc_html_e( 'Active', 'webhook-router' ); ?></option>
											<option value="inactive" <?php selected( $data['status'], 'inactive' ); ?>><?php esc_html_e( 'Inactive', 'webhook-router' ); ?></option>
										</select>
									</div>
								</div>
								<div id="major-publishing-actions">
									<div id="delete-action">
										<?php if ( ! $is_new ) : ?>
											<a class="submitdelete deletion webhook-router-delete" href="#" data-webhook-id="<?php echo absint( $data['id'] ); ?>">
												<?php esc_html_e( 'Delete', 'webhook-router' ); ?>
											</a>
										<?php endif; ?>
									</div>
									<div id="publishing-action">
										<button type="submit" class="button button-primary button-large">
											<?php echo $is_new ? esc_html__( 'Create Webhook', 'webhook-router' ) : esc_html__( 'Update Webhook', 'webhook-router' ); ?>
										</button>
									</div>
									<div class="clear"></div>
								</div>
							</div>
						</div>
					</div>

					<?php if ( ! $is_new ) : ?>
						<div class="postbox">
							<div class="postbox-header">
								<h2><?php esc_html_e( 'Actions', 'webhook-router' ); ?></h2>
							</div>
							<div class="inside">
								<div class="webhook-router-actions">
									<p>
										<button type="button" class="button button-secondary webhook-router-test" data-webhook-id="<?php echo absint( $data['id'] ); ?>">
											<?php esc_html_e( 'Test Webhook', 'webhook-router' ); ?>
										</button>
									</p>
									<p>
										<a href="<?php echo esc_url( admin_url( 'admin.php?page=' . WebhookRouter\Admin\Settings::MENU_SLUG . '-logs&webhook=' . $data['id'] ) ); ?>" class="button button-secondary">
											<?php esc_html_e( 'View Logs', 'webhook-router' ); ?>
										</a>
									</p>
								</div>
							</div>
						</div>
					<?php endif; ?>
				</div>
			</div>
		</div>
	</form>
</div>
