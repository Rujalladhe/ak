import axios, { AxiosError, AxiosRequestConfig } from 'axios';
import { useAuth } from '@/store/auth';

export const api = axios.create({
  baseURL: import.meta.env.VITE_API_URL ?? '/api/v1',
  timeout: 20_000,
});

api.interceptors.request.use((cfg) => {
  const token = useAuth.getState().accessToken;
  if (token) cfg.headers.Authorization = `Bearer ${token}`;
  return cfg;
});

let refreshing: Promise<string> | null = null;

api.interceptors.response.use(
  (r) => r,
  async (err: AxiosError) => {
    const original = err.config as AxiosRequestConfig & { _retry?: boolean };
    if (err.response?.status === 401 && !original._retry) {
      original._retry = true;
      try {
        refreshing ??= useAuth.getState().refresh();
        const fresh = await refreshing;
        refreshing = null;
        original.headers = { ...original.headers, Authorization: `Bearer ${fresh}` };
        return api.request(original);
      } catch (e) {
        useAuth.getState().logout();
        throw e;
      }
    }
    return Promise.reject(err);
  },
);
