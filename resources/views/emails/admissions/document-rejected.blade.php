@extends('emails.layouts.portal')

@section('content')
    <p style="margin-top:0;">Dear <strong>{{ $application->user?->name }}</strong>,</p>
    <p>During the screening of your application (<strong>{{ $application->application_number }}</strong>), an Admissions
        Officer flagged one of your uploaded documents for replacement:</p>

    <div
        style="background:#fef2f2; border:1px solid #fecaca; border-radius:12px; padding:16px; margin:20px 0; color:#991b1b;">
        <div style="font-weight:800;">Document: {{ $documentName }}</div>
        <div style="margin-top:6px;"><strong>Reason:</strong> {{ $reason }}</div>
    </div>

    <p>Please log into the E-Portal and upload a clear, valid copy so your screening can proceed without delay.</p>

    <p style="margin-top:24px;">
        <a href="{{ route('login') }}"
           style="display:inline-block; background:#075B38; color:#ffffff; padding:12px 24px; border-radius:10px; font-weight:700; text-decoration:none;">
            Re-upload Document
        </a>
    </p>
@endsection
