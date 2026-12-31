<div class="space-y-6">
    {{-- Matriculation & Student Profile Banner --}}
    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
            <div>
                <span class="inline-flex rounded-full bg-emerald-50 px-3 py-1 text-xs font-bold text-[#075B38]">
                    Matriculated Student • {{ $student->entrySession->name }}
                </span>
                <h1 class="mt-2 text-2xl font-bold text-slate-900">{{ $student->user->name }}</h1>
                <p class="mt-0.5 text-sm text-slate-600">
                    {{ $student->programme->name }} • <strong>{{ $student->current_level }} Level</strong>
                </p>
            </div>

            <div class="mt-4 flex flex-wrap gap-2.5 border-t border-slate-100 pt-4">
                <a href="{{ route('student.print.admission-letter') }}" target="_blank"
                   class="inline-flex items-center rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2 text-xs font-bold text-slate-700 hover:bg-emerald-50 hover:text-[#075B38]">
                    Print Admission Letter ↗
                </a>
                <a href="{{ route('student.print.biodata') }}" target="_blank"
                   class="inline-flex items-center rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2 text-xs font-bold text-slate-700 hover:bg-emerald-50 hover:text-[#075B38]">
                    Print Bio-data Form ↗
                </a>
            </div>

            <div class="rounded-2xl border-2 border-[#075B38] bg-emerald-50/60 px-5 py-3 text-left sm:text-right">
                <span
                    class="block text-[10px] font-bold uppercase tracking-wider text-slate-500">Matriculation Number</span>
                <span class="font-mono text-lg font-extrabold text-[#075B38]">{{ $student->matric_number }}</span>
            </div>
        </div>
    </div>

    @if (! empty($applicationLinks))
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Learning Platforms</h2>
                    <p class="mt-1 text-xs text-slate-500">
                        Continue to an approved university application with your existing E-Portal account.
                    </p>
                </div>
                <div class="flex flex-wrap gap-2.5">
                    @foreach ($applicationLinks as $application)
                        <a href="{{ $application['url'] }}" rel="noopener"
                           class="inline-flex items-center rounded-xl border border-[#075B38] bg-emerald-50 px-4 py-2 text-xs font-bold text-[#075B38] hover:bg-emerald-100">
                            Open {{ $application['label'] }} ↗
                        </a>
                    @endforeach
                </div>
            </div>
        </div>
    @endif

    {{-- Tuition Ledger Summary --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <span class="text-xs font-semibold text-slate-400">Session Tuition</span>
            <p class="mt-1 text-xl font-extrabold text-slate-900">₦{{ number_format($totalTuition, 2) }}</p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <span class="text-xs font-semibold text-slate-400">Total Tuition Paid</span>
            <p class="mt-1 text-xl font-extrabold text-[#075B38]">₦{{ number_format($tuitionPaid, 2) }}</p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm flex items-center justify-between">
            <div>
                <span class="text-xs font-semibold text-slate-400">Outstanding Balance</span>
                <p class="mt-1 text-xl font-extrabold {{ $balance > 0 ? 'text-amber-600' : 'text-emerald-700' }}">
                    ₦{{ number_format($balance, 2) }}
                </p>
            </div>

            @if ($balance > 0)
                <a href="{{ route('student.pay-balance') }}" wire:navigate
                   class="rounded-xl bg-[#075B38] px-4 py-2 text-xs font-bold text-white shadow-sm hover:bg-[#06482E]">
                    Pay Balance →
                </a>
            @endif
        </div>
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        {{-- Course Registration --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm lg:col-span-2 space-y-4">
            <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Semester Course Registration</h2>
                    <p class="text-xs text-slate-500">Select your courses for the active semester (max 24 credit
                        units).</p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <select wire:model.live="selectedSessionId"
                            class="rounded-xl border border-slate-200 px-3.5 py-2 text-xs font-bold text-slate-700">
                        @foreach ($availableSessions as $session)
                            <option value="{{ $session->id }}">
                                {{ $session->name }}{{ $session->is_active ? ' (Current)' : '' }}
                            </option>
                        @endforeach
                    </select>

                    <select wire:model.live="semester"
                            class="rounded-xl border border-slate-200 px-3.5 py-2 text-xs font-bold">
                        <option value="First">First Semester</option>
                        <option value="Second">Second Semester</option>
                    </select>
                </div>
            </div>

            @if (! $isCurrentSession)
                {{-- Historical / Read-Only Session View --}}
                <div
                    class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-2.5 text-xs font-medium text-amber-800">
                    Viewing historical record for <strong>{{ $selectedSession->name }}</strong> (Read-Only).
                </div>

                @if ($registeredCourses->isEmpty())
                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-6 text-center text-xs text-slate-500">
                        No courses were registered for {{ $selectedSession->name }} — {{ $semester }} Semester.
                    </div>
                @else
                    <div class="overflow-hidden rounded-xl border border-slate-200">
                        <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                            <thead class="bg-slate-50 font-bold uppercase text-slate-500">
                            <tr>
                                <th class="px-4 py-3">Code</th>
                                <th class="px-4 py-3">Course Title</th>
                                <th class="px-4 py-3 text-center">Level</th>
                                <th class="px-4 py-3 text-center">Units</th>
                            </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                            @foreach ($registeredCourses as $reg)
                                <tr>
                                    <td class="px-4 py-3 font-mono font-bold text-[#075B38]">{{ $reg->code }}</td>
                                    <td class="px-4 py-3 font-medium text-slate-900">{{ $reg->title }}</td>
                                    <td class="px-4 py-3 text-center text-slate-500">{{ $reg->level }}L</td>
                                    <td class="px-4 py-3 text-center font-bold">{{ $reg->credit_units }}</td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-3 pt-2">
                        <p class="text-xs text-slate-500">
                            Registered Courses: <strong>{{ $registeredCourses->count() }}</strong>
                            ({{ $registeredCourses->sum('credit_units') }} Units)
                        </p>
                        <a href="{{ route('student.print.course-form', ['semester' => $semester, 'session_id' => $selectedSession->id]) }}"
                           target="_blank"
                           class="rounded-xl border border-[#075B38] bg-emerald-50 px-4 py-2.5 text-xs font-bold text-[#075B38] hover:bg-emerald-100">
                            Print {{ $selectedSession->name }} ({{ $semester }}) Course Form ↗
                        </a>
                    </div>
                @endif
            @else
                {{-- Active / Editable Session View --}}
                @if ($availableCourses->isEmpty())
                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-6 text-center text-xs text-slate-500">
                        No courses have been published yet for {{ $student->programme->name }}
                        ({{ $student->current_level }} Level — {{ $semester }} Semester).
                    </div>
                @else
                    <div class="overflow-hidden rounded-xl border border-slate-200">
                        <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                            <thead class="bg-slate-50 font-bold uppercase text-slate-500">
                            <tr>
                                <th class="px-4 py-3 w-10">Select</th>
                                <th class="px-4 py-3">Code</th>
                                <th class="px-4 py-3">Course Title</th>
                                <th class="px-4 py-3 text-center">Units</th>
                                <th class="px-4 py-3">Status</th>
                            </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                            @foreach ($availableCourses as $course)
                                <tr class="hover:bg-slate-50">
                                    <td class="px-4 py-3">
                                        <input type="checkbox" wire:model="selectedCourseIds" value="{{ $course->id }}"
                                               class="h-4 w-4 rounded border-slate-300 text-[#075B38]">
                                    </td>
                                    <td class="px-4 py-3 font-mono font-bold text-[#075B38]">{{ $course->code }}</td>
                                    <td class="px-4 py-3 font-medium text-slate-900">{{ $course->title }}</td>
                                    <td class="px-4 py-3 text-center font-bold">{{ $course->credit_units }}</td>
                                    <td class="px-4 py-3 text-slate-500">{{ $course->is_elective ? 'Elective' : 'Compulsory' }}</td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-3 pt-2">
                        <p class="text-xs text-slate-500">
                            Registered Courses: <strong>{{ $registeredCourses->count() }}</strong>
                            ({{ $registeredCourses->sum('credit_units') }} Units)
                        </p>
                        <div class="flex items-center gap-2.5">
                            @if ($registeredCourses->isNotEmpty())
                                <a href="{{ route('student.print.course-form', ['semester' => $semester, 'session_id' => $selectedSession->id]) }}"
                                   target="_blank"
                                   class="rounded-xl border border-[#075B38] bg-emerald-50 px-4 py-2.5 text-xs font-bold text-[#075B38] hover:bg-emerald-100">
                                    Print {{ $semester }} Semester Course Form ↗
                                </a>
                            @endif
                            <button type="button" wire:click="saveCourses"
                                    class="rounded-xl bg-[#075B38] px-5 py-2.5 text-xs font-bold text-white shadow-sm hover:bg-[#06482E]">
                                Save Course Registration
                            </button>
                        </div>
                    </div>
                @endif
            @endif
        </div>

        {{-- Receipts & Fee History --}}
        {{-- Receipts & Fee History (Filterable + Grouped) --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm space-y-4"
             x-data="{ filter: 'all' }">
            <div class="flex items-center justify-between gap-2">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Payment Receipts</h2>
                    <p class="text-[11px] text-slate-500">
                        {{ $paidPayments->count() }} {{ Str::plural('receipt', $paidPayments->count()) }}
                        • ₦{{ number_format($paidPayments->sum('amount'), 2) }} total
                    </p>
                </div>

                @if ($paidPayments->pluck('payment_type')->unique()->count() > 1)
                    <select x-model="filter"
                            class="rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1.5 text-[11px] font-bold text-slate-700">
                        <option value="all">All Types</option>
                        @foreach ($paidPayments->pluck('payment_type')->unique() as $type)
                            <option value="{{ $type->value }}">{{ $type->label() }}</option>
                        @endforeach
                    </select>
                @endif
            </div>

            <div class="max-h-96 space-y-2.5 overflow-y-auto pr-1">
                @forelse ($paidPayments->groupBy(fn ($p) => $p->payment_type->value) as $typeValue => $group)
                    @php $first = $group->first(); @endphp

                    <div x-show="filter === 'all' || filter === '{{ $typeValue }}'" x-cloak>
                        @if ($group->count() === 1)
                            {{-- Single payment (e.g., Application Fee, Acceptance Fee) --}}
                            <div
                                class="flex items-center justify-between gap-3 rounded-xl border border-slate-100 bg-slate-50 p-3 text-xs transition hover:border-emerald-200">
                                <div class="min-w-0">
                                    <p class="truncate font-bold text-slate-900">{{ $first->payment_type->label() }}</p>
                                    <p class="font-mono text-[11px] text-slate-500">
                                        {{ $first->receipt_number }}
                                        @if ($first->paid_at)
                                            • {{ $first->paid_at->format('d M Y') }}
                                        @endif
                                    </p>
                                    <p class="mt-0.5 font-semibold text-[#075B38]">
                                        ₦{{ number_format($first->amount, 2) }}</p>
                                </div>
                                <a href="{{ route('payments.receipt', $first) }}" target="_blank"
                                   class="shrink-0 rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-[11px] font-bold text-[#075B38] hover:bg-emerald-50">
                                    Receipt ↗
                                </a>
                            </div>
                        @else
                            {{-- Multiple / Fractional payments (e.g., 15 School Fee installments) --}}
                            <div x-data="{ open: false }"
                                 x-effect="if (filter === '{{ $typeValue }}') open = true"
                                 class="overflow-hidden rounded-xl border border-slate-200 bg-slate-50/60">
                                <button type="button" @click="open = !open"
                                        class="flex w-full items-center justify-between gap-2 p-3 text-left text-xs transition hover:bg-slate-100/70">
                                    <div class="min-w-0">
                                        <p class="font-bold text-slate-900">
                                            {{ $first->payment_type->label() }}
                                            <span
                                                class="ml-1 rounded-full bg-emerald-100 px-2 py-0.5 text-[10px] font-bold text-[#075B38]">
                                        {{ $group->count() }} payments
                                    </span>
                                        </p>
                                        <p class="mt-0.5 font-semibold text-[#075B38]">
                                            ₦{{ number_format($group->sum('amount'), 2) }} total
                                        </p>
                                    </div>
                                    <span class="shrink-0 text-[11px] font-bold text-slate-500"
                                          x-text="open ? 'Hide ▲' : 'View ▼'"></span>
                                </button>

                                <div x-show="open" x-cloak
                                     class="max-h-60 divide-y divide-slate-200/70 overflow-y-auto border-t border-slate-200 bg-white">
                                    @foreach ($group as $pay)
                                        <div
                                            class="flex items-center justify-between gap-2 px-3 py-2.5 text-[11px] hover:bg-slate-50">
                                            <div class="min-w-0">
                                                <p class="font-mono font-semibold text-slate-700">{{ $pay->receipt_number }}</p>
                                                <p class="text-slate-500">
                                                    ₦{{ number_format($pay->amount, 2) }}
                                                    @if ($pay->paid_at)
                                                        • {{ $pay->paid_at->format('d M Y') }}
                                                    @endif
                                                </p>
                                            </div>
                                            <a href="{{ route('payments.receipt', $pay) }}" target="_blank"
                                               class="shrink-0 rounded-md border border-slate-200 px-2 py-1 font-bold text-[#075B38] hover:bg-emerald-50">
                                                ↗
                                            </a>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>
                @empty
                    <p class="text-xs text-slate-400">No payment receipts recorded for this session.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
