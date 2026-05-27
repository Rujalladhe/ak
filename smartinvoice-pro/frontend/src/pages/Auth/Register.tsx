import { useState } from 'react';
import { Link, useNavigate } from 'react-router-dom';
import toast from 'react-hot-toast';
import { useAuth } from '@/store/auth';

export default function Register() {
  const { register } = useAuth();
  const nav = useNavigate();
  const [form, setForm] = useState({ company_name: '', name: '', email: '', password: '', mobile: '', gstin: '', pan: '' });
  const [busy, setBusy] = useState(false);

  const set = (k: string, v: string) => setForm({ ...form, [k]: v });
  const submit = async (e: React.FormEvent) => {
    e.preventDefault(); setBusy(true);
    try { await register(form); toast.success('Welcome!'); nav('/'); }
    catch (e: any) { toast.error(e?.response?.data?.message || 'Failed'); }
    finally { setBusy(false); }
  };

  return (
    <form onSubmit={submit} className="space-y-3">
      <h1 className="text-2xl font-bold">Create your account</h1>
      <p className="text-slate-500 text-sm">14-day free trial — no card required.</p>

      <div><label className="label">Company name</label><input className="input" value={form.company_name} onChange={e=>set('company_name', e.target.value)} required/></div>
      <div className="grid grid-cols-2 gap-3">
        <div><label className="label">Your name</label><input className="input" value={form.name} onChange={e=>set('name', e.target.value)} required/></div>
        <div><label className="label">Mobile</label><input className="input" value={form.mobile} onChange={e=>set('mobile', e.target.value)} required/></div>
      </div>
      <div><label className="label">Email</label><input className="input" type="email" value={form.email} onChange={e=>set('email', e.target.value)} required/></div>
      <div><label className="label">Password</label><input className="input" type="password" minLength={8} value={form.password} onChange={e=>set('password', e.target.value)} required/></div>
      <div className="grid grid-cols-2 gap-3">
        <div><label className="label">GSTIN <span className="text-slate-400">(optional)</span></label><input className="input uppercase" maxLength={15} value={form.gstin} onChange={e=>set('gstin', e.target.value.toUpperCase())}/></div>
        <div><label className="label">PAN <span className="text-slate-400">(optional)</span></label><input className="input uppercase" maxLength={10} value={form.pan} onChange={e=>set('pan', e.target.value.toUpperCase())}/></div>
      </div>

      <button className="btn-primary w-full" disabled={busy}>{busy?'Creating…':'Create account'}</button>
      <p className="text-sm text-center text-slate-600">Already a user? <Link to="/login" className="text-brand-700 font-medium">Sign in</Link></p>
    </form>
  );
}
