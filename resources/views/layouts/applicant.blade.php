<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? config('university.name').' — Applicant Portal' }}</title>

    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <script src="https://cdn.tailwindcss.com"></script>
    @endif
</head>
<body class="bg-[#F7F8F5] text-slate-900 antialiased">

{{-- Top Navigation --}}
<header class="sticky top-0 z-30 border-b border-slate-200 bg-white">
    <div class="mx-auto flex max-w-7xl items-center justify-between px-4 py-3.5 sm:px-6 lg:px-8">
        <a href="{{ route('applicant.dashboard') }}" wire:navigate class="flex items-center gap-3">
            <img src="{{ asset(config('university.logo')) }}" alt="{{ config('university.name') }}"
                 class="h-11 w-auto object-contain">
            <div>
                <p class="text-base font-bold leading-none text-[#075B38]">{{ config('university.short_name') }}</p>
                <p class="mt-1 text-[10px] font-semibold uppercase tracking-[0.18em] text-slate-500">
                    Applicant Portal
                </p>
            </div>
        </a>

        <div class="flex items-center gap-4">
                <span class="hidden text-sm font-medium text-slate-600 sm:inline">
                    {{ auth()->user()->name }}
                </span>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit"
                        class="rounded-lg border border-slate-200 px-3.5 py-1.5 text-xs font-semibold text-slate-700 transition hover:border-red-200 hover:bg-red-50 hover:text-red-700">
                    Sign Out
                </button>
            </form>
        </div>
    </div>
</header>

{{-- Main Page Content --}}
<main class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
    {{ $slot }}
</main>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</body>
</html>
