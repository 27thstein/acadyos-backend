<?php

namespace App\Http\Requests\Section;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;

class SectionUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => [
            'required',
            'string',
            'max:255',
            Rule::unique('sections')->where(function ($query) {
                return $query->where('classroom_id', $this->classroom_id);
            })->ignore($this->section),
        ],
            'school_id' => ['sometimes', 'uuid', 'exists:schools,id'],
            'classroom_id' => ['sometimes', 'uuid', 'exists:classrooms,id'],
            'status' => ['sometimes', 'boolean'],
        ];
    }

    protected function failedValidation(Validator $validator)
    {
        throw new HttpResponseException(
            response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors'  => $validator->errors(),
            ], 422)
        );
    }
}
