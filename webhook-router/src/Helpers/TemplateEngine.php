<?php
/**
 * JsonPath Template Engine
 *
 * Provides advanced template variable processing with JsonPath support,
 * expression evaluation, and custom functions.
 *
 * @package WebhookRouter
 */

namespace WebhookRouter\Helpers;

use Flow\JSONPath\JSONPath;
use Symfony\Component\ExpressionLanguage\ExpressionLanguage;

class TemplateEngine {

    /**
     * @var ExpressionLanguage
     */
    private ExpressionLanguage $expressionLanguage;

    /**
     * @var array Custom functions registry
     */
    private array $customFunctions = [];

    /**
     * @var array Built-in template functions
     */
    private const BUILTIN_FUNCTIONS = [
        'now'            => 'getCurrentTimestamp',
        'unix_timestamp' => 'getUnixTimestamp',
        'uuid'           => 'generateUUID',
        'random'         => 'generateRandom',
        'date'           => 'formatDate',
        'uppercase'      => 'toUppercase',
        'lowercase'      => 'toLowercase',
        'md5'            => 'hashMD5',
        'sha256'         => 'hashSHA256',
        'base64_encode'  => 'encodeBase64',
        'base64_decode'  => 'decodeBase64',
        'json_encode'    => 'encodeJSON',
        'json_decode'    => 'decodeJSON',
        'urlencode'      => 'encodeURL',
        'trim'           => 'trimString',
        'substr'         => 'substring',
        'concat'         => 'concatenate',
        'coalesce'       => 'coalesceValues',
        'default'        => 'defaultValue',
        'length'         => 'getLength',
        'first'          => 'getFirst',
        'last'           => 'getLast',
        'join'           => 'joinArray',
        'split'          => 'splitString',
        'replace'        => 'replaceString',
        'regex_match'    => 'regexMatch',
        'regex_replace'  => 'regexReplace',
        'format_number'  => 'formatNumber',
        'format_money'   => 'formatMoney',
    ];

    /**
     * Template variable pattern: {{path}} or {{$.path}}
     */
    private const TEMPLATE_PATTERN = '/\{\{([^}]+)\}\}/';

    /**
     * Expression pattern: {% expression %}
     */
    private const EXPRESSION_PATTERN = '/\{%([^%]+)%\}/';

    /**
     * Function call pattern: func(args)
     */
    private const FUNCTION_PATTERN = '/^([a-z_]+)\s*\((.*)\)$/i';

    /**
     * Constructor
     */
    public function __construct() {
        $this->expressionLanguage = new ExpressionLanguage();
        $this->registerDefaultFunctions();
    }

    /**
     * Process a template string with the given context
     *
     * @param string $template Template string containing {{variables}} and {% expressions %}
     * @param array  $context  Data context (payload, webhook, headers, meta)
     * @return array{result: string, variables_used: array, errors: array}
     */
    public function process( string $template, array $context ): array {
        $result         = $template;
        $variables_used = [];
        $errors         = [];

        // Build full context
        $fullContext = $this->buildContext( $context );

        // Process JsonPath variables {{$.path}}
        $result = preg_replace_callback(
            self::TEMPLATE_PATTERN,
            function ( $matches ) use ( $fullContext, &$variables_used, &$errors ) {
                $path = trim( $matches[1] );

                try {
                    // Check for function calls
                    if ( preg_match( self::FUNCTION_PATTERN, $path, $funcMatches ) ) {
                        return $this->executeFunction( $funcMatches[1], $funcMatches[2], $fullContext );
                    }

                    // Handle JsonPath
                    $value = $this->resolveJsonPath( $path, $fullContext );

                    if ( $value !== null ) {
                        $variables_used[] = $path;
                        return $this->valueToString( $value );
                    }

                    $errors[] = "No value found for path: {$path}";
                    return $matches[0]; // Keep original if not found
                } catch ( \Exception $e ) {
                    $errors[] = "Error processing {$path}: " . $e->getMessage();
                    return $matches[0];
                }
            },
            $result
        );

        // Process expressions {% expr %}
        $result = preg_replace_callback(
            self::EXPRESSION_PATTERN,
            function ( $matches ) use ( $fullContext, &$errors ) {
                $expression = trim( $matches[1] );

                try {
                    return $this->evaluateExpression( $expression, $fullContext );
                } catch ( \Exception $e ) {
                    $errors[] = "Error evaluating expression: " . $e->getMessage();
                    return $matches[0];
                }
            },
            $result
        );

        return [
            'result'         => $result,
            'variables_used' => array_unique( $variables_used ),
            'errors'         => $errors,
        ];
    }

