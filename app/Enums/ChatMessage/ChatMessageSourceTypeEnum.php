<?php

namespace App\Enums\ChatMessage;

enum ChatMessageSourceTypeEnum: string
{
    case 主要對話   = 'MAIN_WEBHOOK';
    case 即時聊天室 = 'LIVE_CHATROOM';
}
