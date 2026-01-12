import React, { useState, useCallback, useMemo } from 'react';
import { FileJson, Upload, Download, RefreshCw, Trash2, Check, Copy, ChevronDown } from 'lucide-react';
import toast from 'react-hot-toast';
import { MonacoCodeEditor } from '@/components/CodeEditor/MonacoEditor';
import { extractVariablesFromData } from '@/utils/jsonpath';
import type { JsonPathVariable } from '@/types';
import './SamplePayloadEditor.scss';

interface SamplePayloadEditorProps {
  value: Record<string, unknown>;
  onChange: (value: Record<string, unknown>) => void;
}

// Pre-built sample payloads
const SAMPLE_PAYLOADS = {
  github_push: {
    name: 'GitHub Push Event',
    payload: {
      ref: 'refs/heads/main',
      repository: {
        id: 123456789,
        name: 'my-repo',
        full_name: 'owner/my-repo',
        html_url: 'https://github.com/owner/my-repo',
        default_branch: 'main'
      },
      pusher: {
        name: 'username',
        email: 'user@example.com'
      },
      sender: {
        login: 'username',
        id: 1234567,
        avatar_url: 'https://avatars.githubusercontent.com/u/1234567'
      },
      commits: [
        {
          id: 'abc123def456',
          message: 'Update README.md',
          timestamp: '2024-01-15T10:30:00Z',
          author: {
            name: 'John Doe',
            email: 'john@example.com'
          }
        }
      ],
      head_commit: {
        id: 'abc123def456',
        message: 'Update README.md',
        timestamp: '2024-01-15T10:30:00Z'
      }
    }
  },
  stripe_payment: {
    name: 'Stripe Payment Intent',
    payload: {
      id: 'evt_1234567890',
      type: 'payment_intent.succeeded',
      data: {
        object: {
          id: 'pi_1234567890',
          amount: 2000,
          currency: 'usd',
          status: 'succeeded',
          customer: 'cus_1234567890',
          payment_method: 'pm_1234567890',
          metadata: {
            order_id: '12345'
          },
          charges: {
            data: [
              {
                id: 'ch_1234567890',
                amount: 2000,
                receipt_url: 'https://pay.stripe.com/receipts/...'
              }
            ]
          }
        }
      },
      created: 1705320600
    }
  },
  shopify_order: {
    name: 'Shopify Order Created',
    payload: {
      id: 820982911946154508,
      email: 'jon@example.com',
      created_at: '2024-01-15T14:30:00-05:00',
      updated_at: '2024-01-15T14:30:00-05:00',
      total_price: '199.00',
      subtotal_price: '179.00',
      total_tax: '20.00',
      currency: 'USD',
      financial_status: 'paid',
      customer: {
        id: 115310627314723954,
        email: 'jon@example.com',
        first_name: 'Jon',
        last_name: 'Snow'
      },
      line_items: [
        {
          id: 866550311766439020,
          title: 'IPod Nano - 8GB',
          quantity: 1,
          price: '179.00',
          sku: 'IPOD2008PINK'
        }
      ],
      shipping_address: {
        first_name: 'Jon',
        last_name: 'Snow',
        address1: '123 Main St',
        city: 'Winterfell',
        zip: '12345',
        country: 'United States'
      }
    }
  },
  woocommerce_order: {
    name: 'WooCommerce Order',
    payload: {
      id: 727,
      status: 'processing',
      currency: 'USD',
      date_created: '2024-01-15T14:30:00',
      total: '99.00',
      customer_id: 2,
      billing: {
        first_name: 'John',
        last_name: 'Doe',
        email: 'john@example.com',
        phone: '555-1234',
        address_1: '123 Main St',
        city: 'San Francisco',
        state: 'CA',
        postcode: '94105',
        country: 'US'
      },
      shipping: {
        first_name: 'John',
        last_name: 'Doe',
        address_1: '123 Main St',
        city: 'San Francisco',
        state: 'CA',
        postcode: '94105',
        country: 'US'
      },
      line_items: [
        {
          id: 315,
          name: 'Product Name',
          product_id: 93,
          quantity: 2,
          subtotal: '99.00',
          total: '99.00'
        }
      ],
      meta_data: [
        {
          key: '_order_source',
          value: 'web'
        }
      ]
    }
  },
  slack_event: {
    name: 'Slack Message Event',
    payload: {
      token: 'verification-token',
      team_id: 'T123ABC456',
      event: {
        type: 'message',
        channel: 'C123ABC456',
        user: 'U123ABC456',
        text: 'Hello, world!',
        ts: '1705320600.000100',
        event_ts: '1705320600.000100',
        channel_type: 'channel'
      },
      type: 'event_callback',
      event_id: 'Ev123ABC456',
      event_time: 1705320600
    }
  },
  custom: {
    name: 'Custom Payload',
    payload: {
      action: 'custom_event',
      data: {
        id: 1,
        name: 'Example',
        attributes: {
          key1: 'value1',
          key2: 123,
          key3: true
        },
        items: ['item1', 'item2', 'item3']
      },
      timestamp: new Date().toISOString()
    }
  }
};

