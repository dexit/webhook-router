<?php
/**
 * Logs List View
 *
 * @package WebhookRouter
 */

defined( 'ABSPATH' ) || exit;
?>

<div class="wrap webhook-router-wrap">
	<h1 class="wp-heading-inline">
		<?php esc_html_e( 'Webhook Logs', 'webhook-router' ); ?>
	</h1>

	<?php
	// Show webhook filter if specified
	if ( isset( $_GET['webhook'] ) ) {
		$webhook_id = absint( $_GET['webhook'] );
		$repo       = new \WebhookRouter\Database\WebhookRepository();
		$webhook    = $repo->get( $webhook_id );

		if ( $webhook ) {
			printf(
				'<p class="description">%s: <strong>%s</strong> <a href="%s">%s</a></p>',
				esc_html__( 'Filtered by webhook', 'webhook-router' ),
				esc_html( $webhook['name'] ),
				esc_url( admin_url( 'admin.php?page=' . WebhookRouter\Admin\Settings::MENU_SLUG . '-logs' ) ),
				esc_html__( 'Clear filter', 'webhook-router' )
			);
		}
	}

	// Show success/error messages
	if ( isset( $_GET['message'] ) ) {
		$message  = sanitize_text_field( wp_unslash( $_GET['message'] ) );
		$messages = array(
			'deleted' => __( 'Logs deleted successfully.', 'webhook-router' ),
			'retried' => __( 'Failed webhooks queued for retry.', 'webhook-router' ),
		);

		if ( isset( $messages[ $message ] ) ) {
			printf(
				'<div class="notice notice-success is-dismissible"><p>%s</p></div>',
				esc_html( $messages[ $message ] )
			);
		}
	}
	?>

	<hr class="wp-header-end">

	<form method="post">
		<?php
		$list_table->views();
		$list_table->search_box( __( 'Search logs', 'webhook-router' ), 'webhook-logs' );
		$list_table->display();
		?>
	</form>
</div>
