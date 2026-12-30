<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Page Not Found (404) — {{ config('app.name', 'University ERP') }}</title>
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <script src="https://cdn.tailwindcss.com"></script>
    @endif
</head>
<body class="min-h-screen bg-slate-50 text-slate-800 antialiased flex items-center justify-center p-4">
@php
    $user = auth()->user();
    $roleValue = $user?->role instanceof \BackedEnum ? $user->role->value : (string) ($user?->role ?? 'guest');

    $dashboardRoute = match ($roleValue) {
        'super_admin', 'admin'          => route('admin.dashboard'),
        'bursary'                       => route('bursary.dashboard'),
        'registry', 'admission_support' => route('staff.applications.index'),
        default                         => url('/'),
    };
@endphp

<div class="w-full max-w-lg rounded-3xl border border-slate-200 bg-white p-8 shadow-xl shadow-slate-200/60 text-center space-y-6">
    {{-- Search / Compass Icon --}}
    <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-emerald-50 border border-emerald-200 text-[#075B38]">
        <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m0 0A7.5 7.5 0 103.5 10.5a7.5 7.5 0 0013.15 6.15z" />
        </svg>
    </div>

    {{-- Badge & Heading --}}
    <div class="space-y-2">
            <span class="inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-3 py-1 text-[11px] font-extrabold uppercase tracking-wider text-slate-700 border border-slate-200">
                Error 404 • Page Not Found
            </span>
        <h1 class="text-2xl font-extrabold text-slate-900">
            We Couldn't Find That Page
        </h1>
        <p class="text-sm text-slate-600 leading-relaxed">
            The link you followed may be broken, outdated, or the record may have been removed.
        </p>
    </div>

    {{-- Action Buttons --}}
    <div class="flex flex-col sm:flex-row items-center justify-center gap-3 pt-2">
        <button type="button" onclick="window.history.length > 1 ? window.history.back() : window.close()"
                class="w-full sm:w-auto rounded-xl border border-slate-200 bg-white px-5 py-2.5 text-xs font-bold text-slate-700 hover:bg-slate-50 transition">
            ← Go Back
        </button>

        <a href="{{ $dashboardRoute }}"
           class="w-full sm:w-auto rounded-xl bg-[#075B38] px-5 py-2.5 text-xs font-bold text-white shadow-sm hover:bg-[#06482E] transition">
            {{ $user ? 'Return to My Dashboard' : 'Go to Home' }}
        </a>
    </div>
</div>
</body>
</html>