export const SamplePayloadEditor: React.FC<SamplePayloadEditorProps> = ({
  value,
  onChange
}) => {
  const [jsonString, setJsonString] = useState(JSON.stringify(value, null, 2));
  const [parseError, setParseError] = useState<string | null>(null);
  const [showTemplates, setShowTemplates] = useState(false);
  const [copiedPath, setCopiedPath] = useState<string | null>(null);

  // Extract available variables from payload
  const extractedVariables = useMemo(() => {
    return extractVariablesFromData(value, '$.payload');
  }, [value]);

  // Handle JSON change from editor
  const handleJsonChange = useCallback((newValue: string) => {
    setJsonString(newValue);
    try {
      const parsed = JSON.parse(newValue);
      setParseError(null);
      onChange(parsed);
    } catch (error) {
      setParseError((error as Error).message);
    }
  }, [onChange]);

  // Load template
  const loadTemplate = useCallback((templateKey: keyof typeof SAMPLE_PAYLOADS) => {
    const template = SAMPLE_PAYLOADS[templateKey];
    const json = JSON.stringify(template.payload, null, 2);
    setJsonString(json);
    setParseError(null);
    onChange(template.payload);
    setShowTemplates(false);
    toast.success(`Loaded ${template.name}`);
  }, [onChange]);

  // Clear payload
  const clearPayload = useCallback(() => {
    const empty = {};
    setJsonString(JSON.stringify(empty, null, 2));
    setParseError(null);
    onChange(empty);
    toast.success('Payload cleared');
  }, [onChange]);

  // Import from file
  const handleImport = useCallback(() => {
    const input = document.createElement('input');
    input.type = 'file';
    input.accept = '.json';
    input.onchange = async (e) => {
      const file = (e.target as HTMLInputElement).files?.[0];
      if (!file) return;

      try {
        const text = await file.text();
        const parsed = JSON.parse(text);
        setJsonString(JSON.stringify(parsed, null, 2));
        setParseError(null);
        onChange(parsed);
        toast.success('Payload imported');
      } catch (error) {
        toast.error('Invalid JSON file');
      }
    };
    input.click();
  }, [onChange]);

  // Export to file
  const handleExport = useCallback(() => {
    const blob = new Blob([jsonString], { type: 'application/json' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = 'webhook-payload.json';
    a.click();
    URL.revokeObjectURL(url);
    toast.success('Payload exported');
  }, [jsonString]);

  // Copy variable path
  const copyPath = useCallback(async (path: string) => {
    try {
      await navigator.clipboard.writeText(`{{${path}}}`);
      setCopiedPath(path);
      setTimeout(() => setCopiedPath(null), 2000);
      toast.success('Path copied');
    } catch {
      toast.error('Failed to copy');
    }
  }, []);

  return (
    <div className="sample-payload-editor">
      <div className="editor-header">
        <div className="header-title">
          <FileJson size={16} />
          <span>Sample Payload</span>
        </div>
        <div className="header-actions">
          <button className="btn-icon" onClick={handleImport} title="Import JSON">
            <Upload size={14} />
          </button>
          <button className="btn-icon" onClick={handleExport} title="Export JSON">
            <Download size={14} />
          </button>
          <button className="btn-icon" onClick={clearPayload} title="Clear">
            <Trash2 size={14} />
          </button>
        </div>
      </div>

      <div className="template-selector">
        <button
          className="template-trigger"
          onClick={() => setShowTemplates(!showTemplates)}
        >
          <span>Load Template</span>
          <ChevronDown size={14} className={showTemplates ? 'rotated' : ''} />
        </button>

        {showTemplates && (
          <div className="template-dropdown">
            {Object.entries(SAMPLE_PAYLOADS).map(([key, template]) => (
              <button
                key={key}
                className="template-option"
                onClick={() => loadTemplate(key as keyof typeof SAMPLE_PAYLOADS)}
              >
                {template.name}
              </button>
            ))}
          </div>
        )}
      </div>

      <div className="json-editor">
        <MonacoCodeEditor
          id="sample_payload"
          value={jsonString}
          onChange={handleJsonChange}
          language="json"
          height={250}
          enableJsonPathAutocomplete={false}
          enablePHPAutocomplete={false}
        />
        {parseError && (
          <div className="parse-error">
            <span>JSON Error: {parseError}</span>
          </div>
        )}
      </div>

      {extractedVariables.length > 0 && (
        <div className="extracted-variables">
          <div className="variables-header">
            <span>Available Variables ({extractedVariables.length})</span>
          </div>
          <div className="variables-list">
            {extractedVariables.slice(0, 15).map((variable) => (
              <div key={variable.path} className="variable-item">
                <code className="variable-path">{variable.path}</code>
                <span className={`variable-type type-${variable.type}`}>{variable.type}</span>
                <button
                  className="copy-btn"
                  onClick={() => copyPath(variable.path)}
                  title="Copy as template variable"
                >
                  {copiedPath === variable.path ? <Check size={12} /> : <Copy size={12} />}
                </button>
              </div>
            ))}
            {extractedVariables.length > 15 && (
              <div className="variables-more">
                +{extractedVariables.length - 15} more variables
              </div>
            )}
          </div>
        </div>
      )}
    </div>
  );
};

export default SamplePayloadEditor;
