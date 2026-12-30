<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $subject ?? config('app.name') }}</title>
</head>
<body
    style="margin:0; padding:0; background-color:#f1f5f9; font-family:-apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color:#1e293b;">
<table width="100%" cellpadding="0" cellspacing="0" style="background-color:#f1f5f9; padding:32px 16px;">
    <tr>
        <td align="center">
            <table width="100%" cellpadding="0" cellspacing="0"
                   style="max-width:600px; background-color:#ffffff; border-radius:16px; overflow:hidden; border:1px solid #e2e8f0;">
                {{-- Header --}}
                <tr>
                    <td style="background-color:#075B38; padding:24px 32px; text-align:left;">
                            <span
                                style="display:inline-block; font-size:18px; font-weight:800; color:#ffffff; letter-spacing:-0.3px;">
                                {{ config('app.name', 'University E-Portal') }}
                            </span>
                        <div style="font-size:12px; color:#a7f3d0; margin-top:4px;">
                            Office of Admissions &amp; Student Registry
                        </div>
                    </td>
                </tr>

                {{-- Body --}}
                <tr>
                    <td style="padding:32px; font-size:14px; line-height:1.65; color:#334155;">
                        @yield('content')
                    </td>
                </tr>

                {{-- Footer --}}
                <tr>
                    <td style="background-color:#f8fafc; padding:20px 32px; border-top:1px solid #e2e8f0; font-size:12px; color:#64748b; text-align:center;">
                        <div>This is an automated message from {{ config('app.name') }}. Please do not reply directly to
                            this email.
                        </div>
                        <div style="margin-top:6px;">
                            <a href="{{ config('app.url') }}"
                               style="color:#075B38; font-weight:700; text-decoration:none;">Access E-Portal</a>
                        </div>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>
