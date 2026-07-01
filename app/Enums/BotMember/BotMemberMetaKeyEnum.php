<?php

namespace App\Enums\BotMember;

enum BotMemberMetaKeyEnum: string
{
    case PageRunMenuId      = 'page_run_menu_id';
    case AttributionUserId  = 'attribution_user_id';
    case 電商帳號           = 'ecommerce_account';
    case 手機號碼           = 'phone_number';
    case 電子郵件           = 'email';
    case 會員等級           = 'card_tier';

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

    /**
     * 取得可讀的顯示名稱
     *
     * @return string
     */
    public function label(): string
    {
        return match ($this) {
            self::AttributionUserId => '歸屬用戶 ID',
            self::電商帳號 => '電商帳號',
            self::手機號碼 => '手機號碼',
            self::電子郵件 => '電子郵件',
        };
    }

    /**
     * 取得開放的欄位選項
     * 用於表單下拉選單或選項列表
     *
     * @param array|null $cases 指定要顯示的 case，例如 [self::手機號碼, self::電子郵件]，不傳則返回全部
     * @return array
     */
    public static function publicOptions(): array
    {
        return array_map(
            fn($case) => [
                'value' => $case->value,
                'label' => $case->label(),
            ],
            [
                self::手機號碼,
                self::電子郵件,
            ]
        );
    }
}
