<div class="space-y-6">
    {{-- Header & Auto-Save Status --}}
    <div
        class="flex flex-col justify-between gap-3 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:flex-row sm:items-center">
        <div>
            <a href="{{ route('applicant.dashboard') }}" wire:navigate
               class="text-xs font-semibold text-[#075B38] hover:underline">
                ← Back to Dashboard
            </a>
            <h1 class="mt-1 text-2xl font-bold text-slate-900">Application Form ({{ $application->application_number }}
                )</h1>
        </div>

        <div class="flex items-center gap-2 rounded-full bg-slate-100 px-3.5 py-1.5 text-xs font-medium text-slate-600">
            <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
            <span wire:loading.remove>{{ $saveIndicator }}</span>
            <span wire:loading>Saving...</span>
        </div>
    </div>

    {{-- Missing Fields Alert --}}
    @if (! empty($missingChecklist))
        <div class="rounded-2xl border border-amber-200 bg-amber-50 p-5">
            <p class="text-sm font-bold text-amber-900">
                {{ $hasPaidApplicationFee
                    ? 'Please complete the following required items before submitting your application:'
                    : 'Please complete the following required Bio-Data fields before proceeding to Application Fee payment:' }}
            </p>
            <ul class="mt-2 list-inside list-disc space-y-1 text-xs text-amber-800">
                @foreach ($missingChecklist as $item)
                    <li>{{ $item }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Wizard Tabs --}}
    <div class="grid grid-cols-2 gap-2 rounded-2xl border border-slate-200 bg-white p-2 shadow-sm sm:grid-cols-4">
        @foreach ([1 => '1. Bio-Data', 2 => '2. Programmes', 3 => '3. Qualifications', 4 => '4. Documents'] as $tabNum => $tabLabel)
            @php $isLocked = $tabNum > 1 && ! $hasPaidApplicationFee; @endphp
            <button type="button"
                    wire:click="goToTab({{ $tabNum }})"
                @class([
                    'flex items-center justify-center gap-1.5 rounded-xl px-4 py-2.5 text-xs font-bold transition',
                    'bg-[#075B38] text-white shadow-sm' => $activeTab === $tabNum,
                    'text-slate-600 hover:bg-slate-50' => $activeTab !== $tabNum && ! $isLocked,
                    'cursor-not-allowed bg-slate-50/70 text-slate-400' => $isLocked,
                ])>
                <span>{{ $tabLabel }}</span>
                @if ($isLocked)
                    <svg class="h-3.5 w-3.5 text-amber-500" fill="none" stroke="currentColor" stroke-width="2"
                         viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z"/>
                    </svg>
                @endif
            </button>
        @endforeach
    </div>

    {{-- Form Container --}}
    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
        {{-- TAB 1: BIO-DATA --}}
        @if ($activeTab === 1)
            <div class="space-y-6">
                <h2 class="text-lg font-bold text-slate-900">Personal & Identity Details</h2>
                <div class="rounded-xl border border-slate-200 bg-slate-50/60 p-4">
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 sm:items-center">
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-700">
                                Admission Cohort ({{ $application->session?->name ?? 'Current Session' }}) *
                            </label>
                            <select wire:model.live="cohort_id"
                                    @disabled($hasPaidApplicationFee)
                                    class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm focus:border-[#075B38] focus:outline-none disabled:cursor-not-allowed disabled:bg-slate-100 disabled:text-slate-500">
                                <option value="">-- Select Preferred Cohort --</option>
                                @foreach ($cohorts as $cohort)
                                    <option value="{{ $cohort->id }}">
                                        {{ $cohort->name }}
                                        @if ($cohort->starts_at)
                                            (Starts {{ $cohort->starts_at->format('M Y') }})
                                        @endif
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <p class="text-xs text-slate-500">
                            @if ($hasPaidApplicationFee)
                                Your cohort selection is locked following Application Fee payment.
                            @else
                                Select the intake cohort you are applying for in the {{ $application->session?->name }}
                                session.
                            @endif
                        </p>
                    </div>
                </div>
                <div class="grid grid-cols-1 gap-5 sm:grid-cols-3">
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-slate-700">First Name *</label>
                        <input wire:model.live.debounce.500ms="first_name" type="text"
                               class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#075B38] focus:outline-none">
                    </div>
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-slate-700">Middle Name</label>
                        <input wire:model.live.debounce.500ms="middle_name" type="text"
                               class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#075B38] focus:outline-none">
                    </div>
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-slate-700">Surname *</label>
                        <input wire:model.live.debounce.500ms="last_name" type="text"
                               class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#075B38] focus:outline-none">
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-5 sm:grid-cols-3">
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-slate-700">Date of Birth *</label>
                        <input wire:model.live="date_of_birth" type="date"
                               class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#075B38] focus:outline-none">
                    </div>
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-slate-700">Gender *</label>
                        <select wire:model.live="gender"
                                class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#075B38] focus:outline-none">
                            <option value="">Select Gender</option>
                            <option value="Male">Male</option>
                            <option value="Female">Female</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-slate-700">WhatsApp Number *</label>
                        <input wire:model.live.debounce.500ms="whatsapp_number" type="tel"
                               class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#075B38] focus:outline-none">
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-5 sm:grid-cols-4">
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-slate-700">Nationality *</label>
                        <select wire:model.live="country_id"
                                class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#075B38] focus:outline-none">
                            <option value="">Select Nationality</option>
                            @foreach ($countries as $country)
                                <option value="{{ $country->id }}">{{ $country->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    @if ($country_id === $nigeriaId)
                        <div>
                            <label class="mb-1.5 block text-xs font-semibold text-slate-700">NIN (11 Digits) *</label>
                            <input wire:model.live.debounce.500ms="nin" type="text" maxlength="11"
                                   class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#075B38] focus:outline-none">
                        </div>
                        <div>
                            <label class="mb-1.5 block text-xs font-semibold text-slate-700">State of Origin *</label>
                            <select wire:model.live="state_id"
                                    class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#075B38] focus:outline-none">
                                <option value="">Select State</option>
                                @foreach ($states as $state)
                                    <option value="{{ $state->id }}">{{ $state->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="mb-1.5 block text-xs font-semibold text-slate-700">LGA *</label>
                            <select wire:model.live="lga_id"
                                    @disabled($lgas->isEmpty()) class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#075B38] focus:outline-none disabled:bg-slate-50">
                                <option value="">Select LGA</option>
                                @foreach ($lgas as $lgaItem)
                                    <option value="{{ $lgaItem->id }}">{{ $lgaItem->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif
                </div>

                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-700">Residential Address *</label>
                    <textarea wire:model.live.debounce.500ms="residential_address" rows="2"
                              class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#075B38] focus:outline-none"></textarea>
                </div>

                <div class="grid grid-cols-1 gap-5 sm:grid-cols-3">
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-slate-700">Next of Kin Full Name *</label>
                        <input wire:model.live.debounce.500ms="next_of_kin_name" type="text"
                               class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#075B38] focus:outline-none">
                    </div>
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-slate-700">Next of Kin Phone *</label>
                        <input wire:model.live.debounce.500ms="next_of_kin_phone" type="tel"
                               class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#075B38] focus:outline-none">
                    </div>
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-slate-700">Relationship</label>
                        <input wire:model.live.debounce.500ms="next_of_kin_relationship" type="text"
                               placeholder="e.g., Parent, Spouse, Sibling"
                               class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#075B38] focus:outline-none">
                    </div>
                </div>

                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-700">Next of Kin Residential Address
                        *</label>
                    <textarea wire:model.live.debounce.500ms="next_of_kin_address" rows="2"
                              class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#075B38] focus:outline-none"></textarea>
                </div>

                <div
                    class="flex flex-col justify-between gap-3 border-t border-slate-100 pt-5 sm:flex-row sm:items-center">
                    @if (! $hasPaidApplicationFee)
                        <p class="text-xs text-slate-500">
                            <span class="font-bold text-amber-700">Step 1 Gate:</span>
                            Application fee payment is required after Bio-Data to unlock Programme Selection,
                            Qualifications &amp; Document Uploads.
                        </p>
                    @else
                        <span class="inline-flex items-center gap-1.5 text-xs font-bold text-emerald-700">
                            ✓ Application Fee Paid — All steps unlocked
                        </span>
                    @endif

                    <button type="button"
                            wire:click="proceedFromBioData"
                            wire:loading.attr="disabled"
                            class="shrink-0 rounded-xl bg-[#075B38] px-6 py-2.5 text-sm font-bold text-white shadow-sm hover:bg-[#06482E]">
                        @if ($hasPaidApplicationFee)
                            Next: Programme Choice →
                        @else
                            Save &amp; Pay Application Fee
                            @if ($applicationFee)
                                (₦{{ number_format($applicationFee->amount, 2) }})
                            @endif
                            →
                        @endif
                    </button>
                </div>
            </div>
        @endif

        {{-- TAB 2: PROGRAMME CHOICES (1 OF 2 PROGRAMMES) --}}
        @if ($activeTab === 2 && $hasPaidApplicationFee)
            <div class="space-y-6">
                <h2 class="text-lg font-bold text-slate-900">Programme Selection (1st &amp; 2nd Choice)</h2>

                <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-slate-700">1st Choice Programme *</label>
                        <select wire:model.live="first_choice_programme_id"
                                class="w-full rounded-xl border border-slate-200 px-3.5 py-3 text-sm focus:border-[#075B38] focus:outline-none">
                            <option value="">-- Select 1st Choice --</option>
                            @foreach ($programmes as $prog)
                                <option value="{{ $prog->id }}">{{ $prog->name }}
                                    ({{ $prog->department?->faculty?->code }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-slate-700">2nd Choice Programme
                            (Optional)</label>
                        <select wire:model.live="second_choice_programme_id"
                                class="w-full rounded-xl border border-slate-200 px-3.5 py-3 text-sm focus:border-[#075B38] focus:outline-none">
                            <option value="">-- Select 2nd Choice --</option>
                            @foreach ($programmes as $prog)
                                <option value="{{ $prog->id }}">{{ $prog->name }}
                                    ({{ $prog->department?->faculty?->code }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="flex justify-between pt-4">
                    <button type="button" wire:click="goToTab(1)"
                            class="rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                        ← Previous
                    </button>
                    <button type="button" wire:click="goToTab(3)"
                            class="rounded-xl bg-[#075B38] px-6 py-2.5 text-sm font-bold text-white hover:bg-[#06482E]">
                        Next: Qualifications →
                    </button>
                </div>
            </div>
        @endif

        {{-- TAB 3: O'LEVEL (1ST & OPTIONAL 2ND SITTING) & PRIOR QUALIFICATIONS --}}
        @if ($activeTab === 3 && $hasPaidApplicationFee)
            <div class="space-y-8">
                <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
                    <div>
                        <h2 class="text-lg font-bold text-slate-900">Academic Qualifications (O'Level / Degree)</h2>
                        <p class="mt-0.5 text-xs text-slate-500">Enter a minimum of 5 and up to 8 subjects per sitting.
                            You may add a 2nd sitting if combining results.</p>
                    </div>

                    <div class="w-full sm:w-56">
                        <label class="mb-1 block text-xs font-semibold text-slate-700">Entry Mode</label>
                        <select wire:model.live="entry_mode"
                                class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm focus:border-[#075B38] focus:outline-none">
                            <option value="UTME">UTME (100 Level)</option>
                            <option value="Direct Entry">Direct Entry (200 Level)</option>
                            <option value="Postgraduate">Postgraduate</option>
                        </select>
                    </div>
                </div>

                {{-- O'Level Sittings Loop (1st Sitting & Optional 2nd Sitting) --}}
                @foreach ($sittings as $sittingIndex => $sitting)
                    <div wire:key="sitting-{{ $sittingIndex }}"
                         class="rounded-2xl border border-slate-200 bg-slate-50/50 p-5 space-y-5">
                        <div class="flex items-center justify-between border-b border-slate-200 pb-3">
                            <h3 class="text-sm font-bold text-[#075B38]">
                                {{ $sittingIndex === 0 ? "1st O'Level Sitting (Primary)" : "2nd O'Level Sitting (Combined Result)" }}
                            </h3>

                            @if ($sittingIndex === 1)
                                <button type="button" wire:click="removeSecondSitting"
                                        class="text-xs font-semibold text-red-600 hover:underline">
                                    Remove 2nd Sitting
                                </button>
                            @endif
                        </div>

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                            <div>
                                <label class="mb-1 block text-xs font-semibold text-slate-700">Exam Body *</label>
                                <select wire:model.live="sittings.{{ $sittingIndex }}.exam_type"
                                        class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm focus:border-[#075B38] focus:outline-none">
                                    <option value="WAEC">WAEC</option>
                                    <option value="NECO">NECO</option>
                                    <option value="NABTEB">NABTEB</option>
                                    <option value="GCE">GCE</option>
                                </select>
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-semibold text-slate-700">Exam Year *</label>
                                <select wire:model.live="sittings.{{ $sittingIndex }}.exam_year"
                                        class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm focus:border-[#075B38] focus:outline-none">
                                    <option value="">Select Exam Year</option>
                                    @foreach (range(now()->year, now()->year - 20) as $year)
                                        <option value="{{ $year }}">{{ $year }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-semibold text-slate-700">Exam / Reg Number
                                    *</label>
                                <input wire:model.live.debounce.500ms="sittings.{{ $sittingIndex }}.exam_number"
                                       type="text" placeholder="e.g., 4250109012"
                                       class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm focus:border-[#075B38] focus:outline-none">
                            </div>
                        </div>

                        {{-- Subjects & Grades (Min 5, Max 8) --}}
                        <div class="space-y-2.5">
                            <div class="flex items-center justify-between">
                                <p class="text-xs font-bold uppercase tracking-wider text-slate-500">
                                    Subjects &amp; Grades ({{ count($sitting['subjects']) }} of 8)
                                </p>

                                @if (count($sitting['subjects']) < 8)
                                    <button type="button" wire:click="addSubjectRow({{ $sittingIndex }})"
                                            class="inline-flex items-center gap-1 rounded-lg bg-[#075B38]/10 px-3 py-1 text-xs font-bold text-[#075B38] hover:bg-[#075B38]/20">
                                        + Add Subject
                                    </button>
                                @endif
                            </div>

                            @foreach ($sitting['subjects'] as $rowIndex => $row)
                                @php
                                    $takenSubjects = $this->selectedSubjectsInOtherRows($sittingIndex, $rowIndex);
                                @endphp
                                <div wire:key="sitting-{{ $sittingIndex }}-row-{{ $rowIndex }}"
                                     class="flex items-center gap-3 sm:max-w-xl">
                                    <select
                                        wire:key="subj-select-{{ $sittingIndex }}-{{ $rowIndex }}-{{ $row['subject'] }}"
                                        wire:model.live="sittings.{{ $sittingIndex }}.subjects.{{ $rowIndex }}.subject"
                                        class="flex-1 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-sm focus:border-[#075B38] focus:outline-none">
                                        <option value="">Select Subject {{ $rowIndex + 1 }}</option>
                                        @foreach ($subjects as $subj)
                                            @php $isTaken = in_array($subj->name, $takenSubjects, true); @endphp
                                            <option value="{{ $subj->name }}" @disabled($isTaken)>
                                                {{ $subj->name }}{{ $isTaken ? ' (Selected)' : '' }}
                                            </option>
                                        @endforeach
                                    </select>

                                    <select
                                        wire:key="grade-select-{{ $sittingIndex }}-{{ $rowIndex }}-{{ $row['grade'] }}"
                                        wire:model.live="sittings.{{ $sittingIndex }}.subjects.{{ $rowIndex }}.grade"
                                        class="w-28 rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm focus:border-[#075B38] focus:outline-none">
                                        <option value="">Grade</option>
                                        @foreach (['A1', 'B2', 'B3', 'C4', 'C5', 'C6', 'D7', 'E8', 'F9', 'AR', 'ABS'] as $grade)
                                            <option value="{{ $grade }}">{{ $grade }}</option>
                                        @endforeach
                                    </select>

                                    @if (count($sitting['subjects']) > 5)
                                        <button type="button"
                                                wire:click="removeSubjectRow({{ $sittingIndex }}, {{ $rowIndex }})"
                                                title="Remove subject"
                                                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-400 hover:border-red-200 hover:text-red-600">
                                            ×
                                        </button>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endforeach

                {{-- Add 2nd Sitting Button --}}
                @if (count($sittings) < 2)
                    <div>
                        <button type="button" wire:click="addSecondSitting"
                                class="inline-flex items-center gap-2 rounded-xl border border-dashed border-[#075B38] bg-emerald-50/40 px-4 py-2.5 text-xs font-bold text-[#075B38] hover:bg-emerald-50">
                            + Add 2nd O'Level Sitting (Combine Results)
                        </button>
                    </div>
                @endif

                {{-- Direct Entry / Postgraduate Prior Institution --}}
                @if ($entry_mode !== 'UTME')
                    <div class="grid grid-cols-1 gap-5 border-t border-slate-200 pt-5 sm:grid-cols-2">
                        <div>
                            <label class="mb-1.5 block text-xs font-semibold text-slate-700">Previous Institution
                                Attended</label>
                            <input wire:model.live.debounce.500ms="prior_institution" type="text"
                                   class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#075B38] focus:outline-none">
                        </div>
                        <div>
                            <label class="mb-1.5 block text-xs font-semibold text-slate-700">Qualification &amp; Class
                                of Degree</label>
                            <input wire:model.live.debounce.500ms="prior_qualification" type="text"
                                   placeholder="e.g., ND Upper Credit / B.Sc. Second Class Upper"
                                   class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#075B38] focus:outline-none">
                        </div>
                    </div>
                @endif

                <div class="flex justify-between pt-4">
                    <button type="button" wire:click="goToTab(2)"
                            class="rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                        ← Previous
                    </button>
                    <button type="button" wire:click="goToTab(4)"
                            class="rounded-xl bg-[#075B38] px-6 py-2.5 text-sm font-bold text-white hover:bg-[#06482E]">
                        Next: Document Uploads →
                    </button>
                </div>
            </div>
        @endif

        {{-- TAB 4: DOCUMENT UPLOADS & FINAL SUBMISSION --}}
        @if ($activeTab === 4 && $hasPaidApplicationFee)
            <div class="space-y-6">
                <div>
                    <h2 class="text-lg font-bold text-slate-900">Upload Required Documents</h2>
                    <p class="mt-1 text-xs text-slate-500">Ensure scans are clear and readable (JPG, PNG, or PDF).
                        Blurry documents will be returned during verification.</p>
                </div>

                @php
                    $docSlots = [
                        ['model' => 'passport_file', 'type' => 'passport', 'label' => 'Passport Photograph *', 'hint' => 'JPG/PNG, max 1MB'],
                        ['model' => 'nin_file',      'type' => 'nin',      'label' => 'NIN Slip / National ID *', 'hint' => 'JPG/PNG/PDF, max 2MB'],
                        ['model' => 'olevel_file',   'type' => 'olevel',   'label' => "O'Level Result Certificate *", 'hint' => 'JPG/PNG/PDF, max 2MB'],
                        ['model' => 'degree_file',   'type' => 'degree',   'label' => 'Degree / Diploma Certificate (DE/PG)', 'hint' => 'JPG/PNG/PDF, max 3MB'],
                    ];
                @endphp

                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                    @foreach ($docSlots as $slot)
                        @php
                            $existing = $uploadedDocs->get($slot['type']);
                            $pendingFile = $this->{$slot['model']} ?? null;
                            $hasValidPending = $pendingFile && ! $errors->has($slot['model']);
                            $pendingIsImage = $hasValidPending && str_starts_with((string) $pendingFile->getMimeType(), 'image/');
                            $pendingIsPdf = $hasValidPending && $pendingFile->getMimeType() === 'application/pdf';
                        @endphp

                        <div wire:key="doc-slot-{{ $slot['type'] }}" class="rounded-xl border border-slate-200 p-4">
                            <div class="flex items-start justify-between">
                                <div>
                                    <p class="text-sm font-bold text-slate-800">{{ $slot['label'] }}</p>
                                    <p class="text-xs text-slate-400">{{ $slot['hint'] }}</p>
                                </div>
                                @if ($existing)
                                    @php
                                        $docStatus = $existing->status instanceof \BackedEnum
                                            ? strtolower($existing->status->value)
                                            : strtolower((string) $existing->status);

                                        $isRejected = $docStatus === 'rejected';
                                    @endphp

                                    <div class="flex flex-col items-end gap-1">
                                        <span @class([
                                            'rounded-full px-2.5 py-0.5 text-[11px] font-bold capitalize',
                                            'bg-red-50 text-red-700 border border-red-200' => $isRejected,
                                            'bg-emerald-50 text-emerald-700 border border-emerald-200' => ! $isRejected,
                                        ])>
                                            {{ str_replace('_', ' ', $docStatus) }}
                                        </span>

                                        @if ($isRejected && filled($existing->rejection_note))
                                            <p class="max-w-xs rounded-lg border border-red-200 bg-red-50/70 px-2.5 py-1 text-left text-[11px] font-medium text-red-700">
                                                <strong
                                                    class="font-bold">Reason:</strong> {{ $existing->rejection_note }}
                                            </p>
                                        @endif
                                    </div>
                                @endif
                            </div>

                            {{-- Currently Saved Document --}}
                            @if ($existing && ! $hasValidPending)
                                <div
                                    class="mt-3 flex items-center justify-between gap-2 rounded-lg bg-slate-50 px-3 py-2">
                                    <p class="truncate text-xs text-slate-600" title="{{ $existing->original_name }}">
                                        {{ $existing->original_name }}
                                    </p>

                                    <a href="{{ route('documents.preview', $existing) }}"
                                       target="_blank"
                                       rel="noopener noreferrer"
                                       class="shrink-0 text-xs font-bold text-[#075B38] hover:underline">
                                        View File ↗
                                    </a>
                                </div>
                            @endif

                            {{-- Pre-Upload Live Preview Box --}}
                            @if ($hasValidPending)
                                <div class="mt-3 space-y-3 rounded-xl border border-amber-200 bg-amber-50/40 p-3">
                                    <div class="flex items-center justify-between gap-2">
                                        <div class="min-w-0">
                                            <p class="text-[11px] font-bold uppercase tracking-wider text-amber-800">
                                                Preview (Not Yet Saved)
                                            </p>
                                            <p class="truncate text-xs font-medium text-slate-700">
                                                {{ $pendingFile->getClientOriginalName() }}
                                                ({{ number_format($pendingFile->getSize() / 1024, 1) }} KB)
                                            </p>
                                        </div>

                                        @if ($pendingIsPdf)
                                            <a href="{{ $pendingFile->temporaryUrl() }}"
                                               target="_blank"
                                               rel="noopener noreferrer"
                                               class="shrink-0 rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-xs font-bold text-[#075B38] hover:bg-slate-50">
                                                Open PDF ↗
                                            </a>
                                        @endif
                                    </div>

                                    @if ($pendingIsImage)
                                        <div
                                            class="overflow-hidden rounded-lg border border-slate-200 bg-white p-2 text-center">
                                            <img src="{{ $pendingFile->temporaryUrl() }}"
                                                 alt="Document Preview"
                                                 class="mx-auto max-h-44 rounded object-contain">
                                        </div>
                                    @elseif ($pendingIsPdf)
                                        <div class="overflow-hidden rounded-lg border border-slate-200 bg-white">
                                            <iframe src="{{ $pendingFile->temporaryUrl() }}#toolbar=0"
                                                    class="h-44 w-full"
                                                    title="PDF Preview"></iframe>
                                        </div>
                                    @endif

                                    <div class="flex items-center justify-end gap-2">
                                        <button type="button"
                                                wire:click="cancelPendingDocument('{{ $slot['type'] }}')"
                                                wire:loading.attr="disabled"
                                                class="rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-600 hover:bg-slate-50">
                                            Cancel
                                        </button>

                                        <button type="button"
                                                wire:click="saveDocument('{{ $slot['type'] }}')"
                                                wire:loading.attr="disabled"
                                                wire:target="saveDocument('{{ $slot['type'] }}')"
                                                class="rounded-lg bg-[#075B38] px-3.5 py-1.5 text-xs font-bold text-white shadow-xs hover:bg-[#06482E]">
                                            <span wire:loading.remove wire:target="saveDocument('{{ $slot['type'] }}')">
                                                Confirm &amp; Upload
                                            </span>
                                            <span wire:loading wire:target="saveDocument('{{ $slot['type'] }}')">
                                                Saving...
                                            </span>
                                        </button>
                                    </div>
                                </div>
                            @endif

                            {{-- File Picker --}}
                            <input wire:model="{{ $slot['model'] }}" type="file"
                                   accept="{{ $slot['type'] === 'passport' ? 'image/jpeg,image/png' : 'image/jpeg,image/png,application/pdf' }}"
                                   class="mt-3 block w-full text-xs text-slate-500 file:mr-3 file:rounded-lg file:border-0 file:bg-[#075B38]/10 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-[#075B38] hover:file:bg-[#075B38]/20">

                            <div wire:loading wire:target="{{ $slot['model'] }}"
                                 class="mt-1.5 text-xs font-medium text-[#075B38]">
                                Preparing preview...
                            </div>

                            @error($slot['model'])
                            <span class="mt-1 block text-xs text-red-600">{{ $message }}</span>
                            @enderror
                        </div>
                    @endforeach
                </div>

                <div
                    class="flex flex-col justify-between gap-4 border-t border-slate-200 pt-6 sm:flex-row sm:items-center">
                    <button type="button" wire:click="goToTab(3)"
                            class="rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                        ← Previous
                    </button>

                    <button type="button" wire:click="submitApplication" wire:loading.attr="disabled"
                            class="rounded-xl bg-[#075B38] px-6 py-3 text-sm font-bold text-white shadow-md transition hover:bg-[#06482E]">
                        {{ $application->status === \App\Enums\ApplicationStatus::REJECTED
                            ? 'Resubmit Application for Verification →'
                            : 'Submit Application for Verification →' }}
                    </button>
                </div>
            </div>
        @endif
    </div>
</div>
