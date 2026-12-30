<div class="mx-auto max-w-3xl space-y-6">
    <div class="flex items-center justify-between print:hidden">
        <a href="{{ route('applicant.dashboard') }}" wire:navigate
           class="text-xs font-semibold text-[#075B38] hover:underline">
            ← Back to Dashboard
        </a>
        <button onclick="window.print()"
                class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-bold text-slate-700 hover:bg-slate-50">
            Print Admission Letter
        </button>
    </div>

    @if ($application)
        <div
            class="rounded-2xl border border-slate-200 bg-white p-8 shadow-sm sm:p-12 print:border-0 print:shadow-none">
            {{-- University Letterhead --}}
            <div class="flex flex-col items-center border-b-2 border-[#075B38] pb-6 text-center">
                <img src="{{ asset(config('university.logo')) }}" alt="{{ config('university.name') }}"
                     class="h-16 w-auto">
                <h1 class="mt-3 text-xl font-extrabold uppercase tracking-wide text-[#075B38]">
                    {{ config('university.name') }}
                </h1>
                <p class="text-xs font-semibold text-[#B18A2D]">{{ config('university.motto') }}</p>
                <p class="mt-1 text-xs text-slate-500">OFFICE OF THE REGISTRAR — ADMISSIONS UNIT</p>
            </div>

            <div class="mt-6 flex justify-between text-xs text-slate-600">
                <p><strong>Ref:</strong> {{ $application->application_number }}/OFFER</p>
                <p><strong>Date:</strong> {{ $application->offered_at?->format('F j, Y') }}</p>
            </div>

            <div class="mt-6 space-y-4 text-sm leading-7 text-slate-800">
                <p>Dear <strong>{{ strtoupper($application->last_name) }}
                        , {{ $application->first_name }} {{ $application->middle_name }}</strong>,</p>

                <h2 class="text-base font-bold uppercase underline text-[#075B38]">
                    PROVISIONAL OFFER OF ADMISSION — {{ $application->session->name }} ACADEMIC SESSION
                </h2>

                <p>
                    Following the review of your application and academic credentials, I am pleased to inform you that
                    the Senate of
                    <strong>{{ config('university.name') }}</strong> has approved a provisional offer of admission for
                    you to pursue a degree programme as detailed below:
                </p>

                <div class="rounded-xl border border-slate-200 bg-slate-50 p-5 space-y-2 text-xs sm:text-sm">
                    <div class="flex justify-between"><span
                            class="text-slate-500">Faculty:</span><strong>{{ $application->approvedProgramme?->department?->faculty?->name }}</strong>
                    </div>
                    <div class="flex justify-between"><span
                            class="text-slate-500">Department:</span><strong>{{ $application->approvedProgramme?->department?->name }}</strong>
                    </div>
                    <div class="flex justify-between"><span class="text-slate-500">Programme of Study:</span><strong
                            class="text-[#075B38]">{{ $application->approvedProgramme?->name }}</strong></div>
                    <div class="flex justify-between"><span
                            class="text-slate-500">Entry Level:</span><strong>{{ $application->approved_level ?? 100 }}
                            Level ({{ $application->entry_mode }})</strong></div>
                </div>

                <p>
                    Please note that this offer is provisional and subject to the payment of the non-refundable
                    Acceptance Fee
                    @if ($acceptanceFee)
                        of <strong>₦{{ number_format($acceptanceFee->amount, 2) }}</strong>
                    @endif
                    and physical/video verification of your original credentials during Clearance.
                </p>

                <p class="pt-4">Congratulations on your admission.</p>

                <div class="pt-6">
                    <p class="font-bold text-slate-900">Registrar</p>
                    <p class="text-xs text-slate-500">{{ config('university.name') }}</p>
                </div>
            </div>

            {{-- Accept Offer Action --}}
            @if ($application->status === \App\Enums\ApplicationStatus::OFFERED)
                <div class="mt-8 border-t border-slate-200 pt-6 print:hidden">
                    <button type="button" wire:click="acceptOffer"
                            class="w-full rounded-xl bg-[#075B38] px-6 py-3.5 text-sm font-bold text-white shadow-md hover:bg-[#06482E]">
                        Accept Offer & Pay Acceptance Fee
                        @if ($acceptanceFee)
                            (₦{{ number_format($acceptanceFee->amount, 2) }})
                        @endif
                        →
                    </button>
                </div>
            @endif
        </div>
    @endif
</div>
