<?php

namespace App\Models;

use Carbon\Carbon;

class Load extends FirestoreModel
{
    protected $fillable = [
        'shipperId', 'assignedDriverId', 'assignedVehicleId', 'title', 'description',
        'category', 'weight', 'dimensions', 'pickup', 'delivery', 'suggestedRate',
        'finalRate', 'rateType', 'currency', 'truckType', 'equipment', 
        'specialRequirements', 'status', 'expiresAt', 'billOfLading', 
        'proofOfDelivery', 'photos', 'trackingCode', 'estimatedDelivery', 
        'actualDelivery', 'totalDistance', 'estimatedDuration', 'routeOptimized'
    ];

    protected $dates = [
        'createdAt', 'updatedAt', 'expiresAt', 'estimatedDelivery', 'actualDelivery'
    ];

    protected $casts = [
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

    protected function getCollection(): string
    {
        return config('firebase.collections.loads');
    }

    /**
     * Create a new load
     */
    public static function create(array $data): static
    {
        // Set default values
        $data['status'] = $data['status'] ?? 'posted';
        $data['currency'] = $data['currency'] ?? 'USD';
        $data['trackingCode'] = $data['trackingCode'] ?? 'TRK' . uniqid();
        
        return parent::create($data);
    }

    /**
     * Assign load to driver
     */
    public function assignToDriver(string $driverId, string $vehicleId): bool
    {
        return $this->update([
            'assignedDriverId' => $driverId,
            'assignedVehicleId' => $vehicleId,
            'status' => 'assigned'
        ]);
    }

    /**
     * Check if load is posted
     */
    public function isPosted(): bool
    {
        return $this->status === 'posted';
    }

    /**
     * Check if load is bidding
     */
    public function isBidding(): bool
    {
        return $this->status === 'bidding';
    }

    /**
     * Check if load is assigned
     */
    public function isAssigned(): bool
    {
        return $this->status === 'assigned';
    }

    /**
     * Check if load is in transit
     */
    public function isInTransit(): bool
    {
        return $this->status === 'in_transit';
    }

    /**
     * Check if load is delivered
     */
    public function isDelivered(): bool
    {
        return $this->status === 'delivered';
    }

    /**
     * Check if load is completed
     */
    public function isCompleted(): bool
    {
        return $this->status === 'completed';
    }

    /**
     * Check if load is cancelled
     */
    public function isCancelled(): bool
    {
        return $this->status === 'cancelled';
    }

    /**
     * Check if load is expired
     */
    public function isExpired(): bool
    {
        return $this->expiresAt && Carbon::parse($this->expiresAt)->isPast();
    }

    /**
     * Get formatted status
     */
    public function getFormattedStatus(): string
    {
        return ucfirst(str_replace('_', ' ', $this->status));
    }

    /**
     * Get formatted category
     */
    public function getFormattedCategory(): string
    {
        return ucfirst(str_replace('_', ' ', $this->category));
    }

    /**
     * Get status badge color
     */
    public function getStatusBadgeColor(): string
    {
        return match ($this->status) {
            'posted' => 'primary',
            'bidding' => 'info',
            'assigned' => 'warning',
            'in_transit' => 'warning',
            'delivered' => 'success',
            'completed' => 'success',
            'cancelled' => 'danger',
            default => 'secondary'
        };
    }

    /**
     * Get pickup address
     */
    public function getPickupAddress(): ?string
    {
        return $this->pickup['address'] ?? null;
    }

    /**
     * Get delivery address
     */
    public function getDeliveryAddress(): ?string
    {
        return $this->delivery['address'] ?? null;
    }

    /**
     * Get route description
     */
    public function getRoute(): string
    {
        return $this->getPickupAddress() . ' → ' . $this->getDeliveryAddress();
    }

    /**
     * Get formatted weight
     */
    public function getFormattedWeight(): string
    {
        return $this->weight ? number_format($this->weight) . ' lbs' : 'N/A';
    }

    /**
     * Get formatted rate
     */
    public function getFormattedRate(): string
    {
        $rate = $this->finalRate ?? $this->suggestedRate;
        $currency = $this->currency ?? 'USD';

        return $rate !== null 
            ? number_format((float) $rate, 2) . ' ' . $currency 
            : 'N/A';
    }

    /**
     * Calculate distance between pickup and delivery
     */
    public function calculateDistance(): ?float
    {
        $pickup = $this->pickup;
        $delivery = $this->delivery;
        
        if ($pickup && $delivery && 
            isset($pickup['latitude'], $pickup['longitude'], $delivery['latitude'], $delivery['longitude'])) {
            
            return $this->firestore->calculateDistance(
                $pickup['latitude'], $pickup['longitude'],
                $delivery['latitude'], $delivery['longitude']
            );
        }
        
        return null;
    }

    /**
     * Get shipper
     */
    public function shipper(): ?User
    {
        return $this->shipperId ? User::find($this->shipperId) : null;
    }

    /**
     * Get assigned driver
     */
    public function assignedDriver(): ?User
    {
        return $this->assignedDriverId ? User::find($this->assignedDriverId) : null;
    }

    /**
     * Get assigned vehicle
     */
    public function assignedVehicle(): ?Vehicle
    {
        return $this->assignedVehicleId ? Vehicle::find($this->assignedVehicleId) : null;
    }

    /**
     * Get bids for this load
     */
    public function bids()
    {
        return $this->getId() ? Bid::where('loadId', '=', $this->getId()) : collect([]);
    }

    /**
     * Get trip for this load
     */
    public function trip(): ?Trip
    {
        if (!$this->getId()) return null;
        
        $trips = Trip::where('loadId', '=', $this->getId());
        return $trips->first();
    }

    /**
     * Static query builders
     */
    public static function posted()
    {
        return static::where('status', '=', 'posted');
    }

    public static function bidding()
    {
        return static::where('status', '=', 'bidding');
    }

    public static function assigned()
    {
        return static::where('status', '=', 'assigned');
    }

    public static function inTransit()
    {
        return static::where('status', '=', 'in_transit');
    }

    public static function completed()
    {
        return static::where('status', '=', 'completed');
    }

    public static function cancelled()
    {
        return static::where('status', '=', 'cancelled');
    }

    public static function byShipper(string $shipperId)
    {
        return static::where('shipperId', '=', $shipperId);
    }

    public static function byDriver(string $driverId)
    {
        return static::where('assignedDriverId', '=', $driverId);
    }

    public static function byCategory(string $category)
    {
        return static::where('category', '=', $category);
    }

    public static function active()
    {
        $activeStatuses = ['posted', 'bidding', 'assigned', 'in_transit'];
        $loads = collect([]);
        
        foreach ($activeStatuses as $status) {
            $statusLoads = static::where('status', '=', $status);
            $loads = $loads->merge($statusLoads);
        }
        
        return $loads;
    }
}