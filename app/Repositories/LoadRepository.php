<?php

namespace App\Repositories;

class LoadRepository extends BaseFirestoreRepository
{
    protected array $fillable = [
        'shipperId', 'assignedDriverId', 'assignedVehicleId', 'title', 'description',
        'category', 'weight', 'dimensions', 'pickup', 'delivery', 'suggestedRate',
        'finalRate', 'rateType', 'currency', 'truckType', 'equipment', 
        'specialRequirements', 'status', 'expiresAt', 'billOfLading', 
        'proofOfDelivery', 'photos', 'trackingCode', 'estimatedDelivery', 
        'actualDelivery', 'totalDistance', 'estimatedDuration', 'routeOptimized'
    ];

    protected array $dates = [
        'createdAt', 'updatedAt', 'expiresAt', 'estimatedDelivery', 'actualDelivery'
    ];

    protected array $casts = [
        'weight' => 'float',
        'suggestedRate' => 'float',
        'finalRate' => 'float',
        'totalDistance' => 'float',
        'estimatedDuration' => 'integer',
        'routeOptimized' => 'boolean',
        'dimensions' => 'array',
        'pickup' => 'array',
        'delivery' => 'array',
        'equipment' => 'array',
        'specialRequirements' => 'array',
        'photos' => 'array'
    ];

    protected function getCollectionName(): string
    {
        return 'loads';
    }

    public function findByShipper(string $shipperId): array
    {
        return $this->where('shipperId', '=', $shipperId);
    }

    public function findByDriver(string $driverId): array
    {
        return $this->where('assignedDriverId', '=', $driverId);
    }

    public function findByStatus(string $status): array
    {
        return $this->where('status', '=', $status);
    }

    public function findActive(): array
    {
        $activeStatuses = ['posted', 'bidding', 'assigned', 'in_transit'];
        $loads = [];
        
        foreach ($activeStatuses as $status) {
            $loads = array_merge($loads, $this->findByStatus($status));
        }
        
        return $loads;
    }

    public function findAvailable(): array
    {
        return $this->findByStatus('posted');
    }

    public function searchLoads(array $filters = []): array
    {
        $loads = $this->all();
        
        foreach ($filters as $field => $value) {
            if ($value === null || $value === '') continue;
            
            $loads = array_filter($loads, function($load) use ($field, $value) {
                switch ($field) {
                    case 'status':
                        return $load['status'] === $value;
                    case 'category':
                        return $load['category'] === $value;
                    case 'pickup_state':
                        return strpos($load['pickup']['address'] ?? '', $value) !== false;
                    case 'delivery_state':
                        return strpos($load['delivery']['address'] ?? '', $value) !== false;
                    case 'min_weight':
                        return ($load['weight'] ?? 0) >= $value;
                    case 'max_weight':
                        return ($load['weight'] ?? 0) <= $value;
                    case 'min_rate':
                        return ($load['finalRate'] ?? $load['suggestedRate'] ?? 0) >= $value;
                    case 'max_rate':
                        return ($load['finalRate'] ?? $load['suggestedRate'] ?? 0) <= $value;
                    default:
                        return $this->matchesFilter($load, $field, $value);
                }
            });
        }
        
        return array_values($loads);
    }
}