<?php

namespace App\Models;

use App\Enums\ShortLinkTypeEnum;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class ShortLink extends Model
{
    use HasFactory;

    protected $fillable = [
        'short_code',
        'original_url',
        'type',
        'clicks',
        'expires_at',
        'creator_type',
        'creator_id',
    ];

    protected $casts = [
        'expires_at' => 'datetime',
        'clicks' => 'integer',
        'type' => ShortLinkTypeEnum::class,
    ];

    /**
     * 獲取創建者（多態關聯）
     * 可以是 User、BotMember 或其他模型
     */
    public function creator(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * 檢查是否已過期
     */
    public function isExpired(): bool
    {
        return $this->expires_at && $this->expires_at->isPast();
    }

    /**
     * 增加點擊次數
     */
    public function incrementClicks(): void
    {
        $this->increment('clicks');
    }

    /**
     * 生成唯一的短碼
     */
    public static function generateShortCode(int $length = 6): string
    {
        $characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $maxAttempts = 10;
        $attempt = 0;

        do {
            $shortCode = '';
            for ($i = 0; $i < $length; $i++) {
                $shortCode .= $characters[random_int(0, strlen($characters) - 1)];
            }
            $attempt++;
        } while (static::where('short_code', $shortCode)->exists() && $attempt < $maxAttempts);

        if ($attempt >= $maxAttempts) {
            throw new \Exception('無法生成唯一的短碼，請重試');
        }

        return $shortCode;
    }
}
