<?php

namespace App\Models;

use Illuminate\Auth\Authenticatable;
use Illuminate\Contracts\Auth\Authenticatable as AuthenticatableContract;
use Illuminate\Support\Facades\Hash;
use Carbon\Carbon;

class User extends FirestoreModel implements AuthenticatableContract
{
    use Authenticatable;

    protected $fillable = [
        'email', 'password', 'firstName', 'lastName', 'phoneNumber', 'profilePicture',
        'role', 'isVerified', 'isActive', 'company', 'address', 'licenseNumber',
        'licenseExpiry', 'experienceYears', 'specialCertifications', 'fleetSize',
        'operatingStates', 'rating', 'totalRatings', 'completedTrips',
        'notificationPreferences', 'walletBalance', 'bankDetails'
    ];

    protected $hidden = [
        'password', 'remember_token'
    ];

    protected $dates = [
        'createdAt', 'updatedAt', 'lastLogin', 'licenseExpiry', 'emailVerifiedAt'
    ];

    protected $casts = [
        'isVerified' => 'boolean',
        'isActive' => 'boolean',
        'experienceYears' => 'integer',
        'fleetSize' => 'integer',
        'rating' => 'float',
        'totalRatings' => 'integer',
        'completedTrips' => 'integer',
        'walletBalance' => 'float',
        'specialCertifications' => 'array',
        'operatingStates' => 'array',
        'notificationPreferences' => 'array',
        'bankDetails' => 'array'
    ];

    protected function getCollection(): string
    {
        return config('firebase.collections.users');
    }

