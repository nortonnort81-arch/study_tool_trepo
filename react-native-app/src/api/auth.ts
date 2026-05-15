import { apiGet, apiPost, refreshCsrfToken, setCsrfToken } from './client';
import type { User } from '../types';

type LoginResponse = {
  success: true;
  csrf_token: string;
  user: User;
};

export async function bootstrapSession(): Promise<User | null> {
  try {
    await refreshCsrfToken();
    const me = await apiGet<{ success: true; data: User }>('/api/auth.php?action=me');
    return me.data;
  } catch {
    return null;
  }
}

export async function login(identifier: string, password: string): Promise<User> {
  await refreshCsrfToken();
  const result = await apiPost<LoginResponse>('/api/auth.php?action=login', { identifier, password });
  setCsrfToken(result.csrf_token);
  return result.user;
}

export async function register(
  username: string,
  email: string,
  password: string,
  password2: string
): Promise<void> {
  await refreshCsrfToken();
  await apiPost('/api/auth.php?action=register', { username, email, password, password2 });
}

export async function logout(): Promise<void> {
  await apiPost('/api/auth.php?action=logout');
}
