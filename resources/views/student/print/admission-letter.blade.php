@php
    $referenceNumber = $student?->matric_number ?? $application?->application_number;
    $recipientName   = $student?->user?->name
        ?? $application?->user?->name
        ?? trim(($application?->first_name ?? '') . ' ' . ($application?->last_name ?? ''));
    $sessionName     = $student?->entrySession?->name ?? $application?->session?->name;
    $programme       = $student?->programme
        ?? $application?->approvedProgramme
        ?? $application?->firstChoiceProgramme;
    $entryLevel      = $student?->current_level ?? 100;
    $isEnrolled      = filled($student?->matric_number);
@endphp

<x-print-layout :title="'Admission Letter — ' . $referenceNumber" :student="$student">
    <div class="space-y-5 text-sm leading-relaxed text-slate-800">
        <div class="flex justify-between text-xs">
            <div>
                <p class="font-bold">Ref: {{ $application?->application_number }}</p>
                <p class="mt-1 font-bold uppercase">{{ $recipientName }}</p>
                <p class="text-slate-600">{{ $application?->residential_address }}</p>
            </div>
            <div class="text-right">
                <p>
                    Date: {{ ($application?->offered_at ?? $student?->created_at ?? $application?->updated_at)?->format('d F Y') }}</p>
            </div>
        </div>

        <h2 class="border-y border-slate-200 py-2.5 text-center text-base font-extrabold uppercase tracking-wide text-[#075B38]">
            Offer of Provisional Admission ({{ $sessionName }} Academic Session)
        </h2>

        <p>Dear <strong>{{ $application?->first_name ?? $recipientName }}</strong>,</p>

        <p>
            Following your application and successful screening, I am pleased to inform you on behalf of the Senate of
            <strong>{{ config('university.name') }}</strong> that you have been offered provisional admission into a
            full-time degree programme as detailed below:
        </p>

        <div class="rounded-xl border border-slate-200 bg-slate-50 p-5">
            <dl class="grid grid-cols-1 gap-3 text-xs sm:grid-cols-2">
                <div>
                    <dt class="text-slate-500">{{ $isEnrolled ? 'Matriculation Number' : 'Admission Reference' }}</dt>
                    <dd class="font-mono text-sm font-bold text-[#075B38]">{{ $referenceNumber }}</dd>
                </div>
                <div>
                    <dt class="text-slate-500">Application Reference</dt>
                    <dd class="font-mono font-bold">{{ $application?->application_number }}</dd>
                </div>
                <div>
                    <dt class="text-slate-500">Faculty</dt>
                    <dd class="font-bold">{{ $programme?->department?->faculty?->name }}</dd>
                </div>
                <div>
                    <dt class="text-slate-500">Department</dt>
                    <dd class="font-bold">{{ $programme?->department?->name }}</dd>
                </div>
                <div>
                    <dt class="text-slate-500">Approved Programme</dt>
                    <dd class="font-bold text-slate-900">{{ $programme?->name }}</dd>
                </div>
                <div>
                    <dt class="text-slate-500">Entry Level & Mode</dt>
                    <dd class="font-bold">{{ $entryLevel }} Level ({{ $application?->entry_mode ?? 'UTME' }})</dd>
                </div>

                <div>
                    <dt class="text-slate-500">Cohort</dt>
                    <dd class="font-bold">{{ $application->cohort?->name }} </dd>
                </div>
            </dl>
        </div>

        <p>
            This offer is subject to the verification of your original academic credentials and continued compliance
            with the rules and regulations of the University. If at any time it is discovered that you do not possess
            the requisite entry qualifications, this admission will be withdrawn immediately.
        </p>

        <p>Please accept my warm congratulations on your admission.</p>

        <div class="pt-10 flex justify-between items-end text-xs">
            <div>
                <div class="w-48 border-b border-slate-400"></div>
                <p class="mt-1 font-bold uppercase text-slate-900">Registrar</p>
                <p class="text-slate-500">{{ config('university.name') }}</p>
            </div>
            <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-2 text-right">
                <p class="text-[10px] font-bold uppercase text-emerald-800">
                    Status: {{ $isEnrolled ? 'Enrolled & Matriculated' : 'Provisional Offer Issued' }}
                </p>
                <p class="font-mono text-[11px] text-slate-600">{{ $referenceNumber }}</p>
            </div>
        </div>
    </div>
</x-print-layout>
