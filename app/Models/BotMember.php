<?php

namespace App\Models;

use App\Enums\BotMember\BotMemberMetaKeyEnum;
use App\Enums\BotMember\BotMemberStatusEnum;
use App\Enums\TeamUser\TeamUserRoleEnum;
use App\Events\BotMember\BotMemberMetaed;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class BotMember extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    // 這裡使用 Metable trait
    use \Kodeine\Metable\Metable, \Kodeine\Metable\HasMetaEvents;

    // 這裡使用 HasTags trait
    use \Spatie\Tags\HasTags;

    protected $keyType = 'string';

    public $incrementing = false;

    protected $guarded = [];

    protected $casts = [
        'status'  => BotMemberStatusEnum::class,
    ];

    protected $dispatchesEvents = [
        'metaSaved' => BotMemberMetaed::class,
    ];

    public function channel()
    {
        return $this->belongsTo(BotChannel::class);
    }

    public function messages()
    {
        return $this->morphMany(ChatMessage::class, 'recipient');
    }

    public function lastMessage()
    {
        return $this->morphOne(ChatMessage::class, 'recipient')->latestOfMany('created_at');
    }

    public function menus()
    {
        return $this
            ->belongsToMany(BotMenu::class, 'bot_menu_has_members', 'member_id', 'menu_id')
            ->withPivot('binding_menu_id', 'status', 'status_message');
    }

    public function bindingMenus()
    {
        return $this
            ->belongsToMany(BotMenu::class, 'bot_menu_has_members', 'member_id', 'binding_menu_id')
            ->withPivot('status', 'status_message');
    }

    public function attributionUser()
    {
        return $this->belongsTo(TeamUser::class, 'attribution_user_id');
    }

    public function scopeWhereAssignedOf(Builder $query, TeamUser $user)
    {
        if ($user->role === TeamUserRoleEnum::管理者()) return $query;

        $userIds = $user
            ->newModelQuery()
            ->when(
                $user->group_id,
                fn ($query) => $query->whereHas('group', fn ($query) => $query->whereDescendantOrSelf($user->group_id)),
                fn ($query) => $query->whereKey($user->getKey())
            )
            ->pluck('id');

        return $query->whereHas('metas', fn ($query) => $query->where('key', BotMemberMetaKeyEnum::AttributionUserId)->whereIn('value', $userIds));
    }

    /**
     * booted
     *
     * @return void
     */
    protected static function booted()
    {
        static::creating(function (Model $model) {
            $model->id = $model->channel_id . '_' . strtolower(str()->random(6));
        });

        static::deleted(function (Model $model) {
            $model->messages()->delete();
        });
    }
}
