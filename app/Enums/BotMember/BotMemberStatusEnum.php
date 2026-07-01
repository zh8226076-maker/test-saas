<?php

namespace App\Enums\BotMember;

enum BotMemberStatusEnum: string
{
    case 追蹤 = 'follow';       // 好友追蹤
    case 退蹤 = 'unfollow';     // 封鎖
    case 封鎖 = 'blocked';      // 封鎖
    case 非好友 = 'notfriend';  // 尚加好友
    case 同步中 = 'syncing';    // 同步中
}
