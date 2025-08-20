<?php

namespace App\Services;

use App\Repositories\UserRepository;
use App\Repositories\LoadRepository;
use App\Repositories\VehicleRepository;
use App\Repositories\BidRepository;
use App\Repositories\TripRepository;
use App\Repositories\PaymentRepository;
use App\Repositories\NotificationRepository;
use App\Repositories\ReviewRepository;
use Carbon\Carbon;

class RepositoryService
{
    public UserRepository $users;
    public LoadRepository $loads;
    public VehicleRepository $vehicles;
    public BidRepository $bids;
    public TripRepository $trips;
    public PaymentRepository $payments;
    public NotificationRepository $notifications;
    public ReviewRepository $reviews;

    public function __construct(
        UserRepository $users,
        LoadRepository $loads,
        VehicleRepository $vehicles,
        BidRepository $bids = null,
        TripRepository $trips = null,
        PaymentRepository $payments = null,
        NotificationRepository $notifications = null,
        ReviewRepository $reviews = null
    ) {
        $this->users = $users;
        $this->loads = $loads;
        $this->vehicles = $vehicles;
        
        // Optional repositories (create if they exist)
        // $this->bids = $bids ?: $this->createFallbackRepository('bids');
        // $this->trips = $trips ?: $this->createFallbackRepository('trips');
        // $this->payments = $payments ?: $this->createFallbackRepository('payments');
        // $this->notifications = $notifications ?: $this->createFallbackRepository('notifications');
        // $this->reviews = $reviews ?: $this->createFallbackRepository('reviews');
    }

    /**
     * Get comprehensive statistics across all repositories
     */
    public function getStats(): array
    {
        return [
            'users' => $this->getUserStats(),
            'loads' => $this->getLoadStats(),
            'vehicles' => $this->getVehicleStats(),
            'bids' => $this->getBidStats(),
            'trips' => $this->getTripStats(),
            'payments' => $this->getPaymentStats(),
            'system' => $this->getSystemStats(),
        ];
    }

    /**
     * Get user statistics
     */
    public function getUserStats(): array
    {
        $allUsers = $this->users->all();
        
        $stats = [
            'total' => count($allUsers),
            'active' => 0,
            'inactive' => 0,
            'verified' => 0,
            'unverified' => 0,
            'by_role' => [
                'admin' => 0,
                'shipper' => 0,
                'driver' => 0,
                'fleet_owner' => 0,
            ],
            'recent_registrations' => 0,
        ];

        $weekAgo = Carbon::now()->subWeek();

        foreach ($allUsers as $user) {
            // Count by status
            if ($user['isActive'] ?? false) {
                $stats['active']++;
            } else {
                $stats['inactive']++;
            }

            if ($user['isVerified'] ?? false) {
                $stats['verified']++;
            } else {
                $stats['unverified']++;
            }

            // Count by role
            $role = $user['role'] ?? 'unknown';
            if (isset($stats['by_role'][$role])) {
                $stats['by_role'][$role]++;
            }

            // Count recent registrations
            if (isset($user['createdAt'])) {
                try {
                    $createdAt = Carbon::parse($user['createdAt']);
                    if ($createdAt->isAfter($weekAgo)) {
                        $stats['recent_registrations']++;
                    }
                } catch (\Exception $e) {
                    // Skip invalid dates
                }
            }
        }

        return $stats;
    }

