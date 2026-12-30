<div class="space-y-6">
    <div>
        <h1 class="text-xl font-extrabold text-slate-900">Admission & O'Level Subjects</h1>
        <p class="text-xs text-slate-500">Manage available subjects and subject codes applicants can select when
            submitting O'Level results.</p>
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        {{-- Create / Edit Form --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm text-xs h-fit">
            <h2 class="text-sm font-extrabold text-slate-900">
                {{ $editingId ? 'Edit Subject' : 'Add New Subject' }}
            </h2>

            <form wire:submit="save" class="mt-4 space-y-4">
                <div>
                    <label class="mb-1 block font-bold text-slate-700">Subject Name *</label>
                    <input wire:model="name" type="text" placeholder="e.g., Mathematics"
                           class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 focus:border-[#075B38] focus:outline-none">
                    @error('name') <span class="text-red-600">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label class="mb-1 block font-bold text-slate-700">Subject Code *</label>
                    <input wire:model="code" type="text" placeholder="e.g., MTH"
                           class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 font-mono uppercase focus:border-[#075B38] focus:outline-none">
                    @error('code') <span class="text-red-600">{{ $message }}</span> @enderror
                </div>

                <label class="flex items-center gap-2 font-bold text-slate-700 cursor-pointer">
                    <input wire:model="is_active" type="checkbox"
                           class="rounded border-slate-300 text-[#075B38] focus:ring-[#075B38]">
                    Active (Visible on Application Form)
                </label>

                <div class="flex items-center justify-end gap-2 pt-2">
                    @if ($editingId)
                        <button type="button" wire:click="resetForm"
                                class="rounded-xl border border-slate-200 px-4 py-2 font-bold text-slate-600 hover:bg-slate-50">
                            Cancel
                        </button>
                    @endif
                    <button type="submit"
                            class="rounded-xl bg-[#075B38] px-5 py-2 font-bold text-white hover:bg-[#06482E]">
                        {{ $editingId ? 'Update Subject' : 'Save Subject' }}
                    </button>
                </div>
            </form>
        </div>

        {{-- Subjects Table --}}
        <div class="lg:col-span-2 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm space-y-4 text-xs">
            <input wire:model.live.debounce.300ms="search" type="text"
                   placeholder="Search by subject name or code..."
                   class="w-full rounded-xl border border-slate-200 px-4 py-2.5 focus:border-[#075B38] focus:outline-none">

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left">
                    <thead class="bg-slate-50 font-bold uppercase text-slate-600">
                    <tr>
                        <th class="px-3 py-3">Code</th>
                        <th class="px-3 py-3">Subject Name</th>
                        <th class="px-3 py-3">Status</th>
                        <th class="px-3 py-3 text-right">Actions</th>
                    </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                    @forelse ($subjects as $subject)
                        <tr class="hover:bg-slate-50">
                            <td class="px-3 py-3 font-mono font-bold text-[#075B38]">{{ $subject->code }}</td>
                            <td class="px-3 py-3 font-bold text-slate-900">{{ $subject->name }}</td>
                            <td class="px-3 py-3">
                                <span
                                    class="rounded-full px-2.5 py-0.5 text-[10px] font-bold uppercase {{ $subject->is_active ? 'bg-emerald-100 text-[#075B38]' : 'bg-slate-100 text-slate-600' }}">
                                    {{ $subject->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td class="px-3 py-3 text-right space-x-2">
                                <button type="button" wire:click="edit({{ $subject->id }})"
                                        class="font-bold text-[#075B38] hover:underline">
                                    Edit
                                </button>
                                <button type="button" wire:click="toggleActive({{ $subject->id }})"
                                        class="font-bold text-amber-700 hover:underline">
                                    {{ $subject->is_active ? 'Deactivate' : 'Activate' }}
                                </button>
                                <button type="button"
                                        wire:click="delete({{ $subject->id }})"
                                        wire:confirm="Delete {{ $subject->name }}?"
                                        class="font-bold text-red-600 hover:underline">
                                    Delete
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-4 py-8 text-center text-slate-400">No subjects configured yet.
                            </td>
                        </tr>
                    @endforelse
                    </tbody>
                </table>
            </div>

            <div>{{ $subjects->links() }}</div>
        </div>
    </div>
</div>
