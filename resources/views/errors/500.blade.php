<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Something Went Wrong (500) — {{ config('app.name', 'University ERP') }}</title>
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <script src="https://cdn.tailwindcss.com"></script>
    @endif
</head>
<body class="min-h-screen bg-slate-50 text-slate-800 antialiased flex items-center justify-center p-4">
<div
    class="w-full max-w-lg rounded-3xl border border-slate-200 bg-white p-8 shadow-xl shadow-slate-200/60 text-center space-y-6">
    {{-- Server Alert Icon --}}
    <div
        class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-red-50 border border-red-200 text-red-600">
        <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor"
             stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round"
                  d="M12 9v2m0 4h.01M10.29 3.86l-7.5 13A1 1 0 003.65 18h16.7a1 1 0 00.86-1.5l-7.5-13a1 1 0 00-1.72 0z"/>
        </svg>
    </div>

    {{-- Badge & Heading --}}
    <div class="space-y-2">
            <span
                class="inline-flex items-center gap-1.5 rounded-full bg-red-50 px-3 py-1 text-[11px] font-extrabold uppercase tracking-wider text-red-700 border border-red-200">
                Error 500 • Server Error
            </span>
        <h1 class="text-2xl font-extrabold text-slate-900">
            Unexpected System Error
        </h1>
        <p class="text-sm text-slate-600 leading-relaxed">
            Something went wrong while processing your request. Our technical team has logged this issue—please try
            again in a moment.
        </p>
    </div>

    {{-- Timestamp Reference --}}
    <div class="rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3 text-xs text-slate-500">
        Reference Time: <strong class="font-mono text-slate-700">{{ now()->format('Y-m-d H:i:s T') }}</strong>
    </div>

    {{-- Action Buttons --}}
    <div class="flex flex-col sm:flex-row items-center justify-center gap-3 pt-2">
        <button type="button" onclick="window.location.reload()"
                class="w-full sm:w-auto rounded-xl border border-slate-200 bg-white px-5 py-2.5 text-xs font-bold text-slate-700 hover:bg-slate-50 transition">
            ↻ Retry Request
        </button>

        <a href="{{ url('/') }}"
           class="w-full sm:w-auto rounded-xl bg-[#075B38] px-5 py-2.5 text-xs font-bold text-white shadow-sm hover:bg-[#06482E] transition">
            Return to Portal Home
        </a>
    </div>
</div>
</body>
</html>
