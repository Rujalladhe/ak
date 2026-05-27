import { create } from 'zustand';
import { persist } from 'zustand/middleware';
import axios from 'axios';

type User = { id: string; name: string; email: string; tenant_id: string | null; permissions?: string[]; roles?: string[]; };
type Tokens = { access_token: string; refresh_token: string; expires_in: number; };

type AuthState = {
  user: User | null;
  accessToken: string | null;
  refreshToken: string | null;
  login: (email: string, password: string) => Promise<void>;
  loginWithOtp: (channel: 'email'|'sms', target: string, otp: string) => Promise<void>;
  sendOtp: (channel: 'email'|'sms', target: string) => Promise<void>;
  register: (payload: any) => Promise<void>;
  refresh: () => Promise<string>;
  logout: () => void;
  hasPermission: (perm: string) => boolean;
};

const base = import.meta.env.VITE_API_URL ?? '/api/v1';

export const useAuth = create<AuthState>()(
  persist(
    (set, get) => ({
      user: null,
      accessToken: null,
      refreshToken: null,
      async login(email, password) {
        const { data } = await axios.post(`${base}/auth/login`, { email, password });
        set({ user: data.user, accessToken: data.tokens.access_token, refreshToken: data.tokens.refresh_token });
      },
      async sendOtp(channel, target) {
        await axios.post(`${base}/auth/otp/send`, { channel, target });
      },
      async loginWithOtp(channel, target, otp) {
        const { data } = await axios.post(`${base}/auth/otp/verify`, { channel, target, otp });
        set({ user: data.user, accessToken: data.tokens.access_token, refreshToken: data.tokens.refresh_token });
      },
      async register(payload) {
        const { data } = await axios.post(`${base}/auth/register`, payload);
        set({ user: data.user, accessToken: data.tokens.access_token, refreshToken: data.tokens.refresh_token });
      },
      async refresh() {
        const rt = get().refreshToken;
        if (!rt) throw new Error('No refresh token');
        const { data } = await axios.post(`${base}/auth/refresh`, { refresh_token: rt });
        const t = data as Tokens;
        set({ accessToken: t.access_token, refreshToken: t.refresh_token });
        return t.access_token;
      },
      logout() {
        set({ user: null, accessToken: null, refreshToken: null });
        window.location.assign('/login');
      },
      hasPermission(perm: string) {
        const p = get().user?.permissions ?? [];
        if (p.includes('*') || p.includes(perm)) return true;
        const [d] = perm.split('.');
        return p.includes(`${d}.*`);
      },
    }),
    { name: 'sip-auth' },
  ),
);
