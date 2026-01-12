import { create } from 'zustand';
import { immer } from 'zustand/middleware/immer';
import type { Webhook, WebhookLog, FormState, PluginSettings } from '@/types';

interface WebhookState {
  // Current webhook being edited
  currentWebhook: Partial<Webhook> | null;
  originalWebhook: Partial<Webhook> | null;

  // Lists
  webhooks: Webhook[];
  logs: WebhookLog[];

  // UI State
  isLoading: boolean;
  isSaving: boolean;
  activeTab: string;
  expandedSections: string[];

  // Form State
  formState: FormState;

  // Settings
  settings: PluginSettings | null;

  // Template Variables
  availableVariables: Record<string, unknown>;
  samplePayload: Record<string, unknown>;

  // Actions
  setCurrentWebhook: (webhook: Partial<Webhook> | null) => void;
  updateWebhookField: <K extends keyof Webhook>(field: K, value: Webhook[K]) => void;
  resetWebhook: () => void;

  setWebhooks: (webhooks: Webhook[]) => void;
  addWebhook: (webhook: Webhook) => void;
  removeWebhook: (id: number) => void;
  updateWebhookInList: (webhook: Webhook) => void;

  setLogs: (logs: WebhookLog[]) => void;
  addLog: (log: WebhookLog) => void;

  setLoading: (loading: boolean) => void;
  setSaving: (saving: boolean) => void;
  setActiveTab: (tab: string) => void;
  toggleSection: (sectionId: string) => void;

  setFormState: (state: Partial<FormState>) => void;
  setFieldError: (field: string, error: string | null) => void;
  setFieldTouched: (field: string, touched: boolean) => void;

  setSettings: (settings: PluginSettings) => void;
  updateSetting: <K extends keyof PluginSettings>(key: K, value: PluginSettings[K]) => void;

  setSamplePayload: (payload: Record<string, unknown>) => void;
  updateAvailableVariables: () => void;
}

const defaultFormState: FormState = {
  isDirty: false,
  isSubmitting: false,
  isValidating: false,
  errors: {},
  touched: {}
};

const defaultWebhook: Partial<Webhook> = {
  id: 0,
  name: '',
  description: '',
  endpoint: '',
  secret: '',
  signature_method: 'auto',
  status: 'active',
  event_types: [],
  headers: {},
  payload_mapping: '',
  custom_script: '',
  retry_attempts: 3,
  timeout: 30,
  forward_to_url: '',
  enable_cors_proxy: false
};

export const useWebhookStore = create<WebhookState>()(
  immer((set, get) => ({
    currentWebhook: null,
    originalWebhook: null,
    webhooks: [],
    logs: [],
    isLoading: false,
    isSaving: false,
    activeTab: 'basic',
    expandedSections: ['basic', 'security'],
    formState: { ...defaultFormState },
    settings: null,
    availableVariables: {},
    samplePayload: {},

    setCurrentWebhook: (webhook) => {
      set((state) => {
        state.currentWebhook = webhook ? { ...defaultWebhook, ...webhook } : null;
        state.originalWebhook = webhook ? { ...defaultWebhook, ...webhook } : null;
        state.formState = { ...defaultFormState };
      });
    },

    updateWebhookField: (field, value) => {
      set((state) => {
        if (state.currentWebhook) {
          (state.currentWebhook as Record<string, unknown>)[field] = value;
          state.formState.isDirty = true;
        }
      });
    },

    resetWebhook: () => {
      set((state) => {
        state.currentWebhook = state.originalWebhook
          ? { ...state.originalWebhook }
          : { ...defaultWebhook };
        state.formState = { ...defaultFormState };
      });
    },

    setWebhooks: (webhooks) => {
      set((state) => {
        state.webhooks = webhooks;
      });
    },

    addWebhook: (webhook) => {
      set((state) => {
        state.webhooks.push(webhook);
      });
    },

    removeWebhook: (id) => {
      set((state) => {
        state.webhooks = state.webhooks.filter(w => w.id !== id);
      });
    },

    updateWebhookInList: (webhook) => {
      set((state) => {
        const index = state.webhooks.findIndex(w => w.id === webhook.id);
        if (index !== -1) {
          state.webhooks[index] = webhook;
        }
      });
    },

    setLogs: (logs) => {
      set((state) => {
        state.logs = logs;
      });
    },

    addLog: (log) => {
      set((state) => {
        state.logs.unshift(log);
      });
    },

    setLoading: (loading) => {
      set((state) => {
        state.isLoading = loading;
      });
    },

    setSaving: (saving) => {
      set((state) => {
        state.isSaving = saving;
      });
    },

    setActiveTab: (tab) => {
      set((state) => {
        state.activeTab = tab;
      });
    },

    toggleSection: (sectionId) => {
      set((state) => {
        const index = state.expandedSections.indexOf(sectionId);
        if (index === -1) {
          state.expandedSections.push(sectionId);
        } else {
          state.expandedSections.splice(index, 1);
        }
      });
    },

    setFormState: (formState) => {
      set((state) => {
        Object.assign(state.formState, formState);
      });
    },

    setFieldError: (field, error) => {
      set((state) => {
        if (error) {
          state.formState.errors[field] = error;
        } else {
          delete state.formState.errors[field];
        }
      });
    },

    setFieldTouched: (field, touched) => {
      set((state) => {
        state.formState.touched[field] = touched;
      });
    },

    setSettings: (settings) => {
      set((state) => {
        state.settings = settings;
      });
    },

    updateSetting: (key, value) => {
      set((state) => {
        if (state.settings) {
          state.settings[key] = value;
        }
      });
    },

    setSamplePayload: (payload) => {
      set((state) => {
        state.samplePayload = payload;
        // Trigger variable update
        get().updateAvailableVariables();
      });
    },

    updateAvailableVariables: () => {
      set((state) => {
        const { currentWebhook, samplePayload } = state;

        const extractPaths = (obj: Record<string, unknown>, prefix = ''): Record<string, unknown> => {
          const paths: Record<string, unknown> = {};

          for (const [key, value] of Object.entries(obj)) {
            const path = prefix ? `${prefix}.${key}` : key;
            paths[path] = value;

            if (value && typeof value === 'object' && !Array.isArray(value)) {
              Object.assign(paths, extractPaths(value as Record<string, unknown>, path));
            } else if (Array.isArray(value) && value.length > 0) {
              paths[`${path}[0]`] = value[0];
              if (typeof value[0] === 'object') {
                Object.assign(paths, extractPaths(value[0] as Record<string, unknown>, `${path}[0]`));
              }
            }
          }

          return paths;
        };

        const variables: Record<string, unknown> = {
          // Payload variables
          ...Object.fromEntries(
            Object.entries(extractPaths(samplePayload)).map(([k, v]) => [`$.payload.${k}`, v])
          ),
          // Webhook variables
          '$.webhook.id': currentWebhook?.id || 0,
          '$.webhook.name': currentWebhook?.name || '',
          '$.webhook.endpoint': currentWebhook?.endpoint || '',
          // Meta variables
          '$.meta.timestamp': new Date().toISOString(),
          '$.meta.ip_address': '127.0.0.1',
          '$.meta.event_type': 'webhook.received'
        };

        state.availableVariables = variables;
      });
    }
  }))
);

export const getWebhookDefaults = (): Partial<Webhook> => ({ ...defaultWebhook });
