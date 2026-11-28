<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>DriveFlow — Vehicle Rental Management System</title>
    <link rel="stylesheet" href="{{ asset('backend/assets/css/style.css') }}">
</head>
<body class="bg-light min-h-screen flex items-center justify-center p-6">
    <div class="max-w-5xl w-full bg-white rounded-lg shadow p-8 border border-defaultborder">
        <div class="flex flex-wrap items-center justify-between gap-4 border-b border-defaultborder pb-5 mb-6">
            <div>
                <div class="flex items-center gap-2 mb-1">
                    <span class="badge bg-primary/10 text-primary font-semibold">CS06: Object-Oriented Programming</span>
                    <span class="badge bg-success/10 text-success font-semibold">All Modules Active</span>
                </div>
                <h1 class="text-2xl font-bold text-defaulttextcolor mb-1">DriveFlow Vehicle Rental Management System</h1>
                <p class="text-sm text-textmuted mb-0">Group 02 &middot; Josh Reedjie Benaning, Lenard Sasi &amp; Mark Andrey Sta. Romana</p>
            </div>
            <div class="flex gap-2">
                @auth
                    <a href="{{ route('dashboard') }}" class="ti-btn ti-btn-primary-full !text-white">Open Dashboard</a>
                @else
                    <a href="{{ route('login') }}" class="ti-btn ti-btn-primary-full !text-white">Sign In</a>
                @endauth
            </div>
        </div>

        <div class="grid grid-cols-12 gap-4 text-sm">
            <div class="lg:col-span-4 md:col-span-6 col-span-12 p-4 rounded-md bg-light border border-defaultborder">
                <h2 class="font-semibold text-defaulttextcolor mb-2">Fleet &amp; User Administration</h2>
                <ul class="list-disc ps-5 text-textmuted space-y-1 mb-0">
                    <li>Role-Based Access Control (Admin / Staff)</li>
                    <li>Vehicle Categories, Daily Rates &amp; Late Fees</li>
                    <li>Fleet Inventory &amp; Odometer Tracking</li>
                    <li>Printable Fleet Utilization Report</li>
                </ul>
            </div>

            <div class="lg:col-span-4 md:col-span-6 col-span-12 p-4 rounded-md bg-light border border-defaultborder">
                <h2 class="font-semibold text-defaulttextcolor mb-2">Customers &amp; Rental Operations</h2>
                <ul class="list-disc ps-5 text-textmuted space-y-1 mb-0">
                    <li>Customer Profiles, License &amp; Blacklist Checks</li>
                    <li>Overlap-Safe Rental Contract Lifecycle</li>
                    <li>Polymorphic Pricing Policies (Standard, Weekly, Corporate)</li>
                    <li>Vehicle Checkout &amp; Cancellation Workflows</li>
                </ul>
            </div>

            <div class="lg:col-span-4 md:col-span-12 col-span-12 p-4 rounded-md bg-light border border-defaultborder">
                <h2 class="font-semibold text-defaulttextcolor mb-2">Returns, Payments &amp; Audit</h2>
                <ul class="list-disc ps-5 text-textmuted space-y-1 mb-0">
                    <li>Return Inspection, Damage &amp; Late Fee Computation</li>
                    <li>Polymorphic Payments (Cash, Bank Transfer, Card) &amp; Refunds</li>
                    <li>Printable Revenue &amp; Financial Summary Report</li>
                    <li>Admin-Only System Audit Trail</li>
                </ul>
            </div>
        </div>

        <div class="mt-6 pt-4 border-t border-defaultborder flex flex-wrap items-center justify-between gap-2 text-xs text-textmuted">
            <span>Architecture: Encapsulation &middot; Abstraction &middot; Inheritance &middot; Polymorphism</span>
            <span>Laravel &middot; Pest Automated Test Suite</span>
        </div>
    </div>
</body>
</html>
