<?php 
// app/Models/Payment.php
namespace App\Models;

use Carbon\Carbon;

class Payment extends FirestoreModel
{
    protected $fillable = [
        'tripId', 'fromUserId', 'toUserId', 'amount', 'currency', 'type',
        'status', 'transactionId', 'escrowReleased', 'escrowReleasedAt',
        'processedAt', 'completedAt', 'notes'
    ];

    protected $dates = [
        'createdAt', 'updatedAt', 'escrowReleasedAt', 'processedAt', 'completedAt'
    ];

    protected $casts = [
        'amount' => 'float',
        'escrowReleased' => 'boolean'
    ];

    protected function getCollection(): string
    {
        return config('firebase.collections.payments');
    }

    public static function create(array $data): static
    {
        $data['status'] = $data['status'] ?? 'pending';
        $data['currency'] = $data['currency'] ?? 'USD';
        $data['escrowReleased'] = false;
        return parent::create($data);
    }

    public function trip(): ?Trip
    {
        return $this->tripId ? Trip::find($this->tripId) : null;
    }

    public function fromUser(): ?User
    {
        return $this->fromUserId ? User::find($this->fromUserId) : null;
    }

    public function toUser(): ?User
    {
        return $this->toUserId ? User::find($this->toUserId) : null;
    }

    public function process(): bool
    {
        return $this->update([
            'status' => 'processing',
            'processedAt' => Carbon::now()->toISOString()
        ]);
    }

    public function complete(string $transactionId = null): bool
    {
        $data = [
            'status' => 'completed',
            'completedAt' => Carbon::now()->toISOString()
        ];
        
        if ($transactionId) {
            $data['transactionId'] = $transactionId;
        }
        
        return $this->update($data);
    }

    public function releaseEscrow(): bool
    {
        return $this->update([
            'escrowReleased' => true,
            'escrowReleasedAt' => Carbon::now()->toISOString()
        ]);
    }

    public static function byTrip(string $tripId)
    {
        return static::where('tripId', '=', $tripId);
    }

    public static function byStatus(string $status)
    {
        return static::where('status', '=', $status);
    }
}