<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ParentRecord extends Model
{
   
    protected $fillable = [
        'user_id',
        'school_id',
        'occupation',
        'relationship',
        'emergency_contact',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function school()
    {
        return $this->belongsTo(School::class);
    }
}
