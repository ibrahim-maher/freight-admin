<?php
// app/Models/Review.php
namespace App\Models;

class Review extends FirestoreModel
{
    protected $fillable = [
        'fromUserId', 'toUserId', 'tripId', 'rating', 'comment', 
        'isVisible', 'isVerified'
    ];

    protected $dates = [
        'createdAt', 'updatedAt'
    ];

    protected $casts = [
        'rating' => 'integer',
        'isVisible' => 'boolean',
        'isVerified' => 'boolean'
    ];

    protected function getCollection(): string
    {
        return config('firebase.collections.reviews');
    }

    public static function create(array $data): static
    {
        $data['isVisible'] = true;
        $data['isVerified'] = false;
        return parent::create($data);
    }

    public function fromUser(): ?User
    {
        return $this->fromUserId ? User::find($this->fromUserId) : null;
    }

    public function toUser(): ?User
    {
        return $this->toUserId ? User::find($this->toUserId) : null;
    }

    public function trip(): ?Trip
    {
        return $this->tripId ? Trip::find($this->tripId) : null;
    }

    public static function forUser(string $userId)
    {
        return static::where('toUserId', '=', $userId);
    }
}