@php
    $referenceNumber = $student?->matric_number ?? $application?->application_number;
    $isEnrolled      = filled($student?->matric_number);
    $sessionName     = $student?->entrySession?->name ?? $application?->session?->name;
    $programme       = $student?->programme
        ?? $application?->approvedProgramme
        ?? $application?->firstChoiceProgramme;
    $currentLevel    = $student?->current_level ?? 100;
    $academicStatus  = $student?->academic_status
        ?? ($application?->status instanceof \BackedEnum ? $application->status->value : ($application?->status ?? 'Applicant'));
    $fullName        = $student?->user?->name
        ?? $application?->user?->name
        ?? trim(($application?->first_name ?? '') . ' ' . ($application?->last_name ?? ''));
    $emailAddress    = $student?->user?->email ?? $application?->user?->email ?? '—';
@endphp

<x-print-layout :title="($isEnrolled ? 'Student Bio-data — ' : 'Applicant Bio-data — ') . $referenceNumber"
                :student="$student">
    <div class="space-y-6 text-xs">
        <div class="flex items-start justify-between gap-6 border-b border-slate-200 pb-5">
            <div>
                <h2 class="text-base font-extrabold uppercase tracking-wide text-[#075B38]">
                    {{ $isEnrolled ? 'Official Student Bio-Data Record' : 'Applicant Bio-Data & Screening Record' }}
                </h2>
                <p class="mt-1 text-slate-500">Academic Session: <strong>{{ $sessionName }}</strong></p>

                @if ($isEnrolled)
                    <p class="mt-2 font-mono text-sm font-bold text-slate-900">Matric
                        No: {{ $student->matric_number }}</p>
                    <p class="text-slate-600">Application Ref: {{ $application?->application_number }}</p>
                @else
                    <p class="mt-2 font-mono text-sm font-bold text-slate-900">Application
                        Ref: {{ $application?->application_number }}</p>
                    <p class="text-slate-600">Matric No: <span class="italic text-slate-400">Pending Enrollment</span>
                    </p>
                @endif
            </div>

            @if ($passport)
                <img src="{{ route('documents.preview', $passport) }}" alt="Passport Photograph"
                     class="h-28 w-24 rounded-lg border border-slate-300 object-cover">
            @endif
        </div>

        {{-- Academic Placement --}}
        <div>
            <h3 class="mb-2 bg-slate-100 px-3 py-1.5 font-bold uppercase text-slate-700">1. Academic Placement</h3>
            <div class="grid grid-cols-2 gap-3 px-2 sm:grid-cols-3">
                <div>
                    <span class="block text-slate-400">Faculty</span>
                    <strong>{{ $programme?->department?->faculty?->name ?? '—' }}</strong>
                </div>
                <div>
                    <span class="block text-slate-400">Department</span>
                    <strong>{{ $programme?->department?->name ?? '—' }}</strong>
                </div>
                <div>
                    <span class="block text-slate-400">Programme</span>
                    <strong>{{ $programme?->name ?? '—' }}</strong>
                </div>
                <div>
                    <span class="block text-slate-400">Level</span>
                    <strong>{{ $currentLevel }} Level</strong>
                </div>
                <div>
                    <span class="block text-slate-400">Entry Mode</span>
                    <strong>{{ $application?->entry_mode ?? '—' }}</strong>
                </div>
                <div>
                    <span class="block text-slate-400">Academic Status</span>
                    <strong class="uppercase">{{ str_replace('_', ' ', (string) $academicStatus) }}
                        - {{ $application->cohort?->name }}</strong>
                </div>
            </div>
        </div>

        {{-- Personal Information --}}
        <div>
            <h3 class="mb-2 bg-slate-100 px-3 py-1.5 font-bold uppercase text-slate-700">2. Personal &amp; Origin
                Details</h3>
            <div class="grid grid-cols-2 gap-3 px-2 sm:grid-cols-3">
                <div>
                    <span class="block text-slate-400">Full Name</span>
                    <strong>{{ $fullName }}</strong>
                </div>
                <div>
                    <span class="block text-slate-400">Gender</span>
                    <strong>{{ $application?->gender ?? '—' }}</strong>
                </div>
                <div>
                    <span class="block text-slate-400">Date of Birth</span>
                    <strong>{{ $application?->date_of_birth?->format('d M Y') ?? '—' }}</strong>
                </div>
                <div>
                    <span class="block text-slate-400">Email Address</span>
                    <strong>{{ $emailAddress }}</strong>
                </div>
                <div>
                    <span class="block text-slate-400">Phone / WhatsApp</span>
                    <strong>{{ $application?->whatsapp_number ?? '—' }}</strong>
                </div>
                <div>
                    <span class="block text-slate-400">NIN</span>
                    <strong class="font-mono">{{ $application?->nin ?? 'N/A' }}</strong>
                </div>
                <div>
                    <span class="block text-slate-400">Nationality</span>
                    <strong>{{ $application?->country?->name ?? '—' }}</strong>
                </div>
                <div>
                    <span class="block text-slate-400">State / LGA</span>
                    <strong>{{ $application?->state?->name ?? '—' }}
                        / {{ $application?->lgaRecord?->name ?? '—' }}</strong>
                </div>
                <div class="col-span-2 sm:col-span-3">
                    <span class="block text-slate-400">Residential Address</span>
                    <strong>{{ $application?->residential_address ?? '—' }}</strong>
                </div>
            </div>
        </div>

        {{-- Next of Kin & Guarantor --}}
        <div>
            <h3 class="mb-2 bg-slate-100 px-3 py-1.5 font-bold uppercase text-slate-700">3. Next of Kin &amp;
                Guarantor</h3>
            <div class="grid grid-cols-2 gap-3 px-2 sm:grid-cols-3">
                <div>
                    <span class="block text-slate-400">Next of Kin Name</span>
                    <strong>{{ $application?->next_of_kin_name ?? '—' }}</strong>
                </div>
                <div>
                    <span class="block text-slate-400">Relationship</span>
                    <strong>{{ $application?->next_of_kin_relationship ?? '—' }}</strong>
                </div>
                <div>
                    <span class="block text-slate-400">Next of Kin Phone</span>
                    <strong>{{ $application?->next_of_kin_phone ?? '—' }}</strong>
                </div>
                <div class="col-span-2 sm:col-span-3">
                    <span class="block text-slate-400">Next of Kin Address</span>
                    <strong>{{ $application?->next_of_kin_address ?? '—' }}</strong>
                </div>
            </div>
        </div>

        {{-- O'Level Qualifications --}}
        @if (! empty($application?->qualifications_data['sittings']))
            <div>
                <h3 class="mb-2 bg-slate-100 px-3 py-1.5 font-bold uppercase text-slate-700">4. Entry Qualifications
                    (O'Level)</h3>
                <div class="space-y-3 px-2">
                    @foreach ($application->qualifications_data['sittings'] as $idx => $sitting)
                        <div class="rounded-lg border border-slate-200 p-3">
                            <p class="font-bold text-[#075B38]">
                                Sitting {{ $idx + 1 }}: {{ $sitting['exam_type'] ?? '' }}
                                ({{ $sitting['exam_year'] ?? '' }}) — Exam No: {{ $sitting['exam_number'] ?? '' }}
                            </p>
                            <div class="mt-2 grid grid-cols-3 gap-2">
                                @foreach (($sitting['subjects'] ?? []) as $row)
                                    @if (! empty($row['subject']))
                                        <div class="flex justify-between border-b border-slate-100 py-0.5">
                                            <span>{{ $row['subject'] }}</span>
                                            <strong>{{ $row['grade'] }}</strong>
                                        </div>
                                    @endif
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <div class="pt-10 grid grid-cols-2 gap-10">
            <div>
                <div class="border-b border-slate-400"></div>
                <p class="mt-1 font-bold">{{ $isEnrolled ? "Student's Signature & Date" : "Applicant's Signature & Date" }}</p>
            </div>
            <div>
                <div class="border-b border-slate-400"></div>
                <p class="mt-1 font-bold">Faculty Officer / Registry Stamp &amp; Date</p>
            </div>
        </div>
    </div>
</x-print-layout>
