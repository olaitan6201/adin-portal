@extends('emails.layouts.portal')

@section('content')
    <p style="margin-top:0;">Dear <strong>{{ $adviser->name }}</strong>,</p>
    <p>Your assigned student <strong>{{ $application->user?->name }}</strong>
        (<strong>{{ $application->application_number }}</strong>) has submitted their Guarantor Form and Attestation and
        is now ready for <strong>Video KYC Verification</strong>.</p>
    <p>Please review their submitted clearance details on the portal and complete their Video KYC sign-off once you
        verify their original credentials.</p>

    <p style="margin-top:24px;">
        <a href="{{ route('login') }}"
           style="display:inline-block; background:#075B38; color:#ffffff; padding:12px 24px; border-radius:10px; font-weight:700; text-decoration:none;">
            Verify Student Clearance
        </a>
    </p>
@endsection
