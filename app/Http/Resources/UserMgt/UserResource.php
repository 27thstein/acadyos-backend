<?php

namespace App\Http\Resources\UserMgt;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'    => $this->id,
            'name'  => $this->name,
            'email' => $this->email,
            'msisdn' => $this->msisdn,

            // Active school context (if set in session/global scope)
            'school'    => $this->whenLoaded('schools', function () {
                $currentSchoolId = session('current_school_id');

                $school = $this->schools->firstWhere('id', $currentSchoolId);

                return $school ? [
                    'id'   => $school->id,
                    'name' => $school->name,
                    'role' => $school->pivot->role,
                ] : null;
            }),

            'created_at' => $this->created_at?->toDateTimeString(),
            'updated_at' => $this->updated_at?->toDateTimeString(),

            'student_record' => $this->whenLoaded('studentRecord'),
            'teacher_record' => $this->whenLoaded('teacherRecord'),
            'parent_record'  => $this->whenLoaded('parentRecord'),
            'staff_record'   => $this->whenLoaded('staffRecord'),
        ];
    }
}
