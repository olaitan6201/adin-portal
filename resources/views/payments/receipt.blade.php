<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Official Receipt — {{ $payment->receipt_number }}</title>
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
        }
    </style>
</head>
<body class="bg-slate-100 py-10 text-slate-900 antialiased print:bg-white print:py-0">

@php
    $app = $payment->application;
    $programme = $studentRecord?->programme ?? $app?->approvedProgramme ?? $app?->firstChoiceProgramme;
    $backRoute = auth()->user()?->role === \App\Enums\UserRole::STUDENT
        ? route('student.dashboard')
        : route('applicant.dashboard');
@endphp

<div
    class="mx-auto max-w-3xl rounded-2xl border border-slate-200 bg-white p-8 shadow-sm print:max-w-full print:border-0 print:p-0 print:shadow-none">
    {{-- University Header --}}
    <div class="flex items-center justify-between border-b-2 border-[#075B38] pb-6">
        <div class="flex items-center gap-4">
            <img src="{{ asset(config('university.logo')) }}" alt="{{ config('university.name') }}"
                 class="h-16 w-16 object-contain">
            <div>
                <h1 class="text-xl font-extrabold uppercase tracking-tight text-[#075B38]">{{ config('university.name') }}</h1>
                <p class="text-xs font-semibold text-slate-600">Bursary Department • Official Payment Receipt</p>
                <p class="text-[11px] text-slate-500">{{ config('university.motto') }}</p>
            </div>
        </div>
        <div class="text-right">
            <span
                class="inline-block rounded-full bg-emerald-100 px-3.5 py-1 text-xs font-extrabold uppercase tracking-wider text-[#075B38]">
                Paid & Verified
            </span>
            <p class="mt-2 font-mono text-sm font-extrabold text-slate-900">{{ $payment->receipt_number }}</p>
            <p class="text-[11px] text-slate-500">{{ $payment->paid_at?->format('d M Y, h:i A') }}</p>
        </div>
    </div>

    {{-- Candidate Bio-data & Passport Photograph --}}
    <div
        class="mt-6 flex flex-col justify-between gap-6 rounded-2xl border border-slate-200 bg-slate-50/70 p-5 sm:flex-row sm:items-start">
        <div class="grid flex-1 grid-cols-2 gap-x-6 gap-y-3 text-xs sm:grid-cols-3">
            <div class="col-span-2 sm:col-span-3 border-b border-slate-200 pb-2">
                <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-400">Student / Candidate Full Name</span>
                <strong class="text-sm font-extrabold uppercase text-slate-900">
                    {{ $app ? trim("{$app->first_name} {$app->middle_name} {$app->last_name}") : $payment->user->name }}
                </strong>
            </div>

            @if ($studentRecord?->matric_number)
                <div>
                    <span class="block text-[10px] font-bold uppercase text-slate-400">Matriculation No</span>
                    <strong class="font-mono text-[#075B38]">{{ $studentRecord->matric_number }}</strong>
                </div>
            @endif

            <div>
                <span class="block text-[10px] font-bold uppercase text-slate-400">Application Ref</span>
                <strong class="font-mono text-slate-800">{{ $app?->application_number ?? '—' }}</strong>
            </div>

            <div>
                <span class="block text-[10px] font-bold uppercase text-slate-400">Academic Session</span>
                <strong class="text-slate-800">{{ $app?->session?->name ?? '—' }}
                    - {{ $app->cohort?->name  }}</strong>
            </div>

            <div>
                <span class="block text-[10px] font-bold uppercase text-slate-400">Gender / DOB</span>
                <strong class="text-slate-800">{{ $app?->gender ?? '—' }}
                    ({{ $app?->date_of_birth?->format('d M Y') ?? '—' }})</strong>
            </div>

            <div>
                <span class="block text-[10px] font-bold uppercase text-slate-400">Phone / WhatsApp</span>
                <strong class="text-slate-800">{{ $app?->whatsapp_number ?? '—' }}</strong>
            </div>

            <div>
                <span class="block text-[10px] font-bold uppercase text-slate-400">Email Address</span>
                <strong class="text-slate-800 break-all">{{ $payment->user->email }}</strong>
            </div>

            <div class="col-span-2 sm:col-span-3 border-t border-slate-200 pt-2">
                <span class="block text-[10px] font-bold uppercase text-slate-400">Programme & Faculty</span>
                <strong class="text-slate-900">{{ $programme?->name ?? '—' }}</strong>
                @if ($programme?->department?->faculty)
                    <span class="block text-[11px] text-slate-500">
                        {{ $programme->department->name }} • {{ $programme->department->faculty->name }}
                        ({{ $studentRecord?->current_level ?? $app?->approved_level ?? ($app?->entry_mode === 'Direct Entry' ? 200 : 100) }} Level)
                    </span>
                @endif
            </div>
        </div>

        @if ($passport)
            <div class="shrink-0">
                <img src="{{ route('documents.preview', $passport) }}" alt="Passport Photograph"
                     class="h-28 w-24 rounded-xl border-2 border-white object-cover shadow-sm ring-1 ring-slate-200">
            </div>
        @endif
    </div>

    {{-- Transaction Metadata --}}
    <div class="mt-6 grid grid-cols-2 gap-4 rounded-xl border border-slate-200 p-4 text-xs sm:grid-cols-3">
        <div>
            <p class="text-[10px] font-bold uppercase text-slate-400">Payment Channel</p>
            <p class="mt-0.5 font-bold text-slate-800">{{ strtoupper($payment->gateway->value) }}</p>
        </div>
        <div>
            <p class="text-[10px] font-bold uppercase text-slate-400">Transaction Reference</p>
            <p class="mt-0.5 font-mono font-semibold text-slate-800">{{ $payment->gateway_reference ?? $payment->reference }}</p>
        </div>
        <div>
            <p class="text-[10px] font-bold uppercase text-slate-400">Payment Plan</p>
            <p class="mt-0.5 font-bold text-slate-800">{{ $payment->payment_plan?->label() ?? 'Standard Single Payment' }}</p>
        </div>
    </div>

    {{-- Itemized Fee Table --}}
    <div class="mt-6 overflow-hidden rounded-xl border border-slate-200">
        <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
            <thead class="bg-slate-50 font-bold uppercase text-slate-500">
            <tr>
                <th class="px-4 py-3">Description</th>
                <th class="px-4 py-3">Session</th>
                <th class="px-4 py-3 text-right">Amount Paid (NGN)</th>
            </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
            <tr>
                <td class="px-4 py-3.5 font-bold text-slate-900">{{ $payment->payment_type->label() }}</td>
                <td class="px-4 py-3.5 text-slate-600">{{ $app?->session?->name }}</td>
                <td class="px-4 py-3.5 text-right font-mono font-bold text-slate-900">
                    ₦{{ number_format($payment->amount, 2) }}</td>
            </tr>
            </tbody>
            <tfoot class="bg-emerald-50/70">
            <tr>
                <td colspan="2" class="px-4 py-3 text-right font-extrabold uppercase text-[#075B38]">Total Amount Paid
                </td>
                <td class="px-4 py-3 text-right font-mono text-base font-extrabold text-[#075B38]">
                    ₦{{ number_format($payment->amount, 2) }}</td>
            </tr>
            </tfoot>
        </table>
    </div>

    {{-- Official Bursary Stamp & Footer --}}
    <div class="mt-10 flex items-end justify-between text-xs">
        <div>
            <div class="w-44 border-b border-slate-400"></div>
            <p class="mt-1 font-bold uppercase text-slate-800">Bursar / Authorized Signatory</p>
            <p class="text-[11px] text-slate-500">{{ config('university.name') }}</p>
        </div>
        <p class="text-[11px] text-slate-400">Computer-generated official receipt • Valid without wet ink</p>
    </div>

    {{-- Screen Action Bar --}}
    <div class="mt-8 flex items-center justify-between border-t border-slate-200 pt-6 print:hidden">
        <a href="{{ $backRoute }}" class="text-xs font-bold text-[#075B38] hover:underline">← Back to Portal</a>
        <button type="button" onclick="window.print()"
                class="rounded-xl bg-[#075B38] px-5 py-2.5 text-xs font-bold text-white shadow-sm hover:bg-[#06482E]">
            Print / Save PDF Receipt
        </button>
    </div>
</div>

</body>
</html>
