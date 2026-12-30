<div class="space-y-6">
    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Admissions &amp; Registry Queue</h1>
            <p class="mt-1 text-sm text-slate-500">Review credentials, verify documents, and issue provisional admission
                offers.</p>
        </div>
    </div>

    {{-- Pool Segmentation Tabs --}}
    <div class="flex flex-wrap items-center gap-2 border-b border-slate-200 pb-4">
        <button type="button" wire:click="$set('bucket', 'pool')"
            @class([
                'inline-flex items-center gap-2 rounded-xl px-4 py-2.5 text-xs font-extrabold transition',
                'bg-[#075B38] text-white shadow-sm' => $activeBucket === 'pool',
                'border border-slate-200 bg-white text-slate-700 hover:bg-slate-50' => $activeBucket !== 'pool',
            ])>
            <span>Open Pool (Unassigned)</span>
            <span class="rounded-full bg-black/15 px-2 py-0.5 text-[10px]">{{ $bucketCounts['pool'] ?? 0 }}</span>
        </button>

        <button type="button" wire:click="$set('bucket', 'mine')"
            @class([
                'inline-flex items-center gap-2 rounded-xl px-4 py-2.5 text-xs font-extrabold transition',
                'bg-[#075B38] text-white shadow-sm' => $activeBucket === 'mine',
                'border border-slate-200 bg-white text-slate-700 hover:bg-slate-50' => $activeBucket !== 'mine',
            ])>
            <span>My Assigned Files</span>
            <span class="rounded-full bg-black/15 px-2 py-0.5 text-[10px]">{{ $bucketCounts['mine'] ?? 0 }}</span>
        </button>

        @if ($isSuperAdmin)
            <button type="button" wire:click="$set('bucket', 'all_assigned')"
                @class([
                    'inline-flex items-center gap-2 rounded-xl px-4 py-2.5 text-xs font-extrabold transition',
                    'bg-slate-900 text-white shadow-sm' => $activeBucket === 'all_assigned',
                    'border border-slate-200 bg-white text-slate-700 hover:bg-slate-50' => $activeBucket !== 'all_assigned',
                ])>
                <span>All Assigned (Team Workload)</span>
                <span
                    class="rounded-full bg-black/15 px-2 py-0.5 text-[10px]">{{ $bucketCounts['all_assigned'] ?? 0 }}</span>
            </button>
        @endif
    </div>

    {{-- Status Filter Tabs --}}
    <div class="flex flex-wrap gap-2">
        @php
            $tabs = [
                ''          => 'All Applications',
                'draft'     => 'Draft (In Progress)',
                'submitted' => 'Awaiting Verification',
                'verified'  => 'Verified (Ready for Offer)',
                'offered'   => 'Offered Admission',
                'accepted'  => 'Accepted (In Clearance)',
                'cleared'   => 'Cleared',
                'enrolled'  => 'Enrolled Students',
                'rejected'  => 'Returned / Rejected',
            ];
        @endphp

        @foreach ($tabs as $key => $label)
            <button type="button" wire:click="$set('status', '{{ $key }}')"
                @class([
                    'inline-flex items-center gap-2 rounded-xl px-3.5 py-2 text-xs font-bold transition',
                    'bg-[#075B38] text-white shadow-sm' => $status === $key,
                    'border border-slate-200 bg-white text-slate-600 hover:bg-slate-50' => $status !== $key,
                ])>
                <span>{{ $label }}</span>
                @if ($key !== '' && isset($counts[$key]))
                    <span class="rounded-full bg-black/15 px-2 py-0.5 text-[10px]">{{ $counts[$key] }}</span>
                @endif
            </button>
        @endforeach
    </div>

    {{-- Search & Programme Filter --}}
    <div class="grid grid-cols-1 gap-4 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:grid-cols-3">
        <div class="sm:col-span-2">
            <input wire:model.live.debounce.400ms="search" type="text"
                   placeholder="Search by Application Ref, Name, Email, or NIN..."
                   class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm focus:border-[#075B38] focus:outline-none">
        </div>
        <div>
            <select wire:model.live="programmeId"
                    class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#075B38] focus:outline-none">
                <option value="">All Programmes</option>
                @foreach ($programmes as $prog)
                    <option value="{{ $prog->id }}">{{ $prog->name }}</option>
                @endforeach
            </select>
        </div>
    </div>

    {{-- Applications Table --}}
    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                <thead class="bg-slate-50 text-xs font-bold uppercase tracking-wider text-slate-500">
                <tr>
                    <th class="px-5 py-3.5">Ref / Candidate</th>
                    <th class="px-5 py-3.5">Programme Choice</th>
                    <th class="px-5 py-3.5">Entry Mode</th>
                    <th class="px-5 py-3.5">Status</th>
                    <th class="px-5 py-3.5">Submitted</th>
                    <th class="px-5 py-3.5 text-right">Action</th>
                </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                @forelse ($applications as $app)
                    <tr wire:key="app-row-{{ $app->id }}" class="hover:bg-slate-50/70">
                        <td class="px-5 py-4">
                            <p class="font-mono text-xs font-bold text-[#075B38]">{{ $app->application_number }}</p>
                            <p class="font-bold text-slate-900">{{ $app->first_name }} {{ $app->last_name }}</p>
                            <p class="text-xs text-slate-500">{{ $app->user->email }}</p>
                        </td>
                        <td class="px-5 py-4">
                            <p class="font-semibold text-slate-800">{{ $app->approvedProgramme?->name ?? $app->firstChoiceProgramme?->name ?? '—' }}</p>
                            @if ($app->secondChoiceProgramme)
                                <p class="text-xs text-slate-400">2nd: {{ $app->secondChoiceProgramme->name }}</p>
                            @endif
                        </td>
                        <td class="px-5 py-4 text-xs font-medium text-slate-600">{{ $app->entry_mode }}</td>
                        <td class="px-5 py-4">
                            <span
                                class="inline-flex rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-bold text-[#075B38]">
                                {{ $app->status->label() }}
                            </span>
                        </td>
                        <td class="px-5 py-4 text-xs text-slate-500">
                            @if ($app->submitted_at)
                                Submitted {{ $app->submitted_at->diffForHumans() }}
                            @else
                                Updated {{ $app->updated_at?->diffForHumans() }}
                            @endif
                        </td>
                        <td class="px-5 py-4 text-right space-y-1">
                            @if ($app->assigned_adviser_id === null)
                                <div class="flex items-center justify-end gap-2">
                                    <a href="{{ route('staff.applications.show', $app->id) }}" wire:navigate
                                       class="inline-flex items-center rounded-xl border border-slate-200 px-3 py-2 text-xs font-bold text-slate-700 hover:bg-slate-50">
                                        Preview
                                    </a>
                                    <button type="button" wire:click="claimAndInspect({{ $app->id }})"
                                            class="inline-flex items-center rounded-xl bg-[#075B38] px-3.5 py-2 text-xs font-bold text-white hover:bg-[#06482E]">
                                        Claim &amp; Review →
                                    </button>
                                </div>
                            @else
                                @if ($activeBucket === 'all_assigned')
                                    <p class="text-[11px] font-bold text-slate-500">
                                        Locked: {{ $app->assignedAdviser?->name ?? 'Officer' }}
                                    </p>
                                @endif
                                <a href="{{ route('staff.applications.show', $app->id) }}" wire:navigate
                                   class="inline-flex items-center rounded-xl bg-[#075B38] px-3.5 py-2 text-xs font-bold text-white hover:bg-[#06482E]">
                                    {{ $app->assigned_adviser_id === auth()->id() ? 'Continue Review →' : 'Inspect / Reassign →' }}
                                </a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-5 py-10 text-center text-sm text-slate-400">
                            No applications found matching this filter.
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>

        <div class="border-t border-slate-100 px-5 py-4">
            {{ $applications->links() }}
        </div>
    </div>
</div>