    /**
     * Get load statistics
     */
    public function getLoadStats(): array
    {
        $allLoads = $this->loads->all();
        
        $stats = [
            'total' => count($allLoads),
            'by_status' => [
                'posted' => 0,
                'bidding' => 0,
                'assigned' => 0,
                'in_transit' => 0,
                'delivered' => 0,
                'completed' => 0,
                'cancelled' => 0,
            ],
            'by_category' => [],
            'active' => 0,
            'average_rate' => 0,
            'total_value' => 0,
            'recent_posts' => 0,
        ];

        $weekAgo = Carbon::now()->subWeek();
        $totalRate = 0;
        $rateCount = 0;

        foreach ($allLoads as $load) {
            // Count by status
            $status = $load['status'] ?? 'unknown';
            if (isset($stats['by_status'][$status])) {
                $stats['by_status'][$status]++;
            }

            // Count active loads
            if (in_array($status, ['posted', 'bidding', 'assigned', 'in_transit'])) {
                $stats['active']++;
            }

            // Count by category
            $category = $load['category'] ?? 'unknown';
            if (!isset($stats['by_category'][$category])) {
                $stats['by_category'][$category] = 0;
            }
            $stats['by_category'][$category]++;

            // Calculate rates
            $rate = $load['finalRate'] ?? $load['suggestedRate'] ?? 0;
            if ($rate > 0) {
                $totalRate += $rate;
                $rateCount++;
                $stats['total_value'] += $rate;
            }

            // Count recent posts
            if (isset($load['createdAt'])) {
                try {
                    $createdAt = Carbon::parse($load['createdAt']);
                    if ($createdAt->isAfter($weekAgo)) {
                        $stats['recent_posts']++;
                    }
                } catch (\Exception $e) {
                    // Skip invalid dates
                }
            }
        }

        $stats['average_rate'] = $rateCount > 0 ? round($totalRate / $rateCount, 2) : 0;

        return $stats;
    }

    /**
     * Get vehicle statistics
     */
    public function getVehicleStats(): array
    {
        $allVehicles = $this->vehicles->all();
        
        $stats = [
            'total' => count($allVehicles),
            'active' => 0,
            'inactive' => 0,
            'by_type' => [],
            'by_owner_role' => [
                'driver' => 0,
                'fleet_owner' => 0,
            ],
            'average_capacity' => 0,
            'recent_additions' => 0,
        ];

        $weekAgo = Carbon::now()->subWeek();
        $totalCapacity = 0;
        $capacityCount = 0;

        foreach ($allVehicles as $vehicle) {
            // Count by status
            if ($vehicle['isActive'] ?? false) {
                $stats['active']++;
            } else {
                $stats['inactive']++;
            }

            // Count by type
            $type = $vehicle['type'] ?? 'unknown';
            if (!isset($stats['by_type'][$type])) {
                $stats['by_type'][$type] = 0;
            }
            $stats['by_type'][$type]++;

            // Count by owner role
            if (isset($vehicle['ownerId'])) {
                $owner = $this->users->find($vehicle['ownerId']);
                if ($owner) {
                    $ownerRole = $owner['role'] ?? 'unknown';
                    if (isset($stats['by_owner_role'][$ownerRole])) {
                        $stats['by_owner_role'][$ownerRole]++;
                    }
                }
            }

            // Calculate capacity
            $capacity = $vehicle['capacity'] ?? 0;
            if ($capacity > 0) {
                $totalCapacity += $capacity;
                $capacityCount++;
            }

            // Count recent additions
            if (isset($vehicle['createdAt'])) {
                try {
                    $createdAt = Carbon::parse($vehicle['createdAt']);
                    if ($createdAt->isAfter($weekAgo)) {
                        $stats['recent_additions']++;
                    }
                } catch (\Exception $e) {
                    // Skip invalid dates
                }
            }
        }

        $stats['average_capacity'] = $capacityCount > 0 ? round($totalCapacity / $capacityCount, 2) : 0;

        return $stats;
    }

