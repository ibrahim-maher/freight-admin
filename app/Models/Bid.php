<?php

// app/Models/Bid.php
namespace App\Models;

use Carbon\Carbon;

class Bid extends FirestoreModel
{
    protected $fillable = [
        'loadId', 'bidderId', 'vehicleId', 'amount', 'currency', 'notes',
        'status', 'expiresAt', 'submittedAt', 'respondedAt'
    ];

    protected $dates = [
        'createdAt', 'updatedAt', 'expiresAt', 'submittedAt', 'respondedAt'
    ];

    protected $casts = [
        'amount' => 'float'
    ];

    protected function getCollection(): string
    {
        return config('firebase.collections.bids');
    }

    public static function create(array $data): static
    {
        $data['status'] = $data['status'] ?? 'pending';
        $data['currency'] = $data['currency'] ?? 'USD';
        $data['submittedAt'] = Carbon::now()->toISOString();
        
        if (!isset($data['expiresAt'])) {
            $data['expiresAt'] = Carbon::now()->addHours(24)->toISOString();
        }
        
        return parent::create($data);
    }

    public function load(): ?Load
    {
        return $this->loadId ? Load::find($this->loadId) : null;
    }

    public function bidder(): ?User
    {
        return $this->bidderId ? User::find($this->bidderId) : null;
    }

    public function vehicle(): ?Vehicle
    {
        return $this->vehicleId ? Vehicle::find($this->vehicleId) : null;
    }

    public function accept(): bool
    {
        $result = $this->update([
            'status' => 'accepted',
            'respondedAt' => Carbon::now()->toISOString()
        ]);

        if ($result && $this->loadId) {
            // Update load
            $load = $this->load();
            if ($load) {
                $load->update([
                    'assignedDriverId' => $this->bidderId,
                    'assignedVehicleId' => $this->vehicleId,
                    'finalRate' => $this->amount,
                    'status' => 'assigned'
                ]);
            }

            // Reject other bids
            $otherBids = static::where('loadId', '=', $this->loadId);
            foreach ($otherBids as $bid) {
                if ($bid->getId() !== $this->getId() && $bid->status === 'pending') {
                    $bid->reject();
                }
            }
        }

        return $result;
    }

    public function reject(): bool
    {
        return $this->update([
            'status' => 'rejected',
            'respondedAt' => Carbon::now()->toISOString()
        ]);
    }

    public static function byLoad(string $loadId)
    {
        return static::where('loadId', '=', $loadId);
    }

    public static function byBidder(string $bidderId)
    {
        return static::where('bidderId', '=', $bidderId);
    }

    public static function pending()
    {
        return static::where('status', '=', 'pending');
    }
}
