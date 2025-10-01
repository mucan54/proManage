<?php

namespace App\Http\Requests\Project;

use App\Enums\Permissions;

class StoreRequest extends AbstractProjectRequest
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
            'title' => 'required|string|max:255',
            'description' => 'nullable|string|max:1000',
            'status' => 'nullable|string|in:active,inactive,completed',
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
            'title.required' => 'The project title is required.',
            'title.max' => 'The project title may not be greater than 255 characters.',
            'description.max' => 'The description may not be greater than 1000 characters.',
            'status.in' => 'The status must be one of: active, inactive, completed.',
        ];
    }
}
