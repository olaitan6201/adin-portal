<div class="flex min-h-screen flex-col items-center justify-center px-4 py-12">
    <div class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-8 shadow-sm">
        <div class="text-center">
            <img src="{{ asset(config('university.logo')) }}" alt="{{ config('university.name') }}"
                 class="mx-auto h-14 w-auto">
            <h1 class="mt-3 text-xl font-extrabold text-slate-900">Administrative Login</h1>
            <p class="mt-1 text-xs text-slate-500">Sign in with your assigned staff username and password.</p>
        </div>

        <form wire:submit="authenticate" class="mt-6 space-y-4">
            <div>
                <label class="mb-1 block text-xs font-bold text-slate-700">Staff Username</label>
                <input wire:model="username" type="text" autocomplete="off" placeholder="e.g., bursar"
                       class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm focus:border-[#075B38] focus:outline-none">
                @error('username') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
            </div>

            <div>
                <label class="mb-1 block text-xs font-bold text-slate-700">Password</label>
                <input wire:model="password" type="password" autocomplete="current-password"
                       class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm focus:border-[#075B38] focus:outline-none">
                @error('password') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
            </div>

            <button type="submit"
                    class="w-full rounded-xl bg-[#075B38] px-5 py-3 text-xs font-bold text-white shadow-sm hover:bg-[#06482E]">
                Sign In →
            </button>
        </form>
    </div>

    <p class="mt-6 text-center text-xs text-slate-500">
        © {{ date('Y') }} {{ config('university.name', 'ADIN Open University') }}. All rights reserved.
    </p>
</div>
