<?php

namespace App\Enums;

enum PermissionNameEnum: string
{
    case 所有權限           = 'manage';

    /**
     * 管理員
     */
    case 管理者介面         = 'admin.interface';
    case 用戶管理           = 'users';
    case 角色管理           = 'roles';

    /**
     * 租戶
     */
    case 租戶介面           = 'tenancy.interface';
    case 渠道管理           = 'channels';
    case 渠道Line           = 'channels.line';
    case 渠道Facebook       = 'channels.facebook';
    case 渠道Instagram      = 'channels.instagram';
    case 渠道Telegram       = 'channels.telegram';
    case 客服對話           = 'chats';
    case 推播管理           = 'broadcast';
    case 推播管理Text       = 'broadcast.text';
    case 推播管理Image      = 'broadcast.image';
    case 推播管理Video      = 'broadcast.video';
    case 推播管理ImageMap   = 'broadcast.imagemap';
    case 推播管理Carouse    = 'broadcast.carouse';
    case 推播管理Module     = 'broadcast.module';
    case 會員管理           = 'members';
    case 選單管理           = 'menus';
    case 自動回應           = 'autoreplies';
    case 自動回應Text       = 'autoreplies.text';
    case 自動回應Image      = 'autoreplies.image';
    case 自動回應Video      = 'autoreplies.video';
    case 自動回應ImageMap   = 'autoreplies.imagemap';
    case 自動回應Carouse    = 'autoreplies.carouse';
    case 自動回應Module     = 'autoreplies.module';

    /**
     * 共用
     */
    case 設定檔         = 'setting';
    case 基本設定       = 'setting.basic';
    case 整合系統       = 'setting.connection';
    case 管理成員       = 'setting.users';
    case 群組管理       = 'setting.groups';

    public function toArray(): array
    {
        return [
            'title' => $this->name,
            'id'    => $this->value,
        ];
    }

    public static function getDefaultTenantRole(): string
    {
        return 'tenant';
    }

    public static function getDefaultTenantPermissions(): array
    {
        return [
            self::租戶介面,
            self::渠道管理,
            self::渠道Line,
            self::客服對話,
            self::推播管理,
            self::推播管理Text,
            self::推播管理Image,
            self::推播管理Video,
            self::會員管理,
            self::選單管理,
            self::自動回應,
            self::自動回應Text,
            self::自動回應Image,
            self::自動回應Video,
            self::設定檔,
            self::基本設定,
            self::管理成員,
        ];
    }

    public static function getPermissioTree(): array
    {
        $result = [];

        $result[] = [
            ...self::管理者介面->toArray(),
            'children' => [
                self::用戶管理->toArray(),
                self::角色管理->toArray(),
            ],
        ];

        $result[] = [
            ...self::租戶介面->toArray(),
            'children' => [
                [
                    ...self::渠道管理->toArray(),
                    'children' => [
                        self::渠道Line->toArray(),
                        self::渠道Facebook->toArray(),
                        self::渠道Instagram->toArray(),
                        self::渠道Telegram->toArray(),
                    ],
                ],
                self::客服對話->toArray(),
                [
                    ...self::推播管理->toArray(),
                    'children' => [
                        self::推播管理Text->toArray(),
                        self::推播管理Image->toArray(),
                        self::推播管理Video->toArray(),
                        self::推播管理ImageMap->toArray(),
                        self::推播管理Carouse->toArray(),
                        self::推播管理Module->toArray(),
                    ],
                ],
                self::會員管理->toArray(),
                self::選單管理->toArray(),
                [
                    ...self::自動回應->toArray(),
                    'children' => [
                        self::自動回應Text->toArray(),
                        self::自動回應Image->toArray(),
                        self::自動回應Video->toArray(),
                        self::自動回應ImageMap->toArray(),
                        self::自動回應Carouse->toArray(),
                        self::自動回應Module->toArray(),
                    ],
                ],
                [
                    ...self::設定檔->toArray(),
                    'children' => [
                        [
                            ...self::基本設定->toArray(),
                            'children' => [
                                self::整合系統->toArray(),
                            ],
                        ],
                        [
                            ...self::管理成員->toArray(),
                            'children' => [
                                self::群組管理->toArray(),
                            ],
                        ],
                    ],
                ],
            ],
        ];

        return $result;
    }
}
