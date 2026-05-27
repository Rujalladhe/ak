@extends('emails._layout')
@section('accent', '#1D4ED8')
@section('title', 'Your invoice is ready')

@section('content')
<p>Hi <strong>{{ '{{client_name}}' }}</strong>,</p>
<p>Your invoice <strong>{{ '{{invoice_no}}' }}</strong> has been generated.</p>
<div class="meta">
  <div>Amount due: <strong>₹ {{ '{{amount}}' }}</strong></div>
  <div>Due date:   <strong>{{ '{{due_date}}' }}</strong></div>
</div>
<p>
  <a class="btn" href="{{ '{{payment_link}}' }}">Pay Now</a>
  &nbsp;
  <a class="btn" style="background:#475569" href="{{ '{{pdf}}' }}">Download PDF</a>
</p>
<p>Thanks for choosing us. Reply to this email if you have any questions.</p>
@endsection
