<?php

namespace App\Console\Commands;

use App\Services\FirestoreService;
use Illuminate\Console\Command;

class TestFirestoreConnection extends Command
{
    protected $signature = 'firestore:test-connection';
    protected $description = 'Test connection to Firestore';

    public function handle()
    {
        try {
            $firestore = app(FirestoreService::class);
            $result = $firestore->testConnection();
            
            if ($result['status'] === 'success') {
                $this->info('✅ Successfully connected to Firestore!');
                $this->info('Project ID: ' . $result['project_id']);
                $this->info('Timestamp: ' . $result['timestamp']);
            } else {
                $this->error('❌ Failed to connect to Firestore:');
                $this->error($result['message']);
            }
        } catch (\Exception $e) {
            $this->error('❌ Exception occurred: ' . $e->getMessage());
            return 1;
        }

        return 0;
    }
}