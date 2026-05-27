@extends('invoices.templates._base')
@section('accent_bg', '#6B7280')

@section('extra_head')
<style>
  .band { background: #6B7280; color: #fff; padding: 14px; margin: -24mm -14mm 14px; }
  .band h1 { margin: 0; font-size: 20px; letter-spacing: .1em; }
  th { background: rgba(0,0,0,0.05); }
  .totals .grand { border-top: 2px solid #6B7280; }
</style>
@endsection

@section('content')
<div class="band">
  <div class="row">
    <div>
      @if($tenant->logo_url)<img src="{{ $tenant->logo_url }}" style="height:36px;filter:brightness(0) invert(1)"><br>@endif
      <strong>{{ $tenant->name }}</strong>
      <div style="font-size:10px;opacity:.85">GSTIN {{ $tenant->gstin }}</div>
    </div>
    <div style="text-align:right">
      <h1>TAX INVOICE</h1>
      <div>{{ $invoice->number }}</div>
      <div style="opacity:.85">{{ optional($invoice->date)->format('d M Y') }}</div>
    </div>
  </div>
</div>
@include('invoices.templates._body')
@endsection
