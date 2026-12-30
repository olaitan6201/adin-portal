<div class="mx-auto max-w-2xl space-y-6">
    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm space-y-5">
        <div>
            <a href="{{ route('student.dashboard') }}" wire:navigate
               class="text-xs font-bold text-[#075B38] hover:underline">
                ← Back to Student Portal
            </a>
            <h1 class="mt-2 text-xl font-bold text-slate-900">Clear Outstanding Tuition Balance</h1>
            <p class="mt-1 text-xs text-slate-500">
                {{ $student->programme?->name }} • {{ $student->entrySession?->name }} Session
            </p>
        </div>

        <div class="rounded-xl bg-slate-50 p-5 space-y-2.5 text-xs">
            <div class="flex justify-between">
                <span class="text-slate-500">Total Session Tuition</span>
                <strong class="text-slate-900">₦{{ number_format($student->total_tuition_billed, 2) }}</strong>
            </div>
            <div class="flex justify-between">
                <span class="text-slate-500">Amount Already Paid</span>
                <strong class="text-emerald-700">₦{{ number_format($student->total_tuition_paid, 2) }}</strong>
            </div>
            <div class="flex items-center justify-between border-t border-slate-200 pt-3">
                <span class="text-sm font-bold text-slate-800">Outstanding Balance Payable</span>
                <span
                    class="text-xl font-extrabold text-[#075B38]">₦{{ number_format($this->outstandingBalance, 2) }}</span>
            </div>
        </div>

        @if ($remitaRrr)
            <div class="rounded-xl border-2 border-[#075B38] bg-emerald-50/60 p-5 text-center space-y-3">
                <p class="text-xs font-bold uppercase text-[#075B38]">Remita Retrieval Reference (RRR)</p>
                <p class="font-mono text-2xl font-extrabold text-slate-900">{{ $remitaRrr }}</p>
                <button type="button" wire:click="verifyRemita"
                        class="rounded-xl bg-[#075B38] px-5 py-2.5 text-xs font-bold text-white hover:bg-[#06482E]">
                    I Have Paid — Verify RRR Payment →
                </button>
            </div>
        @else
            <div class="space-y-3">
                <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Choose Payment Gateway</p>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <label
                        class="cursor-pointer rounded-xl border-2 p-4 {{ $gateway === 'paystack' ? 'border-[#075B38] bg-emerald-50/40' : 'border-slate-200' }}">
                        <input type="radio" wire:model.live="gateway" value="paystack" class="sr-only">
                        <p class="text-sm font-bold text-slate-900">Paystack</p>
                        <p class="text-[11px] text-slate-500">Card, Bank Transfer & USSD</p>
                    </label>
                    <label
                        class="cursor-pointer rounded-xl border-2 p-4 {{ $gateway === 'remita' ? 'border-[#075B38] bg-emerald-50/40' : 'border-slate-200' }}">
                        <input type="radio" wire:model.live="gateway" value="remita" class="sr-only">
                        <p class="text-sm font-bold text-slate-900">Remita (RRR)</p>
                        <p class="text-[11px] text-slate-500">Online or Bank Branch Payment</p>
                    </label>
                </div>

                <button type="button" wire:click="proceedToPayment"
                        class="mt-2 w-full rounded-xl bg-[#075B38] px-5 py-3 text-xs font-bold text-white shadow-sm hover:bg-[#06482E]">
                    Pay ₦{{ number_format($this->outstandingBalance, 2) }} Now →
                </button>
            </div>
        @endif
    </div>
</div>
