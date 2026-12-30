@extends('emails.layouts.portal')

@section('content')
    <p style="margin-top:0;">Dear <strong>{{ $application->user?->name }}</strong>,</p>
    <p>We are pleased to inform you that you have been offered <strong>Provisional Admission</strong> into <strong>{{ config('app.name') }}</strong>.</p>

    <div style="background:#ecfdf5; border:1px solid #a7f3d0; border-radius:12px; padding:18px; margin:20px 0;">
        <table width="100%" cellpadding="4" cellspacing="0" style="font-size:13px;">
            <tr>
                <td style="color:#065f46; font-weight:700; width:40%;">Application No:</td>
                <td style="font-family:monospace; font-weight:800; color:#0f172a;">{{ $application->application_number }}</td>
            </tr>
            <tr>
                <td style="color:#065f46; font-weight:700;">Approved Programme:</td>
                <td style="font-weight:700; color:#0f172a;">{{ $application->approvedProgramme?->name }}</td>
            </tr>
            <tr>
                <td style="color:#065f46; font-weight:700;">Entry Level:</td>
                <td style="font-weight:700; color:#0f172a;">{{ $application->approved_level }} Level</td>
            </tr>
            @if($application->cohort)
                <tr>
                    <td style="color:#065f46; font-weight:700;">Cohort / Session:</td>
                    <td style="font-weight:700; color:#0f172a;">{{ $application->cohort->name }}</td>
                </tr>
            @endif
        </table>
    </div>

    <p>Please log into the E-Portal to accept your offer and pay your <strong>Acceptance Fee</strong> to unlock your Departmental Clearance and Course Adviser assignment.</p>

    <p style="margin-top:24px;">
        <a href="{{ route('login') }}" style="display:inline-block; background:#075B38; color:#ffffff; padding:12px 24px; border-radius:10px; font-weight:700; text-decoration:none;">
            Accept Offer &amp; Proceed
        </a>
    </p>
@endsection
