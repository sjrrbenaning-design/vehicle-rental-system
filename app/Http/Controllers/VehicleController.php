<?php

namespace App\Http\Controllers;

use App\Domain\Exceptions\DomainRuleException;
use App\Http\Requests\StoreVehicleRequest;
use App\Http\Requests\UpdateVehicleRequest;
use App\Models\Vehicle;
use App\Models\VehicleCategory;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class VehicleController extends Controller
{
    public function __construct(
        private readonly AuditService $auditService,
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Vehicle::class);

        $search = trim((string) $request->query('search', ''));
        $status = (string) $request->query('status', '');
        $categoryId = (string) $request->query('category_id', '');

        $vehicles = Vehicle::query()
            ->with('category')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($subQuery) use ($search): void {
                    $subQuery->where('plate_number', 'like', "%{$search}%")
                        ->orWhere('brand', 'like', "%{$search}%")
                        ->orWhere('model', 'like', "%{$search}%");
                });
            })
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->when($categoryId !== '', fn ($query) => $query->where('category_id', (int) $categoryId))
            ->orderBy('plate_number')
            ->paginate(10)
            ->withQueryString();

        $categories = VehicleCategory::query()->orderBy('name')->get();

        return view('vehicles.index', compact('vehicles', 'categories', 'search', 'status', 'categoryId'));
    }

    public function create(): View
    {
        Gate::authorize('create', Vehicle::class);

        $categories = VehicleCategory::query()->orderBy('name')->get();

        return view('vehicles.create', compact('categories'));
    }

    public function store(StoreVehicleRequest $request): RedirectResponse
    {
        Gate::authorize('create', Vehicle::class);

        $data = $request->validated();
        $data['plate_number'] = strtoupper($data['plate_number']);

        $vehicle = Vehicle::query()->create($data);

        $this->auditService->log(
            $request->user(),
            'vehicle.created',
            'Vehicle',
            $vehicle->id,
            null,
            [
                'plate_number' => $vehicle->plate_number,
                'status' => $vehicle->status,
                'odometer_km' => (int) $vehicle->odometer_km,
                'daily_rate' => (float) $vehicle->daily_rate,
            ],
        );

        return redirect()->route('vehicles.index')->with('success', 'Vehicle added to fleet.');
    }

    public function show(Vehicle $vehicle): View
    {
        Gate::authorize('view', $vehicle);

        $vehicle->load('category');

        return view('vehicles.show', compact('vehicle'));
    }

    public function edit(Vehicle $vehicle): View
    {
        Gate::authorize('update', $vehicle);

        $categories = VehicleCategory::query()->orderBy('name')->get();

        return view('vehicles.edit', compact('vehicle', 'categories'));
    }

    public function update(UpdateVehicleRequest $request, Vehicle $vehicle): RedirectResponse
    {
        Gate::authorize('update', $vehicle);

        $data = $request->validated();
        $data['plate_number'] = strtoupper($data['plate_number']);

        $oldValues = [
            'plate_number' => $vehicle->plate_number,
            'status' => $vehicle->status,
            'odometer_km' => (int) $vehicle->odometer_km,
            'daily_rate' => (float) $vehicle->daily_rate,
        ];

        try {
            $vehicle->updateOdometer((int) $data['odometer_km']);

            if ($data['status'] !== $vehicle->status) {
                if ($vehicle->status === Vehicle::STATUS_RENTED) {
                    throw new DomainRuleException(
                        sprintf('Vehicle %s is currently rented and its status can only be changed by processing the rental return.', $vehicle->plate_number)
                    );
                }

                if ($data['status'] === Vehicle::STATUS_RENTED) {
                    throw new DomainRuleException(
                        sprintf('Vehicle %s cannot be manually marked as rented. Check out the vehicle through a rental contract instead.', $vehicle->plate_number)
                    );
                }

                match ($data['status']) {
                    Vehicle::STATUS_AVAILABLE => $vehicle->markAsAvailable(),
                    Vehicle::STATUS_MAINTENANCE => $vehicle->markUnderMaintenance(),
                    Vehicle::STATUS_RETIRED => $vehicle->retire(),
                };
            }
        } catch (DomainRuleException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        $vehicle->fill([
            'category_id' => $data['category_id'],
            'plate_number' => $data['plate_number'],
            'brand' => $data['brand'],
            'model' => $data['model'],
            'year' => $data['year'],
            'daily_rate' => $data['daily_rate'],
        ]);
        $vehicle->save();

        $action = $oldValues['status'] !== $vehicle->status ? 'vehicle.status_changed' : 'vehicle.updated';
        $this->auditService->log(
            $request->user(),
            $action,
            'Vehicle',
            $vehicle->id,
            $oldValues,
            [
                'plate_number' => $vehicle->plate_number,
                'status' => $vehicle->status,
                'odometer_km' => (int) $vehicle->odometer_km,
                'daily_rate' => (float) $vehicle->daily_rate,
            ],
        );

        return redirect()->route('vehicles.index')->with('success', 'Vehicle details updated.');
    }

    public function destroy(Request $request, Vehicle $vehicle): RedirectResponse
    {
        Gate::authorize('delete', $vehicle);

        if ($vehicle->status === Vehicle::STATUS_RENTED) {
            return redirect()->route('vehicles.index')
                ->with('error', 'Cannot delete a vehicle that is currently rented.');
        }

        if ($vehicle->rentalContracts()->exists()) {
            return redirect()->route('vehicles.index')
                ->with('error', 'Cannot delete a vehicle with existing rental contracts. Retire the vehicle instead.');
        }

        $oldValues = [
            'plate_number' => $vehicle->plate_number,
            'status' => $vehicle->status,
        ];
        $vehicleId = $vehicle->id;

        $vehicle->delete();

        $this->auditService->log(
            $request->user(),
            'vehicle.deleted',
            'Vehicle',
            $vehicleId,
            $oldValues,
            null,
        );

        return redirect()->route('vehicles.index')->with('success', 'Vehicle deleted from fleet.');
    }
}
