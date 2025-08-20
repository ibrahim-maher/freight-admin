<?php
// app/Models/Trip.php
namespace App\Models;
use Carbon\Carbon;

class Trip extends FirestoreModel
{
    protected $fillable = [
        'loadId', 'driverId', 'vehicleId', 'status', 'startedAt', 'completedAt',
        'currentLocation', 'route', 'events', 'estimatedArrival', 'actualArrival',
        'totalMiles', 'fuelUsed', 'tolls', 'expenses'
    ];

    protected $dates = [
        'createdAt', 'updatedAt', 'startedAt', 'completedAt', 
        'estimatedArrival', 'actualArrival'
    ];

    protected $casts = [
        'totalMiles' => 'float',
        'fuelUsed' => 'float',
        'tolls' => 'float',
        'currentLocation' => 'array',
        'route' => 'array',
        'events' => 'array',
        'expenses' => 'array'
    ];

    protected function getCollection(): string
    {
        return config('firebase.collections.trips');
    }

    public static function create(array $data): static
    {
        $data['status'] = $data['status'] ?? 'assigned';
        return parent::create($data);
    }

    public function load(): ?Load
    {
        return $this->loadId ? Load::find($this->loadId) : null;
    }

    public function driver(): ?User
    {
        return $this->driverId ? User::find($this->driverId) : null;
    }

    public function vehicle(): ?Vehicle
    {
        return $this->vehicleId ? Vehicle::find($this->vehicleId) : null;
    }

    public function start(): bool
    {
        return $this->update([
            'status' => 'in_progress',
            'startedAt' => Carbon::now()->toISOString()
        ]);
    }

    public function complete(): bool
    {
        return $this->update([
            'status' => 'completed',
            'completedAt' => Carbon::now()->toISOString()
        ]);
    }

    public function updateLocation(float $latitude, float $longitude, ?float $speed = null, ?float $heading = null): bool
    {
        $locationData = [
            'currentLocation' => [
                'latitude' => $latitude,
                'longitude' => $longitude,
                'timestamp' => Carbon::now()->toISOString()
            ]
        ];
        
        if ($speed !== null) {
            $locationData['currentLocation']['speed'] = $speed;
        }
        
        if ($heading !== null) {
            $locationData['currentLocation']['heading'] = $heading;
        }
        
        return $this->update($locationData);
    }

    public function addEvent(string $eventType, ?string $notes = null, ?float $latitude = null, ?float $longitude = null): bool
    {
        $event = [
            'type' => $eventType,
            'timestamp' => Carbon::now()->toISOString(),
            'notes' => $notes
        ];
        
        if ($latitude && $longitude) {
            $event['location'] = [
                'latitude' => $latitude,
                'longitude' => $longitude
            ];
        }
        
        $events = $this->events ?? [];
        $events[] = $event;
        
        return $this->update(['events' => $events]);
    }
}

// app/Models/Notification.php
namespace App\Models;

class Notification extends FirestoreModel
{
    protected $fillable = [
        'userId', 'title', 'message', 'type', 'data', 'isRead', 
        'isSent', 'readAt', 'sentAt'
    ];

    protected $dates = [
        'createdAt', 'updatedAt', 'readAt', 'sentAt'
    ];

    protected $casts = [
        'isRead' => 'boolean',
        'isSent' => 'boolean',
        'data' => 'array'
    ];

    protected function getCollection(): string
    {
        return config('firebase.collections.notifications');
    }

    public static function create(array $data): static
    {
        $data['isRead'] = false;
        $data['isSent'] = false;
        return parent::create($data);
    }

    public function user(): ?User
    {
        return $this->userId ? User::find($this->userId) : null;
    }

  public function markAsRead(): bool
{
    return $this->update([
        'isRead' => true,
        'readAt' => now(), // shorthand for Carbon::now()
    ]);
}

    public static function byUser(string $userId)
    {
        return static::where('userId', '=', $userId);
    }

    public static function unread()
    {
        return static::where('isRead', '=', false);
    }
}