<?php

namespace App\Enums;

enum ActionTypeEnum: string
{
    case 訊息發送       = 'message';
    case 開啟連結       = 'uri';
    case 切換選單       = 'switch_menu';

    /** 已整合的服務 */
    case 申請入會 = 'apply_membership';
    case 申請進度查詢 = 'apply_progress';
    case 訂位專區 = 'booking_area';
    case 自訂頁面 = 'custom_page';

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
