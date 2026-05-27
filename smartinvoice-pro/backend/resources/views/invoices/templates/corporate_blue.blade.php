@extends('invoices.templates._base')
@section('accent_bg', '#1D4ED8')

@section('extra_head')
<style>
  body { color: #0f172a; }
  .band { background: #1D4ED8; color: white; padding: 16px; margin: -24mm -14mm 14px; }
  .band h1 { margin: 0; font-size: 22px; letter-spacing: 0.15em; }
  th { background: #DBEAFE; color: #1E3A8A; }
  .totals .grand { color: #1D4ED8; border-top: 2px solid #1D4ED8; }
</style>
@endsection

@section('content')
<div class="band">
  <div class="row">
    <div>
      @if($tenant->logo_url)<img src="{{ $tenant->logo_url }}" style="height:38px;filter:brightness(0) invert(1)"><br>@endif
      <strong style="font-size:14px">{{ $tenant->name }}</strong>
      <div style="font-size:10px;opacity:.9">GSTIN {{ $tenant->gstin }} · PAN {{ $tenant->pan }}</div>
    </div>
    <div style="text-align:right">
      <h1>TAX INVOICE</h1>
      <div>{{ $invoice->number }}</div>
      <div style="opacity:.9">{{ optional($invoice->date)->format('d M Y') }}</div>
    </div>
  </div>
</div>
@include('invoices.templates._body')
@endsection
