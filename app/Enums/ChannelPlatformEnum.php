<?php

namespace App\Enums;

enum ChannelPlatformEnum: string
{
    case Line官方帳號   = 'LINE';
    case Facebook       = 'FACEBOOK';
    case Instagram      = 'INSTAGRAM';
    case Telegram       = 'TELEGRAM';
}
