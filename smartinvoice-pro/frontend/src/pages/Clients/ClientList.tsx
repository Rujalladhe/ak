import { useQuery, useMutation, useQueryClient } from '@tanstack/react-query';
import { api } from '@/api/axios';
import { useState } from 'react';
import toast from 'react-hot-toast';
import { Plus, Trash2 } from 'lucide-react';

export default function ClientList() {
  const qc = useQueryClient();
  const [open, setOpen] = useState(false);
  const [form, setForm] = useState<any>({ name: '', email: '', mobile: '', gstin: '', pan: '' });

  const { data, isLoading } = useQuery({
    queryKey: ['clients'],
    queryFn: async () => (await api.get('/clients')).data,
  });
  const create = useMutation({
    mutationFn: () => api.post('/clients', form),
    onSuccess: () => { toast.success('Client added'); setOpen(false); qc.invalidateQueries({ queryKey: ['clients'] }); },
    onError: (e: any) => toast.error(e?.response?.data?.message || 'Failed'),
  });
  const del = useMutation({
    mutationFn: (id: string) => api.delete(`/clients/${id}`),
    onSuccess: () => qc.invalidateQueries({ queryKey: ['clients'] }),
  });

  return (
    <div className="space-y-4">
      <div className="flex items-center justify-between">
        <h1 className="text-2xl font-bold">Clients</h1>
        <button className="btn-primary" onClick={() => setOpen(true)}><Plus size={16}/>Add</button>
      </div>
      <div className="card overflow-auto">
        <table className="w-full text-sm">
          <thead className="text-left text-slate-500"><tr>
            <th className="p-3">Name</th><th>Email</th><th>Mobile</th><th>GSTIN</th><th></th>
          </tr></thead>
          <tbody>
            {isLoading && <tr><td colSpan={5} className="p-6 text-center">Loading…</td></tr>}
            {(data?.data ?? []).map((c: any) => (
              <tr key={c._id} className="border-t border-slate-100 dark:border-slate-800">
                <td className="p-3">{c.company ?? c.name}</td>
                <td>{c.email}</td><td>{c.mobile}</td><td>{c.gstin}</td>
                <td className="text-right pr-3">
                  <button className="text-red-600" onClick={() => del.mutate(c._id)}><Trash2 size={16}/></button>
                </td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>

      {open && (
        <div className="fixed inset-0 bg-black/30 grid place-items-center p-4 z-40">
          <div className="card w-full max-w-md p-5 space-y-3">
            <h2 className="font-semibold text-lg">Add client</h2>
            {['name', 'company', 'email', 'mobile', 'gstin', 'pan'].map((f) => (
              <div key={f}>
                <label className="label capitalize">{f}</label>
                <input className="input" value={form[f] ?? ''} onChange={(e) => setForm({ ...form, [f]: e.target.value })}/>
              </div>
            ))}
            <div className="flex gap-2 justify-end pt-2">
              <button className="btn-secondary" onClick={() => setOpen(false)}>Cancel</button>
              <button className="btn-primary" onClick={() => create.mutate()}>Save</button>
            </div>
          </div>
        </div>
      )}
    </div>
  );
}
