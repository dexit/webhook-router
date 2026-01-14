import type { AutocompleteSuggestion, PHPFunction, WordPressFunction } from '@/types';

export const PHP_BUILTIN_FUNCTIONS: PHPFunction[] = [
  // Array functions
  {
    name: 'array_map',
    signature: 'array_map(?callable $callback, array $array, array ...$arrays): array',
    description: 'Applies the callback to the elements of the given arrays',
    parameters: [
      { name: 'callback', type: 'callable|null', required: true, description: 'Callback function to run for each element' },
      { name: 'array', type: 'array', required: true, description: 'First array to run through the callback' },
      { name: 'arrays', type: 'array', required: false, description: 'Additional arrays' }
    ],
    returnType: 'array',
    example: '$result = array_map(fn($n) => $n * 2, [1, 2, 3]);',
    category: 'array'
  },
  {
    name: 'array_filter',
    signature: 'array_filter(array $array, ?callable $callback = null, int $mode = 0): array',
    description: 'Filters elements of an array using a callback function',
    parameters: [
      { name: 'array', type: 'array', required: true, description: 'The array to iterate over' },
      { name: 'callback', type: 'callable|null', required: false, description: 'Callback function' },
      { name: 'mode', type: 'int', required: false, default: '0', description: 'Flag determining what arguments are sent to callback' }
    ],
    returnType: 'array',
    example: '$filtered = array_filter($array, fn($v) => $v > 10);',
    category: 'array'
  },
  {
    name: 'array_merge',
    signature: 'array_merge(array ...$arrays): array',
    description: 'Merge one or more arrays',
    parameters: [
      { name: 'arrays', type: 'array', required: true, description: 'Arrays to merge' }
    ],
    returnType: 'array',
    example: '$merged = array_merge($array1, $array2);',
    category: 'array'
  },
  {
    name: 'array_keys',
    signature: 'array_keys(array $array, mixed $filter_value = null, bool $strict = false): array',
    description: 'Return all the keys or a subset of the keys of an array',
    parameters: [
      { name: 'array', type: 'array', required: true, description: 'An array containing keys to return' },
      { name: 'filter_value', type: 'mixed', required: false, description: 'Only keys containing this value are returned' },
      { name: 'strict', type: 'bool', required: false, default: 'false', description: 'Use strict comparison' }
    ],
    returnType: 'array',
    example: '$keys = array_keys($assocArray);',
    category: 'array'
  },
  {
    name: 'array_values',
    signature: 'array_values(array $array): array',
    description: 'Return all the values of an array',
    parameters: [
      { name: 'array', type: 'array', required: true, description: 'The array' }
    ],
    returnType: 'array',
    example: '$values = array_values($assocArray);',
    category: 'array'
  },
  {
    name: 'in_array',
    signature: 'in_array(mixed $needle, array $haystack, bool $strict = false): bool',
    description: 'Checks if a value exists in an array',
    parameters: [
      { name: 'needle', type: 'mixed', required: true, description: 'The searched value' },
      { name: 'haystack', type: 'array', required: true, description: 'The array' },
      { name: 'strict', type: 'bool', required: false, default: 'false', description: 'Use strict comparison' }
    ],
    returnType: 'bool',
    example: 'if (in_array($value, $array, true)) { }',
    category: 'array'
  },
  // String functions
  {
    name: 'str_replace',
    signature: 'str_replace(array|string $search, array|string $replace, string|array $subject, int &$count = null): string|array',
    description: 'Replace all occurrences of the search string with the replacement string',
    parameters: [
      { name: 'search', type: 'string|array', required: true, description: 'The value being searched for' },
      { name: 'replace', type: 'string|array', required: true, description: 'The replacement value' },
      { name: 'subject', type: 'string|array', required: true, description: 'The string or array being searched and replaced on' },
      { name: 'count', type: 'int', required: false, description: 'If passed, this will be set to the number of replacements performed' }
    ],
    returnType: 'string|array',
    example: '$result = str_replace("world", "PHP", "Hello world");',
    category: 'string'
  },
  {
    name: 'substr',
    signature: 'substr(string $string, int $offset, ?int $length = null): string',
    description: 'Return part of a string',
    parameters: [
      { name: 'string', type: 'string', required: true, description: 'The input string' },
      { name: 'offset', type: 'int', required: true, description: 'Start position' },
      { name: 'length', type: 'int|null', required: false, description: 'Maximum length of returned string' }
    ],
    returnType: 'string',
    example: '$part = substr($string, 0, 10);',
    category: 'string'
  },
  {
    name: 'explode',
    signature: 'explode(string $separator, string $string, int $limit = PHP_INT_MAX): array',
    description: 'Split a string by a string',
    parameters: [
      { name: 'separator', type: 'string', required: true, description: 'The boundary string' },
      { name: 'string', type: 'string', required: true, description: 'The input string' },
      { name: 'limit', type: 'int', required: false, description: 'Maximum number of elements' }
    ],
    returnType: 'array',
    example: '$parts = explode(",", "a,b,c");',
    category: 'string'
  },
  {
    name: 'implode',
    signature: 'implode(string $separator, array $array): string',
    description: 'Join array elements with a string',
    parameters: [
      { name: 'separator', type: 'string', required: true, description: 'The glue string' },
      { name: 'array', type: 'array', required: true, description: 'The array of strings to implode' }
    ],
    returnType: 'string',
    example: '$str = implode(", ", ["a", "b", "c"]);',
    category: 'string'
  },
  {
    name: 'trim',
    signature: 'trim(string $string, string $characters = " \\n\\r\\t\\v\\x00"): string',
    description: 'Strip whitespace from the beginning and end of a string',
    parameters: [
      { name: 'string', type: 'string', required: true, description: 'The string to trim' },
      { name: 'characters', type: 'string', required: false, description: 'Characters to strip' }
    ],
    returnType: 'string',
    example: '$trimmed = trim($input);',
    category: 'string'
  },
  {
    name: 'strtolower',
    signature: 'strtolower(string $string): string',
    description: 'Make a string lowercase',
    parameters: [
      { name: 'string', type: 'string', required: true, description: 'The input string' }
    ],
    returnType: 'string',
    example: '$lower = strtolower("HELLO");',
    category: 'string'
  },
  {
    name: 'strtoupper',
    signature: 'strtoupper(string $string): string',
    description: 'Make a string uppercase',
    parameters: [
      { name: 'string', type: 'string', required: true, description: 'The input string' }
    ],
    returnType: 'string',
    example: '$upper = strtoupper("hello");',
    category: 'string'
  },
  {
    name: 'sprintf',
    signature: 'sprintf(string $format, mixed ...$values): string',
    description: 'Return a formatted string',
    parameters: [
      { name: 'format', type: 'string', required: true, description: 'The format string' },
      { name: 'values', type: 'mixed', required: false, description: 'Values to insert' }
    ],
    returnType: 'string',
    example: '$str = sprintf("Hello %s, you are %d", $name, $age);',
    category: 'string'
  },
  // JSON functions
  {
    name: 'json_encode',
    signature: 'json_encode(mixed $value, int $flags = 0, int $depth = 512): string|false',
    description: 'Returns the JSON representation of a value',
    parameters: [
      { name: 'value', type: 'mixed', required: true, description: 'The value being encoded' },
      { name: 'flags', type: 'int', required: false, default: '0', description: 'Bitmask of JSON encode options' },
      { name: 'depth', type: 'int', required: false, default: '512', description: 'Maximum depth' }
    ],
    returnType: 'string|false',
    example: '$json = json_encode($data, JSON_PRETTY_PRINT);',
    category: 'json'
  },
  {
    name: 'json_decode',
    signature: 'json_decode(string $json, ?bool $associative = null, int $depth = 512, int $flags = 0): mixed',
    description: 'Decodes a JSON string',
    parameters: [
      { name: 'json', type: 'string', required: true, description: 'The JSON string being decoded' },
      { name: 'associative', type: 'bool|null', required: false, description: 'When true, returns arrays instead of objects' },
      { name: 'depth', type: 'int', required: false, default: '512', description: 'Maximum nesting depth' },
      { name: 'flags', type: 'int', required: false, default: '0', description: 'Bitmask of JSON decode options' }
    ],
    returnType: 'mixed',
    example: '$data = json_decode($json, true);',
    category: 'json'
  },
  // Date functions
  {
    name: 'date',
    signature: 'date(string $format, ?int $timestamp = null): string',
    description: 'Format a local time/date',
    parameters: [
      { name: 'format', type: 'string', required: true, description: 'The format of the outputted date string' },
      { name: 'timestamp', type: 'int|null', required: false, description: 'Unix timestamp to format' }
    ],
    returnType: 'string',
    example: '$date = date("Y-m-d H:i:s");',
    category: 'date'
  },
  {
    name: 'strtotime',
    signature: 'strtotime(string $datetime, ?int $baseTimestamp = null): int|false',
    description: 'Parse about any English textual datetime description into a Unix timestamp',
    parameters: [
      { name: 'datetime', type: 'string', required: true, description: 'A date/time string' },
      { name: 'baseTimestamp', type: 'int|null', required: false, description: 'Timestamp used as base for calculations' }
    ],
    returnType: 'int|false',
    example: '$timestamp = strtotime("+1 week");',
    category: 'date'
  },
  {
    name: 'time',
    signature: 'time(): int',
    description: 'Return current Unix timestamp',
    parameters: [],
    returnType: 'int',
    example: '$now = time();',
    category: 'date'
  },
  // Type functions
  {
    name: 'isset',
    signature: 'isset(mixed $var, mixed ...$vars): bool',
    description: 'Determine if a variable is declared and is different than null',
    parameters: [
      { name: 'var', type: 'mixed', required: true, description: 'The variable to be checked' },
      { name: 'vars', type: 'mixed', required: false, description: 'Additional variables to check' }
    ],
    returnType: 'bool',
    example: 'if (isset($data["key"])) { }',
    category: 'type'
  },
  {
    name: 'empty',
    signature: 'empty(mixed $var): bool',
    description: 'Determine whether a variable is empty',
    parameters: [
      { name: 'var', type: 'mixed', required: true, description: 'Variable to be checked' }
    ],
    returnType: 'bool',
    example: 'if (!empty($value)) { }',
    category: 'type'
  },
  {
    name: 'is_array',
    signature: 'is_array(mixed $value): bool',
    description: 'Finds whether a variable is an array',
    parameters: [
      { name: 'value', type: 'mixed', required: true, description: 'The variable being evaluated' }
    ],
    returnType: 'bool',
    example: 'if (is_array($data)) { }',
    category: 'type'
  },
  {
    name: 'is_string',
    signature: 'is_string(mixed $value): bool',
    description: 'Find whether the type of a variable is string',
    parameters: [
      { name: 'value', type: 'mixed', required: true, description: 'The variable being evaluated' }
    ],
    returnType: 'bool',
    example: 'if (is_string($value)) { }',
    category: 'type'
  },
  {
    name: 'intval',
    signature: 'intval(mixed $value, int $base = 10): int',
    description: 'Get the integer value of a variable',
    parameters: [
      { name: 'value', type: 'mixed', required: true, description: 'The scalar value to convert' },
      { name: 'base', type: 'int', required: false, default: '10', description: 'The base for conversion' }
    ],
    returnType: 'int',
    example: '$int = intval($string);',
    category: 'type'
  },
  {
    name: 'floatval',
    signature: 'floatval(mixed $value): float',
    description: 'Get float value of a variable',
    parameters: [
      { name: 'value', type: 'mixed', required: true, description: 'Value to convert' }
    ],
    returnType: 'float',
    example: '$float = floatval($string);',
    category: 'type'
  }
];

