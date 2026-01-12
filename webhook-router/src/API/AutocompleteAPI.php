<?php
/**
 * Autocomplete REST API
 *
 * Provides autocomplete suggestions for PHP functions, WordPress functions,
 * JsonPath variables, and template validation.
 *
 * @package WebhookRouter
 */

namespace WebhookRouter\API;

use WebhookRouter\Helpers\TemplateEngine;
use WP_REST_Server;
use WP_REST_Request;
use WP_REST_Response;
use WP_Error;

class AutocompleteAPI {

	/**
	 * @var TemplateEngine
	 */
	private TemplateEngine $templateEngine;

	/**
	 * REST namespace
	 */
	private const NAMESPACE = 'webhook-router/v1';

	/**
	 * PHP built-in functions for autocomplete
	 */
	private const PHP_FUNCTIONS = array(
		'array_map'    => array(
			'sig'  => 'array_map(?callable $callback, array $array): array',
			'desc' => 'Applies callback to array elements',
			'cat'  => 'array',
		),
		'array_filter' => array(
			'sig'  => 'array_filter(array $array, ?callable $callback = null): array',
			'desc' => 'Filters array elements',
			'cat'  => 'array',
		),
		'array_merge'  => array(
			'sig'  => 'array_merge(array ...$arrays): array',
			'desc' => 'Merge arrays',
			'cat'  => 'array',
		),
		'array_keys'   => array(
			'sig'  => 'array_keys(array $array): array',
			'desc' => 'Return array keys',
			'cat'  => 'array',
		),
		'array_values' => array(
			'sig'  => 'array_values(array $array): array',
			'desc' => 'Return array values',
			'cat'  => 'array',
		),
		'in_array'     => array(
			'sig'  => 'in_array(mixed $needle, array $haystack, bool $strict = false): bool',
			'desc' => 'Check if value exists in array',
			'cat'  => 'array',
		),
		'json_encode'  => array(
			'sig'  => 'json_encode(mixed $value, int $flags = 0): string|false',
			'desc' => 'Encode value as JSON',
			'cat'  => 'json',
		),
		'json_decode'  => array(
			'sig'  => 'json_decode(string $json, ?bool $associative = null): mixed',
			'desc' => 'Decode JSON string',
			'cat'  => 'json',
		),
		'str_replace'  => array(
			'sig'  => 'str_replace(string $search, string $replace, string $subject): string',
			'desc' => 'Replace occurrences',
			'cat'  => 'string',
		),
		'substr'       => array(
			'sig'  => 'substr(string $string, int $offset, ?int $length = null): string',
			'desc' => 'Return part of string',
			'cat'  => 'string',
		),
		'explode'      => array(
			'sig'  => 'explode(string $separator, string $string): array',
			'desc' => 'Split string by separator',
			'cat'  => 'string',
		),
		'implode'      => array(
			'sig'  => 'implode(string $separator, array $array): string',
			'desc' => 'Join array elements',
			'cat'  => 'string',
		),
		'trim'         => array(
			'sig'  => 'trim(string $string): string',
			'desc' => 'Strip whitespace',
			'cat'  => 'string',
		),
		'strtolower'   => array(
			'sig'  => 'strtolower(string $string): string',
			'desc' => 'Make string lowercase',
			'cat'  => 'string',
		),
		'strtoupper'   => array(
			'sig'  => 'strtoupper(string $string): string',
			'desc' => 'Make string uppercase',
			'cat'  => 'string',
		),
		'sprintf'      => array(
			'sig'  => 'sprintf(string $format, mixed ...$values): string',
			'desc' => 'Format string',
			'cat'  => 'string',
		),
		'date'         => array(
			'sig'  => 'date(string $format, ?int $timestamp = null): string',
			'desc' => 'Format date/time',
			'cat'  => 'date',
		),
		'strtotime'    => array(
			'sig'  => 'strtotime(string $datetime): int|false',
			'desc' => 'Parse date string to timestamp',
			'cat'  => 'date',
		),
		'time'         => array(
			'sig'  => 'time(): int',
			'desc' => 'Current Unix timestamp',
			'cat'  => 'date',
		),
		'isset'        => array(
			'sig'  => 'isset(mixed $var): bool',
			'desc' => 'Check if variable is set',
			'cat'  => 'type',
		),
		'empty'        => array(
			'sig'  => 'empty(mixed $var): bool',
			'desc' => 'Check if variable is empty',
			'cat'  => 'type',
		),
		'is_array'     => array(
			'sig'  => 'is_array(mixed $value): bool',
			'desc' => 'Check if value is array',
			'cat'  => 'type',
		),
		'intval'       => array(
			'sig'  => 'intval(mixed $value): int',
			'desc' => 'Get integer value',
			'cat'  => 'type',
		),
		'floatval'     => array(
			'sig'  => 'floatval(mixed $value): float',
			'desc' => 'Get float value',
			'cat'  => 'type',
		),
		'preg_match'   => array(
			'sig'  => 'preg_match(string $pattern, string $subject, array &$matches = null): int|false',
			'desc' => 'Regex match',
			'cat'  => 'regex',
		),
		'preg_replace' => array(
			'sig'  => 'preg_replace(string $pattern, string $replacement, string $subject): string|null',
			'desc' => 'Regex replace',
			'cat'  => 'regex',
		),
	);

