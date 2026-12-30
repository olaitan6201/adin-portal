<div class="space-y-6">
    <div>
        <h1 class="text-xl font-extrabold text-slate-900">Academic Sessions &amp; Cohorts Configuration</h1>
        <p class="text-xs text-slate-500">
            Create or update academic sessions, manage intake cohorts (e.g., Cohort 1, Cohort 2), and control which
            cohorts are open for applicants.
        </p>
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        {{-- Left Column: Session Form + Cohort Form --}}
        <div class="space-y-6">
            {{-- Create / Edit Session Form --}}
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-sm font-bold text-slate-900">
                    {{ $editingId ? 'Edit Academic Session' : 'Add New Session' }}
                </h2>

                <form wire:submit="save" class="mt-4 space-y-4 text-xs">
                    <div>
                        <label class="mb-1 block font-bold text-slate-700">Session Name</label>
                        <input wire:model="name" type="text" placeholder="e.g., 2026/2027"
                               class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 focus:border-[#075B38] focus:outline-none">
                        @error('name') <span class="text-red-600">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="mb-1 block font-bold text-slate-700">Matric Short Year (2 digits)</label>
                        <input wire:model="short_year" type="text" placeholder="e.g., 26"
                               class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 focus:border-[#075B38] focus:outline-none">
                        @error('short_year') <span class="text-red-600">{{ $message }}</span> @enderror
                    </div>

                    <label class="flex items-center gap-2 font-semibold text-slate-700">
                        <input wire:model="is_active" type="checkbox" class="rounded border-slate-300 text-[#075B38]">
                        <span>Set as Current Active Session</span>
                    </label>

                    <label class="flex items-center gap-2 font-semibold text-slate-700">
                        <input wire:model="admissions_open" type="checkbox"
                               class="rounded border-slate-300 text-[#075B38]">
                        <span>Admissions Portal Open</span>
                    </label>

                    <div class="flex items-center gap-2 pt-2">
                        <button type="submit"
                                class="rounded-xl bg-[#075B38] px-5 py-2.5 font-bold text-white hover:bg-[#06482E]">
                            {{ $editingId ? 'Update Session' : 'Create Session' }}
                        </button>
                        @if ($editingId)
                            <button type="button" wire:click="resetSessionForm"
                                    class="rounded-xl border border-slate-200 px-4 py-2.5 font-bold text-slate-600 hover:bg-slate-50">
                                Cancel
                            </button>
                        @endif
                    </div>
                </form>
            </div>

            {{-- Create / Edit Cohort Form --}}
            {{-- Create / Edit Cohort Form --}}
            <div id="cohort-form-card"
                 x-data="{ highlighted: false }"
                 x-on:focus-cohort-form.window="
         $el.scrollIntoView({ behavior: 'smooth', block: 'center' });
         highlighted = true;
         setTimeout(() => highlighted = false, 1500);
     "
                 :class="highlighted ? 'ring-2 ring-[#075B38] border-[#075B38]' : 'border-slate-200'"
                 class="rounded-2xl border bg-white p-6 shadow-sm transition-all duration-300">
                <h2 class="text-sm font-bold text-slate-900">
                    {{ $editingCohortId ? 'Edit Cohort' : 'Add Intake Cohort' }}
                </h2>
                <p class="mt-0.5 text-[11px] text-slate-500">
                    Multiple cohorts in a session can remain open simultaneously.
                </p>

                <form wire:submit="saveCohort" class="mt-4 space-y-4 text-xs">
                    <div>
                        <label class="mb-1 block font-bold text-slate-700">Academic Session *</label>
                        <select wire:model="cohort_session_id"
                                class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 focus:border-[#075B38] focus:outline-none">
                            <option value="">-- Select Session --</option>
                            @foreach ($sessions as $sess)
                                <option value="{{ $sess->id }}">
                                    {{ $sess->name }}{{ $sess->is_current ? ' (Current)' : '' }}
                                </option>
                            @endforeach
                        </select>
                        @error('cohort_session_id') <span class="text-red-600">{{ $message }}</span> @enderror
                    </div>

                    <div class="grid grid-cols-3 gap-3">
                        <div class="col-span-2">
                            <label class="mb-1 block font-bold text-slate-700">Cohort Name *</label>
                            <input wire:model="cohort_name" type="text" placeholder="e.g., Cohort 1"
                                   class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 focus:border-[#075B38] focus:outline-none">
                            @error('cohort_name') <span class="text-red-600">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label class="mb-1 block font-bold text-slate-700">Code *</label>
                            <input wire:model="cohort_code" type="text" placeholder="e.g., C1"
                                   class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 uppercase focus:border-[#075B38] focus:outline-none">
                            @error('cohort_code') <span class="text-red-600">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="mb-1 block font-bold text-slate-700">Applications Open</label>
                            <input wire:model="cohort_application_opens_at" type="date"
                                   class="w-full rounded-xl border border-slate-200 px-3 py-2 focus:border-[#075B38] focus:outline-none">
                            @error('cohort_application_opens_at') <span
                                class="text-red-600">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label class="mb-1 block font-bold text-slate-700">Applications Close</label>
                            <input wire:model="cohort_application_closes_at" type="date"
                                   class="w-full rounded-xl border border-slate-200 px-3 py-2 focus:border-[#075B38] focus:outline-none">
                            @error('cohort_application_closes_at') <span
                                class="text-red-600">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="mb-1 block font-bold text-slate-700">Cohort Starts</label>
                            <input wire:model="cohort_starts_at" type="date"
                                   class="w-full rounded-xl border border-slate-200 px-3 py-2 focus:border-[#075B38] focus:outline-none">
                            @error('cohort_starts_at') <span class="text-red-600">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label class="mb-1 block font-bold text-slate-700">Cohort Ends</label>
                            <input wire:model="cohort_ends_at" type="date"
                                   class="w-full rounded-xl border border-slate-200 px-3 py-2 focus:border-[#075B38] focus:outline-none">
                            @error('cohort_ends_at') <span class="text-red-600">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <label class="flex items-center gap-2 font-semibold text-slate-700">
                        <input wire:model="cohort_is_active" type="checkbox"
                               class="rounded border-slate-300 text-[#075B38]">
                        <span>Open for Applicant Selection</span>
                    </label>

                    <div class="flex items-center gap-2 pt-2">
                        <button type="submit"
                                class="rounded-xl bg-[#075B38] px-5 py-2.5 font-bold text-white hover:bg-[#06482E]">
                            {{ $editingCohortId ? 'Update Cohort' : 'Save Cohort' }}
                        </button>
                        @if ($editingCohortId || $cohort_session_id)
                            <button type="button" wire:click="resetCohortForm"
                                    class="rounded-xl border border-slate-200 px-4 py-2.5 font-bold text-slate-600 hover:bg-slate-50">
                                Cancel
                            </button>
                        @endif
                    </div>
                </form>
            </div>
        </div>

        {{-- Right Column: Sessions & Nested Cohorts --}}
        <div class="space-y-4 lg:col-span-2">
            @forelse ($sessions as $sess)
                <div wire:key="session-card-{{ $sess->id }}"
                     class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-4">
                        <div class="flex items-center gap-3">
                            <div>
                                <div class="flex items-center gap-2">
                                    <h3 class="text-base font-extrabold text-slate-900">{{ $sess->name }}</h3>
                                    <span
                                        class="rounded bg-slate-100 px-2 py-0.5 font-mono text-[11px] font-bold text-slate-600">
                                        {{ $sess->short_year }}
                                    </span>
                                    @if ($sess->is_current)
                                        <span
                                            class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-[10px] font-bold text-[#075B38]">
                                            CURRENT SESSION
                                        </span>
                                    @else
                                        <span
                                            class="rounded-full bg-slate-100 px-2.5 py-0.5 text-[10px] font-bold text-slate-500">
                                            ARCHIVED
                                        </span>
                                    @endif
                                </div>
                                <p class="mt-0.5 text-xs text-slate-500">
                                    Admissions Portal:
                                    <span
                                        class="font-bold {{ $sess->admissions_open ? 'text-emerald-700' : 'text-red-600' }}">
                                        {{ $sess->admissions_open ? 'Open' : 'Closed' }}
                                    </span>
                                    • {{ $sess->cohorts->count() }} {{ \Illuminate\Support\Str::plural('Cohort', $sess->cohorts->count()) }}
                                </p>
                            </div>
                        </div>

                        <div class="flex items-center gap-2 text-xs">
                            <button type="button" wire:click="startNewCohort({{ $sess->id }})"
                                    class="rounded-xl bg-[#075B38]/10 px-3.5 py-2 font-bold text-[#075B38] hover:bg-[#075B38]/20">
                                + Add Cohort
                            </button>
                            <button type="button" wire:click="edit({{ $sess->id }})"
                                    class="rounded-xl border border-slate-200 px-3.5 py-2 font-bold text-slate-700 hover:bg-slate-50">
                                Edit Session
                            </button>
                        </div>
                    </div>

                    {{-- Session Cohorts Table --}}
                    <div class="mt-4 overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                            <thead class="bg-slate-50 font-bold uppercase text-slate-600">
                            <tr>
                                <th class="px-3.5 py-2.5">Cohort</th>
                                <th class="px-3.5 py-2.5">Application Window</th>
                                <th class="px-3.5 py-2.5">Intake Period</th>
                                <th class="px-3.5 py-2.5">Applicants / Enrolled</th>
                                <th class="px-3.5 py-2.5">Status</th>
                                <th class="px-3.5 py-2.5 text-right">Action</th>
                            </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                            @forelse ($sess->cohorts as $cohort)
                                <tr wire:key="cohort-row-{{ $cohort->id }}">
                                    <td class="px-3.5 py-3">
                                        <span class="font-bold text-slate-900">{{ $cohort->name }}</span>
                                        <span
                                            class="ml-1 rounded bg-slate-100 px-1.5 py-0.5 font-mono text-[10px] font-bold text-slate-600">
                                            {{ $cohort->code }}
                                        </span>
                                    </td>
                                    <td class="px-3.5 py-3 text-slate-600">
                                        @if ($cohort->application_opens_at || $cohort->application_closes_at)
                                            {{ $cohort->application_opens_at?->format('d M Y') ?? 'Anytime' }}
                                            –
                                            {{ $cohort->application_closes_at?->format('d M Y') ?? 'Open' }}
                                        @else
                                            <span class="text-slate-400">Not set</span>
                                        @endif
                                    </td>
                                    <td class="px-3.5 py-3 text-slate-600">
                                        @if ($cohort->starts_at || $cohort->ends_at)
                                            {{ $cohort->starts_at?->format('M Y') ?? '—' }}
                                            –
                                            {{ $cohort->ends_at?->format('M Y') ?? '—' }}
                                        @else
                                            <span class="text-slate-400">Not set</span>
                                        @endif
                                    </td>
                                    <td class="px-3.5 py-3 font-semibold text-slate-700">
                                        {{ $cohort->applications_count }} / {{ $cohort->student_records_count }}
                                    </td>
                                    <td class="px-3.5 py-3">
                                        @if ($cohort->is_active)
                                            <span
                                                class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-[10px] font-bold text-[#075B38]">
                                                OPEN
                                            </span>
                                        @else
                                            <span
                                                class="rounded-full bg-red-50 px-2.5 py-0.5 text-[10px] font-bold text-red-600">
                                                CLOSED
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-3.5 py-3 text-right space-x-2">
                                        <button type="button" wire:click="toggleCohortStatus({{ $cohort->id }})"
                                                class="font-bold {{ $cohort->is_active ? 'text-amber-700' : 'text-emerald-700' }} hover:underline">
                                            {{ $cohort->is_active ? 'Close' : 'Open' }}
                                        </button>
                                        <button type="button" wire:click="editCohort({{ $cohort->id }})"
                                                class="font-bold text-[#075B38] hover:underline">
                                            Edit
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-3.5 py-5 text-center text-slate-400">
                                        No cohorts configured for {{ $sess->name }} yet. Click <strong>+ Add
                                            Cohort</strong> to create Cohort 1.
                                    </td>
                                </tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            @empty
                <div
                    class="rounded-2xl border border-slate-200 bg-white p-8 text-center text-xs text-slate-400 shadow-sm">
                    No academic sessions configured yet.
                </div>
            @endforelse
        </div>
    </div>
</div>
