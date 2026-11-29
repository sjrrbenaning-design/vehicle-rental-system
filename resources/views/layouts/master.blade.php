<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'DriveFlow — Vehicle Rental Management System')</title>
    <meta name="description" content="DriveFlow Vehicle Rental Management System for fleet inventory, rental contracts, return inspections, payments, and operational reporting.">

    <!-- Favicon -->
    <link rel="shortcut icon" href="{{ asset('backend/assets/images/brand-logos/favicon.ico') }}">

    <!-- Fonts: Plus Jakarta Sans + Inter (Synced with Figma) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">

    <!-- Remix Icons -->
    <link rel="stylesheet" href="{{ asset('backend/assets/iconfonts/RemixIcons/fonts/remixicon.css') }}">

    <!-- Prevent dark-mode flash; default to Clean Modern SaaS Light mode -->
    <script>
        (function () {
            if (localStorage.getItem('df-theme') === 'dark') {
                document.documentElement.classList.add('dark');
            }
        })();
    </script>

    <!-- Tailwind CSS + Alpine.js via Vite -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    @stack('styles')
</head>
<body
    x-data="{
        sidebarOpen: false,
        darkMode: localStorage.getItem('df-theme') === 'dark',
        toggleTheme() {
            this.darkMode = !this.darkMode;
            document.documentElement.classList.toggle('dark', this.darkMode);
            localStorage.setItem('df-theme', this.darkMode ? 'dark' : 'light');
        }
    }"
    class="min-h-screen antialiased"
    style="background-color: var(--df-canvas); color: var(--df-text-primary);"
>
    <!-- Mobile Sidebar Backdrop -->
    <div
        x-show="sidebarOpen"
        x-transition.opacity
        @click="sidebarOpen = false"
        class="fixed inset-0 z-40 bg-slate-900/40 backdrop-blur-xs lg:hidden"
        style="display: none;"
    ></div>

    <!-- Left Sidebar -->
    @include('layouts.sidebar')

    <!-- Main Shell -->
    <div class="df-main-shell min-h-screen flex flex-col lg:pl-[248px]">
        @include('layouts.navbar')

        <main class="flex-1 w-full max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-8 py-6">
            @yield('contents')
        </main>

        @include('layouts.footer')
    </div>

    <script>
        document.addEventListener('submit', function (event) {
            const form = event.target;
            if (form instanceof HTMLFormElement && form.dataset.confirm) {
                if (!window.confirm(form.dataset.confirm)) {
                    event.preventDefault();
                }
            }
        });
    </script>

    @stack('scripts')
</body>
</html>
