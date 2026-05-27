import { useState, useEffect, useMemo } from 'react';
import { useNavigate, useParams } from 'react-router-dom';
import { useQuery } from '@tanstack/react-query';
import toast from 'react-hot-toast';
import { Trash2, Plus, FileDown, Send } from 'lucide-react';
import { api } from '@/api/axios';

type Item = {
  product_id?: string | null;
  name: string; description?: string; hsn?: string;
  qty: number; unit: string; price: number; discount: number; gst_rate: number;
};

const empty: Item = { name: '', hsn: '', qty: 1, unit: 'PCS', price: 0, discount: 0, gst_rate: 18 };

export default function QuotationEditor() {
  const { id } = useParams();
  const nav = useNavigate();
  const isNew = !id;

  const [clientId, setClientId] = useState('');
  const [items, setItems] = useState<Item[]>([{ ...empty }]);
  const [withGst, setWithGst] = useState(true);
  const [validUntil, setValidUntil] = useState<string>(() =>
    new Date(Date.now() + 30 * 86_400_000).toISOString().slice(0, 10));
  const [terms, setTerms] = useState('Payment terms: 50% advance, balance on delivery.');

  const { data: existing } = useQuery({
    enabled: !isNew,
    queryKey: ['quotation', id],
    queryFn: async () => (await api.get(`/quotations/${id}`)).data,
  });
  const { data: clientPage } = useQuery({
    queryKey: ['clients-list'],
    queryFn: async () => (await api.get('/clients', { params: { per_page: 100 } })).data,
  });

  useEffect(() => {
    if (existing) {
      setClientId(existing.client_id);
      setItems(existing.items ?? []);
      setWithGst(existing.with_gst);
      setValidUntil(existing.valid_until?.slice(0, 10) ?? validUntil);
      setTerms(existing.terms ?? '');
    }
  }, [existing]);

  const totals = useMemo(() => {
    let sub = 0, disc = 0, taxable = 0, cgst = 0, sgst = 0;
    items.forEach((i) => {
      const line = i.qty * i.price;
      const tax  = Math.max(0, line - i.discount);
      sub += line; disc += i.discount; taxable += tax;
      const g = withGst ? (tax * i.gst_rate / 100) : 0;
      cgst += g / 2; sgst += g / 2;
    });
    const grand = Math.round(taxable + cgst + sgst);
    return { sub, disc, taxable, cgst, sgst, grand };
  }, [items, withGst]);

  const updateItem = (idx: number, patch: Partial<Item>) =>
    setItems(items.map((it, i) => (i === idx ? { ...it, ...patch } : it)));

  const save = async (action: 'save' | 'send') => {
    if (!clientId) return toast.error('Select a client');
    if (!items.length) return toast.error('Add at least one item');
    try {
      const payload = { client_id: clientId, items, with_gst: withGst, valid_until: validUntil, terms };
      const res = isNew
        ? (await api.post('/quotations', payload)).data
        : (await api.put(`/quotations/${id}`, payload)).data;
      toast.success('Saved');
      if (action === 'send') toast('Send via WhatsApp / Email from preview…', { icon: '📤' });
      nav(`/quotations/${res._id ?? id}`);
    } catch (e: any) { toast.error(e?.response?.data?.message || 'Save failed'); }
  };

  return (
    <div className="space-y-5">
      <div className="flex items-center justify-between">
        <h1 className="text-2xl font-bold">{isNew ? 'New Quotation' : `Edit ${existing?.number ?? ''}`}</h1>
        <div className="flex gap-2">
          <button className="btn-secondary" onClick={() => save('save')}><FileDown size={16}/>Save draft</button>
          <button className="btn-primary"   onClick={() => save('send')}><Send size={16}/>Save & Send</button>
        </div>
      </div>

      <div className="card p-4 grid md:grid-cols-3 gap-4">
        <div>
          <label className="label">Client</label>
          <select className="input" value={clientId} onChange={e=>setClientId(e.target.value)}>
            <option value="">— Select client —</option>
            {(clientPage?.data ?? []).map((c: any) => (
              <option key={c._id} value={c._id}>{c.company ?? c.name}</option>
            ))}
          </select>
        </div>
        <div>
          <label className="label">Valid until</label>
          <input type="date" className="input" value={validUntil} onChange={e=>setValidUntil(e.target.value)}/>
        </div>
        <div className="flex items-end gap-2">
          <label className="flex items-center gap-2"><input type="checkbox" checked={withGst} onChange={e=>setWithGst(e.target.checked)}/>With GST</label>
        </div>
      </div>

      <div className="card p-4 overflow-auto">
        <table className="w-full text-sm">
          <thead className="text-left text-slate-500">
            <tr>
              <th>Item</th><th>HSN/SAC</th><th className="w-20">Qty</th><th className="w-20">Unit</th>
              <th className="w-28">Price</th><th className="w-24">Discount</th>
              {withGst && <th className="w-20">GST%</th>}
              <th className="w-28 text-right">Total</th>
              <th></th>
            </tr>
          </thead>
          <tbody>
            {items.map((it, i) => {
              const line = it.qty * it.price - it.discount;
              const total = Math.max(0, line) * (1 + (withGst ? it.gst_rate/100 : 0));
              return (
                <tr key={i} className="border-t border-slate-100 dark:border-slate-800">
                  <td><input className="input" value={it.name} onChange={e=>updateItem(i, { name: e.target.value })} placeholder="Service / product"/></td>
                  <td><input className="input" value={it.hsn ?? ''} onChange={e=>updateItem(i, { hsn: e.target.value })}/></td>
                  <td><input type="number" min={0} step="0.01" className="input" value={it.qty} onChange={e=>updateItem(i, { qty: +e.target.value })}/></td>
                  <td><input className="input" value={it.unit} onChange={e=>updateItem(i, { unit: e.target.value })}/></td>
                  <td><input type="number" min={0} step="0.01" className="input" value={it.price} onChange={e=>updateItem(i, { price: +e.target.value })}/></td>
                  <td><input type="number" min={0} step="0.01" className="input" value={it.discount} onChange={e=>updateItem(i, { discount: +e.target.value })}/></td>
                  {withGst && (
                    <td>
                      <select className="input" value={it.gst_rate} onChange={e=>updateItem(i, { gst_rate: +e.target.value })}>
                        {[0, 5, 12, 18, 28].map(r => <option key={r} value={r}>{r}%</option>)}
                      </select>
                    </td>
                  )}
                  <td className="text-right">₹ {total.toLocaleString('en-IN', { maximumFractionDigits: 2 })}</td>
                  <td><button className="text-red-600" onClick={() => setItems(items.filter((_, x) => x !== i))}><Trash2 size={16}/></button></td>
                </tr>
              );
            })}
          </tbody>
        </table>
        <button className="btn-ghost mt-3" onClick={() => setItems([...items, { ...empty }])}><Plus size={16}/>Add line</button>
      </div>

      <div className="grid md:grid-cols-2 gap-4">
        <div className="card p-4">
          <label className="label">Terms & notes</label>
          <textarea className="input min-h-[120px]" value={terms} onChange={e=>setTerms(e.target.value)}/>
        </div>
        <div className="card p-4 space-y-1 text-sm">
          <Row k="Subtotal"   v={totals.sub} />
          <Row k="Discount"   v={-totals.disc} />
          <Row k="Taxable"    v={totals.taxable} />
          {withGst && <><Row k="CGST" v={totals.cgst} /><Row k="SGST" v={totals.sgst} /></>}
          <Row k="Grand Total" v={totals.grand} bold />
        </div>
      </div>
    </div>
  );
}

function Row({ k, v, bold }: { k: string; v: number; bold?: boolean }) {
  return (
    <div className={`flex justify-between ${bold ? 'font-bold text-lg pt-2 border-t border-slate-200' : ''}`}>
      <span>{k}</span><span>₹ {v.toLocaleString('en-IN', { maximumFractionDigits: 2 })}</span>
    </div>
  );
}
