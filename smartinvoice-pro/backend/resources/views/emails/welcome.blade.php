@extends('emails._layout')
@section('accent', '#0F172A')
@section('title', 'Welcome to SmartInvoice Pro')

@section('content')
<p>Hi <strong>{{ '{{user_name}}' }}</strong>,</p>
<p>Welcome aboard! Your 14-day trial of SmartInvoice Pro has started.</p>
<p><a class="btn" href="{{ '{{login_link}}' }}">Sign in</a></p>
<p>Tips to get started:</p>
<ol>
  <li>Add your company logo and GST details.</li>
  <li>Import clients & products.</li>
  <li>Send your first quotation — payment receipts get auto-generated.</li>
</ol>
@endsection