    /**
     * Get bid statistics (with fallback if repository doesn't exist)
     */
    public function getBidStats(): array
    {
        try {
            $allBids = $this->bids->all();
            
            $stats = [
                'total' => count($allBids),
                'pending' => 0,
                'accepted' => 0,
                'rejected' => 0,
                'average_amount' => 0,
                'recent_bids' => 0,
            ];

            $weekAgo = Carbon::now()->subWeek();
            $totalAmount = 0;
            $amountCount = 0;

            foreach ($allBids as $bid) {
                // Count by status
                $status = $bid['status'] ?? 'pending';
                if (isset($stats[$status])) {
                    $stats[$status]++;
                }

                // Calculate amounts
                $amount = $bid['amount'] ?? 0;
                if ($amount > 0) {
                    $totalAmount += $amount;
                    $amountCount++;
                }

                // Count recent bids
                if (isset($bid['submittedAt'])) {
                    try {
                        $submittedAt = Carbon::parse($bid['submittedAt']);
                        if ($submittedAt->isAfter($weekAgo)) {
                            $stats['recent_bids']++;
                        }
                    } catch (\Exception $e) {
                        // Skip invalid dates
                    }
                }
            }

            $stats['average_amount'] = $amountCount > 0 ? round($totalAmount / $amountCount, 2) : 0;

            return $stats;
        } catch (\Exception $e) {
            return [
                'total' => 0,
                'pending' => 0,
                'accepted' => 0,
                'rejected' => 0,
                'average_amount' => 0,
                'recent_bids' => 0,
                'error' => 'Bid repository not available',
            ];
        }
    }

    /**
     * Get trip statistics
     */
    public function getTripStats(): array
    {
        try {
            $allTrips = $this->trips->all();
            
            $stats = [
                'total' => count($allTrips),
                'assigned' => 0,
                'in_progress' => 0,
                'completed' => 0,
                'total_miles' => 0,
                'recent_trips' => 0,
            ];

            $weekAgo = Carbon::now()->subWeek();
            $totalMiles = 0;

            foreach ($allTrips as $trip) {
                // Count by status
                $status = $trip['status'] ?? 'assigned';
                if (isset($stats[$status])) {
                    $stats[$status]++;
                }

                // Calculate total miles
                $miles = $trip['totalMiles'] ?? 0;
                if ($miles > 0) {
                    $totalMiles += $miles;
                }

                // Count recent trips
                if (isset($trip['createdAt'])) {
                    try {
                        $createdAt = Carbon::parse($trip['createdAt']);
                        if ($createdAt->isAfter($weekAgo)) {
                            $stats['recent_trips']++;
                        }
                    } catch (\Exception $e) {
                        // Skip invalid dates
                    }
                }
            }

            $stats['total_miles'] = $totalMiles;

            return $stats;
        } catch (\Exception $e) {
            return [
                'total' => 0,
                'assigned' => 0,
                'in_progress' => 0,
                'completed' => 0,
                'total_miles' => 0,
                'recent_trips' => 0,
                'error' => 'Trip repository not available',
            ];
        }
    }

    /**
     * Get payment statistics
     */
    public function getPaymentStats(): array
    {
        try {
            $allPayments = $this->payments->all();
            
            $stats = [
                'total' => count($allPayments),
                'pending' => 0,
                'processing' => 0,
                'completed' => 0,
                'total_amount' => 0,
                'escrow_amount' => 0,
                'recent_payments' => 0,
            ];

            $weekAgo = Carbon::now()->subWeek();
            $totalAmount = 0;
            $escrowAmount = 0;

            foreach ($allPayments as $payment) {
                // Count by status
                $status = $payment['status'] ?? 'pending';
                if (isset($stats[$status])) {
                    $stats[$status]++;
                }

                // Calculate amounts
                $amount = $payment['amount'] ?? 0;
                if ($amount > 0) {
                    $totalAmount += $amount;
                    
                    // Check if in escrow
                    if (in_array($status, ['pending', 'processing']) && !($payment['escrowReleased'] ?? false)) {
                        $escrowAmount += $amount;
                    }
                }

                // Count recent payments
                if (isset($payment['createdAt'])) {
                    try {
                        $createdAt = Carbon::parse($payment['createdAt']);
                        if ($createdAt->isAfter($weekAgo)) {
                            $stats['recent_payments']++;
                        }
                    } catch (\Exception $e) {
                        // Skip invalid dates
                    }
                }
            }

            $stats['total_amount'] = $totalAmount;
            $stats['escrow_amount'] = $escrowAmount;

            return $stats;
        } catch (\Exception $e) {
            return [
                'total' => 0,
                'pending' => 0,
                'processing' => 0,
                'completed' => 0,
                'total_amount' => 0,
                'escrow_amount' => 0,
                'recent_payments' => 0,
                'error' => 'Payment repository not available',
            ];
        }
    }

