@props([
    'title' => config('university.name'),
    'student' => null,
    'application' => null,
])

@php
    $displayReference = $student?->matric_number
        ?? $application?->application_number
        ?? $student?->application?->application_number;
@endphp

    <!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @media print {
            @page {
                size: A4 portrait;
                margin: 14mm;
            }

            body {
                background: #ffffff !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }

            .no-print {
                display: none !important;
            }

            .print-sheet {
                box-shadow: none !important;
                border: none !important;
                padding: 0 !important;
                max-width: 100% !important;
            }
        }
    </style>
</head>
<body class="bg-slate-100 py-8 text-slate-900 antialiased">
{{-- Screen-only Action Bar --}}
<div
    class="no-print mx-auto mb-5 flex max-w-4xl items-center justify-between rounded-xl border border-slate-200 bg-white px-5 py-3 shadow-sm">
    @if (auth()->user()?->hasRole(\App\Enums\UserRole::STUDENT))
        <a href="{{ route('student.dashboard') }}" class="text-xs font-bold text-[#075B38] hover:underline">
            ← Back to Student Portal
        </a>
    @elseif (auth()->user()?->hasRole(\App\Enums\UserRole::APPLICANT))
        <a href="{{ route('applicant.dashboard') }}" class="text-xs font-bold text-[#075B38] hover:underline">
            ← Back to Applicant Dashboard
        </a>
    @else
        <span></span>
    @endif

    <button type="button" onclick="window.print()"
            class="rounded-xl bg-[#075B38] px-5 py-2 text-xs font-bold text-white shadow-sm hover:bg-[#06482E]">
        Print / Save as PDF
    </button>
</div>

{{-- A4 Document Sheet --}}
<div class="print-sheet mx-auto max-w-4xl rounded-2xl border border-slate-200 bg-white p-10 shadow-sm">
    {{-- Official University Letterhead --}}
    <div class="flex items-center justify-between border-b-2 border-[#075B38] pb-5">
        <div class="flex items-center gap-4">
            <img src="{{ asset(config('university.logo')) }}" alt="{{ config('university.name') }}"
                 class="h-16 w-16 object-contain">
            <div>
                <h1 class="text-xl font-extrabold uppercase tracking-tight text-[#075B38]">
                    {{ config('university.name') }}
                </h1>
                <p class="text-xs font-semibold text-slate-600">Office of the Registrar • Academic Affairs Division</p>
                <p class="text-[11px] text-slate-500">{{ config('university.address', 'Abuja, Nigeria') }}</p>
            </div>
        </div>
        <div class="text-right text-xs">
            @if ($displayReference)
                <p class="font-mono font-bold text-slate-800">{{ $displayReference }}</p>
            @endif
            <p class="text-[11px] text-slate-500">Printed: {{ now()->format('d M Y') }}</p>
        </div>
    </div>

    <div class="mt-6">
        {{ $slot }}
    </div>
</div>
</body>
</html>
