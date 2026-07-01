<?php

namespace App\Models;

use App\Enums\ChannelPlatformEnum;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Notifiable;

class BotChannel extends Model
{
    use HasFactory, Notifiable;

    // 這裡使用 Metable trait
    use \Kodeine\Metable\Metable, \Kodeine\Metable\HasMetaEvents;

    protected $keyType = 'string';

    public $incrementing = false;

    protected $guarded = [];

    protected $casts = [
        'platform'  => ChannelPlatformEnum::class,
    ];

    /**
     * 申請個人化連結
     *
     * @return string
     */
    public function getApplyUrlAttribute()
    {
        return route('liff.verify-team.create', ['channel' => $this->id]);
    }

    public function getWebViewUrl(string $route, array $params = [], string $memberId = null): string
    {
        $liffId = $this->getAttribute('liff_webview');

        $query = http_build_query(array_merge(['liffId' => $liffId, 'route' => $route, 'memberId' => $memberId], $params));

        if ($liffId) return 'https://liff.line.me/' . $liffId . '?' . $query;

        return config('services.liff.url') . '?' . $query;
    }

    /**
     * booted
     *
     * @return void
     */
    protected static function booted()
    {
        static::deleted(function (Model $model) {
            $model->metas()->delete();
        });
    }
}