	/**
	 * WordPress functions for autocomplete
	 */
	private const WP_FUNCTIONS = array(
		'wp_insert_post'          => array(
			'sig'  => 'wp_insert_post(array $postarr, bool $wp_error = false): int|WP_Error',
			'desc' => 'Insert or update a post',
			'cat'  => 'post',
		),
		'get_post'                => array(
			'sig'  => 'get_post(int|WP_Post $post = null): WP_Post|null',
			'desc' => 'Get post data',
			'cat'  => 'post',
		),
		'wp_update_post'          => array(
			'sig'  => 'wp_update_post(array $postarr): int|WP_Error',
			'desc' => 'Update a post',
			'cat'  => 'post',
		),
		'get_posts'               => array(
			'sig'  => 'get_posts(array $args = null): WP_Post[]',
			'desc' => 'Get array of posts',
			'cat'  => 'post',
		),
		'get_post_meta'           => array(
			'sig'  => 'get_post_meta(int $post_id, string $key = "", bool $single = false): mixed',
			'desc' => 'Get post meta',
			'cat'  => 'meta',
		),
		'update_post_meta'        => array(
			'sig'  => 'update_post_meta(int $post_id, string $meta_key, mixed $meta_value): int|bool',
			'desc' => 'Update post meta',
			'cat'  => 'meta',
		),
		'add_post_meta'           => array(
			'sig'  => 'add_post_meta(int $post_id, string $meta_key, mixed $meta_value, bool $unique = false): int|false',
			'desc' => 'Add post meta',
			'cat'  => 'meta',
		),
		'get_user_by'             => array(
			'sig'  => 'get_user_by(string $field, int|string $value): WP_User|false',
			'desc' => 'Get user by field',
			'cat'  => 'user',
		),
		'wp_create_user'          => array(
			'sig'  => 'wp_create_user(string $username, string $password, string $email = ""): int|WP_Error',
			'desc' => 'Create a user',
			'cat'  => 'user',
		),
		'get_current_user_id'     => array(
			'sig'  => 'get_current_user_id(): int',
			'desc' => 'Get current user ID',
			'cat'  => 'user',
		),
		'get_option'              => array(
			'sig'  => 'get_option(string $option, mixed $default = false): mixed',
			'desc' => 'Get option value',
			'cat'  => 'option',
		),
		'update_option'           => array(
			'sig'  => 'update_option(string $option, mixed $value): bool',
			'desc' => 'Update option value',
			'cat'  => 'option',
		),
		'add_action'              => array(
			'sig'  => 'add_action(string $hook, callable $callback, int $priority = 10, int $args = 1): true',
			'desc' => 'Add action hook',
			'cat'  => 'hook',
		),
		'add_filter'              => array(
			'sig'  => 'add_filter(string $hook, callable $callback, int $priority = 10, int $args = 1): true',
			'desc' => 'Add filter hook',
			'cat'  => 'hook',
		),
		'do_action'               => array(
			'sig'  => 'do_action(string $hook_name, mixed ...$arg): void',
			'desc' => 'Execute action hook',
			'cat'  => 'hook',
		),
		'apply_filters'           => array(
			'sig'  => 'apply_filters(string $hook_name, mixed $value, mixed ...$args): mixed',
			'desc' => 'Apply filter hook',
			'cat'  => 'hook',
		),
		'wp_remote_get'           => array(
			'sig'  => 'wp_remote_get(string $url, array $args = []): array|WP_Error',
			'desc' => 'HTTP GET request',
			'cat'  => 'http',
		),
		'wp_remote_post'          => array(
			'sig'  => 'wp_remote_post(string $url, array $args = []): array|WP_Error',
			'desc' => 'HTTP POST request',
			'cat'  => 'http',
		),
		'wp_remote_retrieve_body' => array(
			'sig'  => 'wp_remote_retrieve_body(array $response): string',
			'desc' => 'Get response body',
			'cat'  => 'http',
		),
		'sanitize_text_field'     => array(
			'sig'  => 'sanitize_text_field(string $str): string',
			'desc' => 'Sanitize text input',
			'cat'  => 'sanitize',
		),
		'sanitize_email'          => array(
			'sig'  => 'sanitize_email(string $email): string',
			'desc' => 'Sanitize email',
			'cat'  => 'sanitize',
		),
		'wp_kses_post'            => array(
			'sig'  => 'wp_kses_post(string $data): string',
			'desc' => 'Sanitize post content',
			'cat'  => 'sanitize',
		),
		'esc_html'                => array(
			'sig'  => 'esc_html(string $text): string',
			'desc' => 'Escape HTML entities',
			'cat'  => 'escape',
		),
		'esc_attr'                => array(
			'sig'  => 'esc_attr(string $text): string',
			'desc' => 'Escape for HTML attribute',
			'cat'  => 'escape',
		),
	);

