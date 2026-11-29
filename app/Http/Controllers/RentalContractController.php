<?php

namespace App\Http\Controllers;

use App\Domain\Exceptions\DomainRuleException;
use App\Http\Requests\ProcessReturnRequest;
use App\Http\Requests\StoreRentalContractRequest;
use App\Models\Customer;
use App\Models\RentalContract;
use App\Models\Vehicle;
use App\Services\PaymentService;
use App\Services\RentalService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class RentalContractController extends Controller
{
    public function __construct(
        private readonly RentalService $rentalService,
        private readonly PaymentService $paymentService,
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', RentalContract::class);

        $search = trim((string) $request->query('search', ''));
        $status = (string) $request->query('status', '');

        $contracts = RentalContract::query()
            ->with(['customer', 'vehicle', 'processedBy'])
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($subQuery) use ($search): void {
                    $subQuery->where('contract_code', 'like', "%{$search}%")
                        ->orWhereHas('customer', fn ($customerQuery) => $customerQuery->where('full_name', 'like', "%{$search}%"))
                        ->orWhereHas('vehicle', fn ($vehicleQuery) => $vehicleQuery->where('plate_number', 'like', "%{$search}%"));
                });
            })
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('rentals.index', compact('contracts', 'search', 'status'));
    }

    public function create(): View
    {
        Gate::authorize('create', RentalContract::class);

        $customers = Customer::query()
            ->with('returnedContracts.payments')
            ->orderBy('full_name')
            ->get();
        $vehicles = Vehicle::query()->with('category')->orderBy('plate_number')->get();

        return view('rentals.create', compact('customers', 'vehicles'));
    }

    public function store(StoreRentalContractRequest $request): RedirectResponse
    {
        Gate::authorize('create', RentalContract::class);

        $data = $request->validated();

        /** @var Customer $customer */
        $customer = Customer::query()->findOrFail($data['customer_id']);
        /** @var Vehicle $vehicle */
        $vehicle = Vehicle::query()->findOrFail($data['vehicle_id']);

        try {
            $contract = $this->rentalService->createContract($customer, $vehicle, $data, $request->user());
        } catch (DomainRuleException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('rentals.show', $contract)
            ->with('success', sprintf('Rental contract %s created in pending state.', $contract->contract_code));
    }

    public function show(RentalContract $rental): View
    {
        Gate::authorize('view', $rental);

        $rental->load([
            'customer',
            'vehicle.category',
            'processedBy',
            'returnInspection.inspectedBy',
            'payments' => fn ($query) => $query->with('recordedBy')->latest('paid_at'),
        ]);

        $paymentMethods = $this->paymentService->getAvailableMethods();

        return view('rentals.show', [
            'contract' => $rental,
            'paymentMethods' => $paymentMethods,
        ]);
    }

    public function checkout(Request $request, RentalContract $rental): RedirectResponse
    {
        Gate::authorize('checkout', $rental);

        $validated = $request->validate([
            'pickup_odometer_km' => ['nullable', 'integer', 'min:0', 'max:99999999'],
        ]);

        try {
            $contract = $this->rentalService->checkoutVehicle(
                $rental,
                $request->user(),
                isset($validated['pickup_odometer_km']) ? (int) $validated['pickup_odometer_km'] : null,
            );
        } catch (DomainRuleException $e) {
            return redirect()->route('rentals.show', $rental)->with('error', $e->getMessage());
        }

        return redirect()->route('rentals.show', $contract)
            ->with('success', sprintf('Vehicle %s checked out under contract %s.', $contract->vehicle->plate_number, $contract->contract_code));
    }

    public function processReturn(ProcessReturnRequest $request, RentalContract $rental): RedirectResponse
    {
        Gate::authorize('processReturn', $rental);

        try {
            $inspection = $this->rentalService->processReturn($rental, $request->validated(), $request->user());
        } catch (DomainRuleException $e) {
            return redirect()->route('rentals.show', $rental)->withInput()->with('error', $e->getMessage());
        }

        $vehicleStatus = $inspection->requiresMaintenance() ? 'maintenance' : 'available';

        return redirect()->route('rentals.show', $rental)
            ->with(
                'success',
                sprintf(
                    'Vehicle returned and inspected. Total penalty: PHP %.2f. Vehicle marked as %s.',
                    $inspection->calculateTotalPenalty(),
                    $vehicleStatus,
                )
            );
    }

    public function cancel(Request $request, RentalContract $rental): RedirectResponse
    {
        Gate::authorize('cancel', $rental);

        $validated = $request->validate([
            'cancellation_reason' => ['required', 'string', 'max:500'],
        ]);

        try {
            $contract = $this->rentalService->cancelContract(
                $rental,
                (string) $validated['cancellation_reason'],
                $request->user(),
            );
        } catch (DomainRuleException $e) {
            return redirect()->route('rentals.show', $rental)->with('error', $e->getMessage());
        }

        return redirect()->route('rentals.show', $contract)
            ->with('success', sprintf('Rental contract %s has been cancelled.', $contract->contract_code));
    }
}
