<?php

namespace App\Http\Requests\Task;

use App\Enums\Permissions;

class UpdateRequest extends AbstractTaskRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    protected function authorizePermission(): Permissions
    {
        return Permissions::UPDATE;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array|string>
     */
    public function rules(): array
    {
        return [
            'title' => 'sometimes|required|string|max:255',
            'description' => 'nullable|string|max:1000',
            'assigned_to' => 'sometimes|required|exists:users,id',
            'status' => 'nullable|string|in:pending,in_progress,completed,cancelled',
            'priority' => 'nullable|string|in:low,medium,high,urgent',
            'due_date' => 'nullable|date|after:today',
        ];
    }

    /**
     * Get custom error messages for validation rules.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'The task title is required.',
            'title.max' => 'The task title may not be greater than 255 characters.',
            'description.max' => 'The description may not be greater than 1000 characters.',
            'assigned_to.required' => 'The assigned user is required.',
            'assigned_to.exists' => 'The selected user does not exist.',
            'status.in' => 'The status must be one of: pending, in_progress, completed, cancelled.',
            'priority.in' => 'The priority must be one of: low, medium, high, urgent.',
            'due_date.date' => 'The due date must be a valid date.',
            'due_date.after' => 'The due date must be after today.',
        ];
    }
}
