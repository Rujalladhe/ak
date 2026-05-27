import { useParams } from 'react-router-dom';
import { useQuery } from '@tanstack/react-query';
import { api } from '@/api/axios';

export default function InvoiceEditor() {
  const { id } = useParams();
  const { data: invoice } = useQuery({
    enabled: !!id && id !== 'new',
    queryKey: ['invoice', id],
    queryFn: async () => (await api.get(`/invoices/${id}`)).data,
  });

  if (id === 'new') return <div>Use the quotation flow — invoices are created when a quotation is approved.</div>;
  if (!invoice) return <div>Loading…</div>;
  const t = invoice.totals ?? {};
  return (
    <div className="space-y-4">
      <div className="flex justify-between">
        <h1 className="text-2xl font-bold">{invoice.number}</h1>
        <a className="btn-secondary" target="_blank" href={invoice.pdf_url} rel="noreferrer">Download PDF</a>
      </div>
      <div className="card p-4 grid md:grid-cols-2 gap-4 text-sm">
        <div>
          <div className="text-slate-500">Status</div>
          <div className="font-medium uppercase">{invoice.status}</div>
        </div>
        <div>
          <div className="text-slate-500">Due Date</div>
          <div className="font-medium">{new Date(invoice.due_date?.$date ?? invoice.due_date).toLocaleDateString('en-IN')}</div>
        </div>
      </div>
      <div className="card p-4 overflow-auto">
        <table className="w-full text-sm">
          <thead className="text-left text-slate-500"><tr>
            <th>Item</th><th>HSN</th><th>Qty</th><th className="text-right">Price</th><th className="text-right">Total</th>
          </tr></thead>
          <tbody>
            {(invoice.items ?? []).map((line: any, idx: number) => (
              <tr key={idx} className="border-t border-slate-100 dark:border-slate-800">
                <td>{line.name}</td><td>{line.hsn}</td>
                <td>{line.qty} {line.unit}</td>
                <td className="text-right">₹ {line.price.toLocaleString('en-IN')}</td>
                <td className="text-right">₹ {line.total.toLocaleString('en-IN')}</td>
              </tr>
            ))}
          </tbody>
        </table>
        <div className="text-right mt-3">
          <div>Taxable: ₹ {Number(t.taxable ?? 0).toLocaleString('en-IN')}</div>
          {(t.igst > 0) ? <div>IGST: ₹ {Number(t.igst).toLocaleString('en-IN')}</div>
            : <><div>CGST: ₹ {Number(t.cgst ?? 0).toLocaleString('en-IN')}</div>
                <div>SGST: ₹ {Number(t.sgst ?? 0).toLocaleString('en-IN')}</div></>}
          <div className="text-xl font-bold mt-1">Grand: ₹ {Number(t.grand_total ?? 0).toLocaleString('en-IN')}</div>
        </div>
      </div>
      {invoice.qr_url && <div className="card p-4">
        <h2 className="font-semibold mb-2">Scan & Pay</h2>
        <img src={invoice.qr_url} alt="Payment QR" className="w-48"/>
      </div>}
    </div>
  );
}
