<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StaffRecord extends Model
{
    
    protected $fillable = [
        'user_id',
        'school_id',
        'employee_number',
        'hire_date',
        'designation',
        'salary',
        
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
