import { JSONPath } from 'jsonpath-plus';
import type { JsonPathVariable, TemplateContext } from '@/types';

export interface ParsedTemplate {
  raw: string;
  variables: string[];
  expressions: string[];
  hasErrors: boolean;
  errors: string[];
}

export interface EvaluatedTemplate {
  result: string;
  usedVariables: string[];
  errors: string[];
}

const TEMPLATE_REGEX = /\{\{([^}]+)\}\}/g;
const EXPRESSION_REGEX = /\{\%([^%]+)\%\}/g;

export function parseTemplate(template: string): ParsedTemplate {
  const variables: string[] = [];
  const expressions: string[] = [];
  const errors: string[] = [];

  let match: RegExpExecArray | null;

  // Extract JsonPath variables {{$.path.to.value}}
  const varRegex = new RegExp(TEMPLATE_REGEX.source, 'g');
  while ((match = varRegex.exec(template)) !== null) {
    const path = match[1].trim();
    if (path.startsWith('$.') || path.startsWith('$[')) {
      variables.push(path);
    } else {
      errors.push(`Invalid JsonPath: ${path} - must start with $. or $[`);
    }
  }

  // Extract expressions {% expression %}
  const exprRegex = new RegExp(EXPRESSION_REGEX.source, 'g');
  while ((match = exprRegex.exec(template)) !== null) {
    expressions.push(match[1].trim());
  }

  return {
    raw: template,
    variables,
    expressions,
    hasErrors: errors.length > 0,
    errors
  };
}

export function evaluateTemplate(
  template: string,
  context: TemplateContext
): EvaluatedTemplate {
  const usedVariables: string[] = [];
  const errors: string[] = [];

  // Build the full context object for JsonPath
  const fullContext = {
    payload: context.payload || {},
    headers: context.headers || {},
    webhook: context.webhook || {},
    meta: context.meta || {
      timestamp: new Date().toISOString(),
      ip_address: '',
      event_type: ''
    }
  };

  let result = template;

  // Replace JsonPath variables
  result = result.replace(TEMPLATE_REGEX, (match, path: string) => {
    const trimmedPath = path.trim();
    try {
      const values = JSONPath({ path: trimmedPath, json: fullContext });
      if (values.length > 0) {
        usedVariables.push(trimmedPath);
        const value = values[0];
        // Handle different value types
        if (value === null || value === undefined) {
          return '';
        }
        if (typeof value === 'object') {
          return JSON.stringify(value);
        }
        return String(value);
      }
      errors.push(`No value found for path: ${trimmedPath}`);
      return match; // Keep original if not found
    } catch (error) {
      errors.push(`Error evaluating path ${trimmedPath}: ${(error as Error).message}`);
      return match;
    }
  });

  // Replace expressions (simple evaluations)
  result = result.replace(EXPRESSION_REGEX, (match, expression: string) => {
    try {
      const expr = expression.trim();
      // Handle common expressions
      if (expr === 'now' || expr === 'timestamp') {
        return new Date().toISOString();
      }
      if (expr === 'unix_timestamp') {
        return Math.floor(Date.now() / 1000).toString();
      }
      if (expr.startsWith('date:')) {
        const format = expr.slice(5);
        return formatDate(new Date(), format);
      }
      if (expr.startsWith('uuid')) {
        return generateUUID();
      }
      if (expr.startsWith('random:')) {
        const length = parseInt(expr.slice(7), 10) || 16;
        return generateRandomString(length);
      }
      // Try to evaluate as JsonPath-based expression
      const jsonPathMatch = expr.match(/^\$\..+/);
      if (jsonPathMatch) {
        const values = JSONPath({ path: expr, json: fullContext });
        if (values.length > 0) {
          return String(values[0]);
        }
      }
      return match;
    } catch (error) {
      errors.push(`Error evaluating expression: ${(error as Error).message}`);
      return match;
    }
  });

  return {
    result,
    usedVariables,
    errors
  };
}

