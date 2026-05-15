import { API_BASE_URL } from './config';

type JsonObject = Record<string, unknown>;

let csrfToken = '';

function buildUrl(path: string): string {
  return `${API_BASE_URL}${path.startsWith('/') ? path : `/${path}`}`;
}

export async function apiGet<T>(path: string): Promise<T> {
  const response = await fetch(buildUrl(path), {
    method: 'GET',
    headers: { Accept: 'application/json' },
    credentials: 'include',
  });

  const data = (await response.json()) as JsonObject;
  if (!response.ok || data.success === false) {
    throw new Error(String(data.error ?? 'Request failed.'));
  }
  return data as T;
}

export async function apiPost<T>(path: string, payload: JsonObject = {}): Promise<T> {
  const response = await fetch(buildUrl(path), {
    method: 'POST',
    headers: {
      Accept: 'application/json',
      'Content-Type': 'application/json',
    },
    credentials: 'include',
    body: JSON.stringify({
      ...payload,
      csrf_token: csrfToken,
    }),
  });

  const data = (await response.json()) as JsonObject;
  if (!response.ok || data.success === false) {
    throw new Error(String(data.error ?? 'Request failed.'));
  }
  return data as T;
}

export async function refreshCsrfToken(): Promise<string> {
  const data = await apiGet<{ success: true; csrf_token: string }>('/api/auth.php?action=csrf');
  csrfToken = data.csrf_token;
  return csrfToken;
}

export function setCsrfToken(next: string): void {
  csrfToken = next;
}
