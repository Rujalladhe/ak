<!doctype html>
<html><head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width">
<style>
  body { margin:0; padding:0; background:#F1F5F9; font-family: Inter, Helvetica, Arial, sans-serif; color:#111827; }
  .wrap { max-width: 560px; margin: 0 auto; background: #fff; }
  .header { background: @yield('accent', '#0F172A'); color: #fff; padding: 22px 28px; }
  .header h1 { margin: 0; font-size: 20px; }
  .content { padding: 28px; line-height: 1.5; }
  .btn { display:inline-block; padding:12px 22px; background:@yield('accent','#0F172A'); color:#fff !important; text-decoration:none; border-radius:8px; font-weight:600; }
  .meta { background:#F8FAFC; padding:14px; border-radius:8px; margin: 14px 0; }
  .footer { padding: 20px 28px; font-size: 12px; color:#6B7280; border-top: 1px solid #E5E7EB; }
  .footer a { color:#6B7280; margin-right: 10px; }
  @media (max-width: 600px) { .content { padding: 18px; } }
  @media (prefers-color-scheme: dark) {
    body { background: #0F172A !important; color: #E2E8F0 !important; }
    .wrap { background: #1E293B !important; }
    .meta { background: #0F172A !important; }
  }
</style></head><body>
<div class="wrap">
  <div class="header">
    @yield('logo')
    <h1>@yield('title')</h1>
  </div>
  <div class="content">
    @yield('content')
  </div>
  <div class="footer">
    Sent by SmartInvoice Pro · <a href="#">Privacy</a><a href="#">Unsubscribe</a>
  </div>
</div>
</body></html>
