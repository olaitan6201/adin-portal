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
            <a href="{{ route('bursary.export.excel', $this->activeFilters) }}"
               class="rounded-xl bg-emerald-700 px-4 py-2 text-xs font-bold text-white hover:bg-emerald-800">
                Export Excel (.xls)
            </a>
            <a href="{{ route('bursary.export.pdf', $this->activeFilters) }}" target="_blank"
               class="rounded-xl bg-amber-600 px-4 py-2 text-xs font-bold text-white hover:bg-amber-700">
                Export PDF
            </a>
        </div>
    </div>

    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm space-y-4">
        <h2 class="text-center text-sm font-extrabold text-slate-800">{{ $this->rangeHeading }}</h2>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                <thead class="bg-slate-50 font-bold uppercase text-slate-600">
                <tr>
                    <th class="px-3 py-3">#</th>
                    <th class="px-3 py-3">Fullnames</th>
                    <th class="px-3 py-3">Applicant / Matric No</th>
                    <th class="px-3 py-3">FeeName</th>
                    <th class="px-3 py-3">RRR / Ref</th>
                    <th class="px-3 py-3">Session</th>
                    <th class="px-3 py-3 text-right">Amount</th>
                    <th class="px-3 py-3">Date Paid</th>
                </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                @forelse ($payments as $index => $pay)
                    <tr class="hover:bg-slate-50">
                        <td class="px-3 py-3">{{ $payments->firstItem() + $index }}</td>
                        <td class="px-3 py-3 font-bold uppercase text-slate-900">{{ $pay->user?->name }}</td>
                        <td class="px-3 py-3 font-mono">
                            {{ $pay->user?->studentRecord?->matric_number ?? $pay->application?->application_number }}
                        </td>
                        <td class="px-3 py-3">{{ $pay->payment_type->label() }}</td>
                        <td class="px-3 py-3 font-mono">{{ $pay->gateway_reference ?? $pay->reference }}</td>
                        <td class="px-3 py-3">{{ $pay->application?->session?->name }}</td>
                        <td class="px-3 py-3 text-right font-bold text-[#075B38]">
                            ₦{{ number_format($pay->amount, 2) }}</td>
                        <td class="px-3 py-3">{{ $pay->paid_at?->format('jS F, Y') }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="px-4 py-8 text-center text-slate-400">No remittances found for the
                            selected criteria.
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>

        <div>{{ $payments->links() }}</div>
    </div>

    {{-- Search Payment Modal (Matching your attached modal fields) --}}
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
                        <input wire:model="application_no" type="text" placeholder="e.g., ADIN-2026-00001"
                               class="mt-1 w-full border-b border-slate-300 py-1.5 focus:border-[#075B38] focus:outline-none">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-600">Matriculation No</label>
                        <input wire:model="matric_no" type="text" placeholder="e.g., ADIN/26/BUS/0001"
                               class="mt-1 w-full border-b border-slate-300 py-1.5 focus:border-[#075B38] focus:outline-none">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-600">Surname</label>
                        <input wire:model="surname" type="text"
                               class="mt-1 w-full border-b border-slate-300 py-1.5 focus:border-[#075B38] focus:outline-none">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-600">RRR / Payment Reference</label>
                        <input wire:model="rrr" type="text"
                               class="mt-1 w-full border-b border-slate-300 py-1.5 focus:border-[#075B38] focus:outline-none">
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block font-semibold text-slate-600">Session</label>
                            <select wire:model="session_id"
                                    class="mt-1 w-full border-b border-slate-300 py-1.5 focus:border-[#075B38] focus:outline-none">
                                <option value="">All Sessions</option>
                                @foreach ($sessions as $s)
                                    <option value="{{ $s->id }}">{{ $s->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-600">Fee Type</label>
                            <select wire:model="payment_type"
                                    class="mt-1 w-full border-b border-slate-300 py-1.5 focus:border-[#075B38] focus:outline-none">
                                <option value="">All Fee Types</option>
                                @foreach ($feeTypes as $ft)
                                    <option value="{{ $ft->value }}">{{ $ft->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="flex justify-end gap-2 pt-4">
                        <button type="button" wire:click="resetFilters"
                                class="rounded-xl border border-slate-200 px-4 py-2 font-bold text-slate-600">Reset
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
