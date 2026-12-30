<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ config('university.name', 'ADIN Open University') }} ({{ config('university.short_name', 'ADIN-OU') }}) —
        Educate. Innovate. Inspire.</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap"
          rel="stylesheet">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Inter', 'sans-serif'],
                    },
                    colors: {
                        adin: {
                            green: '#075B38',
                            dark: '#06482E',
                            light: '#0A7548',
                            gold: '#E5C36A',
                            amber: '#D9B75B',
                            bronze: '#B18A2D',
                            cream: '#F1D98D',
                            bg: '#F7F8F5',
                        }
                    }
                }
            }
        }
    </script>
    <style>
        ::-webkit-scrollbar {
            width: 8px;
        }

        ::-webkit-scrollbar-track {
            background: #F7F8F5;
        }

        ::-webkit-scrollbar-thumb {
            background: #CBD5E1;
            border-radius: 9999px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: #075B38;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(8px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .animate-fade-in {
            animation: fadeIn 0.35s ease-out forwards;
        }
    </style>
</head>
<body class="bg-[#F7F8F5] text-slate-900 antialiased selection:bg-[#075B38] selection:text-[#F1D98D]">

@php
    $shortName   = config('university.short_name', 'ADIN-OU');
    $fullName    = config('university.name', 'ADIN Open University');
    $waPhone     = config('university.support.whatsapp', '2348000000000');
    $sessionName = $currentSessionName ?? '2026/2027';
    $waAdmissions = urlencode("Hello {$shortName} Admissions Support, I need help creating my applicant account.");
    $waPortal     = urlencode("Hello {$shortName} Support, I need help accessing my portal.");
@endphp

    <!-- Top Announcement & SSO Ecosystem Strip -->
<div class="bg-[#06482E] px-4 py-2 text-xs font-medium text-emerald-50 border-b border-white/10">
    <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-2">
        <div class="flex flex-wrap items-center gap-2">
                <span
                    class="rounded-full bg-[#D9B75B]/20 px-2.5 py-0.5 text-[11px] font-bold uppercase tracking-wider text-[#F1D98D]">
                    Admissions Open · {{ $sessionName }}
                </span>
            <span>Undergraduate &amp; Postgraduate Open Distance Learning programmes.</span>
            <a href="{{ route('register') }}" wire:navigate
               class="font-bold text-[#E5C36A] underline decoration-[#E5C36A]/50 underline-offset-4 hover:text-white transition">
                Create Account &amp; Apply →
            </a>
        </div>
    </div>
</div>

