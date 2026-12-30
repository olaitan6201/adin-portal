@extends('emails.layouts.portal')

@section('content')
    <p style="margin-top:0;">Dear <strong>{{ $adviser->name }}</strong>,</p>
    <p>A newly admitted student has been assigned to you for Departmental Clearance &amp; Video KYC verification:</p>

    <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:12px; padding:18px; margin:20px 0;">
        <table width="100%" cellpadding="4" cellspacing="0" style="font-size:13px;">
            <tr>
                <td style="color:#64748b; width:38%;">Student Name:</td>
                <td style="font-weight:800; color:#0f172a;">{{ $application->user?->name }}</td>
            </tr>
            <tr>
                <td style="color:#64748b;">Application No:</td>
                <td style="font-family:monospace; font-weight:700;">{{ $application->application_number }}</td>
            </tr>
            <tr>
                <td style="color:#64748b;">Programme &amp; Level:</td>
                <td style="font-weight:700;">{{ $application->approvedProgramme?->name }}
                    ({{ $application->approved_level }}L)
                </td>
            </tr>
            <tr>
                <td style="color:#64748b;">Student Email:</td>
                <td>{{ $application->user?->email }}</td>
            </tr>
            <tr>
                <td style="color:#64748b;">Student Phone:</td>
                <td>{{ $application->phone ?? $application->user?->phone ?? 'N/A' }}</td>
            </tr>
        </table>
    </div>

    <p>Once the student completes their Guarantor Form and Attestation, they will reach out via your official WhatsApp
        KYC line for their 3-minute credential verification call.</p>

    <p style="margin-top:24px;">
        <a href="{{ route('login') }}"
           style="display:inline-block; background:#075B38; color:#ffffff; padding:12px 24px; border-radius:10px; font-weight:700; text-decoration:none;">
            Open Clearance Queue
        </a>
    </p>
@endsection
