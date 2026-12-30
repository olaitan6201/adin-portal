<x-slot:formMaxWidth>max-w-md</x-slot:formMaxWidth>

<x-slot:brandingContent>
    <div class="flex flex-wrap items-center gap-2.5">
        <span
            class="inline-flex items-center rounded-full border border-[#D9B75B]/40 bg-[#D9B75B]/10 px-4 py-2 text-xs font-semibold tracking-wider text-[#F1D98D]">
            YOUR DIGITAL CAMPUS · SINGLE SIGN-ON
        </span>
    </div>

    <h1 class="mt-6 text-4xl font-bold leading-tight text-white xl:text-5xl">
        Learning has no boundaries.
        <span class="text-[#E5C36A]">Your journey continues here.</span>
    </h1>

    <p class="mt-5 max-w-md text-base leading-7 text-emerald-50/80">
        Sign in once to access your {{ config('university.name') }} ecosystem—including the
        <strong class="text-white">E-Portal</strong>, <strong class="text-white">Virtual LMS</strong>, and
        <strong class="text-white">Digital E-Library</strong> from one convenient account.
    </p>

    {{-- Portal Features --}}
    <div class="mt-10 grid grid-cols-2 gap-4">
        <div class="rounded-2xl border border-white/10 bg-white/5 p-4">
            <div class="mb-2.5 flex h-9 w-9 items-center justify-center rounded-xl bg-[#D9B75B]/15 text-[#E5C36A]">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                          d="M4 19.5A2.5 2.5 0 016.5 17H20M4 19.5V4.5A2.5 2.5 0 016.5 2H20v19H6.5A2.5 2.5 0 014 18.5z"/>
                </svg>
            </div>
            <p class="font-semibold text-white">Academic Access</p>
            <p class="mt-1 text-xs leading-5 text-emerald-100/70">Access E-Portal, LMS &amp; E-Library.</p>
        </div>

        <div class="rounded-2xl border border-white/10 bg-white/5 p-4">
            <div class="mb-2.5 flex h-9 w-9 items-center justify-center rounded-xl bg-[#D9B75B]/15 text-[#E5C36A]">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                          d="M9 12l2 2 4-4m5-2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>
            <p class="font-semibold text-white">Track Progress</p>
            <p class="mt-1 text-xs leading-5 text-emerald-100/70">Monitor your academic journey.</p>
        </div>

        <div class="rounded-2xl border border-white/10 bg-white/5 p-4">
            <div class="mb-2.5 flex h-9 w-9 items-center justify-center rounded-xl bg-[#D9B75B]/15 text-[#E5C36A]">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                          d="M12 6v6l4 2m5-2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>
            <p class="font-semibold text-white">Anytime Access</p>
            <p class="mt-1 text-xs leading-5 text-emerald-100/70">Learn at your convenience.</p>
        </div>

        <div class="rounded-2xl border border-white/10 bg-white/5 p-4">
            <div class="mb-2.5 flex h-9 w-9 items-center justify-center rounded-xl bg-[#D9B75B]/15 text-[#E5C36A]">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                          d="M17 20h5v-2a4 4 0 00-5-3.87M9 20H2v-2a4 4 0 017.75-1.3M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a3 3 0 11-6 0 3 3 0 016 0z"/>
                </svg>
            </div>
            <p class="font-semibold text-white">Student Support</p>
            <p class="mt-1 text-xs leading-5 text-emerald-100/70">Stay connected with the university.</p>
        </div>
    </div>
</x-slot:brandingContent>

<div>
    {{-- Login Heading --}}
    <div class="mb-6">
        @php
            $serviceLabels = [
                'eportal'  => 'University E-Portal',
                'lms'      => 'LMS Virtual Classroom',
                'elibrary' => 'Digital E-Library',
            ];
            $requestedService = request()->query('service');
            $targetPlatform = $serviceLabels[$requestedService] ?? null;
        @endphp

        <div class="flex items-center justify-between">
            <span class="text-xs font-bold uppercase tracking-[0.18em] text-[#B18A2D]">
                {{ $targetPlatform ? "Single Sign-On · {$targetPlatform}" : 'Welcome Back' }}
            </span>

            <a href="{{ route('home') }}" wire:navigate
               class="text-xs font-semibold text-slate-500 transition hover:text-[#075B38]">
                ← Home
            </a>
        </div>

        <h2 class="mt-2 text-3xl font-bold tracking-tight text-slate-900">
            Sign in to your portal
        </h2>

        <p class="mt-1 text-sm leading-6 text-slate-500">
            Access your {{ config('university.short_name') }} account across E-Portal, LMS, and E-Library.
        </p>
    </div>

    {{-- Login Form --}}
    <form wire:submit="login" class="space-y-4">
        <div>
            <label for="identifier" class="mb-1.5 block text-sm font-semibold text-slate-700">
                Email, Application No., or Matriculation No.
            </label>
            <input id="identifier" wire:model="identifier" type="text" autocomplete="username"
                   placeholder="e.g., name@email.com, ADIN-2026-00001 or ADIN/26/CSC/0001"
                   class="w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-900 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-[#075B38] focus:ring-4 focus:ring-[#075B38]/10">
            @error('identifier') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
        </div>

        <div>
            <label for="password" class="mb-1.5 block text-sm font-semibold text-slate-700">Password</label>
            <input wire:model="password" id="password" type="password" required autocomplete="current-password"
                   placeholder="Enter your password"
                   class="block w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-900 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-[#075B38] focus:ring-4 focus:ring-[#075B38]/10">
        </div>

        <button type="submit" wire:loading.attr="disabled"
                class="group flex w-full items-center justify-center gap-2 rounded-xl bg-[#075B38] px-5 py-3.5 text-sm font-bold text-white shadow-lg shadow-[#075B38]/15 transition duration-200 hover:bg-[#06482E] hover:shadow-xl focus:outline-none focus:ring-4 focus:ring-[#075B38]/20 disabled:cursor-not-allowed disabled:opacity-60">
            <span wire:loading.remove wire:target="login">Sign In to Portal</span>
            <span wire:loading wire:target="login">Signing In...</span>
            <svg wire:loading.remove wire:target="login" class="h-4 w-4 transition-transform group-hover:translate-x-1"
                 fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
            </svg>
        </button>
    </form>

    {{-- Registration Link & Support --}}
    @php
        $waLoginMessage = urlencode("Hello " . config('university.short_name') . " Support, I need help accessing my portal.");
    @endphp

    <div class="mt-6 space-y-3 border-t border-slate-200 pt-5 text-center">
        <p class="text-sm text-slate-600">
            New applicant?
            <a href="{{ route('register') }}" wire:navigate class="font-bold text-[#075B38] hover:text-[#B18A2D]">
                Start your application
            </a>
        </p>

        <div>
            <p class="text-xs text-slate-500">Having trouble accessing your account?</p>
            <a href="https://wa.me/{{ config('university.support.whatsapp') }}?text={{ $waLoginMessage }}"
               target="_blank" rel="noopener noreferrer"
               class="mt-1 inline-flex items-center gap-1.5 text-sm font-semibold text-[#075B38] hover:underline">
                Contact Portal Support →
            </a>
        </div>
    </div>
</div>
