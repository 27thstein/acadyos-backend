<?php

namespace App\Http\Requests\UserMgt\Student;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\Validator;

class StudentRecordStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Or gate/policy
    }

    public function rules(): array
    {
        return [
            'admission_number' => ['required_if:role,student', 'string', 'max:50'],
            'admission_date' => ['required_if:role,student', 'date'],
            'classroom_id' => ['required_if:role,student', 'string', 'max:50'],
            'parent_id' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'required' => 'The :attribute field is required.',
            'email' => 'The :attribute must be a valid email address.',
            'unique' => 'The :attribute has already been taken.',
            'exists' => 'The selected :attribute is invalid.',
            'in' => 'The selected :attribute is invalid.',
            'min' => 'The :attribute must be at least :min characters.',
            'confirmed' => 'The :attribute confirmation does not match.',
            'school_id.required' => 'The school field is required.',
            'school_id.exists' => 'The selected school is invalid.',
        ];
    }


    protected function failedValidation(\Illuminate\Contracts\Validation\Validator $validator)
    {
        throw new HttpResponseException(
            response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $validator->errors()
            ], 422)
        );
    }
}