export const WORDPRESS_FUNCTIONS: WordPressFunction[] = [
  // Post functions
  {
    name: 'wp_insert_post',
    signature: 'wp_insert_post(array $postarr, bool $wp_error = false, bool $fire_after_hooks = true): int|WP_Error',
    description: 'Insert or update a post',
    parameters: [
      { name: 'postarr', type: 'array', required: true, description: 'Post data array' },
      { name: 'wp_error', type: 'bool', required: false, default: 'false', description: 'Return WP_Error on failure' },
      { name: 'fire_after_hooks', type: 'bool', required: false, default: 'true', description: 'Fire after_insert hooks' }
    ],
    returnType: 'int|WP_Error',
    example: '$post_id = wp_insert_post(["post_title" => "My Post", "post_status" => "publish"]);',
    category: 'post'
  },
  {
    name: 'get_post',
    signature: 'get_post(int|WP_Post|null $post = null, string $output = OBJECT, string $filter = "raw"): WP_Post|array|null',
    description: 'Retrieves post data given a post ID or post object',
    parameters: [
      { name: 'post', type: 'int|WP_Post|null', required: false, description: 'Post ID or post object' },
      { name: 'output', type: 'string', required: false, default: 'OBJECT', description: 'Return type' },
      { name: 'filter', type: 'string', required: false, default: '"raw"', description: 'Filter type' }
    ],
    returnType: 'WP_Post|array|null',
    example: '$post = get_post($post_id);',
    category: 'post'
  },
  {
    name: 'wp_update_post',
    signature: 'wp_update_post(array|object $postarr = [], bool $wp_error = false, bool $fire_after_hooks = true): int|WP_Error',
    description: 'Update a post with new data',
    parameters: [
      { name: 'postarr', type: 'array|object', required: false, description: 'Post data' },
      { name: 'wp_error', type: 'bool', required: false, default: 'false', description: 'Return WP_Error on failure' },
      { name: 'fire_after_hooks', type: 'bool', required: false, default: 'true', description: 'Fire after hooks' }
    ],
    returnType: 'int|WP_Error',
    example: 'wp_update_post(["ID" => $id, "post_title" => "Updated"]);',
    category: 'post'
  },
  {
    name: 'get_posts',
    signature: 'get_posts(array $args = null): WP_Post[]|int[]',
    description: 'Retrieves an array of posts based on query variables',
    parameters: [
      { name: 'args', type: 'array', required: false, description: 'Query arguments' }
    ],
    returnType: 'WP_Post[]|int[]',
    example: '$posts = get_posts(["post_type" => "post", "numberposts" => 10]);',
    category: 'post'
  },
  // Meta functions
  {
    name: 'get_post_meta',
    signature: 'get_post_meta(int $post_id, string $key = "", bool $single = false): mixed',
    description: 'Retrieves a post meta field for the given post ID',
    parameters: [
      { name: 'post_id', type: 'int', required: true, description: 'Post ID' },
      { name: 'key', type: 'string', required: false, default: '""', description: 'Meta key to retrieve' },
      { name: 'single', type: 'bool', required: false, default: 'false', description: 'Return single value' }
    ],
    returnType: 'mixed',
    example: '$value = get_post_meta($post_id, "my_meta_key", true);',
    category: 'meta'
  },
  {
    name: 'update_post_meta',
    signature: 'update_post_meta(int $post_id, string $meta_key, mixed $meta_value, mixed $prev_value = ""): int|bool',
    description: 'Updates a post meta field based on the given post ID',
    parameters: [
      { name: 'post_id', type: 'int', required: true, description: 'Post ID' },
      { name: 'meta_key', type: 'string', required: true, description: 'Metadata key' },
      { name: 'meta_value', type: 'mixed', required: true, description: 'Metadata value' },
      { name: 'prev_value', type: 'mixed', required: false, default: '""', description: 'Previous value to check' }
    ],
    returnType: 'int|bool',
    example: 'update_post_meta($post_id, "my_meta_key", $value);',
    category: 'meta'
  },
  {
    name: 'add_post_meta',
    signature: 'add_post_meta(int $post_id, string $meta_key, mixed $meta_value, bool $unique = false): int|false',
    description: 'Adds a meta field to the given post',
    parameters: [
      { name: 'post_id', type: 'int', required: true, description: 'Post ID' },
      { name: 'meta_key', type: 'string', required: true, description: 'Metadata name' },
      { name: 'meta_value', type: 'mixed', required: true, description: 'Metadata value' },
      { name: 'unique', type: 'bool', required: false, default: 'false', description: 'Whether the same key should not be added' }
    ],
    returnType: 'int|false',
    example: 'add_post_meta($post_id, "my_meta_key", $value, true);',
    category: 'meta'
  },
  // User functions
  {
    name: 'get_user_by',
    signature: 'get_user_by(string $field, int|string $value): WP_User|false',
    description: 'Retrieve user info by a given field',
    parameters: [
      { name: 'field', type: 'string', required: true, description: 'Field to search by (id, slug, email, login)' },
      { name: 'value', type: 'int|string', required: true, description: 'Search value' }
    ],
    returnType: 'WP_User|false',
    example: '$user = get_user_by("email", "user@example.com");',
    category: 'user'
  },
  {
    name: 'wp_create_user',
    signature: 'wp_create_user(string $username, string $password, string $email = ""): int|WP_Error',
    description: 'Create a user in the database',
    parameters: [
      { name: 'username', type: 'string', required: true, description: 'User login name' },
      { name: 'password', type: 'string', required: true, description: 'User password' },
      { name: 'email', type: 'string', required: false, default: '""', description: 'User email' }
    ],
    returnType: 'int|WP_Error',
    example: '$user_id = wp_create_user("newuser", "password123", "new@example.com");',
    category: 'user'
  },
  {
    name: 'get_current_user_id',
    signature: 'get_current_user_id(): int',
    description: 'Get the current user ID',
    parameters: [],
    returnType: 'int',
    example: '$user_id = get_current_user_id();',
    category: 'user'
  },
  // Option functions
  {
    name: 'get_option',
    signature: 'get_option(string $option, mixed $default_value = false): mixed',
    description: 'Retrieves an option value based on an option name',
    parameters: [
      { name: 'option', type: 'string', required: true, description: 'Name of the option to retrieve' },
      { name: 'default_value', type: 'mixed', required: false, default: 'false', description: 'Default value if option does not exist' }
    ],
    returnType: 'mixed',
    example: '$value = get_option("my_plugin_option", "default");',
    category: 'option'
  },
  {
    name: 'update_option',
    signature: 'update_option(string $option, mixed $value, string|bool $autoload = null): bool',
    description: 'Updates the value of an option that was already added',
    parameters: [
      { name: 'option', type: 'string', required: true, description: 'Name of the option to update' },
      { name: 'value', type: 'mixed', required: true, description: 'New option value' },
      { name: 'autoload', type: 'string|bool', required: false, description: 'Whether to load on WordPress start' }
    ],
    returnType: 'bool',
    example: 'update_option("my_plugin_option", $new_value);',
    category: 'option'
  },
  // Hook functions
  {
    name: 'add_action',
    signature: 'add_action(string $hook_name, callable $callback, int $priority = 10, int $accepted_args = 1): true',
    description: 'Adds a callback function to an action hook',
    parameters: [
      { name: 'hook_name', type: 'string', required: true, description: 'Name of the action to add callback to' },
      { name: 'callback', type: 'callable', required: true, description: 'Callback function' },
      { name: 'priority', type: 'int', required: false, default: '10', description: 'Priority (lower = earlier)' },
      { name: 'accepted_args', type: 'int', required: false, default: '1', description: 'Number of arguments' }
    ],
    returnType: 'true',
    example: 'add_action("init", "my_init_function");',
    category: 'hook'
  },
  {
    name: 'add_filter',
    signature: 'add_filter(string $hook_name, callable $callback, int $priority = 10, int $accepted_args = 1): true',
    description: 'Adds a callback function to a filter hook',
    parameters: [
      { name: 'hook_name', type: 'string', required: true, description: 'Name of the filter to add callback to' },
      { name: 'callback', type: 'callable', required: true, description: 'Callback function' },
      { name: 'priority', type: 'int', required: false, default: '10', description: 'Priority' },
      { name: 'accepted_args', type: 'int', required: false, default: '1', description: 'Number of arguments' }
    ],
    returnType: 'true',
    example: 'add_filter("the_content", "my_content_filter");',
    category: 'hook'
  },
  {
    name: 'do_action',
    signature: 'do_action(string $hook_name, mixed ...$arg): void',
    description: 'Calls the callback functions that have been added to an action hook',
    parameters: [
      { name: 'hook_name', type: 'string', required: true, description: 'Name of the action to execute' },
      { name: 'arg', type: 'mixed', required: false, description: 'Additional arguments' }
    ],
    returnType: 'void',
    example: 'do_action("my_custom_action", $data);',
    category: 'hook'
  },
  {
    name: 'apply_filters',
    signature: 'apply_filters(string $hook_name, mixed $value, mixed ...$args): mixed',
    description: 'Calls the callback functions that have been added to a filter hook',
    parameters: [
      { name: 'hook_name', type: 'string', required: true, description: 'Name of the filter hook' },
      { name: 'value', type: 'mixed', required: true, description: 'Value to filter' },
      { name: 'args', type: 'mixed', required: false, description: 'Additional arguments' }
    ],
    returnType: 'mixed',
    example: '$value = apply_filters("my_custom_filter", $value);',
    category: 'hook'
  },
  // HTTP functions
  {
    name: 'wp_remote_get',
    signature: 'wp_remote_get(string $url, array $args = []): array|WP_Error',
    description: 'Performs an HTTP request using the GET method',
    parameters: [
      { name: 'url', type: 'string', required: true, description: 'URL to retrieve' },
      { name: 'args', type: 'array', required: false, default: '[]', description: 'Request arguments' }
    ],
    returnType: 'array|WP_Error',
    example: '$response = wp_remote_get("https://api.example.com/data");',
    category: 'http'
  },
  {
    name: 'wp_remote_post',
    signature: 'wp_remote_post(string $url, array $args = []): array|WP_Error',
    description: 'Performs an HTTP request using the POST method',
    parameters: [
      { name: 'url', type: 'string', required: true, description: 'URL to send request to' },
      { name: 'args', type: 'array', required: false, default: '[]', description: 'Request arguments' }
    ],
    returnType: 'array|WP_Error',
    example: '$response = wp_remote_post($url, ["body" => $data]);',
    category: 'http'
  },
  {
    name: 'wp_remote_retrieve_body',
    signature: 'wp_remote_retrieve_body(array $response): string',
    description: 'Retrieve only the body from the raw response',
    parameters: [
      { name: 'response', type: 'array', required: true, description: 'HTTP response array' }
    ],
    returnType: 'string',
    example: '$body = wp_remote_retrieve_body($response);',
    category: 'http'
  },
  // Sanitization functions
  {
    name: 'sanitize_text_field',
    signature: 'sanitize_text_field(string $str): string',
    description: 'Sanitizes a string from user input or from the database',
    parameters: [
      { name: 'str', type: 'string', required: true, description: 'String to sanitize' }
    ],
    returnType: 'string',
    example: '$clean = sanitize_text_field($_POST["input"]);',
    category: 'sanitization'
  },
  {
    name: 'sanitize_email',
    signature: 'sanitize_email(string $email): string',
    description: 'Strips out all characters that are not allowable in an email',
    parameters: [
      { name: 'email', type: 'string', required: true, description: 'Email address to sanitize' }
    ],
    returnType: 'string',
    example: '$email = sanitize_email($input);',
    category: 'sanitization'
  },
  {
    name: 'wp_kses_post',
    signature: 'wp_kses_post(string $data): string',
    description: 'Sanitizes content for allowed HTML tags for post content',
    parameters: [
      { name: 'data', type: 'string', required: true, description: 'Post content to filter' }
    ],
    returnType: 'string',
    example: '$safe_html = wp_kses_post($content);',
    category: 'sanitization'
  },
  {
    name: 'esc_html',
    signature: 'esc_html(string $text): string',
    description: 'Escapes HTML entities in a string',
    parameters: [
      { name: 'text', type: 'string', required: true, description: 'String to escape' }
    ],
    returnType: 'string',
    example: 'echo esc_html($user_input);',
    category: 'sanitization'
  },
  {
    name: 'esc_attr',
    signature: 'esc_attr(string $text): string',
    description: 'Escaping for HTML attributes',
    parameters: [
      { name: 'text', type: 'string', required: true, description: 'String to escape' }
    ],
    returnType: 'string',
    example: '<input value="<?php echo esc_attr($value); ?>">',
    category: 'sanitization'
  }
];

