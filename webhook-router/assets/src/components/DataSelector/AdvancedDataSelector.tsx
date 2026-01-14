import React, { useState, useCallback, useMemo, useEffect, useRef } from 'react';
import { useDebouncedCallback } from 'use-debounce';
import Select, { components, StylesConfig, GroupBase, OptionProps, SingleValueProps } from 'react-select';
import { Database, ChevronRight, Loader2, AlertCircle, CheckCircle } from 'lucide-react';
import { useWebhookStore } from '@/stores/webhookStore';
import type { AutocompleteOption, DataSourceType } from '@/types';
import './AdvancedDataSelector.scss';

interface AdvancedDataSelectorProps {
  id: string;
  value: string;
  onChange: (value: string) => void;
  dataSource?: DataSourceType;
  placeholder?: string;
  isMulti?: boolean;
  isClearable?: boolean;
  isSearchable?: boolean;
  isCreatable?: boolean;
  loadOptions?: (inputValue: string) => Promise<AutocompleteOption[]>;
  staticOptions?: AutocompleteOption[];
  formatOptionLabel?: (option: AutocompleteOption) => React.ReactNode;
  groupBy?: string;
  disabled?: boolean;
  error?: string;
  helperText?: string;
  showPreview?: boolean;
  allowJsonPath?: boolean;
  onValidate?: (value: string) => Promise<{ valid: boolean; message?: string }>;
}

interface OptionWithMeta extends AutocompleteOption {
  __isNew__?: boolean;
}

const customStyles: StylesConfig<OptionWithMeta, false, GroupBase<OptionWithMeta>> = {
  control: (base, state) => ({
    ...base,
    minHeight: 40,
    borderColor: state.isFocused ? '#0e639c' : '#ddd',
    boxShadow: state.isFocused ? '0 0 0 2px rgba(14, 99, 156, 0.2)' : 'none',
    '&:hover': {
      borderColor: '#0e639c'
    }
  }),
  option: (base, state) => ({
    ...base,
    backgroundColor: state.isSelected
      ? '#0e639c'
      : state.isFocused
        ? '#f1f8ff'
        : 'white',
    color: state.isSelected ? 'white' : '#24292e',
    cursor: 'pointer',
    padding: '8px 12px'
  }),
  menu: (base) => ({
    ...base,
    zIndex: 100,
    boxShadow: '0 4px 16px rgba(0, 0, 0, 0.15)',
    border: '1px solid #e1e4e8',
    borderRadius: 8
  }),
  menuList: (base) => ({
    ...base,
    padding: 4
  }),
  placeholder: (base) => ({
    ...base,
    color: '#6a737d'
  }),
  singleValue: (base) => ({
    ...base,
    color: '#24292e'
  }),
  input: (base) => ({
    ...base,
    color: '#24292e'
  })
};

// Custom Option component with rich display
const CustomOption: React.FC<OptionProps<OptionWithMeta, false>> = (props) => {
  const { data, isSelected, isFocused } = props;

  return (
    <components.Option {...props}>
      <div className={`custom-option ${isSelected ? 'selected' : ''} ${isFocused ? 'focused' : ''}`}>
        <div className="option-main">
          {data.icon && <span className="option-icon">{data.icon}</span>}
          <span className="option-label">{data.label}</span>
          {data.__isNew__ && (
            <span className="option-badge new">Create</span>
          )}
          {data.type && !data.__isNew__ && (
            <span className={`option-badge type-${data.type}`}>{data.type}</span>
          )}
        </div>
        {data.description && (
          <div className="option-description">{data.description}</div>
        )}
        {data.category && (
          <div className="option-category">
            <ChevronRight size={10} />
            {data.category}
          </div>
        )}
      </div>
    </components.Option>
  );
};

// Custom SingleValue component
const CustomSingleValue: React.FC<SingleValueProps<OptionWithMeta, false>> = (props) => {
  const { data } = props;

  return (
    <components.SingleValue {...props}>
      <div className="custom-single-value">
        {data.icon && <span className="value-icon">{data.icon}</span>}
        <span className="value-label">{data.label}</span>
        {data.type && (
          <span className={`value-badge type-${data.type}`}>{data.type}</span>
        )}
      </div>
    </components.SingleValue>
  );
};

