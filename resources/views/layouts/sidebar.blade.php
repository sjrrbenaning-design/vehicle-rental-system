<!-- Start::main-sidebar-header -->
<div class="main-sidebar-header">
    <a href="{{ route('dashboard') }}" class="header-logo flex items-center gap-2 font-bold text-primary text-base">
        <i class="ri-car-line text-2xl"></i>
        <span class="desktop-logo">DriveFlow VRMS</span>
        <span class="desktop-dark">DriveFlow VRMS</span>
        <span class="desktop-white">DriveFlow VRMS</span>
    </a>
</div>
<!-- End::main-sidebar-header -->

<!-- Start::main-sidebar -->
<div class="main-sidebar" id="sidebar-scroll">
    <nav class="main-menu-container nav nav-pills flex-column sub-open">
        <div class="slide-left" id="slide-left">
            <svg xmlns="http://www.w3.org/2000/svg" fill="#7b8191" width="24" height="24" viewBox="0 0 24 24">
                <path d="M13.293 6.293 7.586 12l5.707 5.707 1.414-1.414L10.414 12l4.293-4.293z"></path>
            </svg>
        </div>

        <ul class="main-menu">
            <li class="slide__category"><span class="category-name">Overview</span></li>
            <li class="slide">
                <a href="{{ route('dashboard') }}" class="side-menu__item {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                    <i class="ri-dashboard-line side-menu__icon text-lg"></i>
                    <span class="side-menu__label">Dashboard</span>
                </a>
            </li>

            <li class="slide__category"><span class="category-name">Rental Operations</span></li>
            <li class="slide">
                <a href="{{ route('rentals.index') }}" class="side-menu__item {{ request()->routeIs('rentals.*') ? 'active' : '' }}">
                    <i class="ri-file-list-3-line side-menu__icon text-lg"></i>
                    <span class="side-menu__label">Rental Contracts</span>
                </a>
            </li>
            <li class="slide">
                <a href="{{ route('customers.index') }}" class="side-menu__item {{ request()->routeIs('customers.*') ? 'active' : '' }}">
                    <i class="ri-user-star-line side-menu__icon text-lg"></i>
                    <span class="side-menu__label">Customers</span>
                </a>
            </li>

            <li class="slide__category"><span class="category-name">Fleet Master Data</span></li>
            <li class="slide">
                <a href="{{ route('vehicles.index') }}" class="side-menu__item {{ request()->routeIs('vehicles.*') ? 'active' : '' }}">
                    <i class="ri-roadster-line side-menu__icon text-lg"></i>
                    <span class="side-menu__label">Vehicles</span>
                </a>
            </li>
            <li class="slide">
                <a href="{{ route('vehicle-categories.index') }}" class="side-menu__item {{ request()->routeIs('vehicle-categories.*') ? 'active' : '' }}">
                    <i class="ri-price-tag-3-line side-menu__icon text-lg"></i>
                    <span class="side-menu__label">Vehicle Categories</span>
                </a>
            </li>

            <li class="slide__category"><span class="category-name">Analytics</span></li>
            <li class="slide">
                <a href="{{ route('reports.fleet-utilization') }}" class="side-menu__item {{ request()->routeIs('reports.fleet-utilization') ? 'active' : '' }}">
                    <i class="ri-bar-chart-grouped-line side-menu__icon text-lg"></i>
                    <span class="side-menu__label">Fleet Utilization</span>
                </a>
            </li>
            <li class="slide">
                <a href="{{ route('reports.revenue') }}" class="side-menu__item {{ request()->routeIs('reports.revenue') ? 'active' : '' }}">
                    <i class="ri-money-dollar-box-line side-menu__icon text-lg"></i>
                    <span class="side-menu__label">Revenue &amp; Payments</span>
                </a>
            </li>

            @if (auth()->user()?->isAdmin())
                <li class="slide__category"><span class="category-name">Administration</span></li>
                <li class="slide">
                    <a href="{{ route('user.index') }}" class="side-menu__item {{ request()->routeIs('user.*', 'users.*') ? 'active' : '' }}">
                        <i class="ri-shield-user-line side-menu__icon text-lg"></i>
                        <span class="side-menu__label">User Management</span>
                    </a>
                </li>
                <li class="slide">
                    <a href="{{ route('audit-logs.index') }}" class="side-menu__item {{ request()->routeIs('audit-logs.*') ? 'active' : '' }}">
                        <i class="ri-history-line side-menu__icon text-lg"></i>
                        <span class="side-menu__label">Audit Trail</span>
                    </a>
                </li>
            @endif
        </ul>

        <div class="slide-right" id="slide-right">
            <svg xmlns="http://www.w3.org/2000/svg" fill="#7b8191" width="24" height="24" viewBox="0 0 24 24">
                <path d="M10.707 17.707 16.414 12l-5.707-5.707-1.414 1.414L13.586 12l-4.293 4.293z"></path>
            </svg>
        </div>
    </nav>
</div>
<!-- End::main-sidebar -->
