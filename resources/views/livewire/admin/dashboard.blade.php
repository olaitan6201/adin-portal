<div class="space-y-8">
    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
        <div>
            <h1 class="text-2xl font-extrabold text-slate-900">Admin Command Center</h1>
            <p class="text-xs text-slate-500">Institutional Admissions Pipeline & Bursary Revenue Overview
                ({{ $session?->name ?? 'Current' }} Session)</p>
        </div>
        <div class="flex flex-wrap gap-2">
            @hasPermission('admissions.review', 'registry.issue_offer')
            <a href="{{ route('staff.applications.index') }}" target="_blank" rel="noopener noreferrer"
               class="rounded-xl bg-[#075B38] px-4 py-2 text-xs font-bold text-white shadow-sm hover:bg-[#06482E]">
                Admissions Queue ↗
            </a>
            @endhasPermission

            @hasPermission('bursary.search_remittance')
            <a href="{{ route('bursary.remittances') }}" target="_blank" rel="noopener noreferrer"
               class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-bold text-slate-700 hover:bg-slate-50">
                Remittance Ledger ↗
            </a>
            @endhasPermission
        </div>
    </div>

    {{-- Financial KPI Cards --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-2xl p-5 text-white shadow-sm"
             style="background: linear-gradient(to right, #059669, #0d9488);">
            <p class="text-xs font-bold opacity-90">Total Student Fees</p>
            <p class="mt-2 text-2xl font-extrabold">₦{{ number_format($studentMetrics['total_fees_paid'], 2) }}</p>
        </div>
        <div class="rounded-2xl p-5 text-white shadow-sm"
             style="background: linear-gradient(to right, #9333ea, #db2777);">
            <p class="text-xs font-bold opacity-90">Total Applicant Fees</p>
            <p class="mt-2 text-2xl font-extrabold">₦{{ number_format($applicantMetrics['total_payment'], 2) }}</p>
        </div>
        <div class="rounded-2xl p-5 text-white shadow-sm"
             style="background: linear-gradient(to right, #c026d3, #4f46e5);">
            <p class="text-xs font-bold opacity-90">Today's Collections</p>
            <p class="mt-2 text-2xl font-extrabold">₦{{ number_format($studentMetrics['todays_payment'], 2) }}</p>
        </div>
        <div class="rounded-2xl p-5 text-white shadow-sm"
             style="background: linear-gradient(to right, #0ea5e9, #2563eb);">
            <p class="text-xs font-bold opacity-90">Enrolled Students</p>
            <p class="mt-2 text-2xl font-extrabold">{{ number_format($pipeline['enrolled']) }}</p>
        </div>
    </div>

    {{-- Admissions Lifecycle Funnel --}}
    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm space-y-4">
        <h2 class="text-sm font-extrabold uppercase tracking-wider text-slate-700">Admissions & Clearance Funnel</h2>
        <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-6 text-center">
            <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                <p class="text-[11px] font-bold uppercase text-slate-500">Submitted</p>
                <p class="mt-1 text-2xl font-extrabold text-slate-900">{{ number_format($pipeline['submitted']) }}</p>
            </div>
            <div class="rounded-xl border border-blue-200 bg-blue-50/60 p-4">
                <p class="text-[11px] font-bold uppercase text-blue-700">Verified</p>
                <p class="mt-1 text-2xl font-extrabold text-blue-900">{{ number_format($pipeline['verified']) }}</p>
            </div>
            <div class="rounded-xl border border-indigo-200 bg-indigo-50/60 p-4">
                <p class="text-[11px] font-bold uppercase text-indigo-700">Offered</p>
                <p class="mt-1 text-2xl font-extrabold text-indigo-900">{{ number_format($pipeline['offered']) }}</p>
            </div>
            <div class="rounded-xl border border-amber-200 bg-amber-50/60 p-4">
                <p class="text-[11px] font-bold uppercase text-amber-700">Accepted</p>
                <p class="mt-1 text-2xl font-extrabold text-amber-900">{{ number_format($pipeline['accepted']) }}</p>
            </div>
            <div class="rounded-xl border border-teal-200 bg-teal-50/60 p-4">
                <p class="text-[11px] font-bold uppercase text-teal-700">Cleared</p>
                <p class="mt-1 text-2xl font-extrabold text-teal-900">{{ number_format($pipeline['cleared']) }}</p>
            </div>
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4">
                <p class="text-[11px] font-bold uppercase text-emerald-700">Enrolled</p>
                <p class="mt-1 text-2xl font-extrabold text-[#075B38]">{{ number_format($pipeline['enrolled']) }}</p>
            </div>
        </div>
    </div>

    {{-- Quick Governance Shortcuts --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4 text-xs">
        <a href="{{ route('admin.sessions') }}" wire:navigate
           class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm hover:border-[#075B38]">
            <p class="font-extrabold text-slate-900">Academic Sessions</p>
            <p class="mt-1 text-slate-500">Toggle active session & admissions window</p>
        </a>
        <a href="{{ route('admin.fees') }}" wire:navigate
           class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm hover:border-[#075B38]">
            <p class="font-extrabold text-slate-900">Fee Schedules</p>
            <p class="mt-1 text-slate-500">Configure Application, Acceptance & Tuition rates</p>
        </a>
        <a href="{{ route('admin.directory') }}" wire:navigate
           class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm hover:border-[#075B38]">
            <p class="font-extrabold text-slate-900">Applicant & Student Directory</p>
            <p class="mt-1 text-slate-500">Inspect records & reset portal passwords</p>
        </a>
        <a href="{{ route('admin.permissions') }}" wire:navigate
           class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm hover:border-[#075B38]">
            <p class="font-extrabold text-slate-900">Roles & Permissions</p>
            <p class="mt-1 text-slate-500">Manage staff logins & module access control</p>
        </a>
    </div>
</div>
