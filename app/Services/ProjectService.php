<?php

namespace App\Services;

use App\Models\Project;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

class ProjectService extends AbstractService
{
    /**
     * Get the model class name
     */
    protected function getModelClass(): string
    {
        return Project::class;
    }

    /**
     * Get searchable columns for projects
     */
    protected function getSearchableColumns(): array
    {
        return ['title', 'description'];
    }

    /**
     * Get all projects with filtering and pagination
     *
     * @param array $filters
     * @return \Illuminate\Pagination\LengthAwarePaginator
     */
    public function getAllProjects(array $filters = [])
    {
        try {
            // Create cache key based on filters and user
            $cacheKey = $this->generateProjectsCacheKey($filters);

            // Try to get from cache first
            return Cache::remember($cacheKey, 300, function () use ($filters) { // 5 minutes cache
                $query = $this->query();

                // Apply common filters (search, status)
                $query = $this->applyCommonFilters($query, $filters);

                // Apply project-specific user filters
                $query = $this->applyProjectUserFilters($query);

                return $query->with(['creator'])->orderBy('created_at', 'desc')->paginate($filters['per_page'] ?? 15);
            });
        } catch (\Exception $e) {
            $this->logError($e, __METHOD__, ['filters' => $filters]);
            throw $e;
        }
    }

    /**
     * Get projects for dashboard (commonly accessed)
     *
     * @param int $limit
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getDashboardProjects(int $limit = 10)
    {
        try {
            $userId = $this->getUser()?->id ?? Auth::id();
            $cacheKey = "dashboard_projects_user_{$userId}_limit_{$limit}";

            return Cache::remember($cacheKey, 600, function () use ($limit, $userId) { // 10 minutes cache
                $query = Project::query();
                
                // Filter by user - only show projects created by the authenticated user
                $query->where('created_by', $userId);

                return $query->with(['creator'])
                    ->where('status', 'active')
                    ->orderBy('updated_at', 'desc')
                    ->limit($limit)
                    ->get();
            });
        } catch (\Exception $e) {
            $this->logError($e, __METHOD__, ['limit' => $limit]);
            throw $e;
        }
    }

    /**
     * Get project statistics (cached)
     *
     * @return array
     */
    public function getProjectStatistics()
    {
        try {
            $userId = $this->getUser()?->id ?? Auth::id();
            $cacheKey = "project_stats_user_{$userId}";

            return Cache::remember($cacheKey, 900, function () use ($userId) { // 15 minutes cache
                $query = Project::query();
                
                // Apply user filtering - only show projects created by the user
                $query->where('created_by', $userId);

                return [
                    'total_projects' => $query->count(),
                    'active_projects' => (clone $query)->where('status', 'active')->count(),
                    'completed_projects' => (clone $query)->where('status', 'completed')->count(),
                    'inactive_projects' => (clone $query)->where('status', 'inactive')->count(),
                ];
            });
        } catch (\Exception $e) {
            $this->logError($e, __METHOD__);
            throw $e;
        }
    }

    /**
     * Create a new project
     *
     * @param array $data
     * @return Project
     */
    public function createProject(array $data): Project
    {
        try {
            $user = $this->getUser();
            $data['created_by'] = $user?->id ?? Auth::id();
            $data['status'] = $data['status'] ?? 'active';

            $project = $this->create($data);

            // Clear relevant caches
            $this->clearProjectCaches();

            return $project;
        } catch (\Exception $e) {
            $this->logError($e, __METHOD__, ['data' => $data]);
            throw $e;
        }
    }

    /**
     * Update an existing project
     *
     * @param Project $project
     * @param array $data
     * @return Project
     */
    public function updateProject(Project $project, array $data): Project
    {
        try {
            $updatedProject = $this->update($project, $data);

            // Clear relevant caches
            $this->clearProjectCaches();

            return $updatedProject;
        } catch (\Exception $e) {
            $this->logError($e, __METHOD__, ['project_id' => $project->id, 'data' => $data]);
            throw $e;
        }
    }

    /**
     * Delete a project (soft delete to match test expectations)
     *
     * @param Project $project
     * @return void
     */
    public function deleteProject(Project $project): void
    {
        try {
            // Use soft delete to match test expectations
            $project->delete();

            // Clear relevant caches
            $this->clearProjectCaches();
        } catch (\Exception $e) {
            $this->logError($e, __METHOD__, ['project_id' => $project->id]);
            throw $e;
        }
    }

    /**
     * Generate cache key for projects listing
     *
     * @param array $filters
     * @return string
     */
    protected function generateProjectsCacheKey(array $filters): string
    {
        $userId = $this->getUser()?->id ?? Auth::id();
        $filterString = http_build_query($filters);

        return "projects_user_{$userId}_" . md5($filterString);
    }

    /**
     * Clear project-related caches
     *
     * @return void
     */
    protected function clearProjectCaches(): void
    {
        try {
            $userId = $this->getUser()?->id ?? Auth::id();

            // Clear dashboard projects cache
            Cache::forget("dashboard_projects_user_{$userId}_limit_10");

            // Clear project statistics cache
            Cache::forget("project_stats_user_{$userId}");

            // Clear paginated projects cache (we'll use cache tags in production)
            // For now, we'll use a simple pattern-based clearing
            $this->clearCacheByPattern("projects_user_{$userId}_*");
        } catch (\Exception $e) {
            $this->logError($e, __METHOD__);
            // Don't rethrow - cache clearing failure shouldn't break business logic
        }
    }

    /**
     * Clear cache entries by pattern (simple implementation)
     *
     * @param string $pattern
     * @return void
     */
    protected function clearCacheByPattern(string $pattern): void
    {
        // This is a simplified implementation
        // In production, consider using Redis with SCAN or cache tags
        try {
            // Check if we're using Redis cache store
            if (config('cache.default') === 'redis' && method_exists(Cache::store(), 'getRedis')) {
                $redis = Cache::getRedis();
                if ($redis) {
                    $keys = $redis->keys($pattern);
                    if (!empty($keys)) {
                        $redis->del($keys);
                    }
                }
            }
            // If not using Redis or Redis is unavailable, silently continue
            // The cache entries will expire naturally based on their TTL
        } catch (\Exception $e) {
            // Fallback: just log the error, don't break the application
            $this->logError($e, __METHOD__, ['pattern' => $pattern]);
        }
    }
}
