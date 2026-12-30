@php
    $currentUser = auth()->user();
    $isSuperAdmin = $currentUser->role === \App\Enums\UserRole::SUPER_ADMIN;
    $isUnclaimed = $application->assigned_adviser_id === null;
    $isOwner = $application->assigned_adviser_id === $currentUser->id;
    $canAct = $isUnclaimed || $isOwner;
@endphp

<div class="space-y-6">
    {{-- Top Header Card --}}
    <div
        class="flex flex-col justify-between gap-4 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:flex-row sm:items-center">
        <div>
            <a href="{{ route('staff.applications.index') }}" wire:navigate
               class="text-xs font-semibold text-[#075B38] hover:underline">
                ← Back to Queue
            </a>
            <h1 class="mt-1 text-2xl font-bold text-slate-900">
                {{ $application->first_name }} {{ $application->middle_name }} {{ $application->last_name }}
            </h1>
            <p class="mt-0.5 font-mono text-xs font-bold text-[#075B38]">
                {{ $application->application_number }} • {{ $application->session->name }}
                @if ($application->cohort)
                    • {{ $application->cohort->name }} ({{ $application->cohort->code }})
                @endif
            </p>
        </div>

        <span
            class="inline-flex items-center rounded-full bg-emerald-50 px-4 py-1.5 text-xs font-bold text-[#075B38] ring-1 ring-inset ring-emerald-600/20">
            Current Status: {{ $application->status->label() }}
        </span>
    </div>

    {{-- File Ownership & Lock Banner --}}
    @if ($isUnclaimed)
        <div
            class="flex flex-col justify-between gap-3 rounded-2xl border border-amber-200 bg-amber-50/90 p-4 text-xs text-amber-950 sm:flex-row sm:items-center">
            <div>
                <p class="font-extrabold">Unclaimed Pool File</p>
                <p class="mt-0.5 text-amber-800">
                    This application is currently open in the pool. Claim it now to lock it to your desk before
                    reviewing, or it will lock to you automatically upon your first action.
                </p>
            </div>
            <button type="button" wire:click="claimFile"
                    class="shrink-0 rounded-xl bg-[#075B38] px-4 py-2.5 font-bold text-white shadow-sm hover:bg-[#06482E]">
                Claim &amp; Lock to My Desk
            </button>
        </div>
    @elseif ($isOwner)
        <div
            class="flex flex-wrap items-center justify-between gap-2 rounded-2xl border border-emerald-200 bg-emerald-50/80 px-5 py-3 text-xs text-emerald-950">
            <div class="flex items-center gap-2">
                <span class="inline-block h-2 w-2 rounded-full bg-[#075B38]"></span>
                <span class="font-extrabold text-[#075B38]">Locked to Your Desk</span>
                @if ($application->assigned_at)
                    <span class="text-emerald-800">• Claimed {{ $application->assigned_at->diffForHumans() }}</span>
                @endif
            </div>
            <span class="font-semibold text-emerald-800">Only you can modify or advance this file.</span>
        </div>
    @else
        <div
            class="flex flex-wrap items-center justify-between gap-2 rounded-2xl border border-red-200 bg-red-50 px-5 py-3 text-xs text-red-900">
            <div>
                <span
                    class="font-extrabold">Locked to {{ $application->assignedAdviser?->name ?? 'Another Officer' }}</span>
                @if ($application->assigned_at)
                    <span class="text-red-700">• Since {{ $application->assigned_at->diffForHumans() }}</span>
                @endif
            </div>
            @if ($isSuperAdmin)
                <span class="font-bold text-red-800">Use the Reassignment panel on the right to assign this file to yourself or another officer.</span>
            @endif
        </div>
    @endif

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        {{-- Left 2 Columns: Bio-data, Programme Choices, O'Level & Documents --}}
        <div class="space-y-6 lg:col-span-2">
            {{-- Bio-data Summary --}}
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-sm font-bold uppercase tracking-wider text-slate-500">Candidate Profile &amp;
                    Origin</h2>
                <div class="mt-4 grid grid-cols-2 gap-4 text-sm sm:grid-cols-3">
                    <div>
                        <span class="block text-xs text-slate-400">Gender / DOB</span>
                        <strong>{{ $application->gender ?: '—' }}
                            ({{ $application->date_of_birth?->format('d M Y') ?? '—' }})</strong>
                    </div>
                    <div>
                        <span class="block text-xs text-slate-400">WhatsApp</span>
                        <strong>{{ $application->whatsapp_number ?: '—' }}</strong>
                    </div>
                    <div>
                        <span class="block text-xs text-slate-400">NIN</span>
                        <strong class="font-mono">{{ $application->nin ?? 'N/A' }}</strong>
                    </div>
                    <div>
                        <span class="block text-xs text-slate-400">Nationality</span>
                        <strong>{{ $application->country?->name ?? 'N/A' }}</strong>
                    </div>
                    <div>
                        <span class="block text-xs text-slate-400">State / LGA</span>
                        <strong>{{ $application->state?->name ?? '—' }}
                            / {{ $application->lgaRecord?->name ?? '—' }}</strong>
                    </div>
                    <div>
                        <span class="block text-xs text-slate-400">Entry Mode</span>
                        <strong>{{ $application->entry_mode }}</strong>
                    </div>
                    <div class="col-span-2 sm:col-span-3">
                        <span class="block text-xs text-slate-400">Residential Address</span>
                        <strong>{{ $application->residential_address ?: '—' }}</strong>
                    </div>
                    <div class="col-span-2 sm:col-span-3 border-t border-slate-100 pt-3">
                        <span class="block text-xs text-slate-400">Next of Kin</span>
                        <strong>{{ $application->next_of_kin_name ?: '—' }}
                            ({{ $application->next_of_kin_relationship ?: '—' }})
                            — {{ $application->next_of_kin_phone ?: '—' }}</strong>
                        <p class="text-xs text-slate-500">{{ $application->next_of_kin_address }}</p>
                    </div>
                </div>
            </div>

            {{-- Programme Choices --}}
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-sm font-bold uppercase tracking-wider text-slate-500">Programme Choices</h2>
                <div class="mt-4 grid grid-cols-1 gap-4 text-sm sm:grid-cols-2">
                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                        <span class="block text-xs font-semibold text-slate-400">1st Choice Programme</span>
                        <strong
                            class="mt-1 block text-slate-900">{{ $application->firstChoiceProgramme?->name ?? 'Not yet selected' }}</strong>
                        @if ($application->firstChoiceProgramme)
                            <span
                                class="text-xs text-slate-500">{{ $application->firstChoiceProgramme->department?->faculty?->name }}</span>
                        @endif
                    </div>

                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                        <span class="block text-xs font-semibold text-slate-400">2nd Choice Programme</span>
                        <strong
                            class="mt-1 block text-slate-900">{{ $application->secondChoiceProgramme?->name ?? 'None selected' }}</strong>
                        @if ($application->secondChoiceProgramme)
                            <span
                                class="text-xs text-slate-500">{{ $application->secondChoiceProgramme->department?->faculty?->name }}</span>
                        @endif
                    </div>
                </div>
            </div>

            {{-- O'Level Sittings & Prior Qualifications --}}
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm space-y-4">
                <h2 class="text-sm font-bold uppercase tracking-wider text-slate-500">Academic Qualifications</h2>
                @forelse (($application->qualifications_data['sittings'] ?? []) as $idx => $sitting)
                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                        <p class="text-xs font-bold text-[#075B38]">
                            Sitting {{ $idx + 1 }}: {{ $sitting['exam_type'] ?? '' }} ({{ $sitting['exam_year'] ?? '' }}
                            ) — Exam No: <span class="font-mono">{{ $sitting['exam_number'] ?? '' }}</span>
                        </p>
                        <div class="mt-3 grid grid-cols-2 gap-2 sm:grid-cols-3">
                            @foreach (($sitting['subjects'] ?? []) as $row)
                                @if (! empty($row['subject']))
                                    <div class="flex justify-between rounded-lg bg-white px-3 py-1.5 text-xs">
                                        <span>{{ $row['subject'] }}</span>
                                        <strong class="text-[#075B38]">{{ $row['grade'] }}</strong>
                                    </div>
                                @endif
                            @endforeach
                        </div>
                    </div>
                @empty
                    <p class="text-xs text-slate-400">No O'Level results entered yet.</p>
                @endforelse

                @if (! empty($application->qualifications_data['prior_institution']) || ! empty($application->qualifications_data['prior_qualification']))
                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 text-xs">
                        <p class="font-bold text-slate-700">Prior Higher Education Qualification</p>
                        <p class="mt-1 text-slate-600">
                            <strong>Institution:</strong> {{ $application->qualifications_data['prior_institution'] ?? '—' }}
                            •
                            <strong>Qualification:</strong> {{ $application->qualifications_data['prior_qualification'] ?? '—' }}
                        </p>
                    </div>
                @endif
            </div>

            {{-- Uploaded Credentials Verification --}}
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm space-y-4"
                 x-data="{ previewUrl: null, previewTitle: '' }">
                <h2 class="text-sm font-bold uppercase tracking-wider text-slate-500">Uploaded Credentials</h2>

                <div class="space-y-3">
                    @forelse ($application->documents as $doc)
                        @php
                            $docStatus = $doc->status instanceof \BackedEnum ? $doc->status->value : (string) $doc->status;
                            $isVerified = $docStatus === 'verified';
                            $previewUrl = route('documents.preview', $doc);

                            $ext = strtolower(pathinfo($doc->original_name ?? '', PATHINFO_EXTENSION));
                            $isImage = str_starts_with((string) ($doc->mime_type ?? ''), 'image/')
                                || in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif']);
                        @endphp

                        <div wire:key="doc-row-{{ $doc->id }}"
                             class="flex flex-col justify-between gap-4 rounded-xl border border-slate-200 p-4 sm:flex-row sm:items-center">
                            <div class="flex items-start gap-3.5 min-w-0">
                                {{-- Inline Thumbnail or PDF Badge --}}
                                @if ($isImage)
                                    <button type="button"
                                            @click="previewUrl = '{{ $previewUrl }}'; previewTitle = @js(strtoupper($doc->document_type->value) . ' — ' . $doc->original_name)"
                                            class="group relative h-16 w-16 shrink-0 overflow-hidden rounded-lg border border-slate-200 bg-slate-100 focus:outline-none focus:ring-2 focus:ring-[#075B38]">
                                        <img src="{{ $previewUrl }}"
                                             alt="{{ $doc->original_name }}"
                                             loading="lazy"
                                             class="h-full w-full object-cover transition group-hover:scale-105">
                                        <span
                                            class="absolute inset-0 flex items-center justify-center bg-slate-900/0 text-[10px] font-bold text-white opacity-0 transition group-hover:bg-slate-900/40 group-hover:opacity-100">
                                Zoom
                            </span>
                                    </button>
                                @else
                                    <a href="{{ $previewUrl }}" target="_blank" rel="noopener noreferrer"
                                       class="flex h-16 w-16 shrink-0 flex-col items-center justify-center rounded-lg border border-red-200 bg-red-50 text-red-700 hover:bg-red-100">
                                        <span class="text-xs font-extrabold uppercase">{{ $ext ?: 'PDF' }}</span>
                                        <span class="text-[9px] font-semibold">Open ↗</span>
                                    </a>
                                @endif

                                <div class="min-w-0">
                                    <p class="text-sm font-bold uppercase text-slate-900">{{ $doc->document_type->value }}</p>
                                    <p class="truncate text-xs text-slate-500"
                                       title="{{ $doc->original_name }}">{{ $doc->original_name }}</p>
                                    <span
                                        class="mt-1 inline-block rounded-full px-2.5 py-0.5 text-[10px] font-bold uppercase {{ $isVerified ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-slate-100 text-slate-700' }}">
                            Status: {{ $docStatus }}
                        </span>
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center gap-2 shrink-0">
                                @if ($isImage)
                                    <button type="button"
                                            @click="previewUrl = '{{ $previewUrl }}'; previewTitle = @js(strtoupper($doc->document_type->value) . ' — ' . $doc->original_name)"
                                            class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-bold text-slate-700 hover:bg-slate-50">
                                        View Larger
                                    </button>
                                @endif

                                <a href="{{ $previewUrl }}" target="_blank" rel="noopener noreferrer"
                                   class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-bold text-slate-700 hover:bg-slate-50">
                                    Open Tab ↗
                                </a>

                                @if ($canAct && ! $isVerified)
                                    <button type="button" wire:click="markDocument({{ $doc->id }}, 'verified')"
                                            class="rounded-lg bg-emerald-50 px-3 py-1.5 text-xs font-bold text-emerald-700 hover:bg-emerald-100">
                                        Approve
                                    </button>

                                    <input wire:model="docRejectionNotes.{{ $doc->id }}" type="text"
                                           placeholder="Rejection note..."
                                           class="w-36 rounded-lg border border-slate-200 px-2.5 py-1 text-xs">
                                    <button type="button" wire:click="markDocument({{ $doc->id }}, 'rejected')"
                                            class="rounded-lg bg-red-50 px-3 py-1.5 text-xs font-bold text-red-700 hover:bg-red-100">
                                        Reject
                                    </button>
                                @endif
                            </div>
                        </div>
                    @empty
                        <p class="text-xs text-slate-400">No documents uploaded yet.</p>
                    @endforelse
                </div>

                {{-- Lightbox Modal for Images --}}
                <div x-show="previewUrl"
                     x-cloak
                     @keydown.escape.window="previewUrl = null"
                     @click.self="previewUrl = null"
                     class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/75 p-4">
                    <div
                        class="relative flex max-h-[90vh] w-full max-w-4xl flex-col overflow-hidden rounded-2xl bg-white shadow-2xl">
                        <div class="flex items-center justify-between border-b border-slate-200 px-5 py-3">
                            <p class="truncate text-xs font-bold text-slate-700" x-text="previewTitle"></p>
                            <div class="flex items-center gap-2 shrink-0">
                                <a :href="previewUrl" target="_blank" rel="noopener noreferrer"
                                   class="rounded-lg border border-slate-200 px-2.5 py-1 text-[11px] font-bold text-[#075B38] hover:bg-emerald-50">
                                    Open Original ↗
                                </a>
                                <button type="button" @click="previewUrl = null"
                                        class="rounded-lg bg-slate-100 px-2.5 py-1 text-xs font-bold text-slate-700 hover:bg-slate-200">
                                    ✕
                                </button>
                            </div>
                        </div>
                        <div class="flex flex-1 items-center justify-center overflow-auto bg-slate-950/5 p-4">
                            <img :src="previewUrl" :alt="previewTitle"
                                 class="max-h-[75vh] w-auto rounded-lg object-contain shadow-sm">
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Right Column: Reassignment (Super Admin), Payments, Review Actions & Assignment Log --}}
        <div class="space-y-6">
            {{-- Super Admin Reassignment Card --}}
            @if ($isSuperAdmin)
                <div class="rounded-2xl border-2 border-slate-900 bg-white p-6 shadow-sm space-y-3">
                    <div class="flex items-center justify-between">
                        <h3 class="text-xs font-extrabold uppercase tracking-wider text-slate-900">
                            Super Admin Assignment Control
                        </h3>
                        <span class="rounded bg-slate-900 px-2 py-0.5 text-[10px] font-bold text-white">ADMIN</span>
                    </div>
                    <p class="text-xs text-slate-500">
                        Currently assigned to:
                        <strong
                            class="text-slate-900">{{ $application->assignedAdviser?->name ?? 'Unassigned (Open Pool)' }}</strong>
                    </p>

                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">Assign / Reassign To</label>
                        <select wire:model="reassignAdviserId"
                                class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs focus:border-slate-900 focus:outline-none">
                            <option value="">-- Select Officer --</option>
                            @foreach ($reviewers as $rev)
                                <option value="{{ $rev->id }}">
                                    {{ $rev->name }}{{ $rev->id === $currentUser->id ? ' (You)' : '' }}
                                    — {{ $rev->role->label() }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">Reassignment Note
                            (Optional)</label>
                        <input wire:model="reassignReason" type="text"
                               placeholder="e.g., Balancing workload / Escalated review"
                               class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs focus:border-slate-900 focus:outline-none">
                    </div>

                    <button type="button" wire:click="reassignFile"
                            class="w-full rounded-xl bg-slate-900 px-4 py-2.5 text-xs font-bold text-white hover:bg-slate-800">
                        Assign / Transfer Ownership
                    </button>
                </div>
            @endif

            {{-- Confirmed Payments --}}
            @php
                $paidTransactions = $application->payments->where('status', \App\Enums\PaymentStatus::SUCCESS);
            @endphp
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500">Confirmed Payments</h3>
                <div class="mt-3 space-y-2">
                    @forelse ($paidTransactions as $pay)
                        <div class="flex items-center justify-between rounded-xl bg-slate-50 p-3 text-xs">
                            <div>
                                <p class="font-bold text-slate-900">{{ $pay->payment_type->label() }}</p>
                                <p class="font-mono text-[11px] text-slate-500">{{ $pay->receipt_number }}</p>
                                <p class="mt-0.5 text-[11px] font-semibold text-[#075B38]">
                                    ₦{{ number_format($pay->amount, 2) }}</p>
                            </div>
                            <div class="text-right">
                                <span
                                    class="inline-block rounded-full bg-emerald-100 px-2.5 py-0.5 text-[10px] font-bold uppercase text-emerald-800">
                                    Paid
                                </span>
                                <a href="{{ route('payments.receipt', $pay) }}" target="_blank"
                                   class="mt-1 block text-[11px] font-semibold text-[#075B38] hover:underline">
                                    Receipt ↗
                                </a>
                            </div>
                        </div>
                    @empty
                        <p class="text-xs text-slate-400">No confirmed payments yet.</p>
                    @endforelse
                </div>
            </div>

            @if ($application->status === \App\Enums\ApplicationStatus::DRAFT)
                <div class="rounded-2xl border border-amber-200 bg-amber-50 p-5 text-xs text-amber-900 space-y-1.5">
                    <p class="font-bold">Stage 1: Application In Progress (Draft)</p>
                    <p>This candidate is still completing their application form or awaiting Application Fee payment.
                        Verification and Offer actions will unlock automatically once submitted.</p>
                </div>
            @endif

            @if ($canAct)
                @if ($application->status === \App\Enums\ApplicationStatus::SUBMITTED)
                    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm space-y-4">
                        <h3 class="text-sm font-bold text-slate-900">Step 3: Credential Verification</h3>
                        <button type="button" wire:click="verifyCredentials"
                                class="w-full rounded-xl bg-[#075B38] px-4 py-2.5 text-xs font-bold text-white hover:bg-[#06482E]">
                            ✓ Verify All Credentials
                        </button>

                        <div class="border-t border-slate-100 pt-4 space-y-2">
                            <label class="block text-xs font-semibold text-slate-700">Return Application to
                                Candidate</label>
                            <textarea wire:model="rejectionReason" rows="2"
                                      placeholder="e.g., O'Level scan is blurry; please re-upload."
                                      class="w-full rounded-xl border border-slate-200 p-2.5 text-xs"></textarea>
                            <button type="button" wire:click="returnForCorrection"
                                    class="w-full rounded-xl border border-red-200 bg-red-50 px-4 py-2 text-xs font-bold text-red-700 hover:bg-red-100">
                                Return for Correction
                            </button>
                        </div>
                    </div>
                @endif

                {{-- Step 4: Issue Provisional Admission Offer --}}
                @if (in_array($application->status, [\App\Enums\ApplicationStatus::SUBMITTED, \App\Enums\ApplicationStatus::VERIFIED], true))
                    <div class="rounded-2xl border-2 border-[#075B38] bg-white p-6 shadow-sm space-y-4">
                        <h3 class="text-sm font-bold text-[#075B38]">Step 4: Issue Admission Offer</h3>

                        <div>
                            <label for="approvedProgrammeId" class="mb-1 block text-xs font-semibold text-slate-700">
                                Approved Programme
                            </label>
                            <select id="approvedProgrammeId" wire:model="approvedProgrammeId"
                                    class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs focus:border-[#075B38] focus:outline-none">
                                <option value="">-- Select Programme --</option>
                                @foreach ($programmes as $prog)
                                    <option value="{{ $prog->id }}">
                                        {{ $prog->name }}
                                        {{ $prog->id === $application->first_choice_programme_id ? '(1st Choice)' : ($prog->id === $application->second_choice_programme_id ? '(2nd Choice)' : '') }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="approvedLevel" class="mb-1 block text-xs font-semibold text-slate-700">
                                Entry Level
                            </label>
                            <select id="approvedLevel" wire:model="approvedLevel"
                                    class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs focus:border-[#075B38] focus:outline-none">
                                <option value="">-- Select Entry Level --</option>
                                @foreach ($levels as $level)
                                    <option value="{{ $level->code ?? $level->value ?? $level->id }}">
                                        {{ $level->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="approvedCohortId" class="mb-1 block text-xs font-semibold text-slate-700">
                                Admission Cohort
                            </label>
                            <select id="approvedCohortId" wire:model="approvedCohortId"
                                    class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs focus:border-[#075B38] focus:outline-none">
                                <option value="">-- Confirm Cohort --</option>
                                @foreach ($cohorts as $cohort)
                                    <option value="{{ $cohort->id }}">
                                        {{ $cohort->name }} {{ $cohort->is_active || $cohort->is_current ? '(Active)' : '' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <button type="button" wire:click="issueOffer" wire:loading.attr="disabled"
                                class="w-full rounded-xl bg-[#075B38] px-4 py-3 text-xs font-bold text-white shadow-sm transition hover:bg-[#06482E] disabled:opacity-60">
                            <span wire:loading.remove
                                  wire:target="issueOffer">Issue Provisional Admission Offer →</span>
                            <span wire:loading wire:target="issueOffer">Issuing Offer...</span>
                        </button>
                    </div>
                @endif

                {{-- Stage 5: Clearance & Video KYC Review --}}
                @if (in_array($application->status, [\App\Enums\ApplicationStatus::ACCEPTED, \App\Enums\ApplicationStatus::CLEARED, \App\Enums\ApplicationStatus::ENROLLED], true) && $application->clearance)
                    <div class="rounded-2xl border-2 border-[#075B38] bg-white p-6 shadow-sm space-y-4">
                        <h3 class="text-sm font-bold text-[#075B38]">Stage 5: Clearance &amp; Video KYC</h3>

                        <div class="space-y-2 rounded-xl bg-slate-50 p-3.5 text-xs">
                            <div class="flex justify-between">
                                <span class="text-slate-500">Guarantor Form:</span>
                                <strong
                                    class="{{ $application->clearance->guarantor_signed ? 'text-emerald-700' : 'text-amber-600' }}">
                                    {{ $application->clearance->guarantor_signed ? 'Signed' : 'Pending' }}
                                </strong>
                            </div>
                            @if ($application->clearance->guarantor_signed)
                                <p class="text-[11px] text-slate-600">
                                    {{ $application->clearance->guarantor_name }}
                                    ({{ $application->clearance->guarantor_phone }})
                                </p>
                            @endif

                            <div class="flex justify-between border-t border-slate-200 pt-2">
                                <span class="text-slate-500">Code of Conduct Attestation:</span>
                                <strong
                                    class="{{ $application->clearance->attestation_signed ? 'text-emerald-700' : 'text-amber-600' }}">
                                    {{ $application->clearance->attestation_signed ? 'Signed' : 'Pending' }}
                                </strong>
                            </div>

                            <div class="flex justify-between border-t border-slate-200 pt-2">
                                <span class="text-slate-500">Video KYC:</span>
                                <strong
                                    class="{{ $application->clearance->video_kyc_completed ? 'text-emerald-700' : 'text-amber-600' }}">
                                    {{ $application->clearance->video_kyc_completed ? 'Verified' : 'Pending' }}
                                </strong>
                            </div>
                        </div>

                        @if ($application->status === \App\Enums\ApplicationStatus::ACCEPTED)
                            <div>
                                <label class="mb-1 block text-xs font-semibold text-slate-700">Video KYC / Clearance
                                    Notes</label>
                                <textarea wire:model="kycNotes" rows="2"
                                          placeholder="e.g., Sighted original WAEC certificate and NIN on video call."
                                          class="w-full rounded-xl border border-slate-200 p-2.5 text-xs"></textarea>
                            </div>

                            @if (! $application->clearance->video_kyc_completed)
                                <button type="button" wire:click="confirmVideoKyc"
                                        class="w-full rounded-xl border border-[#075B38] bg-emerald-50 px-4 py-2.5 text-xs font-bold text-[#075B38] hover:bg-emerald-100">
                                    ✓ Verify Video KYC
                                </button>
                            @endif

                            <button type="button" wire:click="approveClearance"
                                    class="w-full rounded-xl bg-[#075B38] px-4 py-3 text-xs font-bold text-white shadow-sm hover:bg-[#06482E]">
                                Approve Final Clearance →
                            </button>
                        @endif
                    </div>
                @endif
            @endif

            {{-- Assignment Audit History --}}
            @if ($application->assignmentLogs->isNotEmpty())
                <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm space-y-3">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500">Assignment Audit Trail</h3>
                    <div class="space-y-2.5 text-xs">
                        @foreach ($application->assignmentLogs as $log)
                            <div class="rounded-xl bg-slate-50 p-3 space-y-0.5">
                                @if ($log->action === 'claimed')
                                    <p class="font-bold text-slate-800">
                                        Claimed by {{ $log->toAdviser?->name ?? 'Officer' }}
                                    </p>
                                @else
                                    <p class="font-bold text-slate-800">
                                        Reassigned: {{ $log->fromAdviser?->name ?? 'Unassigned' }}
                                        → {{ $log->toAdviser?->name ?? 'Officer' }}
                                    </p>
                                    <p class="text-[11px] text-slate-500">
                                        By {{ $log->assignedBy?->name ?? 'Super Admin' }}
                                    </p>
                                @endif
                                @if ($log->reason)
                                    <p class="text-[11px] italic text-slate-600">"{{ $log->reason }}"</p>
                                @endif
                                <p class="text-[10px] text-slate-400">{{ $log->created_at?->format('d M Y, h:i A') }}</p>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>
