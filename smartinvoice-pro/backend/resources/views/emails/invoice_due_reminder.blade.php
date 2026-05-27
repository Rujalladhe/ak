@extends('emails._layout')
@section('accent', '#F59E0B')
@section('title', 'Payment reminder')

@section('content')
<p>Hi <strong>{{ '{{client_name}}' }}</strong>,</p>
<p>This is a gentle reminder for invoice <strong>{{ '{{invoice_no}}' }}</strong>
   ({{ '{{offset}}' }} due date).</p>
<div class="meta">Outstanding: <strong>₹ {{ '{{amount}}' }}</strong></div>
<p><a class="btn" href="{{ '{{payment_link}}' }}">Pay Now</a></p>
@endsection
