<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Firebase Configuration
    |--------------------------------------------------------------------------
    |
    | Configuration for Firebase/Firestore integration
    |
    */

    'project_id' => env('FIREBASE_PROJECT_ID'),
    
    'credentials' => env('FIREBASE_CREDENTIALS'),
    
    'database_url' => env('FIREBASE_DATABASE_URL'),
    
    'storage_bucket' => env('FIREBASE_STORAGE_BUCKET'),
    
    'auth_domain' => env('FIREBASE_AUTH_DOMAIN'),
    
    'api_key' => env('FIREBASE_API_KEY'),
    
    /*
    |--------------------------------------------------------------------------
    | Firestore Collections
    |--------------------------------------------------------------------------
    |
    | Default collection names for Firestore
    |
    */
    
    'collections' => [
        'users' => 'users',
        'loads' => 'loads',
        'vehicles' => 'vehicles',
        'bids' => 'bids',
        'trips' => 'trips',
        'payments' => 'payments',
        'notifications' => 'notifications',
        'reviews' => 'reviews',
    ],
    
    /*
    |--------------------------------------------------------------------------
    | Cache Configuration
    |--------------------------------------------------------------------------
    |
    | Cache settings for Firebase tokens and data
    |
    */
    
    'cache' => [
        'token_ttl' => 50 * 60, // 50 minutes
        'data_ttl' => 5 * 60,   // 5 minutes
    ],
    
    /*
    |--------------------------------------------------------------------------
    | API Configuration
    |--------------------------------------------------------------------------
    |
    | Firebase API endpoints and settings
    |
    */
    
    'api' => [
        'timeout' => 30,
        'retry_attempts' => 3,
        'base_url' => 'https://firestore.googleapis.com/v1',
        'auth_url' => 'https://oauth2.googleapis.com/token',
    ],
];