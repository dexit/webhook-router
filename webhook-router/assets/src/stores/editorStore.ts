import { create } from 'zustand';
import { immer } from 'zustand/middleware/immer';
import type { EditorConfig, AutocompleteSuggestion, PHPFunction, WordPressFunction } from '@/types';

interface EditorInstance {
  id: string;
  value: string;
  language: string;
  config: EditorConfig;
  cursorPosition: { line: number; column: number };
  selection: { start: number; end: number } | null;
  isDirty: boolean;
}

interface EditorState {
  // Editor instances
  editors: Record<string, EditorInstance>;
  activeEditorId: string | null;

  // Autocomplete
  suggestions: AutocompleteSuggestion[];
  showSuggestions: boolean;
  selectedSuggestionIndex: number;
  suggestionTriggerPosition: { line: number; column: number } | null;

  // PHP/WP Functions for autocomplete
  phpFunctions: PHPFunction[];
  wpFunctions: WordPressFunction[];
  customSnippets: Record<string, string>;

  // Global editor settings
  globalConfig: Partial<EditorConfig>;

  // Actions
  registerEditor: (id: string, config?: Partial<EditorConfig>) => void;
  unregisterEditor: (id: string) => void;
  setActiveEditor: (id: string | null) => void;

  updateEditorValue: (id: string, value: string) => void;
  updateEditorConfig: (id: string, config: Partial<EditorConfig>) => void;
  updateCursorPosition: (id: string, position: { line: number; column: number }) => void;
  updateSelection: (id: string, selection: { start: number; end: number } | null) => void;

  // Autocomplete actions
  setSuggestions: (suggestions: AutocompleteSuggestion[]) => void;
  setShowSuggestions: (show: boolean) => void;
  setSelectedSuggestionIndex: (index: number) => void;
  selectNextSuggestion: () => void;
  selectPreviousSuggestion: () => void;
  applySuggestion: (id: string) => void;

  // Function/snippet management
  setPHPFunctions: (functions: PHPFunction[]) => void;
  setWPFunctions: (functions: WordPressFunction[]) => void;
  addCustomSnippet: (name: string, code: string) => void;
  removeCustomSnippet: (name: string) => void;

  // Global config
  setGlobalConfig: (config: Partial<EditorConfig>) => void;

  // Utilities
  getEditorValue: (id: string) => string;
  insertAtCursor: (id: string, text: string) => void;
  insertJsonPathVariable: (id: string, path: string) => void;
}

const defaultConfig: EditorConfig = {
  language: 'php',
  theme: 'vs-dark',
  readOnly: false,
  minimap: false,
  lineNumbers: 'on',
  wordWrap: 'on',
  tabSize: 4,
  insertSpaces: true,
  formatOnPaste: true,
  formatOnType: true
};

export const useEditorStore = create<EditorState>()(
  immer((set, get) => ({
    editors: {},
    activeEditorId: null,
    suggestions: [],
    showSuggestions: false,
    selectedSuggestionIndex: 0,
    suggestionTriggerPosition: null,
    phpFunctions: [],
    wpFunctions: [],
    customSnippets: {},
    globalConfig: {},

    registerEditor: (id, config = {}) => {
      set((state) => {
        state.editors[id] = {
          id,
          value: '',
          language: config.language || defaultConfig.language,
          config: { ...defaultConfig, ...state.globalConfig, ...config },
          cursorPosition: { line: 1, column: 1 },
          selection: null,
          isDirty: false
        };
      });
    },

    unregisterEditor: (id) => {
      set((state) => {
        delete state.editors[id];
        if (state.activeEditorId === id) {
          state.activeEditorId = null;
        }
      });
    },

    setActiveEditor: (id) => {
      set((state) => {
        state.activeEditorId = id;
      });
    },

    updateEditorValue: (id, value) => {
      set((state) => {
        if (state.editors[id]) {
          state.editors[id].value = value;
          state.editors[id].isDirty = true;
        }
      });
    },

    updateEditorConfig: (id, config) => {
      set((state) => {
        if (state.editors[id]) {
          Object.assign(state.editors[id].config, config);
        }
      });
    },

    updateCursorPosition: (id, position) => {
      set((state) => {
        if (state.editors[id]) {
          state.editors[id].cursorPosition = position;
        }
      });
    },

    updateSelection: (id, selection) => {
      set((state) => {
        if (state.editors[id]) {
          state.editors[id].selection = selection;
        }
      });
    },

    setSuggestions: (suggestions) => {
      set((state) => {
        state.suggestions = suggestions;
        state.selectedSuggestionIndex = 0;
      });
    },

    setShowSuggestions: (show) => {
      set((state) => {
        state.showSuggestions = show;
        if (!show) {
          state.suggestions = [];
          state.selectedSuggestionIndex = 0;
        }
      });
    },

    setSelectedSuggestionIndex: (index) => {
      set((state) => {
        state.selectedSuggestionIndex = index;
      });
    },

    selectNextSuggestion: () => {
      set((state) => {
        if (state.suggestions.length > 0) {
          state.selectedSuggestionIndex =
            (state.selectedSuggestionIndex + 1) % state.suggestions.length;
        }
      });
    },

    selectPreviousSuggestion: () => {
      set((state) => {
        if (state.suggestions.length > 0) {
          state.selectedSuggestionIndex =
            state.selectedSuggestionIndex === 0
              ? state.suggestions.length - 1
              : state.selectedSuggestionIndex - 1;
        }
      });
    },

    applySuggestion: (id) => {
      const state = get();
      const suggestion = state.suggestions[state.selectedSuggestionIndex];
      if (suggestion && state.editors[id]) {
        const insertText = suggestion.insertText || suggestion.text;
        get().insertAtCursor(id, insertText);
        set((s) => {
          s.showSuggestions = false;
          s.suggestions = [];
        });
      }
    },

    setPHPFunctions: (functions) => {
      set((state) => {
        state.phpFunctions = functions;
      });
    },

    setWPFunctions: (functions) => {
      set((state) => {
        state.wpFunctions = functions;
      });
    },

    addCustomSnippet: (name, code) => {
      set((state) => {
        state.customSnippets[name] = code;
      });
    },

    removeCustomSnippet: (name) => {
      set((state) => {
        delete state.customSnippets[name];
      });
    },

    setGlobalConfig: (config) => {
      set((state) => {
        Object.assign(state.globalConfig, config);
        // Update all existing editors
        for (const editor of Object.values(state.editors)) {
          Object.assign(editor.config, config);
        }
      });
    },

    getEditorValue: (id) => {
      return get().editors[id]?.value || '';
    },

    insertAtCursor: (id, text) => {
      set((state) => {
        const editor = state.editors[id];
        if (!editor) return;

        const { value, cursorPosition } = editor;
        const lines = value.split('\n');
        const line = lines[cursorPosition.line - 1] || '';

        const beforeCursor = line.slice(0, cursorPosition.column - 1);
        const afterCursor = line.slice(cursorPosition.column - 1);

        lines[cursorPosition.line - 1] = beforeCursor + text + afterCursor;
        editor.value = lines.join('\n');
        editor.cursorPosition.column += text.length;
        editor.isDirty = true;
      });
    },

    insertJsonPathVariable: (id, path) => {
      const variable = `{{${path}}}`;
      get().insertAtCursor(id, variable);
    }
  }))
);

export const getDefaultEditorConfig = (): EditorConfig => ({ ...defaultConfig });
