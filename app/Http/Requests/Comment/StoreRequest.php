<?php

namespace App\Http\Requests\Comment;

use App\Enums\Permissions;

class StoreRequest extends AbstractCommentRequest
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
        return Permissions::CREATE;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array|string>
     */
    public function rules(): array
    {
        return [
            'content' => 'required|string|max:10000', // Increased from 1000 to 10000
            'task_id' => 'required|exists:tasks,id',
        ];
    }
}
