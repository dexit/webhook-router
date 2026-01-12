import React, { useRef, useCallback, useEffect, useMemo, useState } from 'react';
import Editor, { Monaco, OnMount, OnChange } from '@monaco-editor/react';
import type { editor as MonacoEditor, languages, IDisposable } from 'monaco-editor';
import { useEditorStore } from '@/stores/editorStore';
import { useWebhookStore } from '@/stores/webhookStore';
import {
  PHP_BUILTIN_FUNCTIONS,
  WORDPRESS_FUNCTIONS,
  PHP_SNIPPETS,
  WEBHOOK_CONTEXT_VARIABLES
} from '@/utils/phpAutocomplete';
import { extractVariablesFromData, BUILTIN_VARIABLES } from '@/utils/jsonpath';
import type { EditorConfig } from '@/types';
import './MonacoEditor.scss';

interface MonacoEditorProps {
  id: string;
  value: string;
  onChange: (value: string) => void;
  language?: EditorConfig['language'];
  theme?: EditorConfig['theme'];
  height?: string | number;
  readOnly?: boolean;
  placeholder?: string;
  onValidate?: (markers: MonacoEditor.IMarkerData[]) => void;
  enableJsonPathAutocomplete?: boolean;
  enablePHPAutocomplete?: boolean;
}

