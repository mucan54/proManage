<?php

namespace App\Http\Requests\Comment;

use App\Enums\Permissions;
use Illuminate\Contracts\Validation\ValidationRule;

class UpdateRequest extends AbstractCommentRequest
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
     * @return array<string, ValidationRule|array|string>
     */
    public function rules(): array
    {
        return [
            'content' => 'required|string|max:10000', // Increased from 1000 to 10000
        ];
    }
}
