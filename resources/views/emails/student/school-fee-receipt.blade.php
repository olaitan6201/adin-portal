@extends('emails.layouts.portal')

@section('content')
    <p style="margin-top:0;">Dear <strong>{{ $student->user?->name }}</strong>,</p>
    <p>Your <strong>School Fees</strong> payment for <strong>{{ $sessionName }}@if($semesterName)
                ({{ $semesterName }})
            @endif</strong> has been confirmed.</p>

    <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:12px; padding:18px; margin:20px 0;">
        <table width="100%" cellpadding="4" cellspacing="0" style="font-size:13px;">
            <tr>
                <td style="color:#64748b; width:42%;">Reference:</td>
                <td style="font-family:monospace; font-weight:800; color:#0f172a;">{{ $payment->reference }}</td>
            </tr>
            <tr>
                <td style="color:#64748b;">Matric Number:</td>
                <td style="font-family:monospace; font-weight:700;">{{ $student->matric_number }}</td>
            </tr>
            <tr>
                <td style="color:#64748b;">Programme &amp; Level:</td>
                <td style="font-weight:700;">{{ $student->programme?->name ?? 'N/A' }} ({{ $student->current_level }}
                    L)
                </td>
            </tr>
            <tr>
                <td style="color:#64748b;">Amount Paid:</td>
                <td style="font-weight:800; color:#075B38;">₦{{ number_format((float) $payment->amount, 2) }}</td>
            </tr>
            <tr>
                <td style="color:#64748b;">Date Confirmed:</td>
                <td>{{ ($payment->paid_at ?? now())->format('d M Y, h:i A') }}</td>
            </tr>
        </table>
    </div>

    <p>Your portal access for course registration is now active for this period. You can download your official fee
        receipt anytime from your dashboard.</p>

    <p style="margin-top:24px;">
        <a href="{{ route('login') }}"
           style="display:inline-block; background:#075B38; color:#ffffff; padding:12px 24px; border-radius:10px; font-weight:700; text-decoration:none;">
            Proceed to Course Registration
        </a>
    </p>
@endsection
