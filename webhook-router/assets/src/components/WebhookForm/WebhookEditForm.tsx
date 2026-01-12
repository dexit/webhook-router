import React, { useState, useCallback, useEffect } from 'react';
import { useForm, Controller } from 'react-hook-form';
import toast from 'react-hot-toast';
import {
  Save,
  Play,
  Trash2,
  Copy,
  RefreshCw,
  ChevronDown,
  ChevronRight,
  Settings,
  Shield,
  Forward,
  Code,
  Zap,
  FileJson,
  Clock,
  AlertCircle,
  CheckCircle,
  Info
} from 'lucide-react';
import { useWebhookStore } from '@/stores/webhookStore';
import { useCreateWebhook, useUpdateWebhook, useDeleteWebhook, useTestWebhook } from '@/hooks/useApi';
import { MonacoCodeEditor } from '@/components/CodeEditor/MonacoEditor';
import { JsonPathPicker } from '@/components/VariablePicker/JsonPathPicker';
import { AdvancedDataSelector } from '@/components/DataSelector/AdvancedDataSelector';
import { SamplePayloadEditor } from './SamplePayloadEditor';
import type { Webhook, SignatureMethod } from '@/types';
import './WebhookEditForm.scss';

interface WebhookEditFormProps {
  webhookId?: number;
  mode: 'add' | 'edit';
  onSave?: (webhook: Webhook) => void;
  onDelete?: () => void;
}

interface FormValues {
  name: string;
  description: string;
  endpoint: string;
  secret: string;
  signature_method: SignatureMethod;
  status: 'active' | 'inactive';
  event_types: string;
  forward_to_url: string;
  enable_cors_proxy: boolean;
  payload_mapping: string;
  custom_script: string;
  retry_attempts: number;
  timeout: number;
  headers: Array<{ key: string; value: string }>;
}

const SIGNATURE_METHODS: Array<{ value: SignatureMethod; label: string; description: string }> = [
  { value: 'auto', label: 'Auto-detect', description: 'Automatically detect signature format' },
  { value: 'github', label: 'GitHub', description: 'X-Hub-Signature-256 header' },
  { value: 'shopify', label: 'Shopify', description: 'X-Shopify-Hmac-SHA256 header' },
  { value: 'stripe', label: 'Stripe', description: 'Stripe-Signature header' },
  { value: 'hubspot', label: 'HubSpot', description: 'X-HubSpot-Signature header' },
  { value: 'twilio', label: 'Twilio', description: 'X-Twilio-Signature header' },
  { value: 'generic', label: 'Generic HMAC', description: 'Standard HMAC-SHA256' }
];

