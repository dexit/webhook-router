<?php
/**
 * Webhook Edit View - React Application Container
 *
 * This view provides the mounting point for the React-based advanced editor.
 * The React application handles all the advanced UI features including:
 * - Monaco code editor with PHP/WP autocomplete
 * - JsonPath template variable picker
 * - Advanced data selection with lookups
 * - Real-time payload preview
 *
 * @package WebhookRouter
 *
 * @var array  $data Webhook data
 * @var string $mode 'add' or 'edit'
 */

defined( 'ABSPATH' ) || exit;

$is_new = ( $mode === 'add' );
$title  = $is_new ? __( 'Add New Webhook', 'webhook-router' ) : __( 'Edit Webhook', 'webhook-router' );

// Check if React assets are available
$assets_available = file_exists( WEBHOOK_ROUTER_PATH . 'assets/dist/admin.js' );
?>

<div class="wrap webhook-router-wrap webhook-router-react-app">
	<?php if ( ! $assets_available ) : ?>
		<div class="notice notice-warning">
			<p>
				<strong><?php esc_html_e( 'Advanced Editor Not Available', 'webhook-router' ); ?></strong><br>
				<?php esc_html_e( 'The advanced React-based editor has not been built yet. Run `npm run build` in the plugin directory to enable it.', 'webhook-router' ); ?>
			</p>
		</div>
		<?php
		// Fall back to the classic editor
		include __DIR__ . '/webhook-edit.php';
		return;
		?>
	<?php endif; ?>

	<?php if ( isset( $_GET['error'] ) ) : ?>
		<div class="notice notice-error is-dismissible">
			<p><?php echo wp_kses_post( wp_unslash( $_GET['error'] ) ); ?></p>
		</div>
	<?php endif; ?>

	<?php if ( isset( $_GET['success'] ) ) : ?>
		<div class="notice notice-success is-dismissible">
			<p><?php echo wp_kses_post( wp_unslash( $_GET['success'] ) ); ?></p>
		</div>
	<?php endif; ?>

	<!-- React Application Mount Point -->
	<div id="webhook-router-admin-root" class="webhook-router-admin-container">
		<div class="webhook-router-loading">
			<div class="loading-spinner">
				<span class="spinner is-active"></span>
				<span class="loading-text"><?php esc_html_e( 'Loading advanced editor...', 'webhook-router' ); ?></span>
			</div>
		</div>
	</div>

	<!-- Fallback for JavaScript disabled -->
	<noscript>
		<div class="notice notice-error">
			<p><?php esc_html_e( 'JavaScript is required to use the advanced webhook editor. Please enable JavaScript in your browser.', 'webhook-router' ); ?></p>
		</div>
		<?php include __DIR__ . '/webhook-edit.php'; ?>
	</noscript>
</div>

<style>
.webhook-router-admin-container {
	margin-top: 20px;
	min-height: 600px;
}

.webhook-router-loading {
	display: flex;
	align-items: center;
	justify-content: center;
	min-height: 400px;
	background: #fff;
	border: 1px solid #c3c4c7;
	border-radius: 4px;
}

.webhook-router-loading .loading-spinner {
	display: flex;
	flex-direction: column;
	align-items: center;
	gap: 10px;
}

.webhook-router-loading .spinner {
	float: none;
	margin: 0;
}

.webhook-router-loading .loading-text {
	color: #50575e;
	font-size: 14px;
}

/* Hide WordPress notices inside the React app */
.webhook-router-react-app .notice {
	margin: 15px 0;
}

/* Ensure proper z-index for Monaco editor dropdowns */
.monaco-editor .suggest-widget,
.monaco-editor .parameter-hints-widget,
.monaco-editor .hover-contents {
	z-index: 100000 !important;
}
</style>
