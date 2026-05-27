import { Link } from 'react-router-dom';
import { useQuery } from '@tanstack/react-query';
import { api } from '@/api/axios';
import { Plus } from 'lucide-react';

const badgeFor = (s: string) => ({
  paid: 'badge-success', pending: 'badge-warn', overdue: 'badge-danger',
  partial: 'badge-warn', draft: 'badge-neutral', cancelled: 'badge-neutral',
} as any)[s] ?? 'badge-neutral';

export default function InvoiceList() {
  const { data } = useQuery({
    queryKey: ['invoices'],
    queryFn: async () => (await api.get('/invoices')).data,
  });

  return (
    <div className="space-y-4">
      <div className="flex items-center justify-between">
        <h1 className="text-2xl font-bold">Invoices</h1>
        <Link to="/invoices/new" className="btn-primary"><Plus size={16}/>New</Link>
      </div>
      <div className="card overflow-auto">
        <table className="w-full text-sm">
          <thead className="text-left text-slate-500"><tr>
            <th className="p-3">Number</th><th>Date</th><th>Due</th>
            <th className="text-right">Amount</th><th className="text-right">Balance</th><th>Status</th>
          </tr></thead>
          <tbody>
            {(data?.data ?? []).map((i: any) => (
              <tr key={i._id} className="border-t border-slate-100 dark:border-slate-800">
                <td className="p-3"><Link to={`/invoices/${i._id}`} className="text-brand-700 font-medium">{i.number}</Link></td>
                <td>{new Date(i.date?.$date ?? i.date).toLocaleDateString('en-IN')}</td>
                <td>{i.due_date ? new Date(i.due_date?.$date ?? i.due_date).toLocaleDateString('en-IN') : '-'}</td>
                <td className="text-right">₹ {Number(i.totals?.grand_total ?? 0).toLocaleString('en-IN')}</td>
                <td className="text-right">₹ {Number(i.balance ?? 0).toLocaleString('en-IN')}</td>
                <td><span className={badgeFor(i.status)}>{i.status}</span></td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>
    </div>
  );
}