<!-- Sticky Header Navigation -->
<header class="sticky top-0 z-40 border-b border-slate-200/80 bg-[#F7F8F5]/95 backdrop-blur-md">
    <div class="mx-auto flex max-w-7xl items-center justify-between px-4 py-3.5 sm:px-6 lg:px-8">
        <!-- Brand Crest & Identity -->
        <a href="#home" class="flex items-center gap-3 group">
            <img src="{{ asset(config('university.logo')) }}"
                 alt="{{ config('university.name') }}"
                 class="h-12 w-auto object-contain">
            <div>
                <div class="flex items-center gap-1.5">
                    <span class="text-xl font-extrabold tracking-tight text-[#075B38]">{{ $shortName }}</span>
                    <span
                        class="hidden sm:inline-block rounded bg-[#D9B75B]/20 px-1.5 py-0.5 text-[10px] font-bold text-[#B18A2D]">NUC-ACCREDICTED</span>
                </div>
                <p class="text-[10px] font-bold uppercase tracking-[0.18em] text-slate-600">{{ $fullName }}</p>
                <p class="text-[10px] italic font-medium text-[#B18A2D]">Educate. Innovate. Inspire.</p>
            </div>
        </a>

        <!-- Desktop Navigation -->
        <nav class="hidden lg:flex items-center gap-7 text-sm font-semibold text-slate-700">
            <a href="#home" class="text-[#075B38] transition hover:text-[#075B38]">Home</a>
            <a href="#admissions" class="transition hover:text-[#075B38]">How to Apply</a>
            <a href="#faq" class="transition hover:text-[#075B38]">Support &amp; FAQ</a>
        </nav>

        <!-- Action Buttons -->
        <div class="hidden sm:flex items-center gap-3">
            @auth
                <a href="{{ url('/student/dashboard') }}" wire:navigate
                   class="inline-flex items-center gap-2 rounded-xl bg-[#075B38] px-5 py-2.5 text-sm font-bold text-white shadow-md shadow-[#075B38]/15 transition hover:bg-[#06482E]">
                    <span>Go to My Dashboard</span>
                    <svg class="h-4 w-4 text-[#E5C36A]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                    </svg>
                </a>
            @else
                <a href="{{ route('login') }}" wire:navigate
                   class="inline-flex items-center gap-2 rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-bold text-slate-800 shadow-sm transition hover:border-[#075B38] hover:text-[#075B38]">
                    <svg class="h-4 w-4 text-[#075B38]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1"/>
                    </svg>
                    Sign In
                </a>
                <a href="{{ route('register') }}" wire:navigate
                   class="inline-flex items-center gap-2 rounded-xl bg-[#075B38] px-4 py-2.5 text-sm font-bold text-white shadow-md shadow-[#075B38]/15 transition hover:bg-[#06482E]">
                    Start Application
                    <svg class="h-4 w-4 text-[#E5C36A]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                    </svg>
                </a>
            @endauth
        </div>

        <!-- Mobile Menu Button -->
        <button id="mobile-menu-btn" onclick="toggleMobileMenu()" aria-label="Toggle Menu"
                class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white p-2.5 text-slate-700 lg:hidden hover:bg-slate-50">
            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
            </svg>
        </button>
    </div>

    <!-- Mobile Drawer -->
    <div id="mobile-menu" class="hidden border-t border-slate-200 bg-white px-4 pt-3 pb-6 lg:hidden">
        <div class="flex flex-col space-y-2.5 text-sm font-semibold text-slate-700">
            <a href="#home" onclick="toggleMobileMenu()"
               class="rounded-lg px-3 py-2 hover:bg-[#F7F8F5] hover:text-[#075B38]">Home</a>
            <a href="#admissions" onclick="toggleMobileMenu()"
               class="rounded-lg px-3 py-2 hover:bg-[#F7F8F5] hover:text-[#075B38]">How to Apply</a>
            <a href="#faq" onclick="toggleMobileMenu()"
               class="rounded-lg px-3 py-2 hover:bg-[#F7F8F5] hover:text-[#075B38]">Support &amp; FAQ</a>
        </div>
        <div class="mt-4 grid grid-cols-2 gap-3 border-t border-slate-100 pt-4">
            @auth
                <a href="{{ url('/dashboard') }}" wire:navigate
                   class="col-span-2 rounded-xl bg-[#075B38] py-2.5 text-center text-sm font-bold text-white">
                    Go to My Dashboard →
                </a>
            @else
                <a href="{{ route('login') }}" wire:navigate
                   class="rounded-xl border border-slate-300 bg-white py-2.5 text-center text-sm font-bold text-slate-800">
                    Sign In
                </a>
                <a href="{{ route('register') }}" wire:navigate
                   class="rounded-xl bg-[#075B38] py-2.5 text-center text-sm font-bold text-white">
                    Start Application
                </a>
            @endauth
        </div>
    </div>
</header>

