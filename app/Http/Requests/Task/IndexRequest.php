<?php

namespace App\Http\Requests\Task;

use App\Enums\Permissions;

class IndexRequest extends AbstractTaskRequest
{
    /**
     * @var bool
     */
    protected bool $isCollection = true;

    /**
     * Determine if the user is authorized to make this request.
     */
    protected function authorizePermission(): Permissions
    {
        return Permissions::VIEW_ANY;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array|string>
     */
    public function rules(): array
    {
        return [
            'search' => 'nullable|string|max:255',
            'status' => 'nullable|string|in:pending,in_progress,completed,cancelled',
            'priority' => 'nullable|string|in:low,medium,high,urgent',
            'project_id' => 'nullable|exists:projects,id',
            'assigned_to' => 'nullable|exists:users,id',
            'per_page' => 'nullable|integer|min:1|max:100',
            'page' => 'nullable|integer|min:1',
        ];
    }
}
