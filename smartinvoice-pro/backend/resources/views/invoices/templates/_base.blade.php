@php
    /** @var \App\Models\Invoice $invoice */
    /** @var \App\Models\Tenant  $tenant  */
    /** @var \App\Models\Client  $client  */
    $totals = $invoice->totals;
    $isInter = ($totals['igst'] ?? 0) > 0;
    $fmt = fn ($n) => number_format((float)$n, 2, '.', ',');
@endphp
<!doctype html>
<html><head>
<meta charset="utf-8">
<title>Invoice {{ $invoice->number }}</title>
<style>
  @page { margin: 24mm 14mm; }
  * { box-sizing: border-box; }
  body { font-family: DejaVu Sans, Helvetica, sans-serif; font-size: 11px; color: #111; }
  h1,h2,h3 { margin: 0 0 4px; }
  .row { display: flex; justify-content: space-between; }
  table { width: 100%; border-collapse: collapse; }
  th, td { padding: 6px 8px; border-bottom: 1px solid #e5e7eb; }
  th { background: #f3f4f6; text-align: left; font-size: 10px; text-transform: uppercase; letter-spacing: 0.05em; }
  .right { text-align: right; }
  .muted { color: #6b7280; }
  .totals { margin-left: auto; width: 50%; }
  .totals td { border: none; padding: 4px 8px; }
  .totals .grand { font-weight: 700; border-top: 2px solid #111; }
  .tag { display: inline-block; padding: 2px 8px; border-radius: 4px; background: @yield('accent_bg','#0F172A'); color: #fff; }
  .footer { margin-top: 18px; padding-top: 12px; border-top: 1px dashed #d1d5db; }
</style>
@yield('extra_head')
</head>
<body>
  @yield('content')
</body></html>
