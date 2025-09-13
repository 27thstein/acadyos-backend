<?php

namespace App\Http\Requests\UserMgt\Student;

use Illuminate\Foundation\Http\FormRequest;

class StudentRecordUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Or gate/policy
    }

    public function rules(): array
    {
        $studentRecordId = $this->route('studentRecord'); // or however you pass it

        return [
            'admission_number' => 'required|string|max:50|unique:student_records,admission_number,' . $studentRecordId,
            'class' => 'required|string|max:100',
            'date_of_admission' => 'required|date',
        ];
    }
}
