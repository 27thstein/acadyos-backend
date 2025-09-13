<?php

namespace App\Http\Requests\UserMgt;

use Illuminate\Foundation\Http\FormRequest;

class UserDestroyRequest extends FormRequest
{
   public function authorize(): bool
   {
      return $this->user()?->can('delete', $this->route('user')) ?? false;
   }


   public function rules(): array
   {
      return [];
   }
}
