@php
    $totals = $invoice->totals;
    $isInter = ($totals['igst'] ?? 0) > 0;
    $fmt = fn ($n) => number_format((float)$n, 2, '.', ',');
@endphp

<div class="row">
  <div style="width:55%">
    <strong>Billed To</strong>
    <div>{{ $client->company ?? $client->name }}</div>
    <div class="muted">{{ $client->contact_person }}</div>
    @if($client->gstin)<div class="muted">GSTIN: {{ $client->gstin }}</div>@endif
    <div class="muted">{{ data_get($client->billing_address,'line1') }} {{ data_get($client->billing_address,'city') }} {{ data_get($client->billing_address,'state') }} {{ data_get($client->billing_address,'pincode') }}</div>
  </div>
  <div style="width:40%;text-align:right">
    <div><strong>Due:</strong> {{ optional($invoice->due_date)->format('d M Y') }}</div>
    <div><strong>Place of Supply:</strong> {{ $invoice->place_of_supply }}</div>
  </div>
</div>

<table style="margin-top:14px">
  <thead><tr>
    <th>#</th><th>Item</th><th>HSN/SAC</th><th class="right">Qty</th><th class="right">Rate</th>
    @if($invoice->with_gst)
      @if($isInter)<th class="right">IGST</th>@else<th class="right">CGST</th><th class="right">SGST</th>@endif
    @endif
    <th class="right">Total</th>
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
        @if($isInter)<td class="right">{{ $fmt($line['igst']) }}</td>
        @else
          <td class="right">{{ $fmt($line['cgst']) }}</td>
          <td class="right">{{ $fmt($line['sgst']) }}</td>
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
    @if($isInter)<tr><td>IGST</td><td class="right">₹ {{ $fmt($totals['igst']) }}</td></tr>
    @else
      <tr><td>CGST</td><td class="right">₹ {{ $fmt($totals['cgst']) }}</td></tr>
      <tr><td>SGST</td><td class="right">₹ {{ $fmt($totals['sgst']) }}</td></tr>
    @endif
  @endif
  <tr><td>Round Off</td><td class="right">{{ $fmt($totals['round_off']) }}</td></tr>
  <tr class="grand"><td>Grand Total</td><td class="right">₹ {{ $fmt($totals['grand_total']) }}</td></tr>
</table>

<div class="footer row">
  <div>
    @if($invoice->qr_url)<img src="{{ $invoice->qr_url }}" style="width:110px;height:110px">@endif
  </div>
  <div style="text-align:right">
    @if($tenant->signature_url)<img src="{{ $tenant->signature_url }}" style="height:46px"><br>@endif
    <em>For {{ $tenant->name }} — Authorised Signatory</em>
  </div>
</div>
