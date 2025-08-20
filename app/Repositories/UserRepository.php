<?php

namespace App\Repositories;

class UserRepository extends BaseFirestoreRepository
{
    protected array $fillable = [
        'email', 'password', 'firstName', 'lastName', 'phoneNumber', 'profilePicture',
        'role', 'isVerified', 'isActive', 'company', 'address', 'licenseNumber',
        'licenseExpiry', 'experienceYears', 'specialCertifications', 'fleetSize',
        'operatingStates', 'rating', 'totalRatings', 'completedTrips',
        'notificationPreferences', 'walletBalance', 'bankDetails', 'lastLogin',
        'lastLoginIp', 'emailVerifiedAt'
    ];

    protected array $dates = [
        'createdAt', 'updatedAt', 'lastLogin', 'licenseExpiry', 'emailVerifiedAt'
    ];

    protected array $casts = [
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

    protected function getCollectionName(): string
    {
        return 'users';
    }

    public function findByEmail(string $email): ?array
    {
        $users = $this->where('email', '=', $email);
        return !empty($users) ? $users[0] : null;
    }

    public function findByRole(string $role): array
    {
        return $this->where('role', '=', $role);
    }

    public function findActive(): array
    {
        return $this->where('isActive', '=', true);
    }

    public function findUnverified(): array
    {
        return $this->where('isVerified', '=', false);
    }

    public function searchUsers(string $query, string $role = null): array
    {
        $users = $role ? $this->findByRole($role) : $this->all();
        
        if (empty($query)) {
            return $users;
        }
        
        $query = strtolower($query);
        
        return array_filter($users, function($user) use ($query) {
            $searchFields = [
                $user['firstName'] ?? '',
                $user['lastName'] ?? '',
                $user['email'] ?? '',
                $user['company'] ?? ''
            ];
            
            $searchString = strtolower(implode(' ', $searchFields));
            return strpos($searchString, $query) !== false;
        });
    }
}