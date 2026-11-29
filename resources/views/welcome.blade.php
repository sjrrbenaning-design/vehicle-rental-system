<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>DriveFlow — Vehicle Rental Management System</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('backend/assets/iconfonts/RemixIcons/fonts/remixicon.css') }}">
    <script>
        (function () {
            if (localStorage.getItem('df-theme') === 'dark') {
                document.documentElement.classList.add('dark');
            }
        })();
    </script>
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
    class="min-h-screen antialiased bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 transition-colors duration-150"
>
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

    <div class="min-h-screen grid grid-cols-1 lg:grid-cols-12">
        {{-- Left Hero & Capability Grid (Synced with Figma 03 · Welcome & Sign In Portal) --}}
        <div class="lg:col-span-7 flex flex-col justify-center px-8 md:px-16 py-12 bg-indigo-50/80 dark:bg-slate-900">
            <div class="max-w-2xl">
                <div class="inline-flex items-center gap-2.5 px-3.5 py-2 rounded-full bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 mb-8 shadow-sm">
                    <span class="df-logo-chip !w-7 !h-7 !rounded-lg">
                        <i class="ri-car-line text-sm"></i>
                    </span>
                    <span class="text-xs font-semibold text-indigo-600 dark:text-indigo-400">DriveFlow Vehicle Rental Management System</span>
                </div>

                <h1 class="text-3xl md:text-4xl font-bold leading-tight mb-4 text-slate-900 dark:text-white" style="font-family: 'Plus Jakarta Sans', sans-serif;">
                    Fleet operations, contracts, and payments &mdash; unified in one crisp workspace.
                </h1>
                <p class="text-[0.95rem] leading-relaxed mb-8 text-slate-600 dark:text-slate-400">
                    Track vehicle readiness, enforce monotonic odometer and driver's license rules, automate pricing policies, process return inspections, and audit every peso collected.
                </p>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="p-4 rounded-xl bg-white dark:bg-slate-800/80 border border-slate-200 dark:border-slate-700 shadow-sm">
                        <div class="font-bold text-sm mb-1 text-slate-900 dark:text-white" style="font-family: 'Plus Jakarta Sans', sans-serif;">Fleet &amp; Odometer Control</div>
                        <p class="text-xs mb-0 leading-relaxed text-slate-500 dark:text-slate-400">Real-time availability, category rates, and rollback-protected odometer logs.</p>
                    </div>
                    <div class="p-4 rounded-xl bg-white dark:bg-slate-800/80 border border-slate-200 dark:border-slate-700 shadow-sm">
                        <div class="font-bold text-sm mb-1 text-slate-900 dark:text-white" style="font-family: 'Plus Jakarta Sans', sans-serif;">Smart Rental Pricing</div>
                        <p class="text-xs mb-0 leading-relaxed text-slate-500 dark:text-slate-400">Standard daily, 7-day weekly discount (10%), and corporate (15%) rate policies.</p>
                    </div>
                    <div class="p-4 rounded-xl bg-white dark:bg-slate-800/80 border border-slate-200 dark:border-slate-700 shadow-sm">
                        <div class="font-bold text-sm mb-1 text-slate-900 dark:text-white" style="font-family: 'Plus Jakarta Sans', sans-serif;">Return Inspections</div>
                        <p class="text-xs mb-0 leading-relaxed text-slate-500 dark:text-slate-400">Automated late-hour penalties, damage fees, and maintenance escalation.</p>
                    </div>
                    <div class="p-4 rounded-xl bg-white dark:bg-slate-800/80 border border-slate-200 dark:border-slate-700 shadow-sm">
                        <div class="font-bold text-sm mb-1 text-slate-900 dark:text-white" style="font-family: 'Plus Jakarta Sans', sans-serif;">Multi-Method Ledger &amp; Audit</div>
                        <p class="text-xs mb-0 leading-relaxed text-slate-500 dark:text-slate-400">Cash, bank transfer, and card payments with refunds, reports, and audit trail.</p>
                    </div>
                </div>
            </div>
        </div>

        {{-- Right Workspace Access Panel --}}
        <div class="lg:col-span-5 flex flex-col justify-center items-center px-6 py-12 bg-white dark:bg-slate-950 lg:border-l border-slate-200 dark:border-slate-800">
            <div class="w-full max-w-md p-8 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-sm">
                <h2 class="text-2xl font-bold mb-1.5 text-slate-900 dark:text-white" style="font-family: 'Plus Jakarta Sans', sans-serif;">
                    @auth Welcome back @else Sign in to DriveFlow @endauth
                </h2>
                <p class="text-sm mb-6 text-slate-500 dark:text-slate-400">
                    @auth
                        You are signed in as <strong>{{ auth()->user()->name }}</strong>. Jump straight into your operational dashboard.
                    @else
                        Access fleet inventory, active rental contracts, return inspections, and revenue reports.
                    @endauth
                </p>

                <div class="space-y-3">
                    @auth
                        <a href="{{ route('dashboard') }}" class="ti-btn ti-btn-primary-full w-full !py-2.5">
                            <i class="ri-dashboard-line"></i> Open Fleet Dashboard
                        </a>
                    @else
                        <a href="{{ route('login') }}" class="ti-btn ti-btn-primary-full w-full !py-2.5">
                            <i class="ri-login-box-line"></i> Sign In to Workspace
                        </a>
                        <a href="{{ route('register') }}" class="ti-btn ti-btn-outline-primary w-full !py-2.5">
                            <i class="ri-user-add-line"></i> Request Staff Account
                        </a>
                    @endauth
                </div>

                <div class="mt-6 pt-5 border-t border-slate-200 dark:border-slate-800 text-xs text-center text-slate-500 dark:text-slate-400">
                    CS06: Object-Oriented Programming &middot; Group 02 (Benaning, Sasi, Sta. Romana)
                </div>
            </div>
        </div>
    </div>
</body>
</html>
