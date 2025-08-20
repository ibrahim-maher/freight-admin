<?php

namespace App\Repositories;

use App\Services\FirestoreService;
use App\Repositories\Contracts\RepositoryInterface;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

abstract class BaseFirestoreRepository implements RepositoryInterface
{
    protected FirestoreService $firestore;
    protected string $collection;
    protected array $fillable = [];
    protected array $dates = [];
    protected array $casts = [];

    public function __construct(FirestoreService $firestore)
    {
        $this->firestore = $firestore;
        $this->collection = $this->getCollectionName();
    }

    abstract protected function getCollectionName(): string;

    public function find(string $id): ?array
    {
        try {
            $data = $this->firestore->getDocument($this->collection, $id);
            return $data ? $this->transformFromFirestore($data) : null;
        } catch (\Exception $e) {
            Log::error("Repository find failed", [
                'collection' => $this->collection,
                'id' => $id,
                'error' => $e->getMessage()
            ]);
            return null;
        }
    }

    public function findOrFail(string $id): array
    {
        $data = $this->find($id);
        
        if (!$data) {
            throw new \Exception("Document not found: {$id}");
        }
        
        return $data;
    }

    public function create(array $data): string
    {
        $data = $this->prepareForFirestore($data);
        $data['createdAt'] = Carbon::now()->toISOString();
        $data['updatedAt'] = Carbon::now()->toISOString();
        
        return $this->firestore->createDocument($this->collection, $data);
    }

    public function update(string $id, array $data): bool
    {
        $data = $this->prepareForFirestore($data);
        $data['updatedAt'] = Carbon::now()->toISOString();
        
        return $this->firestore->updateDocument($this->collection, $id, $data);
    }

    public function delete(string $id): bool
    {
        return $this->firestore->deleteDocument($this->collection, $id);
    }

    public function all(int $limit = null): array
    {
        try {
            $result = $this->firestore->getCollection($this->collection, $limit);
            return array_map([$this, 'transformFromFirestore'], $result['documents']);
        } catch (\Exception $e) {
            Log::error("Repository all failed", [
                'collection' => $this->collection,
                'error' => $e->getMessage()
            ]);
            return [];
        }
    }

    public function where(string $field, string $operator, $value): array
    {
        // For now, we'll get all and filter in PHP
        // In production, you might want to use Firestore's query API
        $documents = $this->all();
        
        return array_filter($documents, function($doc) use ($field, $operator, $value) {
            if (!isset($doc[$field])) return false;
            
            return match ($operator) {
                '=', '==' => $doc[$field] == $value,
                '!=' => $doc[$field] != $value,
                '>' => $doc[$field] > $value,
                '>=' => $doc[$field] >= $value,
                '<' => $doc[$field] < $value,
                '<=' => $doc[$field] <= $value,
                'array-contains' => is_array($doc[$field]) && in_array($value, $doc[$field]),
                'in' => is_array($value) && in_array($doc[$field], $value),
                default => false
            };
        });
    }

    public function paginate(int $limit = 20, string $pageToken = null): array
    {
        try {
            $result = $this->firestore->getCollection($this->collection, $limit, $pageToken);
            
            return [
                'data' => array_map([$this, 'transformFromFirestore'], $result['documents']),
                'nextPageToken' => $result['nextPageToken'] ?? null,
                'hasMore' => isset($result['nextPageToken'])
            ];
        } catch (\Exception $e) {
            Log::error("Repository paginate failed", [
                'collection' => $this->collection,
                'error' => $e->getMessage()
            ]);
            return ['data' => [], 'nextPageToken' => null, 'hasMore' => false];
        }
    }

    public function search(array $filters = []): array
    {
        $documents = $this->all();
        
        foreach ($filters as $field => $value) {
            if ($value === null || $value === '') continue;
            
            $documents = array_filter($documents, function($doc) use ($field, $value) {
                return $this->matchesFilter($doc, $field, $value);
            });
        }
        
        return array_values($documents);
    }

