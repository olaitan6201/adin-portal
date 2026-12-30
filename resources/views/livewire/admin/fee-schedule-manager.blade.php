<div class="space-y-6">
    <div>
        <h1 class="text-xl font-extrabold text-slate-900">Fee Schedule Configuration</h1>
        <p class="text-xs text-slate-500">Set Application, Acceptance, and School Fees (Full, 50% Installment,
            Semesterly) per session or programme.</p>
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 class="text-sm font-bold text-slate-900">{{ $editingId ? 'Edit Fee Schedule' : 'Add Fee Schedule' }}</h2>
            <form wire:submit="save" class="mt-4 space-y-3 text-xs">
                <div>
                    <label class="mb-1 block font-bold text-slate-700">Academic Session</label>
                    <select wire:model="academic_session_id"
                            class="w-full rounded-xl border border-slate-200 px-3 py-2.5">
                        @foreach ($sessions as $s)
                            <option value="{{ $s->id }}">{{ $s->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="mb-1 block font-bold text-slate-700">Programme (Optional — leave blank for
                        All)</label>
                    <select wire:model="programme_id" class="w-full rounded-xl border border-slate-200 px-3 py-2.5">
                        <option value="">All Programmes (Global Default)</option>
                        @foreach ($programmes as $p)
                            <option value="{{ $p->id }}">{{ $p->name }} ({{ $p->code }})</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="mb-1 block font-bold text-slate-700">Fee Type</label>
                    <select wire:model="payment_type" class="w-full rounded-xl border border-slate-200 px-3 py-2.5">
                        @foreach ($paymentTypes as $pt)
                            <option value="{{ $pt->value }}">{{ $pt->label() }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="mb-1 block font-bold text-slate-700">Payment Plan</label>
                    <select wire:model="payment_plan" class="w-full rounded-xl border border-slate-200 px-3 py-2.5">
                        @foreach ($paymentPlans as $pp)
                            <option value="{{ $pp->value }}">{{ $pp->label() }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="mb-1 block font-bold text-slate-700">Amount (₦)</label>
                    <input wire:model="amount" type="number" step="0.01" placeholder="e.g., 250000"
                           class="w-full rounded-xl border border-slate-200 px-3 py-2.5">
                    @error('amount') <span class="text-red-600">{{ $message }}</span> @enderror
                </div>

                <label class="flex items-center gap-2 font-semibold text-slate-700">
                    <input wire:model="is_active" type="checkbox" class="rounded border-slate-300 text-[#075B38]">
                    <span>Active Fee Schedule</span>
                </label>

                <button type="submit"
                        class="w-full rounded-xl bg-[#075B38] px-5 py-2.5 font-bold text-white hover:bg-[#06482E]">
                    {{ $editingId ? 'Update Schedule' : 'Save Schedule' }}
                </button>
            </form>
        </div>

        <div class="lg:col-span-2 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                <thead class="bg-slate-50 font-bold uppercase text-slate-600">
                <tr>
                    <th class="px-3 py-3">Session</th>
                    <th class="px-3 py-3">Fee Type</th>
                    <th class="px-3 py-3">Plan</th>
                    <th class="px-3 py-3">Scope</th>
                    <th class="px-3 py-3 text-right">Amount</th>
                    <th class="px-3 py-3 text-right">Action</th>
                </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                @foreach ($schedules as $fee)
                    <tr>
                        <td class="px-3 py-3 font-semibold">{{ $fee->session?->name }}</td>
                        <td class="px-3 py-3 font-bold text-slate-900">{{ $fee->payment_type->label() }}</td>
                        <td class="px-3 py-3">{{ $fee->payment_plan->label() }}</td>
                        <td class="px-3 py-3">{{ $fee->programme?->code ?? 'All Programmes' }}</td>
                        <td class="px-3 py-3 text-right font-mono font-bold text-[#075B38]">
                            ₦{{ number_format($fee->amount, 2) }}</td>
                        <td class="px-3 py-3 text-right">
                            <button type="button" wire:click="edit({{ $fee->id }})"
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
