import { useState, useEffect } from 'react';
import { useQuery } from '@tanstack/react-query';
import { api } from '@/api/axios';
import toast from 'react-hot-toast';

export default function Company() {
  const { data: me } = useQuery({ queryKey: ['me'], queryFn: async () => (await api.get('/me')).data });
  const [form, setForm] = useState<any>({});
  useEffect(() => { if (me?.tenant) setForm(me.tenant); }, [me]);
  const save = async () => {
    try { await api.put('/me/tenant', form); toast.success('Saved'); }
    catch (e: any) { toast.error(e?.response?.data?.message ?? 'Failed'); }
  };
  return (
    <div className="space-y-4 max-w-2xl">
      <h1 className="text-2xl font-bold">Company settings</h1>
      <div className="card p-4 space-y-3">
        {[['name','Company name'],['gstin','GSTIN'],['pan','PAN'],['email','Email'],['mobile','Mobile'],['invoice_prefix','Invoice prefix'],['quotation_prefix','Quotation prefix']]
          .map(([k,l]) => (
            <div key={k}><label className="label">{l}</label>
              <input className="input" value={form[k] ?? ''} onChange={e=>setForm({ ...form, [k]: e.target.value })}/>
            </div>
          ))}
        <button className="btn-primary" onClick={save}>Save</button>
      </div>
    </div>
  );
}
