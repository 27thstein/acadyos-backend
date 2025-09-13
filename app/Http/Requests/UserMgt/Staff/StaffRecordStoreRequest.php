<?php

namespace App\Http\Requests\UserMgt\Staff;

use Illuminate\Foundation\Http\FormRequest;

class StaffRecordStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Or gate/policy
    }

    public function rules(): array
    {
        return [
            'employee_number' => 'required|string|max:50|unique:teacher_records,employee_number',
            'designation' => ['required_if:role,staff', 'string', 'max:255'],
            'hire_date' => 'required|date',
        ];
    }
}
