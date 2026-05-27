import { useQuery } from '@tanstack/react-query';
import { api } from '@/api/axios';

export default function ReceiptList() {
  const { data } = useQuery({
    queryKey: ['receipts'],
    queryFn: async () => (await api.get('/payments', { params: { per_page: 50 } })).data,
  });
  return (
    <div className="space-y-4">
      <h1 className="text-2xl font-bold">Receipts</h1>
      <div className="card overflow-auto">
        <table className="w-full text-sm">
          <thead className="text-left text-slate-500"><tr>
            <th className="p-3">Receipt</th><th>Date</th><th>Amount</th><th></th>
          </tr></thead>
          <tbody>
            {(data?.data ?? []).filter((p:any)=>p.receipt_id).map((p:any) => (
              <tr key={p._id} className="border-t border-slate-100 dark:border-slate-800">
                <td className="p-3">{p.receipt_id}</td>
                <td>{new Date(p.paid_at?.$date ?? p.paid_at).toLocaleDateString('en-IN')}</td>
                <td>₹ {Number(p.amount ?? 0).toLocaleString('en-IN')}</td>
                <td>{p.receipt?.pdf_url && <a className="text-brand-700" href={p.receipt.pdf_url} target="_blank" rel="noreferrer">PDF</a>}</td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>
    </div>
  );
}
