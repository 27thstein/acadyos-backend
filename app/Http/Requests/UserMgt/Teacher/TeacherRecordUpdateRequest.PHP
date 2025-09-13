<?php

namespace App\Http\Requests\UserMgt\Teacher;

use Illuminate\Foundation\Http\FormRequest;

class TeacherRecordUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Or gate/policy
    }

    public function rules(): array
    {
        $teacherRecordId = $this->route('teacherRecord');

        return [
            'employee_number' => 'required|string|max:50|unique:teacher_records,employee_number,' . $teacherRecordId,
            'subject_specialization' => 'required|string|max:100',
            'hire_date' => 'required|date',
        ];
    }

}
