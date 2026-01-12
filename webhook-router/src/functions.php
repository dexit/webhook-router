<?php
/**
 * Global Helper Functions
 *
 * @package WebhookRouter
 */

declare(strict_types=1);

namespace WebhookRouter;

use Carbon\Carbon;
use Ramsey\Uuid\Uuid;
use League\Uri\Uri;
use Respect\Validation\Validator as v;

if (!function_exists('WebhookRouter\\webhook_router')) {
    /**
     * Get the plugin instance
     */
    function webhook_router(): Plugin {
        return Plugin::get_instance();
    }
}

if (!function_exists('WebhookRouter\\jsonpath')) {
    /**
     * Extract data using JsonPath expression
     *
     * @param array|object $data    Source data
     * @param string       $path    JsonPath expression (e.g., "$.store.book[0].title")
     * @param mixed        $default Default value if path not found
     * @return mixed
     */
    function jsonpath(array|object $data, string $path, mixed $default = null): mixed {
        try {
            $jsonPath = new \Flow\JSONPath\JSONPath($data);
            $result = $jsonPath->find($path)->getData();

            if (empty($result)) {
                return $default;
            }

            return count($result) === 1 ? $result[0] : $result;
        } catch (\Throwable) {
            return $default;
        }
    }
}

if (!function_exists('WebhookRouter\\jmespath')) {
    /**
     * Extract data using JMESPath expression
     *
     * @param array|object $data    Source data
     * @param string       $path    JMESPath expression
     * @param mixed        $default Default value if path not found
     * @return mixed
     */
    function jmespath(array|object $data, string $path, mixed $default = null): mixed {
        try {
            $result = \JmesPath\search($path, $data);
            return $result ?? $default;
        } catch (\Throwable) {
            return $default;
        }
    }
}

if (!function_exists('WebhookRouter\\uuid')) {
    /**
     * Generate a UUID
     *
     * @param int $version UUID version (1, 4, 6, 7)
     * @return string
     */
    function uuid(int $version = 4): string {
        return match ($version) {
            1 => Uuid::uuid1()->toString(),
            4 => Uuid::uuid4()->toString(),
            6 => Uuid::uuid6()->toString(),
            7 => Uuid::uuid7()->toString(),
            default => Uuid::uuid4()->toString(),
        };
    }
}

if (!function_exists('WebhookRouter\\carbon')) {
    /**
     * Create a Carbon instance
     *
     * @param string|int|null $time Time string or timestamp
     * @param string|null     $tz   Timezone
     * @return Carbon
     */
    function carbon(string|int|null $time = null, ?string $tz = null): Carbon {
        if (is_int($time)) {
            return Carbon::createFromTimestamp($time, $tz);
        }

        return $time ? Carbon::parse($time, $tz) : Carbon::now($tz);
    }
}

if (!function_exists('WebhookRouter\\validate')) {
    /**
     * Validate data using Respect\Validation
     *
     * @param mixed  $value     Value to validate
     * @param string $rules     Validation rules (e.g., "email", "url", "notEmpty|string")
     * @return bool
     */
    function validate(mixed $value, string $rules): bool {
        try {
            $ruleList = explode('|', $rules);
            $validator = v::create();

            foreach ($ruleList as $rule) {
                $validator = match (strtolower(trim($rule))) {
                    'email' => $validator->email(),
                    'url' => $validator->url(),
                    'string' => $validator->stringType(),
                    'int', 'integer' => $validator->intType(),
                    'float' => $validator->floatType(),
                    'bool', 'boolean' => $validator->boolType(),
                    'array' => $validator->arrayType(),
                    'notempty' => $validator->notEmpty(),
                    'optional' => $validator->optional($validator),
                    'json' => $validator->json(),
                    'uuid' => $validator->uuid(),
                    'ip' => $validator->ip(),
                    'date' => $validator->date(),
                    'alpha' => $validator->alpha(),
                    'alphanum' => $validator->alnum(),
                    'numeric' => $validator->numericVal(),
                    'positive' => $validator->positive(),
                    'negative' => $validator->negative(),
                    default => $validator,
                };
            }

            return $validator->validate($value);
        } catch (\Throwable) {
            return false;
        }
    }
}

if (!function_exists('WebhookRouter\\parse_uri')) {
    /**
     * Parse a URI using League\Uri
     *
     * @param string $uri URI to parse
     * @return array{
     *     scheme: ?string,
     *     host: ?string,
     *     port: ?int,
     *     path: string,
     *     query: ?string,
     *     fragment: ?string,
     *     user: ?string,
     *     pass: ?string
     * }
     */
    function parse_uri(string $uri): array {
        try {
            $parsed = Uri::new($uri);

            return [
                'scheme' => $parsed->getScheme(),
                'host' => $parsed->getHost(),
                'port' => $parsed->getPort(),
                'path' => $parsed->getPath(),
                'query' => $parsed->getQuery(),
                'fragment' => $parsed->getFragment(),
                'user' => $parsed->getUserInfo() ? explode(':', $parsed->getUserInfo())[0] : null,
                'pass' => $parsed->getUserInfo() && str_contains($parsed->getUserInfo(), ':')
                    ? explode(':', $parsed->getUserInfo())[1]
                    : null,
            ];
        } catch (\Throwable) {
            return [
                'scheme' => null,
                'host' => null,
                'port' => null,
                'path' => '',
                'query' => null,
                'fragment' => null,
                'user' => null,
                'pass' => null,
            ];
        }
    }
}

