@extends('emails.layouts.portal')

@section('content')
    <p style="margin-top:0;">Dear <strong>{{ $application->user?->name }}</strong>,</p>
    <p>Thank you for applying to <strong>{{ config('app.name') }}</strong> (Ref:
        <strong>{{ $application->application_number }}</strong>).</p>
    <p>After careful review of your credentials against our entry requirements, we regret to inform you that we are
        unable to offer you admission at this time.</p>
    @if ($reason)
        <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:10px; padding:14px; margin:16px 0;">
            <strong>Admissions Note:</strong> {{ $reason }}
        </div>
    @endif
    <p>We wish you every success in your academic pursuits.</p>
@endsection