    /**
     * Create a new user
     */
    public static function create(array $data): static
    {
        // Hash password if provided
        if (isset($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        }

        // Set default values
        $data['isActive'] = $data['isActive'] ?? true;
        $data['isVerified'] = $data['isVerified'] ?? false;
        $data['role'] = $data['role'] ?? 'driver';
        $data['rating'] = $data['rating'] ?? 0.0;
        $data['totalRatings'] = $data['totalRatings'] ?? 0;
        $data['completedTrips'] = $data['completedTrips'] ?? 0;
        $data['walletBalance'] = $data['walletBalance'] ?? 0.0;

        return parent::create($data);
    }

    /**
     * Find user by email
     */
    public static function findByEmail(string $email): ?static
    {
        $users = static::where('email', '=', $email);
        return $users->first();
    }

    /**
     * Find user by credentials
     */
    public static function findByCredentials(array $credentials): ?static
    {
        $user = static::findByEmail($credentials['email'] ?? '');
        
        if ($user && isset($credentials['password'])) {
            if (Hash::check($credentials['password'], $user->password)) {
                return $user;
            }
        }
        
        return null;
    }

    /**
     * Get the unique identifier for the user
     */
    public function getAuthIdentifierName(): string
    {
        return 'id';
    }

    /**
     * Get the unique identifier for the user
     */
    public function getAuthIdentifier()
    {
        return $this->getId();
    }

    /**
     * Get the password for the user
     */
    public function getAuthPassword(): string
    {
        return $this->password ?? '';
    }

    /**
     * Get the token value for the "remember me" session
     */
    public function getRememberToken(): ?string
    {
        return $this->remember_token;
    }

    /**
     * Set the token value for the "remember me" session
     */
    public function setRememberToken($value): void
    {
        $this->remember_token = $value;
    }

    /**
     * Get the column name for the "remember me" token
     */
    public function getRememberTokenName(): string
    {
        return 'remember_token';
    }

    /**
     * Check if user is admin
     */
    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    /**
     * Check if user is shipper
     */
    public function isShipper(): bool
    {
        return $this->role === 'shipper';
    }

    /**
     * Check if user is driver
     */
    public function isDriver(): bool
    {
        return $this->role === 'driver';
    }

    /**
     * Check if user is fleet owner
     */
    public function isFleetOwner(): bool
    {
        return $this->role === 'fleet_owner';
    }

    /**
     * Check if user is active
     */
    public function isActive(): bool
    {
        return $this->isActive === true;
    }

    /**
     * Check if user is verified
     */
    public function isVerified(): bool
    {
        return $this->isVerified === true;
    }

    /**
     * Get user's full name
     */
    public function getFullName(): string
    {
        return trim($this->firstName . ' ' . $this->lastName);
    }

    /**
     * Get user's profile photo URL
     */
    public function getProfilePhotoUrl(): string
    {
        if ($this->profilePicture) {
            return $this->profilePicture;
        }
        
        return 'https://ui-avatars.com/api/?name=' . urlencode($this->getFullName()) . '&background=random';
    }

    /**
     * Get formatted role
     */
    public function getFormattedRole(): string
    {
        return ucfirst(str_replace('_', ' ', $this->role));
    }

    /**
     * Update last login timestamp
     */
    public function updateLastLogin(string $ip = null): bool
    {
        return $this->update([
            'lastLogin' => Carbon::now()->toISOString(),
            'lastLoginIp' => $ip ?? request()->ip(),
        ]);
    }

    /**
     * Update user verification status
     */
    public function verify(): bool
    {
        return $this->update([
            'isVerified' => true,
            'emailVerifiedAt' => Carbon::now()->toISOString()
        ]);
    }

    /**
     * Deactivate user
     */
    public function deactivate(): bool
    {
        return $this->update(['isActive' => false]);
    }

    /**
     * Activate user
     */
    public function activate(): bool
    {
        return $this->update(['isActive' => true]);
    }

    /**
     * Update user rating
     */
    public function updateRating(): bool
    {
        $reviews = $this->reviews();
        
        if ($reviews->isEmpty()) {
            return false;
        }
        
        $totalRating = 0;
        $ratingCount = 0;
        
        foreach ($reviews as $review) {
            if ($review->rating) {
                $totalRating += $review->rating;
                $ratingCount++;
            }
        }
        
        if ($ratingCount > 0) {
            $averageRating = round($totalRating / $ratingCount, 1);
            
            return $this->update([
                'rating' => $averageRating,
                'totalRatings' => $ratingCount
            ]);
        }
        
        return false;
    }

    /**
     * Get user's loads (for shippers)
     */
    public function loads()
    {
        if (!$this->getId()) {
            return collect([]);
        }
        
        return Load::where('shipperId', '=', $this->getId());
    }

    /**
     * Get user's assigned loads (for drivers)
     */
    public function assignedLoads()
    {
        if (!$this->getId()) {
            return collect([]);
        }
        
        return Load::where('assignedDriverId', '=', $this->getId());
    }

    /**
     * Get user's vehicles
     */
    public function vehicles()
    {
        if (!$this->getId()) {
            return collect([]);
        }
        
        return Vehicle::where('ownerId', '=', $this->getId());
    }

    /**
     * Get user's bids
     */
    public function bids()
    {
        if (!$this->getId()) {
            return collect([]);
        }
        
        return Bid::where('bidderId', '=', $this->getId());
    }

    /**
     * Get user's notifications
     */
    public function notifications(int $limit = null)
    {
        if (!$this->getId()) {
            return collect([]);
        }
        
        $notifications = Notification::where('userId', '=', $this->getId());
        
        if ($limit) {
            $notifications = $notifications->take($limit);
        }
        
        return $notifications->sortByDesc('createdAt');
    }

    /**
     * Get user's reviews
     */
    public function reviews()
    {
        if (!$this->getId()) {
            return collect([]);
        }
        
        return Review::where('toUserId', '=', $this->getId());
    }

    /**
     * Static query builders
     */
    public static function active()
    {
        return static::where('isActive', '=', true);
    }

    public static function verified()
    {
        return static::where('isVerified', '=', true);
    }

    public static function unverified()
    {
        return static::where('isVerified', '=', false);
    }

    public static function role(string $role)
    {
        return static::where('role', '=', $role);
    }

    public static function drivers()
    {
        return static::role('driver');
    }

    public static function shippers()
    {
        return static::role('shipper');
    }

    public static function fleetOwners()
    {
        return static::role('fleet_owner');
    }

    public static function admins()
    {
        return static::role('admin');
    }

    /**
     * Search users
     */
    public static function search(string $query, string $role = null): \Illuminate\Support\Collection
    {
        $users = $role ? static::role($role) : static::all();
        
        if (empty($query)) {
            return $users;
        }
        
        $query = strtolower($query);
        
        return $users->filter(function($user) use ($query) {
            $firstName = strtolower($user->firstName ?? '');
            $lastName = strtolower($user->lastName ?? '');
            $email = strtolower($user->email ?? '');
            $company = strtolower($user->company ?? '');
            
            return str_contains($firstName, $query) ||
                   str_contains($lastName, $query) ||
                   str_contains($email, $query) ||
                   str_contains($company, $query);
        });
    }
}