	/**
	 * Constructor
	 */
	public function __construct() {
		$this->templateEngine = new TemplateEngine();
	}

	/**
	 * Register REST routes
	 */
	public function register_routes(): void {
		// Autocomplete suggestions
		register_rest_route(
			self::NAMESPACE,
			'/autocomplete',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_autocomplete' ),
				'permission_callback' => array( $this, 'check_admin_permission' ),
				'args'                => array(
					'type'  => array(
						'required' => true,
						'type'     => 'string',
						'enum'     => array( 'php', 'wp', 'jsonpath', 'all' ),
					),
					'query' => array(
						'required' => false,
						'type'     => 'string',
						'default'  => '',
					),
				),
			)
		);

		// PHP functions list
		register_rest_route(
			self::NAMESPACE,
			'/php-functions',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_php_functions' ),
				'permission_callback' => array( $this, 'check_admin_permission' ),
			)
		);

		// WordPress functions list
		register_rest_route(
			self::NAMESPACE,
			'/wp-functions',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_wp_functions' ),
				'permission_callback' => array( $this, 'check_admin_permission' ),
			)
		);

		// Template evaluation
		register_rest_route(
			self::NAMESPACE,
			'/evaluate-template',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'evaluate_template' ),
				'permission_callback' => array( $this, 'check_admin_permission' ),
				'args'                => array(
					'template' => array(
						'required' => true,
						'type'     => 'string',
					),
					'context'  => array(
						'required' => false,
						'type'     => 'object',
						'default'  => array(),
					),
				),
			)
		);

		// Validate PHP code
		register_rest_route(
			self::NAMESPACE,
			'/validate-php',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'validate_php' ),
				'permission_callback' => array( $this, 'check_admin_permission' ),
				'args'                => array(
					'code' => array(
						'required' => true,
						'type'     => 'string',
					),
				),
			)
		);

		// Extract variables from payload
		register_rest_route(
			self::NAMESPACE,
			'/extract-variables',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'extract_variables' ),
				'permission_callback' => array( $this, 'check_admin_permission' ),
				'args'                => array(
					'payload' => array(
						'required' => true,
						'type'     => 'object',
					),
				),
			)
		);

		// Examples endpoint
		register_rest_route(
			self::NAMESPACE,
			'/examples',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_examples' ),
				'permission_callback' => array( $this, 'check_admin_permission' ),
			)
		);

		// Apply example
		register_rest_route(
			self::NAMESPACE,
			'/examples/(?P<id>[a-z_]+)/apply',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'apply_example' ),
				'permission_callback' => array( $this, 'check_admin_permission' ),
				'args'                => array(
					'id' => array(
						'required' => true,
						'type'     => 'string',
					),
				),
			)
		);
	}

	/**
	 * Check admin permission
	 */
	public function check_admin_permission(): bool {
		return current_user_can( 'manage_options' );
	}

	/**
	 * Get autocomplete suggestions
	 */
	public function get_autocomplete( WP_REST_Request $request ): WP_REST_Response {
		$type  = $request->get_param( 'type' );
		$query = strtolower( $request->get_param( 'query' ) );

		$suggestions = array();

		if ( $type === 'php' || $type === 'all' ) {
			foreach ( self::PHP_FUNCTIONS as $name => $info ) {
				if ( empty( $query ) || strpos( $name, $query ) !== false ) {
					$suggestions[] = array(
						'label'       => $name . '()',
						'value'       => $name,
						'description' => $info['desc'],
						'signature'   => $info['sig'],
						'category'    => $info['cat'],
						'type'        => 'php',
					);
				}
			}
		}

		if ( $type === 'wp' || $type === 'all' ) {
			foreach ( self::WP_FUNCTIONS as $name => $info ) {
				if ( empty( $query ) || strpos( $name, $query ) !== false ) {
					$suggestions[] = array(
						'label'       => $name . '()',
						'value'       => $name,
						'description' => $info['desc'],
						'signature'   => $info['sig'],
						'category'    => 'wp_' . $info['cat'],
						'type'        => 'wp',
					);
				}
			}
		}

		// Sort by relevance
		usort(
			$suggestions,
			function ( $a, $b ) use ( $query ) {
				$aStarts = strpos( strtolower( $a['value'] ), $query ) === 0;
				$bStarts = strpos( strtolower( $b['value'] ), $query ) === 0;
				if ( $aStarts && ! $bStarts ) {
					return -1;
				}
				if ( ! $aStarts && $bStarts ) {
					return 1;
				}
				return strcmp( $a['value'], $b['value'] );
			}
		);

		return new WP_REST_Response(
			array(
				'success' => true,
				'data'    => array_slice( $suggestions, 0, 50 ),
			)
		);
	}

	/**
	 * Get PHP functions list
	 */
	public function get_php_functions(): WP_REST_Response {
		$functions = array();
		foreach ( self::PHP_FUNCTIONS as $name => $info ) {
			$functions[] = array(
				'name'        => $name,
				'signature'   => $info['sig'],
				'description' => $info['desc'],
				'category'    => $info['cat'],
			);
		}

		return new WP_REST_Response(
			array(
				'success' => true,
				'data'    => $functions,
			)
		);
	}

	/**
	 * Get WordPress functions list
	 */
	public function get_wp_functions(): WP_REST_Response {
		$functions = array();
		foreach ( self::WP_FUNCTIONS as $name => $info ) {
			$functions[] = array(
				'name'        => $name,
				'signature'   => $info['sig'],
				'description' => $info['desc'],
				'category'    => $info['cat'],
			);
		}

		return new WP_REST_Response(
			array(
				'success' => true,
				'data'    => $functions,
			)
		);
	}

	/**
	 * Evaluate template
	 */
	public function evaluate_template( WP_REST_Request $request ): WP_REST_Response {
		$template = $request->get_param( 'template' );
		$context  = $request->get_param( 'context' ) ?: array();

		// Validate template first
		$validation = $this->templateEngine->validate( $template );
		if ( ! $validation['valid'] ) {
			return new WP_REST_Response(
				array(
					'success' => false,
					'data'    => array(
						'result' => '',
						'errors' => $validation['errors'],
					),
				),
				400
			);
		}

		// Process template
		$result = $this->templateEngine->process( $template, $context );

		return new WP_REST_Response(
			array(
				'success' => empty( $result['errors'] ),
				'data'    => $result,
			)
		);
	}

	/**
	 * Validate PHP code
	 */
	public function validate_php( WP_REST_Request $request ): WP_REST_Response {
		$code = $request->get_param( 'code' );

		$errors = array();

		// Basic syntax check using token_get_all
		try {
			// Wrap in PHP tags if not present
			$codeToCheck = $code;
			if ( strpos( $code, '<?php' ) === false ) {
				$codeToCheck = '<?php ' . $code;
			}

			$tokens = @token_get_all( $codeToCheck );

			// Check for parse errors
			$lastError = error_get_last();
			if ( $lastError && strpos( $lastError['message'], 'syntax error' ) !== false ) {
				$errors[] = $lastError['message'];
			}

			// Check for dangerous functions
			$dangerousFunctions = array(
				'eval',
				'exec',
				'shell_exec',
				'system',
				'passthru',
				'popen',
				'proc_open',
				'pcntl_exec',
				'unlink',
				'rmdir',
				'file_put_contents',
			);

			foreach ( $tokens as $token ) {
				if ( is_array( $token ) && $token[0] === T_STRING ) {
					if ( in_array( strtolower( $token[1] ), $dangerousFunctions, true ) ) {
						$errors[] = "Warning: Usage of potentially dangerous function '{$token[1]}'";
					}
				}
			}
		} catch ( \Throwable $e ) {
			$errors[] = 'Parse error: ' . $e->getMessage();
		}

		return new WP_REST_Response(
			array(
				'success' => true,
				'data'    => array(
					'valid'  => empty( $errors ),
					'errors' => $errors,
				),
			)
		);
	}

	/**
	 * Extract variables from payload
	 */
	public function extract_variables( WP_REST_Request $request ): WP_REST_Response {
		$payload = $request->get_param( 'payload' );

		$variables = $this->templateEngine->getAvailableVariables( (array) $payload, '$.payload' );

		return new WP_REST_Response(
			array(
				'success' => true,
				'data'    => $variables,
			)
		);
	}

	/**
	 * Get webhook examples
	 */
	public function get_examples(): WP_REST_Response {
		$examples = $this->getWebhookExamples();

		return new WP_REST_Response(
			array(
				'success' => true,
				'data'    => $examples,
			)
		);
	}

	/**
	 * Apply an example webhook
	 */
	public function apply_example( WP_REST_Request $request ): WP_REST_Response {
		$id       = $request->get_param( 'id' );
		$examples = $this->getWebhookExamples();

		$example = null;
		foreach ( $examples as $ex ) {
			if ( $ex['id'] === $id ) {
				$example = $ex;
				break;
			}
		}

		if ( ! $example ) {
			return new WP_REST_Response(
				array(
					'success' => false,
					'message' => 'Example not found',
				),
				404
			);
		}

		return new WP_REST_Response(
			array(
				'success' => true,
				'data'    => $example['webhook'],
			)
		);
	}

	/**
	 * Get pre-configured webhook examples
	 */
	private function getWebhookExamples(): array {
		return array(
			array(
				'id'             => 'github_push',
				'name'           => 'GitHub Push Webhook',
				'description'    => 'Receive GitHub push events and forward repository information',
				'category'       => 'github',
				'webhook'        => array(
					'name'             => 'GitHub Push Handler',
					'endpoint'         => 'github-push',
					'signature_method' => 'github',
					'event_types'      => array( 'push' ),
					'payload_mapping'  => "event_type => action\nrepo_name => {{\$.payload.repository.name}}\nrepo_url => {{\$.payload.repository.html_url}}\nbranch => {{\$.payload.ref}}\npusher => {{\$.payload.pusher.name}}\ncommit_message => {{\$.payload.head_commit.message}}",
					'custom_script'    => "// Log the push event\nerror_log('GitHub push to ' . \$payload['repository']['name']);\n\n// Create a post for tracking\nwp_insert_post([\n    'post_title' => 'Push to ' . \$payload['repository']['name'],\n    'post_content' => \$payload['head_commit']['message'],\n    'post_status' => 'publish',\n    'post_type' => 'webhook_event'\n]);",
				),
				'sample_payload' => array(
					'ref'         => 'refs/heads/main',
					'repository'  => array(
						'name'     => 'my-repo',
						'html_url' => 'https://github.com/owner/my-repo',
					),
					'pusher'      => array( 'name' => 'username' ),
					'head_commit' => array( 'message' => 'Update README' ),
				),
			),
			array(
				'id'             => 'stripe_payment',
				'name'           => 'Stripe Payment Webhook',
				'description'    => 'Process Stripe payment events and update orders',
				'category'       => 'stripe',
				'webhook'        => array(
					'name'             => 'Stripe Payment Handler',
					'endpoint'         => 'stripe-payment',
					'signature_method' => 'stripe',
					'event_types'      => array( 'payment_intent.succeeded', 'payment_intent.failed' ),
					'payload_mapping'  => "event_type => {{\$.payload.type}}\npayment_id => {{\$.payload.data.object.id}}\namount => {{\$.payload.data.object.amount}}\ncurrency => {{\$.payload.data.object.currency}}\ncustomer_id => {{\$.payload.data.object.customer}}\norder_id => {{\$.payload.data.object.metadata.order_id}}",
					'custom_script'    => "// Update WooCommerce order status\nif (\$payload['type'] === 'payment_intent.succeeded') {\n    \$order_id = \$payload['data']['object']['metadata']['order_id'] ?? null;\n    if (\$order_id) {\n        \$order = wc_get_order(\$order_id);\n        if (\$order) {\n            \$order->payment_complete(\$payload['data']['object']['id']);\n        }\n    }\n}",
				),
				'sample_payload' => array(
					'type' => 'payment_intent.succeeded',
					'data' => array(
						'object' => array(
							'id'       => 'pi_123',
							'amount'   => 2000,
							'currency' => 'usd',
							'customer' => 'cus_123',
							'metadata' => array( 'order_id' => '12345' ),
						),
					),
				),
			),
			array(
				'id'             => 'shopify_order',
				'name'           => 'Shopify Order Webhook',
				'description'    => 'Sync Shopify orders with WordPress',
				'category'       => 'shopify',
				'webhook'        => array(
					'name'             => 'Shopify Order Sync',
					'endpoint'         => 'shopify-order',
					'signature_method' => 'shopify',
					'event_types'      => array( 'orders/create', 'orders/updated' ),
					'payload_mapping'  => "order_id => {{\$.payload.id}}\nemail => {{\$.payload.email}}\ntotal => {{\$.payload.total_price}}\ncurrency => {{\$.payload.currency}}\ncustomer_name => {{concat(\$.payload.customer.first_name, ' ', \$.payload.customer.last_name)}}\nline_items => {{\$.payload.line_items}}",
					'custom_script'    => "// Create/update order in WordPress\n\$order_data = [\n    'shopify_order_id' => \$payload['id'],\n    'customer_email' => \$payload['email'],\n    'total' => \$payload['total_price'],\n    'status' => \$payload['financial_status']\n];\n\n// Check if order exists\n\$existing = get_posts([\n    'post_type' => 'shop_order_sync',\n    'meta_key' => 'shopify_order_id',\n    'meta_value' => \$payload['id'],\n    'posts_per_page' => 1\n]);\n\nif (!empty(\$existing)) {\n    wp_update_post(['ID' => \$existing[0]->ID, 'post_content' => json_encode(\$order_data)]);\n} else {\n    wp_insert_post(['post_type' => 'shop_order_sync', 'post_title' => 'Order #' . \$payload['id'], 'post_content' => json_encode(\$order_data)]);\n}",
				),
				'sample_payload' => array(
					'id'               => 820982911946154508,
					'email'            => 'jon@example.com',
					'total_price'      => '199.00',
					'currency'         => 'USD',
					'financial_status' => 'paid',
					'customer'         => array(
						'first_name' => 'Jon',
						'last_name'  => 'Snow',
					),
					'line_items'       => array(
						array(
							'title'    => 'Product 1',
							'quantity' => 1,
						),
					),
				),
			),
			array(
				'id'             => 'slack_notification',
				'name'           => 'Slack Notification Forwarder',
				'description'    => 'Forward webhook data to Slack channel',
				'category'       => 'slack',
				'webhook'        => array(
					'name'            => 'Slack Forwarder',
					'endpoint'        => 'slack-notify',
					'forward_to_url'  => 'https://hooks.slack.com/services/YOUR/SLACK/WEBHOOK',
					'payload_mapping' => "text => {{concat('New event: ', \$.payload.event_type)}}\nchannel => #notifications\nusername => Webhook Bot\nicon_emoji => :bell:",
					'custom_script'   => "// Format payload for Slack\n\$payload = [\n    'text' => 'Webhook received: ' . (\$payload['event_type'] ?? 'unknown'),\n    'attachments' => [\n        [\n            'color' => '#36a64f',\n            'fields' => [\n                ['title' => 'Event', 'value' => \$payload['event_type'] ?? 'N/A', 'short' => true],\n                ['title' => 'Time', 'value' => date('Y-m-d H:i:s'), 'short' => true]\n            ]\n        ]\n    ]\n];",
				),
				'sample_payload' => array(
					'event_type' => 'new.event',
					'data'       => array( 'key' => 'value' ),
				),
			),
			array(
				'id'             => 'woocommerce_sync',
				'name'           => 'WooCommerce Order Handler',
				'description'    => 'Process WooCommerce webhook events',
				'category'       => 'woocommerce',
				'webhook'        => array(
					'name'             => 'WooCommerce Handler',
					'endpoint'         => 'woo-orders',
					'signature_method' => 'generic',
					'event_types'      => array( 'order.created', 'order.updated' ),
					'payload_mapping'  => "order_id => {{\$.payload.id}}\nstatus => {{\$.payload.status}}\ntotal => {{\$.payload.total}}\ncustomer_email => {{\$.payload.billing.email}}\nshipping_city => {{\$.payload.shipping.city}}",
					'custom_script'    => "// Send email notification for new orders\nif (\$webhook['event_type'] === 'order.created') {\n    wp_mail(\n        get_option('admin_email'),\n        'New Order #' . \$payload['id'],\n        'A new order has been placed. Total: ' . \$payload['total'] . ' ' . \$payload['currency']\n    );\n}",
				),
				'sample_payload' => array(
					'id'       => 727,
					'status'   => 'processing',
					'total'    => '99.00',
					'currency' => 'USD',
					'billing'  => array( 'email' => 'customer@example.com' ),
					'shipping' => array( 'city' => 'San Francisco' ),
				),
			),
			array(
				'id'             => 'hubspot_contact',
				'name'           => 'HubSpot Contact Sync',
				'description'    => 'Sync HubSpot contacts with WordPress users',
				'category'       => 'hubspot',
				'webhook'        => array(
					'name'             => 'HubSpot Contact Sync',
					'endpoint'         => 'hubspot-contacts',
					'signature_method' => 'hubspot',
					'event_types'      => array( 'contact.creation', 'contact.propertyChange' ),
					'payload_mapping'  => "contact_id => {{\$.payload.objectId}}\nemail => {{\$.payload.properties.email.value}}\nfirstname => {{\$.payload.properties.firstname.value}}\nlastname => {{\$.payload.properties.lastname.value}}",
					'custom_script'    => "// Create or update WordPress user\n\$email = \$payload['properties']['email']['value'] ?? '';\nif (!empty(\$email)) {\n    \$user = get_user_by('email', \$email);\n    if (!\$user) {\n        wp_create_user(\n            \$email,\n            wp_generate_password(),\n            \$email\n        );\n    }\n}",
				),
				'sample_payload' => array(
					'objectId'   => 12345,
					'properties' => array(
						'email'     => array( 'value' => 'contact@example.com' ),
						'firstname' => array( 'value' => 'John' ),
						'lastname'  => array( 'value' => 'Doe' ),
					),
				),
			),
		);
	}
}
