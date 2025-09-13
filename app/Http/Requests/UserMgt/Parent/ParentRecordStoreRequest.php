<?php

namespace App\Http\Requests\UserMgt\Student;

use Illuminate\Foundation\Http\FormRequest;

class ParentRecordStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Or gate/policy
    }

    public function rules(): array
    {
        return [
            'occupation' => ['required_if:role,parent', 'string', 'max:255'],
            'relationship' => ['required_if:role,parent', 'string', 'max:50'],
            'emergency_contact' => ['required_if:role,parent', 'string', 'max:20'],
        ];
    }
}
