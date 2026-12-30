@extends('emails.layouts.portal')

@section('content')
    <p style="margin-top:0;">Dear <strong>{{ $application->user?->name }}</strong>,</p>
    <p>A <strong>Course Adviser</strong> has been assigned to guide you through your Departmental Clearance and Video
        KYC verification:</p>

    <div style="background:#ecfdf5; border:1px solid #a7f3d0; border-radius:12px; padding:18px; margin:20px 0;">
        <div style="font-size:15px; font-weight:800; color:#065f46;">{{ $adviser->name }}</div>
        <div style="font-size:13px; color:#334155; margin-top:4px;">Email: {{ $adviser->email }}</div>

        @if (! empty($whatsappNumbers))
            <div style="margin-top:10px; font-size:13px; font-weight:700; color:#065f46;">Official WhatsApp KYC
                Line(s):
            </div>
            <ul style="margin:6px 0 0 0; padding-left:18px; font-size:13px; color:#0f172a;">
                @foreach ($whatsappNumbers as $line)
                    @php
                        $number = is_array($line) ? ($line['number'] ?? $line['phone'] ?? '') : $line;
                        $label  = is_array($line) ? ($line['label'] ?? null) : null;
                    @endphp
                    @if ($number)
                        <li><strong>{{ $number }}</strong> @if($label)
                                ({{ $label }})
                            @endif</li>
                    @endif
                @endforeach
            </ul>
        @endif
    </div>

    <p style="font-weight:700; color:#0f172a; margin-bottom:6px;">Your Next Clearance Steps:</p>
    <ol style="padding-left:20px; margin-top:0;">
        <li>Log in and submit your <strong>Guarantor Information</strong> and <strong>Student Attestation</strong>.</li>
        <li>Contact your Course Adviser on WhatsApp with your original credentials for your 3-minute Video KYC call.
        </li>
        <li>Complete your School Fees payment to receive your Matriculation Number.</li>
    </ol>
@endsection
