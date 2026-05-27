import { describe, it, expect, vi, beforeEach } from 'vitest';

vi.mock('axios', () => {
  const post = vi.fn();
  return { default: { post } };
});

import axios from 'axios';
import { useAuth } from '@/store/auth';

describe('auth store', () => {
  beforeEach(() => {
    useAuth.setState({ user: null, accessToken: null, refreshToken: null });
    (axios.post as any).mockReset();
  });

  it('login stores access and refresh tokens', async () => {
    (axios.post as any).mockResolvedValue({ data: {
      user: { id: '1', name: 'X', email: 'x@y.in', tenant_id: 't' },
      tokens: { access_token: 'AT', refresh_token: 'RT', expires_in: 900 },
    }});
    await useAuth.getState().login('x@y.in', 'pw');
    expect(useAuth.getState().accessToken).toBe('AT');
    expect(useAuth.getState().refreshToken).toBe('RT');
    expect(useAuth.getState().user?.email).toBe('x@y.in');
  });

  it('hasPermission resolves wildcards', () => {
    useAuth.setState({ user: { id: '1', name: '', email: '', tenant_id: null, permissions: ['invoice.*'] } });
    expect(useAuth.getState().hasPermission('invoice.create')).toBe(true);
    expect(useAuth.getState().hasPermission('client.delete')).toBe(false);

    useAuth.setState({ user: { id: '1', name: '', email: '', tenant_id: null, permissions: ['*'] } });
    expect(useAuth.getState().hasPermission('anything.even.deep')).toBe(true);
  });
});