export const WEBHOOK_CONTEXT_VARIABLES = [
  { name: '$payload', description: 'The incoming webhook payload (array)', type: 'array' },
  { name: '$webhook', description: 'The webhook configuration object', type: 'object' },
  { name: '$headers', description: 'HTTP request headers (array)', type: 'array' },
  { name: '$event_type', description: 'The webhook event type', type: 'string' },
  { name: '$request', description: 'Full WP_REST_Request object', type: 'WP_REST_Request' },
  { name: '$log_id', description: 'The log entry ID', type: 'int' }
];

export const PHP_SNIPPETS: Record<string, string> = {
  'if': 'if (${1:condition}) {\n\t${2:// code}\n}',
  'ifelse': 'if (${1:condition}) {\n\t${2:// code}\n} else {\n\t${3:// code}\n}',
  'foreach': 'foreach (${1:$array} as ${2:$key} => ${3:$value}) {\n\t${4:// code}\n}',
  'for': 'for (${1:$i} = 0; ${1:$i} < ${2:$count}; ${1:$i}++) {\n\t${3:// code}\n}',
  'while': 'while (${1:condition}) {\n\t${2:// code}\n}',
  'try': 'try {\n\t${1:// code}\n} catch (Exception $e) {\n\t${2:// handle error}\n}',
  'function': 'function ${1:name}(${2:$params}): ${3:void} {\n\t${4:// code}\n}',
  'class': 'class ${1:ClassName} {\n\tpublic function __construct() {\n\t\t${2:// constructor}\n\t}\n}',
  'array': '[${1:\'key\'} => ${2:\'value\'}]',
  'log': 'error_log(print_r(${1:$variable}, true));',
  'wp_insert': 'wp_insert_post([\n\t\'post_title\' => ${1:$title},\n\t\'post_content\' => ${2:$content},\n\t\'post_status\' => \'publish\',\n\t\'post_type\' => \'${3:post}\'\n]);',
  'wp_query': '\\$query = new WP_Query([\n\t\'post_type\' => \'${1:post}\',\n\t\'posts_per_page\' => ${2:10},\n\t\'meta_query\' => [\n\t\t[\n\t\t\t\'key\' => \'${3:meta_key}\',\n\t\t\t\'value\' => ${4:$value},\n\t\t\t\'compare\' => \'=\'\n\t\t]\n\t]\n]);',
  'rest_response': 'return new WP_REST_Response([\n\t\'success\' => true,\n\t\'data\' => ${1:$data}\n], 200);',
  'webhook_forward': '// Forward webhook to external URL\n\\$response = wp_remote_post(${1:$url}, [\n\t\'headers\' => [\'Content-Type\' => \'application/json\'],\n\t\'body\' => json_encode($payload),\n\t\'timeout\' => 30\n]);',
  'json_path': '// Extract data using JsonPath template\n\\$value = \\$payload[\'${1:path}\'][\'${2:to}\'][\'${3:value}\'] ?? null;'
};

