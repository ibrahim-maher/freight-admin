<!-- resources/views/dashboard/driver.blade.php -->
<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ __('Driver Dashboard') }}
            </h2>
            <div class="flex items-center space-x-3">
                <x-dynamic-button color="green" href="{{ route('loads.index') }}">
                    Find Loads
                </x-dynamic-button>
                <x-dynamic-button variant="outline" color="blue" href="{{ route('vehicles.index') }}">
                    My Vehicles
                </x-dynamic-button>
            </div>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            
            <!-- Stats Overview -->
            <x-stats-grid :stats="[
                [
                    'label' => 'Assigned Loads',
                    'value' => number_format($stats['assignedLoads']),
                    'color' => 'blue',
                    'icon' => '<svg fill=\"currentColor\" viewBox=\"0 0 20 20\"><path fill-rule=\"evenodd\" d=\"M6 6V5a3 3 0 013-3h2a3 3 0 013 3v1h2a2 2 0 012 2v6a2 2 0 01-2 2H4a2 2 0 01-2-2V8a2 2 0 012-2h2z\" clip-rule=\"evenodd\"></path></svg>'
                ],
                [
                    'label' => 'Active Trips',
                    'value' => number_format($stats['activeTrips']),
                    'color' => 'yellow',
                    'icon' => '<svg fill=\"currentColor\" viewBox=\"0 0 20 20\"><path fill-rule=\"evenodd\" d=\"M10 18a8 8 0 100-16 8 8 0 000 16zm1-12a1 1 0 10-2 0v4a1 1 0 00.293.707l2.828 2.829a1 1 0 101.415-1.415L11 9.586V6z\" clip-rule=\"evenodd\"></path></svg>'
                ],
                [
                    'label' => 'Completed Trips',
                    'value' => number_format($stats['completedTrips']),
                    'color' => 'green',
                    'icon' => '<svg fill=\"currentColor\" viewBox=\"0 0 20 20\"><path fill-rule=\"evenodd\" d=\"M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z\" clip-rule=\"evenodd\"></path></svg>'
                ],
                [
                    'label' => 'Total Earnings',
                    'value' => ' . number_format($stats['totalEarnings']),
                    'color' => 'purple',
                    'icon' => '<svg fill=\"currentColor\" viewBox=\"0 0 20 20\"><path d=\"M8.433 7.418c.155-.103.346-.196.567-.267v1.698a2.305 2.305 0 01-.567-.267C8.07 8.34 8 8.114 8 8c0-.114.07-.34.433-.582z\"></path></svg>'
                ]
            ]" />

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- Assigned Loads -->
                <div class="lg:col-span-2">
                    <x-dynamic-card color="white">
                        <x-slot name="title">My Assigned Loads</x-slot>
                        <x-slot name="actions">
                            <a href="{{ route('driver.loads.assigned') }}" class="text-sm text-blue-600 hover:text-blue-800">
                                View all assigned
                            </a>
                        </x-slot>

                        <x-data-table 
                            :headers="[
                                ['key' => 'title', 'label' => 'Load'],
                                ['key' => 'route', 'label' => 'Route'],
                                ['key' => 'status', 'label' => 'Status', 'type' => 'status'],
                                ['key' => 'rate', 'label' => 'Rate', 'type' => 'currency']
                            ]"
                            :data="$recentLoads->map(fn($load) => [
                                'id' => $load['id'],
                                'title' => $load['title'] ?? 'Load #' . substr($load['id'], 0, 8),
                                'route' => ($load['pickup']['address'] ?? 'Unknown') . ' → ' . ($load['delivery']['address'] ?? 'Unknown'),
                                'status' => $load['status'] ?? 'unknown',
                                'rate' => $load['finalRate'] ?? $load['suggestedRate'] ?? 0
                            ])->toArray()"
                            :actions="[
                                [
                                    'type' => 'link',
                                    'label' => 'View',
                                    'url' => fn($row) => route('loads.show', $row['id']),
                                    'color' => 'blue',
                                    'icon' => '<svg class=\"h-4 w-4\" fill=\"none\" stroke=\"currentColor\" viewBox=\"0 0 24 24\"><path stroke-linecap=\"round\" stroke-linejoin=\"round\" stroke-width=\"2\" d=\"M15 12a3 3 0 11-6 0 3 3 0 016 0z\"></path></svg>'
                                ]
                            ]"
                        />
                    </x-dynamic-card>
                </div>

                <!-- Sidebar -->
                <div class="space-y-6">
                    <!-- My Vehicles -->
                    <x-dynamic-card color="green" size="sm">
                        <x-slot name="title">My Vehicles ({{ $vehicles->count() }})</x-slot>
                        
                        <div class="space-y-3">
                            @forelse($vehicles->take(3) as $vehicle)
                                <div class="flex items-center justify-between p-3 bg-white rounded-lg border">
                                    <div>
                                        <p class="text-sm font-medium text-gray-900">
                                            {{ $vehicle['make'] }} {{ $vehicle['model'] }}
                                        </p>
                                        <p class="text-xs text-gray-500">
                                            {{ $vehicle['licensePlate'] }}
                                        </p>
                                    </div>
                                    <x-status-badge :status="$vehicle['isActive'] ? 'active' : 'inactive'" size="xs" />
                                </div>
                            @empty
                                <p class="text-sm text-gray-500 text-center py-4">No vehicles registered</p>
                            @endforelse
                        </div>

                        <x-slot name="footer">
                            <div class="flex justify-between">
                                <a href="{{ route('vehicles.index') }}" class="text-sm text-green-600 hover:text-green-800">
                                    Manage vehicles
                                </a>
                                <a href="{{ route('vehicles.create') }}" class="text-sm text-blue-600 hover:text-blue-800">
                                    Add vehicle
                                </a>
                            </div>
                        </x-slot>
                    </x-dynamic-card>

                    <!-- Quick Actions -->
                    <x-dynamic-card color="blue" size="sm">
                        <x-slot name="title">Quick Actions</x-slot>
                        
                        <div class="space-y-3">
                            <x-dynamic-button color="green" class="w-full justify-center" href="{{ route('loads.index') }}">
                                Browse Available Loads
                            </x-dynamic-button>
                            <x-dynamic-button variant="outline" color="blue" class="w-full justify-center" href="{{ route('bids.index') }}">
                                My Bids
                            </x-dynamic-button>
                            <x-dynamic-button variant="outline" color="purple" class="w-full justify-center" href="{{ route('driver.earnings') }}">
                                View Earnings
                            </x-dynamic-button>
                        </div>
                    </x-dynamic-card>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>