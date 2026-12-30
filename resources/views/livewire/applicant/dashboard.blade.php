<div class="space-y-8">
    {{-- Top Welcome & Application Ref Header --}}
    <div
        class="flex flex-col justify-between gap-4 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:flex-row sm:items-center">
        <div>
            <span class="text-xs font-bold uppercase tracking-wider text-[#B18A2D]">
                {{ $application?->session?->name ?? config('university.fallback_session') }} Admission Cycle
            </span>
            <h1 class="mt-1 text-2xl font-bold text-slate-900">
                Welcome, {{ auth()->user()->name }}
            </h1>
            <p class="mt-1 text-sm text-slate-500">
                Application Reference:
                <span class="font-mono font-bold text-[#075B38]">{{ $application?->application_number }}</span>
            </p>
        </div>

        <div class="flex items-center gap-3">
            <span
                class="inline-flex items-center rounded-full bg-emerald-50 px-3.5 py-1.5 text-xs font-bold text-[#075B38] ring-1 ring-inset ring-emerald-600/20">
                Status: {{ $application?->status?->label() }}
            </span>
        </div>
    </div>

    @if (session('status'))
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm font-medium text-emerald-800">
            {{ session('status') }}
        </div>
    @endif

    {{-- Rejection Alert Banner (Step 3 Feedback) --}}
    @if ($application?->status === \App\Enums\ApplicationStatus::REJECTED)
        <div class="rounded-2xl border border-red-200 bg-red-50 p-6">
            <h3 class="text-base font-bold text-red-900">Action Required: Application Returned</h3>
            <p class="mt-1 text-sm text-red-700">
                <strong>Reason:</strong> {{ $application->rejection_reason ?? 'Please review and re-upload clear copies of your credentials.' }}
            </p>
            <a href="{{ route('applicant.wizard') }}" wire:navigate
               class="mt-4 inline-flex items-center rounded-xl bg-red-700 px-4 py-2 text-xs font-bold text-white hover:bg-red-800">
                Fix & Resubmit Application →
            </a>
        </div>
    @endif

    {{-- Visual 7-Step Progress Tracker --}}
    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <h2 class="text-sm font-bold uppercase tracking-wider text-slate-500">Admission Progress</h2>

        <div class="mt-6 grid grid-cols-2 gap-4 sm:grid-cols-4 lg:grid-cols-7">
            @foreach ($steps as $item)
                <div class="flex flex-col items-center text-center">
                    <div @class([
                        'flex h-10 w-10 items-center justify-center rounded-full text-sm font-bold transition',
                        'bg-[#075B38] text-white' => $item['done'],
                        'bg-[#E5C36A] text-slate-900 ring-4 ring-[#E5C36A]/30' => $item['active'] && ! $item['done'],
                        'bg-slate-100 text-slate-400' => ! $item['done'] && ! $item['active'],
                    ])>
                        @if ($item['done'])
                            ✓
                        @else
                            {{ $item['step'] }}
                        @endif
                    </div>
                    <p @class([
                        'mt-2 text-xs font-semibold',
                        'text-[#075B38]' => $item['done'] || $item['active'],
                        'text-slate-400' => ! $item['done'] && ! $item['active'],
                    ])>
                        {{ $item['title'] }}
                    </p>
                </div>
            @endforeach
        </div>
    </div>

    {{-- Next Action Card --}}
    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm lg:col-span-2">
        <h2 class="text-base font-bold text-slate-900">Your Next Step</h2>

        @switch($application->status)
            @case(\App\Enums\ApplicationStatus::DRAFT)
                <p class="mt-2 text-sm text-slate-600">
                    Complete your application form (Bio-data, Programme Choices, Qualifications, and Documents) and pay
                    the Application Form Fee to submit your file.
                </p>
                <div class="mt-5">
                    <a href="{{ route('applicant.wizard') }}" wire:navigate
                       class="inline-flex items-center rounded-xl bg-[#075B38] px-5 py-2.5 text-xs font-bold text-white shadow-sm hover:bg-[#06482E]">
                        Continue Application Form →
                    </a>
                </div>
                @break

            @case(\App\Enums\ApplicationStatus::REJECTED)
                <div class="mt-3 rounded-xl border border-red-200 bg-red-50 p-4 text-xs text-red-800">
                    <p class="font-bold">Action Required — Application Returned</p>
                    <p class="mt-1">{{ $application->rejection_reason ?? 'Please review and update your application details.' }}</p>
                </div>
                <div class="mt-5">
                    <a href="{{ route('applicant.apply') }}" wire:navigate
                       class="inline-flex items-center rounded-xl bg-red-700 px-5 py-2.5 text-xs font-bold text-white shadow-sm hover:bg-red-800">
                        Update & Resubmit Application →
                    </a>
                </div>
                @break

            @case(\App\Enums\ApplicationStatus::SUBMITTED)
                <div class="mt-3 rounded-xl border border-emerald-200 bg-emerald-50/60 p-4 text-sm text-slate-700">
                    <p class="font-bold text-[#075B38]">Application Submitted & Under Review</p>
                    <p class="mt-1 text-xs text-slate-600">
                        Our Admissions & Registry team is currently verifying your credentials and uploaded documents.
                        You will be notified once verification is complete.
                    </p>
                </div>
                @break

            @case(\App\Enums\ApplicationStatus::VERIFIED)
                <div class="mt-3 rounded-xl border border-amber-200 bg-amber-50/70 p-4 text-sm text-slate-800">
                    <p class="font-bold text-amber-900">Credentials Verified — Awaiting Admission Offer</p>
                    <p class="mt-1 text-xs text-slate-600">
                        Your academic records and uploaded documents have been verified by Registry. The Admissions
                        Committee is finalizing your Provisional Admission Offer.
                    </p>
                </div>
                @break

            @case(\App\Enums\ApplicationStatus::OFFERED)
                <div class="mt-3 rounded-xl border-2 border-[#075B38] bg-emerald-50/60 p-5">
                    <p class="text-xs font-bold uppercase tracking-wider text-[#075B38]">Congratulations!</p>
                    <h3 class="mt-1 text-base font-bold text-slate-900">
                        Provisional Admission
                        Offered: {{ $application->approvedProgramme?->name ?? $application->firstChoiceProgramme?->name }}
                    </h3>
                    <p class="mt-1 text-xs text-slate-600">
                        Review your official Provisional Admission Letter and pay the Acceptance Fee to secure your
                        admission slot.
                    </p>
                    <div class="mt-4">
                        <a href="{{ route('applicant.offer') }}" wire:navigate
                           class="inline-flex items-center rounded-xl bg-[#075B38] px-5 py-2.5 text-xs font-bold text-white shadow-sm hover:bg-[#06482E]">
                            View Admission Letter & Accept Offer →
                        </a>
                    </div>
                </div>
                @break

            @case(\App\Enums\ApplicationStatus::ACCEPTED)
                <div class="mt-3 rounded-xl border border-emerald-200 bg-emerald-50/60 p-5">
                    <p class="text-sm font-bold text-[#075B38]">Offer Accepted — Proceed to Clearance & Video KYC</p>
                    <p class="mt-1 text-xs text-slate-600">
                        Complete your Guarantor Form, Student Code of Conduct Attestation, and Video KYC verification to
                        receive final clearance.
                    </p>
                    <div class="mt-4 flex flex-wrap gap-3">
                        <a href="{{ route('applicant.clearance') }}" wire:navigate
                           class="inline-flex items-center rounded-xl bg-[#075B38] px-5 py-2.5 text-xs font-bold text-white shadow-sm hover:bg-[#06482E]">
                            Complete Clearance & KYC →
                        </a>
                        <a href="{{ route('applicant.offer') }}" wire:navigate
                           class="inline-flex items-center rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-bold text-slate-700 hover:bg-slate-50">
                            Print Admission Letter
                        </a>
                    </div>
                </div>
                @break

            @case(\App\Enums\ApplicationStatus::CLEARED)
                <div class="mt-3 rounded-xl border border-emerald-200 bg-emerald-50/60 p-5">
                    <p class="text-sm font-bold text-[#075B38]">Clearance Approved — Pay School Fees</p>
                    <p class="mt-1 text-xs text-slate-600">
                        You are cleared for enrollment. Proceed to pay your tuition fees (100% Full Session, 50%
                        Installment, or Semesterly) to generate your Matriculation Number.
                    </p>
                    <div class="mt-4">
                        <a href="{{ route('applicant.payment', ['type' => \App\Enums\PaymentType::SCHOOL_FEES->value]) }}"
                           wire:navigate
                           class="inline-flex items-center rounded-xl bg-[#075B38] px-5 py-2.5 text-xs font-bold text-white shadow-sm hover:bg-[#06482E]">
                            Pay School Fees (Tuition) →
                        </a>
                    </div>
                </div>
                @break

            @case(\App\Enums\ApplicationStatus::ENROLLED)
                <div class="mt-3 rounded-xl border-2 border-[#075B38] bg-emerald-50/70 p-5">
                    <p class="text-sm font-bold text-[#075B38]">Enrollment Complete — Welcome
                        to {{ config('university.short_name') }}!</p>
                    <p class="mt-1 text-xs text-slate-600">
                        Your Matriculation Number has been generated. Access your Student Portal to register courses and
                        view your tuition ledger.
                    </p>
                    <div class="mt-4">
                        <a href="{{ route('student.dashboard') }}" wire:navigate
                           class="inline-flex items-center rounded-xl bg-[#075B38] px-5 py-2.5 text-xs font-bold text-white shadow-sm hover:bg-[#06482E]">
                            Go to Student Portal →
                        </a>
                    </div>
                </div>
                @break
        @endswitch
    </div>

    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
            <div>
                <h3 class="text-sm font-bold uppercase tracking-wider text-slate-800">
                    Physical Screening Printouts
                </h3>
                <p class="text-xs text-slate-500">
                    Download and print these documents for your physical clearance &amp; screening exercise.
                </p>
            </div>
        </div>
        @if (! empty($screeningDocuments))
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($screeningDocuments as $doc)
                    <div
                        class="flex flex-col justify-between rounded-xl border p-4 {{ $doc['available'] ? 'border-slate-200 bg-slate-50/50' : 'border-dashed border-slate-200 bg-slate-50/30 opacity-65' }}">
                        <div>
                            <div class="mb-2 flex items-center justify-between gap-2">
                        <span
                            class="rounded-full px-2.5 py-0.5 text-[11px] font-bold {{ $doc['available'] ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-slate-100 text-slate-500' }}">
                            {{ $doc['badge'] }}
                        </span>
                            </div>
                            <h4 class="text-sm font-bold text-slate-800">{{ $doc['title'] }}</h4>
                            <p class="mt-1 text-xs text-slate-500">{{ $doc['subtitle'] }}</p>
                        </div>

                        <div class="mt-4">
                            @if ($doc['available'] && $doc['url'])
                                <a href="{{ $doc['url'] }}"
                                   target="_blank"
                                   rel="noopener noreferrer"
                                   class="inline-flex w-full items-center justify-center gap-1.5 rounded-xl bg-[#075B38] px-3 py-2 text-xs font-bold text-white transition hover:bg-[#05462b]">
                                    <span>Print / View</span>
                                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2"
                                         viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                              d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                                    </svg>
                                </a>
                            @else
                                <button type="button"
                                        disabled
                                        class="w-full cursor-not-allowed rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-400">
                                    Not Yet Available
                                </button>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