export function generateSuggestions(
  prefix: string,
  _cursorContext: { line: string; column: number }
): AutocompleteSuggestion[] {
  const suggestions: AutocompleteSuggestion[] = [];
  const lowerPrefix = prefix.toLowerCase();

  // Add PHP functions
  for (const func of PHP_BUILTIN_FUNCTIONS) {
    if (func.name.toLowerCase().startsWith(lowerPrefix)) {
      suggestions.push({
        text: func.name,
        displayText: `${func.name}() - ${func.category}`,
        description: func.description,
        type: 'function',
        insertText: `${func.name}($1)`
      });
    }
  }

  // Add WordPress functions
  for (const func of WORDPRESS_FUNCTIONS) {
    if (func.name.toLowerCase().startsWith(lowerPrefix)) {
      suggestions.push({
        text: func.name,
        displayText: `${func.name}() - WP ${func.category}`,
        description: func.description,
        type: 'function',
        insertText: `${func.name}($1)`
      });
    }
  }

  // Add context variables
  for (const variable of WEBHOOK_CONTEXT_VARIABLES) {
    if (variable.name.toLowerCase().startsWith(lowerPrefix)) {
      suggestions.push({
        text: variable.name,
        displayText: `${variable.name} - ${variable.type}`,
        description: variable.description,
        type: 'variable',
        insertText: variable.name
      });
    }
  }

  // Add snippets
  for (const [name, snippet] of Object.entries(PHP_SNIPPETS)) {
    if (name.toLowerCase().startsWith(lowerPrefix)) {
      suggestions.push({
        text: name,
        displayText: `${name} (snippet)`,
        description: `Insert ${name} snippet`,
        type: 'snippet',
        insertText: snippet
      });
    }
  }

  return suggestions.slice(0, 50);
}

export function getFunctionSignature(funcName: string): string | null {
  const phpFunc = PHP_BUILTIN_FUNCTIONS.find(f => f.name === funcName);
  if (phpFunc) return phpFunc.signature;

  const wpFunc = WORDPRESS_FUNCTIONS.find(f => f.name === funcName);
  if (wpFunc) return wpFunc.signature;

  return null;
}

export function getFunctionDocs(funcName: string): PHPFunction | WordPressFunction | null {
  return (
    PHP_BUILTIN_FUNCTIONS.find(f => f.name === funcName) ||
    WORDPRESS_FUNCTIONS.find(f => f.name === funcName) ||
    null
  );
}
