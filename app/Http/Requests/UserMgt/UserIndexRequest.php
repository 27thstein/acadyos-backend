<?php

namespace App\Http\Requests\UserMgt;

use Illuminate\Foundation\Http\FormRequest;

class UserIndexRequest extends FormRequest
{
   public function authorize(): bool
   {
      return $this->user()?->can('viewAny', \App\Models\User::class) ?? false;
   }


   public function rules(): array
   {
      return [
         'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
         'cursor' => ['sometimes', 'string'], // for cursor pagination
      ];
   }
}
