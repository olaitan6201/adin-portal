@extends('emails.layouts.portal')

@section('content')
    <p style="margin-top:0;">Dear <strong>{{ $student->user?->name }}</strong>,</p>
    <p>Your course registration for <strong>{{ $sessionName }} – {{ $semesterName }}</strong> has been submitted and
        confirmed.</p>

    <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:12px; padding:16px; margin:20px 0;">
        <table width="100%" cellpadding="6" cellspacing="0" style="font-size:13px; border-collapse:collapse;">
            <thead>
            <tr style="border-bottom:1px solid #cbd5e1; text-align:left; color:#475569;">
                <th style="padding-bottom:8px;">Code</th>
                <th style="padding-bottom:8px;">Course Title</th>
                <th style="padding-bottom:8px; text-align:right;">Units</th>
            </tr>
            </thead>
            <tbody>
            @foreach ($courses as $course)
                <tr style="border-bottom:1px solid #f1f5f9;">
                    <td style="font-family:monospace; font-weight:700; color:#075B38;">{{ $course['code'] }}</td>
                    <td>{{ $course['title'] }}</td>
                    <td style="text-align:right; font-weight:700;">{{ $course['units'] }}</td>
                </tr>
            @endforeach
            </tbody>
            <tfoot>
            <tr>
                <td colspan="2" style="padding-top:10px; font-weight:800; color:#0f172a;">Total Credit Units</td>
                <td style="padding-top:10px; text-align:right; font-weight:800; color:#075B38;">{{ $totalUnits }}</td>
            </tr>
            </tfoot>
        </table>
    </div>

    <p>You can print your official Course Registration Form from your Student Portal dashboard.</p>
@endsection
