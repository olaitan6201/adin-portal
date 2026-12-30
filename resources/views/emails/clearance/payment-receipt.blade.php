@extends('emails.layouts.portal')

@section('content')
    <p style="margin-top:0;">Dear <strong>{{ $application->user?->name }}</strong>,</p>
    <p>Your payment for <strong>{{ $paymentLabel }}</strong> has been confirmed. Below are your official transaction
        details:</p>

    <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:12px; padding:18px; margin:20px 0;">
        <table width="100%" cellpadding="4" cellspacing="0" style="font-size:13px;">
            <tr>
                <td style="color:#64748b; width:42%;">Reference:</td>
                <td style="font-family:monospace; font-weight:800; color:#0f172a;">{{ $payment->reference }}</td>
            </tr>
            <tr>
                <td style="color:#64748b;">Application No:</td>
                <td style="font-weight:700;">{{ $application->application_number }}</td>
            </tr>
            <tr>
                <td style="color:#64748b;">Payment Item:</td>
                <td style="font-weight:700;">{{ $paymentLabel }}</td>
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

    <p>You can view and print your full receipt anytime from your E-Portal dashboard.</p>
@endsection
