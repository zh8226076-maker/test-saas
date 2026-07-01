<?php

namespace App\Services;

use App\Models\ShortLink;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;

class ShortLinkService extends Service
{
    /**
     * 建立短連結
     *
     * @param array $attributes
     * @param Model|null $creator 創建者模型（User、BotMember 或其他）
     * @return array
     * @throws \Exception
     */
    public function createShortLink(array $attributes, ?\Illuminate\Database\Eloquent\Model $creator = null): array
    {
        DB::beginTransaction();

        try {
            $expiresAt = $attributes['expires_at'] ?? null;

            // 如果 expires_at 是 null，檢查是否已存在相同的 original_url 和創建者的記錄
            if ($expiresAt === null && $creator !== null) {
                $existingShortLink = ShortLink::where('original_url', $attributes['url'])
                    ->where('creator_type', get_class($creator))
                    ->where('creator_id', $creator->getKey())
                    ->whereNull('expires_at')
                    ->first();

                if ($existingShortLink) {
                    DB::commit();

                    return [
                        'is_existing' => true,
                        'short_link' => $existingShortLink,
                    ];
                }
            }

            $shortCode = $attributes['short_code'] ?? ShortLink::generateShortCode();

            // 檢查短碼是否已存在
            if (ShortLink::where('short_code', $shortCode)->exists()) {
                throw new \Exception('此短碼已被使用，請選擇其他短碼');
            }

            $shortLink = ShortLink::create([
                'short_code' => $shortCode,
                'original_url' => $attributes['url'],
                'type' => $attributes['type'] ?? null,
                'expires_at' => $expiresAt,
                'creator_type' => $creator ? get_class($creator) : null,
                'creator_id' => $creator ? $creator->getKey() : null,
            ]);

            DB::commit();

            return [
                'is_existing' => false,
                'short_link' => $shortLink,
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * 獲取短連結資訊
     *
     * @param string $code
     * @return ShortLink
     * @throws ModelNotFoundException
     */
    public function getShortLinkByCode(string $code): ShortLink
    {
        return ShortLink::with('creator')->where('short_code', $code)->firstOrFail();
    }

    /**
     * 格式化短連結資料
     *
     * @param ShortLink $shortLink
     * @return array
     */
    public function formatShortLinkData(ShortLink $shortLink): array
    {
        return [
            'short_code' => $shortLink->short_code,
            'short_url' => route('short-link.redirect', ['code' => $shortLink->short_code]),
            'original_url' => $shortLink->original_url,
            'type' => $shortLink->type?->value,
            'creator_type' => $shortLink->creator_type,
            'creator_id' => $shortLink->creator_id,
            'creator' => $shortLink->creator ? [
                'id' => $shortLink->creator->getKey(),
                'type' => get_class($shortLink->creator),
            ] : null,
            'clicks' => $shortLink->clicks,
            'expires_at' => $shortLink->expires_at?->toDateTimeString(),
            'is_expired' => $shortLink->isExpired(),
            'created_at' => $shortLink->created_at->toDateTimeString(),
        ];
    }
}
