<?php

namespace App\Enums\ChatMessage;

enum ChatMessageStatusEnum: string
{
    case 處理 = 'pending';
    case 發送 = 'sent';
    case 失敗 = 'failed';
}
