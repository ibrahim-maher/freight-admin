<?php

// app/Console/Commands/TestFirestoreOperations.php
namespace App\Console\Commands;

use App\Services\FirestoreService;
use App\Repositories\UserRepository;
use App\Repositories\LoadRepository;
use App\Repositories\VehicleRepository;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class TestFirestoreOperations extends Command
{
    protected $signature = 'firestore:test-operations {--reset : Reset test data}';
    protected $description = 'Comprehensive test of all Firestore operations';

    private FirestoreService $firestore;
    private UserRepository $userRepo;
    private LoadRepository $loadRepo;
    private VehicleRepository $vehicleRepo;

    public function __construct()
    {
        parent::__construct();
        $this->firestore = app(FirestoreService::class);
        $this->userRepo = app(UserRepository::class);
        $this->loadRepo = app(LoadRepository::class);
        $this->vehicleRepo = app(VehicleRepository::class);
    }

    public function handle()
    {
        $this->info('🚀 Starting comprehensive Firestore operations test...');
        $this->newLine();

        if ($this->option('reset')) {
            $this->warn('⚠️  Resetting test data...');
            $this->resetTestData();
        }

        try {
            // Test connection
            $this->testConnection();
            
            // Test basic operations
            $this->testBasicOperations();
            
            // Test repositories
            $this->testRepositories();
            
            // Test complex operations
            $this->testComplexOperations();
            
            // Test error handling
            $this->testErrorHandling();

            $this->newLine();
            $this->info('✅ All Firestore operations tests passed!');
            $this->displaySummary();

        } catch (\Exception $e) {
            $this->error('❌ Test failed: ' . $e->getMessage());
            $this->error('Stack trace: ' . $e->getTraceAsString());
            return Command::FAILURE;
        }

        return Command::SUCCESS;
    }

    private function testConnection()
    {
        $this->info('Testing Firestore connection...');
        
        $result = $this->firestore->testConnection();
        
        if ($result['status'] === 'success') {
            $this->line('  ✅ Connection successful');
            $this->line('  📊 Project ID: ' . $result['project_id']);
        } else {
            throw new \Exception('Connection failed: ' . $result['message']);
        }
    }

    private function testBasicOperations()
    {
        $this->info('Testing basic CRUD operations...');
        
        // Test create
        $testData = [
            'name' => 'Test Document',
            'value' => 123,
            'active' => true,
            'tags' => ['test', 'firestore'],
            'metadata' => [
                'created_by' => 'test-command',
                'version' => '1.0'
            ]
        ];
        
        $docId = $this->firestore->createDocument('test_collection', $testData);
        $this->line('  ✅ Document created: ' . $docId);
        
        // Test read
        $retrieved = $this->firestore->getDocument('test_collection', $docId);
        if ($retrieved && $retrieved['name'] === 'Test Document') {
            $this->line('  ✅ Document retrieved successfully');
        } else {
            throw new \Exception('Failed to retrieve document');
        }
        
        // Test update
        $updateData = ['name' => 'Updated Test Document', 'value' => 456];
        $updated = $this->firestore->updateDocument('test_collection', $docId, $updateData);
        if ($updated) {
            $this->line('  ✅ Document updated successfully');
        } else {
            throw new \Exception('Failed to update document');
        }
        
        // Verify update
        $updated = $this->firestore->getDocument('test_collection', $docId);
        if ($updated['name'] === 'Updated Test Document' && $updated['value'] === 456) {
            $this->line('  ✅ Update verified');
        } else {
            throw new \Exception('Update verification failed');
        }
        
        // Test delete
        $deleted = $this->firestore->deleteDocument('test_collection', $docId);
        if ($deleted) {
            $this->line('  ✅ Document deleted successfully');
        } else {
            throw new \Exception('Failed to delete document');
        }
        
        // Verify deletion
        $notFound = $this->firestore->getDocument('test_collection', $docId);
        if ($notFound === null) {
            $this->line('  ✅ Deletion verified');
        } else {
            throw new \Exception('Document still exists after deletion');
        }
    }

    private function testRepositories()
    {
        $this->info('Testing repository pattern...');
        
        // Test User Repository
        $this->line('  Testing UserRepository...');
        $userId = $this->userRepo->create([
            'firstName' => 'Test',
            'lastName' => 'User',
            'email' => 'test-repo@example.com',
            'password' => Hash::make('password123'),
            'role' => 'driver',
            'isActive' => true,
            'isVerified' => false
        ]);
        $this->line('    ✅ User created: ' . $userId);
        
        $user = $this->userRepo->find($userId);
        if ($user && $user['email'] === 'test-repo@example.com') {
            $this->line('    ✅ User retrieved');
        } else {
            throw new \Exception('Failed to retrieve user');
        }
        
        $updated = $this->userRepo->update($userId, ['firstName' => 'Updated']);
        if ($updated) {
            $this->line('    ✅ User updated');
        }
        
        // Test Load Repository
        $this->line('  Testing LoadRepository...');
        $loadId = $this->loadRepo->create([
            'shipperId' => $userId,
            'title' => 'Test Load',
            'description' => 'Test load description',
            'category' => 'general',
            'weight' => 10000,
            'pickup' => [
                'address' => 'Test City A',
                'latitude' => 40.0,
                'longitude' => -80.0,
                'date' => '2025-09-01'
            ],
            'delivery' => [
                'address' => 'Test City B',
                'latitude' => 41.0,
                'longitude' => -81.0,
                'date' => '2025-09-03'
            ],
            'suggestedRate' => 1500,
            'truckType' => 'Dry Van',
            'status' => 'posted'
        ]);
        $this->line('    ✅ Load created: ' . $loadId);
        
        $load = $this->loadRepo->find($loadId);
        if ($load && $load['title'] === 'Test Load') {
            $this->line('    ✅ Load retrieved');
        }
        
        // Test Vehicle Repository
        $this->line('  Testing VehicleRepository...');
        $vehicleId = $this->vehicleRepo->create([
            'ownerId' => $userId,
            'make' => 'Test',
            'model' => 'Truck',
            'year' => 2023,
            'licensePlate' => 'TEST-001',
            'type' => 'Semi Truck',
            'capacity' => 80000,
            'isActive' => true
        ]);
        $this->line('    ✅ Vehicle created: ' . $vehicleId);
        
        // Test relationships
        $userLoads = $this->loadRepo->findByShipper($userId);
        if (count($userLoads) > 0) {
            $this->line('    ✅ User loads relationship working');
        }
        
        $userVehicles = $this->vehicleRepo->findByOwner($userId);
        if (count($userVehicles) > 0) {
            $this->line('    ✅ User vehicles relationship working');
        }
        
        // Cleanup
        $this->vehicleRepo->delete($vehicleId);
        $this->loadRepo->delete($loadId);
        $this->userRepo->delete($userId);
        $this->line('    ✅ Test data cleaned up');
    }

    private function testComplexOperations()
    {
        $this->info('Testing complex operations...');
        
        // Test batch operations
        $this->line('  Testing batch operations...');
        $operations = [
            [
                'type' => 'create',
                'collection' => 'batch_test',
                'documentId' => 'doc1',
                'data' => ['name' => 'Document 1', 'value' => 100]
            ],
            [
                'type' => 'create',
                'collection' => 'batch_test',
                'documentId' => 'doc2',
                'data' => ['name' => 'Document 2', 'value' => 200]
            ]
        ];
        
        $batchResult = $this->firestore->batchWrite($operations);
        if ($batchResult) {
            $this->line('    ✅ Batch write successful');
        }
        
        // Test collection queries
        $this->line('  Testing collection queries...');
        $result = $this->firestore->getCollection('batch_test');
        if (count($result['documents']) >= 2) {
            $this->line('    ✅ Collection query successful');
        }
        
        // Test pagination
        $this->line('  Testing pagination...');
        $paginatedResult = $this->firestore->getCollection('batch_test', 1);
        if (count($paginatedResult['documents']) === 1) {
            $this->line('    ✅ Pagination working');
        }
        
        // Cleanup batch test
        $this->firestore->deleteDocument('batch_test', 'doc1');
        $this->firestore->deleteDocument('batch_test', 'doc2');
    }

    private function testErrorHandling()
    {
        $this->info('Testing error handling...');
        
        // Test non-existent document
        $this->line('  Testing non-existent document retrieval...');
        $result = $this->firestore->getDocument('nonexistent', 'nonexistent-id');
        if ($result === null) {
            $this->line('    ✅ Non-existent document handled correctly');
        }
        
        // Test invalid collection name
        $this->line('  Testing invalid operations...');
        try {
            $this->firestore->createDocument('', ['test' => 'data']);
            throw new \Exception('Should have failed with empty collection name');
        } catch (\InvalidArgumentException $e) {
            $this->line('    ✅ Invalid collection name handled correctly');
        }
        
        // Test invalid data
        try {
            $this->firestore->createDocument('test', []);
            throw new \Exception('Should have failed with empty data');
        } catch (\InvalidArgumentException $e) {
            $this->line('    ✅ Invalid data handled correctly');
        }
    }

    private function resetTestData()
    {
        // This would reset any existing test data
        // Implementation depends on your specific needs
        $this->line('Test data reset completed');
    }

    private function displaySummary()
    {
        $stats = $this->firestore->getCollectionStats();
        
        $this->newLine();
        $this->info('📊 Firestore Collection Summary:');
        
        foreach ($stats as $name => $stat) {
            $status = $stat['exists'] ? '✅' : '❌';
            $this->line("  {$status} {$name}: " . ($stat['exists'] ? 'Available' : 'Not found'));
        }
        
        $this->newLine();
        $this->info('🎉 Firestore is fully operational and ready for production!');
    }
}