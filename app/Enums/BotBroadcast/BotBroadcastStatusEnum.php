<?php

namespace App\Enums\BotBroadcast;

enum BotBroadcastStatusEnum: string
{
    case 草稿   = 'draft';
    case 進行中 = 'working';
    case 已排定 = 'scheduled';
    case 已完成 = 'done';
    case 已取消 = 'cancelled';
    case 已失敗 = 'failed';
}
