@extends('emails.layouts.portal')

@section('content')
    <p style="margin-top:0;">Dear <strong>{{ $staff->name }}</strong>,</p>
    <p>Your staff account has been created on the <strong>{{ config('app.name') }}</strong>.</p>

    <div style="background:#ecfdf5; border:1px solid #a7f3d0; border-radius:12px; padding:18px; margin:20px 0;">
        <table width="100%" cellpadding="4" cellspacing="0" style="font-size:13px;">
            <tr>
                <td style="color:#065f46; font-weight:700; width:38%;">Role:</td>
                <td style="font-weight:800; color:#0f172a;">{{ $roleLabel }}</td>
            </tr>
            @if ($departmentName)
                <tr>
                    <td style="color:#065f46; font-weight:700;">Department:</td>
                    <td style="font-weight:700; color:#0f172a;">{{ $departmentName }}</td>
                </tr>
            @endif
            <tr>
                <td style="color:#065f46; font-weight:700;">Login Email:</td>
                <td style="font-weight:700; color:#0f172a;">{{ $staff->email }}</td>
            </tr>
            @if ($temporaryPassword)
                <tr>
                    <td style="color:#065f46; font-weight:700;">Temporary Password:</td>
                    <td style="font-family:monospace; font-weight:800; color:#075B38;">{{ $temporaryPassword }}</td>
                </tr>
            @endif
        </table>
    </div>

    @if ($temporaryPassword)
        <p style="color:#b45309; background:#fffbeb; border:1px solid #fde68a; border-radius:8px; padding:12px; font-size:13px;">
            <strong>Security Notice:</strong> Please sign in immediately and change your temporary password from your profile settings.
        </p>
    @else
        <p>You can sign in using your existing credentials or the password reset link on the login page.</p>
    @endif

    <p style="margin-top:24px;">
        <a href="{{ route('login') }}" style="display:inline-block; background:#075B38; color:#ffffff; padding:12px 24px; border-radius:10px; font-weight:700; text-decoration:none;">
            Access Staff Portal
        </a>
    </p>
@endsection
