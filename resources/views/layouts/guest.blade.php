<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'DriveFlow VRMS') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">

        <!-- Remix Icons -->
        <link rel="stylesheet" href="{{ asset('backend/assets/iconfonts/RemixIcons/fonts/remixicon.css') }}">

        <!-- Sync Dark Mode before paint -->
        <script>
            (function () {
                if (localStorage.getItem('df-theme') === 'dark') {
                    document.documentElement.classList.add('dark');
                }
            })();
        </script>

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body
        x-data="{
            darkMode: localStorage.getItem('df-theme') === 'dark',
            toggleTheme() {
                this.darkMode = !this.darkMode;
                document.documentElement.classList.toggle('dark', this.darkMode);
                localStorage.setItem('df-theme', this.darkMode ? 'dark' : 'light');
            }
        }"
        class="font-sans antialiased bg-slate-50 text-slate-900 dark:bg-slate-950 dark:text-slate-100 transition-colors duration-150"
        style="font-family: 'Inter', sans-serif;"
    >
        <div class="relative min-h-screen grid grid-cols-1 lg:grid-cols-12">
            <!-- Top-Right Dark/Light Mode Toggle -->
            <button
                type="button"
                @click="toggleTheme()"
                class="fixed top-5 right-5 z-50 inline-flex items-center gap-2 px-3.5 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-white/95 dark:bg-slate-900/95 text-slate-700 dark:text-slate-200 text-xs font-semibold shadow-sm hover:bg-slate-50 dark:hover:bg-slate-800 transition-colors"
                :title="darkMode ? 'Switch to Light Mode' : 'Switch to Dark Mode'"
                aria-label="Toggle dark mode"
            >
                <i x-show="!darkMode" class="ri-moon-line text-sm text-indigo-600"></i>
                <i x-show="darkMode" class="ri-sun-line text-sm text-amber-400" style="display: none;"></i>
                <span x-text="darkMode ? 'Light Mode' : 'Dark Mode'">Dark Mode</span>
            </button>

            <div class="hidden lg:flex lg:col-span-6 flex-col justify-center px-14 py-12 bg-indigo-50/80 dark:bg-slate-900 border-r border-slate-200 dark:border-slate-800">
                <a href="/" class="inline-flex items-center gap-2.5 self-start px-3.5 py-2 rounded-full bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 shadow-sm mb-8">
                    <span class="inline-flex items-center justify-center w-7 h-7 rounded-lg bg-indigo-600 text-white font-bold text-xs">DF</span>
                    <span class="text-xs font-semibold text-indigo-600 dark:text-indigo-400">DriveFlow Vehicle Rental Management System</span>
                </a>
                <h1 class="text-3xl font-bold text-slate-900 dark:text-white leading-tight mb-4" style="font-family: 'Plus Jakarta Sans', sans-serif;">
                    Fleet operations, contracts, and payments &mdash; unified in one crisp workspace.
                </h1>
                <p class="text-sm text-slate-600 dark:text-slate-400 leading-relaxed max-w-lg">
                    Manage vehicle inventory, enforce driver eligibility and odometer invariants, calculate automated pricing policies, and audit every transaction.
                </p>
            </div>

            <div class="lg:col-span-6 flex flex-col justify-center items-center px-6 py-12 bg-white dark:bg-slate-950">
                <div class="w-full max-w-md">
                    <div class="mb-6 lg:hidden text-center">
                        <a href="/" class="inline-flex items-center gap-2 text-indigo-600 dark:text-indigo-400 font-bold text-lg" style="font-family: 'Plus Jakarta Sans', sans-serif;">
                            <span class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-indigo-600 text-white text-xs">DF</span>
                            DriveFlow VRMS
                        </a>
                    </div>

                    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-8 shadow-sm">
                        {{ $slot }}
                    </div>
                </div>
            </div>
        </div>
    </body>
</html>