    /**
     * Extract all variables from a template
     *
     * @param string $template Template string
     * @return array List of variable paths
     */
    public function extractVariables( string $template ): array {
        $variables = [];

        preg_match_all( self::TEMPLATE_PATTERN, $template, $matches );
        if ( ! empty( $matches[1] ) ) {
            foreach ( $matches[1] as $path ) {
                $path = trim( $path );
                if ( ! preg_match( self::FUNCTION_PATTERN, $path ) ) {
                    $variables[] = $path;
                }
            }
        }

        return array_unique( $variables );
    }

    /**
     * Validate a template string
     *
     * @param string $template Template to validate
     * @return array{valid: bool, errors: array}
     */
    public function validate( string $template ): array {
        $errors = [];

        // Check for balanced braces
        $openBraces  = substr_count( $template, '{{' );
        $closeBraces = substr_count( $template, '}}' );

        if ( $openBraces !== $closeBraces ) {
            $errors[] = 'Unbalanced template braces {{}}';
        }

        $openExpr  = substr_count( $template, '{%' );
        $closeExpr = substr_count( $template, '%}' );

        if ( $openExpr !== $closeExpr ) {
            $errors[] = 'Unbalanced expression braces {%%}';
        }

        // Validate JsonPath syntax
        preg_match_all( self::TEMPLATE_PATTERN, $template, $matches );
        foreach ( $matches[1] as $path ) {
            $path = trim( $path );

            // Skip function calls
            if ( preg_match( self::FUNCTION_PATTERN, $path ) ) {
                continue;
            }

            // Validate path starts with $
            if ( strpos( $path, '$' ) !== 0 && strpos( $path, '$' ) !== false ) {
                // Contains $ but doesn't start with it
                $errors[] = "Invalid JsonPath: {$path}";
            }
        }

        return [
            'valid'  => empty( $errors ),
            'errors' => $errors,
        ];
    }

    /**
     * Get available variables from a data structure
     *
     * @param array  $data   Data to extract variables from
     * @param string $prefix Path prefix
     * @return array List of available variable paths with types
     */
    public function getAvailableVariables( array $data, string $prefix = '$' ): array {
        $variables = [];
        $this->extractDataPaths( $data, $prefix, $variables );
        return $variables;
    }

    /**
     * Register a custom function
     *
     * @param string   $name     Function name
     * @param callable $callback Function callback
     */
    public function registerFunction( string $name, callable $callback ): void {
        $this->customFunctions[ $name ] = $callback;
    }

    /**
     * Build full context from input
     *
     * @param array $context Input context
     * @return array Full context
     */
    private function buildContext( array $context ): array {
        return [
            'payload' => $context['payload'] ?? [],
            'webhook' => $context['webhook'] ?? [],
            'headers' => $context['headers'] ?? [],
            'meta'    => array_merge(
                [
                    'timestamp'  => gmdate( 'c' ),
                    'ip_address' => $context['ip_address'] ?? '',
                    'event_type' => $context['event_type'] ?? '',
                    'user_agent' => $context['user_agent'] ?? '',
                ],
                $context['meta'] ?? []
            ),
        ];
    }

