<?php
/**
 * Webhooks List View
 *
 * @package WebhookRouter
 */

defined( 'ABSPATH' ) || exit;
?>

<div class="wrap webhook-router-wrap">
	<h1 class="wp-heading-inline">
		<?php esc_html_e( 'Webhooks', 'webhook-router' ); ?>
	</h1>
	<a href="<?php echo esc_url( admin_url( 'admin.php?page=' . WebhookRouter\Admin\Settings::MENU_SLUG . '-add' ) ); ?>" class="page-title-action">
		<?php esc_html_e( 'Add New', 'webhook-router' ); ?>
	</a>

	<?php
	// Show success/error messages
	if ( isset( $_GET['message'] ) ) {
		$message  = sanitize_text_field( wp_unslash( $_GET['message'] ) );
		$messages = array(
			'created' => __( 'Webhook created successfully.', 'webhook-router' ),
			'updated' => __( 'Webhook updated successfully.', 'webhook-router' ),
			'deleted' => __( 'Webhook deleted successfully.', 'webhook-router' ),
		);

		if ( isset( $messages[ $message ] ) ) {
			printf(
				'<div class="notice notice-success is-dismissible"><p>%s</p></div>',
				esc_html( $messages[ $message ] )
			);
		}
	}

	if ( isset( $_GET['error'] ) ) {
		printf(
			'<div class="notice notice-error is-dismissible"><p>%s</p></div>',
			esc_html( sanitize_text_field( wp_unslash( $_GET['error'] ) ) )
		);
	}
	?>

	<hr class="wp-header-end">

	<form method="post">
		<?php
		$list_table->display();
		?>
	</form>
</div>
