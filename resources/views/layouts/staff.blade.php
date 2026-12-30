<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? 'Staff Workbench — ' . config('university.name') }}</title>

    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <script src="https://cdn.tailwindcss.com"></script>
    @endif
</head>
<body class="bg-[#F4F6F4] text-slate-900 antialiased">

<header class="sticky top-0 z-30 border-b border-slate-200 bg-[#075B38] text-white">
    <div class="mx-auto flex max-w-7xl items-center justify-between px-4 py-3.5 sm:px-6 lg:px-8">
        <div class="flex items-center gap-6">
            <a href="{{ route('staff.applications.index') }}" wire:navigate class="flex items-center gap-3">
                <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-white p-1">
                    <img src="{{ asset(config('university.logo')) }}" alt="{{ config('university.name') }}"
                         class="h-full w-auto object-contain">
                </div>
                <div>
                    <p class="text-sm font-bold leading-none">{{ config('university.short_name') }} Registry</p>
                    <p class="mt-1 text-[10px] font-semibold uppercase tracking-[0.18em] text-[#E5C36A]">
                        Admissions & Clearance Workbench
                    </p>
                </div>
            </a>

            <nav class="hidden items-center gap-4 text-xs font-semibold md:flex">
                <a href="{{ route('staff.applications.index') }}" wire:navigate
                   class="rounded-lg bg-white/10 px-3 py-1.5 text-white hover:bg-white/20">
                    Applications Queue
                </a>
            </nav>
        </div>

        <div class="flex items-center gap-4">
            <div class="hidden text-right sm:block">
                <p class="text-xs font-bold">{{ auth()->user()->name }}</p>
                <p class="text-[10px] uppercase tracking-wider text-emerald-200">{{ auth()->user()->role->value }}</p>
            </div>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit"
                        class="rounded-lg border border-white/20 px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-white/10">
                    Sign Out
                </button>
            </form>
        </div>
    </div>
</header>

<main class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
    {{ $slot }}
</main>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</body>
</html>
