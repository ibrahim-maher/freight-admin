<?php
// app/Console/Commands/ValidateFirestoreData.php
namespace App\Console\Commands;

use App\Services\RepositoryService;
use Illuminate\Console\Command;

class ValidateFirestoreData extends Command
{
    protected $signature = 'firestore:validate {--fix : Attempt to fix validation errors}';
    protected $description = 'Validate data integrity across Firestore collections';

    private RepositoryService $repos;
    private array $errors = [];
    private array $warnings = [];

    public function __construct(RepositoryService $repos)
    {
        parent::__construct();
        $this->repos = $repos;
    }

    public function handle()
    {
        $this->info('🔍 Validating Firestore data integrity...');
        $this->newLine();

        $this->validateUsers();
        $this->validateLoads();
        $this->validateVehicles();
        $this->validateRelationships();

        $this->displayResults();

        if ($this->option('fix') && !empty($this->errors)) {
            $this->attemptFixes();
        }

        return empty($this->errors) ? Command::SUCCESS : Command::FAILURE;
    }

    private function validateUsers()
    {
        $this->info('Validating users...');
        $users = $this->repos->users->all();
        
        foreach ($users as $user) {
            $this->validateUserData($user);
        }
        
        $this->line("  📊 Validated {count($users)} users");
    }

    private function validateUserData(array $user)
    {
        $id = $user['id'] ?? 'unknown';
        
        // Required fields
        $required = ['firstName', 'lastName', 'email', 'role'];
        foreach ($required as $field) {
            if (empty($user[$field])) {
                $this->errors[] = "User {$id}: Missing required field '{$field}'";
            }
        }
        
        // Email validation
        if (isset($user['email']) && !filter_var($user['email'], FILTER_VALIDATE_EMAIL)) {
            $this->errors[] = "User {$id}: Invalid email format";
        }
        
        // Role validation
        $validRoles = ['admin', 'shipper', 'driver', 'fleet_owner'];
        if (isset($user['role']) && !in_array($user['role'], $validRoles)) {
            $this->errors[] = "User {$id}: Invalid role '{$user['role']}'";
        }
        
        // Boolean fields
        $booleans = ['isActive', 'isVerified'];
        foreach ($booleans as $field) {
            if (isset($user[$field]) && !is_bool($user[$field])) {
                $this->warnings[] = "User {$id}: Field '{$field}' should be boolean";
            }
        }
        
        // Date fields
        $dates = ['createdAt', 'updatedAt', 'lastLogin'];
        foreach ($dates as $field) {
            if (isset($user[$field]) && !$this->isValidDate($user[$field])) {
                $this->errors[] = "User {$id}: Invalid date format in '{$field}'";
            }
        }
    }

    private function validateLoads()
    {
        $this->info('Validating loads...');
        $loads = $this->repos->loads->all();
        
        foreach ($loads as $load) {
            $this->validateLoadData($load);
        }
        
        $this->line("  📊 Validated " . count($loads) . " loads");
    }

    private function validateLoadData(array $load)
    {
        $id = $load['id'] ?? 'unknown';
        
        // Required fields
        $required = ['shipperId', 'title', 'description', 'pickup', 'delivery', 'status'];
        foreach ($required as $field) {
            if (empty($load[$field])) {
                $this->errors[] = "Load {$id}: Missing required field '{$field}'";
            }
        }
        
        // Status validation
        $validStatuses = ['posted', 'bidding', 'assigned', 'in_transit', 'delivered', 'completed', 'cancelled'];
        if (isset($load['status']) && !in_array($load['status'], $validStatuses)) {
            $this->errors[] = "Load {$id}: Invalid status '{$load['status']}'";
        }
        
        // Pickup/Delivery validation
        foreach (['pickup', 'delivery'] as $location) {
            if (isset($load[$location])) {
                $this->validateLocation($load[$location], $id, $location);
            }
        }
        
        // Numeric fields
        $numerics = ['weight', 'suggestedRate', 'finalRate'];
        foreach ($numerics as $field) {
            if (isset($load[$field]) && !is_numeric($load[$field])) {
                $this->errors[] = "Load {$id}: Field '{$field}' should be numeric";
            }
        }
        
        // Reference validation
        if (isset($load['shipperId'])) {
            $shipper = $this->repos->users->find($load['shipperId']);
            if (!$shipper) {
                $this->errors[] = "Load {$id}: References non-existent shipper";
            } elseif ($shipper['role'] !== 'shipper') {
                $this->warnings[] = "Load {$id}: Shipper user has role '{$shipper['role']}'";
            }
        }
        
        if (isset($load['assignedDriverId'])) {
            $driver = $this->repos->users->find($load['assignedDriverId']);
            if (!$driver) {
                $this->errors[] = "Load {$id}: References non-existent driver";
            } elseif ($driver['role'] !== 'driver') {
                $this->errors[] = "Load {$id}: Assigned driver has role '{$driver['role']}'";
            }
        }
    }