export function extractVariablesFromData(
  data: Record<string, unknown>,
  prefix = '$'
): JsonPathVariable[] {
  const variables: JsonPathVariable[] = [];

  function traverse(obj: unknown, path: string): void {
    if (obj === null || obj === undefined) {
      variables.push({
        path,
        description: `Value at ${path}`,
        type: 'string',
        example: null
      });
      return;
    }

    if (Array.isArray(obj)) {
      variables.push({
        path,
        description: `Array at ${path}`,
        type: 'array',
        example: obj.slice(0, 3)
      });
      // Also add wildcard accessor
      variables.push({
        path: `${path}[*]`,
        description: `All items in array at ${path}`,
        type: 'array',
        example: obj[0]
      });
      // Add first element path
      if (obj.length > 0) {
        traverse(obj[0], `${path}[0]`);
      }
      return;
    }

    if (typeof obj === 'object') {
      for (const [key, value] of Object.entries(obj)) {
        const newPath = `${path}.${key}`;
        const valueType = getValueType(value);

        variables.push({
          path: newPath,
          description: `${key} (${valueType})`,
          type: valueType,
          example: typeof value === 'object' ? JSON.stringify(value).slice(0, 50) : value
        });

        if (typeof value === 'object' && value !== null) {
          traverse(value, newPath);
        }
      }
      return;
    }

    variables.push({
      path,
      description: `Value at ${path}`,
      type: getValueType(obj),
      example: obj
    });
  }

  traverse(data, prefix);
  return variables;
}

function getValueType(value: unknown): 'string' | 'number' | 'boolean' | 'object' | 'array' {
  if (Array.isArray(value)) return 'array';
  if (value === null) return 'object';
  const type = typeof value;
  if (type === 'string' || type === 'number' || type === 'boolean') return type;
  if (type === 'object') return 'object';
  return 'string';
}

function formatDate(date: Date, format: string): string {
  const pad = (n: number): string => n.toString().padStart(2, '0');

  const replacements: Record<string, string> = {
    YYYY: date.getFullYear().toString(),
    MM: pad(date.getMonth() + 1),
    DD: pad(date.getDate()),
    HH: pad(date.getHours()),
    mm: pad(date.getMinutes()),
    ss: pad(date.getSeconds()),
    SSS: date.getMilliseconds().toString().padStart(3, '0')
  };

  let result = format;
  for (const [key, value] of Object.entries(replacements)) {
    result = result.replace(key, value);
  }
  return result;
}

function generateUUID(): string {
  return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, (c) => {
    const r = (Math.random() * 16) | 0;
    const v = c === 'x' ? r : (r & 0x3) | 0x8;
    return v.toString(16);
  });
}

function generateRandomString(length: number): string {
  const chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789';
  let result = '';
  for (let i = 0; i < length; i++) {
    result += chars.charAt(Math.floor(Math.random() * chars.length));
  }
  return result;
}

export function validateJsonPath(path: string): { valid: boolean; error?: string } {
  if (!path) {
    return { valid: false, error: 'Path is empty' };
  }

  if (!path.startsWith('$')) {
    return { valid: false, error: 'Path must start with $' };
  }

  try {
    // Try to parse the path
    JSONPath({ path, json: {} });
    return { valid: true };
  } catch (error) {
    return { valid: false, error: (error as Error).message };
  }
}

export function suggestJsonPaths(
  data: Record<string, unknown>,
  partialPath: string
): string[] {
  const allVariables = extractVariablesFromData(data);
  const paths = allVariables.map(v => v.path);

  if (!partialPath) {
    return paths.slice(0, 20);
  }

  const lowerPartial = partialPath.toLowerCase();
  return paths
    .filter(p => p.toLowerCase().includes(lowerPartial))
    .sort((a, b) => {
      // Prioritize paths that start with the partial
      const aStarts = a.toLowerCase().startsWith(lowerPartial);
      const bStarts = b.toLowerCase().startsWith(lowerPartial);
      if (aStarts && !bStarts) return -1;
      if (!aStarts && bStarts) return 1;
      return a.length - b.length;
    })
    .slice(0, 20);
}

export function getPathValue(
  data: Record<string, unknown>,
  path: string
): unknown {
  try {
    const values = JSONPath({ path, json: data });
    return values.length > 0 ? values[0] : undefined;
  } catch {
    return undefined;
  }
}

export const BUILTIN_VARIABLES = [
  { path: '{% now %}', description: 'Current ISO timestamp', type: 'string' as const },
  { path: '{% unix_timestamp %}', description: 'Current Unix timestamp', type: 'number' as const },
  { path: '{% uuid %}', description: 'Generate a UUID v4', type: 'string' as const },
  { path: '{% random:16 %}', description: 'Generate random string (16 chars)', type: 'string' as const },
  { path: '{% date:YYYY-MM-DD %}', description: 'Formatted date', type: 'string' as const }
] as JsonPathVariable[];
