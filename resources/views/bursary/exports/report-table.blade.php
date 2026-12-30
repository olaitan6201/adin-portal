<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $heading }}</title>
    @if (! $isExcel)
        <script src="https://cdn.tailwindcss.com"></script>
        <style>
            @media print {
                @page {
                    size: A4 landscape;
                    margin: 12mm;
                }

                .no-print {
                    display: none !important;
                }
            }
        </style>
    @endif
</head>
<body class="bg-white p-6 text-slate-900">
@if (! $isExcel)
    <div class="no-print mb-4 flex justify-end gap-2">
        <button onclick="window.print()" class="rounded-lg bg-[#075B38] px-4 py-2 text-xs font-bold text-white">
            Print / Save PDF
        </button>
    </div>
@endif

<table border="{{ $isExcel ? '1' : '0' }}" cellpadding="6" cellspacing="0" class="w-full border-collapse text-xs">
    <thead>
    <tr>
        <th colspan="8"
            style="font-size: 16px; font-weight: bold; text-align: center; background: #075B38; color: #ffffff; padding: 10px;">
            {{ strtoupper(config('university.name')) }} — BURSARY & FINANCE DIVISION
        </th>
    </tr>
    <tr>
        <th colspan="8"
            style="font-size: 13px; font-weight: bold; text-align: center; background: #f1f5f9; padding: 8px;">
            {{ $heading }} (Generated: {{ now()->format('d M Y, h:i A') }})
        </th>
    </tr>
    <tr style="background: #e2e8f0; font-weight: bold;">
        <th class="border border-slate-300 px-3 py-2 text-left">#</th>
        <th class="border border-slate-300 px-3 py-2 text-left">Matric / Application No</th>
        <th class="border border-slate-300 px-3 py-2 text-left">Full Name</th>
        <th class="border border-slate-300 px-3 py-2 text-left">Fee Type</th>
        <th class="border border-slate-300 px-3 py-2 text-left">Gateway / RRR / Ref</th>
        <th class="border border-slate-300 px-3 py-2 text-left">Session</th>
        <th class="border border-slate-300 px-3 py-2 text-right">Amount (₦)</th>
        <th class="border border-slate-300 px-3 py-2 text-left">Date Paid</th>
    </tr>
    </thead>
    <tbody>
    @foreach ($payments as $index => $pay)
        <tr>
            <td class="border border-slate-300 px-3 py-2">{{ $index + 1 }}</td>
            <td class="border border-slate-300 px-3 py-2 font-mono">
                {{ $pay->user?->studentRecord?->matric_number ?? $pay->application?->application_number }}
            </td>
            <td class="border border-slate-300 px-3 py-2 uppercase">{{ $pay->user?->name }}</td>
            <td class="border border-slate-300 px-3 py-2">{{ $pay->payment_type->label() }}</td>
            <td class="border border-slate-300 px-3 py-2 font-mono">{{ $pay->gateway_reference ?? $pay->reference }}</td>
            <td class="border border-slate-300 px-3 py-2">{{ $pay->application?->session?->name }}</td>
            <td class="border border-slate-300 px-3 py-2 text-right font-bold">{{ number_format($pay->amount, 2) }}</td>
            <td class="border border-slate-300 px-3 py-2">{{ $pay->paid_at?->format('jS F, Y') }}</td>
        </tr>
    @endforeach
    </tbody>
    <tfoot>
    <tr style="background: #ecfdf5; font-weight: bold;">
        <td colspan="6" class="border border-slate-300 px-3 py-2 text-right uppercase">Grand Total:</td>
        <td class="border border-slate-300 px-3 py-2 text-right text-sm text-[#075B38]">
            {{ number_format($payments->sum('amount'), 2) }}
        </td>
        <td class="border border-slate-300 px-3 py-2"></td>
    </tr>
    </tfoot>
</table>
</body>
</html>
