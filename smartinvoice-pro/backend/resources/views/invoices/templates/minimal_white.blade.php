@extends('invoices.templates._base')
@section('accent_bg', '#0F172A')

@section('content')
<div class="row">
  <div>
    @if($tenant->logo_url)<img src="{{ $tenant->logo_url }}" style="height:48px"><br>@endif
    <h2>{{ $tenant->name }}</h2>
    @if($tenant->gstin)<div class="muted">GSTIN: {{ $tenant->gstin }}</div>@endif
    @if($tenant->pan)<div class="muted">PAN: {{ $tenant->pan }}</div>@endif
    <div class="muted">
      {{ data_get($tenant->address,'line1') }} {{ data_get($tenant->address,'city') }} {{ data_get($tenant->address,'state') }} {{ data_get($tenant->address,'pincode') }}
    </div>
  </div>
  <div style="text-align:right">
    <h1>TAX INVOICE</h1>
    <div><strong>{{ $invoice->number }}</strong></div>
    <div class="muted">Date: {{ optional($invoice->date)->format('d M Y') }}</div>
    <div class="muted">Due:  {{ optional($invoice->due_date)->format('d M Y') }}</div>
    <span class="tag">{{ strtoupper($invoice->status) }}</span>
  </div>
</div>

<hr style="border:none;border-top:2px solid #0F172A;margin:14px 0">

<div class="row">
  <div style="width:50%">
    <strong>Billed To</strong>
    <div>{{ $client->company ?? $client->name }}</div>
    <div class="muted">{{ $client->contact_person }}</div>
    @if($client->gstin)<div class="muted">GSTIN: {{ $client->gstin }}</div>@endif
    <div class="muted">{{ data_get($client->billing_address,'line1') }} {{ data_get($client->billing_address,'city') }} {{ data_get($client->billing_address,'state') }} {{ data_get($client->billing_address,'pincode') }}</div>
  </div>
  <div style="width:40%;text-align:right">
    <strong>Place of Supply</strong>
    <div>{{ $invoice->place_of_supply }}</div>
    @if($invoice->reverse_charge)<div class="muted">Reverse charge: Yes</div>@endif
  </div>
</div>

<table style="margin-top:14px">
  <thead><tr>
    <th>#</th><th>Description</th><th>HSN/SAC</th><th class="right">Qty</th><th class="right">Rate</th>
    @if($invoice->with_gst)
      @if($isInter)<th class="right">IGST</th>@else<th class="right">CGST</th><th class="right">SGST</th>@endif
    @endif
    <th class="right">Amount</th>
  </tr></thead>
  <tbody>
    @foreach($invoice->items as $i => $line)
    <tr>
      <td>{{ $i+1 }}</td>
      <td>{{ $line['name'] }}<br><span class="muted">{{ $line['description'] ?? '' }}</span></td>
      <td>{{ $line['hsn'] ?? '-' }}</td>
      <td class="right">{{ $line['qty'] }} {{ $line['unit'] }}</td>
      <td class="right">{{ $fmt($line['price']) }}</td>
      @if($invoice->with_gst)
        @if($isInter)
          <td class="right">{{ $fmt($line['igst']) }} <span class="muted">({{ $line['gst_rate'] }}%)</span></td>
        @else
          <td class="right">{{ $fmt($line['cgst']) }} <span class="muted">({{ $line['gst_rate']/2 }}%)</span></td>
          <td class="right">{{ $fmt($line['sgst']) }} <span class="muted">({{ $line['gst_rate']/2 }}%)</span></td>
        @endif
      @endif
      <td class="right">₹ {{ $fmt($line['total']) }}</td>
    </tr>
    @endforeach
  </tbody>
</table>

<table class="totals">
  <tr><td>Subtotal</td><td class="right">₹ {{ $fmt($totals['subtotal']) }}</td></tr>
  <tr><td>Discount</td><td class="right">- ₹ {{ $fmt($totals['discount']) }}</td></tr>
  <tr><td>Taxable</td><td class="right">₹ {{ $fmt($totals['taxable']) }}</td></tr>
  @if($invoice->with_gst)
    @if($isInter)
      <tr><td>IGST</td><td class="right">₹ {{ $fmt($totals['igst']) }}</td></tr>
    @else
      <tr><td>CGST</td><td class="right">₹ {{ $fmt($totals['cgst']) }}</td></tr>
      <tr><td>SGST</td><td class="right">₹ {{ $fmt($totals['sgst']) }}</td></tr>
    @endif
  @endif
  <tr><td>Round off</td><td class="right">{{ $fmt($totals['round_off']) }}</td></tr>
  <tr class="grand"><td>Grand Total</td><td class="right">₹ {{ $fmt($totals['grand_total']) }}</td></tr>
</table>

@if($invoice->with_gst && !empty($invoice->tax_summary))
<h3 style="margin-top:14px">HSN Summary</h3>
<table>
  <thead><tr><th>HSN</th><th class="right">Rate</th><th class="right">Taxable</th><th class="right">CGST</th><th class="right">SGST</th><th class="right">IGST</th></tr></thead>
  <tbody>
    @foreach($invoice->tax_summary as $s)
    <tr>
      <td>{{ $s['hsn'] }}</td>
      <td class="right">{{ $s['rate'] }}%</td>
      <td class="right">{{ $fmt($s['taxable']) }}</td>
      <td class="right">{{ $fmt($s['cgst']) }}</td>
      <td class="right">{{ $fmt($s['sgst']) }}</td>
      <td class="right">{{ $fmt($s['igst']) }}</td>
    </tr>
    @endforeach
  </tbody>
</table>
@endif

<div class="footer">
  <div class="row">
    <div>
      @if($invoice->qr_url)
        <strong>Scan & Pay</strong><br>
        <img src="{{ $invoice->qr_url }}" style="width:120px;height:120px">
      @endif
    </div>
    <div style="text-align:right">
      @if($tenant->signature_url)
        <img src="{{ $tenant->signature_url }}" style="height:50px"><br>
      @endif
      <em>Authorised Signatory — {{ $tenant->name }}</em>
    </div>
  </div>
  <p class="muted" style="margin-top:10px">
    This is a computer-generated invoice. For queries: {{ $tenant->email }} · {{ $tenant->mobile }}.
  </p>
</div>
@endsection
