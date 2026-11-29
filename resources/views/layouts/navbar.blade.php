@php
    $authUser = Auth::user();
    $initials = collect(explode(' ', trim((string) ($authUser?->name ?? 'U'))))
        ->filter()
        ->take(2)
        ->map(fn (string $part): string => strtoupper(mb_substr($part, 0, 1)))
        ->implode('');

    $sectionLabel = match (true) {
        request()->routeIs('dashboard') => 'Fleet Operations Dashboard',
        request()->routeIs('rentals.*') => 'Rental Contracts',
        request()->routeIs('customers.*') => 'Customer Directory',
        request()->routeIs('vehicles.*') => 'Fleet Vehicles',
        request()->routeIs('vehicle-categories.*') => 'Vehicle Categories',
        request()->routeIs('reports.fleet-utilization') => 'Fleet Utilization Report',
        request()->routeIs('reports.revenue') => 'Revenue & Payments Report',
        request()->routeIs('user.*', 'users.*') => 'User Management',
        request()->routeIs('audit-logs.*') => 'Operational Audit Trail',
        request()->routeIs('profile.*') => 'Account Profile',
        default => 'Workspace',
    };
@endphp

<header
    class="df-topbar sticky top-0 z-30 h-16 border-b backdrop-blur-md"
    style="background-color: color-mix(in srgb, var(--df-surface) 92%, transparent); border-color: var(--df-border);"
>
    <div class="h-full max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-8 flex items-center justify-between gap-4">
        <!-- Left: Mobile Toggle + Breadcrumb -->
        <div class="flex items-center gap-3 min-w-0">
            <button
                type="button"
                @click="sidebarOpen = true"
                class="lg:hidden inline-flex items-center justify-center w-9 h-9 rounded-lg border"
                style="border-color: var(--df-border); color: var(--df-text-secondary); background-color: var(--df-surface);"
                aria-label="Open navigation menu"
            >
                <i class="ri-menu-line text-lg"></i>
            </button>

            <nav class="flex items-center gap-2 text-[0.82rem] min-w-0" aria-label="Breadcrumb">
                <a href="{{ route('dashboard') }}" class="font-medium hover:underline shrink-0" style="color: var(--df-text-muted);">DriveFlow</a>
                <span style="color: var(--df-border-strong);">/</span>
                <span class="font-semibold truncate" style="color: var(--df-text-primary);">{{ $sectionLabel }}</span>
            </nav>
        </div>

        <!-- Right: Search + Theme Toggle + User Menu -->
        <div class="flex items-center gap-2.5 shrink-0">
            <form method="GET" action="{{ route('rentals.index') }}" class="hidden md:flex items-center">
                <div class="df-search-wrap">
                    <i class="ri-search-line text-sm shrink-0" style="color: var(--df-text-muted);"></i>
                    <input type="search" name="search" placeholder="Search contract, plate, renter..." aria-label="Search contracts">
                </div>
            </form>

            <!-- Light / Dark Theme Toggle -->
            <button
                type="button"
                @click="toggleTheme()"
                class="inline-flex items-center justify-center w-9 h-9 rounded-lg border transition-colors"
                style="border-color: var(--df-border); background-color: var(--df-surface); color: var(--df-text-secondary);"
                :title="darkMode ? 'Switch to Light Mode' : 'Switch to Dark Mode'"
                aria-label="Toggle color theme"
            >
                <i x-show="!darkMode" class="ri-moon-line text-base"></i>
                <i x-show="darkMode" class="ri-sun-line text-base text-amber-400" style="display: none;"></i>
            </button>

            <!-- Profile Dropdown (Alpine.js) -->
            <div class="relative" x-data="{ open: false }" @click.outside="open = false">
                <button
                    type="button"
                    @click="open = !open"
                    class="df-user-pill"
                    aria-expanded="false"
                    :aria-expanded="open.toString()"
                >
                    <span class="df-avatar-initials">{{ $initials ?: 'U' }}</span>
                    <span class="hidden sm:inline-block max-w-[150px] truncate">{{ $authUser?->name }}</span>
                    <span class="hidden xl:inline-block text-[0.65rem] uppercase px-2 py-0.5 rounded-full font-semibold" style="background-color: var(--df-indigo-soft); color: var(--df-indigo);">
                        {{ $authUser?->role }}
                    </span>
                    <i class="ri-arrow-down-s-line text-sm" style="color: var(--df-text-muted);"></i>
                </button>

                <div
                    x-show="open"
                    x-transition
                    class="absolute right-0 mt-2 w-56 rounded-xl border shadow-lg overflow-hidden z-50"
                    style="background-color: var(--df-surface); border-color: var(--df-border); display: none;"
                >
                    <div class="px-4 py-3 border-b" style="background-color: var(--df-subtle); border-color: var(--df-border);">
                        <div class="text-xs font-bold truncate" style="color: var(--df-text-primary);">{{ $authUser?->name }}</div>
                        <div class="text-[0.72rem] truncate mt-0.5" style="color: var(--df-text-muted);">{{ $authUser?->email }}</div>
                    </div>
                    <div class="py-1">
                        <a href="{{ route('profile.myProfile') }}" class="flex items-center gap-2.5 px-4 py-2 text-xs font-medium hover:bg-slate-50 dark:hover:bg-slate-800" style="color: var(--df-text-primary);">
                            <i class="ri-user-line text-sm" style="color: var(--df-text-muted);"></i>
                            <span>My Profile</span>
                        </a>
                        <a href="{{ route('profile.edit') }}" class="flex items-center gap-2.5 px-4 py-2 text-xs font-medium hover:bg-slate-50 dark:hover:bg-slate-800" style="color: var(--df-text-primary);">
                            <i class="ri-settings-3-line text-sm" style="color: var(--df-text-muted);"></i>
                            <span>Account Settings</span>
                        </a>
                    </div>
                    <div class="border-t py-1" style="border-color: var(--df-border);">
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="w-full flex items-center gap-2.5 px-4 py-2 text-xs font-semibold text-left hover:bg-red-50 dark:hover:bg-red-950/30" style="color: var(--df-danger);">
                                <i class="ri-logout-box-r-line text-sm"></i>
                                <span>Sign Out</span>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</header>