if (!function_exists('WebhookRouter\\array_to_xml')) {
    /**
     * Convert array to XML
     *
     * @param array  $data     Data to convert
     * @param string $rootName Root element name
     * @return string
     */
    function array_to_xml(array $data, string $rootName = 'root'): string {
        try {
            return \Spatie\ArrayToXml\ArrayToXml::convert($data, $rootName);
        } catch (\Throwable) {
            return '';
        }
    }
}

if (!function_exists('WebhookRouter\\hmac_verify')) {
    /**
     * Verify HMAC signature (timing-safe)
     *
     * @param string $payload   Raw payload
     * @param string $signature Signature to verify
     * @param string $secret    Secret key
     * @param string $algo      Hash algorithm
     * @param string $prefix    Signature prefix (e.g., "sha256=")
     * @return bool
     */
    function hmac_verify(
        string $payload,
        string $signature,
        string $secret,
        string $algo = 'sha256',
        string $prefix = ''
    ): bool {
        $expectedSignature = $prefix . hash_hmac($algo, $payload, $secret);
        return hash_equals($expectedSignature, $signature);
    }
}

if (!function_exists('WebhookRouter\\safe_json_decode')) {
    /**
     * Safely decode JSON with error handling
     *
     * @param string $json    JSON string
     * @param bool   $assoc   Return associative array
     * @param int    $depth   Maximum nesting depth
     * @param int    $flags   JSON decode flags
     * @return array{success: bool, data: mixed, error: ?string}
     */
    function safe_json_decode(
        string $json,
        bool $assoc = true,
        int $depth = 512,
        int $flags = 0
    ): array {
        try {
            $data = json_decode($json, $assoc, $depth, $flags | JSON_THROW_ON_ERROR);
            return ['success' => true, 'data' => $data, 'error' => null];
        } catch (\JsonException $e) {
            return ['success' => false, 'data' => null, 'error' => $e->getMessage()];
        }
    }
}

if (!function_exists('WebhookRouter\\safe_json_encode')) {
    /**
     * Safely encode to JSON with error handling
     *
     * @param mixed $data  Data to encode
     * @param int   $flags JSON encode flags
     * @param int   $depth Maximum nesting depth
     * @return array{success: bool, json: ?string, error: ?string}
     */
    function safe_json_encode(
        mixed $data,
        int $flags = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE,
        int $depth = 512
    ): array {
        try {
            $json = json_encode($data, $flags | JSON_THROW_ON_ERROR, $depth);
            return ['success' => true, 'json' => $json, 'error' => null];
        } catch (\JsonException $e) {
            return ['success' => false, 'json' => null, 'error' => $e->getMessage()];
        }
    }
}

if (!function_exists('WebhookRouter\\dot_get')) {
    /**
     * Get a value from an array using dot notation
     *
     * @param array  $array   Source array
     * @param string $key     Dot-notation key (e.g., "user.profile.name")
     * @param mixed  $default Default value
     * @return mixed
     */
    function dot_get(array $array, string $key, mixed $default = null): mixed {
        if (array_key_exists($key, $array)) {
            return $array[$key];
        }

        foreach (explode('.', $key) as $segment) {
            if (!is_array($array) || !array_key_exists($segment, $array)) {
                return $default;
            }
            $array = $array[$segment];
        }

        return $array;
    }
}

if (!function_exists('WebhookRouter\\dot_set')) {
    /**
     * Set a value in an array using dot notation
     *
     * @param array  $array Source array (passed by reference)
     * @param string $key   Dot-notation key
     * @param mixed  $value Value to set
     * @return void
     */
    function dot_set(array &$array, string $key, mixed $value): void {
        $keys = explode('.', $key);
        $current = &$array;

        foreach ($keys as $i => $segment) {
            if (count($keys) === 1) {
                break;
            }

            unset($keys[$i]);

            if (!isset($current[$segment]) || !is_array($current[$segment])) {
                $current[$segment] = [];
            }

            $current = &$current[$segment];
        }

        $current[array_shift($keys)] = $value;
    }
}

if (!function_exists('WebhookRouter\\schedule_async')) {
    /**
     * Schedule an async action using Action Scheduler
     *
     * @param string $hook      Hook name
     * @param array  $args      Hook arguments
     * @param int    $delay     Delay in seconds (0 = immediate)
     * @param string $group     Action group
     * @return int|null Action ID or null on failure
     */
    function schedule_async(
        string $hook,
        array $args = [],
        int $delay = 0,
        string $group = 'webhook-router'
    ): ?int {
        if (!function_exists('as_schedule_single_action')) {
            return null;
        }

        $timestamp = time() + $delay;

        return as_schedule_single_action($timestamp, $hook, $args, $group);
    }
}

if (!function_exists('WebhookRouter\\log_webhook')) {
    /**
     * Log webhook event using Monolog
     *
     * @param string $level   Log level (debug, info, notice, warning, error, critical)
     * @param string $message Log message
     * @param array  $context Additional context
     * @return void
     */
    function log_webhook(string $level, string $message, array $context = []): void {
        static $logger = null;

        if ($logger === null) {
            $logger = new \Monolog\Logger('webhook-router');

            // Add WordPress debug log handler if WP_DEBUG_LOG is enabled
            if (defined('WP_DEBUG_LOG') && WP_DEBUG_LOG) {
                $logPath = is_string(WP_DEBUG_LOG) ? WP_DEBUG_LOG : WP_CONTENT_DIR . '/debug.log';
                $logger->pushHandler(
                    new \Monolog\Handler\StreamHandler($logPath, \Monolog\Level::Debug)
                );
            }
        }

        $logger->log($level, $message, $context);
    }
}
