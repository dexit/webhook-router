// Core Types for Webhook Router

export interface Webhook {
  id: number;
  name: string;
  description: string;
  endpoint: string;
  secret: string;
  signature_method: SignatureMethod;
  status: WebhookStatus;
  event_types: string[];
  headers: Record<string, string>;
  payload_mapping: string;
  custom_script: string;
  retry_attempts: number;
  timeout: number;
  forward_to_url: string;
  enable_cors_proxy: boolean;
  created_at: string;
  updated_at: string;
}

export type SignatureMethod =
  | 'auto'
  | 'github'
  | 'shopify'
  | 'hubspot'
  | 'twilio'
  | 'stripe'
  | 'generic';

export type WebhookStatus = 'active' | 'inactive';

export interface WebhookLog {
  id: number;
  webhook_id: number;
  event_type: string;
  webhook_data: Record<string, unknown>;
  request_headers: Record<string, string>;
  response_data: Record<string, unknown>;
  forwarded_to: string;
  forwarding_status: string;
  forwarding_response: Record<string, unknown>;
  status: LogStatus;
  error: string;
  ip_address: string;
  user_agent: string;
  signature_valid: boolean;
  processing_time: number;
  forwarding_time: number;
  retry_count: number;
  processed_at: string;
}

export type LogStatus = 'processing' | 'success' | 'failed';

// JsonPath Template Types
export interface JsonPathVariable {
  path: string;
  description: string;
  type: 'string' | 'number' | 'boolean' | 'object' | 'array';
  example?: unknown;
}

export interface TemplateContext {
  payload: Record<string, unknown>;
  headers: Record<string, string>;
  webhook: Partial<Webhook>;
  meta: {
    timestamp: string;
    ip_address: string;
    event_type: string;
  };
}

// Autocomplete Types
export interface AutocompleteOption {
  label: string;
  value: string;
  description?: string;
  type?: string;
  icon?: string;
  category?: string;
}

export interface AutocompleteSuggestion {
  text: string;
  displayText: string;
  description?: string;
  type: 'variable' | 'function' | 'property' | 'method' | 'snippet';
  insertText?: string;
  cursorOffset?: number;
}

// PHP Function Types
export interface PHPFunction {
  name: string;
  signature: string;
  description: string;
  parameters: PHPParameter[];
  returnType: string;
  example?: string;
  category: string;
}

export interface PHPParameter {
  name: string;
  type: string;
  required: boolean;
  default?: string;
  description: string;
}

// WordPress Functions
export interface WordPressFunction extends PHPFunction {
  wpVersion?: string;
  deprecated?: boolean;
  alternativeFunction?: string;
}

// Code Editor Types
export interface EditorConfig {
  language: 'php' | 'json' | 'javascript' | 'yaml' | 'xml';
  theme: 'vs-dark' | 'light' | 'hc-black';
  readOnly?: boolean;
  minimap?: boolean;
  lineNumbers?: 'on' | 'off' | 'relative';
  wordWrap?: 'on' | 'off' | 'wordWrapColumn';
  tabSize?: number;
  insertSpaces?: boolean;
  formatOnPaste?: boolean;
  formatOnType?: boolean;
}

// Data Selection Types
export interface DataSource {
  id: string;
  name: string;
  type: DataSourceType;
  schema?: DataSchema;
  endpoint?: string;
  refreshInterval?: number;
}

export type DataSourceType =
  | 'wordpress_posts'
  | 'wordpress_users'
  | 'wordpress_options'
  | 'custom_post_type'
  | 'woocommerce_products'
  | 'woocommerce_orders'
  | 'external_api'
  | 'database_table';

export interface DataSchema {
  fields: DataField[];
  relationships?: DataRelationship[];
}

export interface DataField {
  name: string;
  type: string;
  label: string;
  required?: boolean;
  filterable?: boolean;
  sortable?: boolean;
  searchable?: boolean;
}

export interface DataRelationship {
  name: string;
  type: 'hasOne' | 'hasMany' | 'belongsTo' | 'belongsToMany';
  relatedSource: string;
  foreignKey: string;
  localKey: string;
}

// Block Types (Enhanced Blocks like datamachine)
export interface Block {
  id: string;
  type: BlockType;
  title: string;
  description?: string;
  config: Record<string, unknown>;
  position: { x: number; y: number };
  connections: BlockConnection[];
}

export type BlockType =
  | 'trigger'
  | 'condition'
  | 'transform'
  | 'action'
  | 'filter'
  | 'loop'
  | 'merge'
  | 'split'
  | 'delay'
  | 'webhook_receive'
  | 'webhook_forward'
  | 'custom_script'
  | 'api_call'
  | 'data_lookup'
  | 'data_write';

export interface BlockConnection {
  sourceBlockId: string;
  sourcePort: string;
  targetBlockId: string;
  targetPort: string;
  label?: string;
}

// Mapping Rule Types
export interface MappingRule {
  id: string;
  sourcePath: string;
  targetPath: string;
  transform?: TransformFunction;
  condition?: string;
  defaultValue?: unknown;
}

export type TransformFunction =
  | 'uppercase'
  | 'lowercase'
  | 'trim'
  | 'json_encode'
  | 'json_decode'
  | 'base64_encode'
  | 'base64_decode'
  | 'md5'
  | 'sha256'
  | 'date_format'
  | 'number_format'
  | 'custom';

// Example/Demo Types
export interface WebhookExample {
  id: string;
  name: string;
  description: string;
  category: ExampleCategory;
  webhook: Partial<Webhook>;
  samplePayload: Record<string, unknown>;
  expectedOutput?: Record<string, unknown>;
}

export type ExampleCategory =
  | 'github'
  | 'stripe'
  | 'shopify'
  | 'twilio'
  | 'slack'
  | 'hubspot'
  | 'custom';

// API Response Types
export interface ApiResponse<T> {
  success: boolean;
  data: T;
  message?: string;
  error?: string;
  meta?: {
    page?: number;
    per_page?: number;
    total?: number;
    total_pages?: number;
  };
}

// Settings Types
export interface PluginSettings {
  enable_rate_limiting: boolean;
  rate_limit_requests: number;
  default_retry_attempts: number;
  log_retention_days: number;
  enable_debug: boolean;
  admin_email_notifications: boolean;
  require_signature: boolean;
  cache_enabled: boolean;
  cache_ttl: number;
  queue_batch_size: number;
  enable_forwarding: boolean;
  enable_cors_proxy: boolean;
  cors_proxy_url: string;
}

// Form State Types
export interface FormState {
  isDirty: boolean;
  isSubmitting: boolean;
  isValidating: boolean;
  errors: Record<string, string>;
  touched: Record<string, boolean>;
}

// Global Window Extensions
declare global {
  interface Window {
    webhookRouterData: {
      ajaxUrl: string;
      restUrl: string;
      nonce: string;
      webhookId?: number;
      mode: 'add' | 'edit';
      examples: WebhookExample[];
      phpFunctions: PHPFunction[];
      wpFunctions: WordPressFunction[];
    };
    wp: {
      element: typeof import('@wordpress/element');
      components: unknown;
      data: unknown;
      apiFetch: <T>(options: { path: string; method?: string; data?: unknown }) => Promise<T>;
    };
  }
}

export {};
