<?php

namespace App\Http\Requests\Comment;

use App\Enums\Permissions;

class IndexRequest extends AbstractCommentRequest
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
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'search' => ['sometimes', 'string', 'max:255'],
            'task_id' => ['sometimes', 'integer', 'exists:tasks,id'],
            'user_id' => ['sometimes', 'integer', 'exists:users,id'],
            'status' => ['sometimes', 'string', 'in:active,inactive'],
        ];
    }
}
