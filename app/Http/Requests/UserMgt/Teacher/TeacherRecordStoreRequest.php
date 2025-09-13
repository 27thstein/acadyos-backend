<?php

namespace App\Http\Requests\UserMgt\Teacher;

use Illuminate\Foundation\Http\FormRequest;

class TeacherRecordStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Or gate/policy
    }

    public function rules(): array
    {
        return [
            'employee_number' => ['required_if:role,teacher,staff', 'string', 'max:50'],
            'hire_date' => ['required_if:role,teacher,staff', 'date'],
            'qualification' => ['required_if:role,teacher', 'string', 'max:255'],
            'specialization' => ['required_if:role,teacher', 'string', 'max:255'],
            'salary' => ['required_if:role,teacher,staff', 'numeric'],
        ];
    }

}
