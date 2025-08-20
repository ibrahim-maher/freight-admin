<?php

// app/Models/Vehicle.php
namespace App\Models;

class Vehicle extends FirestoreModel
{
    protected $fillable = [
        'ownerId', 'make', 'model', 'year', 'licensePlate', 'vin', 'type',
        'capacity', 'dimensions', 'currentLocation', 'isActive', 'insurance',
        'registration', 'lastMaintenance', 'nextMaintenance', 'fuelType',
        'mileage', 'photos'
    ];

    protected $dates = [
        'createdAt', 'updatedAt', 'lastMaintenance', 'nextMaintenance'
    ];

    protected $casts = [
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

    protected function getCollection():     string
    {
        return config('firebase.collections.vehicles');
    }

    public function owner(): ?User
    {
        return $this->ownerId ? User::find($this->ownerId) : null;
    }

    public static function byOwner(string $ownerId)
    {
        return static::where('ownerId', '=', $ownerId);
    }

    public static function active()
    {
        return static::where('isActive', '=', true);
    }
}