<!-- resources/views/dashboard/admin.blade.php -->
<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ __('Admin Dashboard') }}
            </h2>
            <div class="flex items-center space-x-3">
                <x-dynamic-button color="blue" href="{{ route('admin.users.create') }}">
                    Add New User
                </x-dynamic-button>
                <x-dynamic-button variant="outline" color="gray" href="{{ route('admin.analytics') }}">
                    View Analytics
                </x-dynamic-button>
            </div>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            
            <!-- Stats Overview -->
            <x-stats-grid :stats="[
                [
                    'label' => 'Total Users',
                    'value' => number_format($stats['totalUsers']),
                    'color' => 'blue',
                    'icon' => '<svg fill="currentColor" viewBox="0 0 20 20"><path d="M13 6a3 3 0 11-6 0 3 3 0 016 0zM18 8a2 2 0 11-4 0 2 2 0 014 0zM14 15a4 4 0 00-8 0v3h8v-3z"></path></svg>',
                    'change' => 12
                ],
                [
                    'label' => 'Active Loads',
                    'value' => number_format($stats['activeLoads']),
                    'color' => 'green',
                    'icon' => '<svg fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M6 6V5a3 3 0 013-3h2a3 3 0 013 3v1h2a2 2 0 012 2v6a2 2 0 01-2 2H4a2 2 0 01-2-2V8a2 2 0 012-2h2zm4-3a1 1 0 00-1 1v1h2V4a1 1 0 00-1-1z" clip-rule="evenodd"></path></svg>',
                    'change' => 8
                ],
                [
                    'label' => 'Total Revenue',
                    'value' => '$' . number_format($stats['totalRevenue']),
                    'color' => 'yellow',
                    'icon' => '<svg fill="currentColor" viewBox="0 0 20 20"><path d="M8.433 7.418c.155-.103.346-.196.567-.267v1.698a2.305 2.305 0 01-.567-.267C8.07 8.34 8 8.114 8 8c0-.114.07-.34.433-.582zM11 12.849v-1.698c.22.071.412.164.567.267.364.243.433.468.433.582 0 .114-.07.34-.433.582a2.305 2.305 0 01-.567.267z"></path><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm1-13a1 1 0 10-2 0v.092a4.535 4.535 0 00-1.676.662C6.602 6.234 6 7.009 6 8c0 .99.602 1.765 1.324 2.246.48.32 1.054.545 1.676.662v1.941c-.391-.127-.68-.317-.843-.504a1 1 0 10-1.51 1.31c.562.649 1.413 1.076 2.353 1.253V15a1 1 0 102 0v-.092a4.535 4.535 0 001.676-.662C13.398 13.766 14 12.991 14 12c0-.99-.602-1.765-1.324-2.246A4.535 4.535 0 0011 9.092V7.151c.391.127.68.317.843.504a1 1 0 101.51-1.31c-.562-.649-1.413-1.076-2.353-1.253V5z" clip-rule="evenodd"></path></svg>',
                    'change' => 23
                ],
                [
                    'label' => 'Pending Payments',
                    'value' => number_format($stats['pendingPayments']),
                    'color' => 'red',
                    'icon' => '<svg fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm1-12a1 1 0 10-2 0v4a1 1 0 00.293.707l2.828 2.829a1 1 0 101.415-1.415L11 9.586V6z" clip-rule="evenodd"></path></svg>',
                    'change' => -5
                ]
            ]" />

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- Recent Users -->
                <x-dynamic-card color="white" class="h-fit">
                    <x-slot name="title">Recent Users</x-slot>
                    <x-slot name="actions">
                        <a href="{{ route('admin.users.index') }}" class="text-sm text-blue-600 hover:text-blue-800">
                            View all
                        </a>
                    </x-slot>

                    <x-data-table 
                        :headers="[
                            ['key' => 'name', 'label' => 'User', 'type' => 'avatar'],
                            ['key' => 'role', 'label' => 'Role', 'type' => 'badge'],
                            ['key' => 'createdAt', 'label' => 'Joined', 'type' => 'date', 'format' => 'M j']
                        ]"
                        :data="$recentUsers->map(fn($user) => [
                            'id' => $user['id'],
                            'name' => ($user['firstName'] ?? '') . ' ' . ($user['lastName'] ?? ''),
                            'firstName' => $user['firstName'] ?? '',
                            'lastName' => $user['lastName'] ?? '',
                            'email' => $user['email'] ?? '',
                            'role' => $user['role'] ?? '',
                            'createdAt' => $user['createdAt'] ?? '',
                            'profilePicture' => $user['profilePicture'] ?? null
                        ])->toArray()"
                        :actions="[
                            [
                                'type' => 'link',
                                'label' => 'View',
                                'url' => fn($row) => route('admin.users.show', $row['id']),
                                'color' => 'blue',
                                'icon' => '<svg class=\"h-4 w-4\" fill=\"none\" stroke=\"currentColor\" viewBox=\"0 0 24 24\"><path stroke-linecap=\"round\" stroke-linejoin=\"round\" stroke-width=\"2\" d=\"M15 12a3 3 0 11-6 0 3 3 0 016 0z\"></path><path stroke-linecap=\"round\" stroke-linejoin=\"round\" stroke-width=\"2\" d=\"M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z\"></path></svg>'
                            ]
                        ]"
                        size="sm"
                    />
                </x-dynamic-card>

                <!-- Recent Loads -->
                <x-dynamic-card color="white" class="h-fit">
                    <x-slot name="title">Recent Loads</x-slot>
                    <x-slot name="actions">
                        <a href="{{ route('loads.index') }}" class="text-sm text-blue-600 hover:text-blue-800">
                            View all
                        </a>
                    </x-slot>

                    <x-data-table 
                        :headers="[
                            ['key' => 'title', 'label' => 'Load'],
                            ['key' => 'status', 'label' => 'Status', 'type' => 'status'],
                            ['key' => 'suggestedRate', 'label' => 'Rate', 'type' => 'currency']
                        ]"
                        :data="$recentLoads->map(fn($load) => [
                            'id' => $load['id'],
                            'title' => $load['title'] ?? 'Untitled Load',
                            'status' => $load['status'] ?? 'unknown',
                            'suggestedRate' => $load['suggestedRate'] ?? 0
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
                        size="sm"
                    />
                </x-dynamic-card>
            </div>

            <!-- Quick Actions -->
            <x-dynamic-card color="gray" class="bg-gradient-to-r from-blue-50 to-indigo-50">
                <x-slot name="title">Quick Actions</x-slot>
                
                <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <x-dynamic-button color="blue" class="w-full justify-center" href="{{ route('admin.users.create') }}">
                        <svg class="h-5 w-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                        </svg>
                        Add User
                    </x-dynamic-button>
                    
                    <x-dynamic-button variant="outline" color="green" class="w-full justify-center" href="{{ route('loads.index') }}">
                        <svg class="h-5 w-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path>
                        </svg>
                        Manage Loads
                    </x-dynamic-button>
                    
                    <x-dynamic-button variant="outline" color="yellow" class="w-full justify-center" href="{{ route('admin.reports') }}">
                        <svg class="h-5 w-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                        </svg>
                        Reports
                    </x-dynamic-button>
                    
                    <x-dynamic-button variant="outline" color="purple" class="w-full justify-center" href="{{ route('admin.settings') }}">
                        <svg class="h-5 w-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                        </svg>
                        Settings
                    </x-dynamic-button>
                </div>
            </x-dynamic-card>
        </div>
    </div>
</x-app-layout>