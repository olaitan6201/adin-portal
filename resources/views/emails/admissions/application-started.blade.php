@extends('emails.layouts.portal')

@section('content')
    <p style="margin-top:0;">Dear <strong>{{ $application->user?->name }}</strong>,</p>
    <p>Your application profile has been created on the <strong>{{ config('app.name') }}</strong>.</p>

    <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:12px; padding:16px; margin:20px 0;">
        <div style="font-size:12px; color:#64748b; text-transform:uppercase; font-weight:700;">Application Number</div>
        <div style="font-size:18px; font-weight:800; color:#075B38; font-family:monospace; margin-top:4px;">
            {{ $application->application_number }}
        </div>
    </div>

    <p style="font-weight:700; color:#0f172a; margin-bottom:8px;">Next Steps to Complete Your Application:</p>
    <ol style="padding-left:20px; margin-top:0;">
        <li>Pay the required Application Screening Fee on your dashboard.</li>
        <li>Complete your Biodata, Academic History, and Programme choices.</li>
        <li>Upload clear copies of your O'Level result(s), Birth Certificate/Age Declaration, and NIN slip.</li>
        <li>Review and submit your application for Admissions screening.</li>
    </ol>

    <p style="margin-top:24px;">
        <a href="{{ route('login') }}"
           style="display:inline-block; background:#075B38; color:#ffffff; padding:12px 24px; border-radius:10px; font-weight:700; text-decoration:none;">
            Continue Application
        </a>
    </p>
@endsection
