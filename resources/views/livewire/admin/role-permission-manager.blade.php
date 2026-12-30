<div class="space-y-8">
    <div>
        <h1 class="text-xl font-extrabold text-slate-900">Staff Accounts, Roles & Permissions</h1>
        <p class="text-xs text-slate-500">Create administrative/bursary staff usernames and configure granular
            permissions per role.</p>
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        {{-- Create / Edit Staff Account --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 class="text-sm font-bold text-slate-900">{{ $editingStaffId ? 'Edit Staff Account' : 'Create Staff Account' }}</h2>
            <form wire:submit="saveStaff" class="mt-4 space-y-3 text-xs">
                <div>
                    <label class="mb-1 block font-bold text-slate-700">Full Name</label>
                    <input wire:model="name" type="text" class="w-full rounded-xl border border-slate-200 px-3 py-2.5">
                    @error('name') <span class="text-red-600">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="mb-1 block font-bold text-slate-700">Login Username</label>
                    <input wire:model="username" type="text" placeholder="e.g., registry_officer1"
                           class="w-full rounded-xl border border-slate-200 px-3 py-2.5">
                    @error('username') <span class="text-red-600">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="mb-1 block font-bold text-slate-700">Official Email</label>
                    <input wire:model="email" type="email"
                           class="w-full rounded-xl border border-slate-200 px-3 py-2.5">
                    @error('email') <span class="text-red-600">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="mb-1 block font-bold text-slate-700">Phone Number</label>
                    <input wire:model="phone" type="tel" placeholder="e.g., 08012345678"
                           class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 focus:border-[#075B38] focus:outline-none">
                    @error('phone') <span class="text-red-600">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="mb-1 block font-bold text-slate-700">Assigned Role</label>
                    <select wire:model="role" class="w-full rounded-xl border border-slate-200 px-3 py-2.5">
                        @foreach ($staffRoles as $r)
                            <option value="{{ $r->value }}">{{ $r->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label
                        class="mb-1 block font-bold text-slate-700">Password {{ $editingStaffId ? '(leave blank to keep current)' : '' }}</label>
                    <input wire:model="password" type="password"
                           class="w-full rounded-xl border border-slate-200 px-3 py-2.5">
                    @error('password') <span class="text-red-600">{{ $message }}</span> @enderror
                </div>
                <label class="flex items-center gap-2 font-semibold text-slate-700">
                    <input wire:model="is_active" type="checkbox" class="rounded border-slate-300 text-[#075B38]">
                    <span>Account Active</span>
                </label>

                <button type="submit"
                        class="w-full rounded-xl bg-[#075B38] px-5 py-2.5 font-bold text-white hover:bg-[#06482E]">
                    {{ $editingStaffId ? 'Update Staff' : 'Create Staff Login' }}
                </button>
            </form>
        </div>

        {{-- Staff Users Directory --}}
        <div class="lg:col-span-2 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm overflow-x-auto">
            <h2 class="mb-3 text-sm font-bold text-slate-900">Administrative Staff Accounts</h2>
            <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                <thead class="bg-slate-50 font-bold uppercase text-slate-600">
                <tr>
                    <th class="px-3 py-3">Name</th>
                    <th class="px-3 py-3">Username</th>
                    <th class="px-3 py-3">Role</th>
                    <th class="px-3 py-3">Status</th>
                    <th class="px-3 py-3 text-right">Action</th>
                </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                @foreach ($staffUsers as $staff)
                    <tr>
                        <td class="px-3 py-3 font-bold text-slate-900">{{ $staff->name }}</td>
                        <td class="px-3 py-3 font-mono text-[#075B38]">{{ $staff->username ?? '—' }}</td>
                        <td class="px-3 py-3 font-semibold">{{ $staff->role?->label() }}</td>
                        <td class="px-3 py-3">
                                <span
                                    class="rounded-full px-2 py-0.5 text-[10px] font-bold {{ $staff->is_active ? 'bg-emerald-100 text-[#075B38]' : 'bg-red-100 text-red-700' }}">
                                    {{ $staff->is_active ? 'Active' : 'Disabled' }}
                                </span>
                        </td>
                        <td class="px-3 py-3 text-right">
                            <button type="button" wire:click="editStaff({{ $staff->id }})"
                                    class="font-bold text-[#075B38] hover:underline">Edit
                            </button>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- Configurable Role Permissions Matrix --}}
    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm space-y-5">
        <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center border-b border-slate-200 pb-4">
            <div>
                <h2 class="text-base font-extrabold text-slate-900">Configurable Role Permissions Matrix</h2>
                <p class="text-xs text-slate-500">Select a staff role and toggle which ERP modules and actions they can
                    perform.</p>
            </div>
            <select wire:model.live="selectedRole"
                    class="rounded-xl border border-slate-200 px-4 py-2 text-xs font-bold">
                @foreach ($staffRoles as $r)
                    @if ($r !== \App\Enums\UserRole::SUPER_ADMIN)
                        <option value="{{ $r->value }}">{{ $r->label() }}</option>
                    @endif
                @endforeach
            </select>
        </div>

        <form wire:submit="savePermissions" class="space-y-6 text-xs">
            <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                @foreach ($permissionsByModule as $module => $perms)
                    <div class="rounded-xl border border-slate-200 bg-slate-50/50 p-4 space-y-3">
                        <h3 class="font-extrabold uppercase tracking-wider text-[#075B38]">{{ $module }} Module</h3>
                        <div class="space-y-2">
                            @foreach ($perms as $perm)
                                <label class="flex items-center gap-2.5 cursor-pointer">
                                    <input type="checkbox" wire:model="assignedPermissionIds" value="{{ $perm->id }}"
                                           class="rounded border-slate-300 text-[#075B38]">
                                    <span class="font-semibold text-slate-800">{{ $perm->label }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>

            <button type="submit"
                    class="rounded-xl bg-[#075B38] px-6 py-2.5 font-bold text-white shadow-sm hover:bg-[#06482E]">
                Save Permissions for {{ \App\Enums\UserRole::tryFrom($selectedRole)?->label() }}
            </button>
        </form>
    </div>
</div>