    /**
     * Get system statistics
     */
    public function getSystemStats(): array
    {
        return [
            'timestamp' => Carbon::now()->toISOString(),
            'database_type' => 'Firestore',
            'total_collections' => count(config('firebase.collections', [])),
            'collections' => array_values(config('firebase.collections', [])),
            'cache_enabled' => config('firebase.cache.token_ttl', 0) > 0,
        ];
    }

    /**
     * Search across all repositories
     */
    public function searchAll(string $query): array
    {
        $results = [
            'users' => [],
            'loads' => [],
            'vehicles' => [],
            'total' => 0,
        ];

        try {
            // Search users
            $results['users'] = $this->users->searchUsers($query);
            
            // Search loads
            $results['loads'] = $this->loads->search([
                'title' => $query,
                'description' => $query,
            ]);
            
            // Search vehicles
            $allVehicles = $this->vehicles->all();
            $results['vehicles'] = array_filter($allVehicles, function($vehicle) use ($query) {
                $searchFields = [
                    $vehicle['make'] ?? '',
                    $vehicle['model'] ?? '',
                    $vehicle['licensePlate'] ?? '',
                ];
                
                $searchString = strtolower(implode(' ', $searchFields));
                return strpos($searchString, strtolower($query)) !== false;
            });

            $results['total'] = count($results['users']) + count($results['loads']) + count($results['vehicles']);

        } catch (\Exception $e) {
            $results['error'] = $e->getMessage();
        }

        return $results;
    }

    /**
     * Get dashboard data for specific user role
     */
    public function getDashboardData(string $role, string $userId = null): array
    {
        switch ($role) {
            case 'admin':
                return $this->getAdminDashboardData();
            case 'shipper':
                return $this->getShipperDashboardData($userId);
            case 'driver':
                return $this->getDriverDashboardData($userId);
            case 'fleet_owner':
                return $this->getFleetOwnerDashboardData($userId);
            default:
                return $this->getDefaultDashboardData();
        }
    }

    /**
     * Get admin dashboard data
     */
    public function getAdminDashboardData(): array
    {
        return [
            'stats' => $this->getStats(),
            'recent_users' => array_slice($this->users->all(), 0, 10),
            'recent_loads' => array_slice($this->loads->all(), 0, 10),
            'system_health' => $this->getSystemHealth(),
        ];
    }

    /**
     * Get shipper dashboard data
     */
    public function getShipperDashboardData(string $userId): array
    {
        $userLoads = $this->loads->findByShipper($userId);
        
        return [
            'loads' => [
                'total' => count($userLoads),
                'active' => count(array_filter($userLoads, fn($load) => in_array($load['status'], ['posted', 'bidding', 'assigned', 'in_transit']))),
                'completed' => count(array_filter($userLoads, fn($load) => $load['status'] === 'completed')),
            ],
            'recent_loads' => array_slice($userLoads, 0, 5),
            'notifications' => $this->getRecentNotifications($userId, 5),
        ];
    }

    /**
     * Get driver dashboard data
     */
    public function getDriverDashboardData(string $userId): array
    {
        $assignedLoads = $this->loads->findByDriver($userId);
        $userVehicles = $this->vehicles->findByOwner($userId);
        
        return [
            'loads' => [
                'assigned' => count($assignedLoads),
                'active' => count(array_filter($assignedLoads, fn($load) => $load['status'] === 'in_transit')),
                'completed' => count(array_filter($assignedLoads, fn($load) => $load['status'] === 'completed')),
            ],
            'vehicles' => count($userVehicles),
            'recent_loads' => array_slice($assignedLoads, 0, 5),
            'vehicles_list' => $userVehicles,
            'notifications' => $this->getRecentNotifications($userId, 5),
        ];
    }