export const WebhookEditForm: React.FC<WebhookEditFormProps> = ({
  webhookId,
  mode,
  onSave,
  onDelete
}) => {
  const [expandedSections, setExpandedSections] = useState<Set<string>>(
    new Set(['basic', 'security', 'forwarding'])
  );
  const [showVariablePicker, setShowVariablePicker] = useState(false);
  const [activeEditorId, setActiveEditorId] = useState<string | null>(null);
  const [isTesting, setIsTesting] = useState(false);
  const [testResult, setTestResult] = useState<{ success: boolean; message: string } | null>(null);

  const { currentWebhook, setCurrentWebhook, setSamplePayload, samplePayload } = useWebhookStore();
  const createWebhook = useCreateWebhook();
  const updateWebhook = useUpdateWebhook();
  const deleteWebhook = useDeleteWebhook();
  const testWebhook = useTestWebhook();

  const isNew = mode === 'add';

  const {
    register,
    handleSubmit,
    control,
    watch,
    setValue,
    formState: { errors, isDirty, isSubmitting }
  } = useForm<FormValues>({
    defaultValues: {
      name: currentWebhook?.name || '',
      description: currentWebhook?.description || '',
      endpoint: currentWebhook?.endpoint || '',
      secret: currentWebhook?.secret || '',
      signature_method: currentWebhook?.signature_method || 'auto',
      status: currentWebhook?.status || 'active',
      event_types: currentWebhook?.event_types?.join(', ') || '',
      forward_to_url: currentWebhook?.forward_to_url || '',
      enable_cors_proxy: currentWebhook?.enable_cors_proxy || false,
      payload_mapping: currentWebhook?.payload_mapping || '',
      custom_script: currentWebhook?.custom_script || '',
      retry_attempts: currentWebhook?.retry_attempts ?? 3,
      timeout: currentWebhook?.timeout ?? 30,
      headers: Object.entries(currentWebhook?.headers || {}).map(([key, value]) => ({ key, value }))
    }
  });

  const watchedEndpoint = watch('endpoint');

  // Toggle section
  const toggleSection = useCallback((sectionId: string) => {
    setExpandedSections(prev => {
      const next = new Set(prev);
      if (next.has(sectionId)) {
        next.delete(sectionId);
      } else {
        next.add(sectionId);
      }
      return next;
    });
  }, []);

  // Generate secret key
  const generateSecret = useCallback(() => {
    const chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789';
    let secret = '';
    for (let i = 0; i < 32; i++) {
      secret += chars.charAt(Math.floor(Math.random() * chars.length));
    }
    setValue('secret', secret, { shouldDirty: true });
    toast.success('Secret key generated');
  }, [setValue]);

  // Copy URL to clipboard
  const copyEndpointUrl = useCallback(async () => {
    const baseUrl = window.webhookRouterData?.restUrl || '/wp-json/webhook-router/v1';
    const url = `${window.location.origin}${baseUrl}/receive/${watchedEndpoint}`;
    try {
      await navigator.clipboard.writeText(url);
      toast.success('URL copied to clipboard');
    } catch {
      toast.error('Failed to copy URL');
    }
  }, [watchedEndpoint]);

  // Handle form submission
  const onSubmit = async (data: FormValues) => {
    try {
      const webhookData: Partial<Webhook> = {
        name: data.name,
        description: data.description,
        endpoint: data.endpoint,
        secret: data.secret,
        signature_method: data.signature_method,
        status: data.status,
        event_types: data.event_types.split(',').map(s => s.trim()).filter(Boolean),
        forward_to_url: data.forward_to_url,
        enable_cors_proxy: data.enable_cors_proxy,
        payload_mapping: data.payload_mapping,
        custom_script: data.custom_script,
        retry_attempts: data.retry_attempts,
        timeout: data.timeout,
        headers: Object.fromEntries(
          data.headers
            .filter(h => h.key && h.value)
            .map(h => [h.key, h.value])
        )
      };

      let savedWebhook: Webhook;

      if (isNew) {
        savedWebhook = await createWebhook.mutateAsync(webhookData);
        toast.success('Webhook created successfully');
      } else {
        savedWebhook = await updateWebhook.mutateAsync({ id: webhookId!, ...webhookData });
        toast.success('Webhook updated successfully');
      }

      onSave?.(savedWebhook);
    } catch (error) {
      toast.error(`Failed to save webhook: ${(error as Error).message}`);
    }
  };

  // Handle test
  const handleTest = async () => {
    if (!webhookId) return;

    setIsTesting(true);
    setTestResult(null);

    try {
      const result = await testWebhook.mutateAsync({
        id: webhookId,
        payload: samplePayload
      });
      setTestResult({
        success: result.success,
        message: result.success ? 'Webhook test successful!' : 'Webhook test failed'
      });
      toast.success('Test completed');
    } catch (error) {
      setTestResult({
        success: false,
        message: (error as Error).message
      });
      toast.error('Test failed');
    } finally {
      setIsTesting(false);
    }
  };

  // Handle delete
  const handleDelete = async () => {
    if (!webhookId) return;

    if (!window.confirm('Are you sure you want to delete this webhook? This action cannot be undone.')) {
      return;
    }

    try {
      await deleteWebhook.mutateAsync(webhookId);
      toast.success('Webhook deleted');
      onDelete?.();
    } catch (error) {
      toast.error(`Failed to delete webhook: ${(error as Error).message}`);
    }
  };

  // Insert variable at cursor
  const handleInsertVariable = useCallback((variable: string) => {
    if (activeEditorId) {
      const event = new CustomEvent('insert-variable', {
        detail: { editorId: activeEditorId, variable }
      });
      window.dispatchEvent(event);
    }
    setShowVariablePicker(false);
  }, [activeEditorId]);

  // Section component
  const Section: React.FC<{
    id: string;
    title: string;
    icon: React.ReactNode;
    children: React.ReactNode;
    badge?: string;
  }> = ({ id, title, icon, children, badge }) => {
    const isExpanded = expandedSections.has(id);

    return (
      <div className={`form-section ${isExpanded ? 'expanded' : ''}`}>
        <div className="section-header" onClick={() => toggleSection(id)}>
          <div className="section-title">
            {isExpanded ? <ChevronDown size={16} /> : <ChevronRight size={16} />}
            <span className="section-icon">{icon}</span>
            <span>{title}</span>
          </div>
          {badge && <span className="section-badge">{badge}</span>}
        </div>
        {isExpanded && <div className="section-content">{children}</div>}
      </div>
    );
  };

  return (
    <form onSubmit={handleSubmit(onSubmit)} className="webhook-edit-form">
      <div className="form-header">
        <h1>{isNew ? 'Create New Webhook' : 'Edit Webhook'}</h1>
        <div className="form-actions">
          {!isNew && (
            <>
              <button
                type="button"
                className="btn btn-secondary"
                onClick={handleTest}
                disabled={isTesting}
              >
                {isTesting ? <RefreshCw size={16} className="spin" /> : <Play size={16} />}
                Test
              </button>
              <button
                type="button"
                className="btn btn-danger"
                onClick={handleDelete}
              >
                <Trash2 size={16} />
                Delete
              </button>
            </>
          )}
          <button
            type="submit"
            className="btn btn-primary"
            disabled={isSubmitting || !isDirty}
          >
            {isSubmitting ? <RefreshCw size={16} className="spin" /> : <Save size={16} />}
            {isNew ? 'Create Webhook' : 'Save Changes'}
          </button>
        </div>
      </div>

      {testResult && (
        <div className={`test-result ${testResult.success ? 'success' : 'error'}`}>
          {testResult.success ? <CheckCircle size={16} /> : <AlertCircle size={16} />}
          {testResult.message}
        </div>
      )}

      <div className="form-body">
        <div className="form-main">
          {/* Basic Settings */}
          <Section id="basic" title="Basic Settings" icon={<Settings size={16} />}>
            <div className="form-row">
              <div className="form-group">
                <label htmlFor="name">
                  Name <span className="required">*</span>
                </label>
                <input
                  {...register('name', { required: 'Name is required' })}
                  type="text"
                  id="name"
                  placeholder="My Webhook"
                  className={errors.name ? 'error' : ''}
                />
                {errors.name && <span className="error-message">{errors.name.message}</span>}
              </div>
            </div>

            <div className="form-row">
              <div className="form-group">
                <label htmlFor="description">Description</label>
                <textarea
                  {...register('description')}
                  id="description"
                  rows={2}
                  placeholder="Optional description of this webhook"
                />
              </div>
            </div>

            <div className="form-row">
              <div className="form-group">
                <label htmlFor="endpoint">
                  Endpoint Slug <span className="required">*</span>
                </label>
                <div className="input-with-action">
                  <input
                    {...register('endpoint', {
                      required: 'Endpoint is required',
                      pattern: {
                        value: /^[a-z0-9-]+$/,
                        message: 'Only lowercase letters, numbers, and hyphens allowed'
                      }
                    })}
                    type="text"
                    id="endpoint"
                    placeholder="my-webhook"
                    className={errors.endpoint ? 'error' : ''}
                    disabled={!isNew}
                  />
                  {!isNew && watchedEndpoint && (
                    <button type="button" className="btn-icon" onClick={copyEndpointUrl}>
                      <Copy size={14} />
                    </button>
                  )}
                </div>
                {errors.endpoint && <span className="error-message">{errors.endpoint.message}</span>}
                {!isNew && watchedEndpoint && (
                  <div className="endpoint-url">
                    <code>{`${window.location.origin}/wp-json/webhook-router/v1/receive/${watchedEndpoint}`}</code>
                  </div>
                )}
              </div>
            </div>

            <div className="form-row">
              <div className="form-group">
                <label htmlFor="status">Status</label>
                <select {...register('status')} id="status">
                  <option value="active">Active</option>
                  <option value="inactive">Inactive</option>
                </select>
              </div>
            </div>
          </Section>

          {/* Security Settings */}
          <Section id="security" title="Security" icon={<Shield size={16} />}>
            <div className="form-row">
              <div className="form-group">
                <label htmlFor="secret">
                  Secret Key <span className="required">*</span>
                </label>
                <div className="input-with-action">
                  <input
                    {...register('secret', {
                      required: 'Secret key is required',
                      minLength: { value: 16, message: 'Minimum 16 characters' }
                    })}
                    type="text"
                    id="secret"
                    placeholder="Enter or generate a secret key"
                    className={errors.secret ? 'error' : ''}
                  />
                  <button type="button" className="btn-secondary-small" onClick={generateSecret}>
                    Generate
                  </button>
                </div>
                {errors.secret && <span className="error-message">{errors.secret.message}</span>}
                <span className="helper-text">Used for HMAC signature verification</span>
              </div>
            </div>

            <div className="form-row">
              <div className="form-group">
                <label htmlFor="signature_method">Signature Method</label>
                <select {...register('signature_method')} id="signature_method">
                  {SIGNATURE_METHODS.map(method => (
                    <option key={method.value} value={method.value}>
                      {method.label} - {method.description}
                    </option>
                  ))}
                </select>
              </div>
            </div>
          </Section>

          {/* Event Filtering */}
          <Section id="events" title="Event Filtering" icon={<Zap size={16} />}>
            <div className="form-row">
              <div className="form-group">
                <label htmlFor="event_types">Event Types</label>
                <input
                  {...register('event_types')}
                  type="text"
                  id="event_types"
                  placeholder="push, pull_request, issues (comma-separated)"
                />
                <span className="helper-text">
                  Leave empty to accept all events. Common events: push, pull_request, issues,
                  order.created, customer.created
                </span>
              </div>
            </div>
          </Section>

          {/* Forwarding Settings */}
          <Section id="forwarding" title="Forwarding" icon={<Forward size={16} />}>
            <div className="form-row">
              <div className="form-group">
                <label htmlFor="forward_to_url">Forward To URL</label>
                <input
                  {...register('forward_to_url', {
                    pattern: {
                      value: /^(https?:\/\/.*)?$/,
                      message: 'Must be a valid URL'
                    }
                  })}
                  type="url"
                  id="forward_to_url"
                  placeholder="https://api.example.com/webhook"
                  className={errors.forward_to_url ? 'error' : ''}
                />
                {errors.forward_to_url && (
                  <span className="error-message">{errors.forward_to_url.message}</span>
                )}
                <span className="helper-text">
                  Forward received webhooks to this URL. Supports JsonPath templates: {'{{$.payload.id}}'}
                </span>
              </div>
            </div>

            <div className="form-row">
              <div className="form-group checkbox-group">
                <label>
                  <input {...register('enable_cors_proxy')} type="checkbox" />
                  Enable CORS Proxy
                </label>
                <span className="helper-text">Use a CORS proxy to bypass cross-origin restrictions</span>
              </div>
            </div>

            {/* Custom Headers */}
            <div className="form-row">
              <div className="form-group">
                <label>Custom Headers</label>
                <Controller
                  name="headers"
                  control={control}
                  render={({ field }) => (
                    <div className="headers-list">
                      {field.value.map((header, index) => (
                        <div key={index} className="header-row">
                          <input
                            type="text"
                            placeholder="Header name"
                            value={header.key}
                            onChange={(e) => {
                              const newHeaders = [...field.value];
                              newHeaders[index] = { ...newHeaders[index], key: e.target.value };
                              field.onChange(newHeaders);
                            }}
                          />
                          <input
                            type="text"
                            placeholder="Header value (supports {{$.payload.token}})"
                            value={header.value}
                            onChange={(e) => {
                              const newHeaders = [...field.value];
                              newHeaders[index] = { ...newHeaders[index], value: e.target.value };
                              field.onChange(newHeaders);
                            }}
                          />
                          <button
                            type="button"
                            className="btn-icon-danger"
                            onClick={() => {
                              const newHeaders = field.value.filter((_, i) => i !== index);
                              field.onChange(newHeaders);
                            }}
                          >
                            <Trash2 size={14} />
                          </button>
                        </div>
                      ))}
                      <button
                        type="button"
                        className="btn-secondary-small"
                        onClick={() => field.onChange([...field.value, { key: '', value: '' }])}
                      >
                        Add Header
                      </button>
                    </div>
                  )}
                />
              </div>
            </div>
          </Section>

          {/* Payload Transformation */}
          <Section id="transform" title="Payload Transformation" icon={<FileJson size={16} />}>
            <div className="form-row">
              <div className="form-group">
                <label>Mapping Rules</label>
                <div className="editor-toolbar">
                  <button
                    type="button"
                    className="btn-tool"
                    onClick={() => {
                      setActiveEditorId('payload_mapping');
                      setShowVariablePicker(true);
                    }}
                  >
                    Insert Variable
                  </button>
                </div>
                <Controller
                  name="payload_mapping"
                  control={control}
                  render={({ field }) => (
                    <MonacoCodeEditor
                      id="payload_mapping"
                      value={field.value}
                      onChange={field.onChange}
                      language="yaml"
                      height={200}
                      placeholder="target_field => {{$.payload.source_field}}"
                      enableJsonPathAutocomplete={true}
                      enablePHPAutocomplete={false}
                    />
                  )}
                />
                <span className="helper-text">
                  Transform payload before forwarding. Format: target_path =&gt; source_path
                </span>
              </div>
            </div>
          </Section>

          {/* Custom Script */}
          <Section id="script" title="Custom PHP Script" icon={<Code size={16} />} badge="Advanced">
            <div className="form-row">
              <div className="form-group">
                <div className="editor-toolbar">
                  <button
                    type="button"
                    className="btn-tool"
                    onClick={() => {
                      setActiveEditorId('custom_script');
                      setShowVariablePicker(true);
                    }}
                  >
                    Insert Variable
                  </button>
                  <span className="toolbar-info">
                    <Info size={12} />
                    Available: $payload, $webhook, $headers, $event_type
                  </span>
                </div>
                <Controller
                  name="custom_script"
                  control={control}
                  render={({ field }) => (
                    <MonacoCodeEditor
                      id="custom_script"
                      value={field.value}
                      onChange={field.onChange}
                      language="php"
                      height={300}
                      placeholder="// Process webhook data here&#10;// Available: $payload, $webhook, $headers"
                      enableJsonPathAutocomplete={true}
                      enablePHPAutocomplete={true}
                    />
                  )}
                />
              </div>
            </div>
          </Section>

          {/* Processing Settings */}
          <Section id="processing" title="Processing Settings" icon={<Clock size={16} />}>
            <div className="form-row two-columns">
              <div className="form-group">
                <label htmlFor="retry_attempts">Retry Attempts</label>
                <input
                  {...register('retry_attempts', {
                    valueAsNumber: true,
                    min: { value: 0, message: 'Minimum 0' },
                    max: { value: 10, message: 'Maximum 10' }
                  })}
                  type="number"
                  id="retry_attempts"
                  min={0}
                  max={10}
                />
                {errors.retry_attempts && (
                  <span className="error-message">{errors.retry_attempts.message}</span>
                )}
              </div>

              <div className="form-group">
                <label htmlFor="timeout">Timeout (seconds)</label>
                <input
                  {...register('timeout', {
                    valueAsNumber: true,
                    min: { value: 5, message: 'Minimum 5 seconds' },
                    max: { value: 300, message: 'Maximum 300 seconds' }
                  })}
                  type="number"
                  id="timeout"
                  min={5}
                  max={300}
                />
                {errors.timeout && (
                  <span className="error-message">{errors.timeout.message}</span>
                )}
              </div>
            </div>
          </Section>
        </div>

        {/* Sidebar */}
        <div className="form-sidebar">
          <SamplePayloadEditor
            value={samplePayload}
            onChange={setSamplePayload}
          />
        </div>
      </div>

      {/* Variable Picker Modal */}
      {showVariablePicker && (
        <div className="modal-overlay" onClick={() => setShowVariablePicker(false)}>
          <div className="modal-content" onClick={(e) => e.stopPropagation()}>
            <JsonPathPicker
              onSelect={handleInsertVariable}
              onClose={() => setShowVariablePicker(false)}
              showBuiltins={true}
            />
          </div>
        </div>
      )}
    </form>
  );
};

export default WebhookEditForm;
