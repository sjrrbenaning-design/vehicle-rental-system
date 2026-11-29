<aside
    class="df-sidebar fixed inset-y-0 left-0 z-50 w-[248px] flex flex-col border-r transition-transform duration-200 ease-out lg:translate-x-0"
    :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
    style="background-color: var(--df-surface); border-color: var(--df-border);"
>
    <!-- Brand Header -->
    <div class="h-16 px-5 flex items-center justify-between border-b shrink-0" style="border-color: var(--df-border);">
        <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 min-w-0">
            <span class="df-logo-chip">
                <i class="ri-car-line text-lg"></i>
            </span>
            <div class="flex flex-col leading-tight min-w-0">
                <span class="text-[0.98rem] font-bold tracking-tight truncate" style="font-family: 'Plus Jakarta Sans', sans-serif; color: var(--df-text-primary);">DriveFlow</span>
                <span class="text-[0.68rem] font-medium truncate" style="color: var(--df-text-muted);">Fleet Operations</span>
            </div>
        </a>
        <button
            type="button"
            @click="sidebarOpen = false"
            class="lg:hidden p-1.5 rounded-lg"
            style="color: var(--df-text-muted);"
            aria-label="Close sidebar"
        >
            <i class="ri-close-line text-lg"></i>
        </button>
    </div>

    <!-- Navigation Groups -->
    <nav class="flex-1 overflow-y-auto px-3 py-5 space-y-5" aria-label="Sidebar Navigation">
        <div>
            <div class="df-nav-group-label">Overview</div>
            <div class="space-y-1">
                <a href="{{ route('dashboard') }}" class="df-nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                    <i class="ri-dashboard-line text-[1.05rem]"></i>
                    <span>Dashboard</span>
                </a>
            </div>
        </div>

        <div>
            <div class="df-nav-group-label">Rental Operations</div>
            <div class="space-y-1">
                <a href="{{ route('rentals.index') }}" class="df-nav-link {{ request()->routeIs('rentals.*') ? 'active' : '' }}">
                    <i class="ri-file-list-3-line text-[1.05rem]"></i>
                    <span>Rental Contracts</span>
                </a>
                <a href="{{ route('customers.index') }}" class="df-nav-link {{ request()->routeIs('customers.*') ? 'active' : '' }}">
                    <i class="ri-user-star-line text-[1.05rem]"></i>
                    <span>Customers</span>
                </a>
            </div>
        </div>

        <div>
            <div class="df-nav-group-label">Fleet Master Data</div>
            <div class="space-y-1">
                <a href="{{ route('vehicles.index') }}" class="df-nav-link {{ request()->routeIs('vehicles.*') ? 'active' : '' }}">
                    <i class="ri-roadster-line text-[1.05rem]"></i>
                    <span>Vehicles</span>
                </a>
                <a href="{{ route('vehicle-categories.index') }}" class="df-nav-link {{ request()->routeIs('vehicle-categories.*') ? 'active' : '' }}">
                    <i class="ri-price-tag-3-line text-[1.05rem]"></i>
                    <span>Vehicle Categories</span>
                </a>
            </div>
        </div>

        <div>
            <div class="df-nav-group-label">Analytics</div>
            <div class="space-y-1">
                <a href="{{ route('reports.fleet-utilization') }}" class="df-nav-link {{ request()->routeIs('reports.fleet-utilization') ? 'active' : '' }}">
                    <i class="ri-bar-chart-grouped-line text-[1.05rem]"></i>
                    <span>Fleet Utilization</span>
                </a>
                <a href="{{ route('reports.revenue') }}" class="df-nav-link {{ request()->routeIs('reports.revenue') ? 'active' : '' }}">
                    <i class="ri-money-dollar-box-line text-[1.05rem]"></i>
                    <span>Revenue &amp; Payments</span>
                </a>
            </div>
        </div>

        @if (auth()->user()?->isAdmin())
            <div>
                <div class="df-nav-group-label">Administration</div>
                <div class="space-y-1">
                    <a href="{{ route('user.index') }}" class="df-nav-link {{ request()->routeIs('user.*', 'users.*') ? 'active' : '' }}">
                        <i class="ri-shield-user-line text-[1.05rem]"></i>
                        <span>User Management</span>
                    </a>
                    <a href="{{ route('audit-logs.index') }}" class="df-nav-link {{ request()->routeIs('audit-logs.*') ? 'active' : '' }}">
                        <i class="ri-history-line text-[1.05rem]"></i>
                        <span>Audit Trail</span>
                    </a>
                </div>
            </div>
        @endif
    </nav>

    <!-- Sidebar Footer Account Badge -->
    @if (auth()->check())
        <div class="p-3 border-t shrink-0" style="border-color: var(--df-border);">
            <a href="{{ route('profile.myProfile') }}" class="flex items-center gap-2.5 p-2 rounded-xl transition-colors" style="background-color: var(--df-subtle);">
                <span class="df-avatar-initials">
                    {{ collect(explode(' ', trim((string) auth()->user()->name)))->filter()->take(2)->map(fn (string $p): string => strtoupper(mb_substr($p, 0, 1)))->implode('') }}
                </span>
                <div class="min-w-0 flex-1 leading-tight">
                    <div class="text-xs font-semibold truncate" style="color: var(--df-text-primary);">{{ auth()->user()->name }}</div>
                    <div class="text-[0.68rem] uppercase font-medium" style="color: var(--df-text-muted);">{{ auth()->user()->role }}</div>
                </div>
                <i class="ri-arrow-right-s-line text-sm" style="color: var(--df-text-muted);"></i>
            </a>
        </div>
    @endif
</aside>
