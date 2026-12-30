<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? 'Bursary Portal — ' . config('university.name') }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-[#F6F8F6] text-slate-900 antialiased">
<header class="sticky top-0 z-30 bg-[#075B38] text-white shadow-sm">
    <div class="mx-auto flex max-w-7xl items-center justify-between px-4 py-3.5 sm:px-6 lg:px-8">
        <div class="flex items-center gap-6">
            <a href="{{ route('bursary.dashboard') }}" wire:navigate class="flex items-center gap-3">
                <img src="{{ asset(config('university.logo')) }}" alt="Logo"
                     class="h-9 w-9 rounded-lg bg-white p-1 object-contain">
                <div>
                    <p class="text-sm font-bold leading-none">{{ config('university.short_name') }} Bursary</p>
                    <p class="mt-1 text-[10px] uppercase tracking-widest text-[#E5C36A]">Finance & Revenue Control</p>
                </div>
            </a>

            <nav class="hidden items-center gap-2 sm:flex text-xs font-bold">
                <a href="{{ route('bursary.dashboard') }}" wire:navigate
                   class="rounded-lg px-3 py-1.5 hover:bg-white/10">Dashboard</a>
                <a href="{{ route('bursary.remittances') }}" wire:navigate
                   class="rounded-lg px-3 py-1.5 hover:bg-white/10">Remittances</a>
                <a href="{{ route('bursary.reports') }}" wire:navigate class="rounded-lg px-3 py-1.5 hover:bg-white/10">Summary
                    Reports</a>
                @if (auth()->user()?->role === \App\Enums\UserRole::SUPER_ADMIN)
                    <a href="{{ route('staff.applications.index') }}" wire:navigate
                       class="rounded-lg px-3 py-1.5 hover:bg-white/10">Admissions Queue</a>
                @endif
            </nav>
        </div>

        <div class="flex items-center gap-3 text-xs">
            <span class="font-semibold">{{ auth()->user()?->name }}</span>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit"
                        class="rounded-lg border border-white/20 px-3 py-1.5 font-semibold hover:bg-white/10">Sign Out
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
