<?php

namespace App\Enums;

enum ShortLinkTypeEnum: string
{
    case 一般連結 = 'general';
    case 行銷活動 = 'marketing';
    case 產品頁面 = 'product';
    case 活動頁面 = 'event';
    case 其他 = 'other';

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
