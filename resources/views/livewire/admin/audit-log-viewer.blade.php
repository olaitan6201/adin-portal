<div class="space-y-6">
    {{-- Header --}}
    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
        <div>
            <h1 class="text-xl font-extrabold text-slate-900">System Audit Trail</h1>
            <p class="text-xs text-slate-500">
                Monitor E-Portal security events, admissions decisions, clearance verifications, and record
                modifications.
            </p>
        </div>

        @if ($search || $module || $action || $dateFrom || $dateTo)
            <button type="button" wire:click="resetFilters"
                    class="self-start rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-bold text-slate-700 hover:bg-slate-50">
                Clear Filters
            </button>
        @endif
    </div>

    {{-- Filters Bar --}}
    <div
        class="grid grid-cols-1 gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:grid-cols-2 lg:grid-cols-5 text-xs">
        <div class="lg:col-span-2">
            <label class="mb-1 block font-bold text-slate-600">Search Description / Actor</label>
            <input type="text"
                   wire:model.live.debounce.350ms="search"
                   placeholder="Search ref number, staff name, email..."
                   class="w-full rounded-xl border border-slate-200 px-3.5 py-2 focus:border-[#075B38] focus:outline-none">
        </div>

        <div>
            <label class="mb-1 block font-bold text-slate-600">Module</label>
            <select wire:model.live="module"
                    class="w-full rounded-xl border border-slate-200 px-3 py-2 focus:border-[#075B38] focus:outline-none">
                <option value="">All Modules</option>
                @foreach ($modules as $mod)
                    <option value="{{ $mod }}">{{ ucfirst($mod) }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="mb-1 block font-bold text-slate-600">From Date</label>
            <input type="date"
                   wire:model.live="dateFrom"
                   class="w-full rounded-xl border border-slate-200 px-3 py-2 focus:border-[#075B38] focus:outline-none">
        </div>

        <div>
            <label class="mb-1 block font-bold text-slate-600">To Date</label>
            <input type="date"
                   wire:model.live="dateTo"
                   class="w-full rounded-xl border border-slate-200 px-3 py-2 focus:border-[#075B38] focus:outline-none">
        </div>
    </div>

    {{-- Audit Table --}}
    <div class="rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                <thead class="bg-slate-50 font-bold uppercase text-slate-600">
                <tr>
                    <th class="px-4 py-3.5">Timestamp</th>
                    <th class="px-4 py-3.5">Actor</th>
                    <th class="px-4 py-3.5">Module / Event</th>
                    <th class="px-4 py-3.5">Description</th>
                    <th class="px-4 py-3.5">IP Address</th>
                    <th class="px-4 py-3.5 text-right">Changes</th>
                </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                @forelse ($logs as $log)
                    @php
                        $badgeColor = match ($log->module) {
                            'auth'       => 'bg-sky-100 text-sky-800',
                            'admissions' => 'bg-emerald-100 text-emerald-800',
                            'clearance'  => 'bg-purple-100 text-purple-800',
                            'curriculum' => 'bg-amber-100 text-amber-800',
                            'finance'    => 'bg-teal-100 text-teal-800',
                            default      => 'bg-slate-100 text-slate-700',
                        };
                        $hasDiff = ! empty($log->old_values) || ! empty($log->new_values);
                    @endphp
                    <tr class="hover:bg-slate-50/70 transition">
                        <td class="whitespace-nowrap px-4 py-3 text-slate-600">
                            <div class="font-semibold text-slate-800">{{ $log->created_at?->format('d M Y') }}</div>
                            <div class="text-[11px] text-slate-400">{{ $log->created_at?->format('h:i:s A') }}</div>
                        </td>

                        <td class="px-4 py-3">
                            <div class="font-bold text-slate-900">{{ $log->actor_name ?? 'System' }}</div>
                            @if ($log->actor_role)
                                <div class="text-[11px] text-slate-500">{{ $log->actor_role }}</div>
                            @endif
                        </td>

                        <td class="px-4 py-3">
                            <span
                                class="inline-block rounded-md px-2 py-0.5 text-[10px] font-bold uppercase {{ $badgeColor }}">
                                {{ $log->module }}
                            </span>
                            <div class="mt-1 font-mono text-[11px] text-slate-600">{{ $log->action }}</div>
                        </td>

                        <td class="max-w-md px-4 py-3 text-slate-700 leading-relaxed">
                            {{ $log->description }}
                        </td>

                        <td class="whitespace-nowrap px-4 py-3 font-mono text-[11px] text-slate-500">
                            {{ $log->ip_address ?? '—' }}
                        </td>

                        <td class="whitespace-nowrap px-4 py-3 text-right">
                            <button type="button"
                                    wire:click="inspectLog({{ $log->id }})"
                                    class="inline-flex items-center gap-1 rounded-lg border px-2.5 py-1.5 text-[11px] font-bold transition {{ $hasDiff ? 'border-[#075B38] bg-emerald-50 text-[#075B38] hover:bg-[#075B38] hover:text-white' : 'border-slate-200 text-slate-600 hover:bg-slate-100' }}">
                                {{ $hasDiff ? 'Inspect Diff' : 'Details' }}
                            </button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-10 text-center text-slate-400">
                            No audit log entries match your current filter.
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>

        @if ($logs->hasPages())
            <div class="border-t border-slate-100 px-4 py-3">
                {{ $logs->links() }}
            </div>
        @endif
    </div>

    {{-- Slide-Over Diff Drawer --}}
    @if ($selectedLog)
        <div class="fixed inset-0 z-50 flex justify-end bg-slate-900/50 backdrop-blur-[1px]"
             wire:click.self="closeDrawer">
            <div class="flex h-full w-full max-w-2xl flex-col bg-white shadow-2xl">
                {{-- Drawer Header --}}
                <div class="flex items-center justify-between border-b border-slate-200 px-6 py-4">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="rounded bg-emerald-100 px-2 py-0.5 text-[10px] font-bold text-[#075B38]">
                                {{ $selectedLog['module'] }}
                            </span>
                            <span class="font-mono text-xs font-bold text-slate-700">{{ $selectedLog['action'] }}</span>
                        </div>
                        <p class="mt-1 text-xs text-slate-500">Audit Entry #{{ $selectedLog['id'] }}
                            • {{ $selectedLog['created_at'] }}</p>
                    </div>

                    <button type="button" wire:click="closeDrawer"
                            class="rounded-xl border border-slate-200 px-3 py-1.5 text-xs font-bold text-slate-600 hover:bg-slate-100">
                        ✕ Close
                    </button>
                </div>

                {{-- Drawer Body --}}
                <div class="flex-1 space-y-5 overflow-y-auto p-6 text-xs">
                    {{-- Summary Box --}}
                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 space-y-2">
                        <p class="font-bold text-slate-900">{{ $selectedLog['description'] }}</p>
                        <div class="grid grid-cols-1 gap-2 pt-2 text-[11px] text-slate-600 sm:grid-cols-2">
                            <div>
                                <span class="font-semibold text-slate-400">Performed By:</span>
                                <span class="font-bold text-slate-800">{{ $selectedLog['actor_name'] }}</span>
                                ({{ $selectedLog['actor_role'] }})
                            </div>
                            <div>
                                <span class="font-semibold text-slate-400">IP Address:</span>
                                <span class="font-mono text-slate-800">{{ $selectedLog['ip_address'] ?? '—' }}</span>
                            </div>
                            @if ($selectedLog['auditable_type'])
                                <div>
                                    <span class="font-semibold text-slate-400">Target Record:</span>
                                    <span
                                        class="font-mono text-slate-800">{{ $selectedLog['auditable_type'] }} #{{ $selectedLog['auditable_id'] }}</span>
                                </div>
                            @endif
                            @if ($selectedLog['actor_email'])
                                <div>
                                    <span class="font-semibold text-slate-400">Actor Email:</span>
                                    <span class="text-slate-800">{{ $selectedLog['actor_email'] }}</span>
                                </div>
                            @endif
                        </div>
                        @if ($selectedLog['user_agent'])
                            <div class="pt-1 text-[10px] text-slate-400 break-all">
                                <span class="font-semibold">User Agent:</span> {{ $selectedLog['user_agent'] }}
                            </div>
                        @endif
                    </div>

                    {{-- Field-by-Field Diff Table --}}
                    @if (! empty($selectedLog['diff_rows']))
                        <div>
                            <h3 class="mb-2 font-bold uppercase tracking-wide text-slate-600">Field Changes (Before vs
                                After)</h3>
                            <div class="overflow-x-auto rounded-xl border border-slate-200">
                                <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                                    <thead class="bg-slate-50 font-bold text-slate-600">
                                    <tr>
                                        <th class="px-3 py-2.5">Field</th>
                                        <th class="px-3 py-2.5 text-red-700">Old Value</th>
                                        <th class="px-3 py-2.5 text-emerald-700">New Value</th>
                                    </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100 font-mono text-[11px]">
                                    @foreach ($selectedLog['diff_rows'] as $diff)
                                        <tr>
                                            <td class="px-3 py-2 font-bold text-slate-800">{{ $diff['field'] }}</td>
                                            <td class="bg-red-50/50 px-3 py-2 text-red-700 break-all">{{ $diff['old'] }}</td>
                                            <td class="bg-emerald-50/50 px-3 py-2 text-emerald-800 break-all">{{ $diff['new'] }}</td>
                                        </tr>
                                    @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        {{-- Raw JSON Payload Accordion --}}
                        <details class="rounded-xl border border-slate-200 bg-slate-50 p-3">
                            <summary class="cursor-pointer font-bold text-slate-700">View Raw JSON Payloads</summary>
                            <div class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-2">
                                <div>
                                    <p class="mb-1 font-bold text-red-700">old_values</p>
                                    <pre
                                        class="max-h-56 overflow-auto rounded-lg bg-slate-900 p-3 text-[11px] text-slate-100">{{ $selectedLog['old_json'] ?? 'null' }}</pre>
                                </div>
                                <div>
                                    <p class="mb-1 font-bold text-emerald-700">new_values</p>
                                    <pre
                                        class="max-h-56 overflow-auto rounded-lg bg-slate-900 p-3 text-[11px] text-slate-100">{{ $selectedLog['new_json'] ?? 'null' }}</pre>
                                </div>
                            </div>
                        </details>
                    @else
                        <div class="rounded-xl border border-slate-200 bg-slate-50 p-6 text-center text-slate-500">
                            No field-level data diff recorded for this event.
                        </div>
                    @endif
                </div>
            </div>
        </div>
    @endif
</div>
