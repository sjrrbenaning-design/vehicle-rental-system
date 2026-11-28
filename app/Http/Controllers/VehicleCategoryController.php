<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreVehicleCategoryRequest;
use App\Http\Requests\UpdateVehicleCategoryRequest;
use App\Models\VehicleCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class VehicleCategoryController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', VehicleCategory::class);

        $search = trim((string) $request->query('search', ''));

        $categories = VehicleCategory::query()
            ->withCount('vehicles')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            })
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('categories.index', compact('categories', 'search'));
    }

    public function create(): View
    {
        Gate::authorize('create', VehicleCategory::class);

        return view('categories.create');
    }

    public function store(StoreVehicleCategoryRequest $request): RedirectResponse
    {
        Gate::authorize('create', VehicleCategory::class);

        VehicleCategory::query()->create($request->validated());

        return redirect()->route('vehicle-categories.index')
            ->with('success', 'Vehicle category created successfully.');
    }

    public function show(VehicleCategory $vehicleCategory): RedirectResponse
    {
        Gate::authorize('view', $vehicleCategory);

        return redirect()->route('vehicles.index', ['category_id' => $vehicleCategory->id]);
    }

    public function edit(VehicleCategory $vehicleCategory): View
    {
        Gate::authorize('update', $vehicleCategory);

        return view('categories.edit', ['category' => $vehicleCategory]);
    }

    public function update(UpdateVehicleCategoryRequest $request, VehicleCategory $vehicleCategory): RedirectResponse
    {
        Gate::authorize('update', $vehicleCategory);

        $vehicleCategory->update($request->validated());

        return redirect()->route('vehicle-categories.index')
            ->with('success', 'Vehicle category updated successfully.');
    }

    public function destroy(VehicleCategory $vehicleCategory): RedirectResponse
    {
        Gate::authorize('delete', $vehicleCategory);

        if ($vehicleCategory->vehicles()->exists()) {
            return redirect()->route('vehicle-categories.index')
                ->with('error', 'Cannot delete a category that still has vehicles assigned.');
        }

        $vehicleCategory->delete();

        return redirect()->route('vehicle-categories.index')
            ->with('success', 'Vehicle category deleted successfully.');
    }
}
