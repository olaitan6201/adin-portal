<x-slot:formMaxWidth>max-w-xl</x-slot:formMaxWidth>

<x-slot:brandingContent>
    <span
        class="inline-flex items-center rounded-full border border-[#D9B75B]/40 bg-[#D9B75B]/10 px-4 py-2 text-xs font-semibold tracking-wider text-[#F1D98D]">
        ADMISSIONS OPEN · {{ $currentSessionName }}
    </span>

    <h1 class="mt-8 text-4xl font-bold leading-tight text-white xl:text-5xl">
        Your future begins with
        <span class="text-[#E5C36A]">a single step.</span>
    </h1>

    <p class="mt-6 max-w-md text-base leading-7 text-emerald-50/80">
        Begin your academic journey with {{ config('university.name') }}.
        Access flexible, innovative and career-focused education
        designed for your future.
    </p>

    @php
        $steps = [
            ['num' => '01', 'title' => 'Create your account', 'desc' => 'Register with your email and phone number.'],
            ['num' => '02', 'title' => 'Complete your application', 'desc' => 'Provide your personal and academic details.'],
            ['num' => '03', 'title' => 'Upload your documents', 'desc' => 'Submit your required academic credentials.'],
            ['num' => '04', 'title' => 'Track your admission', 'desc' => 'Follow your application until a decision is made.'],
        ];
    @endphp

    <div class="mt-12 space-y-7">
        @foreach ($steps as $step)
            <div class="flex items-start gap-4">
                <div
                    class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-white/10 text-sm font-bold text-[#E5C36A]">
                    {{ $step['num'] }}
                </div>
                <div>
                    <p class="font-semibold text-white">{{ $step['title'] }}</p>
                    <p class="mt-1 text-sm text-emerald-100/70">{{ $step['desc'] }}</p>
                </div>
            </div>
        @endforeach
    </div>
</x-slot:brandingContent>

<div>
    {{-- Back to Landing Page --}}
    <div class="mb-5">
        <a href="{{ route('home') }}" wire:navigate
           class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-500 transition hover:text-[#075B38]">
            ← Back to Home
        </a>
    </div>

    {{-- Heading --}}
    <div class="mb-8">
        <span class="text-xs font-bold uppercase tracking-[0.18em] text-[#B18A2D]">
            Admissions · {{ $currentSessionName }}
        </span>

        <h2 class="mt-3 text-3xl font-bold tracking-tight text-slate-900">
            Create your account
        </h2>

        <p class="mt-2 text-sm leading-6 text-slate-500">
            Welcome to {{ config('university.name') }}. Enter your details below
            to begin your application.
        </p>
    </div>

    <form wire:submit="register" class="space-y-5">
        {{-- Names --}}
        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
            <div>
                <label for="first_name" class="mb-2 block text-sm font-semibold text-slate-700">First Name</label>
                <input wire:model="first_name" id="first_name" type="text" required autofocus autocomplete="given-name"
                       placeholder="Enter first name"
                       class="block w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-900 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-[#075B38] focus:ring-4 focus:ring-[#075B38]/10">
                @error('first_name') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
            </div>

            <div>
                <label for="last_name" class="mb-2 block text-sm font-semibold text-slate-700">Surname (Last
                    Name)</label>
                <input wire:model="last_name" id="last_name" type="text" required autocomplete="family-name"
                       placeholder="Enter surname"
                       class="block w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-900 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-[#075B38] focus:ring-4 focus:ring-[#075B38]/10">
                @error('last_name') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
            </div>
        </div>

        {{-- Email --}}
        <div>
            <label for="email" class="mb-2 block text-sm font-semibold text-slate-700">Email Address</label>
            <input wire:model="email" id="email" type="email" required autocomplete="email"
                   placeholder="you@example.com"
                   class="block w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm shadow-sm outline-none transition placeholder:text-slate-400 focus:border-[#075B38] focus:ring-4 focus:ring-[#075B38]/10">
            @error('email') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
        </div>

        {{-- Phone --}}
        <div>
            <label for="phone" class="mb-2 block text-sm font-semibold text-slate-700">
                Phone Number <span class="font-normal text-slate-400">(WhatsApp preferred)</span>
            </label>
            <input wire:model="phone" id="phone" type="tel" required autocomplete="tel"
                   placeholder="08012345678"
                   class="block w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm shadow-sm outline-none transition placeholder:text-slate-400 focus:border-[#075B38] focus:ring-4 focus:ring-[#075B38]/10">
            @error('phone') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
        </div>

        {{-- Passwords --}}
        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
            <div>
                <label for="password" class="mb-2 block text-sm font-semibold text-slate-700">Create Password</label>
                <input wire:model="password" id="password" type="password" required autocomplete="new-password"
                       placeholder="Enter password"
                       class="block w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm shadow-sm outline-none transition placeholder:text-slate-400 focus:border-[#075B38] focus:ring-4 focus:ring-[#075B38]/10">
                @error('password') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
            </div>

            <div>
                <label for="password_confirmation" class="mb-2 block text-sm font-semibold text-slate-700">Confirm
                    Password</label>
                <input wire:model="password_confirmation" id="password_confirmation" type="password" required
                       autocomplete="new-password"
                       placeholder="Confirm password"
                       class="block w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm shadow-sm outline-none transition placeholder:text-slate-400 focus:border-[#075B38] focus:ring-4 focus:ring-[#075B38]/10">
            </div>
        </div>

        {{-- Submit --}}
        <button type="submit" wire:loading.attr="disabled"
                class="group flex w-full items-center justify-center gap-2 rounded-xl bg-[#075B38] px-5 py-3.5 text-sm font-bold text-white shadow-lg shadow-[#075B38]/15 transition duration-200 hover:bg-[#06482E] hover:shadow-xl focus:outline-none focus:ring-4 focus:ring-[#075B38]/20 disabled:cursor-not-allowed disabled:opacity-60">
            <span wire:loading.remove wire:target="register">Create Account &amp; Continue</span>
            <span wire:loading wire:target="register">Creating Account...</span>
            <svg wire:loading.remove wire:target="register"
                 class="h-4 w-4 transition-transform group-hover:translate-x-1" fill="none" viewBox="0 0 24 24"
                 stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
            </svg>
        </button>
    </form>

    {{-- Footer --}}
    <div class="mt-8 space-y-5 border-t border-slate-200 pt-6">
        <p class="text-center text-sm text-slate-600">
            Already started an application?
            <a href="{{ route('login') }}" wire:navigate class="font-bold text-[#075B38] hover:text-[#B18A2D]">Sign
                In</a>
        </p>

        @php
            $waMessage = urlencode("Hello " . config('university.short_name') . " Admissions Support, I need help creating my applicant account.");
        @endphp

        <div class="rounded-xl border border-emerald-100 bg-emerald-50/70 p-4">
            <div class="flex items-start gap-3">
                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-white text-[#075B38]">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                              d="M8 10h.01M12 10h.01M16 10h.01M9 16H5l-2 3V5a2 2 0 012-2h14a2 2 0 012 2v9a2 2 0 01-2 2h-6l-4 3v-3z"/>
                    </svg>
                </div>

                <div>
                    <p class="text-sm font-bold text-slate-800">Need assistance?</p>
                    <p class="mt-1 text-xs leading-5 text-slate-600">
                        Our admissions team is available to help you with your registration.
                    </p>
                    <a href="https://wa.me/{{ config('university.support.whatsapp') }}?text={{ $waMessage }}"
                       target="_blank" rel="noopener noreferrer"
                       class="mt-2 inline-flex items-center gap-1 text-xs font-bold text-[#075B38] hover:underline">
                        Chat with Admissions Support →
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
