<?php

// app/Http/Controllers/DashboardController.php - Enhanced Version
namespace App\Http\Controllers;

use App\Services\RepositoryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private RepositoryService $repositoryService
    ) {}

    public function index(): View
    {
        $user = Auth::user();
        
        return match ($user->role) {
            'admin' => $this->adminDashboard(),
            'shipper' => $this->shipperDashboard(),
            'driver' => $this->driverDashboard(),
            'fleet_owner' => $this->fleetOwnerDashboard(),
            default => $this->defaultDashboard()
        };
    }

    protected function adminDashboard(): View
    {
        $stats = $this->repositoryService->getStats();
        
        // Get recent users and loads
        $recentUsers = collect($this->repositoryService->users->all())
            ->sortByDesc('createdAt')
            ->take(10);
            
        $recentLoads = collect($this->repositoryService->loads->all())
            ->sortByDesc('createdAt')
            ->take(10);

        return view('dashboard.admin', compact('stats', 'recentUsers', 'recentLoads'));
    }

    protected function shipperDashboard(): View
    {
        $user = Auth::user();
        $loads = collect($this->repositoryService->loads->findByShipper($user->getId()));
        
        $stats = [
            'totalLoads' => $loads->count(),
            'activeLoads' => $loads->whereIn('status', ['posted', 'bidding', 'assigned', 'in_transit'])->count(),
            'completedLoads' => $loads->where('status', 'completed')->count(),
            'totalSpent' => 0, // Calculate from payments
        ];

        $recentLoads = $loads->sortByDesc('createdAt')->take(5);
        $notifications = collect($this->repositoryService->users->find($user->getId())['notifications'] ?? [])->take(5);
        
        return view('dashboard.shipper', compact('stats', 'recentLoads', 'notifications'));
    }

    protected function driverDashboard(): View
    {
        $user = Auth::user();
        $assignedLoads = collect($this->repositoryService->loads->findByDriver($user->getId()));
        $vehicles = collect($this->repositoryService->vehicles->findByOwner($user->getId()));
        
        $stats = [
            'assignedLoads' => $assignedLoads->count(),
            'activeTrips' => $assignedLoads->where('status', 'in_transit')->count(),
            'completedTrips' => $assignedLoads->where('status', 'completed')->count(),
            'totalEarnings' => 0, // Calculate from payments
            'totalVehicles' => $vehicles->count(),
        ];

        $recentLoads = $assignedLoads->sortByDesc('updatedAt')->take(5);
        $notifications = collect($this->repositoryService->users->find($user->getId())['notifications'] ?? [])->take(5);
        
        return view('dashboard.driver', compact('stats', 'recentLoads', 'notifications', 'vehicles'));
    }

    protected function fleetOwnerDashboard(): View
    {
        $user = Auth::user();
        $vehicles = collect($this->repositoryService->vehicles->findByOwner($user->getId()));
        
        $stats = [
            'totalVehicles' => $vehicles->count(),
            'activeVehicles' => $vehicles->where('isActive', true)->count(),
            'totalDrivers' => 0, // Calculate drivers using vehicles
            'totalEarnings' => 0, // Calculate fleet earnings
        ];

        $recentActivity = collect(); // Recent vehicle/driver activity
        $notifications = collect($this->repositoryService->users->find($user->getId())['notifications'] ?? [])->take(5);
        
        return view('dashboard.fleet', compact('stats', 'vehicles', 'recentActivity', 'notifications'));
    }

    protected function defaultDashboard(): View
    {
        $user = Auth::user();
        return view('dashboard.default', compact('user'));
    }
}