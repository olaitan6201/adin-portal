<div class="space-y-6">
    <div>
        <h1 class="text-xl font-extrabold text-slate-900">Faculties, Departments & Programmes</h1>
        <p class="text-xs text-slate-500">Manage academic hierarchy and degree programmes available to applicants.</p>
    </div>

    {{-- Top Row: Quick Add Faculty & Department --}}
    <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="text-xs font-extrabold uppercase tracking-wider text-slate-700">1. Add Faculty</h2>
            <form wire:submit="createFaculty" class="mt-3 flex flex-wrap gap-2 text-xs">
                <input wire:model="faculty_name" type="text" placeholder="Faculty of Computing & Sciences"
                       class="flex-1 rounded-xl border border-slate-200 px-3 py-2">
                <input wire:model="faculty_code" type="text" placeholder="FCS"
                       class="w-24 rounded-xl border border-slate-200 px-3 py-2 uppercase">
                <button type="submit" class="rounded-xl bg-[#075B38] px-4 py-2 font-bold text-white hover:bg-[#06482E]">
                    Add
                </button>
            </form>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="text-xs font-extrabold uppercase tracking-wider text-slate-700">2. Add Department</h2>
            <form wire:submit="createDepartment" class="mt-3 flex flex-wrap gap-2 text-xs">
                <select wire:model="dept_faculty_id" class="rounded-xl border border-slate-200 px-3 py-2">
                    <option value="">Select Faculty</option>
                    @foreach ($faculties as $f)
                        <option value="{{ $f->id }}">{{ $f->name }}</option>
                    @endforeach
                </select>
                <input wire:model="dept_name" type="text" placeholder="Department Name"
                       class="flex-1 rounded-xl border border-slate-200 px-3 py-2">
                <input wire:model="dept_code" type="text" placeholder="CSC"
                       class="w-20 rounded-xl border border-slate-200 px-3 py-2 uppercase">
                <button type="submit" class="rounded-xl bg-[#075B38] px-4 py-2 font-bold text-white hover:bg-[#06482E]">
                    Add
                </button>
            </form>
        </div>
    </div>

    {{-- Bottom Row: Programme Form + List --}}
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 class="text-sm font-bold text-slate-900">{{ $editingProgrammeId ? 'Edit Programme' : '3. Add Degree Programme' }}</h2>
            <form wire:submit="saveProgramme" class="mt-4 space-y-3 text-xs">
                <div>
                    <label class="mb-1 block font-bold text-slate-700">Department</label>
                    <select wire:model="department_id" class="w-full rounded-xl border border-slate-200 px-3 py-2.5">
                        <option value="">Select Department</option>
                        @foreach ($departments as $d)
                            <option value="{{ $d->id }}">{{ $d->name }} ({{ $d->faculty?->code }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="mb-1 block font-bold text-slate-700">Programme Title</label>
                    <input wire:model="name" type="text" placeholder="e.g., B.Sc. Computer Science"
                           class="w-full rounded-xl border border-slate-200 px-3 py-2.5">
                </div>
                <div class="grid grid-cols-3 gap-2">
                    <div>
                        <label class="mb-1 block font-bold text-slate-700">Code</label>
                        <input wire:model="code" type="text" placeholder="CSC"
                               class="w-full rounded-xl border border-slate-200 px-3 py-2.5 uppercase">
                    </div>
                    <div>
                        <label class="mb-1 block font-bold text-slate-700">Degree</label>
                        <input wire:model="degree_awarded" type="text" placeholder="B.Sc."
                               class="w-full rounded-xl border border-slate-200 px-3 py-2.5">
                    </div>
                    <div>
                        <label class="mb-1 block font-bold text-slate-700">Years</label>
                        <input wire:model="duration_years" type="number" min="1" max="7"
                               class="w-full rounded-xl border border-slate-200 px-3 py-2.5">
                    </div>
                </div>
                <label class="flex items-center gap-2 font-semibold text-slate-700">
                    <input wire:model="is_active" type="checkbox" class="rounded border-slate-300 text-[#075B38]">
                    <span> Available for Application</span>
                </label>

                <button type="submit"
                        class="w-full rounded-xl bg-[#075B38] px-5 py-2.5 font-bold text-white hover:bg-[#06482E]">
                    {{ $editingProgrammeId ? 'Update Programme' : 'Save Programme' }}
                </button>
            </form>
        </div>

        <div class="lg:col-span-2 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                <thead class="bg-slate-50 font-bold uppercase text-slate-600">
                <tr>
                    <th class="px-4 py-3">Code</th>
                    <th class="px-4 py-3">Programme</th>
                    <th class="px-4 py-3">Department / Faculty</th>
                    <th class="px-4 py-3">Duration</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3 text-right">Action</th>
                </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                @foreach ($programmes as $prog)
                    <tr>
                        <td class="px-4 py-3 font-mono font-bold text-[#075B38]">{{ $prog->code }}</td>
                        <td class="px-4 py-3 font-bold text-slate-900">{{ $prog->name }}</td>
                        <td class="px-4 py-3 text-slate-600">
                            {{ $prog->department?->name }}
                            <span
                                class="block text-[10px] text-slate-400">{{ $prog->department?->faculty?->name }}</span>
                        </td>
                        <td class="px-4 py-3">{{ $prog->duration_years }} Yrs</td>
                        <td class="px-4 py-3">
                                <span
                                    class="rounded-full px-2 py-0.5 text-[10px] font-bold {{ $prog->is_active ? 'bg-emerald-100 text-[#075B38]' : 'bg-slate-100 text-slate-500' }}">
                                    {{ $prog->is_open_for_admission  === 1 ? 'Active' : 'Inactive' }}
                                </span>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <button type="button" wire:click="editProgramme({{ $prog->id }})"
                                    class="font-bold text-[#075B38] hover:underline">Edit
                            </button>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