    /**
     * Resolve a JsonPath expression
     *
     * @param string $path    JsonPath expression
     * @param array  $context Data context
     * @return mixed Resolved value
     */
    private function resolveJsonPath( string $path, array $context ): mixed {
        // Handle simple dot notation without $ prefix
        if ( strpos( $path, '$' ) !== 0 ) {
            $path = '$.' . $path;
        }

        try {
            $jsonPath = new JSONPath( $context );
            $results  = $jsonPath->find( $path )->getData();

            if ( empty( $results ) ) {
                return null;
            }

            return count( $results ) === 1 ? $results[0] : $results;
        } catch ( \Exception $e ) {
            // Try fallback dot notation
            return $this->resolveDotNotation( $path, $context );
        }
    }

    /**
     * Fallback dot notation resolver
     *
     * @param string $path    Dot notation path
     * @param array  $context Data context
     * @return mixed Resolved value
     */
    private function resolveDotNotation( string $path, array $context ): mixed {
        // Remove $. prefix
        $path = preg_replace( '/^\$\.?/', '', $path );
        $keys = explode( '.', $path );

        $value = $context;
        foreach ( $keys as $key ) {
            // Handle array access [0]
            if ( preg_match( '/^(.+)\[(\d+)\]$/', $key, $matches ) ) {
                $key   = $matches[1];
                $index = (int) $matches[2];

                if ( ! isset( $value[ $key ] ) || ! is_array( $value[ $key ] ) ) {
                    return null;
                }
                $value = $value[ $key ][ $index ] ?? null;
            } else {
                if ( ! is_array( $value ) || ! isset( $value[ $key ] ) ) {
                    return null;
                }
                $value = $value[ $key ];
            }
        }

        return $value;
    }

    /**
     * Execute a template function
     *
     * @param string $name    Function name
     * @param string $args    Arguments string
     * @param array  $context Data context
     * @return string Result
     */
    private function executeFunction( string $name, string $args, array $context ): string {
        $name = strtolower( $name );

        // Parse arguments
        $parsedArgs = $this->parseArguments( $args, $context );

        // Check custom functions first
        if ( isset( $this->customFunctions[ $name ] ) ) {
            return $this->valueToString( call_user_func( $this->customFunctions[ $name ], ...$parsedArgs ) );
        }

        // Check built-in functions
        if ( isset( self::BUILTIN_FUNCTIONS[ $name ] ) ) {
            $method = self::BUILTIN_FUNCTIONS[ $name ];
            return $this->valueToString( $this->$method( ...$parsedArgs ) );
        }

        throw new \InvalidArgumentException( "Unknown function: {$name}" );
    }

    /**
     * Parse function arguments
     *
     * @param string $args    Arguments string
     * @param array  $context Data context
     * @return array Parsed arguments
     */
    private function parseArguments( string $args, array $context ): array {
        if ( empty( trim( $args ) ) ) {
            return [];
        }

        $parsed = [];
        $parts  = str_getcsv( $args, ',' );

        foreach ( $parts as $part ) {
            $part = trim( $part );

            // String literal
            if ( preg_match( '/^["\'](.*)["\']/s', $part, $matches ) ) {
                $parsed[] = $matches[1];
            }
            // Number
            elseif ( is_numeric( $part ) ) {
                $parsed[] = strpos( $part, '.' ) !== false ? (float) $part : (int) $part;
            }
            // Boolean
            elseif ( strtolower( $part ) === 'true' ) {
                $parsed[] = true;
            } elseif ( strtolower( $part ) === 'false' ) {
                $parsed[] = false;
            }
            // Null
            elseif ( strtolower( $part ) === 'null' ) {
                $parsed[] = null;
            }
            // JsonPath reference
            elseif ( strpos( $part, '$' ) === 0 ) {
                $parsed[] = $this->resolveJsonPath( $part, $context );
            }
            // Plain string
            else {
                $parsed[] = $part;
            }
        }

        return $parsed;
    }

