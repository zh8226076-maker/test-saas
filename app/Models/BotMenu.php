<?php

namespace App\Models;

use App\Enums\BotMenu\BotMenuStatusEnum;
use App\Enums\BotMenu\BotMenuTypeEnum;
use App\Enums\ChannelPlatformEnum;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BotMenu extends Model
{
    use HasFactory;

    // 這裡使用 Metable trait
    use \Kodeine\Metable\Metable;

    public $hideMeta = true;

    protected $keyType = 'string';

    public $incrementing = false;

    protected $guarded = [];

    protected $casts = [
        'platform'      => ChannelPlatformEnum::class,
        'type'          => BotMenuTypeEnum::class,
        'is_default'    => 'boolean',
        'starts_at'     => 'datetime',
        'ends_at'       => 'datetime',
        'published_at'  => 'datetime',
        'status'        => BotMenuStatusEnum::class,
    ];

    public function channels()
    {
        return $this
            ->belongsToMany(BotChannel::class, 'bot_menu_has_channels', 'menu_id', 'channel_id')
            ->withPivot('platform_id', 'status', 'status_message');
    }

    public function members()
    {
        return $this
            ->belongsToMany(BotMember::class, 'bot_menu_has_members', 'menu_id', 'member_id')
            ->withPivot('binding_menu_id', 'status', 'status_message');
    }

    public function parent()
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    /**
     * booted
     *
     * @return void
     */
    protected static function booted()
    {
        static::creating(function (Model $model) {
            $model->id = 'menu_' . strtolower(str()->random(8));
        });
    }
}
