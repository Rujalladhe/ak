import { useQuery } from '@tanstack/react-query';
import { api } from '@/api/axios';
import { Banknote, FileText, Receipt, TrendingUp } from 'lucide-react';
import { LineChart, Line, XAxis, YAxis, ResponsiveContainer, CartesianGrid, Tooltip } from 'recharts';

export default function Dashboard() {
  const { data, isLoading } = useQuery({
    queryKey: ['dashboard'],
    queryFn: async () => (await api.get('/dashboard')).data,
  });

  const k = data?.kpis ?? {};
  return (
    <div className="space-y-6">
      <h1 className="text-2xl font-bold">Dashboard</h1>

      <div className="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <Kpi icon={FileText}  label="Pending approvals" value={k.pending_approvals ?? '-'} />
        <Kpi icon={Receipt}   label="Invoices this month" value={k.invoices_this_month ?? '-'} />
        <Kpi icon={Banknote}  label="Revenue (₹)" value={(k.revenue_this_month ?? 0).toLocaleString('en-IN')} />
        <Kpi icon={TrendingUp} label="Outstanding (₹)" value={(k.outstanding ?? 0).toLocaleString('en-IN')} />
      </div>

      <div className="card p-4">
        <h2 className="font-semibold mb-2">Recent invoices</h2>
        {isLoading ? <div>Loading…</div> : (
          <table className="w-full text-sm">
            <thead className="text-left text-slate-500">
              <tr><th>Number</th><th>Client</th><th>Date</th><th className="text-right">Amount</th><th>Status</th></tr>
            </thead>
            <tbody>
              {(data?.recent_invoices ?? []).map((i: any) => (
                <tr key={i._id} className="border-t border-slate-100 dark:border-slate-800">
                  <td>{i.number}</td>
                  <td>{i.client_id}</td>
                  <td>{new Date(i.date?.$date ?? i.date).toLocaleDateString('en-IN')}</td>
                  <td className="text-right">₹ {Number(i.totals?.grand_total ?? 0).toLocaleString('en-IN')}</td>
                  <td><span className="badge-neutral">{i.status}</span></td>
                </tr>
              ))}
            </tbody>
          </table>
        )}
      </div>
    </div>
  );
}

function Kpi({ icon: Icon, label, value }: any) {
  return (
    <div className="card p-4">
      <div className="flex items-center justify-between">
        <div className="text-slate-500 text-sm">{label}</div>
        <Icon className="text-brand-700" size={18}/>
      </div>
      <div className="text-2xl font-bold mt-1">{value}</div>
    </div>
  );
}
