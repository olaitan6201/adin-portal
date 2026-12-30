<div class="mx-auto max-w-2xl space-y-6">
    <div>
        <a href="{{ route('applicant.dashboard') }}" wire:navigate
           class="text-xs font-semibold text-[#075B38] hover:underline">
            ← Back to Dashboard
        </a>
        <h1 class="mt-2 text-2xl font-bold text-slate-900">{{ $paymentType->label() }}</h1>
        <p class="mt-1 text-sm text-slate-500">
            Application Ref: <span
                class="font-mono font-bold text-slate-800">{{ $application->application_number }}</span>
        </p>
    </div>

    @if ($errorMessage)
        <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800">
            {{ $errorMessage }}
        </div>
    @endif

    {{-- Remita RRR Slip Banner --}}
    @if ($generatedRrr)
        <div class="rounded-2xl border-2 border-[#075B38] bg-emerald-50/60 p-6 space-y-4">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider text-[#075B38]">Remita Retrieval Reference (RRR) Generated</span>
                <span class="rounded-full bg-[#075B38] px-3 py-1 text-xs font-bold text-white">Active RRR</span>
            </div>

            <p class="font-mono text-3xl font-extrabold tracking-widest text-slate-900">
                {{ $generatedRrr }}
            </p>

            <p class="text-xs leading-5 text-slate-600">
                You can pay immediately online via Remita Checkout OR walk into any commercial bank branch in Nigeria
                with this RRR number.
            </p>

            <div class="flex flex-wrap gap-3 pt-2">
                <a href="{{ $remitaCheckoutUrl }}"
                   class="rounded-xl bg-[#075B38] px-5 py-2.5 text-sm font-bold text-white hover:bg-[#06482E]">
                    Pay Online on Remita →
                </a>

                <button type="button" wire:click="verifyRrrNow" wire:loading.attr="disabled"
                        class="rounded-xl border border-[#075B38] bg-white px-5 py-2.5 text-sm font-bold text-[#075B38] hover:bg-emerald-50">
                    I Have Paid at Bank (Verify RRR)
                </button>
            </div>
        </div>
    @endif

    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm space-y-6">
        {{-- Tuition Plan Selector (Only shown for School Fees) --}}
        @if ($paymentType === \App\Enums\PaymentType::SCHOOL_FEES)
            <div>
                <label class="mb-2 block text-xs font-bold uppercase tracking-wider text-slate-500">Select Tuition
                    Payment Plan</label>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                    @foreach (\App\Enums\PaymentPlan::cases() as $planCase)
                        <label @class([
                            'cursor-pointer rounded-xl border p-3.5 text-center transition',
                            'border-[#075B38] bg-emerald-50/50 ring-2 ring-[#075B38]/20' => $selectedPlan === $planCase->value,
                            'border-slate-200 hover:bg-slate-50' => $selectedPlan !== $planCase->value,
                        ])>
                            <input type="radio" wire:model.live="selectedPlan" value="{{ $planCase->value }}"
                                   class="sr-only">
                            <p class="text-xs font-bold text-slate-900">{{ $planCase->label() }}</p>
                        </label>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- Fee Summary Box --}}
        <div class="rounded-xl bg-slate-50 p-5">
            <div class="flex items-center justify-between text-sm text-slate-600">
                <span>Fee Item</span>
                <span class="font-semibold text-slate-900">{{ $paymentType->label() }}</span>
            </div>
            <div class="mt-2 flex items-center justify-between text-sm text-slate-600">
                <span>Academic Session</span>
                <span class="font-semibold text-slate-900">{{ $application->session->name }}</span>
            </div>
            <div class="mt-4 flex items-center justify-between border-t border-slate-200 pt-4">
                <span class="text-base font-bold text-slate-900">Total Payable</span>
                <span class="text-2xl font-extrabold text-[#075B38]">
                    @if ($feeSchedule)
                        ₦{{ number_format($feeSchedule->amount, 2) }}
                    @else
                        <span class="text-sm text-red-600">Fee not configured</span>
                    @endif
                </span>
            </div>
        </div>

        {{-- Payment Gateway Selector --}}
        <div>
            <label class="mb-2 block text-xs font-bold uppercase tracking-wider text-slate-500">Choose Payment
                Gateway</label>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <label @class([
                    'cursor-pointer rounded-xl border p-4 transition',
                    'border-[#075B38] bg-emerald-50/50 ring-2 ring-[#075B38]/20' => $selectedGateway === 'paystack',
                    'border-slate-200 hover:bg-slate-50' => $selectedGateway !== 'paystack',
                ])>
                    <input type="radio" wire:model.live="selectedGateway" value="paystack" class="sr-only">
                    <p class="text-sm font-bold text-slate-900">Paystack</p>
                    <p class="mt-1 text-xs text-slate-500">Instant Card, Bank Transfer & USSD</p>
                </label>

                <label @class([
                    'cursor-pointer rounded-xl border p-4 transition',
                    'border-[#075B38] bg-emerald-50/50 ring-2 ring-[#075B38]/20' => $selectedGateway === 'remita',
                    'border-slate-200 hover:bg-slate-50' => $selectedGateway !== 'remita',
                ])>
                    <input type="radio" wire:model.live="selectedGateway" value="remita" class="sr-only">
                    <p class="text-sm font-bold text-slate-900">Remita (RRR)</p>
                    <p class="mt-1 text-xs text-slate-500">Generate RRR for Online or Bank Branch Payment</p>
                </label>
            </div>
        </div>

        <button type="button" wire:click="payNow" wire:loading.attr="disabled" @disabled(! $feeSchedule)
        class="w-full rounded-xl bg-[#075B38] px-6 py-3.5 text-sm font-bold text-white shadow-md transition hover:bg-[#06482E] disabled:opacity-50">
            <span wire:loading.remove wire:target="payNow">
                {{ $selectedGateway === 'remita' ? 'Generate Remita RRR & Proceed →' : 'Proceed to Paystack Checkout →' }}
            </span>
            <span wire:loading wire:target="payNow">Initializing Gateway...</span>
        </button>
    </div>
    <a href="{{ route('applicant.dashboard') }}" wire:navigate
       class="text-xs font-semibold text-[#075B38] hover:underline">
        ← Back to Dashboard
    </a>
</div>
