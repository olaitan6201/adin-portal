<div class="mx-auto max-w-4xl space-y-6">
    <div
        class="flex flex-col justify-between gap-4 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:flex-row sm:items-center">
        <div>
            <a href="{{ route('applicant.dashboard') }}" wire:navigate
               class="text-xs font-semibold text-[#075B38] hover:underline">
                ← Back to Dashboard
            </a>
            <h1 class="mt-1 text-2xl font-bold text-slate-900">Student Clearance &amp; Video KYC</h1>
            <p class="mt-1 text-xs text-slate-500">
                Complete all three clearance steps below to unlock School Fees payment and Matriculation.
            </p>
        </div>

        @if ($application)
            <span
                class="inline-flex items-center rounded-full bg-emerald-50 px-3.5 py-1.5 text-xs font-bold text-[#075B38]">
                {{ $application->status->label() }}
            </span>
        @endif
    </div>

    @if ($application && $clearance)
        {{-- Progress Summary --}}
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <span class="text-xs font-semibold text-slate-400">1. Guarantor Form</span>
                <p class="mt-1 text-sm font-bold {{ $clearance->guarantor_signed ? 'text-emerald-700' : 'text-amber-600' }}">
                    {{ $clearance->guarantor_signed ? '✓ Completed' : 'Pending' }}
                </p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <span class="text-xs font-semibold text-slate-400">2. Conduct Attestation</span>
                <p class="mt-1 text-sm font-bold {{ $clearance->attestation_signed ? 'text-emerald-700' : 'text-amber-600' }}">
                    {{ $clearance->attestation_signed ? '✓ Signed' : 'Pending' }}
                </p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <span class="text-xs font-semibold text-slate-400">3. Video KYC Verification</span>
                <p class="mt-1 text-sm font-bold {{ $clearance->video_kyc_completed ? 'text-emerald-700' : 'text-amber-600' }}">
                    {{ $clearance->video_kyc_completed ? '✓ Verified by Registry' : 'Awaiting Adviser Call' }}
                </p>
            </div>
        </div>

        {{-- Step 1: Guarantor Form --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm space-y-4">
            <div class="flex items-center justify-between">
                <h2 class="text-base font-bold text-slate-900">1. Sponsor / Guarantor Undertaking</h2>
                @if ($clearance->guarantor_signed)
                    <span
                        class="rounded-full bg-emerald-100 px-3 py-0.5 text-xs font-bold text-emerald-800">Signed</span>
                @endif
            </div>

            <p class="text-xs text-slate-600">
                Provide the full name and reachable phone number of a parent, guardian, or reputable sponsor who vouches
                for your good conduct and financial obligations at {{ config('university.name') }}.
            </p>

            <form wire:submit="saveGuarantor" class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">Guarantor Full Name *</label>
                    <input wire:model="guarantor_name" type="text" placeholder="e.g., Chief Samuel Bush"
                           @disabled($application->status !== \App\Enums\ApplicationStatus::ACCEPTED)
                           class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm focus:border-[#075B38] focus:outline-none disabled:bg-slate-50">
                    @error('guarantor_name') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">Guarantor Phone Number *</label>
                    <input wire:model="guarantor_phone" type="text" placeholder="e.g., 08031234567"
                           @disabled($application->status !== \App\Enums\ApplicationStatus::ACCEPTED)
                           class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm focus:border-[#075B38] focus:outline-none disabled:bg-slate-50">
                    @error('guarantor_phone') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                </div>

                @if ($application->status === \App\Enums\ApplicationStatus::ACCEPTED)
                    <div class="sm:col-span-2">
                        <button type="submit"
                                class="rounded-xl bg-[#075B38] px-5 py-2.5 text-xs font-bold text-white shadow-sm hover:bg-[#06482E]">
                            {{ $clearance->guarantor_signed ? 'Update Guarantor Details' : 'Sign & Save Guarantor Form' }}
                        </button>
                    </div>
                @endif
            </form>
        </div>

        {{-- Step 2: Student Attestation --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm space-y-4">
            <div class="flex items-center justify-between">
                <h2 class="text-base font-bold text-slate-900">2. Matriculation Oath &amp; Code of Conduct
                    Attestation</h2>
                @if ($clearance->attestation_signed)
                    <span
                        class="rounded-full bg-emerald-100 px-3 py-0.5 text-xs font-bold text-emerald-800">Signed</span>
                @endif
            </div>

            <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 text-xs leading-6 text-slate-700">
                I, <strong>{{ strtoupper($application->first_name . ' ' . $application->last_name) }}</strong>
                ({{ $application->application_number }}), solemnly declare that all academic credentials and personal
                records submitted for admission into
                <strong>{{ config('university.name') }}</strong> are authentic. I pledge to abide by all Senate
                regulations, examination ethics, and campus conduct rules, and understand that any falsification
                discovered at any time will result in immediate withdrawal.
            </div>

            <label class="flex items-start gap-3 text-xs font-medium text-slate-700">
                <input wire:model="attestation_agreed" type="checkbox"
                       @disabled($clearance->attestation_signed || $application->status !== \App\Enums\ApplicationStatus::ACCEPTED)
                       class="mt-0.5 h-4 w-4 rounded border-slate-300 text-[#075B38] focus:ring-[#075B38]">
                <span>I have read, understood, and digitally signed the Matriculation Oath &amp; Code of Conduct Attestation above.</span>
            </label>
            @error('attestation_agreed') <span class="block text-xs text-red-600">{{ $message }}</span> @enderror

            @if (! $clearance->attestation_signed && $application->status === \App\Enums\ApplicationStatus::ACCEPTED)
                <button type="button" wire:click="confirmAttestation"
                        class="rounded-xl bg-[#075B38] px-5 py-2.5 text-xs font-bold text-white shadow-sm hover:bg-[#06482E]">
                    Submit Digital Attestation
                </button>
            @endif
        </div>

        {{-- Step 3: Video KYC Verification --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm space-y-3">
            <div class="flex items-center justify-between">
                <h2 class="text-base font-bold text-slate-900">3. Live Video KYC &amp; Original Credential Sighting</h2>
                <span
                    class="rounded-full px-3 py-0.5 text-xs font-bold {{ $clearance->video_kyc_completed ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                    {{ $clearance->video_kyc_completed ? 'Verified' : 'Awaiting Verification' }}
                </span>
            </div>

            @if ($clearance->video_kyc_completed)
                <p class="text-xs text-emerald-800">
                    Your identity and original credentials have been verified via Video KYC
                    on {{ $clearance->kyc_verified_at?->format('d M Y, H:i') }}.
                </p>
            @else
                @php
                    $assignedAdviser = $application->assigned_adviser_id
                        ? \App\Models\User::find($application->assigned_adviser_id)
                        : null;

                    // Fetch saved WhatsApp numbers for this assigned adviser
                    $adviserNumbersRow = $assignedAdviser
                        ? \Illuminate\Support\Facades\DB::table('programme_course_advisers')
                            ->where('user_id', $assignedAdviser->id)
                            ->whereNotNull('whatsapp_numbers')
                            ->latest('updated_at')
                            ->first()
                        : null;

                    $rawNumbers = [];
                    if (! empty($adviserNumbersRow?->whatsapp_numbers)) {
                        $decoded = is_string($adviserNumbersRow->whatsapp_numbers)
                            ? json_decode($adviserNumbersRow->whatsapp_numbers, true)
                            : $adviserNumbersRow->whatsapp_numbers;
                        $rawNumbers = is_array($decoded) ? $decoded : [];
                    }

                    if (empty($rawNumbers)) {
                        $fallback = $assignedAdviser?->phone
                            ?? config('university.support_whatsapp', config('university.support.whatsapp', '2348000000000'));
                        $rawNumbers = [$fallback];
                    }

                    $waNumbers = collect($rawNumbers)
                        ->map(function ($num) {
                            $digits = preg_replace('/[^0-9]/', '', (string) $num);
                            if (str_starts_with($digits, '0') && strlen($digits) === 11) {
                                $digits = '234' . substr($digits, 1);
                            }
                            return $digits;
                        })
                        ->filter()
                        ->unique()
                        ->values();

                    $adviserName = $assignedAdviser?->name ?? 'Course Adviser';
                    $kycMessage  = "Hello {$adviserName}, I am ready for my Video KYC Clearance. Ref: {$application->application_number}";
                @endphp

                <p class="text-xs leading-relaxed text-slate-600">
                    Once you submit your Guarantor Form and Attestation above, your assigned Course Adviser will
                    initiate a
                    brief 3-minute WhatsApp/Video KYC call to sight your original O'Level certificate, Birth
                    Certificate/Declaration of Age, and NIN slip.
                </p>

                @if ($assignedAdviser)
                    <p class="text-xs text-slate-600">
                        Assigned Course Adviser: <strong class="text-slate-900">{{ $assignedAdviser->name }}</strong>
                    </p>
                @endif

                <div class="flex flex-wrap gap-2 pt-1">
                    @foreach ($waNumbers as $idx => $waDigits)
                        <a href="https://wa.me/{{ $waDigits }}?text={{ urlencode($kycMessage) }}"
                           target="_blank" rel="noopener noreferrer"
                           class="inline-flex items-center rounded-xl border border-[#075B38] bg-emerald-50 px-4 py-2 text-xs font-bold text-[#075B38] hover:bg-emerald-100">
                            Request Video KYC Call{{ $waNumbers->count() > 1 ? ' (Line ' . ($idx + 1) . ')' : '' }} ↗
                        </a>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- Next Stage CTA once Cleared --}}
        @if ($application->status === \App\Enums\ApplicationStatus::CLEARED)
            <div
                class="rounded-2xl border-2 border-[#075B38] bg-emerald-50/70 p-6 flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                <div>
                    <p class="text-sm font-bold text-[#075B38]">Final Clearance Approved!</p>
                    <p class="text-xs text-slate-600">Proceed to pay your Tuition / School Fees to generate your
                        Matriculation Number.</p>
                </div>
                <a href="{{ route('applicant.payment', ['type' => \App\Enums\PaymentType::SCHOOL_FEES->value]) }}"
                   wire:navigate
                   class="inline-flex items-center justify-center rounded-xl bg-[#075B38] px-5 py-3 text-xs font-bold text-white shadow-sm hover:bg-[#06482E]">
                    Pay School Fees →
                </a>
            </div>
        @endif
    @endif
</div>
