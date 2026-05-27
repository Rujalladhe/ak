import { Link } from 'react-router-dom';
import { useQuery, useMutation, useQueryClient } from '@tanstack/react-query';
import { api } from '@/api/axios';
import toast from 'react-hot-toast';
import { Plus, Check, X } from 'lucide-react';

export default function QuotationList() {
  const qc = useQueryClient();
  const { data, isLoading } = useQuery({
    queryKey: ['quotations'],
    queryFn: async () => (await api.get('/quotations')).data,
  });

  const approve = useMutation({
    mutationFn: (id: string) => api.post(`/quotations/${id}/approve`, { method: 'portal' }),
    onSuccess: () => { toast.success('Approved — auto-converting to invoice'); qc.invalidateQueries({ queryKey: ['quotations'] }); },
  });
  const reject = useMutation({
    mutationFn: (id: string) => api.post(`/quotations/${id}/reject`, { reason: 'Rejected by admin' }),
    onSuccess: () => { toast('Rejected'); qc.invalidateQueries({ queryKey: ['quotations'] }); },
  });

  return (
    <div className="space-y-4">
      <div className="flex items-center justify-between">
        <h1 className="text-2xl font-bold">Quotations</h1>
        <Link to="/quotations/new" className="btn-primary"><Plus size={16}/>New</Link>
      </div>
      <div className="card overflow-auto">
        <table className="w-full text-sm">
          <thead className="text-left text-slate-500"><tr>
            <th className="p-3">Number</th><th>Date</th><th>Valid</th>
            <th className="text-right">Amount</th><th>Status</th><th></th>
          </tr></thead>
          <tbody>
            {isLoading && <tr><td colSpan={6} className="p-6 text-center">Loading…</td></tr>}
            {(data?.data ?? []).map((q: any) => (
              <tr key={q._id} className="border-t border-slate-100 dark:border-slate-800">
                <td className="p-3"><Link to={`/quotations/${q._id}`} className="text-brand-700 font-medium">{q.number}</Link></td>
                <td>{new Date(q.date?.$date ?? q.date).toLocaleDateString('en-IN')}</td>
                <td>{q.valid_until ? new Date(q.valid_until?.$date ?? q.valid_until).toLocaleDateString('en-IN') : '-'}</td>
                <td className="text-right">₹ {Number(q.totals?.grand_total ?? 0).toLocaleString('en-IN')}</td>
                <td><span className="badge-neutral">{q.status}</span></td>
                <td className="text-right pr-3">
                  {['draft','sent','viewed'].includes(q.status) && <>
                    <button className="text-emerald-600 mr-2" onClick={() => approve.mutate(q._id)} title="Approve & convert"><Check size={18}/></button>
                    <button className="text-red-600" onClick={() => reject.mutate(q._id)}><X size={18}/></button>
                  </>}
                </td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>
    </div>
  );
}
