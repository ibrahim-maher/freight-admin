<?php

// app/Http/Controllers/LoadController.php - Enhanced Version
namespace App\Http\Controllers;

use App\Repositories\LoadRepository;
use App\Repositories\UserRepository;
use App\Repositories\VehicleRepository;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Carbon\Carbon;

class LoadController extends Controller
{
    public function __construct(
        private LoadRepository $loadRepository,
        private UserRepository $userRepository,
        private VehicleRepository $vehicleRepository
    ) {}

    public function index(Request $request)
    {
        $user = Auth::user();
        $filters = $request->only([
            'status', 'category', 'pickup_state', 'delivery_state', 
            'min_weight', 'max_weight', 'min_rate', 'max_rate'
        ]);
        
        // Base query based on user role
        $loads = match ($user->role) {
            'shipper' => collect($this->loadRepository->findByShipper($user->getId())),
            'driver' => $request->get('view') === 'assigned' 
                ? collect($this->loadRepository->findByDriver($user->getId()))
                : collect($this->loadRepository->findByStatus('posted')),
            default => collect($this->loadRepository->all())
        };
        
        // Apply filters
        if (!empty($filters)) {
            $loads = collect($this->loadRepository->searchLoads($filters));
        }
        
        $loads = $loads->sortByDesc('createdAt');
        
        return view('loads.index', compact('loads', 'filters'));
    }

    public function show(string $id)
    {
        $load = $this->loadRepository->findOrFail($id);
        
        // Get related data
        $shipper = $load['shipperId'] ? $this->userRepository->find($load['shipperId']) : null;
        $assignedDriver = $load['assignedDriverId'] ? $this->userRepository->find($load['assignedDriverId']) : null;
        $assignedVehicle = $load['assignedVehicleId'] ? $this->vehicleRepository->find($load['assignedVehicleId']) : null;
        
        // Get bids for this load (simplified - would need BidRepository)
        $bids = collect(); // TODO: Implement bids
        
        return view('loads.show', compact('load', 'shipper', 'assignedDriver', 'assignedVehicle', 'bids'));
    }

    public function create()
    {
        $this->authorize('create-load');
        
        return view('loads.create');
    }

    public function store(Request $request)
    {
        $this->authorize('create-load');
        
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'category' => ['required', 'string', 'in:general,automotive,electronics,food,hazmat,oversized'],
            'weight' => ['required', 'numeric', 'min:0'],
            'dimensions' => ['nullable', 'array'],
            'pickup' => ['required', 'array'],
            'pickup.address' => ['required', 'string'],
            'pickup.latitude' => ['required', 'numeric'],
            'pickup.longitude' => ['required', 'numeric'],
            'pickup.date' => ['required', 'date'],
            'delivery' => ['required', 'array'],
            'delivery.address' => ['required', 'string'],
            'delivery.latitude' => ['required', 'numeric'],
            'delivery.longitude' => ['required', 'numeric'],
            'delivery.date' => ['required', 'date'],
            'suggestedRate' => ['required', 'numeric', 'min:0'],
            'currency' => ['required', 'string', 'in:USD,EUR,CAD'],
            'truckType' => ['required', 'string'],
            'equipment' => ['nullable', 'array'],
            'specialRequirements' => ['nullable', 'array'],
            'expiresAt' => ['nullable', 'date'],
        ]);

        $user = Auth::user();

        $loadData = [
            'shipperId' => $user->getId(),
            'title' => $validated['title'],
            'description' => $validated['description'],
            'category' => $validated['category'],
            'weight' => $validated['weight'],
            'dimensions' => $validated['dimensions'] ?? [],
            'pickup' => $validated['pickup'],
            'delivery' => $validated['delivery'],
            'suggestedRate' => $validated['suggestedRate'],
            'currency' => $validated['currency'],
            'truckType' => $validated['truckType'],
            'equipment' => $validated['equipment'] ?? [],
            'specialRequirements' => $validated['specialRequirements'] ?? [],
        ];

        if ($validated['expiresAt']) {
            $updateData['expiresAt'] = Carbon::parse($validated['expiresAt'])->toISOString();
        }

        $this->loadRepository->update($id, $updateData);

        return redirect()->route('loads.show', $id)
            ->with('success', 'Load updated successfully.');
    }

    public function destroy(string $id)
    {
        $load = $this->loadRepository->findOrFail($id);
        $this->authorize('delete-load', $load);
        
        // Only allow deletion if load is not assigned or in progress
        if (in_array($load['status'], ['assigned', 'in_transit', 'delivered'])) {
            return back()->withErrors(['error' => 'Cannot delete load that is already assigned or in progress.']);
        }

        $this->loadRepository->delete($id);

        return redirect()->route('loads.index')
            ->with('success', 'Load deleted successfully.');
    }

    public function assign(Request $request, string $id)
    {
        $load = $this->loadRepository->findOrFail($id);
        $this->authorize('assign-load', $load);
        
        $validated = $request->validate([
            'driverId' => ['required', 'string'],
            'vehicleId' => ['required', 'string'],
            'finalRate' => ['nullable', 'numeric', 'min:0'],
        ]);

        // Verify driver and vehicle exist
        $driver = $this->userRepository->find($validated['driverId']);
        $vehicle = $this->vehicleRepository->find($validated['vehicleId']);

        if (!$driver || $driver['role'] !== 'driver') {
            throw ValidationException::withMessages(['driverId' => 'Invalid driver selected.']);
        }

        if (!$vehicle) {
            throw ValidationException::withMessages(['vehicleId' => 'Invalid vehicle selected.']);
        }

        $updateData = [
            'assignedDriverId' => $validated['driverId'],
            'assignedVehicleId' => $validated['vehicleId'],
            'status' => 'assigned',
        ];

        if ($validated['finalRate']) {
            $updateData['finalRate'] = $validated['finalRate'];
        }

        $this->loadRepository->update($id, $updateData);

        return back()->with('success', 'Load assigned successfully.');
    }

    public function updateStatus(Request $request, string $id)
    {
        $load = $this->loadRepository->findOrFail($id);
        $this->authorize('update-load-status', $load);
        
        $validated = $request->validate([
            'status' => ['required', 'string', 'in:posted,bidding,assigned,in_transit,delivered,completed,cancelled'],
        ]);

        $this->loadRepository->update($id, ['status' => $validated['status']]);

        return back()->with('success', 'Load status updated successfully.');
    }
}