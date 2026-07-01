<?php

namespace App\Enums;

enum MetaDateKeyEnum: string
{
    case LINE通知   = 'line_notify_token';
    case FCM通知    = 'fcm_token';
    case FCM網頁    = 'fcm_web_token';

    public function __invoke()
    {
        return $this instanceof \BackedEnum ? $this->value : $this->name;
    }

    public static function __callStatic($name, $args)
    {
        $cases = static::cases();

        foreach ($cases as $case) {
            if ($case->name === $name) {
                return $case instanceof \BackedEnum ? $case->value : $case->name;
            }
        }

        throw new \Exception("Undefined constant " . static::class . "::$case");
    }
}
