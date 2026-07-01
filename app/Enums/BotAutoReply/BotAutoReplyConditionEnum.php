<?php

namespace App\Enums\BotAutoReply;

enum BotAutoReplyConditionEnum: string
{
    case 完全相符       = 'text_exactly_match';
    case 含任一關鍵字   = 'text_contains';
    case 含所有關鍵字   = 'text_contains_all';
    case 好友歡迎詞     = 'friend_welcome';
}
