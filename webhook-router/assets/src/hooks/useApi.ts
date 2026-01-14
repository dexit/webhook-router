import { useQuery, useMutation, useQueryClient } from '@tanstack/react-query';
import axios, { AxiosError } from 'axios';
import type { Webhook, WebhookLog, PluginSettings, ApiResponse, WebhookExample } from '@/types';

const api = axios.create({
  baseURL: window.webhookRouterData?.restUrl || '/wp-json/webhook-router/v1',
  headers: {
    'X-WP-Nonce': window.webhookRouterData?.nonce || ''
  }
});

// Query keys
export const queryKeys = {
  webhooks: ['webhooks'] as const,
  webhook: (id: number) => ['webhooks', id] as const,
  webhookLogs: (id: number) => ['webhooks', id, 'logs'] as const,
  logs: ['logs'] as const,
  log: (id: number) => ['logs', id] as const,
  stats: ['stats'] as const,
  settings: ['settings'] as const,
  examples: ['examples'] as const,
  autocomplete: (type: string, query: string) => ['autocomplete', type, query] as const,
  phpFunctions: ['phpFunctions'] as const,
  wpFunctions: ['wpFunctions'] as const
};

// Error handler
function handleError(error: unknown): string {
  if (error instanceof AxiosError) {
    return error.response?.data?.message || error.message;
  }
  return 'An unknown error occurred';
}

// Webhook queries
export function useWebhooks(params?: { status?: string; page?: number; per_page?: number }) {
  return useQuery({
    queryKey: [...queryKeys.webhooks, params],
    queryFn: async () => {
      const { data } = await api.get<ApiResponse<Webhook[]>>('/webhooks', { params });
      return data;
    }
  });
}

export function useWebhook(id: number) {
  return useQuery({
    queryKey: queryKeys.webhook(id),
    queryFn: async () => {
      const { data } = await api.get<ApiResponse<Webhook>>(`/webhooks/${id}`);
      return data.data;
    },
    enabled: id > 0
  });
}

export function useCreateWebhook() {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: async (webhook: Partial<Webhook>) => {
      const { data } = await api.post<ApiResponse<Webhook>>('/webhooks', webhook);
      return data.data;
    },
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: queryKeys.webhooks });
    },
    onError: handleError
  });
}

export function useUpdateWebhook() {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: async ({ id, ...webhook }: Partial<Webhook> & { id: number }) => {
      const { data } = await api.put<ApiResponse<Webhook>>(`/webhooks/${id}`, webhook);
      return data.data;
    },
    onSuccess: (_data, variables) => {
      queryClient.invalidateQueries({ queryKey: queryKeys.webhook(variables.id) });
      queryClient.invalidateQueries({ queryKey: queryKeys.webhooks });
    },
    onError: handleError
  });
}

export function useDeleteWebhook() {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: async (id: number) => {
      await api.delete(`/webhooks/${id}`);
      return id;
    },
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: queryKeys.webhooks });
    },
    onError: handleError
  });
}

export function useTestWebhook() {
  return useMutation({
    mutationFn: async ({ id, payload }: { id: number; payload?: Record<string, unknown> }) => {
      const { data } = await api.post<ApiResponse<{ success: boolean; response: unknown }>>(`/webhooks/${id}/test`, { payload });
      return data.data;
    },
    onError: handleError
  });
}

// Logs queries
export function useLogs(params?: { webhook_id?: number; status?: string; page?: number; per_page?: number }) {
  return useQuery({
    queryKey: [...queryKeys.logs, params],
    queryFn: async () => {
      const { data } = await api.get<ApiResponse<WebhookLog[]>>('/logs', { params });
      return data;
    }
  });
}

export function useWebhookLogs(webhookId: number, params?: { status?: string; page?: number; per_page?: number }) {
  return useQuery({
    queryKey: [...queryKeys.webhookLogs(webhookId), params],
    queryFn: async () => {
      const { data } = await api.get<ApiResponse<WebhookLog[]>>(`/webhooks/${webhookId}/logs`, { params });
      return data;
    },
    enabled: webhookId > 0
  });
}

