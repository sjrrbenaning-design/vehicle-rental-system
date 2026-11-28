<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>DriveFlow — Vehicle Rental Management System</title>
    <link rel="stylesheet" href="{{ asset('backend/assets/css/style.css') }}">
</head>
<body class="bg-light min-h-screen flex items-center justify-center p-6">
    <div class="max-w-3xl w-full bg-white rounded-lg shadow p-8 border border-defaultborder">
        <div class="flex flex-wrap items-center justify-between gap-4 border-b border-defaultborder pb-4 mb-6">
            <div>
                <h1 class="text-2xl font-bold text-defaulttextcolor mb-1">DriveFlow Vehicle Rental Management System</h1>
                <p class="text-sm text-textmuted mb-0">CS06: Object-Oriented Programming &middot; Group 02 (Benaning, Sasi, Sta. Romana)</p>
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
            <div class="md:col-span-6 col-span-12 p-4 rounded bg-light">
                <h2 class="font-semibold mb-1">Active Modules (Fleet &amp; Users)</h2>
                <ul class="list-disc ps-5 text-textmuted space-y-1 mb-0">
                    <li>User &amp; Role Management (Admin / Staff)</li>
                    <li>Vehicle Categories &amp; Rate Configuration</li>
                    <li>Fleet Inventory &amp; Odometer Tracking</li>
                    <li>Printable Fleet Utilization &amp; Status Report</li>
                </ul>
            </div>
            <div class="md:col-span-6 col-span-12 p-4 rounded bg-light">
                <h2 class="font-semibold mb-1">Upcoming Team Modules</h2>
                <ul class="list-disc ps-5 text-textmuted space-y-1 mb-0">
                    <li><strong>Member 2:</strong> Customers, Rental Contracts &amp; Pricing Hierarchy</li>
                    <li><strong>Member 3:</strong> Return Inspections, Payments, Revenue Report &amp; Audit Trail</li>
                </ul>
            </div>
        </div>
    </div>
</body>
</html>
