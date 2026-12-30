<x-print-layout :title="'Course Registration Form — ' . $student->matric_number" :student="$student">
    <div class="space-y-6 text-xs">
        <div class="flex items-start justify-between gap-6 border-b border-slate-200 pb-4">
            <div class="space-y-1">
                <h2 class="text-base font-extrabold uppercase tracking-wide text-[#075B38]">
                    Student Course Registration Form
                </h2>
                <p><strong>Session:</strong> {{ $session?->name }} • <strong>Semester:</strong> {{ $semester }} Semester
                </p>
                <p><strong>Full Name:</strong> {{ strtoupper($student->user->name) }}</p>
                <p><strong>Matriculation No:</strong> <span
                        class="font-mono font-bold">{{ $student->matric_number }}</span></p>
                <p><strong>Programme:</strong> {{ $student->programme?->name }} (<strong>{{ $student->current_level }}
                        Level</strong>)</p>
            </div>

            @if ($passport)
                <img src="{{ route('documents.preview', $passport) }}" alt="Passport"
                     class="h-24 w-20 rounded-lg border border-slate-300 object-cover">
            @endif
        </div>

        <table class="min-w-full border border-slate-300 text-left">
            <thead class="bg-slate-100 font-bold uppercase text-slate-700">
            <tr>
                <th class="border border-slate-300 px-3 py-2 w-10">S/N</th>
                <th class="border border-slate-300 px-3 py-2">Course Code</th>
                <th class="border border-slate-300 px-3 py-2">Course Title</th>
                <th class="border border-slate-300 px-3 py-2 text-center">Level</th>
                <th class="border border-slate-300 px-3 py-2 text-center">Units</th>
                <th class="border border-slate-300 px-3 py-2">Status</th>
            </tr>
            </thead>
            <tbody>
            @forelse ($registrations as $index => $reg)
                <tr>
                    <td class="border border-slate-300 px-3 py-2">{{ $index + 1 }}</td>
                    <td class="border border-slate-300 px-3 py-2 font-mono font-bold">{{ $reg->code }}</td>
                    <td class="border border-slate-300 px-3 py-2">{{ $reg->title }}</td>
                    <td class="border border-slate-300 px-3 py-2 text-center">{{ $reg->level }}</td>
                    <td class="border border-slate-300 px-3 py-2 text-center font-bold">{{ $reg->credit_units }}</td>
                    <td class="border border-slate-300 px-3 py-2 capitalize">{{ $reg->status }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="border border-slate-300 px-3 py-6 text-center text-slate-500">
                        No courses registered for {{ $semester }} Semester yet.
                    </td>
                </tr>
            @endforelse
            </tbody>
            <tfoot>
            <tr class="bg-slate-50 font-bold">
                <td colspan="4" class="border border-slate-300 px-3 py-2 text-right uppercase">Total Credit Units
                    Registered:
                </td>
                <td class="border border-slate-300 px-3 py-2 text-center text-sm text-[#075B38]">{{ $registrations->sum('credit_units') }}</td>
                <td class="border border-slate-300 px-3 py-2"></td>
            </tr>
            </tfoot>
        </table>

        <div class="pt-12 grid grid-cols-3 gap-6 text-center">
            <div>
                <div class="border-b border-slate-400"></div>
                <p class="mt-1 font-bold">Student's Signature & Date</p>
            </div>
            <div>
                <div class="border-b border-slate-400"></div>
                <p class="mt-1 font-bold">Level Adviser's Signature & Date</p>
            </div>
            <div>
                <div class="border-b border-slate-400"></div>
                <p class="mt-1 font-bold">Head of Department's Signature & Stamp</p>
            </div>
        </div>
    </div>
</x-print-layout>
