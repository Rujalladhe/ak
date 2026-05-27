@php
    /** @var \App\Models\Quotation $quotation */
    /** @var \App\Models\Tenant    $tenant    */
    /** @var \App\Models\Client    $client    */
    $totals = $quotation->totals;
    $fmt = fn ($n) => number_format((float)$n, 2, '.', ',');
@endphp
<!doctype html>
<html><head>
<meta charset="utf-8"><title>Quotation {{ $quotation->number }}</title>
<style>
  @page { margin: 22mm 14mm; }
  body { font-family: DejaVu Sans, Helvetica, sans-serif; font-size: 11px; color: #111; }
  .row { display:flex; justify-content:space-between; }
  table { width:100%; border-collapse:collapse; }
  th,td { padding:6px 8px; border-bottom:1px solid #e5e7eb; }
  th { background:#f3f4f6; }
  .right { text-align:right; }
  .muted { color:#6b7280; }
  .totals { margin-left:auto; width:50%; }
  .totals td { border:none; }
  .grand { border-top: 2px solid #111; font-weight:700; }
  .tag { background:#0F172A;color:white;padding:2px 6px;border-radius:4px;font-size:10px; }
</style>
</head><body>
<div class="row">
  <div>
    @if($tenant->logo_url)<img src="{{ $tenant->logo_url }}" style="height:42px"><br>@endif
    <h2 style="margin:0">{{ $tenant->name }}</h2>
    <div class="muted">{{ $tenant->gstin }}</div>
  </div>
  <div style="text-align:right">
    <h1 style="margin:0">QUOTATION</h1>
    <div><strong>{{ $quotation->number }}</strong></div>
    <div class="muted">Date: {{ optional($quotation->date)->format('d M Y') }}</div>
    <div class="muted">Valid till: {{ optional($quotation->valid_until)->format('d M Y') }}</div>
    <span class="tag">{{ strtoupper($quotation->status) }}</span>
  </div>
</div>

<hr>

<div><strong>To: </strong>{{ $client->company ?? $client->name }} — {{ $client->email }}</div>

<table style="margin-top:14px">
  <thead><tr>
    <th>#</th><th>Item</th><th>HSN</th><th class="right">Qty</th><th class="right">Rate</th><th class="right">GST</th><th class="right">Amount</th>
  </tr></thead>
  <tbody>
    @foreach($quotation->items as $i => $line)
    <tr>
      <td>{{ $i+1 }}</td>
      <td>{{ $line['name'] }}<br><span class="muted">{{ $line['description'] ?? '' }}</span></td>
      <td>{{ $line['hsn'] ?? '-' }}</td>
      <td class="right">{{ $line['qty'] }} {{ $line['unit'] }}</td>
      <td class="right">{{ $fmt($line['price']) }}</td>
      <td class="right">{{ $line['gst_rate'] }}%</td>
      <td class="right">₹ {{ $fmt($line['total']) }}</td>
    </tr>
    @endforeach
  </tbody>
</table>

<table class="totals">
  <tr><td>Subtotal</td><td class="right">₹ {{ $fmt($totals['subtotal']) }}</td></tr>
  <tr><td>Discount</td><td class="right">- ₹ {{ $fmt($totals['discount']) }}</td></tr>
  <tr><td>Taxable</td><td class="right">₹ {{ $fmt($totals['taxable']) }}</td></tr>
  @if(($totals['igst'] ?? 0) > 0)
    <tr><td>IGST</td><td class="right">₹ {{ $fmt($totals['igst']) }}</td></tr>
  @else
    <tr><td>CGST</td><td class="right">₹ {{ $fmt($totals['cgst']) }}</td></tr>
    <tr><td>SGST</td><td class="right">₹ {{ $fmt($totals['sgst']) }}</td></tr>
  @endif
  <tr class="grand"><td>Grand Total</td><td class="right">₹ {{ $fmt($totals['grand_total']) }}</td></tr>
</table>

@if($quotation->terms)<p><strong>Terms:</strong> {{ $quotation->terms }}</p>@endif
@if($quotation->notes)<p class="muted">{{ $quotation->notes }}</p>@endif

</body></html>
