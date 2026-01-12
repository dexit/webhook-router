import React, { useEffect, useState } from 'react';
import { useWebhookStore } from '@/stores/webhookStore';
import { useEditorStore } from '@/stores/editorStore';
import { useWebhook, useSettings } from '@/hooks/useApi';
import { WebhookEditForm } from '@/components/WebhookForm/WebhookEditForm';
import { PHP_BUILTIN_FUNCTIONS, WORDPRESS_FUNCTIONS } from '@/utils/phpAutocomplete';
import { Loader2, AlertCircle } from 'lucide-react';
import type { Webhook } from '@/types';
import './App.scss';

export const App: React.FC = () => {
  const [initialized, setInitialized] = useState(false);

  const { webhookId, mode } = window.webhookRouterData || { webhookId: 0, mode: 'add' };

  const { setCurrentWebhook, setSamplePayload, setSettings } = useWebhookStore();
  const { setPHPFunctions, setWPFunctions } = useEditorStore();

  // Load webhook data if editing
  const {
    data: webhook,
    isLoading: isLoadingWebhook,
    error: webhookError
  } = useWebhook(webhookId || 0);

  // Load settings
  const {
    data: settings,
    isLoading: isLoadingSettings
  } = useSettings();

  // Initialize stores
  useEffect(() => {
    // Load PHP/WP functions for autocomplete
    setPHPFunctions(PHP_BUILTIN_FUNCTIONS);
    setWPFunctions(WORDPRESS_FUNCTIONS);

    // Load default sample payload
    setSamplePayload({
      action: 'webhook.received',
      data: {
        id: 123,
        name: 'Example Event',
        timestamp: new Date().toISOString()
      }
    });

    setInitialized(true);
  }, [setPHPFunctions, setWPFunctions, setSamplePayload]);

  // Set current webhook when loaded
  useEffect(() => {
    if (webhook) {
      setCurrentWebhook(webhook);
    } else if (mode === 'add') {
      setCurrentWebhook({});
    }
  }, [webhook, mode, setCurrentWebhook]);

  // Set settings when loaded
  useEffect(() => {
    if (settings) {
      setSettings(settings);
    }
  }, [settings, setSettings]);

  // Handle save
  const handleSave = (savedWebhook: Webhook) => {
    if (mode === 'add') {
      // Redirect to edit page after creation
      window.location.href = `${window.location.pathname}?page=webhook-router-edit&id=${savedWebhook.id}`;
    }
  };

  // Handle delete
  const handleDelete = () => {
    window.location.href = `${window.location.pathname}?page=webhook-router`;
  };

  // Show loading state
  if (!initialized || isLoadingWebhook || isLoadingSettings) {
    return (
      <div className="webhook-router-app loading">
        <div className="loading-spinner">
          <Loader2 size={32} className="spin" />
          <span>Loading...</span>
        </div>
      </div>
    );
  }

  // Show error state
  if (webhookError && mode === 'edit') {
    return (
      <div className="webhook-router-app error">
        <div className="error-container">
          <AlertCircle size={48} />
          <h2>Error Loading Webhook</h2>
          <p>{(webhookError as Error).message}</p>
          <a href={`${window.location.pathname}?page=webhook-router`} className="btn btn-primary">
            Back to Webhooks
          </a>
        </div>
      </div>
    );
  }

  return (
    <div className="webhook-router-app">
      <WebhookEditForm
        webhookId={webhookId}
        mode={mode as 'add' | 'edit'}
        onSave={handleSave}
        onDelete={handleDelete}
      />
    </div>
  );
};

export default App;
