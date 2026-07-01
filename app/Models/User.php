<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    use \Spatie\Permission\Traits\HasRoles {
        \Spatie\Permission\Traits\HasRoles::syncPermissions as protected baseSyncPermissions;
    }

    protected $guard_name = '*';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'email_verified_at',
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
            'password' => 'hashed',
        ];
    }

    /**
     * 同步權限
     *
     * @param  mixed $permissions
     * @return void
     */
    public function syncPermissions(...$permissions)
    {
        $permissions = collect($permissions)->flatten()->toArray();

        $permissions = array_map(function ($permission) {
            if (is_string($permission)) {
                return $this->getPermissionClass()::findOrCreate($permission, $this->guard_name);
            }
        }, $permissions);

        return $this->baseSyncPermissions($permissions);
    }

    /**
     * booted
     *
     * @return void
     */
    protected static function booted()
    {
        static::deleted(function ($model) {
            $model->tokens()->delete();
        });
    }
}
