<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Access Restricted (403) — {{ config('app.name', 'University ERP') }}</title>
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
        'super_admin', 'admin' => route('admin.dashboard'),
        'bursary'              => route('bursary.dashboard'),
        'registry', 'admission_support' => route('staff.applications.index'),
        'applicant'              => route('applicant.dashboard'),
        'student'              => route('student.dashboard'),
        default                => url('/'),
    };

    $customMessage = $exception->getMessage() ?: 'Your role does not have permission to access this module.';
@endphp

<div
    class="w-full max-w-lg rounded-3xl border border-slate-200 bg-white p-8 shadow-xl shadow-slate-200/60 text-center space-y-6">
    <div
        class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-amber-50 border border-amber-200 text-amber-600">
        <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor"
             stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round"
                  d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
        </svg>
    </div>

    <div class="space-y-2">
            <span
                class="inline-flex items-center gap-1.5 rounded-full bg-red-50 px-3 py-1 text-[11px] font-extrabold uppercase tracking-wider text-red-700 border border-red-200">
                Error 403 • Access Restricted
            </span>
        <h1 class="text-2xl font-extrabold text-slate-900">
            Permission Required
        </h1>
        <p class="text-sm text-slate-600 leading-relaxed">
            {{ $customMessage }}
        </p>
    </div>

    @if ($user)
        <div
            class="rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3 text-xs text-slate-600 flex items-center justify-between">
            <div class="text-left">
                <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-400">Signed in as</span>
                <strong class="text-slate-800">{{ $user->name }}</strong>
            </div>
            <span class="rounded-lg bg-emerald-100 px-2.5 py-1 text-[10px] font-extrabold uppercase text-[#075B38]">
                    {{ str_replace('_', ' ', $roleValue) }}
                </span>
        </div>
    @endif

    <div class="flex flex-col sm:flex-row items-center justify-center gap-3 pt-2">
        <button type="button" onclick="window.history.length > 1 ? window.history.back() : window.close()"
                class="w-full sm:w-auto rounded-xl border border-slate-200 bg-white px-5 py-2.5 text-xs font-bold text-slate-700 hover:bg-slate-50 transition">
            ← Go Back
        </button>

        <a href="{{ $dashboardRoute }}"
           class="w-full sm:w-auto rounded-xl bg-[#075B38] px-5 py-2.5 text-xs font-bold text-white shadow-sm hover:bg-[#06482E] transition">
            Return to My Dashboard
        </a>
    </div>

    <p class="text-[11px] text-slate-400">
        Need access to this module? Contact the Super Administrator to update your role permissions.
    </p>
</div>
</body>
</html>
