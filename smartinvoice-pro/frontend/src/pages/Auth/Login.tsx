import { useState } from 'react';
import { useNavigate, Link } from 'react-router-dom';
import toast from 'react-hot-toast';
import { useAuth } from '@/store/auth';

export default function Login() {
  const { login, sendOtp, loginWithOtp } = useAuth();
  const [mode, setMode] = useState<'password'|'otp'>('password');
  const [email, setEmail] = useState('');
  const [password, setPwd] = useState('');
  const [otpSent, setSent] = useState(false);
  const [otp, setOtp] = useState('');
  const [busy, setBusy] = useState(false);
  const nav = useNavigate();

  const submit = async (e: React.FormEvent) => {
    e.preventDefault();
    setBusy(true);
    try {
      if (mode === 'password') {
        await login(email, password); nav('/');
      } else if (!otpSent) {
        await sendOtp('email', email); setSent(true); toast.success('OTP sent');
      } else {
        await loginWithOtp('email', email, otp); nav('/');
      }
    } catch (e: any) {
      toast.error(e?.response?.data?.message || 'Failed');
    } finally { setBusy(false); }
  };

  return (
    <form onSubmit={submit} className="space-y-4">
      <h1 className="text-2xl font-bold">Sign in</h1>
      <div className="flex gap-2 text-sm">
        <button type="button" className={mode==='password'?'font-semibold text-brand-700':'text-slate-500'} onClick={()=>setMode('password')}>Password</button>
        <span className="text-slate-300">•</span>
        <button type="button" className={mode==='otp'?'font-semibold text-brand-700':'text-slate-500'} onClick={()=>setMode('otp')}>OTP</button>
      </div>
      <div>
        <label className="label">Email</label>
        <input type="email" className="input" value={email} onChange={e=>setEmail(e.target.value)} required/>
      </div>
      {mode === 'password' && (
        <div>
          <label className="label">Password</label>
          <input type="password" className="input" value={password} onChange={e=>setPwd(e.target.value)} required/>
          <div className="text-right mt-1"><Link to="/forgot" className="text-sm text-brand-700">Forgot password?</Link></div>
        </div>
      )}
      {mode === 'otp' && otpSent && (
        <div>
          <label className="label">Enter 6-digit OTP</label>
          <input className="input tracking-widest text-center" maxLength={6} value={otp} onChange={e=>setOtp(e.target.value)} required/>
        </div>
      )}
      <button className="btn-primary w-full" disabled={busy}>
        {busy ? 'Please wait…' : mode==='password' ? 'Sign in' : otpSent ? 'Verify OTP' : 'Send OTP'}
      </button>
      <p className="text-sm text-center text-slate-600">No account? <Link to="/register" className="text-brand-700 font-medium">Register</Link></p>
    </form>
  );
}
