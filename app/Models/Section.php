<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Section extends Model
{
    use HasFactory;

    protected $fillable = [
        'id',
        'name',
        'school_id',
        'classroom_id',
        'status',
    ];

    /**
     * Relationships
     */

    // Each section belongs to a school
    public function school()
    {
        return $this->belongsTo(School::class, 'school_id', 'id');
    }

    // Each section belongs to a classroom
    public function classroom()
    {
        return $this->belongsTo(Classroom::class, 'classroom_id');
    }

    // If sections can have students directly
    public function students()
    {
        return $this->hasMany(StudentRecord::class, 'section_id');
    }
}
