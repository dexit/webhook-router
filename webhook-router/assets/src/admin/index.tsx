import { StrictMode } from 'react';
import { createRoot } from 'react-dom/client';
import { QueryClient, QueryClientProvider } from '@tanstack/react-query';
import { Toaster } from 'react-hot-toast';
import { App } from './App';
import '@/styles/global.scss';

// Create React Query client
const queryClient = new QueryClient({
  defaultOptions: {
    queries: {
      staleTime: 1000 * 60 * 5, // 5 minutes
      gcTime: 1000 * 60 * 30, // 30 minutes (formerly cacheTime)
      retry: 1,
      refetchOnWindowFocus: false
    },
    mutations: {
      retry: 0
    }
  }
});

// Wait for DOM to be ready
function init() {
  const rootElement = document.getElementById('webhook-router-admin-root');

  if (!rootElement) {
    console.error('Webhook Router: Root element not found');
    return;
  }

  const root = createRoot(rootElement);

  root.render(
    <StrictMode>
      <QueryClientProvider client={queryClient}>
        <App />
        <Toaster
          position="top-right"
          toastOptions={{
            duration: 4000,
            style: {
              background: '#24292e',
              color: '#ffffff',
              borderRadius: '8px',
              padding: '12px 16px',
              fontSize: '14px'
            },
            success: {
              iconTheme: {
                primary: '#2ea44f',
                secondary: '#ffffff'
              }
            },
            error: {
              iconTheme: {
                primary: '#d73a49',
                secondary: '#ffffff'
              }
            }
          }}
        />
      </QueryClientProvider>
    </StrictMode>
  );
}

// Initialize when DOM is ready
if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', init);
} else {
  init();
}

// Hot module replacement for development
declare const module: { hot?: { accept: () => void } };
if (module.hot) {
  module.hot.accept();
}