    protected function matchesFilter(array $doc, string $field, $value): bool
    {
        // Handle nested field access (e.g., 'pickup.address')
        $fieldParts = explode('.', $field);
        $current = $doc;
        
        foreach ($fieldParts as $part) {
            if (!isset($current[$part])) {
                return false;
            }
            $current = $current[$part];
        }
        
        if (is_string($current) && is_string($value)) {
            return str_contains(strtolower($current), strtolower($value));
        }
        
        return $current == $value;
    }

    public function count(): int
    {
        return count($this->all());
    }

    public function exists(string $id): bool
    {
        return $this->find($id) !== null;
    }

    protected function prepareForFirestore(array $data): array
    {
        // Only include fillable fields
        if (!empty($this->fillable)) {
            $data = array_intersect_key($data, array_flip($this->fillable));
        }
        
        // Convert dates to ISO strings
        foreach ($this->dates as $dateField) {
            if (isset($data[$dateField])) {
                if ($data[$dateField] instanceof Carbon) {
                    $data[$dateField] = $data[$dateField]->toISOString();
                } elseif (is_string($data[$dateField])) {
                    $data[$dateField] = Carbon::parse($data[$dateField])->toISOString();
                }
            }
        }
        
        return $data;
    }

    protected function transformFromFirestore(array $data): array
    {
        // Apply casts
        foreach ($this->casts as $field => $cast) {
            if (isset($data[$field])) {
                $data[$field] = $this->castValue($data[$field], $cast);
            }
        }
        
        // Convert date strings to Carbon instances
        foreach ($this->dates as $dateField) {
            if (isset($data[$dateField]) && is_string($data[$dateField])) {
                try {
                    $data[$dateField] = Carbon::parse($data[$dateField]);
                } catch (\Exception $e) {
                    // Keep original value if parsing fails
                    Log::warning("Failed to parse date field", [
                        'field' => $dateField,
                        'value' => $data[$dateField],
                        'error' => $e->getMessage()
                    ]);
                }
            }
        }
        
        return $data;
    }

    protected function castValue($value, string $cast)
    {
        if ($value === null) {
            return null;
        }

        return match ($cast) {
            'int', 'integer' => (int) $value,
            'float', 'double' => (float) $value,
            'bool', 'boolean' => (bool) $value,
            'string' => (string) $value,
            'array' => is_array($value) ? $value : (is_string($value) ? json_decode($value, true) : []) ?? [],
            'json' => is_array($value) ? $value : (is_string($value) ? json_decode($value, true) : []) ?? [],
            'object' => is_object($value) ? $value : (object) (is_array($value) ? $value : (is_string($value) ? json_decode($value, true) : []) ?? []),
            'collection' => collect($value),
            default => $value
        };
    }

    /**
     * Get documents by multiple IDs
     */
    public function findMany(array $ids): array
    {
        $documents = [];
        
        foreach ($ids as $id) {
            $doc = $this->find($id);
            if ($doc) {
                $documents[] = $doc;
            }
        }
        
        return $documents;
    }

    /**
     * Get the first document matching criteria
     */
    public function first(): ?array
    {
        $documents = $this->all(1);
        return !empty($documents) ? $documents[0] : null;
    }

    /**
     * Get documents with specific field values
     */
    public function whereIn(string $field, array $values): array
    {
        $documents = $this->all();
        
        return array_filter($documents, function($doc) use ($field, $values) {
            return isset($doc[$field]) && in_array($doc[$field], $values);
        });
    }

    /**
     * Get documents where field is not in values
     */
    public function whereNotIn(string $field, array $values): array
    {
        $documents = $this->all();
        
        return array_filter($documents, function($doc) use ($field, $values) {
            return isset($doc[$field]) && !in_array($doc[$field], $values);
        });
    }

