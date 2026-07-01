<?php

namespace App\Enums\BotChannel;

enum BotChannelStatusEnum: string
{
    case 運作中   = 'active';
    case 停用     = 'inactive';
    case 未啟用   = 'unactivated';
    case 未知     = 'unknown';
}
