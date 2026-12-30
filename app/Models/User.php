<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;

use App\Models\Traits\ModelTrait;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;
use App\Models\Traits\LogsModelActivity;
use Lab404\Impersonate\Models\Impersonate;

class User extends Authenticatable
{
    use Impersonate, HasApiTokens, Notifiable, ModelTrait, HasFactory, HasRoles,SoftDeletes, LogsModelActivity;

    /**
     * The guard name for permissions.
     *
     * @var string
     */
    protected $guard_name = 'user';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'onesignal_player_id',
        'username',
        'name',
        'sudo_name',
        'email',
        'password',
        'avatar_id',
        'gender',
        'dob',
        'phone',
        'two_factor',
        'notification',
        'status_id',
        'lead_id'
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
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'phone_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    protected static function booted()
    {
        static::creating(function ($user) {
            if (empty($user->status_id)) {
                $user->status_id = Status::where('model', 'User')
                    ->where('name', 'active')
                    ->value('id');
            }
        });
    }

    public function otpTokens()
    {
        return $this->morphMany(OtpToken::class, 'model');
    }

    public function avatar()
    {
        return $this->belongsTo(Attachment::class, 'avatar_id');
    }

    public function status()
    {
        return $this->belongsTo(Status::class, 'status_id');
    }

    public function teams()
    {
        return $this->belongsToMany(Team::class)
            ->withPivot('role');
    }

    public function applications()
    {
        return $this->morphedByMany(
            Dba::class,
            'model',
            'entity_relationships'
        );
    }

    public function assignedLeads()
    {
        return $this->morphedByMany(
            Lead::class,
            'model',
            'entity_relationships'
        );
    }

    public function meetings()
    {
        return $this->belongsToMany(Meeting::class, 'meeting_users', 'user_id', 'meeting_id');
    }

    public function assignedNumbers()
    {
        return $this->hasMany(AgentAssignedNumber::class,'user_id');
    }

    //can access only admin impersonate user.
    public function canImpersonate(): bool
    {
        // Check if the user has the 'admin' role or any other criteria
        return $this->hasRole('Admin');
    }

    /** Permission that lifts row scoping: its holders see every record. */
    public const FULL_ACCESS_PERMISSION = 'full-access';

    /**
     * Whether the user sees all data instead of only their own / their team's.
     * Admins always do; any other user does when granted `full-access`
     * (directly or through a role).
     */
    public function hasFullAccess(): bool
    {
        return $this->hasRole('Admin') || $this->can(self::FULL_ACCESS_PERMISSION);
    }
}