<!-- MAIN CONTENT -->
<main id="home">

    <!-- HERO SECTION -->
    <section class="relative overflow-hidden bg-[#075B38] py-16 sm:py-24 lg:py-5">
        <div
            class="pointer-events-none absolute -right-32 -top-32 h-[28rem] w-[28rem] rounded-full border border-white/10"></div>
        <div
            class="pointer-events-none absolute -right-16 -top-16 h-[20rem] w-[20rem] rounded-full border border-[#D9B75B]/15"></div>
        <div
            class="pointer-events-none absolute -bottom-40 -left-32 h-[30rem] w-[30rem] rounded-full border border-white/10"></div>

        <div class="relative z-10 mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="grid items-center gap-12 lg:grid-cols-12">
                <!-- Left Copy -->
                <div class="lg:col-span-7">
                        <span
                            class="inline-flex items-center gap-2 rounded-full border border-[#D9B75B]/40 bg-[#D9B75B]/10 px-4 py-2 text-xs font-semibold tracking-wider text-[#F1D98D]">
                            <span class="h-2 w-2 rounded-full bg-[#E5C36A] animate-pulse"></span>
                            YOUR DIGITAL CAMPUS
                        </span>

                    <h1 class="mt-7 text-4xl font-extrabold leading-[1.15] tracking-tight text-white sm:text-5xl xl:text-6xl">
                        Learning has no boundaries.
                        <span class="block mt-1 text-[#E5C36A]">Your journey continues here.</span>
                    </h1>

                    <p class="mt-6 max-w-2xl text-base leading-7 text-emerald-50/85 sm:text-lg">
                        Begin your academic journey with {{ $fullName }} or sign in once to move seamlessly across the
                        <strong class="text-white">E-Portal</strong>, <strong class="text-white">Virtual LMS</strong>,
                        and <strong class="text-white">Digital E-Library</strong>.
                    </p>

                    <!-- Primary & Secondary CTAs -->
                    <div class="mt-9 flex flex-col gap-4 sm:flex-row sm:items-center">
                        <a href="{{ route('register') }}" wire:navigate
                           class="group inline-flex items-center justify-center gap-2.5 rounded-xl bg-[#E5C36A] px-7 py-4 text-sm font-extrabold text-[#06482E] shadow-xl shadow-black/20 transition hover:bg-[#F1D98D]">
                            Create Account &amp; Apply
                            <svg class="h-4 w-4 transition-transform group-hover:translate-x-1" fill="none"
                                 viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2"
                                      d="M9 5l7 7-7 7"/>
                            </svg>
                        </a>

                        <a href="#sso-ecosystem"
                           class="inline-flex items-center justify-center gap-2 rounded-xl border border-white/25 bg-white/10 px-7 py-4 text-sm font-bold text-white backdrop-blur-sm transition hover:bg-white/15">
                            Launch Digital Platforms
                        </a>
                    </div>

                    <!-- Quick Metrics Row -->
                    <div class="mt-12 grid grid-cols-2 gap-4 border-t border-white/15 pt-8 sm:grid-cols-4">
                        <div>
                            <p class="text-2xl font-extrabold text-white">100%</p>
                            <p class="mt-1 text-xs font-medium text-emerald-100/75">Flexible Online Learning</p>
                        </div>
                        <div>
                            <p class="text-2xl font-extrabold text-[#E5C36A]">24/7</p>
                            <p class="mt-1 text-xs font-medium text-emerald-100/75">LMS &amp; E-Library</p>
                        </div>
                        <div>
                            <p class="text-2xl font-extrabold text-white">Zero</p>
                            <p class="mt-1 text-xs font-medium text-emerald-100/75">Academic Delays</p>
                        </div>
                    </div>
                </div>

                <div class="lg:col-span-5">
                    <div
                        class="rounded-3xl border border-white/15 bg-white/10 p-6 backdrop-blur-md sm:p-8 shadow-2xl space-y-6">
                        <div class="flex items-center justify-between border-b border-white/10 pb-4">
                            <div>
                                <span class="text-[11px] font-bold uppercase tracking-[0.18em] text-[#E5C36A]">Unified Campus Gateway</span>
                            </div>
                        </div>
                        <div class="space-y-3">
                            <a href="{{ route('login', ['service' => 'eportal']) }}" wire:navigate
                               class="group flex items-center justify-between rounded-2xl border border-white/15 bg-[#06482E]/85 p-4 transition hover:border-[#E5C36A] hover:bg-[#06482E]">
                                <div class="flex items-center gap-3.5">
                                    <div
                                        class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-[#D9B75B]/20 text-[#E5C36A]">
                                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                                  d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                                        </svg>
                                    </div>
                                    <div>
                                        <p class="text-sm font-bold text-white group-hover:text-[#E5C36A]">Student &amp;
                                            Staff E-Portal</p>
                                        <p class="text-xs text-emerald-100/75">Admissions, Course Registration, Fees
                                            &amp; Results</p>
                                    </div>
                                </div>
                                <span
                                    class="text-sm font-bold text-[#E5C36A] transition-transform group-hover:translate-x-1">→</span>
                            </a>

                            <a href="{{ route('login', ['service' => 'lms']) }}" wire:navigate
                               class="group flex items-center justify-between rounded-2xl border border-white/15 bg-[#06482E]/85 p-4 transition hover:border-[#E5C36A] hover:bg-[#06482E]">
                                <div class="flex items-center gap-3.5">
                                    <div
                                        class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-[#D9B75B]/20 text-[#E5C36A]">
                                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                                  d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                                        </svg>
                                    </div>
                                    <div>
                                        <p class="text-sm font-bold text-white group-hover:text-[#E5C36A]">Learning
                                            Management System (LMS)</p>
                                        <p class="text-xs text-emerald-100/75">Virtual Lectures, Courseware, TMAs &amp;
                                            CBT Exams</p>
                                    </div>
                                </div>
                                <span
                                    class="text-sm font-bold text-[#E5C36A] transition-transform group-hover:translate-x-1">→</span>
                            </a>

                            <a href="{{ route('login', ['service' => 'elibrary']) }}" wire:navigate
                               class="group flex items-center justify-between rounded-2xl border border-white/15 bg-[#06482E]/85 p-4 transition hover:border-[#E5C36A] hover:bg-[#06482E]">
                                <div class="flex items-center gap-3.5">
                                    <div
                                        class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-[#D9B75B]/20 text-[#E5C36A]">
                                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                                  d="M4 19.5A2.5 2.5 0 016.5 17H20M4 19.5V4.5A2.5 2.5 0 016.5 2H20v19H6.5A2.5 2.5 0 014 18.5z"/>
                                        </svg>
                                    </div>
                                    <div>
                                        <p class="text-sm font-bold text-white group-hover:text-[#E5C36A]">Digital
                                            E-Library &amp; Repository</p>
                                        <p class="text-xs text-emerald-100/75">Academic Journals, E-Books, Past
                                            Questions &amp; Research</p>
                                    </div>
                                </div>
                                <span
                                    class="text-sm font-bold text-[#E5C36A] transition-transform group-hover:translate-x-1">→</span>
                            </a>
                        </div>

                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- UNIFIED SINGLE SIGN-ON ECOSYSTEM SECTION -->
    <section id="sso-ecosystem" class="py-20 sm:py-24">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="mx-auto max-w-2xl text-center">
                    <span class="text-xs font-bold uppercase tracking-[0.18em] text-[#B18A2D]">
                        Unified Digital Infrastructure
                    </span>
                <h2 class="mt-3 text-3xl font-extrabold tracking-tight text-slate-900 sm:text-4xl">
                    E-Portal, LMS &amp; E-Library
                </h2>
                <p class="mt-4 text-base leading-7 text-slate-600">
                    Use your Email, Application Number (<span class="font-mono text-xs font-bold text-[#075B38]">ADIN-2026-00001</span>),
                    or Matriculation Number (<span
                        class="font-mono text-xs font-bold text-[#075B38]">ADIN/26/CSC/0001</span>) to authenticate
                    across all university platforms.
                </p>
            </div>

            <!-- 3 Primary SSO Platform Cards -->
            <div class="mt-14 grid gap-8 lg:grid-cols-3">
                <!-- 1. E-Portal -->
                <div
                    class="flex flex-col justify-between rounded-3xl border border-slate-200 bg-white p-8 shadow-sm transition hover:-translate-y-1 hover:border-[#075B38]/40 hover:shadow-xl">
                    <div>
                        <div class="flex items-center justify-between">
                            <div
                                class="flex h-13 w-13 items-center justify-center rounded-2xl bg-[#075B38] text-[#E5C36A] p-3">
                                <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                          d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                                </svg>
                            </div>
                            <span class="rounded-full bg-emerald-50 px-3 py-1 text-[11px] font-bold text-[#075B38]">CORE ADMIN</span>
                        </div>
                        <h3 class="mt-6 text-xl font-extrabold text-slate-900">University E-Portal</h3>
                        <p class="mt-2.5 text-sm leading-6 text-slate-600">
                            Complete your admissions application, accept admission offers, pay tuition in installments,
                            register semester courses, and download official transcripts &amp; receipts.
                        </p>
                        <ul class="mt-5 space-y-2 text-xs font-medium text-slate-600">
                            <li class="flex items-center gap-2"><span class="text-[#075B38] font-bold">✓</span> Online
                                Admissions &amp; Video KYC Clearance
                            </li>
                            <li class="flex items-center gap-2"><span class="text-[#075B38] font-bold">✓</span> Course
                                Registration &amp; Tuition Receipts
                            </li>
                            <li class="flex items-center gap-2"><span class="text-[#075B38] font-bold">✓</span> Semester
                                Results &amp; CGPA Tracking
                            </li>
                        </ul>
                    </div>
                    <div class="mt-8 pt-4 border-t border-slate-100">
                        <a href="{{ route('login', ['service' => 'eportal']) }}" wire:navigate
                           class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-[#075B38] px-5 py-3 text-sm font-bold text-white transition hover:bg-[#06482E]">
                            Sign In to E-Portal →
                        </a>
                    </div>
                </div>

                <!-- 2. LMS -->
                <div
                    class="flex flex-col justify-between rounded-3xl border-2 border-[#075B38] bg-white p-8 shadow-md transition hover:-translate-y-1 hover:shadow-xl">
                    <div>
                        <div class="flex items-center justify-between">
                            <div
                                class="flex h-13 w-13 items-center justify-center rounded-2xl bg-[#075B38] text-[#E5C36A] p-3">
                                <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                          d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                                </svg>
                            </div>
                            <span class="rounded-full bg-[#D9B75B]/20 px-3 py-1 text-[11px] font-bold text-[#B18A2D]">VIRTUAL CAMPUS</span>
                        </div>
                        <h3 class="mt-6 text-xl font-extrabold text-slate-900">Learning Management System (LMS)</h3>
                        <p class="mt-2.5 text-sm leading-6 text-slate-600">
                            Attend live weekend facilitation webinars, watch recorded studio lectures, submit
                            Tutor-Marked Assignments (TMAs), and take proctored CBT assessments.
                        </p>
                        <ul class="mt-5 space-y-2 text-xs font-medium text-slate-600">
                            <li class="flex items-center gap-2"><span class="text-[#075B38] font-bold">✓</span>
                                Self-Paced Video &amp; Interactive Modules
                            </li>
                            <li class="flex items-center gap-2"><span class="text-[#075B38] font-bold">✓</span> Online
                                TMA &amp; Continuous Assessment Engine
                            </li>
                            <li class="flex items-center gap-2"><span class="text-[#075B38] font-bold">✓</span> Direct
                                Course Adviser &amp; Lecturer Forums
                            </li>
                        </ul>
                    </div>
                    <div class="mt-8 pt-4 border-t border-slate-100">
                        <a href="{{ route('login', ['service' => 'lms']) }}" wire:navigate
                           class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-[#075B38] px-5 py-3 text-sm font-bold text-white transition hover:bg-[#06482E]">
                            Launch LMS Classroom →
                        </a>
                    </div>
                </div>

                <!-- 3. E-Library -->
                <div
                    class="flex flex-col justify-between rounded-3xl border border-slate-200 bg-white p-8 shadow-sm transition hover:-translate-y-1 hover:border-[#075B38]/40 hover:shadow-xl">
                    <div>
                        <div class="flex items-center justify-between">
                            <div
                                class="flex h-13 w-13 items-center justify-center rounded-2xl bg-[#075B38] text-[#E5C36A] p-3">
                                <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                          d="M4 19.5A2.5 2.5 0 016.5 17H20M4 19.5V4.5A2.5 2.5 0 016.5 2H20v19H6.5A2.5 2.5 0 014 18.5z"/>
                                </svg>
                            </div>
                            <span class="rounded-full bg-emerald-50 px-3 py-1 text-[11px] font-bold text-[#075B38]">24/7 RESEARCH</span>
                        </div>
                        <h3 class="mt-6 text-xl font-extrabold text-slate-900">Digital E-Library</h3>
                        <p class="mt-2.5 text-sm leading-6 text-slate-600">
                            Browse peer-reviewed journals, programme-specific textbooks, Open Educational Resources
                            (OER), and institutional theses anytime from any device.
                        </p>
                        <ul class="mt-5 space-y-2 text-xs font-medium text-slate-600">
                            <li class="flex items-center gap-2"><span class="text-[#075B38] font-bold">✓</span> Curated
                                Textbooks &amp; ODL Study Guides
                            </li>
                            <li class="flex items-center gap-2"><span class="text-[#075B38] font-bold">✓</span> Global
                                Academic Databases &amp; Journals
                            </li>
                            <li class="flex items-center gap-2"><span class="text-[#075B38] font-bold">✓</span>
                                Offline-Ready Reading &amp; Citation Tools
                            </li>
                        </ul>
                    </div>
                    <div class="mt-8 pt-4 border-t border-slate-100">
                        <a href="{{ route('login', ['service' => 'elibrary']) }}" wire:navigate
                           class="inline-flex w-full items-center justify-center gap-2 rounded-xl border border-[#075B38] bg-emerald-50/60 px-5 py-3 text-sm font-bold text-[#075B38] transition hover:bg-[#075B38] hover:text-white">
                            Open Digital E-Library →
                        </a>
                    </div>
                </div>
            </div>

        </div>
    </section>

    <!-- STEP-BY-STEP ADMISSIONS SECTION -->
    <section id="admissions" class="border-t border-slate-200/80 bg-[#F7F8F5] py-20 sm:py-24">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="mx-auto max-w-2xl text-center">
                    <span class="text-xs font-bold uppercase tracking-[0.18em] text-[#B18A2D]">
                        Your Future Begins With A Single Step
                    </span>
                <h2 class="mt-3 text-3xl font-extrabold tracking-tight text-slate-900 sm:text-4xl">
                    Four Simple Steps to Begin
                </h2>
                <p class="mt-4 text-sm leading-6 text-slate-600 sm:text-base">
                    Begin your academic journey with {{ $fullName }}. Access flexible, innovative, and career-focused
                    education designed for your future.
                </p>
            </div>

            @php
                $admissionSteps = [
                    ['num' => '01', 'title' => 'Create your account', 'desc' => 'Register with your email and phone number to initialize your applicant profile.'],
                    ['num' => '02', 'title' => 'Complete your application', 'desc' => 'Provide your personal, programme choice, and academic qualification details.'],
                    ['num' => '03', 'title' => 'Upload your documents', 'desc' => 'Submit scanned copies of your required O\'Level or prior academic credentials.'],
                    ['num' => '04', 'title' => 'Track your admission', 'desc' => 'Follow your application status in real time until a decision and offer are issued.'],
                ];
            @endphp

            <div class="mt-14 grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($admissionSteps as $step)
                    <div class="relative rounded-2xl border border-slate-200 bg-white p-7 shadow-sm">
                            <span
                                class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-[#075B38] text-sm font-extrabold text-[#E5C36A]">
                                {{ $step['num'] }}
                            </span>
                        <h3 class="mt-5 text-lg font-bold text-slate-900">{{ $step['title'] }}</h3>
                        <p class="mt-2 text-sm leading-6 text-slate-500">
                            {{ $step['desc'] }}
                        </p>
                    </div>
                @endforeach
            </div>

            <!-- Callout CTA Banner -->
            <div
                class="mt-12 flex flex-col items-center justify-between gap-6 rounded-3xl bg-[#075B38] p-8 text-white shadow-xl sm:flex-row sm:px-12">
                <div>
                    <h3 class="text-2xl font-bold">Ready to start your academic journey?</h3>
                    <p class="mt-1 text-sm text-emerald-100/80">
                        Create your applicant account in under 2 minutes or sign in to continue an existing application.
                    </p>
                </div>
                <div class="flex flex-wrap gap-3">
                    <a href="{{ route('login') }}" wire:navigate
                       class="rounded-xl border border-white/25 bg-white/10 px-6 py-3.5 text-sm font-bold text-white transition hover:bg-white/20">
                        Sign In
                    </a>
                    <a href="{{ route('register') }}" wire:navigate
                       class="rounded-xl bg-[#E5C36A] px-6 py-3.5 text-sm font-extrabold text-[#06482E] transition hover:bg-[#F1D98D]">
                        Create Account &amp; Continue →
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- FAQ & SUPPORT SECTION -->
    <section id="faq" class="border-t border-slate-200/80 bg-white py-20 sm:py-24">
        <div class="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8">
            <div class="text-center">
                    <span class="text-xs font-bold uppercase tracking-[0.18em] text-[#B18A2D]">
                        Frequently Asked Questions
                    </span>
                <h2 class="mt-3 text-3xl font-extrabold tracking-tight text-slate-900 sm:text-4xl">
                    Everything You Need to Know
                </h2>
            </div>

            <div class="mt-12 space-y-4">
                <div class="rounded-2xl border border-slate-200 bg-[#F7F8F5] overflow-hidden">
                    <button onclick="toggleFaq(0)"
                            class="flex w-full items-center justify-between px-6 py-5 text-left font-bold text-slate-900 hover:text-[#075B38]">
                        <span>How does Single Sign-On (SSO) work across E-Portal, LMS, and E-Library?</span>
                        <svg id="faq-icon-0" class="h-5 w-5 text-[#075B38] transition-transform duration-200 rotate-180"
                             fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>
                    <div id="faq-body-0" class="px-6 pb-5 text-sm leading-6 text-slate-600">
                        You only need one set of {{ $shortName }} credentials. Sign in using your registered Email
                        Address, Application Number (<span
                            class="font-mono text-xs text-[#075B38]">ADIN-2026-00001</span>), or Matriculation Number
                        (<span class="font-mono text-xs text-[#075B38]">ADIN/26/CSC/0001</span>) to access the E-Portal,
                        LMS Virtual Classroom, and Digital E-Library seamlessly.
                    </div>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-[#F7F8F5] overflow-hidden">
                    <button onclick="toggleFaq(1)"
                            class="flex w-full items-center justify-between px-6 py-5 text-left font-bold text-slate-900 hover:text-[#075B38]">
                        <span>Are degrees awarded by {{ $fullName }} recognized for NYSC and Postgraduate studies?</span>
                        <svg id="faq-icon-1" class="h-5 w-5 text-[#075B38] transition-transform duration-200"
                             fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>
                    <div id="faq-body-1" class="hidden px-6 pb-5 text-sm leading-6 text-slate-600">
                        Yes. {{ $fullName }} operates in alignment with National Universities Commission (NUC) Open and
                        Distance Learning (ODL) standards. Graduates receive full mobilization/exemption clearance for
                        NYSC and are eligible for postgraduate studies globally.
                    </div>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-[#F7F8F5] overflow-hidden">
                    <button onclick="toggleFaq(2)"
                            class="flex w-full items-center justify-between px-6 py-5 text-left font-bold text-slate-900 hover:text-[#075B38]">
                        <span>How are lectures and examinations conducted?</span>
                        <svg id="faq-icon-2" class="h-5 w-5 text-[#075B38] transition-transform duration-200"
                             fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>
                    <div id="faq-body-2" class="hidden px-6 pb-5 text-sm leading-6 text-slate-600">
                        Lectures are delivered via our 24/7 LMS using downloadable courseware, recorded studio sessions,
                        and live weekend interactive webinars. Continuous assessments (TMAs) are taken online, while
                        end-of-semester CBT exams are conducted at accredited study centres or via secure remote
                        proctoring.
                    </div>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-[#F7F8F5] overflow-hidden">
                    <button onclick="toggleFaq(3)"
                            class="flex w-full items-center justify-between px-6 py-5 text-left font-bold text-slate-900 hover:text-[#075B38]">
                        <span>Can I pay my tuition fees in flexible installments?</span>
                        <svg id="faq-icon-3" class="h-5 w-5 text-[#075B38] transition-transform duration-200"
                             fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>
                    <div id="faq-body-3" class="hidden px-6 pb-5 text-sm leading-6 text-slate-600">
                        Yes. {{ $shortName }} supports flexible semester installment plans so working professionals and
                        self-sponsored students can manage tuition payments conveniently without interrupting their
                        studies.
                    </div>
                </div>
            </div>
        </div>
    </section>
</main>

<!-- FOOTER -->
<footer class="bg-[#075B38] text-white border-t border-white/10">
    <div class="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8">
        <div class="grid gap-10 md:grid-cols-2 lg:grid-cols-4">
            <div>
                <div class="flex items-center gap-3">
                    <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-white/10 text-[#E5C36A]">
                        <svg class="h-7 w-7" viewBox="0 0 40 40" fill="none">
                            <path d="M20 4L34 10V20C34 28.8 28.03 36.73 20 39C11.97 36.73 6 28.8 6 20V10L20 4Z"
                                  stroke="currentColor" stroke-width="2.2"/>
                            <path d="M13 18.5L20 15L27 18.5L20 22L13 18.5Z" fill="currentColor"/>
                        </svg>
                    </div>
                    <div>
                        <p class="text-xl font-bold tracking-wide">{{ $shortName }}</p>
                        <p class="text-[10px] font-semibold uppercase tracking-[0.2em] text-emerald-100">{{ $fullName }}</p>
                    </div>
                </div>
                <p class="mt-4 text-xs italic font-medium tracking-wide text-[#E5C36A]">
                    Educate. Innovate. Inspire.
                </p>
                <p class="mt-3 text-xs leading-6 text-emerald-100/75">
                    Empowering learners across Nigeria and Africa with accessible, technology-driven higher education.
                </p>
            </div>

            <div>
                <h4 class="text-xs font-bold uppercase tracking-[0.18em] text-[#E5C36A]">University</h4>
                <ul class="mt-4 space-y-2.5 text-sm text-emerald-100/80">
                    <li><a href="#home" class="hover:text-white transition">About {{ $shortName }}</a></li>
                    <li><a href="#programmes" class="hover:text-white transition">Faculties &amp; Programmes</a></li>
                    <li><a href="#admissions" class="hover:text-white transition">How to Apply</a></li>
                    <li><a href="#faq" class="hover:text-white transition">Support &amp; FAQ</a></li>
                </ul>
            </div>

            <div>
                <h4 class="text-xs font-bold uppercase tracking-[0.18em] text-[#E5C36A]">Sign-On Portals</h4>
                <ul class="mt-4 space-y-2.5 text-sm text-emerald-100/80">
                    <li><a href="{{ route('login', ['service' => 'eportal']) }}" wire:navigate
                           class="hover:text-white transition">Student &amp; Staff E-Portal</a></li>
                    <li><a href="{{ route('login', ['service' => 'lms']) }}" wire:navigate
                           class="hover:text-white transition">LMS Virtual Classroom</a></li>
                    <li><a href="{{ route('login', ['service' => 'elibrary']) }}" wire:navigate
                           class="hover:text-white transition">Digital E-Library</a></li>
                    <li><a href="{{ route('register') }}" wire:navigate class="hover:text-white transition">Create
                            Applicant Account</a></li>
                </ul>
            </div>

            <div>
                <h4 class="text-xs font-bold uppercase tracking-[0.18em] text-[#E5C36A]">Admissions &amp; Portal
                    Help</h4>
                <p class="mt-4 text-xs leading-6 text-emerald-100/80">
                    Our admissions and portal support team is available to assist with registration or account access.
                </p>
                <div class="mt-4 flex flex-col gap-2">
                    <a href="https://wa.me/{{ $waPhone }}?text={{ $waAdmissions }}"
                       target="_blank" rel="noopener noreferrer"
                       class="inline-flex items-center gap-2 rounded-xl border border-[#D9B75B]/40 bg-[#D9B75B]/15 px-4 py-2.5 text-xs font-bold text-[#F1D98D] transition hover:bg-[#D9B75B]/25">
                        Chat with Admissions Support →
                    </a>
                    <a href="https://wa.me/{{ $waPhone }}?text={{ $waPortal }}"
                       target="_blank" rel="noopener noreferrer"
                       class="inline-flex items-center gap-1.5 text-xs font-semibold text-emerald-100/85 hover:text-[#E5C36A]">
                        Contact Portal Support →
                    </a>
                </div>
            </div>
        </div>

        <div
            class="mt-12 flex flex-col items-center justify-between gap-4 border-t border-white/10 pt-6 text-xs text-emerald-100/60 sm:flex-row">
            <p>© {{ date('Y') }} {{ $fullName }}. All rights reserved.</p>
            <p class="text-[#E5C36A]/80">Educate. Innovate. Inspire.</p>
        </div>
    </div>
</footer>

<script>
    const registerUrl = @json(route('register'));

    function toggleFaq(index) {
        const body = document.getElementById(`faq-body-${index}`);
        const icon = document.getElementById(`faq-icon-${index}`);
        const isHidden = body.classList.contains("hidden");
        body.classList.toggle("hidden", !isHidden);
        icon.classList.toggle("rotate-180", isHidden);
    }

    function toggleMobileMenu() {
        document.getElementById("mobile-menu").classList.toggle("hidden");
    }
</script>
</body>
</html>
