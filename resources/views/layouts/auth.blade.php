<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? config('university.name') }}</title>

    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <script src="https://cdn.tailwindcss.com"></script>
    @endif
</head>
<body class="bg-[#F7F8F5] text-slate-900 antialiased">

<div class="min-h-screen bg-[#F7F8F5] lg:grid lg:grid-cols-2">

    {{-- Left branding panel --}}
    <div class="relative hidden lg:flex flex-col justify-between overflow-hidden bg-[#075B38] px-12 py-10 xl:px-20">

        {{-- Decorative circles --}}
        <div class="absolute -right-32 -top-32 h-96 w-96 rounded-full border border-white/10"></div>
        <div class="absolute -bottom-32 -left-32 h-96 w-96 rounded-full border border-white/10"></div>

        {{-- University Logo --}}
        <div class="relative z-10 flex items-center">
            <img src="{{ asset(config('university.logo')) }}"
                 alt="{{ config('university.name') }}"
                 class="h-24 w-auto object-contain">

            <div class="text-white -ml-1">
                <p class="text-2xl font-bold tracking-wide">{{ config('university.short_name') }}</p>
                <p class="text-xs font-semibold tracking-[0.2em] text-emerald-100">
                    {{ config('university.sub_name') }}
                </p>
                <p class="mt-2 text-[11px] font-medium italic tracking-wide text-[#E5C36A]">
                    {{ config('university.motto') }}
                </p>
            </div>
        </div>

        {{-- Dynamic Left Panel Content (Injected per page) --}}
        <div class="relative z-10 max-w-lg">
            {{ $brandingContent ?? '' }}
        </div>

        {{-- Left Panel Footer --}}
        <div class="relative z-10 border-t border-white/10 pt-6">
            <p class="text-sm text-emerald-100/70">
                {{ config('university.motto') }}
            </p>
            <p class="mt-1 text-xs text-emerald-100/50">
                © {{ date('Y') }} {{ config('university.name') }}. All rights reserved.
            </p>
        </div>
    </div>

    {{-- Right Form Panel --}}
    <div class="flex min-h-screen items-start justify-center px-5 py-10 sm:px-10 lg:px-12 lg:pt-12">
        <div class="w-full {{ $formMaxWidth ?? 'max-w-md' }}">

            {{-- Mobile Logo --}}
            <div class="mb-8 flex items-center justify-center gap-3 lg:hidden">
                <img src="{{ asset(config('university.logo')) }}"
                     alt="{{ config('university.name') }}"
                     class="h-16 w-auto">

                <div>
                    <p class="text-lg font-bold text-[#075B38]">{{ config('university.short_name') }}</p>
                    <p class="text-[10px] font-semibold tracking-widest text-slate-500">
                        {{ config('university.sub_name') }}
                    </p>
                    <p class="mt-1 text-[10px] italic text-[#B18A2D]">
                        {{ config('university.motto') }}
                    </p>
                </div>
            </div>

            {{-- Main Form Slot --}}
            {{ $slot }}

            {{-- Mobile Footer --}}
            <p class="mt-8 text-center text-xs text-slate-400 lg:hidden">
                © {{ date('Y') }} {{ config('university.name') }}. All rights reserved.
            </p>
        </div>
    </div>

</div>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

</body>
</html>
