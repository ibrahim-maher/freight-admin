<?php

namespace App\Providers;

use App\Auth\FirestoreUserProvider;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Auth;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The model to policy mappings for the application.
     */
    protected $policies = [
        //
    ];

    /**
     * Register any authentication / authorization services.
     */
    public function boot(): void
    {
        // Register Firestore user provider
        Auth::provider('firestore', function ($app, array $config) {
            return new FirestoreUserProvider();
        });
    }
}