export const AdvancedDataSelector: React.FC<AdvancedDataSelectorProps> = ({
  id,
  value,
  onChange,
  dataSource: _dataSource,
  placeholder = 'Select or search...',
  isMulti: _isMulti = false,
  isClearable = true,
  isSearchable = true,
  isCreatable: _isCreatable = false,
  loadOptions,
  staticOptions = [],
  formatOptionLabel: _formatOptionLabel,
  groupBy,
  disabled = false,
  error,
  helperText,
  showPreview = false,
  allowJsonPath = true,
  onValidate
}) => {
  // Suppress unused variable warnings for props reserved for future use
  void _dataSource;
  void _isMulti;
  void _isCreatable;
  void _formatOptionLabel;
  const [options, setOptions] = useState<OptionWithMeta[]>(staticOptions);
  const [isLoading, setIsLoading] = useState(false);
  const [inputValue, setInputValue] = useState('');
  const [validationState, setValidationState] = useState<{
    status: 'idle' | 'validating' | 'valid' | 'invalid';
    message?: string;
  }>({ status: 'idle' });
  const [previewData, setPreviewData] = useState<unknown>(null);

  const { samplePayload } = useWebhookStore();
  const selectRef = useRef<any>(null);

  // Debounced search
  const debouncedLoadOptions = useDebouncedCallback(
    async (input: string) => {
      if (!loadOptions || input.length < 2) {
        setOptions(staticOptions);
        return;
      }

      setIsLoading(true);
      try {
        const results = await loadOptions(input);
        setOptions([...staticOptions, ...results]);
      } catch (error) {
        console.error('Failed to load options:', error);
        setOptions(staticOptions);
      } finally {
        setIsLoading(false);
      }
    },
    300
  );

  // Handle input change
  const handleInputChange = useCallback((newValue: string) => {
    setInputValue(newValue);
    debouncedLoadOptions(newValue);
  }, [debouncedLoadOptions]);

  // Handle selection change
  const handleChange = useCallback(async (selected: OptionWithMeta | null) => {
    const newValue = selected?.value || '';
    onChange(newValue);

    // Validate if validator provided
    if (onValidate && newValue) {
      setValidationState({ status: 'validating' });
      try {
        const result = await onValidate(newValue);
        setValidationState({
          status: result.valid ? 'valid' : 'invalid',
          message: result.message
        });
      } catch {
        setValidationState({ status: 'invalid', message: 'Validation failed' });
      }
    } else {
      setValidationState({ status: 'idle' });
    }
  }, [onChange, onValidate]);

  // Find selected option
  const selectedOption = useMemo(() => {
    if (!value) return null;
    const found = options.find(opt => opt.value === value);
    if (found) return found;
    // Create option for unknown values
    return { label: value, value, description: '' };
  }, [value, options]);

  // Generate JsonPath options from sample payload
  const jsonPathOptions = useMemo((): OptionWithMeta[] => {
    if (!allowJsonPath || !samplePayload || Object.keys(samplePayload).length === 0) {
      return [];
    }

    const extractPaths = (obj: Record<string, unknown>, prefix: string): OptionWithMeta[] => {
      const opts: OptionWithMeta[] = [];

      for (const [key, val] of Object.entries(obj)) {
        const path = prefix ? `${prefix}.${key}` : key;
        const jsonPath = `{{$.payload.${path}}}`;

        opts.push({
          label: jsonPath,
          value: jsonPath,
          description: `${typeof val === 'object' ? 'object' : typeof val}`,
          type: typeof val as any,
          category: 'JsonPath',
          icon: '🔗'
        });

        if (val && typeof val === 'object' && !Array.isArray(val)) {
          opts.push(...extractPaths(val as Record<string, unknown>, path));
        }
      }

      return opts;
    };

    return extractPaths(samplePayload, '');
  }, [allowJsonPath, samplePayload]);

  // Combine all options
  const allOptions = useMemo(() => {
    const combined = [...options];

    // Add JsonPath options if enabled and relevant
    if (allowJsonPath && jsonPathOptions.length > 0) {
      combined.push(...jsonPathOptions);
    }

    // Group options if groupBy is specified
    if (groupBy) {
      const groups = new Map<string, OptionWithMeta[]>();

      for (const opt of combined) {
        const group = (opt as any)[groupBy] || 'Other';
        if (!groups.has(group)) {
          groups.set(group, []);
        }
        groups.get(group)!.push(opt);
      }

      return Array.from(groups.entries()).map(([label, opts]) => ({
        label,
        options: opts
      }));
    }

    return combined;
  }, [options, jsonPathOptions, allowJsonPath, groupBy]);

  // Preview data for JsonPath values
  useEffect(() => {
    if (!showPreview || !value?.startsWith('{{')) return;

    // Extract path from template
    const pathMatch = value.match(/\{\{\$\.payload\.(.+)\}\}/);
    if (pathMatch && samplePayload) {
      const path = pathMatch[1].split('.');
      let data: unknown = samplePayload;

      for (const key of path) {
        if (data && typeof data === 'object') {
          data = (data as Record<string, unknown>)[key];
        } else {
          data = undefined;
          break;
        }
      }

      setPreviewData(data);
    } else {
      setPreviewData(null);
    }
  }, [value, samplePayload, showPreview]);

  // Custom filter for JsonPath matching
  const filterOption = useCallback((option: { label: string; value: string; data: OptionWithMeta }, inputValue: string) => {
    const searchLower = inputValue.toLowerCase();
    return (
      option.label.toLowerCase().includes(searchLower) ||
      option.value.toLowerCase().includes(searchLower) ||
      (option.data.description?.toLowerCase().includes(searchLower) ?? false)
    );
  }, []);

  return (
    <div className={`advanced-data-selector ${error ? 'has-error' : ''} ${disabled ? 'disabled' : ''}`}>
      <div className="selector-wrapper">
        <Select<OptionWithMeta, false>
          ref={selectRef}
          inputId={id}
          value={selectedOption}
          onChange={handleChange}
          options={allOptions as any}
          placeholder={placeholder}
          isSearchable={isSearchable}
          isClearable={isClearable}
          isDisabled={disabled}
          isLoading={isLoading}
          inputValue={inputValue}
          onInputChange={handleInputChange}
          filterOption={filterOption}
          styles={customStyles}
          components={{
            Option: CustomOption as any,
            SingleValue: CustomSingleValue as any,
            DropdownIndicator: (props) => (
              <components.DropdownIndicator {...props}>
                {isLoading ? <Loader2 size={16} className="spin" /> : <Database size={16} />}
              </components.DropdownIndicator>
            )
          }}
          noOptionsMessage={({ inputValue }) =>
            inputValue.length < 2
              ? 'Type at least 2 characters to search'
              : 'No options found'
          }
          loadingMessage={() => 'Searching...'}
        />

        {validationState.status !== 'idle' && (
          <div className={`validation-indicator ${validationState.status}`}>
            {validationState.status === 'validating' && <Loader2 size={14} className="spin" />}
            {validationState.status === 'valid' && <CheckCircle size={14} />}
            {validationState.status === 'invalid' && <AlertCircle size={14} />}
          </div>
        )}
      </div>

      {(error || validationState.message || helperText) && (
        <div className="selector-feedback">
          {error && <span className="error-text">{error}</span>}
          {validationState.message && (
            <span className={`validation-text ${validationState.status}`}>
              {validationState.message}
            </span>
          )}
          {helperText && !error && !validationState.message && (
            <span className="helper-text">{helperText}</span>
          )}
        </div>
      )}

      {showPreview && previewData !== null && (
        <div className="data-preview">
          <div className="preview-header">
            <span className="preview-label">Preview:</span>
            <span className="preview-type">{typeof previewData}</span>
          </div>
          <pre className="preview-content">
            {typeof previewData === 'object'
              ? JSON.stringify(previewData, null, 2)
              : String(previewData)}
          </pre>
        </div>
      )}

      {allowJsonPath && (
        <div className="jsonpath-hint">
          <span className="hint-icon">💡</span>
          <span>Use <code>{'{{$.payload.path}}'}</code> to reference webhook data</span>
        </div>
      )}
    </div>
  );
};

export default AdvancedDataSelector;
