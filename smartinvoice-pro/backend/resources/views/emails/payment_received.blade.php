@extends('emails._layout')
@section('accent', '#10B981')
@section('title', 'Payment received — thank you!')

@section('content')
<p>Hi <strong>{{ '{{client_name}}' }}</strong>,</p>
<p>We've received your payment of <strong>₹ {{ '{{amount}}' }}</strong> against
   invoice <strong>{{ '{{invoice_no}}' }}</strong>.</p>
<p>Your receipt is attached and can also be downloaded any time.</p>
<p><a class="btn" href="{{ '{{receipt_pdf}}' }}">Download Receipt</a></p>
@endsection