    private function validateLocation(array $location, string $loadId, string $type)
    {
        $required = ['address', 'latitude', 'longitude'];
        foreach ($required as $field) {
            if (empty($location[$field])) {
                $this->errors[] = "Load {$loadId}: Missing {$type} {$field}";
            }
        }
        
        // Coordinate validation
        if (isset($location['latitude'])) {
            $lat = $location['latitude'];
            if (!is_numeric($lat) || $lat < -90 || $lat > 90) {
                $this->errors[] = "Load {$loadId}: Invalid {$type} latitude";
            }
        }
        
        if (isset($location['longitude'])) {
            $lng = $location['longitude'];
            if (!is_numeric($lng) || $lng < -180 || $lng > 180) {
                $this->errors[] = "Load {$loadId}: Invalid {$type} longitude";
            }
        }
    }

    private function validateVehicles()
    {
        $this->info('Validating vehicles...');
        $vehicles = $this->repos->vehicles->all();
        
        foreach ($vehicles as $vehicle) {
            $this->validateVehicleData($vehicle);
        }
        
        $this->line("  📊 Validated " . count($vehicles) . " vehicles");
    }

    private function validateVehicleData(array $vehicle)
    {
        $id = $vehicle['id'] ?? 'unknown';
        
        // Required fields
        $required = ['ownerId', 'make', 'model', 'year', 'licensePlate', 'type'];
        foreach ($required as $field) {
            if (empty($vehicle[$field])) {
                $this->errors[] = "Vehicle {$id}: Missing required field '{$field}'";
            }
        }
        
        // Year validation
        if (isset($vehicle['year'])) {
            $year = $vehicle['year'];
            $currentYear = date('Y');
            if (!is_numeric($year) || $year < 1900 || $year > $currentYear + 1) {
                $this->errors[] = "Vehicle {$id}: Invalid year '{$year}'";
            }
        }
        
        // Owner reference validation
        if (isset($vehicle['ownerId'])) {
            $owner = $this->repos->users->find($vehicle['ownerId']);
            if (!$owner) {
                $this->errors[] = "Vehicle {$id}: References non-existent owner";
            } elseif (!in_array($owner['role'], ['driver', 'fleet_owner'])) {
                $this->errors[] = "Vehicle {$id}: Owner has invalid role '{$owner['role']}'";
            }
        }
    }

    private function validateRelationships()
    {
        $this->info('Validating relationships...');
        
        // Check for orphaned records
        $this->checkOrphanedLoads();
        $this->checkOrphanedVehicles();
        $this->checkDuplicateEmails();
        
        $this->line('  📊 Relationship validation completed');
    }

    private function checkOrphanedLoads()
    {
        $loads = $this->repos->loads->all();
        $orphaned = 0;
        
        foreach ($loads as $load) {
            if (isset($load['shipperId'])) {
                $shipper = $this->repos->users->find($load['shipperId']);
                if (!$shipper) {
                    $orphaned++;
                    $this->errors[] = "Orphaned load: {$load['id']} references deleted shipper";
                }
            }
        }
        
        if ($orphaned > 0) {
            $this->line("  ⚠️  Found {$orphaned} orphaned loads");
        }
    }

    private function checkOrphanedVehicles()
    {
        $vehicles = $this->repos->vehicles->all();
        $orphaned = 0;
        
        foreach ($vehicles as $vehicle) {
            if (isset($vehicle['ownerId'])) {
                $owner = $this->repos->users->find($vehicle['ownerId']);
                if (!$owner) {
                    $orphaned++;
                    $this->errors[] = "Orphaned vehicle: {$vehicle['id']} references deleted owner";
                }
            }
        }
        
        if ($orphaned > 0) {
            $this->line("  ⚠️  Found {$orphaned} orphaned vehicles");
        }
    }

    private function checkDuplicateEmails()
    {
        $users = $this->repos->users->all();
        $emails = [];
        $duplicates = 0;
        
        foreach ($users as $user) {
            if (isset($user['email'])) {
                $email = strtolower($user['email']);
                if (isset($emails[$email])) {
                    $duplicates++;
                    $this->errors[] = "Duplicate email '{$email}': {$emails[$email]} and {$user['id']}";
                } else {
                    $emails[$email] = $user['id'];
                }
            }
        }
        
        if ($duplicates > 0) {
            $this->line("  ⚠️  Found {$duplicates} duplicate emails");
        }
    }

    private function isValidDate(string $date): bool
    {
        try {
            \Carbon\Carbon::parse($date);
            return true;
        } catch (\Exception $e) {
            return false;
        }
    }

    private function displayResults()
    {
        $this->newLine();
        
        if (empty($this->errors) && empty($this->warnings)) {
            $this->info('✅ All data validation checks passed!');
            return;
        }
        
        if (!empty($this->errors)) {
            $this->error('❌ Validation Errors (' . count($this->errors) . '):');
            foreach ($this->errors as $error) {
                $this->line('  • ' . $error);
            }
            $this->newLine();
        }
        
        if (!empty($this->warnings)) {
            $this->warn('⚠️  Validation Warnings (' . count($this->warnings) . '):');
            foreach ($this->warnings as $warning) {
                $this->line('  • ' . $warning);
            }
            $this->newLine();
        }
    }
   }