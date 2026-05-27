import { useQuery, useMutation, useQueryClient } from '@tanstack/react-query';
import { api } from '@/api/axios';
import { useState } from 'react';
import { Plus, Trash2 } from 'lucide-react';
import toast from 'react-hot-toast';

export default function ProductList() {
  const qc = useQueryClient();
  const [open, setOpen] = useState(false);
  const [form, setForm] = useState<any>({ name: '', sku: '', unit: 'PCS', price: 0, gst_rate: 18 });

  const { data } = useQuery({ queryKey: ['products'], queryFn: async () => (await api.get('/products')).data });
  const create = useMutation({
    mutationFn: () => api.post('/products', form),
    onSuccess: () => { toast.success('Saved'); setOpen(false); qc.invalidateQueries({ queryKey: ['products'] }); },
    onError: (e:any) => toast.error(e?.response?.data?.message || 'Failed'),
  });
  const del = useMutation({
    mutationFn: (id: string) => api.delete(`/products/${id}`),
    onSuccess: () => qc.invalidateQueries({ queryKey: ['products'] }),
  });

  return (
    <div className="space-y-4">
      <div className="flex items-center justify-between">
        <h1 className="text-2xl font-bold">Products & Services</h1>
        <button className="btn-primary" onClick={() => setOpen(true)}><Plus size={16}/>Add</button>
      </div>
      <div className="card overflow-auto">
        <table className="w-full text-sm">
          <thead className="text-left text-slate-500"><tr>
            <th className="p-3">Name</th><th>SKU</th><th>HSN/SAC</th>
            <th className="text-right">Price</th><th>GST%</th><th></th>
          </tr></thead>
          <tbody>
            {(data?.data ?? []).map((p: any) => (
              <tr key={p._id} className="border-t border-slate-100 dark:border-slate-800">
                <td className="p-3">{p.name}</td><td>{p.sku}</td><td>{p.hsn ?? p.sac}</td>
                <td className="text-right">₹ {Number(p.price).toLocaleString('en-IN')}</td>
                <td>{p.gst_rate}%</td>
                <td className="text-right pr-3"><button className="text-red-600" onClick={()=>del.mutate(p._id)}><Trash2 size={16}/></button></td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>

      {open && (
        <div className="fixed inset-0 bg-black/30 grid place-items-center p-4 z-40">
          <div className="card w-full max-w-md p-5 space-y-3">
            <h2 className="font-semibold text-lg">Add product</h2>
            {[['name','Name'],['sku','SKU'],['hsn','HSN/SAC'],['unit','Unit'],['price','Price'],['gst_rate','GST %']]
              .map(([k,l])=>(
                <div key={k}>
                  <label className="label">{l}</label>
                  <input className="input" type={['price','gst_rate'].includes(k) ? 'number':'text'}
                    value={form[k] ?? ''} onChange={e=>setForm({ ...form, [k]: ['price','gst_rate'].includes(k) ? +e.target.value : e.target.value })}/>
                </div>
              ))}
            <div className="flex gap-2 justify-end pt-2">
              <button className="btn-secondary" onClick={()=>setOpen(false)}>Cancel</button>
              <button className="btn-primary" onClick={()=>create.mutate()}>Save</button>
            </div>
          </div>
        </div>
      )}
    </div>
  );
}
