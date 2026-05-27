import { useQuery } from '@tanstack/react-query';
import { useState } from 'react';
import { api } from '@/api/axios';

export default function GstReport() {
  const today = new Date();
  const [from, setFrom] = useState(new Date(today.getFullYear(), today.getMonth(), 1).toISOString().slice(0,10));
  const [to,   setTo]   = useState(new Date(today.getFullYear(), today.getMonth()+1, 0).toISOString().slice(0,10));

  const { data, refetch } = useQuery({
    queryKey: ['gst', from, to],
    queryFn: async () => (await api.get('/reports/gst', { params: { from, to } })).data,
  });

  return (
    <div className="space-y-4">
      <h1 className="text-2xl font-bold">GST Report</h1>
      <div className="card p-4 grid grid-cols-3 gap-3 items-end">
        <div><label className="label">From</label><input type="date" className="input" value={from} onChange={e=>setFrom(e.target.value)}/></div>
        <div><label className="label">To</label><input type="date" className="input" value={to} onChange={e=>setTo(e.target.value)}/></div>
        <button className="btn-primary" onClick={() => refetch()}>Generate</button>
      </div>
      {data && (
        <div className="grid md:grid-cols-2 gap-4">
          {['b2b','b2c'].map((k) => (
            <div key={k} className="card p-4">
              <h2 className="font-semibold uppercase mb-2">{k}</h2>
              {Object.entries(data[k]).map(([key, v]) => (
                <div key={key} className="flex justify-between text-sm py-1 border-b border-slate-100 dark:border-slate-800">
                  <span className="capitalize">{key}</span>
                  <span>{typeof v === 'number' && key !== 'count' ? `₹ ${Number(v).toLocaleString('en-IN')}` : v}</span>
                </div>
              ))}
            </div>
          ))}
        </div>
      )}
    </div>
  );
}
