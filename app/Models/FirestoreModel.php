<?php

namespace App\Models;

use App\Services\FirestoreService;
use Carbon\Carbon;
use Illuminate\Support\Collection;

abstract class FirestoreModel
{
    protected $firestore;
    protected $data = [];
    protected $id;
    protected $collection;
    protected $fillable = [];
    protected $dates = [];
    protected $casts = [];
    protected $hidden = [];

    public function __construct(array $data = [], string $id = null)
    {
        $this->firestore = app(FirestoreService::class);
        $this->data = $data;
        $this->id = $id;
        
        // Auto-set timestamps if they don't exist
        if (empty($this->data) && !$this->id) {
            $this->setTimestamps();
        }
    }

    /**
     * Get the collection name for this model
     */
    abstract protected function getCollection(): string;

    /**
     * Create a new model instance
     */
    public static function create(array $data): static
    {
        $instance = new static($data);
        $instance->save();
        return $instance;
    }

    /**
     * Find a model by ID
     */
    public static function find(string $id): ?static
    {
        $instance = new static();
        $data = $instance->firestore->getDocument($instance->getCollection(), $id);
        
        if ($data) {
            return new static($data, $id);
        }
        
        return null;
    }

    /**
     * Find a model by ID or throw exception
     */
    public static function findOrFail(string $id): static
    {
        $model = static::find($id);
        
        if (!$model) {
            throw new \Exception("Model not found with ID: {$id}");
        }
        
        return $model;
    }

    /**
     * Get all models
     */
    public static function all(int $limit = null): Collection
    {
        $instance = new static();
        $documents = $instance->firestore->getCollection($instance->getCollection(), $limit);
        
        return collect($documents)->map(function ($data) {
            return new static($data, $data['id'] ?? null);
        });
    }

    /**
     * Query models with where clause
     */
    public static function where(string $field, string $operator, $value): Collection
    {
        $instance = new static();
        $documents = $instance->firestore->queryCollection(
            $instance->getCollection(),
            [[$field, $operator, $value]]
        );
        
        return collect($documents)->map(function ($data) {
            return new static($data, $data['id'] ?? null);
        });
    }

    /**
     * Get first model matching criteria
     */
    public static function first(): ?static
    {
        $models = static::all(1);
        return $models->first();
    }

    /**
     * Save the model
     */
    public function save(): bool
    {
        $this->setTimestamps();
        $data = $this->getDataForSave();
        
        if ($this->id) {
            return $this->firestore->updateDocument($this->getCollection(), $this->id, $data);
        } else {
            $this->id = $this->firestore->createDocument($this->getCollection(), $data);
            return $this->id !== null;
        }
    }

    /**
     * Update the model
     */
    public function update(array $data): bool
    {
        foreach ($data as $key => $value) {
            $this->setAttribute($key, $value);
        }
        
        $this->setAttribute('updatedAt', Carbon::now()->toISOString());
        
        if ($this->id) {
            return $this->firestore->updateDocument($this->getCollection(), $this->id, $data);
        }
        
        return false;
    }

    /**
     * Delete the model
     */
    public function delete(): bool
    {
        if ($this->id) {
            return $this->firestore->deleteDocument($this->getCollection(), $this->id);
        }
        
        return false;
    }

    /**
     * Get model ID
     */
    public function getId(): ?string
    {
        return $this->id;
    }

    /**
     * Get all model data
     */
    public function getData(): array
    {
        return $this->data;
    }

    /**
     * Get attribute value
     */
    public function getAttribute(string $key)
    {
        $value = $this->data[$key] ?? null;
        
        // Apply casting
        if (isset($this->casts[$key])) {
            $value = $this->castAttribute($key, $value);
        }
        
        // Apply date formatting
        if (in_array($key, $this->dates) && $value) {
            return Carbon::parse($value);
        }
        
        return $value;
    }

    /**
     * Set attribute value
     */
    public function setAttribute(string $key, $value): void
    {
        // Apply date formatting
        if (in_array($key, $this->dates) && $value instanceof Carbon) {
            $value = $value->toISOString();
        }
        
        $this->data[$key] = $value;
    }

    /**
     * Cast attribute to specified type
     */
    protected function castAttribute(string $key, $value)
    {
        $cast = $this->casts[$key];
        
        return match ($cast) {
            'int', 'integer' => (int) $value,
            'float', 'double' => (float) $value,
            'bool', 'boolean' => (bool) $value,
            'string' => (string) $value,
            'array' => is_array($value) ? $value : json_decode($value, true),
            'json' => is_array($value) ? $value : json_decode($value, true),
            'object' => is_object($value) ? $value : (object) json_decode($value, true),
            default => $value
        };
    }

    /**
     * Set created and updated timestamps
     */
    protected function setTimestamps(): void
    {
        $now = Carbon::now()->toISOString();
        
        if (!isset($this->data['createdAt'])) {
            $this->data['createdAt'] = $now;
        }
        
        $this->data['updatedAt'] = $now;
    }

    /**
     * Get data for saving (excluding hidden fields)
     */
    protected function getDataForSave(): array
    {
        $data = $this->data;
        
        foreach ($this->hidden as $field) {
            unset($data[$field]);
        }
        
        return $data;
    }

    /**
     * Convert model to array
     */
    public function toArray(): array
    {
        $data = $this->data;
        $data['id'] = $this->id;
        
        // Remove hidden fields
        foreach ($this->hidden as $field) {
            unset($data[$field]);
        }
        
        return $data;
    }

    /**
     * Convert model to JSON
     */
    public function toJson(): string
    {
        return json_encode($this->toArray());
    }

    /**
     * Magic getter
     */
    public function __get(string $key)
    {
        return $this->getAttribute($key);
    }

    /**
     * Magic setter
     */
    public function __set(string $key, $value): void
    {
        $this->setAttribute($key, $value);
    }

    /**
     * Magic isset
     */
    public function __isset(string $key): bool
    {
        return isset($this->data[$key]);
    }

    /**
     * Magic unset
     */
    public function __unset(string $key): void
    {
        unset($this->data[$key]);
    }
}