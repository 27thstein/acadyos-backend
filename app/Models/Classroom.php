<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Classroom extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * Primary key is UUID
     */
    protected $keyType = 'string';
    public $incrementing = false;

    protected $fillable = [
        'id',
        'school_id',
        'name',
    ];

    /**
     * Relationships
     */

    // A classroom belongs to a school
    public function school()
    {
        return $this->belongsTo(School::class, 'school_id', 'id');
    }

    // A classroom can have many sections
    public function sections()
    {
        return $this->hasMany(Section::class, 'classroom_id');
    }

    // A classroom can have many students 
    public function students()
    {
        return $this->hasMany(StudentRecord::class, 'classroom_id');
    }
}
