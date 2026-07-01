<?php

namespace App\Enums\BotMenu;

enum BotMenuStatusEnum: string
{
    case 排程       = 'schedule';
    case 運行中     = 'running';
    case 已結束     = 'closed';
    case 草稿       = 'draft';
    case 暫停       = 'pause';
    case 異常       = 'error';
}
