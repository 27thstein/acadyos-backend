<?php

namespace App\Http\Requests\UserMgt;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;

class UserRequest extends FormRequest
{
   public function authorize(): bool
   {
      return true;
   }

   public function rules()
   {
      $userId = $this->route('user') ? $this->route('user')->id : null;

      $store = [
         // Base user fields
         'name' => 'required|string|max:255',
         'email' => 'required|string|email|max:255|unique:users,email',
         'password' => 'required|string|min:8|confirmed',
         'msisdn' => 'nullable|string|max:20',
         'status' => 'required|string|in:active,inactive',
         'nationality' => 'nullable|string|max:100',
         'gender' => 'nullable|string|in:male,female,other',
         'dob' => 'nullable|date',
         'profile_image' => 'nullable|file|image|max:2048',

         // School relation
         'school_id' => 'required|exists:schools,id',

         // Role in pivot table
         'role' => 'required|string|in:student,teacher,parent,staff,admin',
      ];

      $update = [
         // Base user fields
         'name' => 'required|string|max:255',
         'email' => 'required|string|email|max:255|unique:users,email,' . $userId,
         'password' => 'nullable|string|min:8|confirmed',
         'msisdn' => 'nullable|string|max:20',
         'status' => 'required|string|in:active,inactive',
         'nationality' => 'nullable|string|max:100',
         'gender' => 'nullable|string|in:male,female,other',
         'dob' => 'nullable|date',
         'profile_image' => 'nullable|file|image|max:2048',

         // School relation
         'school_id' => 'required|exists:schools,id',

         // Role in pivot table
         'role' => 'required|string|in:student,teacher,parent,staff,admin',
      ];

      return ($this->method() === 'POST') ? $store : $update;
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

   protected function failedValidation(Validator $validator)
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