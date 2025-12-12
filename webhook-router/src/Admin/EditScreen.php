<?php
/**
 * Edit Screen
 *
 * @package WebhookRouter
 */

namespace WebhookRouter\Admin;

/**
 * Edit Screen Class
 *
 * Handles webhook create and edit forms
 */
class EditScreen {

	/**
	 * Repository
	 *
	 * @var \WebhookRouter\Database\WebhookRepository
	 */
	private $repository;

	/**
	 * Constructor
	 */
	public function __construct() {
		$this->repository = new \WebhookRouter\Database\WebhookRepository();
	}

	/**
	 * Render edit screen
	 *
	 * @param string $mode       Mode: 'add' or 'edit'
	 * @param int    $webhook_id Webhook ID for edit mode
	 */
	public function render( $mode = 'add', $webhook_id = 0 ) {
		$webhook = null;

		if ( $mode === 'edit' && $webhook_id ) {
			$webhook = $this->repository->get( $webhook_id );
			if ( ! $webhook ) {
				wp_die( esc_html__( 'Webhook not found', 'webhook-router' ) );
			}
		}

		// Default values for new webhook
		$defaults = array(
			'id'                => 0,
			'name'              => '',
			'description'       => '',
			'endpoint'          => '',
			'secret'            => '',
			'status'            => 'active',
			'event_types'       => array(),
			'retry_attempts'    => 3,
			'timeout'           => 30,
			'forward_to_url'    => '',
			'enable_cors_proxy' => 0,
			'headers'           => array(),
			'signature_method'  => 'auto',
			'payload_mapping'   => '',
			'custom_script'     => '',
		);

		$data = $webhook ? array_merge( $defaults, $webhook ) : $defaults;

		include WEBHOOK_ROUTER_PATH . 'src/Admin/views/webhook-edit.php';
	}

	/**
	 * Get signature verification methods
	 *
	 * @return array
	 */
	public function get_signature_methods() {
		$verifier = new \WebhookRouter\API\SignatureVerifier();
		return $verifier->get_supported_methods();
	}

	/**
	 * Get example payload mappings
	 *
	 * @return array
	 */
	public function get_example_mappings() {
		$mapper = new \WebhookRouter\Helpers\PayloadMapper();
		return $mapper->get_example_mappings();
	}
}
