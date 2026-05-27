import { useQuery } from '@tanstack/react-query';
import { api } from '@/api/axios';

export default function PaymentList() {
  const { data } = useQuery({ queryKey: ['payments'], queryFn: async () => (await api.get('/payments')).data });
  return (
    <div className="space-y-4">
      <h1 className="text-2xl font-bold">Payments</h1>
      <div className="card overflow-auto">
        <table className="w-full text-sm">
          <thead className="text-left text-slate-500"><tr>
            <th className="p-3">Date</th><th>Method</th><th>Reference</th><th>Invoice</th><th className="text-right">Amount</th><th>Status</th>
          </tr></thead>
          <tbody>
            {(data?.data ?? []).map((p: any) => (
              <tr key={p._id} className="border-t border-slate-100 dark:border-slate-800">
                <td className="p-3">{new Date(p.paid_at?.$date ?? p.paid_at).toLocaleString('en-IN')}</td>
                <td>{p.method}</td><td>{p.provider_ref ?? p.utr}</td><td>{p.invoice_id}</td>
                <td className="text-right">₹ {Number(p.amount ?? 0).toLocaleString('en-IN')}</td>
                <td><span className="badge-success">{p.status}</span></td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>
    </div>
  );
}
