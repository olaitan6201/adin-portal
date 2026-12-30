<div class="space-y-6">
    <div>
        <h1 class="text-xl font-extrabold text-slate-900">Applicant &amp; Student Directory</h1>
        <p class="text-xs text-slate-500">Search applicants or matriculated students, inspect full records,
            suspend/activate accounts, or reset passwords.</p>
    </div>

    {{-- Search & Filter Bar --}}
    <div class="flex flex-wrap items-center gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm text-xs">
        <input wire:model.live.debounce.300ms="search" type="text"
               placeholder="Search by Name, Email, Application No, or Matric No..."
               class="min-w-[220px] flex-1 rounded-xl border border-slate-200 px-4 py-2.5 focus:border-[#075B38] focus:outline-none">

        <select wire:model.live="roleFilter" class="rounded-xl border border-slate-200 px-4 py-2.5 font-bold">
            <option value="">All Roles (Applicants &amp; Students)</option>
            <option value="applicant">Applicants Only</option>
            <option value="student">Matriculated Students Only</option>
        </select>

        <select wire:model.live="cohortFilter" class="rounded-xl border border-slate-200 px-4 py-2.5 font-bold">
            <option value="">All Cohorts</option>
            @foreach ($filterCohorts as $c)
                <option value="{{ $c->id }}">
                    {{ $c->session?->name }} • {{ $c->name }} ({{ $c->code }})
                </option>
            @endforeach
        </select>
    </div>

    {{-- Directory Table --}}
    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
            <thead class="bg-slate-50 font-bold uppercase text-slate-600">
            <tr>
                <th class="px-3 py-3">Full Name</th>
                <th class="px-3 py-3">Email</th>
                <th class="px-3 py-3">Matric / App No</th>
                <th class="px-3 py-3">Session</th>
                <th class="px-3 py-3">Role</th>
                <th class="px-3 py-3 text-right">Actions</th>
            </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
            @forelse ($users as $u)
                @php
                    $primaryApp = $u->applications->sortByDesc('id')->first();
                    $sessionName = $u->studentRecord?->entrySession?->name ?? $primaryApp?->session?->name;
                    $cohortName = $u->studentRecord?->cohort?->name ?? $primaryApp?->cohort?->name;
                @endphp
                <tr class="hover:bg-slate-50">
                    <td class="px-3 py-3 font-bold text-slate-900">{{ $u->name }}</td>
                    <td class="px-3 py-3 text-slate-600">{{ $u->email }}</td>
                    <td class="px-3 py-3 font-mono">
                        {{ $u->studentRecord?->matric_number ?? $primaryApp?->application_number ?? '—' }}
                    </td>
                    <td class="px-3 py-3 text-slate-600">
                        @if ($sessionName || $cohortName)
                            <div class="flex flex-col items-start gap-1">
                                <span
                                    class="font-semibold text-slate-800 whitespace-nowrap">{{ $sessionName ?? '—' }}</span>
                                @if ($cohortName)
                                    <span
                                        class="inline-block whitespace-nowrap rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-bold text-slate-700">
                    {{ $cohortName }}
                </span>
                                @endif
                            </div>
                        @else
                            <span class="text-slate-400">—</span>
                        @endif
                    </td>
                    <td class="px-3 py-3">
                        <span
                            class="rounded-full px-2.5 py-0.5 text-[10px] font-bold uppercase {{ $u->role === \App\Enums\UserRole::STUDENT ? 'bg-emerald-100 text-[#075B38]' : 'bg-blue-100 text-blue-800' }}">
                            {{ $u->role?->label() }}
                        </span>
                        @if (! $u->is_active)
                            <span class="ml-1 rounded-full bg-red-100 px-2 py-0.5 text-[10px] font-bold text-red-700">Suspended</span>
                        @endif
                    </td>
                    <td class="px-3 py-3 text-right space-x-2">
                        <button type="button" wire:click="inspectUser({{ $u->id }})"
                                class="font-bold text-[#075B38] hover:underline">
                            View Details
                        </button>
                        <button type="button" wire:click="openResetModal({{ $u->id }})"
                                class="font-bold text-amber-700 hover:underline">
                            Reset Password
                        </button>
                        <button type="button" wire:click="toggleStatus({{ $u->id }})"
                                class="font-bold text-slate-600 hover:underline">
                            {{ $u->is_active ? 'Suspend' : 'Activate' }}
                        </button>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="px-4 py-8 text-center text-slate-400">No matching users found.</td>
                </tr>
            @endforelse
            </tbody>
        </table>
        <div class="mt-4">{{ $users->links() }}</div>
    </div>

    {{-- Comprehensive Student / Applicant Inspection Modal --}}
    @if ($selectedUser)
        @php
            $latestApp = $selectedUser->applications->sortByDesc('id')->first();
            $record = $selectedUser->studentRecord;

            $passportDoc = $latestApp?->documents?->firstWhere('document_type', \App\Enums\DocumentType::PASSPORT);

            $rawPath = $record?->passport_path ?? $latestApp?->passport_path;
            $cleanPath = $rawPath
                ? preg_replace('#^(public/|storage/)#', '', ltrim($rawPath, '/'))
                : null;

            $passportUrl = (isset($newPassport) && $newPassport)
                ? $newPassport->temporaryUrl()
                : ($passportDoc
                    ? route('documents.preview', $passportDoc->id)
                    : ($cleanPath ? asset('storage/' . $cleanPath) : null));

            // Only Successful Payments
            $successfulPayments = ($latestApp?->payments ?? collect())
                ->filter(fn ($p) => $p->status === \App\Enums\PaymentStatus::SUCCESS);

            // Registered Courses
            $registrations = $record?->courseRegistrations ?? collect();
        @endphp

        <div wire:key="inspect-modal-{{ $selectedUser->id }}"
             wire:click.self="closeInspectModal"
             @keydown.escape.window="$wire.closeInspectModal()"
             class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-slate-900/60 p-4 sm:p-6">
            <div
                class="relative my-auto max-h-[90vh] w-full max-w-4xl overflow-y-auto rounded-2xl bg-white p-6 shadow-2xl space-y-6 text-xs">

                {{-- Modal Header with Passport Photograph --}}
                <div class="flex items-start justify-between gap-4 border-b border-slate-200 pb-4">
                    <div class="flex items-center gap-4">
                        <div
                            class="h-20 w-20 shrink-0 overflow-hidden rounded-2xl border-2 border-[#075B38]/30 bg-slate-100 flex items-center justify-center">
                            @if ($passportUrl)
                                <img src="{{ $passportUrl }}" alt="{{ $selectedUser->name }} Passport"
                                     class="h-full w-full object-cover">
                            @else
                                <span class="text-lg font-extrabold text-slate-400">
                                    {{ strtoupper(substr($selectedUser->name, 0, 2)) }}
                                </span>
                            @endif
                        </div>
                        <div class="space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="text-lg font-extrabold text-slate-900">{{ $selectedUser->name }}</h3>
                                <span
                                    class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-[10px] font-bold uppercase text-[#075B38]">
                                    {{ $selectedUser->role?->label() }}
                                </span>
                                @if ($record?->cohort || $latestApp?->cohort)
                                    <span
                                        class="rounded-full bg-slate-100 px-2.5 py-0.5 text-[10px] font-bold text-slate-700">
                                        {{ ($record?->cohort ?? $latestApp?->cohort)->name }}
                                    </span>
                                @endif
                                @if (! $selectedUser->is_active)
                                    <span
                                        class="rounded-full bg-red-100 px-2.5 py-0.5 text-[10px] font-bold uppercase text-red-700">Suspended</span>
                                @endif
                            </div>
                            <p class="text-slate-600">{{ $selectedUser->email }}</p>
                            <p class="font-mono text-[11px] font-bold text-[#075B38]">
                                @if ($record)
                                    Matric No: {{ $record->matric_number }} •
                                @endif
                                @if ($latestApp)
                                    App No: {{ $latestApp->application_number }}
                                @endif
                            </p>
                        </div>
                    </div>

                    <button type="button"
                            wire:click="closeInspectModal"
                            aria-label="Close modal"
                            class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-slate-200 text-slate-500 hover:bg-slate-100 hover:text-slate-800">
                        ✕
                    </button>
                </div>

                {{-- 1. Academic & Tuition Standing --}}
                @if ($record)
                    <div class="rounded-xl border border-emerald-200 bg-emerald-50/60 p-4 space-y-3">
                        <p class="font-extrabold uppercase tracking-wider text-[#075B38]">Academic &amp; Tuition
                            Standing</p>
                        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                            <div>
                                <span class="block text-slate-400">Faculty</span>
                                <strong>{{ $record->programme?->department?->faculty?->name ?? '—' }}</strong>
                            </div>
                            <div>
                                <span class="block text-slate-400">Department</span>
                                <strong>{{ $record->programme?->department?->name ?? '—' }}</strong>
                            </div>
                            <div>
                                <span class="block text-slate-400">Programme</span>
                                <strong>{{ $record->programme?->name ?? '—' }}</strong>
                            </div>
                            <div>
                                <span class="block text-slate-400">Current Level</span>
                                <strong>{{ $record->current_level }} Level</strong>
                            </div>
                            <div>
                                <span class="block text-slate-400">Entry Session &amp; Cohort</span>
                                <strong>
                                    {{ $record->entrySession?->name ?? '—' }}
                                    @if ($record->cohort)
                                        • {{ $record->cohort->name }} ({{ $record->cohort->code }})
                                    @endif
                                </strong>
                            </div>
                            <div>
                                <span class="block text-slate-400">Registered Courses</span>
                                <strong>{{ $registrations->count() }}
                                    ({{ $registrations->sum(fn ($r) => $r->course?->credit_units ?? 0) }}
                                    Units)</strong>
                            </div>
                            <div>
                                <span class="block text-slate-400">Tuition Billed</span>
                                <strong>₦{{ number_format((float) $record->total_tuition_billed, 2) }}</strong>
                            </div>
                            <div>
                                <span class="block text-slate-400">Tuition Paid</span>
                                <strong
                                    class="text-emerald-700">₦{{ number_format((float) $record->total_tuition_paid, 2) }}</strong>
                            </div>
                            <div>
                                <span class="block text-slate-400">Outstanding Balance</span>
                                <strong
                                    class="{{ ((float) $record->total_tuition_billed - (float) $record->total_tuition_paid) > 0 ? 'text-red-600' : 'text-emerald-700' }}">
                                    ₦{{ number_format(max(0, (float) $record->total_tuition_billed - (float) $record->total_tuition_paid), 2) }}
                                </strong>
                            </div>
                        </div>
                    </div>
                @endif

                {{-- 2. Complete Biodata & Admissions Profile --}}
                @if ($latestApp)
                    <div class="rounded-xl border border-slate-200 p-4 space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-2.5">
                            <div>
                                <p class="font-extrabold uppercase tracking-wider text-slate-700">Complete Biodata &amp;
                                    Admissions Record</p>
                                <p class="text-[11px] text-slate-400">System identifiers (Matric &amp; Application No),
                                    application status, payments, and registered courses are locked.</p>
                            </div>
                            <button type="button"
                                    wire:click="toggleEditBiodata"
                                    class="rounded-xl px-3.5 py-1.5 font-bold transition {{ $isEditingBiodata ? 'border border-slate-200 bg-slate-100 text-slate-700 hover:bg-slate-200' : 'bg-[#075B38] text-white hover:bg-[#06482E]' }}">
                                {{ $isEditingBiodata ? 'Cancel Editing' : 'Edit Biodata' }}
                            </button>
                        </div>

                        @if ($isEditingBiodata)
                            <form wire:submit="saveBiodata" class="space-y-4">
                                {{-- Locked Read-Only System Identifiers --}}
                                <div
                                    class="grid grid-cols-1 gap-3 rounded-xl bg-slate-50 p-3 sm:grid-cols-3 border border-slate-200/80">
                                    <div>
                                        <label class="block text-[11px] font-bold text-slate-500">Matric Number
                                            (Locked)</label>
                                        <input type="text" value="{{ $record?->matric_number ?? 'Not Matriculated' }}"
                                               disabled
                                               class="mt-1 w-full cursor-not-allowed rounded-lg border border-slate-200 bg-slate-100 px-3 py-2 font-mono font-bold text-slate-500">
                                    </div>
                                    <div>
                                        <label class="block text-[11px] font-bold text-slate-500">Application Number
                                            (Locked)</label>
                                        <input type="text" value="{{ $latestApp->application_number }}" disabled
                                               class="mt-1 w-full cursor-not-allowed rounded-lg border border-slate-200 bg-slate-100 px-3 py-2 font-mono font-bold text-slate-500">
                                    </div>
                                    <div>
                                        <label class="block text-[11px] font-bold text-slate-500">Application Status
                                            (Locked)</label>
                                        <input type="text" value="{{ strtoupper($latestApp->status->value) }}" disabled
                                               class="mt-1 w-full cursor-not-allowed rounded-lg border border-slate-200 bg-slate-100 px-3 py-2 font-bold text-slate-500">
                                    </div>
                                </div>

                                {{-- Passport Photograph Replacement --}}
                                <div
                                    class="flex flex-wrap items-center gap-4 rounded-xl border border-dashed border-[#075B38]/40 bg-emerald-50/40 p-3.5">
                                    <div
                                        class="h-16 w-16 shrink-0 overflow-hidden rounded-xl border border-slate-200 bg-white flex items-center justify-center">
                                        @if ($passportUrl)
                                            <img src="{{ $passportUrl }}" alt="Passport Preview"
                                                 class="h-full w-full object-cover">
                                        @else
                                            <span class="text-xs font-extrabold text-slate-400">NO PHOTO</span>
                                        @endif
                                    </div>
                                    <div class="flex-1 min-w-[200px]">
                                        <label class="block font-bold text-slate-700">Replace Passport Photograph (JPG,
                                            PNG • Max 1MB)</label>
                                        <input wire:model="newPassport" type="file"
                                               accept="image/png,image/jpeg,image/webp"
                                               class="mt-1.5 block w-full text-xs text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-[#075B38] file:px-3 file:py-1.5 file:font-bold file:text-white hover:file:bg-[#06482E]">
                                        <div wire:loading wire:target="newPassport"
                                             class="mt-1 text-[11px] font-semibold text-[#075B38]">
                                            Uploading preview...
                                        </div>
                                        @error('newPassport') <span
                                            class="mt-1 block text-red-600">{{ $message }}</span> @enderror
                                    </div>
                                </div>

                                {{-- Cohort Assignment --}}
                                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                    <div>
                                        <label class="block font-bold text-slate-700">Admission Cohort</label>
                                        <select wire:model="biodataForm.cohort_id"
                                                class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 focus:border-[#075B38] focus:outline-none">
                                            <option value="">-- Select Cohort --</option>
                                            @foreach ($cohorts as $cohort)
                                                <option value="{{ $cohort->id }}">
                                                    {{ $cohort->session?->name }} • {{ $cohort->name }}
                                                    ({{ $cohort->code }})
                                                </option>
                                            @endforeach
                                        </select>
                                        @error('biodataForm.cohort_id') <span
                                            class="text-red-600">{{ $message }}</span> @enderror
                                    </div>
                                </div>

                                {{-- Personal Names & Identity --}}
                                <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                                    <div>
                                        <label class="block font-bold text-slate-700">First Name *</label>
                                        <input wire:model="biodataForm.first_name" type="text"
                                               class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 focus:border-[#075B38] focus:outline-none">
                                        @error('biodataForm.first_name') <span
                                            class="text-red-600">{{ $message }}</span> @enderror
                                    </div>

                                    <div>
                                        <label class="block font-bold text-slate-700">Middle Name</label>
                                        <input wire:model="biodataForm.middle_name" type="text"
                                               class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 focus:border-[#075B38] focus:outline-none">
                                        @error('biodataForm.middle_name') <span
                                            class="text-red-600">{{ $message }}</span> @enderror
                                    </div>

                                    <div>
                                        <label class="block font-bold text-slate-700">Last Name (Surname) *</label>
                                        <input wire:model="biodataForm.last_name" type="text"
                                               class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 focus:border-[#075B38] focus:outline-none">
                                        @error('biodataForm.last_name') <span
                                            class="text-red-600">{{ $message }}</span> @enderror
                                    </div>

                                    <div>
                                        <label class="block font-bold text-slate-700">Email Address *</label>
                                        <input wire:model="biodataForm.email" type="email"
                                               class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 focus:border-[#075B38] focus:outline-none">
                                        @error('biodataForm.email') <span
                                            class="text-red-600">{{ $message }}</span> @enderror
                                    </div>

                                    <div>
                                        <label class="block font-bold text-slate-700">WhatsApp / Phone Number</label>
                                        <input wire:model="biodataForm.whatsapp_number" type="text"
                                               class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 focus:border-[#075B38] focus:outline-none">
                                        @error('biodataForm.whatsapp_number') <span
                                            class="text-red-600">{{ $message }}</span> @enderror
                                    </div>

                                    <div>
                                        <label class="block font-bold text-slate-700">Gender</label>
                                        <select wire:model="biodataForm.gender"
                                                class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 focus:border-[#075B38] focus:outline-none">
                                            <option value="">Select Gender</option>
                                            <option value="Male">Male</option>
                                            <option value="Female">Female</option>
                                        </select>
                                        @error('biodataForm.gender') <span
                                            class="text-red-600">{{ $message }}</span> @enderror
                                    </div>

                                    <div>
                                        <label class="block font-bold text-slate-700">Date of Birth</label>
                                        <input wire:model="biodataForm.date_of_birth" type="date"
                                               class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 focus:border-[#075B38] focus:outline-none">
                                        @error('biodataForm.date_of_birth') <span
                                            class="text-red-600">{{ $message }}</span> @enderror
                                    </div>

                                    <div>
                                        <label class="block font-bold text-slate-700">NIN</label>
                                        <input wire:model="biodataForm.nin" type="text"
                                               class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 font-mono focus:border-[#075B38] focus:outline-none">
                                        @error('biodataForm.nin') <span
                                            class="text-red-600">{{ $message }}</span> @enderror
                                    </div>

                                    <div>
                                        <label class="block font-bold text-slate-700">Entry Mode</label>
                                        <select wire:model="biodataForm.entry_mode"
                                                class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 focus:border-[#075B38] focus:outline-none">
                                            <option value="">Select Entry Mode</option>
                                            <option value="UTME">UTME</option>
                                            <option value="DE">Direct Entry (DE)</option>
                                            <option value="TRANSFER">Transfer</option>
                                        </select>
                                        @error('biodataForm.entry_mode') <span
                                            class="text-red-600">{{ $message }}</span> @enderror
                                    </div>
                                </div>

                                {{-- Origin & Residential Address --}}
                                <div class="grid grid-cols-1 gap-3 sm:grid-cols-4">
                                    <div>
                                        <label class="block font-bold text-slate-700">Country</label>
                                        <select wire:model="biodataForm.country_id"
                                                class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 focus:border-[#075B38] focus:outline-none">
                                            <option value="">Select Country</option>
                                            @foreach ($countries as $country)
                                                <option value="{{ $country->id }}">{{ $country->name }}</option>
                                            @endforeach
                                        </select>
                                        @error('biodataForm.country_id') <span
                                            class="text-red-600">{{ $message }}</span> @enderror
                                    </div>

                                    <div>
                                        <label class="block font-bold text-slate-700">Nationality</label>
                                        <input wire:model="biodataForm.nationality" type="text"
                                               class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 focus:border-[#075B38] focus:outline-none">
                                        @error('biodataForm.nationality') <span
                                            class="text-red-600">{{ $message }}</span> @enderror
                                    </div>

                                    <div>
                                        <label class="block font-bold text-slate-700">State of Origin</label>
                                        <select wire:model.live="biodataForm.state_id"
                                                class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 focus:border-[#075B38] focus:outline-none">
                                            <option value="">Select State</option>
                                            @foreach ($states as $state)
                                                <option value="{{ $state->id }}">{{ $state->name }}</option>
                                            @endforeach
                                        </select>
                                        @error('biodataForm.state_id') <span
                                            class="text-red-600">{{ $message }}</span> @enderror
                                    </div>

                                    <div>
                                        <label class="block font-bold text-slate-700">LGA</label>
                                        <select wire:model="biodataForm.lga_id"
                                                class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 focus:border-[#075B38] focus:outline-none">
                                            <option value="">Select LGA</option>
                                            @foreach ($lgas as $lga)
                                                <option value="{{ $lga->id }}">{{ $lga->name }}</option>
                                            @endforeach
                                        </select>
                                        @error('biodataForm.lga_id') <span
                                            class="text-red-600">{{ $message }}</span> @enderror
                                    </div>

                                    <div class="sm:col-span-4">
                                        <label class="block font-bold text-slate-700">Residential Address</label>
                                        <input wire:model="biodataForm.residential_address" type="text"
                                               class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 focus:border-[#075B38] focus:outline-none">
                                        @error('biodataForm.residential_address') <span
                                            class="text-red-600">{{ $message }}</span> @enderror
                                    </div>
                                </div>

                                {{-- Programme Choices --}}
                                <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                                    <div>
                                        <label class="block font-bold text-slate-700">1st Choice Programme</label>
                                        <select wire:model="biodataForm.first_choice_programme_id"
                                                class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 focus:border-[#075B38] focus:outline-none">
                                            <option value="">Select Programme</option>
                                            @foreach ($programmes as $prog)
                                                <option value="{{ $prog->id }}">{{ $prog->name }}</option>
                                            @endforeach
                                        </select>
                                        @error('biodataForm.first_choice_programme_id') <span
                                            class="text-red-600">{{ $message }}</span> @enderror
                                    </div>

                                    <div>
                                        <label class="block font-bold text-slate-700">2nd Choice Programme</label>
                                        <select wire:model="biodataForm.second_choice_programme_id"
                                                class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 focus:border-[#075B38] focus:outline-none">
                                            <option value="">Select Programme</option>
                                            @foreach ($programmes as $prog)
                                                <option value="{{ $prog->id }}">{{ $prog->name }}</option>
                                            @endforeach
                                        </select>
                                        @error('biodataForm.second_choice_programme_id') <span
                                            class="text-red-600">{{ $message }}</span> @enderror
                                    </div>

                                    <div>
                                        <label class="block font-bold text-slate-700">Approved Programme</label>
                                        <select wire:model="biodataForm.approved_programme_id"
                                                class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 focus:border-[#075B38] focus:outline-none">
                                            <option value="">Pending Approval</option>
                                            @foreach ($programmes as $prog)
                                                <option value="{{ $prog->id }}">{{ $prog->name }}</option>
                                            @endforeach
                                        </select>
                                        @error('biodataForm.approved_programme_id') <span
                                            class="text-red-600">{{ $message }}</span> @enderror
                                    </div>
                                </div>

                                {{-- Next of Kin --}}
                                <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                                    <div>
                                        <label class="block font-bold text-slate-700">Next of Kin Name</label>
                                        <input wire:model="biodataForm.next_of_kin_name" type="text"
                                               class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 focus:border-[#075B38] focus:outline-none">
                                        @error('biodataForm.next_of_kin_name') <span
                                            class="text-red-600">{{ $message }}</span> @enderror
                                    </div>

                                    <div>
                                        <label class="block font-bold text-slate-700">Next of Kin Phone</label>
                                        <input wire:model="biodataForm.next_of_kin_phone" type="text"
                                               class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 focus:border-[#075B38] focus:outline-none">
                                        @error('biodataForm.next_of_kin_phone') <span
                                            class="text-red-600">{{ $message }}</span> @enderror
                                    </div>

                                    <div>
                                        <label class="block font-bold text-slate-700">Next of Kin Relationship</label>
                                        <input wire:model="biodataForm.next_of_kin_relationship" type="text"
                                               class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 focus:border-[#075B38] focus:outline-none">
                                        @error('biodataForm.next_of_kin_relationship') <span
                                            class="text-red-600">{{ $message }}</span> @enderror
                                    </div>

                                    <div class="sm:col-span-3">
                                        <label class="block font-bold text-slate-700">Next of Kin Address</label>
                                        <input wire:model="biodataForm.next_of_kin_address" type="text"
                                               class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 focus:border-[#075B38] focus:outline-none">
                                        @error('biodataForm.next_of_kin_address') <span
                                            class="text-red-600">{{ $message }}</span> @enderror
                                    </div>
                                </div>

                                <div class="flex justify-end gap-2 pt-2">
                                    <button type="button" wire:click="toggleEditBiodata"
                                            class="rounded-xl border border-slate-200 px-4 py-2 font-bold text-slate-600 hover:bg-slate-50">
                                        Cancel
                                    </button>
                                    <button type="submit"
                                            class="rounded-xl bg-[#075B38] px-5 py-2 font-bold text-white hover:bg-[#06482E]">
                                        Save Biodata Changes
                                    </button>
                                </div>
                            </form>
                        @else
                            <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                                <div>
                                    <span class="block text-slate-400">First / Middle / Last Name</span>
                                    <strong>{{ trim(implode(' ', array_filter([$latestApp->first_name, $latestApp->middle_name, $latestApp->last_name]))) ?: $selectedUser->name }}</strong>
                                </div>
                                <div>
                                    <span class="block text-slate-400">Gender</span>
                                    <strong class="capitalize">{{ $latestApp->gender ?? '—' }}</strong>
                                </div>
                                <div>
                                    <span class="block text-slate-400">Date of Birth</span>
                                    <strong>{{ $latestApp->date_of_birth ? \Illuminate\Support\Carbon::parse($latestApp->date_of_birth)->format('d M Y') : '—' }}</strong>
                                </div>
                                <div>
                                    <span class="block text-slate-400">WhatsApp / Phone</span>
                                    <strong>{{ $latestApp->whatsapp_number ?? '—' }}</strong>
                                </div>
                                <div>
                                    <span class="block text-slate-400">NIN</span>
                                    <strong class="font-mono">{{ $latestApp->nin ?? '—' }}</strong>
                                </div>
                                <div>
                                    <span class="block text-slate-400">Session &amp; Cohort</span>
                                    <strong>
                                        {{ $latestApp->session?->name ?? '—' }}
                                        @if ($latestApp->cohort)
                                            • {{ $latestApp->cohort->name }} ({{ $latestApp->cohort->code }})
                                        @endif
                                    </strong>
                                </div>
                                <div>
                                    <span class="block text-slate-400">Application Status</span>
                                    <strong class="uppercase text-[#075B38]">{{ $latestApp->status->value }}</strong>
                                </div>
                                <div>
                                    <span class="block text-slate-400">Country / Nationality</span>
                                    <strong>{{ $latestApp->country?->name ?? 'Nigeria' }}
                                        ({{ $latestApp->nationality ?? 'Nigerian' }})</strong>
                                </div>
                                <div>
                                    <span class="block text-slate-400">State of Origin</span>
                                    <strong>{{ $latestApp->state?->name ?? '—' }}</strong>
                                </div>
                                <div>
                                    <span class="block text-slate-400">LGA</span>
                                    <strong>{{ $latestApp->lga?->name ?? '—' }}</strong>
                                </div>
                                <div class="sm:col-span-2">
                                    <span class="block text-slate-400">Residential Address</span>
                                    <strong>{{ $latestApp->residential_address ?? '—' }}</strong>
                                </div>
                                <div>
                                    <span class="block text-slate-400">Entry Mode</span>
                                    <strong>{{ $latestApp->entry_mode ?? '—' }}</strong>
                                </div>
                                <div>
                                    <span class="block text-slate-400">1st Choice Programme</span>
                                    <strong>{{ $latestApp->firstChoiceProgramme?->name ?? '—' }}</strong>
                                </div>
                                <div>
                                    <span class="block text-slate-400">2nd Choice Programme</span>
                                    <strong>{{ $latestApp->secondChoiceProgramme?->name ?? '—' }}</strong>
                                </div>
                                <div class="sm:col-span-3">
                                    <span class="block text-slate-400">Approved Programme</span>
                                    <strong
                                        class="text-[#075B38]">{{ $latestApp->approvedProgramme?->name ?? 'Pending' }}</strong>
                                </div>
                                <div>
                                    <span class="block text-slate-400">Next of Kin Name</span>
                                    <strong>{{ $latestApp->next_of_kin_name ?? '—' }}</strong>
                                </div>
                                <div>
                                    <span class="block text-slate-400">Next of Kin Phone</span>
                                    <strong>{{ $latestApp->next_of_kin_phone ?? '—' }}</strong>
                                </div>
                                <div>
                                    <span class="block text-slate-400">Relationship</span>
                                    <strong>{{ $latestApp->next_of_kin_relationship ?? '—' }}</strong>
                                </div>
                                <div class="sm:col-span-3">
                                    <span class="block text-slate-400">Next of Kin Address</span>
                                    <strong>{{ $latestApp->next_of_kin_address ?? '—' }}</strong>
                                </div>
                            </div>
                        @endif
                    </div>
                @endif

                {{-- 3. Successful Payments Only --}}
                <div class="space-y-2">
                    <div class="flex items-center justify-between">
                        <p class="font-extrabold uppercase tracking-wider text-slate-700">Successful Payments
                            ({{ $successfulPayments->count() }})</p>
                        <span class="font-bold text-[#075B38]">
                            Total Verified: ₦{{ number_format((float) $successfulPayments->sum('amount'), 2) }}
                        </span>
                    </div>

                    @if ($successfulPayments->isNotEmpty())
                        <div class="overflow-x-auto rounded-xl border border-slate-200">
                            <table class="min-w-full divide-y divide-slate-200 text-left">
                                <thead class="bg-slate-50 font-bold text-slate-600">
                                <tr>
                                    <th class="px-3 py-2">Fee Type</th>
                                    <th class="px-3 py-2">Receipt / Ref</th>
                                    <th class="px-3 py-2">Channel</th>
                                    <th class="px-3 py-2">Date Paid</th>
                                    <th class="px-3 py-2 text-right">Amount</th>
                                </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                @foreach ($successfulPayments as $pay)
                                    <tr>
                                        <td class="px-3 py-2 font-semibold text-slate-900">{{ $pay->payment_type->label() }}</td>
                                        <td class="px-3 py-2 font-mono text-[11px]">{{ $pay->receipt_number ?? $pay->reference }}</td>
                                        <td class="px-3 py-2 uppercase text-slate-500">{{ $pay->channel ?? 'Online' }}</td>
                                        <td class="px-3 py-2 text-slate-500">{{ ($pay->paid_at ?? $pay->updated_at)?->format('d M Y, h:i A') }}</td>
                                        <td class="px-3 py-2 text-right font-bold text-emerald-700">
                                            ₦{{ number_format((float) $pay->amount, 2) }}</td>
                                    </tr>
                                @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <p class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-slate-500">No successful
                            payments recorded yet.</p>
                    @endif
                </div>

                {{-- 4. Registered Courses --}}
                @if ($record)
                    <div class="space-y-2">
                        <div class="flex items-center justify-between">
                            <p class="font-extrabold uppercase tracking-wider text-slate-700">Registered Courses
                                ({{ $registrations->count() }})</p>
                            <span class="font-bold text-slate-600">
                                Total Units: {{ $registrations->sum(fn ($r) => $r->course?->credit_units ?? 0) }}
                            </span>
                        </div>

                        @if ($registrations->isNotEmpty())
                            <div class="overflow-x-auto rounded-xl border border-slate-200">
                                <table class="min-w-full divide-y divide-slate-200 text-left">
                                    <thead class="bg-slate-50 font-bold text-slate-600">
                                    <tr>
                                        <th class="px-3 py-2">Course Code</th>
                                        <th class="px-3 py-2">Course Title</th>
                                        <th class="px-3 py-2 text-center">Units</th>
                                        <th class="px-3 py-2">Session / Sem</th>
                                        <th class="px-3 py-2">Status</th>
                                    </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100">
                                    @foreach ($registrations as $reg)
                                        <tr>
                                            <td class="px-3 py-2 font-mono font-bold text-[#075B38]">{{ $reg->course?->code ?? '—' }}</td>
                                            <td class="px-3 py-2 font-semibold text-slate-900">{{ $reg->course?->title ?? '—' }}</td>
                                            <td class="px-3 py-2 text-center font-bold">{{ $reg->course?->credit_units ?? 0 }}</td>
                                            <td class="px-3 py-2 text-slate-600">
                                                {{ $reg->academicSession?->name ?? '—' }}
                                                - {{ $reg->semester ?? $reg->course?->semester ?? '—' }}
                                            </td>
                                            <td class="px-3 py-2">
                                                <span
                                                    class="rounded-full bg-emerald-100 px-2 py-0.5 text-[10px] font-bold uppercase text-[#075B38]">
                                                    {{ $reg->status ?? 'Registered' }}
                                                </span>
                                            </td>
                                        </tr>
                                    @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <p class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-slate-500">No
                                courses registered for this student yet.</p>
                        @endif
                    </div>
                @endif

                <div class="flex justify-end border-t border-slate-200 pt-3">
                    <button type="button"
                            wire:click="closeInspectModal"
                            class="rounded-xl border border-slate-200 px-5 py-2 font-bold text-slate-700 hover:bg-slate-50">
                        Close
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- Password Reset Modal --}}
    @if ($resetUserId)
        <div wire:key="reset-modal-{{ $resetUserId }}"
             wire:click.self="closeResetModal"
             @keydown.escape.window="$wire.closeResetModal()"
             class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4">
            <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl text-xs">
                <h3 class="text-base font-extrabold text-slate-900">Reset Account Password</h3>
                <p class="mt-1 text-slate-500">Enter a new temporary password (minimum 8 characters) for this user.</p>

                <form wire:submit="submitPasswordReset" class="mt-4 space-y-4">
                    <div>
                        <label class="mb-1 block font-bold text-slate-700">New Password</label>
                        <input wire:model="newPassword" type="text" placeholder="e.g., AdinStudent2026"
                               class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 focus:border-[#075B38] focus:outline-none">
                        @error('newPassword') <span class="text-red-600">{{ $message }}</span> @enderror
                    </div>
                    <div class="flex justify-end gap-2">
                        <button type="button" wire:click="closeResetModal"
                                class="rounded-xl border border-slate-200 px-4 py-2 font-bold text-slate-600">Cancel
                        </button>
                        <button type="submit"
                                class="rounded-xl bg-[#075B38] px-5 py-2 font-bold text-white hover:bg-[#06482E]">Update
                            Password
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
