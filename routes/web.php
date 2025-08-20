<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\LoadController;
use App\Http\Controllers\VehicleController;
use App\Http\Controllers\BidController;
use App\Http\Controllers\TripController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\AdminController;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';




/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

// Public routes
Route::get('/', function () {
    return view('welcome');
});

// Authentication routes
Route::middleware('guest')->group(function () {
    Route::get('register', [RegisteredUserController::class, 'create'])
        ->name('register');
    Route::post('register', [RegisteredUserController::class, 'store']);

    Route::get('login', [AuthenticatedSessionController::class, 'create'])
        ->name('login');
    Route::post('login', [AuthenticatedSessionController::class, 'store']);
});

Route::middleware('auth')->group(function () {
    Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])
        ->name('logout');
});

// Protected routes
Route::middleware(['auth', 'check.user.status'])->group(function () {
    
    // Dashboard routes
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    
    // Role-based dashboard routes
    Route::get('/admin/dashboard', [DashboardController::class, 'index'])
        ->middleware('role:admin')->name('admin.dashboard');
    Route::get('/shipper/dashboard', [DashboardController::class, 'index'])
        ->middleware('role:shipper')->name('shipper.dashboard');
    Route::get('/driver/dashboard', [DashboardController::class, 'index'])
        ->middleware('role:driver')->name('driver.dashboard');
    Route::get('/fleet/dashboard', [DashboardController::class, 'index'])
        ->middleware('role:fleet_owner')->name('fleet.dashboard');

    // Profile routes
    Route::get('/profile', [UserController::class, 'profile'])->name('profile');
    Route::patch('/profile', [UserController::class, 'updateProfile'])->name('profile.update');
    Route::patch('/profile/password', [UserController::class, 'updatePassword'])->name('profile.password');

    // Load routes
    Route::resource('loads', LoadController::class);
    Route::post('/loads/{load}/assign', [LoadController::class, 'assign'])->name('loads.assign');
    Route::post('/loads/{load}/unassign', [LoadController::class, 'unassign'])->name('loads.unassign');
    Route::patch('/loads/{load}/status', [LoadController::class, 'updateStatus'])->name('loads.status');
    Route::post('/loads/{load}/bid', [LoadController::class, 'bid'])->name('loads.bid');

    // // Vehicle routes
    // Route::resource('vehicles', VehicleController::class);
    // Route::patch('/vehicles/{vehicle}/status', [VehicleController::class, 'updateStatus'])->name('vehicles.status');
    // Route::patch('/vehicles/{vehicle}/location', [VehicleController::class, 'updateLocation'])->name('vehicles.location');

    // // Bid routes
    // Route::resource('bids', BidController::class)->only(['index', 'show', 'update', 'destroy']);
    // Route::post('/bids/{bid}/accept', [BidController::class, 'accept'])->name('bids.accept');
    // Route::post('/bids/{bid}/reject', [BidController::class, 'reject'])->name('bids.reject');

    // // Trip routes
    // Route::resource('trips', TripController::class);
    // Route::post('/trips/{trip}/start', [TripController::class, 'start'])->name('trips.start');
    // Route::post('/trips/{trip}/complete', [TripController::class, 'complete'])->name('trips.complete');
    // Route::patch('/trips/{trip}/location', [TripController::class, 'updateLocation'])->name('trips.location');
    // Route::post('/trips/{trip}/events', [TripController::class, 'addEvent'])->name('trips.events');

    // // Payment routes
    // Route::resource('payments', PaymentController::class)->only(['index', 'show']);
    // Route::post('/payments/{payment}/process', [PaymentController::class, 'process'])->name('payments.process');
    // Route::post('/payments/{payment}/complete', [PaymentController::class, 'complete'])->name('payments.complete');
    // Route::post('/payments/{payment}/release', [PaymentController::class, 'releaseEscrow'])->name('payments.release');

    // // Notification routes
    // Route::resource('notifications', NotificationController::class)->only(['index', 'show', 'destroy']);
    // Route::post('/notifications/{notification}/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');
    // Route::post('/notifications/read-all', [NotificationController::class, 'markAllAsRead'])->name('notifications.read-all');

    // // Review routes
    // Route::resource('reviews', ReviewController::class);

    // // Admin routes
    // Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
    //     Route::get('/', [AdminController::class, 'index'])->name('index');
        
    //     // User management
    //     Route::resource('users', UserController::class);
    //     Route::post('/users/{user}/verify', [UserController::class, 'verify'])->name('users.verify');
    //     Route::post('/users/{user}/activate', [UserController::class, 'activate'])->name('users.activate');
    //     Route::post('/users/{user}/deactivate', [UserController::class, 'deactivate'])->name('users.deactivate');
        
    //     // Analytics and reports
    //     Route::get('/analytics', [AdminController::class, 'analytics'])->name('analytics');
    //     Route::get('/reports', [AdminController::class, 'reports'])->name('reports');
    //     Route::get('/settings', [AdminController::class, 'settings'])->name('settings');
    //     Route::post('/settings', [AdminController::class, 'updateSettings'])->name('settings.update');
    // });

    // // Shipper specific routes
    // Route::middleware('role:shipper')->prefix('shipper')->name('shipper.')->group(function () {
    //     Route::get('/loads', [LoadController::class, 'index'])->name('loads.index');
    //     Route::get('/loads/create', [LoadController::class, 'create'])->name('loads.create');
    //     Route::get('/payments', [PaymentController::class, 'index'])->name('payments.index');
    //     Route::get('/reviews', [ReviewController::class, 'index'])->name('reviews.index');
    // });

    // // Driver specific routes
    // Route::middleware('role:driver')->prefix('driver')->name('driver.')->group(function () {
    //     Route::get('/loads', [LoadController::class, 'index'])->name('loads.index');
    //     Route::get('/loads/assigned', function() {
    //         return app(LoadController::class)->index(request()->merge(['view' => 'assigned']));
    //     })->name('loads.assigned');
    //     Route::get('/vehicles', [VehicleController::class, 'index'])->name('vehicles.index');
    //     Route::get('/trips', [TripController::class, 'index'])->name('trips.index');
    //     Route::get('/bids', [BidController::class, 'index'])->name('bids.index');
    //     Route::get('/earnings', [PaymentController::class, 'earnings'])->name('earnings');
    // });

    // // Fleet owner specific routes
    // Route::middleware('role:fleet_owner')->prefix('fleet')->name('fleet.')->group(function () {
    //     Route::get('/vehicles', [VehicleController::class, 'index'])->name('vehicles.index');
    //     Route::get('/drivers', [UserController::class, 'drivers'])->name('drivers.index');
    //     Route::get('/analytics', [AdminController::class, 'fleetAnalytics'])->name('analytics');
    // });

    // // API routes for AJAX calls
    // Route::prefix('api')->name('api.')->group(function () {
    //     Route::get('/users/search', [UserController::class, 'search'])->name('users.search');
    //     Route::get('/vehicles/by-owner/{ownerId}', [VehicleController::class, 'byOwner'])->name('vehicles.by-owner');
    //     Route::get('/loads/search', [LoadController::class, 'search'])->name('loads.search');
    //     Route::get('/notifications/unread-count', [NotificationController::class, 'unreadCount'])->name('notifications.unread-count');
    // });
});

// Test routes (remove in production)
Route::get('/test-firestore', function () {
    $firestore = app(\App\Services\FirestoreService::class);
    return $firestore->testConnection();
})->name('test.firestore');

Route::get('/test-auth', function () {
    if (auth()->check()) {
        return [
            'authenticated' => true,
            'user' => auth()->user()->toArray(),
        ];
    }
    return ['authenticated' => false];
})->name('test.auth');
