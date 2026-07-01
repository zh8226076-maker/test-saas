<?php

namespace App\Enums\ChatMessage;

enum ChatMessageContentTypeEnum: string
{
    case 文字 = 'text';
    case 檔案 = 'file';
    case 圖片 = 'image';
    case 影片 = 'video';
    case 追隨 = 'follow';
    case 封鎖 = 'unfollow';
    case 未知 = 'unknown';
}
