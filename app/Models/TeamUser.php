<?php

namespace App\Models;

use App\Enums\BotMember\BotMemberMetaKeyEnum;
use App\Enums\MetaDateKeyEnum;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class TeamUser extends Authenticatable
{
    use HasFactory, Notifiable;

    // 這裡使用 Metable trait
    use \Kodeine\Metable\Metable;

    public $hideMeta = true;

    protected $keyType = 'string';

    public $incrementing = false;

    protected $guarded = [];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
    ];

    protected $appends = [
        'role',
        'picture_url',
    ];

    public function getRoleAttribute()
    {
        return $this->getMetaString('role');
    }

    public function getPictureUrlAttribute()
    {
        return $this->getMetaString('picture_url');
    }

    public function group()
    {
        return $this->belongsTo(TeamGroup::class, 'group_id');
    }

    public function scopeWhereTeamGroupOf(Builder $query, TeamUser $user)
    {
        return $query->when(
            $user->group_id,
            fn ($query) => $query->whereHas('group', fn ($query) => $query->whereDescendantOrSelf($user->group_id)),
            fn ($query) => $query->whereKey($user->getKey())
        );
    }

    /**
     * FCM 通知
     */
    public function routeNotificationForFcm()
    {
        return [$this->{MetaDateKeyEnum::FCM通知()}, $this->{MetaDateKeyEnum::FCM網頁()}];
    }

    /**
     * booted
     *
     * @return void
     */
    protected static function booted()
    {
        static::creating(function (Authenticatable $model) {
            $model->id = 'team_' . strtolower(str()->random(8));
            $model->invitation_code = 'ivn_' . strtolower(str()->random(8));
        });
    }
}
