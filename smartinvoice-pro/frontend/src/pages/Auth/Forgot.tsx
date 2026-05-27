import { useState } from 'react';
import { Link } from 'react-router-dom';
import toast from 'react-hot-toast';
import axios from 'axios';

export default function Forgot() {
  const [email, setEmail] = useState('');
  const [otp, setOtp] = useState('');
  const [pwd, setPwd] = useState('');
  const [stage, setStage] = useState<'request'|'reset'>('request');
  const base = import.meta.env.VITE_API_URL ?? '/api/v1';

  const submit = async (e: React.FormEvent) => {
    e.preventDefault();
    try {
      if (stage === 'request') {
        await axios.post(`${base}/auth/forgot-password`, { email });
        toast.success('OTP sent if account exists');
        setStage('reset');
      } else {
        await axios.post(`${base}/auth/reset-password`, { email, otp, password: pwd });
        toast.success('Password reset. Please sign in.');
        window.location.assign('/login');
      }
    } catch (e: any) { toast.error(e?.response?.data?.message || 'Failed'); }
  };

  return (
    <form onSubmit={submit} className="space-y-3">
      <h1 className="text-2xl font-bold">Forgot password</h1>
      <div><label className="label">Email</label><input className="input" type="email" value={email} onChange={e=>setEmail(e.target.value)} required/></div>
      {stage === 'reset' && (
        <>
          <div><label className="label">6-digit OTP</label><input className="input tracking-widest text-center" maxLength={6} value={otp} onChange={e=>setOtp(e.target.value)} required/></div>
          <div><label className="label">New password</label><input className="input" type="password" minLength={8} value={pwd} onChange={e=>setPwd(e.target.value)} required/></div>
        </>
      )}
      <button className="btn-primary w-full">{stage==='request'?'Send OTP':'Reset password'}</button>
      <p className="text-sm text-center"><Link className="text-brand-700" to="/login">Back to sign in</Link></p>
    </form>
  );
}
