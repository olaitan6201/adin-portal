@extends('emails.layouts.portal')

@section('content')
    <p style="margin-top:0;">Dear <strong>{{ $application->user?->name }}</strong>,</p>
    <p>Congratulations! You have been matriculated into
        <strong>{{ $application->approvedProgramme?->name }}</strong>.</p>

    <div
        style="background:#ecfdf5; border:1px solid #a7f3d0; border-radius:12px; padding:18px; margin:20px 0; text-align:center;">
        <div style="font-size:12px; font-weight:700; text-transform:uppercase; color:#065f46;">Official Matriculation
            Number
        </div>
        <div style="font-size:22px; font-weight:800; font-family:monospace; color:#075B38; margin-top:6px;">
            {{ $matricNumber }}
        </div>
    </div>

    <p>You can now sign into the Student Portal using your credentials to register your courses for the current
        semester.</p>

    <p style="margin-top:24px;">
        <a href="{{ route('login') }}"
           style="display:inline-block; background:#075B38; color:#ffffff; padding:12px 24px; border-radius:10px; font-weight:700; text-decoration:none;">
            Go to Student Portal
        </a>
    </p>
@endsection
