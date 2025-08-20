<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class FirestoreService
{
    protected $projectId;
    protected $credentials;
    protected $baseUrl;
    protected $config;
    private $accessToken = null;

    public function __construct()
    {
        $this->config = config('firebase');
        $this->projectId = $this->config['project_id'];
        
        if (!$this->projectId) {
            throw new \Exception("Firebase project ID not configured. Please set FIREBASE_PROJECT_ID in your .env file");
        }
        
        $this->baseUrl = $this->config['api']['base_url'] . "/projects/" . $this->projectId . "/databases/(default)/documents";
        
        $credentialsPath = base_path($this->config['credentials']);
        if (!file_exists($credentialsPath)) {
            throw new \Exception("Firebase credentials file not found at: " . $credentialsPath);
        }
        
        $this->credentials = json_decode(file_get_contents($credentialsPath), true);
        
        if (!$this->credentials || !isset($this->credentials['private_key'], $this->credentials['client_email'])) {
            throw new \Exception("Invalid Firebase credentials file format");
        }
    }

    /**
     * Get cached access token with retry mechanism
     */
    private function getAccessToken(): string
    {
        if ($this->accessToken) {
            return $this->accessToken;
        }

        $cacheKey = 'firebase_access_token_' . md5($this->credentials['client_email']);
        
        return Cache::remember($cacheKey, $this->config['cache']['token_ttl'], function () {
            return $this->generateAccessTokenWithRetry();
        });
    }

    /**
     * Generate access token with retry mechanism
     */
    private function generateAccessTokenWithRetry(int $attempts = 3): string
    {
        $lastException = null;
        
        for ($i = 0; $i < $attempts; $i++) {
            try {
                return $this->generateAccessToken();
            } catch (\Exception $e) {
                $lastException = $e;
                $attemptNumber = $i + 1;
                Log::warning("Firebase auth attempt " . $attemptNumber . " failed", [
                    'error' => $e->getMessage()
                ]);
                
                if ($i < $attempts - 1) {
                    sleep(pow(2, $i)); // Exponential backoff
                }
            }
        }
        
        throw new \Exception("Failed to authenticate after " . $attempts . " attempts: " . $lastException->getMessage());
    }

    /**
     * Generate new access token with improved timeout handling
     */
    private function generateAccessToken(): string
    {
        try {
            $jwt = $this->createJWTAssertion();
            
            $response = Http::withOptions([
                'verify' => false, // Disable SSL verification for testing
                'timeout' => 60,   // Increase timeout to 60 seconds
                'connect_timeout' => 30, // Connection timeout
                'http_errors' => false,  // Don't throw on HTTP errors
            ])
            ->asForm()
            ->post($this->config['api']['auth_url'], [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion' => $jwt
            ]);

            if (!$response->successful()) {
                throw new \Exception("HTTP " . $response->status() . ": " . $response->body());
            }

            $data = $response->json();
            
            if (!isset($data['access_token'])) {
                throw new \Exception('Access token not found in response');
            }

            $this->accessToken = $data['access_token'];
            return $this->accessToken;
            
        } catch (\Exception $e) {
            Log::error('Firebase authentication failed', [
                'error' => $e->getMessage(),
                'project_id' => $this->projectId,
                'client_email' => $this->credentials['client_email'] ?? 'unknown'
            ]);
            throw new \Exception('Authentication failed: ' . $e->getMessage());
        }
    }

    /**
     * Create JWT assertion for service account
     */
    private function createJWTAssertion(): string
    {
        $header = [
            'alg' => 'RS256',
            'typ' => 'JWT'
        ];

        $now = time();
        $payload = [
            'iss' => $this->credentials['client_email'],
            'scope' => 'https://www.googleapis.com/auth/datastore https://www.googleapis.com/auth/cloud-platform',
            'aud' => $this->config['api']['auth_url'],
            'exp' => $now + 3600,
            'iat' => $now
        ];

        $base64Header = $this->base64UrlEncode(json_encode($header));
        $base64Payload = $this->base64UrlEncode(json_encode($payload));
        $signatureData = $base64Header . '.' . $base64Payload;
        
        $privateKey = openssl_pkey_get_private($this->credentials['private_key']);
        if (!$privateKey) {
            throw new \Exception('Invalid private key in Firebase credentials');
        }
        
        if (!openssl_sign($signatureData, $signature, $privateKey, OPENSSL_ALGO_SHA256)) {
            throw new \Exception('Failed to sign JWT token');
        }
        
        $base64Signature = $this->base64UrlEncode($signature);
        return $signatureData . '.' . $base64Signature;
    }

    /**
     * Base64 URL encode
     */
    private function base64UrlEncode($data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    /**
     * Execute HTTP request with improved error handling
     */
    private function executeRequest(string $method, string $url, array $data = null): array
    {
        $headers = [
            'Authorization' => 'Bearer ' . $this->getAccessToken(),
            'Content-Type' => 'application/json',
        ];

        $httpClient = Http::withHeaders($headers)
            ->withOptions([
                'verify' => false, // Disable SSL verification
                'timeout' => 60,   // 60 second timeout
                'connect_timeout' => 30, // 30 second connection timeout
                'http_errors' => false,
            ]);
        
        switch (strtoupper($method)) {
            case 'GET':
                $response = $httpClient->get($url);
                break;
            case 'POST':
                $response = $httpClient->post($url, $data);
                break;
            case 'PUT':
                $response = $httpClient->put($url, $data);
                break;
            case 'PATCH':
                $response = $httpClient->patch($url, $data);
                break;
            case 'DELETE':
                $response = $httpClient->delete($url);
                break;
            default:
                throw new \Exception("Unsupported HTTP method: " . $method);
        }

        if ($response->successful()) {
            return $response->json() ?? [];
        }

        $error = "Request failed: " . $response->status();
        if ($response->body()) {
            $error .= " - " . $response->body();
        }
        
        throw new \Exception($error);
    }

    /**
     * Make authenticated request with retry mechanism
     */
    public function makeRequest(string $method, string $url, array $data = null, int $retries = 3): array
    {
        $lastException = null;
        
        for ($i = 0; $i < $retries; $i++) {
            try {
                return $this->executeRequest($method, $url, $data);
            } catch (\Exception $e) {
                $lastException = $e;
                
                // If authentication error, clear cached token and retry
                if (strpos($e->getMessage(), '401') !== false || strpos($e->getMessage(), 'Unauthorized') !== false) {
                    $this->clearCachedToken();
                    $this->accessToken = null;
                }
                
                if ($i < $retries - 1) {
                    sleep(pow(2, $i)); // Exponential backoff
                }
            }
        }
        
        throw $lastException;
    }

    /**
     * Clear cached authentication token
     */
    private function clearCachedToken(): void
    {
        $cacheKey = 'firebase_access_token_' . md5($this->credentials['client_email']);
        Cache::forget($cacheKey);
    }

    /**
     * Test connection to Firestore with simpler approach
     */
    public function testConnection(): array
    {
        try {
            // First, just try to get an access token
            $token = $this->getAccessToken();
            
            if (strlen($token) > 0) {
                return [
                    'status' => 'success',
                    'message' => 'Successfully authenticated with Firestore',
                    'project_id' => $this->projectId,
                    'timestamp' => Carbon::now()->toISOString(),
                    'token_length' => strlen($token),
                    'auth_only' => true
                ];
            } else {
                throw new \Exception('Empty access token received');
            }
            
        } catch (\Exception $e) {
            return [
                'status' => 'error',
                'message' => $e->getMessage(),
                'project_id' => $this->projectId,
                'timestamp' => Carbon::now()->toISOString(),
                'suggestion' => $this->getConnectionSuggestion($e->getMessage())
            ];
        }
    }

    /**
     * Get connection troubleshooting suggestion
     */
    private function getConnectionSuggestion(string $error): string
    {
        if (strpos($error, 'SSL connection timeout') !== false) {
            return 'Try: 1) Check firewall/proxy settings, 2) Use different network, 3) Contact network administrator';
        }
        
        if (strpos($error, 'credentials') !== false) {
            return 'Check your firebase-credentials.json file and FIREBASE_PROJECT_ID in .env';
        }
        
        if (strpos($error, 'private_key') !== false) {
            return 'Download a new service account key from Firebase Console';
        }
        
        return 'Check network connectivity and Firebase project configuration';
    }

    /**
     * Test network connectivity
     */
    public function testNetworkConnectivity(): array
    {
        $tests = [
            'google' => 'https://www.google.com',
            'firebase_auth' => 'https://oauth2.googleapis.com',
            'firestore_api' => 'https://firestore.googleapis.com',
        ];
        
        $results = [];
        
        foreach ($tests as $name => $url) {
            try {
                $start = microtime(true);
                $response = Http::withOptions([
                    'verify' => false,
                    'timeout' => 30,
                    'connect_timeout' => 15,
                ])->get($url);
                
                $duration = round((microtime(true) - $start) * 1000, 2);
                
                $results[$name] = [
                    'status' => $response->successful() ? 'success' : 'error',
                    'duration_ms' => $duration,
                    'http_code' => $response->status()
                ];
            } catch (\Exception $e) {
                $results[$name] = [
                    'status' => 'error',
                    'error' => $e->getMessage()
                ];
            }
        }
        
        return $results;
    }

    // ... (include all other methods from the previous FirestoreService)
    // For brevity, I'm showing just the key methods that address the timeout issue
    
    /**
     * Create document in collection with validation
     */
    public function createDocument(string $collection, array $data, string $documentId = null): string
    {
        $this->validateCollection($collection);
        $this->validateData($data);
        
        $documentId = $documentId ?: $collection . '_' . uniqid() . '_' . time();
        $url = $this->baseUrl . '/' . $collection . '/' . $documentId;
        
        $firestoreDoc = $this->arrayToFirestoreDocument($data);
        
        try {
            $this->makeRequest('PATCH', $url, $firestoreDoc);
            
            Log::info('Firestore document created', [
                'collection' => $collection,
                'document_id' => $documentId,
                'data_size' => strlen(json_encode($data))
            ]);
            
            return $documentId;
        } catch (\Exception $e) {
            Log::error('Failed to create Firestore document', [
                'collection' => $collection,
                'document_id' => $documentId,
                'error' => $e->getMessage(),
                'data' => $data
            ]);
            throw $e;
        }
    }

    // Validation methods
    private function validateCollection(string $collection): void
    {
        if (empty($collection) || !preg_match('/^[a-zA-Z][a-zA-Z0-9_]*$/', $collection)) {
            throw new \InvalidArgumentException("Invalid collection name: " . $collection);
        }
    }

    private function validateData(array $data): void
    {
        if (empty($data)) {
            throw new \InvalidArgumentException("Data cannot be empty");
        }
    }

    /**
     * Convert array to Firestore document format
     */
    public function arrayToFirestoreDocument(array $data): array
    {
        $fields = [];
        
        foreach ($data as $key => $value) {
            $fields[$key] = $this->valueToFirestoreValue($value);
        }
        
        return ['fields' => $fields];
    }

    /**
     * Convert value to Firestore value format
     */
    public function valueToFirestoreValue($value): array
    {
        if (is_null($value)) {
            return ['nullValue' => null];
        }
        
        if (is_bool($value)) {
            return ['booleanValue' => $value];
        }
        
        if (is_int($value)) {
            return ['integerValue' => (string)$value];
        }
        
        if (is_float($value)) {
            return ['doubleValue' => $value];
        }
        
        if (is_string($value)) {
            return ['stringValue' => $value];
        }
        
        if (is_array($value)) {
            if (empty($value)) {
                return ['arrayValue' => ['values' => []]];
            }
            
            $isIndexed = array_keys($value) === range(0, count($value) - 1);
            
            if ($isIndexed) {
                $arrayValues = [];
                foreach ($value as $v) {
                    $arrayValues[] = $this->valueToFirestoreValue($v);
                }
                return ['arrayValue' => ['values' => $arrayValues]];
            } else {
                $mapFields = [];
                foreach ($value as $k => $v) {
                    $mapFields[(string)$k] = $this->valueToFirestoreValue($v);
                }
                return ['mapValue' => ['fields' => $mapFields]];
            }
        }
        
        return ['stringValue' => (string)$value];
    }
}