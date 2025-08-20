<?php

// app/Console/Commands/SetupProject.php
namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class SetupProject extends Command
{
    protected $signature = 'project:setup {--force : Force overwrite existing files}';
    protected $description = 'Setup the entire project with all necessary configurations';

    public function handle()
    {
        $this->info('🚀 Setting up Freight Admin project...');
        $this->newLine();

        try {
            $this->checkRequirements();
            $this->setupEnvironment();
            $this->setupFirebaseCredentials();
            $this->testFirestoreConnection();
            $this->seedData();
            $this->displaySuccessMessage();

        } catch (\Exception $e) {
            $this->error('❌ Setup failed: ' . $e->getMessage());
            return Command::FAILURE;
        }

        return Command::SUCCESS;
    }

    private function checkRequirements()
    {
        $this->info('Checking requirements...');
        
        // Check PHP version
        if (version_compare(PHP_VERSION, '8.1.0', '<')) {
            throw new \Exception('PHP 8.1 or higher is required');
        }
        $this->line('  ✅ PHP version: ' . PHP_VERSION);
        
        // Check required extensions
        $required = ['openssl', 'json', 'curl', 'mbstring'];
        foreach ($required as $ext) {
            if (!extension_loaded($ext)) {
                throw new \Exception("Required PHP extension missing: {$ext}");
            }
        }
        $this->line('  ✅ Required PHP extensions available');
        
        // Check if .env exists
        if (!File::exists(base_path('.env'))) {
            if (File::exists(base_path('.env.example'))) {
                File::copy(base_path('.env.example'), base_path('.env'));
                $this->line('  ✅ .env file created from .env.example');
            } else {
                throw new \Exception('.env.example file not found');
            }
        }
    }

    private function setupEnvironment()
    {
        $this->info('Setting up environment...');
        
        // Generate app key if not exists
        try {
            if (empty(env('APP_KEY'))) {
                $this->call('firestore:test-connection');
                $this->line('  ✅ Firestore connection successful');
            }
            } catch (\Exception $e) {
                $this->error('  ❌ Firestore connection failed');
                $this->error('  Please check your Firebase credentials and project ID');
                throw $e;
            }

      
    }

    private function seedData()
    {
        $this->info('Seeding initial data...');
        
        if ($this->confirm('Would you like to seed the database with sample data?')) {
            $this->call('firestore:seed');
            $this->line('  ✅ Sample data seeded');
        } else {
            $this->line('  ⏭️  Skipping data seeding');
        }
    }

    private function displaySuccessMessage()
    {
        $this->newLine();
        $this->info('🎉 Project setup completed successfully!');
        $this->newLine();
        
        $this->info('Next steps:');
        $this->info('1. Run: php artisan serve');
        $this->info('2. Visit: http://localhost:8000');
        $this->info('3. Login with admin@freight.local / password123');
        $this->newLine();
        
        $this->info('Available test accounts:');
        $this->table(
            ['Role', 'Email', 'Password'],
            [
                ['Admin', 'admin@freight.local', 'password123'],
                ['Shipper', 'shipper@freight.local', 'password123'],
                ['Driver', 'driver@freight.local', 'password123'],
                ['Fleet Owner', 'fleet@freight.local', 'password123'],
            ]
        );
    }
}
