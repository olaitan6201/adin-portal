<div class="space-y-6">
    <div>
        <h1 class="text-xl font-extrabold text-slate-900">Programme Course Adviser Assignments</h1>
        <p class="text-xs text-slate-500">Assign academic staff as Level / Course Advisers per programme and academic
            session.</p>
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 class="text-sm font-bold text-slate-900">Assign Course Adviser</h2>
            <form wire:submit="assign" class="mt-4 space-y-3 text-xs">
                <div>
                    <label class="mb-1 block font-bold text-slate-700">Staff Member</label>
                    <select wire:model.live="user_id" class="w-full rounded-xl border border-slate-200 px-3 py-2.5">
                        <option value="">Select Staff</option>
                        @foreach ($staffUsers as $staff)
                            <option value="{{ $staff->id }}">{{ $staff->name }} ({{ $staff->role?->label() }})</option>
                        @endforeach
                    </select>
                    @error('user_id') <span class="text-red-600">{{ $message }}</span> @enderror
                </div>

                    <?php /* <div>
                    <label class="mb-1 block font-bold text-slate-700">Programme</label>
                    <select wire:model="programme_id" class="w-full rounded-xl border border-slate-200 px-3 py-2.5">
                        <option value="">Select Programme</option>
                        @foreach ($programmes as $p)
                            <option value="{{ $p->id }}">{{ $p->name }}</option>
                        @endforeach
                    </select>
                    @error('programme_id') <span class="text-red-600">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label class="mb-1.5 block font-bold text-slate-700">Levels (Select one or more)</label>
                    <div class="grid grid-cols-3 gap-2">
                        @foreach ($availableLevels as $lvl)
                            <label
                                class="flex cursor-pointer items-center gap-2 rounded-xl border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 has-[:checked]:border-[#075B38] has-[:checked]:bg-emerald-50/70 has-[:checked]:text-[#075B38]">
                                <input type="checkbox"
                                       wire:model="levels"
                                       value="{{ $lvl->code }}"
                                       class="h-4 w-4 rounded border-slate-300 text-[#075B38] focus:ring-[#075B38]">
                                <span>{{ $lvl->code }}</span>
                            </label>
                        @endforeach
                    </div>
                    @error('levels') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
                </div>
*/ ?>
                <div>
                    <label class="mb-1 block font-bold text-slate-700">Session</label>
                    <select wire:model="academic_session_id"
                            class="w-full rounded-xl border border-slate-200 px-3 py-2.5">
                        @foreach ($sessions as $s)
                            <option value="{{ $s->id }}">{{ $s->name }}</option>
                        @endforeach
                    </select>
                    @error('academic_session_id') <span class="text-red-600">{{ $message }}</span> @enderror
                </div>

                {{-- Up to 3 WhatsApp Numbers --}}
                <div class="space-y-2 pt-1">
                    <div class="flex items-center justify-between">
                        <label class="block font-bold text-slate-700">
                            WhatsApp Numbers <span class="font-normal text-slate-400">(Max 3)</span>
                        </label>

                        @if (count($whatsapp_numbers) < 3)
                            <button type="button" wire:click="addWhatsAppField"
                                    class="font-bold text-[#075B38] hover:underline">
                                + Add Number
                            </button>
                        @endif
                    </div>

                    @foreach ($whatsapp_numbers as $index => $number)
                        <div class="flex items-center gap-2" wire:key="wa-field-{{ $index }}">
                            <input type="tel"
                                   wire:model="whatsapp_numbers.{{ $index }}"
                                   placeholder="{{ $index === 0 ? 'Primary WhatsApp (e.g., 2348012345678)' : 'Additional WhatsApp #' . ($index + 1) }}"
                                   class="w-full rounded-xl border border-slate-200 px-3 py-2.5 placeholder:text-slate-400 focus:border-[#075B38] focus:outline-none">

                            @if (count($whatsapp_numbers) > 1)
                                <button type="button" wire:click="removeWhatsAppField({{ $index }})"
                                        title="Remove number"
                                        class="rounded-xl border border-slate-200 px-2.5 py-2.5 text-red-600 hover:bg-red-50">
                                    ✕
                                </button>
                            @endif
                        </div>
                        @error("whatsapp_numbers.{$index}")
                        <span class="block text-red-600">{{ $message }}</span>
                        @enderror
                    @endforeach
                    @error('whatsapp_numbers') <span class="block text-red-600">{{ $message }}</span> @enderror
                </div>

                <button type="submit"
                        class="w-full rounded-xl bg-[#075B38] px-5 py-2.5 font-bold text-white hover:bg-[#06482E]">
                    Save Assignment
                </button>
            </form>
        </div>

        <div class="lg:col-span-2 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                <thead class="bg-slate-50 font-bold uppercase text-slate-600">
                <tr>
                        <?php /*  <th class="px-4 py-3">Programme</th>
                    <th class="px-4 py-3">Level</th> */
                        ?>
                    <th class="px-4 py-3">Assigned Adviser</th>
                    <th class="px-4 py-3">WhatsApp Numbers</th>
                    <th class="px-4 py-3">Session</th>
                    <th class="px-4 py-3 text-right">Action</th>
                </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                @forelse ($assignments as $item)
                    @php
                        $numbers = is_string($item->whatsapp_numbers)
                            ? json_decode($item->whatsapp_numbers, true)
                            : ($item->whatsapp_numbers ?? []);
                    @endphp
                    <tr>
                            <?php /* <td class="px-4 py-3 font-bold text-slate-900">{{ $item->programme_name }}</td>
                        <td class="px-4 py-3">{{ $item->level }} Level</td> */ ?>
                        <td class="px-4 py-3">
                            <p class="font-bold text-[#075B38]">{{ $item->adviser_name }}</p>
                            <p class="text-[11px] text-slate-500">{{ $item->adviser_email }}</p>
                        </td>
                        <td class="px-4 py-3">
                            @if (!empty($numbers))
                                <div class="flex flex-col gap-1 font-mono text-[11px] text-slate-700">
                                    @foreach ($numbers as $num)
                                        <span>{{ $num }}</span>
                                    @endforeach
                                </div>
                            @else
                                <span class="text-slate-400">—</span>
                            @endif
                        </td>
                        <td class="px-4 py-3">{{ $item->session_name ?? 'All Sessions' }}</td>
                        <td class="px-4 py-3 text-right">
                            <button type="button" wire:click="remove({{ $item->id }})"
                                    class="font-bold text-red-600 hover:underline">Remove
                            </button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-8 text-center text-slate-400">No Course Advisers assigned yet.
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
