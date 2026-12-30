<div class="space-y-8">
    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
        <div>
            <h1 class="text-2xl font-extrabold text-slate-900">Bursary & Finance Dashboard</h1>
            <p class="text-xs text-slate-500">Real-time student and applicant remittance telemetry</p>
        </div>

        <select wire:model.live="sessionId"
                class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-bold shadow-sm">
            @foreach ($sessions as $sess)
                <option value="{{ $sess->id }}">{{ $sess->name }} Session</option>
            @endforeach
        </select>
    </div>

    {{-- STUDENTS SECTION --}}
    <div class="space-y-4">
        <h2 class="text-xs font-extrabold uppercase tracking-wider text-slate-600">
            Students — {{ $session?->name }} Session
        </h2>
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="rounded-2xl p-5 text-white shadow-sm"
                 style="background: linear-gradient(to right, #f59e0b, #f97316);">
                <p class="text-xs font-bold opacity-90">Verified Students</p>
                <p class="mt-2 text-2xl font-extrabold">{{ number_format($studentMetrics['verified_students']) }}</p>
            </div>
            <div class="rounded-2xl p-5 text-white shadow-sm"
                 style="background: linear-gradient(to right, #0ea5e9, #2563eb);">
                <p class="text-xs font-bold opacity-90">Enrolled Students</p>
                <p class="mt-2 text-2xl font-extrabold">{{ number_format($studentMetrics['current_students']) }}</p>
            </div>
            <div class="rounded-2xl p-5 text-white shadow-sm"
                 style="background: linear-gradient(to right, #c026d3, #9333ea);">
                <p class="text-xs font-bold opacity-90">Today's Payment</p>
                <p class="mt-2 text-2xl font-extrabold">₦{{ number_format($studentMetrics['todays_payment'], 2) }}</p>
            </div>
            <div class="rounded-2xl p-5 text-white shadow-sm"
                 style="background: linear-gradient(to right, #10b981, #0d9488);">
                <p class="text-xs font-bold opacity-90">Total Student Fees</p>
                <p class="mt-2 text-2xl font-extrabold">₦{{ number_format($studentMetrics['total_fees_paid'], 2) }}</p>
            </div>
        </div>

        <h3 class="pt-2 text-[11px] font-extrabold uppercase tracking-wider text-slate-500">Fees Breakdown</h3>
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <a href="{{ route('bursary.reports', ['drilldown' => 'school_fees']) }}" wire:navigate
               class="rounded-2xl p-5 text-white shadow-sm transition hover:opacity-95"
               style="background: linear-gradient(to right, #14b8a6, #059669);">
                <p class="text-xs font-bold opacity-90">School Fees (Tuition)</p>
                <p class="mt-2 text-2xl font-extrabold">₦{{ number_format($studentMetrics['school_fees'], 2) }}</p>
            </a>
            <a href="{{ route('bursary.reports', ['drilldown' => 'acceptance_fee']) }}" wire:navigate
               class="rounded-2xl p-5 text-white shadow-sm transition hover:opacity-95"
               style="background: linear-gradient(to right, #f97316, #f43f5e);">
                <p class="text-xs font-bold opacity-90">Acceptance Fees</p>
                <p class="mt-2 text-2xl font-extrabold">₦{{ number_format($studentMetrics['acceptance_fees'], 2) }}</p>
            </a>
        </div>
    </div>

    {{-- APPLICANTS SECTION --}}
    <div class="space-y-4">
        <h2 class="text-xs font-extrabold uppercase tracking-wider text-slate-600">
            Applicants — {{ $session?->name }} Session
        </h2>
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div class="rounded-2xl p-5 text-white shadow-sm"
                 style="background: linear-gradient(to right, #10b981, #16a34a);">
                <p class="text-xs font-bold opacity-90">Total Applicants</p>
                <p class="mt-2 text-2xl font-extrabold">{{ number_format($applicantMetrics['total_applicants']) }}</p>
            </div>
            <div class="rounded-2xl p-5 text-white shadow-sm"
                 style="background: linear-gradient(to right, #9333ea, #db2777);">
                <p class="text-xs font-bold opacity-90">Total Applicant Remittance</p>
                <p class="mt-2 text-2xl font-extrabold">₦{{ number_format($applicantMetrics['total_payment'], 2) }}</p>
            </div>
            <div class="rounded-2xl p-5 text-white shadow-sm"
                 style="background: linear-gradient(to right, #3b82f6, #4f46e5);">
                <p class="text-xs font-bold opacity-90">Completed Applications</p>
                <p class="mt-2 text-2xl font-extrabold">{{ number_format($applicantMetrics['completed_application']) }}</p>
            </div>
        </div>

        <h3 class="pt-2 text-[11px] font-extrabold uppercase tracking-wider text-slate-500">Applicant Fees
            Breakdown</h3>
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <a href="{{ route('bursary.reports', ['drilldown' => 'application_fee']) }}" wire:navigate
               class="rounded-2xl p-5 text-white shadow-sm transition hover:opacity-95"
               style="background: linear-gradient(to right, #f59e0b, #eab308);">
                <p class="text-xs font-bold opacity-90">Application Form Fees</p>
                <p class="mt-2 text-2xl font-extrabold">
                    ₦{{ number_format($applicantMetrics['application_fees'], 2) }}</p>
            </a>
            <a href="{{ route('bursary.reports', ['drilldown' => 'acceptance_fee']) }}" wire:navigate
               class="rounded-2xl p-5 text-white shadow-sm transition hover:opacity-95"
               style="background: linear-gradient(to right, #10b981, #14b8a6);">
                <p class="text-xs font-bold opacity-90">Acceptance Fees</p>
                <p class="mt-2 text-2xl font-extrabold">
                    ₦{{ number_format($applicantMetrics['acceptance_fees'], 2) }}</p>
            </a>
        </div>
    </div>
</div>
