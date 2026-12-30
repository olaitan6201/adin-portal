@extends('emails.layouts.portal')

@section('content')
    <p style="margin-top:0;">Dear <strong>{{ $application->user?->name }}</strong>,</p>
    <p>Congratulations! Your Departmental Clearance has been officially approved in
        <strong>{{ $application->approvedProgramme?->name }}</strong>.</p>

    <div
        style="background:#ecfdf5; border:1px solid #a7f3d0; border-radius:12px; padding:18px; margin:20px 0; text-align:center;">
        <div style="font-size:12px; font-weight:700; text-transform:uppercase; color:#065f46;">Clearance Approval
        </div>
        <div style="font-size:22px; font-weight:800; font-family:monospace; color:#075B38; margin-top:6px;">
            {{ $application->application_number }}
        </div>
    </div>

    <p>You can now proceed to pay the stipulated school fees.</p>

    <p style="margin-top:24px;">
        <a href="{{ route('login') }}"
           style="display:inline-block; background:#075B38; color:#ffffff; padding:12px 24px; border-radius:10px; font-weight:700; text-decoration:none;">
            Login to make Payment
        </a>
    </p>
@endsection