    /**
     * Evaluate a Symfony expression
     *
     * @param string $expression Expression to evaluate
     * @param array  $context    Data context
     * @return string Result
     */
    private function evaluateExpression( string $expression, array $context ): string {
        // Handle built-in simple expressions
        switch ( strtolower( trim( $expression ) ) ) {
            case 'now':
            case 'timestamp':
                return gmdate( 'c' );
            case 'unix_timestamp':
                return (string) time();
            case 'uuid':
                return $this->generateUUID();
        }

        // Handle date formatting
        if ( preg_match( '/^date:\s*(.+)$/', $expression, $matches ) ) {
            return gmdate( trim( $matches[1] ) );
        }

        // Handle random string
        if ( preg_match( '/^random:\s*(\d+)$/', $expression, $matches ) ) {
            return $this->generateRandom( (int) $matches[1] );
        }

        // Evaluate with Symfony ExpressionLanguage
        try {
            $result = $this->expressionLanguage->evaluate( $expression, $context );
            return $this->valueToString( $result );
        } catch ( \Exception $e ) {
            throw new \RuntimeException( "Expression evaluation failed: {$expression}" );
        }
    }

    /**
     * Convert any value to string
     *
     * @param mixed $value Value to convert
     * @return string String representation
     */
    private function valueToString( mixed $value ): string {
        if ( is_null( $value ) ) {
            return '';
        }
        if ( is_bool( $value ) ) {
            return $value ? 'true' : 'false';
        }
        if ( is_array( $value ) || is_object( $value ) ) {
            return json_encode( $value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
        }
        return (string) $value;
    }

    /**
     * Extract paths from data structure recursively
     *
     * @param mixed  $data      Data to extract from
     * @param string $prefix    Current path prefix
     * @param array  $variables Output array
     */
    private function extractDataPaths( mixed $data, string $prefix, array &$variables ): void {
        if ( ! is_array( $data ) ) {
            return;
        }

        foreach ( $data as $key => $value ) {
            $path = $prefix . '.' . $key;

            $variables[] = [
                'path'        => $path,
                'type'        => $this->getValueType( $value ),
                'example'     => $this->getExampleValue( $value ),
                'description' => ucfirst( str_replace( '_', ' ', $key ) ),
            ];

            if ( is_array( $value ) ) {
                if ( array_is_list( $value ) && ! empty( $value ) ) {
                    // Array - add wildcard and first element
                    $variables[] = [
                        'path'        => $path . '[*]',
                        'type'        => 'array',
                        'example'     => $value[0] ?? null,
                        'description' => "All items in {$key}",
                    ];
                    $this->extractDataPaths( $value[0], $path . '[0]', $variables );
                } else {
                    // Object
                    $this->extractDataPaths( $value, $path, $variables );
                }
            }
        }
    }

    /**
     * Get value type
     *
     * @param mixed $value Value to check
     * @return string Type name
     */
    private function getValueType( mixed $value ): string {
        if ( is_null( $value ) ) {
            return 'null';
        }
        if ( is_bool( $value ) ) {
            return 'boolean';
        }
        if ( is_int( $value ) || is_float( $value ) ) {
            return 'number';
        }
        if ( is_string( $value ) ) {
            return 'string';
        }
        if ( is_array( $value ) ) {
            return array_is_list( $value ) ? 'array' : 'object';
        }
        return 'unknown';
    }

    /**
     * Get example value for display
     *
     * @param mixed $value Value
     * @return mixed Example
     */
    private function getExampleValue( mixed $value ): mixed {
        if ( is_array( $value ) ) {
            return array_slice( $value, 0, 3 );
        }
        if ( is_string( $value ) && strlen( $value ) > 50 ) {
            return substr( $value, 0, 50 ) . '...';
        }
        return $value;
    }

    /**
     * Register default expression functions
     */
    private function registerDefaultFunctions(): void {
        // Add common functions to expression language
        $this->expressionLanguage->register(
            'strlen',
            fn( $str ) => sprintf( 'strlen(%s)', $str ),
            fn( $args, $str ) => strlen( $str )
        );

        $this->expressionLanguage->register(
            'strtoupper',
            fn( $str ) => sprintf( 'strtoupper(%s)', $str ),
            fn( $args, $str ) => strtoupper( $str )
        );

        $this->expressionLanguage->register(
            'strtolower',
            fn( $str ) => sprintf( 'strtolower(%s)', $str ),
            fn( $args, $str ) => strtolower( $str )
        );
    }

    // Built-in function implementations

    private function getCurrentTimestamp(): string {
        return gmdate( 'c' );
    }

    private function getUnixTimestamp(): int {
        return time();
    }

    private function generateUUID(): string {
        return sprintf(
            '%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
            mt_rand( 0, 0xffff ),
            mt_rand( 0, 0xffff ),
            mt_rand( 0, 0xffff ),
            mt_rand( 0, 0x0fff ) | 0x4000,
            mt_rand( 0, 0x3fff ) | 0x8000,
            mt_rand( 0, 0xffff ),
            mt_rand( 0, 0xffff ),
            mt_rand( 0, 0xffff )
        );
    }

    private function generateRandom( int $length = 16 ): string {
        $chars  = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789';
        $result = '';
        for ( $i = 0; $i < $length; $i++ ) {
            $result .= $chars[ random_int( 0, strlen( $chars ) - 1 ) ];
        }
        return $result;
    }

    private function formatDate( string $format = 'Y-m-d H:i:s', ?int $timestamp = null ): string {
        return gmdate( $format, $timestamp ?? time() );
    }

    private function toUppercase( string $str ): string {
        return strtoupper( $str );
    }

    private function toLowercase( string $str ): string {
        return strtolower( $str );
    }

    private function hashMD5( string $str ): string {
        return md5( $str );
    }

    private function hashSHA256( string $str ): string {
        return hash( 'sha256', $str );
    }

    private function encodeBase64( string $str ): string {
        return base64_encode( $str );
    }

    private function decodeBase64( string $str ): string {
        return base64_decode( $str ) ?: '';
    }

    private function encodeJSON( mixed $value ): string {
        return json_encode( $value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) ?: '';
    }

    private function decodeJSON( string $json ): mixed {
        return json_decode( $json, true );
    }

    private function encodeURL( string $str ): string {
        return urlencode( $str );
    }

    private function trimString( string $str, string $chars = " \t\n\r\0\x0B" ): string {
        return trim( $str, $chars );
    }

    private function substring( string $str, int $start, ?int $length = null ): string {
        return $length === null ? substr( $str, $start ) : substr( $str, $start, $length );
    }

    private function concatenate( string ...$strings ): string {
        return implode( '', $strings );
    }

    private function coalesceValues( mixed ...$values ): mixed {
        foreach ( $values as $value ) {
            if ( $value !== null && $value !== '' ) {
                return $value;
            }
        }
        return '';
    }

    private function defaultValue( mixed $value, mixed $default ): mixed {
        return ( $value === null || $value === '' ) ? $default : $value;
    }

    private function getLength( string|array $value ): int {
        return is_array( $value ) ? count( $value ) : strlen( $value );
    }

    private function getFirst( array $array ): mixed {
        return $array[0] ?? null;
    }

    private function getLast( array $array ): mixed {
        return empty( $array ) ? null : $array[ count( $array ) - 1 ];
    }

    private function joinArray( array $array, string $separator = ', ' ): string {
        return implode( $separator, $array );
    }

    private function splitString( string $str, string $separator = ',' ): array {
        return array_map( 'trim', explode( $separator, $str ) );
    }

    private function replaceString( string $str, string $search, string $replace ): string {
        return str_replace( $search, $replace, $str );
    }

    private function regexMatch( string $str, string $pattern ): array|bool {
        preg_match( $pattern, $str, $matches );
        return $matches ?: false;
    }

    private function regexReplace( string $str, string $pattern, string $replacement ): string {
        return preg_replace( $pattern, $replacement, $str ) ?? $str;
    }

    private function formatNumber( float $number, int $decimals = 2 ): string {
        return number_format( $number, $decimals );
    }

    private function formatMoney( float $amount, string $currency = 'USD' ): string {
        $symbols = [
            'USD' => '$',
            'EUR' => '€',
            'GBP' => '£',
            'JPY' => '¥',
        ];
        $symbol = $symbols[ $currency ] ?? $currency . ' ';
        return $symbol . number_format( $amount, 2 );
    }
}
