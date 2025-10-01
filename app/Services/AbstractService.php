<?php

namespace App\Services;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Pagination\LengthAwarePaginator;

abstract class AbstractService
{
    /**
     * Get the authenticated user dynamically
     */
    protected function getUser(): ?Authenticatable
    {
        return Auth::user();
    }

    /**
     * Get the model class name
     */
    abstract protected function getModelClass(): string;

    /**
     * Get a new query builder for the model
     */
    protected function query(): Builder
    {
        $modelClass = $this->getModelClass();
        /** @var Model $modelClass */
        return $modelClass::query();
    }

    /**
     * Apply common filters to a query
     */
    protected function applyCommonFilters(Builder $query, array $filters): Builder
    {
        // Apply search filter if provided and searchable columns are defined
        if (!empty($filters['search']) && method_exists($this, 'getSearchableColumns')) {
            $searchColumns = $this->getSearchableColumns();
            $query->where(function ($q) use ($filters, $searchColumns) {
                foreach ($searchColumns as $column) {
                    $q->orWhere($column, 'like', '%' . $filters['search'] . '%');
                }
            });
        }

        // Apply status filter if provided
        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        return $query;
    }

    /**
     * Apply user-specific filters based on role
     */
    protected function applyUserFilters(Builder $query): Builder
    {
        $user = $this->getUser();
        if ($user && $user instanceof \App\Models\User && $user->role === 'user') {
            $query->where('user_id', $user->id);
        }

        return $query;
    }

    /**
     * Apply user-specific filters for projects (created_by for non-managers)
     */
    protected function applyProjectUserFilters(Builder $query): Builder
    {
        $user = $this->getUser();
        if ($user && $user instanceof \App\Models\User && $user->role !== 'manager') {
            $query->where('created_by', $user->id);
        }

        return $query;
    }

    /**
     * Apply user-specific filters for tasks (assigned_to for non-managers)
     */
    protected function applyTaskUserFilters(Builder $query): Builder
    {
        $user = $this->getUser();
        if ($user && $user instanceof \App\Models\User && $user->role !== 'manager') {
            $query->where('assigned_to', $user->id);
        }

        return $query;
    }

    /**
     * Get paginated results with common filtering
     */
    protected function getPaginatedResults(Builder $query, array $filters = []): LengthAwarePaginator
    {
        return $query->paginate($filters['per_page'] ?? 15);
    }

    /**
     * Log an error with context
     */
    protected function logError(\Exception $e, string $method, array $context = []): void
    {
        Log::error("Error in {$method}", array_merge([
            'message' => $e->getMessage(),
            'line' => $e->getLine(),
            'trace' => $e->getTrace(),
            'timestamp' => now()
        ], $context));
    }

    /**
     * Create a new model instance
     * @template T of Model
     * @param array $data
     * @return T
     */
    protected function create(array $data): Model
    {
        $modelClass = $this->getModelClass();
        /** @var Model $modelClass */
        return $modelClass::create($data);
    }

    /**
     * Update a model instance
     * @template T of Model
     * @param T $model
     * @param array $data
     * @return T
     */
    protected function update(Model $model, array $data): Model
    {
        $model->update($data);
        return $model->fresh();
    }

    /**
     * Delete a model instance
     */
    protected function delete(Model $model): void
    {
        $model->delete();
    }
}