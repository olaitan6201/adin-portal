<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? 'Admin — ' . config('university.name') }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-[#F6F8F6] text-slate-900 antialiased">
<div class="flex min-h-screen">
    {{-- Persistent Left Sidebar --}}
    <aside class="w-64 shrink-0 bg-[#075B38] text-white flex flex-col justify-between">
        <div class="p-5 space-y-6">
            <a href="{{ route('admin.dashboard') }}" wire:navigate class="flex items-center gap-3">
                <img src="{{ asset(config('university.logo')) }}" alt="Logo"
                     class="h-10 w-10 rounded-xl bg-white p-1 object-contain">
                <div>
                    <p class="text-sm font-extrabold leading-tight">{{ config('university.short_name') }} ERP</p>
                    <p class="text-[10px] uppercase tracking-widest text-[#E5C36A]">{{ auth()->user()?->role?->label() }}</p>
                </div>
            </a>

            <nav class="space-y-1 text-xs font-semibold">
                <p class="px-3 pt-2 text-[10px] font-extrabold uppercase tracking-wider text-emerald-200/70">
                    Operations</p>
                <a href="{{ route('admin.dashboard') }}" wire:navigate
                   class="block rounded-xl px-3 py-2 hover:bg-white/10"> Dashboard</a>

                @hasPermission('admissions.review', 'registry.issue_offer')
                <a href="{{ route('staff.applications.index') }}" target="_blank" rel="noopener noreferrer"
                   class="flex items-center justify-between rounded-xl px-3 py-2 hover:bg-white/10">
                    <span>Admissions & Registry</span>
                    <span class="text-[10px] opacity-70" aria-hidden="true">↗</span>
                </a>
                @endhasPermission

                @hasPermission('bursary.view_dashboard', 'bursary.search_remittance', 'bursary.view_reports', 'bursary.export_reports')
                <p class="px-3 pt-2 text-[10px] font-extrabold uppercase tracking-wider text-emerald-200/70">
                    Finance</p>

                @hasPermission('bursary.view_dashboard')
                <a href="{{ route('bursary.dashboard') }}" target="_blank" rel="noopener noreferrer"
                   class="flex items-center justify-between rounded-xl px-3 py-2 hover:bg-white/10">
                    <span>Bursary Dashboard</span>
                    <span class="text-[10px] opacity-70" aria-hidden="true">↗</span>
                </a>
                @endhasPermission

                @hasPermission('bursary.search_remittance')
                <a href="{{ route('bursary.remittances') }}" target="_blank" rel="noopener noreferrer"
                   class="flex items-center justify-between rounded-xl px-3 py-2 hover:bg-white/10">
                    <span>Remittance Ledger</span>
                    <span class="text-[10px] opacity-70" aria-hidden="true">↗</span>
                </a>
                @endhasPermission

                @hasPermission('bursary.view_reports', 'bursary.export_reports')
                <a href="{{ route('bursary.reports') }}" target="_blank" rel="noopener noreferrer"
                   class="flex items-center justify-between rounded-xl px-3 py-2 hover:bg-white/10">
                    <span>Fee Summary Reports</span>
                    <span class="text-[10px] opacity-70" aria-hidden="true">↗</span>
                </a>
                @endhasPermission
                @endhasPermission

                @hasPermission('admin.manage_sessions', 'admin.manage_programmes', 'admin.manage_subjects', 'admin.manage_courses', 'admin.manage_fees', 'admin.assign_advisers')
                <p class="px-3 pt-4 text-[10px] font-extrabold uppercase tracking-wider text-emerald-200/70">Academic &
                    Fee Setup</p>

                @hasPermission('admin.manage_sessions')
                <a href="{{ route('admin.sessions') }}" wire:navigate
                   class="block rounded-xl px-3 py-2 hover:bg-white/10">Academic Sessions</a>
                @endhasPermission

                @hasPermission('admin.manage_programmes')
                <a href="{{ route('admin.programmes') }}" wire:navigate
                   class="block rounded-xl px-3 py-2 hover:bg-white/10">Faculties & Programmes</a>
                @endhasPermission

                @hasPermission('admin.manage_subjects')
                <a href="{{ route('admin.subjects') }}" wire:navigate
                   class="block rounded-xl px-3 py-2 hover:bg-white/10">O'level Subjects</a>
                @endhasPermission

                @hasPermission('admin.manage_courses')
                <a href="{{ route('admin.courses') }}" wire:navigate
                   class="block rounded-xl px-3 py-2 hover:bg-white/10">Curriculum & Courses</a>
                @endhasPermission

                @hasPermission('admin.manage_fees')
                <a href="{{ route('admin.fees') }}" wire:navigate
                   class="block rounded-xl px-3 py-2 hover:bg-white/10">Fee Schedules</a>
                @endhasPermission

                @hasPermission('admin.assign_advisers')
                <a href="{{ route('admin.advisers') }}" wire:navigate
                   class="block rounded-xl px-3 py-2 hover:bg-white/10">Course Advisers</a>
                @endhasPermission
                @endhasPermission

                @hasPermission('admin.manage_users', 'admin.manage_permissions')
                <p class="px-3 pt-4 text-[10px] font-extrabold uppercase tracking-wider text-emerald-200/70">
                    Governance</p>

                @hasPermission('admin.manage_users')
                <a href="{{ route('admin.directory') }}" wire:navigate
                   class="block rounded-xl px-3 py-2 hover:bg-white/10">Students & Applicants</a>
                @endhasPermission

                @hasPermission('admin.manage_permissions')
                <a href="{{ route('admin.permissions') }}" wire:navigate
                   class="block rounded-xl px-3 py-2 hover:bg-white/10">Staff, Roles & Permissions</a>
                @endhasPermission

                @hasPermission('admin.manage_permissions')
                <a href="{{ route('admin.audit-logs') }}" wire:navigate
                   class="block rounded-xl px-3 py-2 hover:bg-white/10">System Audit Trail</a>
                @endhasPermission
                @endhasPermission
            </nav>
        </div>

        <div class="border-t border-white/15 p-4 text-xs">
            <p class="font-bold">{{ auth()->user()?->name }}</p>
            <p class="text-[11px] text-emerald-200">{{ auth()->user()?->username }}</p>
            <form method="POST" action="{{ route('logout') }}" class="mt-3">
                @csrf
                <button type="submit"
                        class="w-full rounded-xl border border-white/25 py-2 text-center font-bold hover:bg-white/10">
                    Sign Out
                </button>
            </form>
        </div>
    </aside>

    {{-- Main Content Area --}}
    <main class="flex-1 p-6 lg:p-8 overflow-x-hidden">
        {{ $slot }}
    </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</body>
</html>
