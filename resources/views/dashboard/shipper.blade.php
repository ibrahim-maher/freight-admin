<!-- resources/views/dashboard/shipper.blade.php -->
<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ __('Shipper Dashboard') }}
            </h2>
            <x-dynamic-button color="blue" href="{{ route('loads.create') }}">
                Post New Load
            </x-dynamic-button>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            
            <!-- Stats Overview -->
            <x-stats-grid :stats="[
                [
                    'label' => 'Total Loads',
                    'value' => number_format($stats['totalLoads']),
                    'color' => 'blue',
                    'icon' => '<svg fill=\"currentColor\" viewBox=\"0 0 20 20\"><path fill-rule=\"evenodd\" d=\"M6 6V5a3 3 0 013-3h2a3 3 0 013 3v1h2a2 2 0 012 2v6a2 2 0 01-2 2H4a2 2 0 01-2-2V8a2 2 0 012-2h2zm4-3a1 1 0 00-1 1v1h2V4a1 1 0 00-1-1z\" clip-rule=\"evenodd\"></path></svg>'
                ],
                [
                    'label' => 'Active Loads',
                    'value' => number_format($stats['activeLoads']),
                    'color' => 'yellow',
                    'icon' => '<svg fill=\"currentColor\" viewBox=\"0 0 20 20\"><path fill-rule=\"evenodd\" d=\"M10 18a8 8 0 100-16 8 8 0 000 16zm1-12a1 1 0 10-2 0v4a1 1 0 00.293.707l2.828 2.829a1 1 0 101.415-1.415L11 9.586V6z\" clip-rule=\"evenodd\"></path></svg>'
                ],
                [
                    'label' => 'Completed',
                    'value' => number_format($stats['completedLoads']),
                    'color' => 'green',
                    'icon' => '<svg fill=\"currentColor\" viewBox=\"0 0 20 20\"><path fill-rule=\"evenodd\" d=\"M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z\" clip-rule=\"evenodd\"></path></svg>'
                ],
                [
                    'label' => 'Total Spent',
                    'value' => ' . number_format($stats['totalSpent']),
                    'color' => 'red',
                    'icon' => '<svg fill=\"currentColor\" viewBox=\"0 0 20 20\"><path d=\"M8.433 7.418c.155-.103.346-.196.567-.267v1.698a2.305 2.305 0 01-.567-.267C8.07 8.34 8 8.114 8 8c0-.114.07-.34.433-.582z\"></path></svg>'
                ]
            ]" />

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- Recent Loads -->
                <div class="lg:col-span-2">
                    <x-dynamic-card color="white">
                        <x-slot name="title">My Recent Loads</x-slot>
                        <x-slot name="actions">
                            <a href="{{ route('loads.index') }}" class="text-sm text-blue-600 hover:text-blue-800">
                                View all loads
                            </a>
                        </x-slot>

                        <x-data-table 
                            :headers="[
                                ['key' => 'title', 'label' => 'Load Title'],
                                ['key' => 'route', 'label' => 'Route'],
                                ['key' => 'status', 'label' => 'Status', 'type' => 'status'],
                                ['key' => 'rate', 'label' => 'Rate', 'type' => 'currency']
                            ]"
                            :data="$recentLoads->map(fn($load) => [
                                'id' => $load['id'],
                                'title' => $load['title'] ?? 'Untitled Load',
                                'route' => ($load['pickup']['address'] ?? 'Unknown') . ' → ' . ($load['delivery']['address'] ?? 'Unknown'),
                                'status' => $load['status'] ?? 'unknown',
                                'rate' => $load['finalRate'] ?? $load['suggestedRate'] ?? 0
                            ])->toArray()"
                            :actions="[
                                [
                                    'type' => 'link',
                                    'label' => 'View Details',
                                    'url' => fn($row) => route('loads.show', $row['id']),
                                    'color' => 'blue',
                                    'icon' => '<svg class=\"h-4 w-4\" fill=\"none\" stroke=\"currentColor\" viewBox=\"0 0 24 24\"><path stroke-linecap=\"round\" stroke-linejoin=\"round\" stroke-width=\"2\" d=\"M15 12a3 3 0 11-6 0 3 3 0 016 0z\"></path></svg>'
                                ]
                            ]"
                        />
                    </x-dynamic-card>
                </div>

                <!-- Notifications & Quick Actions -->
                <div class="space-y-6">
                    <!-- Notifications -->
                    <x-dynamic-card color="blue" size="sm">
                        <x-slot name="title">Recent Notifications</x-slot>
                        
                        <div class="space-y-3">
                            @forelse($notifications as $notification)
                                <div class="flex items-start space-x-3 p-3 bg-white rounded-lg border">
                                    <div class="flex-shrink-0">
                                        <div class="h-2 w-2 bg-blue-500 rounded-full"></div>
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <p class="text-sm font-medium text-gray-900">
                                            {{ $notification['title'] ?? 'Notification' }}
                                        </p>
                                        <p class="text-xs text-gray-500">
                                            {{ \Carbon\Carbon::parse($notification['createdAt'])->diffForHumans() }}
                                        </p>
                                    </div>
                                </div>
                            @empty
                                <p class="text-sm text-gray-500 text-center py-4">No recent notifications</p>
                            @endforelse
                        </div>

                        <x-slot name="footer">
                            <a href="{{ route('notifications.index') }}" class="text-sm text-blue-600 hover:text-blue-800">
                                View all notifications
                            </a>
                        </x-slot>
                    </x-dynamic-card>

                    <!-- Quick Actions -->
                    <x-dynamic-card color="green" size="sm">
                        <x-slot name="title">Quick Actions</x-slot>
                        
                        <div class="space-y-3">
                            <x-dynamic-button color="blue" class="w-full justify-center" href="{{ route('loads.create') }}">
                                Post New Load
                            </x-dynamic-button>
                            <x-dynamic-button variant="outline" color="green" class="w-full justify-center" href="{{ route('loads.index') }}">
                                Manage Loads
                            </x-dynamic-button>
                            <x-dynamic-button variant="outline" color="purple" class="w-full justify-center" href="{{ route('payments.index') }}">
                                View Payments
                            </x-dynamic-button>
                        </div>
                    </x-dynamic-card>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
