<div class="space-y-6">
    <div>
        <h1 class="text-xl font-extrabold text-slate-900">Curriculum &amp; Course Setup</h1>
        <p class="text-xs text-slate-500">Define departmental courses, credit units, levels, and semesters for student
            registration.</p>
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        {{-- Left Column: Single Course Form + Bulk Excel Upload --}}
        <div class="space-y-6">
            {{-- Course Form --}}
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <div class="flex items-center justify-between">
                    <h2 class="text-sm font-bold text-slate-900">{{ $editingId ? 'Edit Course' : 'Add New Course' }}</h2>
                    @if ($editingId)
                        <button type="button" wire:click="cancelEdit"
                                class="text-xs font-semibold text-slate-500 hover:underline">
                            Cancel
                        </button>
                    @endif
                </div>

                <form wire:submit="save" class="mt-4 space-y-3 text-xs">
                    <div>
                        <label class="mb-1 block font-bold text-slate-700">Programme</label>
                        <select wire:model="programme_id" class="w-full rounded-xl border border-slate-200 px-3 py-2.5">
                            <option value="">Select Programme</option>
                            @foreach ($programmes as $p)
                                <option value="{{ $p->id }}">{{ $p->name }} ({{ $p->code }})</option>
                            @endforeach
                        </select>
                        @error('programme_id') <span class="text-red-600">{{ $message }}</span> @enderror
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="mb-1 block font-bold text-slate-700">Course Code</label>
                            <input wire:model="code" type="text" placeholder="CSC101"
                                   class="w-full rounded-xl border border-slate-200 px-3 py-2.5 uppercase">
                            @error('code') <span class="text-red-600">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="mb-1 block font-bold text-slate-700">Credit Units</label>
                            <input wire:model="credit_units" type="number" min="1" max="12"
                                   class="w-full rounded-xl border border-slate-200 px-3 py-2.5">
                            @error('credit_units') <span class="text-red-600">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div>
                        <label class="mb-1 block font-bold text-slate-700">Course Title</label>
                        <input wire:model="title" type="text" placeholder="Introduction to Computer Science"
                               class="w-full rounded-xl border border-slate-200 px-3 py-2.5">
                        @error('title') <span class="text-red-600">{{ $message }}</span> @enderror
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="mb-1 block font-bold text-slate-700">Level</label>
                            <select wire:model="level" class="w-full rounded-xl border border-slate-200 px-3 py-2.5">
                                @foreach ($levels as $lvl)
                                    <option value="{{ $lvl->code }}">{{ $lvl->name }}</option>
                                @endforeach
                            </select>
                            @error('level') <span class="text-red-600">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="mb-1 block font-bold text-slate-700">Semester</label>
                            <select wire:model="semester" class="w-full rounded-xl border border-slate-200 px-3 py-2.5">
                                <option value="First">First Semester</option>
                                <option value="Second">Second Semester</option>
                            </select>
                        </div>
                    </div>

                    <div class="flex items-center gap-4 pt-1">
                        <label class="flex items-center gap-2 font-semibold text-slate-700">
                            <input wire:model="is_elective" type="checkbox"
                                   class="rounded border-slate-300 text-[#075B38]">
                            <span>Elective Course</span>
                        </label>
                        <label class="flex items-center gap-2 font-semibold text-slate-700">
                            <input wire:model="is_active" type="checkbox"
                                   class="rounded border-slate-300 text-[#075B38]">
                            <span>Active</span>
                        </label>
                    </div>

                    <button type="submit"
                            class="w-full rounded-xl bg-[#075B38] px-5 py-2.5 font-bold text-white hover:bg-[#06482E]">
                        {{ $editingId ? 'Update Course' : 'Save Course' }}
                    </button>
                </form>
            </div>

            {{-- Bulk Upload via Excel / CSV --}}
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <div class="flex items-center justify-between">
                    <h2 class="text-sm font-bold text-slate-900">Bulk Upload Courses (Excel)</h2>
                    <button type="button" wire:click="downloadSampleTemplate"
                            class="text-xs font-bold text-[#075B38] hover:underline">
                        Download Template ↓
                    </button>
                </div>

                <p class="mt-1 text-[11px] leading-relaxed text-slate-500">
                    Upload an <code class="font-mono text-slate-700">.xlsx</code> or <code
                        class="font-mono text-slate-700">.csv</code>
                    file with columns:
                    <span class="font-semibold text-slate-700">code, title, units, level, semester</span>
                    (optional: <span class="font-semibold text-slate-700">is_elective, is_active</span>).
                </p>

                <form wire:submit="importCourses" class="mt-4 space-y-3 text-xs">
                    <div>
                        <label class="mb-1 block font-bold text-slate-700">Select Programme (Optional)</label>
                        <select wire:model="importProgrammeId"
                                class="w-full rounded-xl border border-slate-200 px-3 py-2.5">
                            <option value="">Use programme_code column in file</option>
                            @foreach ($programmes as $p)
                                <option value="{{ $p->id }}">{{ $p->name }} ({{ $p->code }})</option>
                            @endforeach
                        </select>
                        <p class="mt-1 text-[10px] text-slate-400">Used if a row's <code class="font-mono">programme_code</code>
                            cell is blank.</p>
                    </div>

                    <div>
                        <label class="mb-1 block font-bold text-slate-700">Select Excel / CSV File *</label>
                        <input type="file"
                               wire:model="importFile"
                               accept=".xlsx,.xls,.csv"
                               class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs text-slate-700 file:mr-3 file:rounded-lg file:border-0 file:bg-[#075B38] file:px-3 file:py-1.5 file:text-xs file:font-bold file:text-white hover:file:bg-[#06482E]">
                        <div wire:loading wire:target="importFile"
                             class="mt-1 text-[11px] font-semibold text-[#075B38]">
                            Uploading file...
                        </div>
                        @error('importFile') <span class="mt-1 block text-red-600">{{ $message }}</span> @enderror
                    </div>

                    <button type="submit"
                            wire:loading.attr="disabled"
                            wire:target="importCourses,importFile"
                            class="w-full rounded-xl border border-[#075B38] bg-emerald-50 px-5 py-2.5 font-bold text-[#075B38] transition hover:bg-[#075B38] hover:text-white disabled:opacity-50">
                        <span wire:loading.remove wire:target="importCourses">Upload &amp; Import Courses</span>
                        <span wire:loading wire:target="importCourses">Importing Courses...</span>
                    </button>
                </form>

                @if (! empty($importErrors))
                    <div class="mt-4 rounded-xl border border-red-200 bg-red-50 p-3 text-[11px] text-red-700">
                        <p class="font-bold">Row Warnings / Skipped Rows:</p>
                        <ul class="mt-1 list-disc space-y-0.5 pl-4 max-h-36 overflow-y-auto">
                            @foreach ($importErrors as $err)
                                <li>{{ $err }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>
        </div>

        {{-- Courses Table --}}
        <div class="lg:col-span-2 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm space-y-4">
            <div class="flex items-center justify-between">
                <select wire:model.live="filterProgramme"
                        class="rounded-xl border border-slate-200 px-3.5 py-2 text-xs font-bold">
                    <option value="">All Programmes</option>
                    @foreach ($programmes as $p)
                        <option value="{{ $p->id }}">{{ $p->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                    <thead class="bg-slate-50 font-bold uppercase text-slate-600">
                    <tr>
                        <th class="px-3 py-3">Code</th>
                        <th class="px-3 py-3">Title</th>
                        <th class="px-3 py-3">Programme</th>
                        <th class="px-3 py-3">Level / Sem</th>
                        <th class="px-3 py-3 text-center">Units</th>
                        <th class="px-3 py-3 text-right">Action</th>
                    </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                    @forelse ($courses as $c)
                        <tr>
                            <td class="px-3 py-3 font-mono font-bold text-[#075B38]">{{ $c->code }}</td>
                            <td class="px-3 py-3 font-semibold text-slate-900">
                                {{ $c->title }}
                                @if ($c->is_elective)
                                    <span
                                        class="ml-1 rounded bg-amber-100 px-1.5 py-0.5 text-[10px] font-bold text-amber-800">Elective</span>
                                @endif
                            </td>
                            <td class="px-3 py-3 text-slate-600">{{ $c->programme?->code }}</td>
                            <td class="px-3 py-3">{{ $c->level }}L • {{ $c->semester }}</td>
                            <td class="px-3 py-3 text-center font-bold">{{ $c->credit_units }}</td>
                            <td class="px-3 py-3 text-right">
                                <button type="button" wire:click="edit({{ $c->id }})"
                                        class="font-bold text-[#075B38] hover:underline">Edit
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-8 text-center text-slate-400">No courses found.</td>
                        </tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div>{{ $courses->links() }}</div>
        </div>
    </div>
</div>
