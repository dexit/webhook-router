import React, { useState, useMemo, useCallback, useEffect, useRef } from 'react';
import { Search, ChevronDown, ChevronRight, Copy, Check, Zap } from 'lucide-react';
import { useWebhookStore } from '@/stores/webhookStore';
import { extractVariablesFromData, BUILTIN_VARIABLES, validateJsonPath } from '@/utils/jsonpath';
import type { JsonPathVariable } from '@/types';
import './JsonPathPicker.scss';

interface JsonPathPickerProps {
  onSelect: (path: string) => void;
  onClose?: () => void;
  position?: { x: number; y: number };
  showBuiltins?: boolean;
  filterType?: 'string' | 'number' | 'boolean' | 'object' | 'array' | 'all';
}

interface VariableCategory {
  name: string;
  icon: string;
  variables: JsonPathVariable[];
  expanded: boolean;
}

export const JsonPathPicker: React.FC<JsonPathPickerProps> = ({
  onSelect,
  onClose,
  position,
  showBuiltins = true,
  filterType = 'all'
}) => {
  const [search, setSearch] = useState('');
  const [expandedCategories, setExpandedCategories] = useState<Set<string>>(
    new Set(['payload', 'builtin'])
  );
  const [copiedPath, setCopiedPath] = useState<string | null>(null);
  const [selectedIndex, setSelectedIndex] = useState(0);
  const searchRef = useRef<HTMLInputElement>(null);
  const listRef = useRef<HTMLDivElement>(null);

  const { samplePayload, currentWebhook } = useWebhookStore();

  // Extract variables from sample payload
  const payloadVariables = useMemo(() => {
    return extractVariablesFromData(samplePayload, '$.payload');
  }, [samplePayload]);

  // Webhook meta variables
  const webhookVariables: JsonPathVariable[] = useMemo(() => [
    { path: '$.webhook.id', description: 'Webhook ID', type: 'number', example: currentWebhook?.id || 1 },
    { path: '$.webhook.name', description: 'Webhook name', type: 'string', example: currentWebhook?.name || 'My Webhook' },
    { path: '$.webhook.endpoint', description: 'Endpoint slug', type: 'string', example: currentWebhook?.endpoint || 'my-webhook' }
  ], [currentWebhook]);

  // Meta variables
  const metaVariables: JsonPathVariable[] = useMemo(() => [
    { path: '$.meta.timestamp', description: 'ISO timestamp when received', type: 'string', example: new Date().toISOString() },
    { path: '$.meta.ip_address', description: 'Client IP address', type: 'string', example: '192.168.1.1' },
    { path: '$.meta.event_type', description: 'Event type from payload', type: 'string', example: 'webhook.received' },
    { path: '$.meta.user_agent', description: 'Client user agent', type: 'string', example: 'GitHub-Hookshot/abc123' }
  ], []);

  // Header variables
  const headerVariables: JsonPathVariable[] = useMemo(() => [
    { path: '$.headers.content-type', description: 'Content-Type header', type: 'string', example: 'application/json' },
    { path: '$.headers.x-github-event', description: 'GitHub event header', type: 'string', example: 'push' },
    { path: '$.headers.x-hub-signature-256', description: 'GitHub signature', type: 'string', example: 'sha256=...' }
  ], []);

  // Organize into categories
  const categories: VariableCategory[] = useMemo(() => {
    const cats: VariableCategory[] = [];

    if (payloadVariables.length > 0) {
      cats.push({
        name: 'payload',
        icon: '📦',
        variables: payloadVariables,
        expanded: expandedCategories.has('payload')
      });
    }

    cats.push({
      name: 'webhook',
      icon: '🔗',
      variables: webhookVariables,
      expanded: expandedCategories.has('webhook')
    });

    cats.push({
      name: 'meta',
      icon: 'ℹ️',
      variables: metaVariables,
      expanded: expandedCategories.has('meta')
    });

    cats.push({
      name: 'headers',
      icon: '📋',
      variables: headerVariables,
      expanded: expandedCategories.has('headers')
    });

    if (showBuiltins) {
      cats.push({
        name: 'builtin',
        icon: '⚡',
        variables: BUILTIN_VARIABLES,
        expanded: expandedCategories.has('builtin')
      });
    }

    return cats;
  }, [payloadVariables, webhookVariables, metaVariables, headerVariables, showBuiltins, expandedCategories]);

  // Filter variables based on search
  const filteredCategories = useMemo(() => {
    const searchLower = search.toLowerCase();

    return categories.map(cat => ({
      ...cat,
      variables: cat.variables.filter(v => {
        const matchesSearch = !search ||
          v.path.toLowerCase().includes(searchLower) ||
          v.description.toLowerCase().includes(searchLower);

        const matchesType = filterType === 'all' || v.type === filterType;

        return matchesSearch && matchesType;
      })
    })).filter(cat => cat.variables.length > 0);
  }, [categories, search, filterType]);

  // Flat list of all filtered variables for keyboard navigation
  const flatVariables = useMemo(() => {
    const vars: { category: string; variable: JsonPathVariable }[] = [];
    for (const cat of filteredCategories) {
      if (cat.expanded || search) {
        for (const v of cat.variables) {
          vars.push({ category: cat.name, variable: v });
        }
      }
    }
    return vars;
  }, [filteredCategories, search]);

  // Toggle category expansion
  const toggleCategory = useCallback((categoryName: string) => {
    setExpandedCategories(prev => {
      const next = new Set(prev);
      if (next.has(categoryName)) {
        next.delete(categoryName);
      } else {
        next.add(categoryName);
      }
      return next;
    });
  }, []);

  // Handle variable selection
  const handleSelect = useCallback((path: string) => {
    onSelect(`{{${path}}}`);
    onClose?.();
  }, [onSelect, onClose]);

  // Copy path to clipboard
  const handleCopy = useCallback(async (path: string, e: React.MouseEvent) => {
    e.stopPropagation();
    try {
      await navigator.clipboard.writeText(`{{${path}}}`);
      setCopiedPath(path);
      setTimeout(() => setCopiedPath(null), 2000);
    } catch (error) {
      console.error('Failed to copy:', error);
    }
  }, []);

  // Keyboard navigation
  useEffect(() => {
    const handleKeyDown = (e: KeyboardEvent) => {
      switch (e.key) {
        case 'ArrowDown':
          e.preventDefault();
          setSelectedIndex(prev => Math.min(prev + 1, flatVariables.length - 1));
          break;
        case 'ArrowUp':
          e.preventDefault();
          setSelectedIndex(prev => Math.max(prev - 1, 0));
          break;
        case 'Enter':
          e.preventDefault();
          if (flatVariables[selectedIndex]) {
            handleSelect(flatVariables[selectedIndex].variable.path);
          }
          break;
        case 'Escape':
          e.preventDefault();
          onClose?.();
          break;
      }
    };

    window.addEventListener('keydown', handleKeyDown);
    return () => window.removeEventListener('keydown', handleKeyDown);
  }, [flatVariables, selectedIndex, handleSelect, onClose]);

  // Focus search on mount
  useEffect(() => {
    searchRef.current?.focus();
  }, []);

  // Scroll selected item into view
  useEffect(() => {
    const selectedElement = listRef.current?.querySelector(`[data-index="${selectedIndex}"]`);
    selectedElement?.scrollIntoView({ block: 'nearest' });
  }, [selectedIndex]);

  const style = position ? {
    position: 'absolute' as const,
    left: position.x,
    top: position.y
  } : {};

  return (
    <div className="jsonpath-picker" style={style}>
      <div className="picker-header">
        <div className="search-wrapper">
          <Search size={14} className="search-icon" />
          <input
            ref={searchRef}
            type="text"
            placeholder="Search variables..."
            value={search}
            onChange={(e) => {
              setSearch(e.target.value);
              setSelectedIndex(0);
            }}
          />
        </div>
      </div>

      <div className="picker-content" ref={listRef}>
        {filteredCategories.length === 0 ? (
          <div className="no-results">
            <p>No variables found</p>
            <span>Try a different search term or load a sample payload</span>
          </div>
        ) : (
          filteredCategories.map((category, catIndex) => {
            const isExpanded = category.expanded || !!search;
            let itemIndex = 0;
            for (let i = 0; i < catIndex; i++) {
              if (filteredCategories[i].expanded || search) {
                itemIndex += filteredCategories[i].variables.length;
              }
            }

            return (
              <div key={category.name} className="variable-category">
                <div
                  className="category-header"
                  onClick={() => toggleCategory(category.name)}
                >
                  {isExpanded ? <ChevronDown size={14} /> : <ChevronRight size={14} />}
                  <span className="category-icon">{category.icon}</span>
                  <span className="category-name">{category.name}</span>
                  <span className="category-count">{category.variables.length}</span>
                </div>

                {isExpanded && (
                  <div className="category-variables">
                    {category.variables.map((variable, idx) => {
                      const globalIndex = itemIndex + idx;
                      const isSelected = globalIndex === selectedIndex;

                      return (
                        <div
                          key={variable.path}
                          className={`variable-item ${isSelected ? 'selected' : ''}`}
                          data-index={globalIndex}
                          onClick={() => handleSelect(variable.path)}
                        >
                          <div className="variable-main">
                            <code className="variable-path">{variable.path}</code>
                            <span className={`variable-type type-${variable.type}`}>
                              {variable.type}
                            </span>
                            <button
                              className="copy-btn"
                              onClick={(e) => handleCopy(variable.path, e)}
                              title="Copy to clipboard"
                            >
                              {copiedPath === variable.path ? (
                                <Check size={12} />
                              ) : (
                                <Copy size={12} />
                              )}
                            </button>
                          </div>
                          <div className="variable-meta">
                            <span className="variable-description">{variable.description}</span>
                            {variable.example !== undefined && (
                              <span className="variable-example">
                                Example: {JSON.stringify(variable.example).slice(0, 50)}
                              </span>
                            )}
                          </div>
                        </div>
                      );
                    })}
                  </div>
                )}
              </div>
            );
          })
        )}
      </div>

      <div className="picker-footer">
        <div className="footer-hint">
          <Zap size={12} />
          <span>Click to insert • Enter to select • Esc to close</span>
        </div>
        <div className="footer-info">
          {flatVariables.length} variable{flatVariables.length !== 1 ? 's' : ''} available
        </div>
      </div>
    </div>
  );
};

export default JsonPathPicker;
