<?php

namespace App\Models;

use App\Scopes\SchoolScope;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes, HasRoles;
    //

    //  use HasFactory, Notifiable, SoftDeletes;
    protected $tenantColumn = 'school_id';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'id',
        'name',
        'email',
        'msisdn',
        'password',
        'role',
        'status',
        'nationality',
        'gender',
        'address',
        'dob',
        'profile_image',
        'email_verified_at',
        'msisdn_verified_at',
        'remember_token',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'id' => 'string',
        'school_id' => 'string',
        'email_verified_at' => 'datetime',
        'msisdn_verified_at' => 'datetime',
    ];

    /**
     * Indicates if the IDs are auto-incrementing.
     *
     * @var bool
     */
    public $incrementing = false;

    /**
     * The primary key for the model.
     *
     * @var string
     */
    protected $primaryKey = 'id';

    /**
     * The "type" of the primary key ID.
     *
     * @var string
     */
    protected $keyType = 'string';

    protected static function booted()
    {
        static::addGlobalScope(new SchoolScope);
      
    }

    public function schools()
    {
        return $this->belongsToMany(School::class, 'school_user')
            ->withPivot('role')
            ->withTimestamps();
    }

    public function studentRecord()
    {
        return $this->hasOne(StudentRecord::class);
    }

    public function teacherRecord()
    {
        return $this->hasOne(TeacherRecord::class);
    }

    public function parentRecord()
    {
        return $this->hasOne(ParentRecord::class);
    }

    public function staffRecord()
    {
        return $this->hasOne(StaffRecord::class);
    }


    // Helper method to get user's role in a specific school
    public function getRoleInSchool($schoolId)
    {
        return $this->schools()->where('school_id', $schoolId)->first()->pivot->role ?? null;
    }

    // Check if user is admin in any school
    public function isAdminInAnySchool()
    {
        return $this->schools()->wherePivot('role', 'admin')->exists();
    }

    // Get all schools where user has a specific role
    public function schoolsWithRole($role)
    {
        return $this->schools()->wherePivot('role', $role)->get();
    }

    /**
     * Determine if the user has verified their email address.
     */
    public function hasVerifiedEmail()
    {
        return !is_null($this->email_verified_at);
    }

    /**
     * Mark the given user's email as verified.
     */
    public function markEmailAsVerified()
    {
        return $this->forceFill([
            'email_verified_at' => $this->freshTimestamp(),
        ])->save();
    }

    /**
     * Send the email verification notification.
     */
    public function sendEmailVerificationNotification()
    {
        $this->notify(new \App\Notifications\VerifyEmail);
    }

    /**
     * Get the email address that should be used for verification.
     */
    public function getEmailForVerification()
    {
        return $this->email;
    }
}