    /**
     * Get fleet owner dashboard data
     */
    public function getFleetOwnerDashboardData(string $userId): array
    {
        $userVehicles = $this->vehicles->findByOwner($userId);
        
        return [
            'vehicles' => [
                'total' => count($userVehicles),
                'active' => count(array_filter($userVehicles, fn($v) => $v['isActive'] ?? false)),
            ],
            'vehicles_list' => $userVehicles,
            'notifications' => $this->getRecentNotifications($userId, 5),
        ];
    }

    /**
     * Get default dashboard data
     */
    public function getDefaultDashboardData(): array
    {
        return [
            'message' => 'Welcome to Freight Admin',
            'stats' => [
                'total_loads' => count($this->loads->all()),
                'active_loads' => count($this->loads->findActive()),
            ],
        ];
    }

    /**
     * Get recent notifications for user
     */
    private function getRecentNotifications(string $userId, int $limit = 10): array
    {
        try {
            $allNotifications = $this->notifications->all();
            $userNotifications = array_filter($allNotifications, function($notification) use ($userId) {
                return ($notification['userId'] ?? '') === $userId;
            });
            
            // Sort by creation date
            usort($userNotifications, function($a, $b) {
                $aTime = strtotime($a['createdAt'] ?? '1970-01-01');
                $bTime = strtotime($b['createdAt'] ?? '1970-01-01');
                return $bTime - $aTime;
            });
            
            return array_slice($userNotifications, 0, $limit);
        } catch (\Exception $e) {
            return [];
        }
    }

    /**
     * Get system health status
     */
    private function getSystemHealth(): array
    {
        return [
            'status' => 'healthy',
            'last_check' => Carbon::now()->toISOString(),
            'repositories' => [
                'users' => $this->testRepository($this->users),
                'loads' => $this->testRepository($this->loads),
                'vehicles' => $this->testRepository($this->vehicles),
            ],
        ];
    }

    /**
     * Test repository health
     */
    private function testRepository($repository): array
    {
        try {
            $count = $repository->count();
            return [
                'status' => 'healthy',
                'count' => $count,
            ];
        } catch (\Exception $e) {
            return [
                'status' => 'error',
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Create fallback repository for optional repositories
     */
    private function createFallbackRepository(string $collection)
    {
        return new class($collection) {
            private $collection;
            
            public function __construct($collection) {
                $this->collection = $collection;
            }
            
            public function all(): array {
                return [];
            }
            
            public function count(): int {
                return 0;
            }
            
            public function find($id): ?array {
                return null;
            }
        };
    }

    /**
     * Clean up old data (maintenance function)
     */
    public function cleanup(): array
    {
        $results = [
            'cleaned' => 0,
            'errors' => 0,
            'details' => [],
        ];

        // This would implement cleanup logic for each repository
        // For example: removing expired loads, old notifications, etc.

        return $results;
    }

    /**
     * Generate comprehensive report
     */
    public function generateReport(): array
    {
        return [
            'generated_at' => Carbon::now()->toISOString(),
            'summary' => $this->getStats(),
            'health' => $this->getSystemHealth(),
            'recommendations' => $this->getRecommendations(),
        ];
    }

    /**
     * Get system recommendations
     */
    private function getRecommendations(): array
    {
        $recommendations = [];
        $stats = $this->getStats();

        // Check for unverified users
        if ($stats['users']['unverified'] > 0) {
            $recommendations[] = [
                'type' => 'warning',
                'message' => "You have {$stats['users']['unverified']} unverified users that need attention.",
                'action' => 'Review and verify user accounts',
            ];
        }

        // Check for pending payments
        if ($stats['payments']['pending'] > 0) {
            $recommendations[] = [
                'type' => 'info',
                'message' => "You have {$stats['payments']['pending']} pending payments.",
                'action' => 'Process pending payments',
            ];
        }

        // Check for inactive vehicles
        if ($stats['vehicles']['inactive'] > $stats['vehicles']['active']) {
            $recommendations[] = [
                'type' => 'warning',
                'message' => 'More vehicles are inactive than active.',
                'action' => 'Review vehicle status and availability',
            ];
        }

        return $recommendations;
    }
}