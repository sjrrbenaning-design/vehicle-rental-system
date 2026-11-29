<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCustomerRequest;
use App\Http\Requests\UpdateCustomerRequest;
use App\Models\Customer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Customer::class);

        $search = trim((string) $request->query('search', ''));
        $customerType = (string) $request->query('customer_type', '');
        $blacklistFilter = (string) $request->query('blacklist', '');

        $customers = Customer::query()
            ->withCount('rentalContracts')
            ->with('returnedContracts.payments')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($subQuery) use ($search): void {
                    $subQuery->where('full_name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%")
                        ->orWhere('license_number', 'like', "%{$search}%");
                });
            })
            ->when($customerType !== '', fn ($query) => $query->where('customer_type', $customerType))
            ->when($blacklistFilter !== '', function ($query) use ($blacklistFilter): void {
                $query->where('is_blacklisted', $blacklistFilter === '1');
            })
            ->orderBy('full_name')
            ->paginate(10)
            ->withQueryString();

        return view('customers.index', compact('customers', 'search', 'customerType', 'blacklistFilter'));
    }

    public function create(): View
    {
        Gate::authorize('create', Customer::class);

        return view('customers.create');
    }

    public function store(StoreCustomerRequest $request): RedirectResponse
    {
        Gate::authorize('create', Customer::class);

        $data = $request->validated();
        $data['license_number'] = strtoupper($data['license_number']);
        $data['is_blacklisted'] = $request->boolean('is_blacklisted');

        Customer::query()->create($data);

        return redirect()->route('customers.index')->with('success', 'Customer profile created successfully.');
    }

    public function show(Customer $customer): View
    {
        Gate::authorize('view', $customer);

        $customer->load([
            'returnedContracts.payments',
            'rentalContracts' => function ($query): void {
                $query->with('vehicle')->latest()->limit(10);
            },
        ]);

        return view('customers.show', compact('customer'));
    }

    public function edit(Customer $customer): View
    {
        Gate::authorize('update', $customer);

        return view('customers.edit', compact('customer'));
    }

    public function update(UpdateCustomerRequest $request, Customer $customer): RedirectResponse
    {
        Gate::authorize('update', $customer);

        $data = $request->validated();
        $data['license_number'] = strtoupper($data['license_number']);
        $data['is_blacklisted'] = $request->boolean('is_blacklisted');

        $customer->update($data);

        return redirect()->route('customers.index')->with('success', 'Customer profile updated successfully.');
    }

    public function destroy(Customer $customer): RedirectResponse
    {
        Gate::authorize('delete', $customer);

        if ($customer->rentalContracts()->exists()) {
            return redirect()->route('customers.index')
                ->with('error', 'Cannot delete a customer who has existing rental contracts.');
        }

        $customer->delete();

        return redirect()->route('customers.index')->with('success', 'Customer profile deleted successfully.');
    }
}
