<?php

namespace App\Repositories;

class VehicleRepository extends BaseFirestoreRepository
{
    protected array $fillable = [
        'ownerId', 'make', 'model', 'year', 'licensePlate', 'vin', 'type',
        'capacity', 'dimensions', 'currentLocation', 'isActive', 'insurance',
        'registration', 'lastMaintenance', 'nextMaintenance', 'fuelType',
        'mileage', 'photos'
    ];

    protected array $dates = [
        'createdAt', 'updatedAt', 'lastMaintenance', 'nextMaintenance'
    ];

    protected array $casts = [
        'year' => 'integer',
        'capacity' => 'float',
        'mileage' => 'float',
        'isActive' => 'boolean',
        'dimensions' => 'array',
        'currentLocation' => 'array',
        'insurance' => 'array',
        'registration' => 'array',
        'photos' => 'array'
    ];

    protected function getCollectionName(): string
    {
        return 'vehicles';
    }

    public function findByOwner(string $ownerId): array
    {
        return $this->where('ownerId', '=', $ownerId);
    }

    public function findActive(): array
    {
        return $this->where('isActive', '=', true);
    }

    public function findByType(string $type): array
    {
        return $this->where('type', '=', $type);
    }
}