@extends('emails._layout')
@section('accent', '#7C3AED')
@section('title', 'Your quotation is ready')

@section('content')
<p>Hi <strong>{{ '{{client_name}}' }}</strong>,</p>
<p>Please find quotation <strong>{{ '{{quotation_no}}' }}</strong> for your review.</p>
<p><a class="btn" href="{{ '{{portal_link}}' }}">Review & Approve</a></p>
<p>Valid until {{ '{{valid_until}}' }}.</p>
@endsection
