<?php

namespace App\Traits;

use Illuminate\Database\Eloquent\Builder;

trait CommonQueryScopes
{
    /**
     * Scope a query to filter by status
     *
     * @param Builder $query
     * @param string|array $status
     * @return Builder
     */
    public function scopeFilterByStatus(Builder $query, $status): Builder
    {
        if (is_array($status)) {
            return $query->whereIn('status', $status);
        }

        return $query->where('status', $status);
    }

    /**
     * Scope a query to search by title
     *
     * @param Builder $query
     * @param string $title
     * @return Builder
     */
    public function scopeSearchByTitle(Builder $query, string $title): Builder
    {
        return $query->where('title', 'LIKE', '%' . $title . '%');
    }

    /**
     * Scope a query to filter by multiple statuses (alias for filterByStatus with array)
     *
     * @param Builder $query
     * @param array $statuses
     * @return Builder
     */
    public function scopeFilterByStatuses(Builder $query, array $statuses): Builder
    {
        return $query->whereIn('status', $statuses);
    }

    /**
     * Scope a query to search by title with case-insensitive matching
     *
     * @param Builder $query
     * @param string $title
     * @return Builder
     */
    public function scopeSearchByTitleInsensitive(Builder $query, string $title): Builder
    {
        return $query->whereRaw('LOWER(title) LIKE ?', ['%' . strtolower($title) . '%']);
    }

    /**
     * Scope a query to exclude certain statuses
     *
     * @param Builder $query
     * @param string|array $status
     * @return Builder
     */
    public function scopeExcludeStatus(Builder $query, $status): Builder
    {
        if (is_array($status)) {
            return $query->whereNotIn('status', $status);
        }

        return $query->where('status', '!=', $status);
    }

    /**
     * Scope a query to search by title and description
     *
     * @param Builder $query
     * @param string $searchTerm
     * @return Builder
     */
    public function scopeSearchByTitleAndDescription(Builder $query, string $searchTerm): Builder
    {
        return $query->where(function ($q) use ($searchTerm) {
            $q->where('title', 'LIKE', '%' . $searchTerm . '%')
              ->orWhere('description', 'LIKE', '%' . $searchTerm . '%');
        });
    }

    /**
     * Scope a query to get active records (assuming 'active' status exists)
     *
     * @param Builder $query
     * @return Builder
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'active');
    }

    /**
     * Scope a query to get completed records
     *
     * @param Builder $query
     * @return Builder
     */
    public function scopeCompleted(Builder $query): Builder
    {
        return $query->where('status', 'completed');
    }

    /**
     * Scope a query to get pending records
     *
     * @param Builder $query
     * @return Builder
     */
    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', 'pending');
    }
}
