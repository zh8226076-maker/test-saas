<?php

namespace App\Enums\BotMenu;

enum BotMenuTypeEnum: string
{
    case 常態性運行選單     = 'normal';
    case 限定期間運行選單   = 'period';
    case 群組選單           = 'group';
    case 頁面選單           = 'page';
}
