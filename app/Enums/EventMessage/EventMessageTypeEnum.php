<?php

namespace App\Enums\EventMessage;

use App\Enums\ChatMessage\ChatMessageContentTypeEnum;

enum EventMessageTypeEnum: string
{
    case 文字訊息 = 'text';
    case 圖像訊息 = 'image';
    case 影片訊息 = 'video';
    case 影像地圖 = 'imagemap';
    case 橫向卷軸 = 'carouse';
    case 模組訊息 = 'module';

    public function contentType()
    {
        return match ($this) {
            self::文字訊息 => ChatMessageContentTypeEnum::文字,
            self::圖像訊息 => ChatMessageContentTypeEnum::圖片,
            self::影片訊息 => ChatMessageContentTypeEnum::影片,
            default => ChatMessageContentTypeEnum::未知,
        };
    }
}
