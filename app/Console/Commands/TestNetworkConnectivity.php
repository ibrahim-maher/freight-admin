<?php

namespace App\Console\Commands;

use App\Services\FirestoreService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

class TestNetworkConnectivity extends Command
{
    protected $signature = 'test:network';
    protected $description = 'Test network connectivity to various services';

    public function handle()
    {
        $this->info('🌐 Testing network connectivity...');
        $this->newLine();

        // Test basic connectivity
        $this->testBasicConnectivity();
        
        // Test Firebase specific connectivity
        $this->testFirebaseConnectivity();
        
        // Test Firestore service
        $this->testFirestoreService();

        return 0;
    }

    private function testBasicConnectivity()
    {
        $this->info('Testing basic connectivity...');
        
        $tests = [
            'Google' => 'https://www.google.com',
            'Cloudflare DNS' => 'https://1.1.1.1',
            'GitHub' => 'https://github.com',
        ];
        
        foreach ($tests as $name => $url) {
            try {
                $start = microtime(true);
                $response = Http::withOptions([
                    'verify' => false,
                    'timeout' => 10,
                    'connect_timeout' => 5,
                ])->get($url);
                
                $duration = round((microtime(true) - $start) * 1000, 2);
                
                if ($response->successful()) {
                    $this->line("  ✅ {$name}: {$duration}ms");
                } else {
                    $this->line("  ❌ {$name}: HTTP {$response->status()}");
                }
            } catch (\Exception $e) {
                $this->line("  ❌ {$name}: " . $e->getMessage());
            }
        }
        
        $this->newLine();
    }

    private function testFirebaseConnectivity()
    {
        $this->info('Testing Firebase connectivity...');
        
        $tests = [
            'Firebase Auth' => 'https://oauth2.googleapis.com',
            'Firestore API' => 'https://firestore.googleapis.com',
            'Firebase Console' => 'https://console.firebase.google.com',
        ];
        
        foreach ($tests as $name => $url) {
            try {
                $start = microtime(true);
                $response = Http::withOptions([
                    'verify' => false,
                    'timeout' => 15,
                    'connect_timeout' => 10,
                ])->get($url);
                
                $duration = round((microtime(true) - $start) * 1000, 2);
                
                if ($response->successful() || $response->status() === 404) {
                    $this->line("  ✅ {$name}: {$duration}ms");
                } else {
                    $this->line("  ⚠️  {$name}: HTTP {$response->status()} ({$duration}ms)");
                }
            } catch (\Exception $e) {
                $this->line("  ❌ {$name}: " . $e->getMessage());
            }
        }
        
        $this->newLine();
    }

    private function testFirestoreService()
    {
        $this->info('Testing Firestore service...');
        
        try {
            $firestore = app(FirestoreService::class);
            
            // Test network connectivity through service
            $networkResults = $firestore->testNetworkConnectivity();
            
            foreach ($networkResults as $test => $result) {
                if ($result['status'] === 'success') {
                    $duration = $result['duration_ms'] ?? 'N/A';
                    $this->line("  ✅ {$test}: {$duration}ms");
                } else {
                    $error = $result['error'] ?? 'Unknown error';
                    $this->line("  ❌ {$test}: {$error}");
                }
            }
            
            $this->newLine();
            
            // Test Firestore connection
            $this->info('Testing Firestore authentication...');
            $connectionResult = $firestore->testConnection();
            
            if ($connectionResult['status'] === 'success') {
                $this->line("  ✅ Firestore authentication successful");
                $this->line("  📊 Project ID: " . $connectionResult['project_id']);
                $this->line("  🔑 Token length: " . $connectionResult['token_length']);
            } else {
                $this->line("  ❌ Firestore authentication failed: " . $connectionResult['message']);
                if (isset($connectionResult['suggestion'])) {
                    $this->line("  💡 Suggestion: " . $connectionResult['suggestion']);
                }
            }
            
        } catch (\Exception $e) {
            $this->line("  ❌ Service error: " . $e->getMessage());
        }
    }
}