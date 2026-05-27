import { useState, useEffect } from 'react';
import { useParams } from 'react-router-dom';
import axios from 'axios';
import toast from 'react-hot-toast';

export default function PortalQuotation() {
  const { token } = useParams();
  const base = import.meta.env.VITE_API_URL ?? '/api/v1';
  const [q, setQ] = useState<any>(null);
  const [otp, setOtp] = useState('');
  const [otpSent, setSent] = useState(false);
  const [busy, setBusy] = useState(false);

  useEffect(() => {
    axios.get(`${base}/portal/quotations/${token}`).then(r => setQ(r.data)).catch(()=>toast.error('Invalid link'));
  }, [token]);

  const sendOtp = async () => {
    setBusy(true);
    try { await axios.post(`${base}/portal/quotations/${token}/otp`); setSent(true); toast.success('OTP sent to your email'); }
    catch (e: any) { toast.error(e?.response?.data?.message || 'Failed'); }
    finally { setBusy(false); }
  };
  const approve = async () => {
    setBusy(true);
    try {
      await axios.post(`${base}/portal/quotations/${token}/approve`, { method: 'otp', otp });
      toast.success('Approved! Invoice will arrive shortly.');
      setQ({ ...q, status: 'approved' });
    } catch (e: any) { toast.error(e?.response?.data?.message || 'Failed'); }
    finally { setBusy(false); }
  };

  if (!q) return <div className="p-10 text-center">Loading…</div>;
  const t = q.totals ?? {};
  return (
    <div className="max-w-3xl mx-auto p-6 space-y-5">
      <div className="flex justify-between items-start">
        <div>
          <h1 className="text-2xl font-bold">Quotation {q.number}</h1>
          <div className="text-slate-500 text-sm">Date {q.date} · Valid until {q.valid_until}</div>
        </div>
        <span className="badge-neutral text-base">{q.status}</span>
      </div>

      <div className="card overflow-auto">
        <table className="w-full text-sm">
          <thead className="bg-slate-100 text-left"><tr>
            <th className="p-3">Item</th><th>Qty</th><th>Rate</th><th>GST</th><th className="text-right">Total</th>
          </tr></thead>
          <tbody>
            {(q.items ?? []).map((i: any, idx: number) => (
              <tr key={idx} className="border-t">
                <td className="p-3">{i.name}</td>
                <td>{i.qty} {i.unit}</td>
                <td>₹ {i.price}</td>
                <td>{i.gst_rate}%</td>
                <td className="text-right">₹ {i.total}</td>
              </tr>
            ))}
          </tbody>
        </table>
        <div className="text-right p-4">
          <div className="text-xl font-bold">Grand: ₹ {Number(t.grand_total ?? 0).toLocaleString('en-IN')}</div>
        </div>
      </div>

      {q.status !== 'approved' && (
        <div className="card p-4">
          <h2 className="font-semibold mb-2">Approve this quotation</h2>
          {!otpSent
            ? <button className="btn-primary" onClick={sendOtp} disabled={busy}>Send OTP to my email</button>
            : <div className="flex gap-2">
                <input className="input" maxLength={6} placeholder="6-digit OTP" value={otp} onChange={e=>setOtp(e.target.value)}/>
                <button className="btn-primary" disabled={busy || otp.length!==6} onClick={approve}>Approve</button>
              </div>}
        </div>
      )}
    </div>
  );
}
