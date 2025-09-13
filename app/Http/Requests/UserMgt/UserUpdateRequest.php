<?php

namespace App\Http\Requests\UserMgt;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UserUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('user')) ?? false;
    }


    public function rules(): array
    {
        $userId = $this->route('user')->id ?? null;

        return [
            'name' => ['sometimes', 'string', 'max:255'],
            'email' => [
                'sometimes',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($userId),
            ],
            'password' => ['sometimes', 'string', 'min:8', 'confirmed'],

            'school_id' => ['sometimes', 'exists:schools,id'],
            'role' => [
                'sometimes',
                'string',
                Rule::in(['student', 'teacher', 'parent', 'staff', 'admin'])
            ],
        ];
    }
}
