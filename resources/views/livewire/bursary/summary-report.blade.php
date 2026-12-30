<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <button type="button" wire:click="$set('showSearchModal', true)"
                class="inline-flex items-center gap-2 rounded-xl bg-slate-800 px-4 py-2.5 text-xs font-bold text-white shadow-sm hover:bg-slate-900">
            <span>Search Payment</span>
            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M21 21l-4.35-4.35m0 0A7.5 7.5 0 1010.5 18a7.5 7.5 0 006.15-3.35z"/>
            </svg>
        </button>

        <div class="flex items-center gap-2">
            <a href="{{ route('bursary.export.excel', $this->filters) }}"
               class="rounded-xl bg-emerald-700 px-4 py-2 text-xs font-bold text-white hover:bg-emerald-800">
                Export Excel (.xls)
            </a>
            <a href="{{ route('bursary.export.pdf', $this->filters) }}" target="_blank"
               class="rounded-xl bg-amber-600 px-4 py-2 text-xs font-bold text-white hover:bg-amber-700">
                Export PDF
            </a>
        </div>
    </div>

    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm space-y-5">
        @if (! $drilldownEnum)
            {{-- Summary View Grouped by Fee Type --}}
            <h2 class="text-center text-sm font-extrabold text-slate-800">{{ $rangeText }}</h2>

            <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                <thead class="bg-slate-50 font-bold uppercase text-slate-600">
                <tr>
                    <th class="px-4 py-3">#</th>
                    <th class="px-4 py-3">Fee Name</th>
                    <th class="px-4 py-3">Transactions</th>
                    <th class="px-4 py-3 text-right">Amount (₦)</th>
                </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                @forelse ($summaryRows as $idx => $row)
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3.5">{{ $idx + 1 }}</td>
                        <td class="px-4 py-3.5">
                            <button type="button" wire:click="selectFeeType('{{ $row->payment_type->value }}')"
                                    class="font-bold text-indigo-600 hover:underline">
                                {{ $row->payment_type->label() }}
                            </button>
                        </td>
                        <td class="px-4 py-3.5">{{ number_format($row->transaction_count) }}</td>
                        <td class="px-4 py-3.5 text-right font-bold text-slate-900">
                            ₦{{ number_format($row->total_amount, 2) }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-4 py-8 text-center text-slate-400">No summary records found.</td>
                    </tr>
                @endforelse
                </tbody>
                <tfoot class="bg-slate-50 font-extrabold">
                <tr>
                    <td colspan="3" class="px-4 py-3 text-right uppercase">Total:</td>
                    <td class="px-4 py-3 text-right text-[#075B38]">
                        ₦{{ number_format($summaryRows->sum('total_amount'), 2) }}</td>
                </tr>
                </tfoot>
            </table>
        @else
            {{-- Drilldown View for Selected Fee Type --}}
            <h2 class="text-center text-sm font-extrabold text-slate-800">
                Showing Payment for {{ $drilldownEnum->label() }}
            </h2>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                    <thead class="bg-slate-50 font-bold uppercase text-slate-600">
                    <tr>
                        <th class="px-3 py-3">#</th>
                        <th class="px-3 py-3">Matriculation / App No</th>
                        <th class="px-3 py-3">Student / Candidate Name</th>
                        <th class="px-3 py-3">Fee Type</th>
                        <th class="px-3 py-3">RRR / Ref</th>
                        <th class="px-3 py-3 text-right">Amount</th>
                        <th class="px-3 py-3">Date Paid</th>
                    </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                    @foreach ($drilldownRows as $idx => $pay)
                        <tr class="hover:bg-slate-50">
                            <td class="px-3 py-3">{{ $idx + 1 }}</td>
                            <td class="px-3 py-3 font-mono">
                                {{ $pay->user?->studentRecord?->matric_number ?? $pay->application?->application_number }}
                            </td>
                            <td class="px-3 py-3 font-bold uppercase">{{ $pay->user?->name }}</td>
                            <td class="px-3 py-3">{{ $pay->payment_type->label() }}</td>
                            <td class="px-3 py-3 font-mono">{{ $pay->gateway_reference ?? $pay->reference }}</td>
                            <td class="px-3 py-3 text-right font-bold">₦{{ number_format($pay->amount, 2) }}</td>
                            <td class="px-3 py-3">{{ $pay->paid_at?->format('jS F, Y') }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                    <tfoot class="bg-slate-50 font-extrabold">
                    <tr>
                        <td colspan="5" class="px-3 py-3 text-right uppercase">TOTAL</td>
                        <td class="px-3 py-3 text-right text-[#075B38]">
                            ₦{{ number_format($drilldownRows->sum('amount'), 2) }}</td>
                        <td></td>
                    </tr>
                    </tfoot>
                </table>
            </div>

            <div class="flex items-center gap-2 pt-2">
                <a href="{{ route('bursary.export.excel', $this->filters) }}"
                   class="rounded-xl bg-amber-500 px-4 py-2 text-xs font-bold text-white hover:bg-amber-600">
                    Export Report (.xls)
                </a>
                <a href="{{ route('bursary.export.pdf', $this->filters) }}" target="_blank"
                   class="rounded-xl bg-amber-600 px-4 py-2 text-xs font-bold text-white hover:bg-amber-700">
                    Export PDF
                </a>
                <button type="button" wire:click="backToSummary"
                        class="rounded-xl bg-emerald-600 px-4 py-2 text-xs font-bold text-white hover:bg-emerald-700">
                    Back
                </button>
            </div>
        @endif
    </div>

    {{-- Search Modal --}}
    @if ($showSearchModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4">
            <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
                <div class="flex items-center justify-between border-b border-slate-200 pb-3">
                    <h3 class="text-base font-bold text-slate-900">Search Payment</h3>
                    <button type="button" wire:click="$set('showSearchModal', false)"
                            class="text-slate-400 hover:text-slate-700">✕
                    </button>
                </div>

                <form wire:submit="applySearch" class="mt-4 space-y-3 text-xs">
                    <div>
                        <label class="block font-semibold text-slate-600">Date From</label>
                        <input wire:model="date_from" type="date"
                               class="mt-1 w-full border-b border-slate-300 py-1.5 focus:border-[#075B38] focus:outline-none">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-600">Date To</label>
                        <input wire:model="date_to" type="date"
                               class="mt-1 w-full border-b border-slate-300 py-1.5 focus:border-[#075B38] focus:outline-none">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-600">Application No</label>
                        <input wire:model="application_no" type="text"
                               class="mt-1 w-full border-b border-slate-300 py-1.5 focus:border-[#075B38] focus:outline-none">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-600">Surname</label>
                        <input wire:model="surname" type="text"
                               class="mt-1 w-full border-b border-slate-300 py-1.5 focus:border-[#075B38] focus:outline-none">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-600">RRR / Reference</label>
                        <input wire:model="rrr" type="text"
                               class="mt-1 w-full border-b border-slate-300 py-1.5 focus:border-[#075B38] focus:outline-none">
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block font-semibold text-slate-600">Session</label>
                            <select wire:model="session_id" class="mt-1 w-full border-b border-slate-300 py-1.5">
                                <option value="">All Sessions</option>
                                @foreach ($sessions as $s)
                                    <option value="{{ $s->id }}">{{ $s->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-600">Programme</label>
                            <select wire:model="programme_id" class="mt-1 w-full border-b border-slate-300 py-1.5">
                                <option value="">All Programmes</option>
                                @foreach ($programmes as $p)
                                    <option value="{{ $p->id }}">{{ $p->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="flex justify-end gap-2 pt-4">
                        <button type="button" wire:click="$set('showSearchModal', false)"
                                class="rounded-xl border border-slate-200 px-4 py-2 font-bold text-slate-600">Close
                        </button>
                        <button type="submit"
                                class="rounded-xl bg-[#075B38] px-5 py-2 font-bold text-white hover:bg-[#06482E]">Search
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
