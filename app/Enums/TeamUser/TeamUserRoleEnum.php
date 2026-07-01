<?php

namespace App\Enums\TeamUser;

enum TeamUserRoleEnum: string
{
    case 管理者 = 'admin';
    case 店長 = 'manager';
    case 一般使用者 = 'user';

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