    /**
     * Get documents where field is null
     */
    public function whereNull(string $field): array
    {
        $documents = $this->all();
        
        return array_filter($documents, function($doc) use ($field) {
            return !isset($doc[$field]) || $doc[$field] === null;
        });
    }

    /**
     * Get documents where field is not null
     */
    public function whereNotNull(string $field): array
    {
        $documents = $this->all();
        
        return array_filter($documents, function($doc) use ($field) {
            return isset($doc[$field]) && $doc[$field] !== null;
        });
    }

    /**
     * Update multiple documents by IDs
     */
    public function updateMany(array $ids, array $data): int
    {
        $updated = 0;
        
        foreach ($ids as $id) {
            if ($this->update($id, $data)) {
                $updated++;
            }
        }
        
        return $updated;
    }

    /**
     * Delete multiple documents by IDs
     */
    public function deleteMany(array $ids): int
    {
        $deleted = 0;
        
        foreach ($ids as $id) {
            if ($this->delete($id)) {
                $deleted++;
            }
        }
        
        return $deleted;
    }

    /**
     * Increment a numeric field
     */
    public function increment(string $id, string $field, int $value = 1): bool
    {
        $document = $this->find($id);
        
        if (!$document) {
            return false;
        }
        
        $currentValue = $document[$field] ?? 0;
        $newValue = $currentValue + $value;
        
        return $this->update($id, [$field => $newValue]);
    }

    /**
     * Decrement a numeric field
     */
    public function decrement(string $id, string $field, int $value = 1): bool
    {
        return $this->increment($id, $field, -$value);
    }

    /**
     * Get random documents
     */
    public function random(int $count = 1): array
    {
        $documents = $this->all();
        
        if (empty($documents)) {
            return [];
        }
        
        shuffle($documents);
        return array_slice($documents, 0, $count);
    }

    /**
     * Check if any documents exist matching criteria
     */
    public function whereExists(string $field, string $operator, $value): bool
    {
        $documents = $this->where($field, $operator, $value);
        return !empty($documents);
    }

    /**
     * Get documents created within date range
     */
    public function createdBetween(string $startDate, string $endDate): array
    {
        $documents = $this->all();
        
        return array_filter($documents, function($doc) use ($startDate, $endDate) {
            if (!isset($doc['createdAt'])) {
                return false;
            }
            
            try {
                $createdAt = Carbon::parse($doc['createdAt']);
                $start = Carbon::parse($startDate);
                $end = Carbon::parse($endDate);
                
                return $createdAt->between($start, $end);
            } catch (\Exception $e) {
                return false;
            }
        });
    }

    /**
     * Get documents updated within date range
     */
    public function updatedBetween(string $startDate, string $endDate): array
    {
        $documents = $this->all();
        
        return array_filter($documents, function($doc) use ($startDate, $endDate) {
            if (!isset($doc['updatedAt'])) {
                return false;
            }
            
            try {
                $updatedAt = Carbon::parse($doc['updatedAt']);
                $start = Carbon::parse($startDate);
                $end = Carbon::parse($endDate);
                
                return $updatedAt->between($start, $end);
            } catch (\Exception $e) {
                return false;
            }
        });
    }

    /**
     * Validate document data against fillable and required fields
     */
    protected function validateData(array $data): void
    {
        // This can be extended by child classes for specific validation
        if (empty($data)) {
            throw new \InvalidArgumentException('Data cannot be empty');
        }
    }

    /**
     * Get collection statistics
     */
    public function getStats(): array
    {
        $documents = $this->all();
        
        return [
            'total' => count($documents),
            'collection' => $this->collection,
            'last_updated' => Carbon::now()->toISOString(),
        ];
    }

    /**
     * Refresh document cache (if caching is implemented)
     */
    public function refreshCache(string $id = null): void
    {
        // Implementation depends on caching strategy
        // This is a placeholder for cache invalidation
    }
}