export const MonacoCodeEditor: React.FC<MonacoEditorProps> = ({
  id,
  value,
  onChange,
  language = 'php',
  theme = 'vs-dark',
  height = 300,
  readOnly = false,
  placeholder = '',
  onValidate,
  enableJsonPathAutocomplete = true,
  enablePHPAutocomplete = true
}) => {
  const editorRef = useRef<MonacoEditor.IStandaloneCodeEditor | null>(null);
  const monacoRef = useRef<Monaco | null>(null);
  const disposablesRef = useRef<IDisposable[]>([]);

  const { registerEditor, unregisterEditor, updateEditorValue, updateCursorPosition } = useEditorStore();
  const { samplePayload, availableVariables } = useWebhookStore();

  const [isEditorReady, setIsEditorReady] = useState(false);

  // Register/unregister editor
  useEffect(() => {
    registerEditor(id, { language, theme, readOnly });
    return () => {
      unregisterEditor(id);
      // Dispose all Monaco subscriptions
      disposablesRef.current.forEach(d => d.dispose());
      disposablesRef.current = [];
    };
  }, [id, language, theme, readOnly, registerEditor, unregisterEditor]);

  // Generate JsonPath suggestions from sample payload
  const jsonPathSuggestions = useMemo(() => {
    if (!enableJsonPathAutocomplete) return [];

    const variables = extractVariablesFromData(samplePayload, '$.payload');
    const suggestions: languages.CompletionItem[] = [];

    // Add payload variables
    for (const variable of variables) {
      suggestions.push({
        label: `{{${variable.path}}}`,
        kind: 5, // Variable
        insertText: `{{${variable.path}}}`,
        detail: variable.type,
        documentation: {
          value: `**Type:** ${variable.type}\n\n**Example:** \`${JSON.stringify(variable.example)}\``
        },
        range: undefined as unknown as languages.CompletionItem['range']
      });
    }

    // Add built-in variables
    for (const builtin of BUILTIN_VARIABLES) {
      suggestions.push({
        label: builtin.path,
        kind: 5, // Variable
        insertText: builtin.path,
        detail: builtin.type,
        documentation: builtin.description,
        range: undefined as unknown as languages.CompletionItem['range']
      });
    }

    // Add webhook meta variables
    const metaVariables = [
      { path: '$.webhook.id', type: 'number', desc: 'Webhook ID' },
      { path: '$.webhook.name', type: 'string', desc: 'Webhook name' },
      { path: '$.webhook.endpoint', type: 'string', desc: 'Webhook endpoint slug' },
      { path: '$.meta.timestamp', type: 'string', desc: 'ISO timestamp' },
      { path: '$.meta.ip_address', type: 'string', desc: 'Client IP address' },
      { path: '$.meta.event_type', type: 'string', desc: 'Event type' },
      { path: '$.headers.*', type: 'string', desc: 'Request headers' }
    ];

    for (const meta of metaVariables) {
      suggestions.push({
        label: `{{${meta.path}}}`,
        kind: 5,
        insertText: `{{${meta.path}}}`,
        detail: meta.type,
        documentation: meta.desc,
        range: undefined as unknown as languages.CompletionItem['range']
      });
    }

    return suggestions;
  }, [enableJsonPathAutocomplete, samplePayload]);

  // Generate PHP suggestions
  const phpSuggestions = useMemo((): languages.CompletionItem[] => {
    if (!enablePHPAutocomplete || language !== 'php') return [];

    const suggestions: languages.CompletionItem[] = [];

    // PHP built-in functions
    for (const func of PHP_BUILTIN_FUNCTIONS) {
      suggestions.push({
        label: func.name,
        kind: 1, // Function
        insertText: `${func.name}($1)`,
        insertTextRules: 4, // InsertAsSnippet
        detail: `(${func.category}) ${func.returnType}`,
        documentation: {
          value: `**${func.signature}**\n\n${func.description}\n\n**Example:**\n\`\`\`php\n${func.example}\n\`\`\``
        },
        range: undefined as unknown as languages.CompletionItem['range']
      });
    }

    // WordPress functions
    for (const func of WORDPRESS_FUNCTIONS) {
      suggestions.push({
        label: func.name,
        kind: 1,
        insertText: `${func.name}($1)`,
        insertTextRules: 4,
        detail: `(WP ${func.category}) ${func.returnType}`,
        documentation: {
          value: `**${func.signature}**\n\n${func.description}\n\n**Example:**\n\`\`\`php\n${func.example}\n\`\`\``
        },
        range: undefined as unknown as languages.CompletionItem['range']
      });
    }

    // Context variables
    for (const variable of WEBHOOK_CONTEXT_VARIABLES) {
      suggestions.push({
        label: variable.name,
        kind: 5, // Variable
        insertText: variable.name,
        detail: variable.type,
        documentation: variable.description,
        range: undefined as unknown as languages.CompletionItem['range']
      });
    }

    // Snippets
    for (const [name, snippet] of Object.entries(PHP_SNIPPETS)) {
      suggestions.push({
        label: name,
        kind: 14, // Snippet
        insertText: snippet,
        insertTextRules: 4,
        detail: 'Snippet',
        documentation: `Insert ${name} snippet`,
        range: undefined as unknown as languages.CompletionItem['range']
      });
    }

    return suggestions;
  }, [enablePHPAutocomplete, language]);

  // Setup Monaco completion providers
  const setupCompletionProviders = useCallback((monaco: Monaco) => {
    // Dispose existing providers
    disposablesRef.current.forEach(d => d.dispose());
    disposablesRef.current = [];

    // PHP completion provider
    if (enablePHPAutocomplete && language === 'php') {
      const phpProvider = monaco.languages.registerCompletionItemProvider('php', {
        triggerCharacters: ['$', '>', ':', '(', '{'],
        provideCompletionItems: (model, position) => {
          const word = model.getWordUntilPosition(position);
          const range = {
            startLineNumber: position.lineNumber,
            endLineNumber: position.lineNumber,
            startColumn: word.startColumn,
            endColumn: word.endColumn
          };

          const suggestions = phpSuggestions.map(s => ({
            ...s,
            range
          }));

          return { suggestions };
        }
      });
      disposablesRef.current.push(phpProvider);
    }

    // JsonPath completion provider (for all languages)
    if (enableJsonPathAutocomplete) {
      const jsonPathProvider = monaco.languages.registerCompletionItemProvider(language, {
        triggerCharacters: ['{', '$', '.'],
        provideCompletionItems: (model, position) => {
          const lineContent = model.getLineContent(position.lineNumber);
          const textBeforeCursor = lineContent.substring(0, position.column - 1);

          // Check if we're inside a template variable
          const templateMatch = textBeforeCursor.match(/\{\{[^}]*$/);
          if (!templateMatch && !textBeforeCursor.endsWith('{')) {
            return { suggestions: [] };
          }

          const word = model.getWordUntilPosition(position);
          const range = {
            startLineNumber: position.lineNumber,
            endLineNumber: position.lineNumber,
            startColumn: templateMatch ? position.column - templateMatch[0].length + 2 : word.startColumn,
            endColumn: word.endColumn
          };

          const suggestions = jsonPathSuggestions.map(s => ({
            ...s,
            range
          }));

          return { suggestions };
        }
      });
      disposablesRef.current.push(jsonPathProvider);
    }

    // Hover provider for PHP functions
    if (language === 'php') {
      const hoverProvider = monaco.languages.registerHoverProvider('php', {
        provideHover: (model, position) => {
          const word = model.getWordAtPosition(position);
          if (!word) return null;

          const funcName = word.word;

          // Find function in PHP or WP functions
          const phpFunc = PHP_BUILTIN_FUNCTIONS.find(f => f.name === funcName);
          const wpFunc = WORDPRESS_FUNCTIONS.find(f => f.name === funcName);
          const func = phpFunc || wpFunc;

          if (func) {
            return {
              range: {
                startLineNumber: position.lineNumber,
                endLineNumber: position.lineNumber,
                startColumn: word.startColumn,
                endColumn: word.endColumn
              },
              contents: [
                { value: `**${func.signature}**` },
                { value: func.description },
                { value: `**Category:** ${func.category}` },
                { value: `\`\`\`php\n${func.example}\n\`\`\`` }
              ]
            };
          }

          return null;
        }
      });
      disposablesRef.current.push(hoverProvider);
    }
  }, [language, enablePHPAutocomplete, enableJsonPathAutocomplete, phpSuggestions, jsonPathSuggestions]);

  const handleEditorMount: OnMount = useCallback((editor, monaco) => {
    editorRef.current = editor;
    monacoRef.current = monaco;
    setIsEditorReady(true);

    // Setup completion providers
    setupCompletionProviders(monaco);

    // Track cursor position
    editor.onDidChangeCursorPosition((e) => {
      updateCursorPosition(id, {
        line: e.position.lineNumber,
        column: e.position.column
      });
    });

    // Validation callback
    if (onValidate) {
      monaco.editor.onDidChangeMarkers(([resource]) => {
        if (resource.toString() === editor.getModel()?.uri.toString()) {
          const markers = monaco.editor.getModelMarkers({ resource });
          onValidate(markers);
        }
      });
    }

    // Custom key bindings
    editor.addCommand(monaco.KeyMod.CtrlCmd | monaco.KeyCode.KeyS, () => {
      // Trigger save event
      const event = new CustomEvent('webhook-router-save', { detail: { id, value: editor.getValue() } });
      window.dispatchEvent(event);
    });

    // Insert JsonPath variable shortcut (Ctrl+Shift+V)
    editor.addCommand(monaco.KeyMod.CtrlCmd | monaco.KeyMod.Shift | monaco.KeyCode.KeyV, () => {
      const event = new CustomEvent('webhook-router-insert-variable', { detail: { id } });
      window.dispatchEvent(event);
    });
  }, [id, onValidate, setupCompletionProviders, updateCursorPosition]);

  const handleChange: OnChange = useCallback((newValue) => {
    const val = newValue || '';
    updateEditorValue(id, val);
    onChange(val);
  }, [id, onChange, updateEditorValue]);

  // Re-setup providers when suggestions change
  useEffect(() => {
    if (monacoRef.current && isEditorReady) {
      setupCompletionProviders(monacoRef.current);
    }
  }, [isEditorReady, setupCompletionProviders]);

  const editorOptions: MonacoEditor.IStandaloneEditorConstructionOptions = {
    readOnly,
    minimap: { enabled: false },
    lineNumbers: 'on',
    wordWrap: 'on',
    tabSize: 4,
    insertSpaces: true,
    formatOnPaste: true,
    formatOnType: true,
    autoIndent: 'full',
    suggestOnTriggerCharacters: true,
    quickSuggestions: {
      other: true,
      comments: false,
      strings: true
    },
    parameterHints: { enabled: true },
    folding: true,
    foldingStrategy: 'auto',
    showFoldingControls: 'mouseover',
    bracketPairColorization: { enabled: true },
    scrollBeyondLastLine: false,
    automaticLayout: true,
    fontSize: 14,
    fontFamily: "'JetBrains Mono', 'Fira Code', Consolas, 'Courier New', monospace",
    renderWhitespace: 'selection',
    cursorBlinking: 'smooth',
    cursorSmoothCaretAnimation: 'on',
    smoothScrolling: true,
    padding: { top: 10, bottom: 10 }
  };

  return (
    <div className="webhook-router-monaco-editor">
      {placeholder && !value && (
        <div className="editor-placeholder">{placeholder}</div>
      )}
      <Editor
        height={height}
        language={language}
        theme={theme}
        value={value}
        onChange={handleChange}
        onMount={handleEditorMount}
        options={editorOptions}
        loading={<div className="editor-loading">Loading editor...</div>}
      />
      <div className="editor-status-bar">
        <span className="language-indicator">{language.toUpperCase()}</span>
        {enableJsonPathAutocomplete && (
          <span className="feature-indicator" title="JsonPath autocomplete enabled">
            JsonPath
          </span>
        )}
        {enablePHPAutocomplete && language === 'php' && (
          <span className="feature-indicator" title="PHP autocomplete enabled">
            PHP + WP
          </span>
        )}
        <span className="shortcut-hint">
          Ctrl+Space: Suggestions | Ctrl+Shift+V: Insert Variable
        </span>
      </div>
    </div>
  );
};

export default MonacoCodeEditor;