export function useLog(id: number) {
  return useQuery({
    queryKey: queryKeys.log(id),
    queryFn: async () => {
      const { data } = await api.get<ApiResponse<WebhookLog>>(`/logs/${id}`);
      return data.data;
    },
    enabled: id > 0
  });
}

export function useRetryLog() {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: async (id: number) => {
      const { data } = await api.post<ApiResponse<{ success: boolean }>>(`/logs/${id}/retry`);
      return data.data;
    },
    onSuccess: (_, id) => {
      queryClient.invalidateQueries({ queryKey: queryKeys.log(id) });
      queryClient.invalidateQueries({ queryKey: queryKeys.logs });
    },
    onError: handleError
  });
}

export function useDeleteLog() {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: async (id: number) => {
      await api.delete(`/logs/${id}`);
      return id;
    },
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: queryKeys.logs });
    },
    onError: handleError
  });
}

// Stats
export function useStats() {
  return useQuery({
    queryKey: queryKeys.stats,
    queryFn: async () => {
      const { data } = await api.get<ApiResponse<{
        total_webhooks: number;
        active_webhooks: number;
        total_logs: number;
        success_rate: number;
        recent_errors: number;
      }>>('/stats');
      return data.data;
    }
  });
}

// Settings
export function useSettings() {
  return useQuery({
    queryKey: queryKeys.settings,
    queryFn: async () => {
      const { data } = await api.get<ApiResponse<PluginSettings>>('/settings');
      return data.data;
    }
  });
}

export function useUpdateSettings() {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: async (settings: Partial<PluginSettings>) => {
      const { data } = await api.put<ApiResponse<PluginSettings>>('/settings', settings);
      return data.data;
    },
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: queryKeys.settings });
    },
    onError: handleError
  });
}

// Examples
export function useExamples() {
  return useQuery({
    queryKey: queryKeys.examples,
    queryFn: async () => {
      const { data } = await api.get<ApiResponse<WebhookExample[]>>('/examples');
      return data.data;
    }
  });
}

export function useApplyExample() {
  return useMutation({
    mutationFn: async (exampleId: string) => {
      const { data } = await api.post<ApiResponse<Webhook>>(`/examples/${exampleId}/apply`);
      return data.data;
    },
    onError: handleError
  });
}

// Autocomplete
export function useAutocomplete(type: 'php' | 'wp' | 'jsonpath', query: string) {
  return useQuery({
    queryKey: queryKeys.autocomplete(type, query),
    queryFn: async () => {
      const { data } = await api.get<ApiResponse<Array<{ label: string; value: string; description: string }>>>('/autocomplete', {
        params: { type, query }
      });
      return data.data;
    },
    enabled: query.length >= 2
  });
}

// PHP Functions
export function usePHPFunctions() {
  return useQuery({
    queryKey: queryKeys.phpFunctions,
    queryFn: async () => {
      const { data } = await api.get<ApiResponse<Array<{ name: string; signature: string; description: string }>>>('/php-functions');
      return data.data;
    }
  });
}

// WP Functions
export function useWPFunctions() {
  return useQuery({
    queryKey: queryKeys.wpFunctions,
    queryFn: async () => {
      const { data } = await api.get<ApiResponse<Array<{ name: string; signature: string; description: string }>>>('/wp-functions');
      return data.data;
    }
  });
}

// Template evaluation
export function useEvaluateTemplate() {
  return useMutation({
    mutationFn: async ({ template, context }: { template: string; context: Record<string, unknown> }) => {
      const { data } = await api.post<ApiResponse<{ result: string; errors: string[] }>>('/evaluate-template', {
        template,
        context
      });
      return data.data;
    },
    onError: handleError
  });
}

// Validate PHP code
export function useValidatePHP() {
  return useMutation({
    mutationFn: async (code: string) => {
      const { data } = await api.post<ApiResponse<{ valid: boolean; errors: string[] }>>('/validate-php', { code });
      return data.data;
    },
    onError: handleError
  });
}

// Extract variables from sample payload
export function useExtractVariables() {
  return useMutation({
    mutationFn: async (payload: Record<string, unknown>) => {
      const { data } = await api.post<ApiResponse<Array<{ path: string; type: string; example: unknown }>>>('/extract-variables', { payload });
      return data.data;
    },
    onError: handleError
  });
}

export { api };
