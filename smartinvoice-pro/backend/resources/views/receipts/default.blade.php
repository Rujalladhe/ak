@php
    /** @var \App\Models\Receipt $receipt */
    $invoice = $receipt->invoice;
    $fmt = fn ($n) => number_format((float)$n, 2, '.', ',');
@endphp
<!doctype html>
<html><head><meta charset="utf-8"><title>Receipt {{ $receipt->number }}</title>
<style>
  body { font-family: DejaVu Sans, sans-serif; font-size: 12px; }
  .box { border: 2px solid #0F172A; padding: 24px; }
  h1 { margin: 0; letter-spacing: .15em; }
  .row { display:flex; justify-content:space-between; }
  .muted { color: #6b7280; }
  .badge { background:#10B981; color:#fff; padding:4px 10px; border-radius:4px; font-weight:700; }
</style></head><body>
<div class="box">
  <div class="row">
    <div>
      <h2>{{ $tenant->name }}</h2>
      <div class="muted">GSTIN: {{ $tenant->gstin }}</div>
    </div>
    <div style="text-align:right">
      <h1>PAYMENT RECEIPT</h1>
      <div><strong>{{ $receipt->number }}</strong></div>
      <div class="muted">{{ optional($receipt->date)->format('d M Y') }}</div>
      <span class="badge">PAID</span>
    </div>
  </div>

  <hr>

  <p>This is to acknowledge receipt of <strong>₹ {{ $fmt($receipt->amount) }}</strong>
     from <strong>{{ optional($invoice?->client)->company ?? optional($invoice?->client)->name }}</strong>
     against invoice <strong>{{ $invoice?->number }}</strong>.</p>

  <table>
    <tr><td>Invoice Number</td><td><strong>{{ $invoice?->number }}</strong></td></tr>
    <tr><td>Invoice Date</td><td>{{ optional($invoice?->date)->format('d M Y') }}</td></tr>
    <tr><td>Invoice Amount</td><td>₹ {{ $fmt($invoice?->totals['grand_total'] ?? 0) }}</td></tr>
    <tr><td>Amount Paid</td><td><strong>₹ {{ $fmt($receipt->amount) }}</strong></td></tr>
    <tr><td>Balance</td><td>₹ {{ $fmt($invoice?->balance ?? 0) }}</td></tr>
  </table>

  <p class="muted">Thank you for your business.</p>
</div>
</body></html>
