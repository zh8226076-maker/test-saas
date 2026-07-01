<?php

namespace App\Services\BotMenu;

use App\Enums\ActionTypeEnum;
use App\Enums\BotMember\BotMemberMetaKeyEnum;
use App\Enums\BotMenu\BotMenuStatusEnum;
use App\Enums\BotMenu\BotMenuTypeEnum;
use App\Enums\ChannelPlatformEnum;
use App\Repositories\BotChannelRepository;
use App\Repositories\BotMemberRepository;
use App\Repositories\BotMenuRepository;
use App\Services\Service;
use Support\Core\LineBotManager;

class LineBotMenuService extends Service
{
    const 指定分配 = 'assign';

    const 取消分配 = 'unassign';

    public function __construct(protected BotMenuRepository $botMenuRepository, protected BotChannelRepository $botChannelRepository, protected BotMemberRepository $botMemberRepository)
    {
    }

    /**
     * 儲存選單
     *
     * @param  mixed $attributes
     * @param  mixed $menuId
     * @return mixed
     */
    public function saveLineMenu(array $attributes, string $menuId = null, bool $isDraft = false)
    {
        $menu = $this->botMenuRepository->firstOrDefault($attributes, $menuId);

        if ($menu->type === BotMenuTypeEnum::群組選單) {
            if (isset($attributes['card_tier'])) $menu->setMeta('card_tier', $attributes['card_tier']);

            return $menu->save() ? $menu : throw new \Exception('保存失敗');
        }

        //if ($menu->status === BotMenuStatusEnum::運行中) throw new \Exception('選單運行中，無法編輯');

        // 更新 Meta 資料；儲存草稿時狀態為草稿，否則為排程
        $updateData = [
            'image'         => $attributes['image'],
            'chat_bar_text' => $attributes['chat_bar_text'],
            'selected'      => $attributes['selected'],
            'size'          => $attributes['size'],
            'areas'         => $attributes['areas'] ?? [],
            'status'        => $isDraft ? BotMenuStatusEnum::草稿 : BotMenuStatusEnum::排程,
        ];

        // 若是草稿，直接保存
        if ($isDraft) return $menu->fill($updateData)->save() ? $menu : throw new \Exception('保存失敗');

        // 若是常態性運行選單，檢查是否已經存在
        if ($menu->type === BotMenuTypeEnum::常態性運行選單 && ($baseMenu = $this->botMenuRepository->findBaseMenuForPlatform(ChannelPlatformEnum::Line官方帳號, $menu->parent_id)) && $baseMenu->getKey() !== $menuId) {
            throw new \Exception('常態性運行選單已經存在');
        }

        // 若是限定期間運行選單，檢查是否有重疊
        if ($menu->type === BotMenuTypeEnum::限定期間運行選單 && ($overlappingMenus = $this->botMenuRepository->getOverlappingMenus(ChannelPlatformEnum::Line官方帳號, $menu->starts_at, $menu->ends_at, $menu->getKey(), $menu->parent_id)) && $overlappingMenus->isNotEmpty()) {
            // 構建具體的重疊時間範圍訊息
            $overlapDescriptions = $overlappingMenus->map(function ($menu) {
                return "'{$menu->name}' 在 {$menu->starts_at->format('Y-m-d H:i')} ~ {$menu->ends_at->format('Y-m-d H:i')} 重疊";
            })->implode('，');

            throw new \Exception($overlapDescriptions);
        }

        // 若選單存在且處於「暫停」狀態，先停止並刪除現有的機器人選單，避免更新時產生衝突
        if ($menu->exists && $menu->status === BotMenuStatusEnum::暫停) $this->stopLineBotMenu($menu->getKey(), delete: true);

        // 若選單已存在且有 platform_id，先刪除現有的 Rich Menu
        if ($menu->exists) {
            $menu->load('channels');
            foreach ($menu->channels as $channel) {
                if ($channel->pivot->platform_id) {
                    try {
                        $manager = LineBotManager::config($channel->channel_secret, $channel->channel_access_token)->setThrow(false);

                        $response = $manager->deleteRichMenu($channel->pivot->platform_id);

                        if (isset($response) && !$response->ok()) throw new \Exception('刪除圖文選單失敗: ' . $response->json('message'));
                    } catch (\Exception $e) {
                        $menu->channels()->syncWithoutDetaching([$channel->getKey() => [
                            'platform_id' => null,
                            'status_message' => $e->getMessage(),
                        ]]);
                        throw $e;
                    }
                }
            }
        }

        // 更新資料
        $menu->fill($updateData)->save();

        // 獲得所有啟用的渠道
        $channels = $this->botChannelRepository->getActiveForPlatform(ChannelPlatformEnum::Line官方帳號);

        // 關聯選單與渠道
        foreach ($channels as $channel) {
            $menu->channels()->syncWithoutDetaching([$channel->getKey() => [
                'platform_id' => null,
                'status' => BotMenuStatusEnum::草稿,
                'status_message' => null,
            ]]);
        }

        // 更新狀態
        $menu->fill(['status' => match ($menu->type) {
            BotMenuTypeEnum::頁面選單 => BotMenuStatusEnum::運行中,
            default => BotMenuStatusEnum::排程,
        }])->save();

        // 發佈選單至渠道
        $this->performLineMenuToChannels($menu->getKey(), BotMenuStatusEnum::運行中);

        // 若是常態性運行選單，直接運行
        if ($menu->type === BotMenuTypeEnum::常態性運行選單) $this->runLineBotMenu($menu->getKey());

        return $menu;
    }

    /**
     * 更新 LINE 選單與成員的關聯
     *
     * 依照指定的操作，將LINE選單指派給成員或從成員取消指派。
     *
     * @param string $menuId
     * @param string $memberId
     * @param string $action
     * @return void
     */
    public function updateLineMenuMebmer(string $menuId, string $memberId, string $action)
    {
        $menu = $this->botMenuRepository->findOrFail($menuId);

        if ($menu->type !== BotMenuTypeEnum::群組選單) throw new \Exception('只能指派至群組選單');

        $member = $this->botMemberRepository->findOrFail($memberId);

        if ($action === self::指定分配 && $member->menus->count() !== 0) throw new \Exception('成員已經擁有選單');

        if ($action === self::指定分配) {
            $menu->members()->syncWithoutDetaching([$member->getKey() => [
                'status' => BotMenuStatusEnum::排程,
                'status_message' => null,
            ]]);

            $this->performLineMenuForMembers($menu->getKey(), BotMenuStatusEnum::運行中, $member->getKey());
        }

        if ($action === self::取消分配) {
            $this->performLineMenuForMembers($menu->getKey(), BotMenuStatusEnum::已結束, $member->getKey());

            $menu->members()->detach($member->getKey());
        }
    }

    /**
     * 運行選單
     *
     * @param  mixed $menuId
     * @return mixed
     */
    public function runLineBotMenu(string $menuId)
    {
        $menu = $this->botMenuRepository->findOrFail($menuId);

        if ($menu->type === BotMenuTypeEnum::群組選單) throw new \Exception('無法操作群組選單');

        $menu->fill(['status' => BotMenuStatusEnum::運行中])->save();

        if ($menu->is_default === true) {
            $this->performLineMenuForChannels($menuId, $menu->status);
        } else {
            $this->performLineMenuForMembers($menuId, $menu->status);
        }

        return $menu;
    }

    /**
     * 停止選單
     *
     * @param  mixed $menuId
     * @param  mixed $delete
     * @return mixed
     */
    public function stopLineBotMenu(string $menuId, bool $delete = false)
    {
        $menu = $this->botMenuRepository->findOrFail($menuId);

        if ($menu->type === BotMenuTypeEnum::群組選單) throw new \Exception('無法操作群組選單');

        $menu->fill(['status' => $delete ? BotMenuStatusEnum::已結束 : BotMenuStatusEnum::暫停])->save();

        if ($menu->is_default === true) $this->performLineMenuForChannels($menuId, $menu->status);

        if ($menu->is_default === false) $this->performLineMenuForMembers($menuId, $menu->status);

        if ($menu->status === BotMenuStatusEnum::已結束) $this->performLineMenuToChannels($menu->getKey(), $menu->status);

        return $menu;
    }

    /**
     * 管理 LINE Bot 的豐富選單在不同頻道中的狀態
     *
     * @param  mixed $menuId    選單的唯一標識符
     * @param  mixed $status    選單的新狀態（運行中、暫停、已結束）
     * @return void
     *
     * @throws \Exception 當狀態不合法時拋出異常
     */
    protected function performLineMenuForChannels(string $menuId, string|BotMenuStatusEnum $status)
    {
        if (in_array($status, [BotMenuStatusEnum::運行中, BotMenuStatusEnum::暫停, BotMenuStatusEnum::已結束]) === false) throw new \Exception('無法操作非運行中或已結束的選單');

        $menu = $this->botMenuRepository->findOrFail($menuId);

        foreach ($menu->channels as $channel) {
            try {
                if ($channel->pivot->status !== BotMenuStatusEnum::運行中->value) continue;

                $manager = LineBotManager::config($channel->channel_secret, $channel->channel_access_token)->setThrow(false);

                if ($status === BotMenuStatusEnum::運行中) $manager->setDefaultRichMenuId($channel->pivot->platform_id);

                if ($status === BotMenuStatusEnum::暫停) $manager->cancelDefaultRichMenuId();

                if ($status === BotMenuStatusEnum::已結束) $manager->deleteRichMenu($channel->pivot->platform_id);

                $menu->channels()->syncWithoutDetaching([$channel->getKey() => [
                    'status' => $status,
                    'status_message' => null,
                ]]);
            } catch (\Exception $e) {
                $menu->channels()->syncWithoutDetaching([$channel->getKey() => [
                    'status' => BotMenuStatusEnum::異常,
                    'status_message' => $e->getMessage(),
                ]]);
            }

            if (($response = $manager->getDefaultRichMenuId()) && $response->notFound()) {
                if ($baseMenu = $this->botMenuRepository->findBaseMenuForPlatform($menu->platform, null, BotMenuStatusEnum::運行中)) {
                    if ($baseChannel = $baseMenu->channels->where('id', $channel->channel_id)->first()) {
                        $manager->setDefaultRichMenuId($baseChannel->pivot->platform_id);
                    }
                }
            }
        }
    }

    /**
     * 管理 LINE Bot 的豐富選單在所有成員中的狀態
     *
     * @param  mixed $menuId    選單的唯一標識符
     * @param  mixed $status    選單的新狀態（運行中、暫停、已結束）
     * @return void
     *
     * @throws \Exception 當狀態不合法時拋出異常
     */
    protected function performLineMenuForMembers(string $menuId, string|BotMenuStatusEnum $status, string $memberId = null)
    {
        if (in_array($status, [BotMenuStatusEnum::運行中, BotMenuStatusEnum::暫停, BotMenuStatusEnum::已結束]) === false) throw new \Exception('無法操作非運行中或已結束的選單');

        $menu = $this->botMenuRepository->findOrFail($menuId);

        $parentMenu = $menu->type === BotMenuTypeEnum::群組選單 ? $menu : $menu->parent;

        if (!$runningMenu = $menu->type === BotMenuTypeEnum::群組選單 ? $this->botMenuRepository->findRunningMenuForPlatform(ChannelPlatformEnum::Line官方帳號, $parentMenu->getKey()) : $menu) return;

        $members = $parentMenu->members->when(isset($memberId), fn ($collection) => $collection->where('id', $memberId));

        foreach ($members as $member) {
            try {
                $channel = $runningMenu->channels->where('id', $member->channel_id)->first();

                if ($channel->pivot->status !== BotMenuStatusEnum::運行中->value) continue;

                $manager = LineBotManager::config($channel->channel_secret, $channel->channel_access_token)->setThrow(false);

                if ($status === BotMenuStatusEnum::運行中) {
                    $manager->linkRichMenu($member->platform_user_id, $channel->pivot->platform_id);
                    $member->setMeta(BotMemberMetaKeyEnum::PageRunMenuId(), $channel->pivot->platform_id);
                }

                if ($status === BotMenuStatusEnum::暫停 || $status === BotMenuStatusEnum::已結束) {
                    $manager->unlinkRichMenu($member->platform_user_id);
                    $member->unsetMeta(BotMemberMetaKeyEnum::PageRunMenuId());
                }

                $parentMenu->members()->syncWithoutDetaching([$member->getKey() => [
                    'binding_menu_id' => $runningMenu->getKey(),
                    'status' => BotMenuStatusEnum::運行中,
                    'status_message' => null,
                ]]);
            } catch (\Exception $e) {
                $parentMenu->members()->syncWithoutDetaching([$member->getKey() => [
                    'status' => BotMenuStatusEnum::異常,
                    'status_message' => $e->getMessage(),
                ]]);
            }

            if ($status === BotMenuStatusEnum::已結束) continue;

            if (($response = $manager->getRichMenuId($member->platform_user_id)) && $response->notFound()) {
                if ($baseMenu = $this->botMenuRepository->findBaseMenuForPlatform($menu->platform, $parentMenu->getKey(), BotMenuStatusEnum::運行中)) {
                    if ($baseChannel = $baseMenu->channels->where('id', $channel->channel_id)->first()) {
                        $manager->linkRichMenu($member->platform_user_id, $baseChannel->pivot->platform_id);
                        $member->setMeta(BotMemberMetaKeyEnum::PageRunMenuId(), $channel->pivot->platform_id);
                    }
                }
            }
        }
    }

    /**
     * 發佈選單至渠道
     *
     * @param  mixed $menuId
     * @return mixed
     */
    protected function performLineMenuToChannels(string $menuId, string|BotMenuStatusEnum $status)
    {
        if (in_array($status, [BotMenuStatusEnum::運行中, BotMenuStatusEnum::已結束]) === false) throw new \Exception('無法操作非運行中或已結束的選單');

        $menu = $this->botMenuRepository->findOrFail($menuId);

        // 更新狀態
        foreach ($menu->channels as $channel) {
            try {
                $manager = LineBotManager::config($channel->channel_secret, $channel->channel_access_token)->setThrow(false);

                if ($status === BotMenuStatusEnum::運行中) {
                    // 建立新的圖文選單
                    $richMenuBuilder = $this->buildRichMenuInstance($menu->size, $menu->name, $menu->areas ?? [], $menu->selected, $menu->chat_bar_text, $channel, $menu->getKey());

                    // 解析 URL，獲取路徑部分
                    $parsedUrl = parse_url($menu['image']);

                    // 獲取相對路徑
                    $relativePath = trim($parsedUrl['path'], '/');

                    /** @var \Illuminate\Filesystem\FilesystemAdapter $disk */
                    $disk = \Illuminate\Support\Facades\Storage::cloud();

                    // 獲取檔案流和 MIME 類型
                    [$imageStream, $contentType] = [$disk->readStream($relativePath), $disk->mimeType($relativePath)];

                    // 創建和上傳圖文選單
                    $response = $manager->createAndUploadRichMenu($richMenuBuilder, $imageStream, $contentType, $menu->getKey());

                    // 關聯選單與渠道
                    $menu->channels()->syncWithoutDetaching([$channel->getKey() => [
                        'platform_id' => $response['richMenuId'],
                        'status' => $status,
                        'status_message' => null,
                    ]]);
                }

                if ($status === BotMenuStatusEnum::已結束) {
                    // 創建和上傳圖文選單
                    $manager->deleteRichMenu($channel->pivot->platform_id);

                    // 刪除選單別名
                    $manager->deleteRichMenuAlias($menu->getKey());

                    // 關聯選單與渠道
                    $menu->channels()->syncWithoutDetaching([$channel->getKey() => [
                        'platform_id' => null,
                        'status' => $status,
                        'status_message' => null,
                    ]]);
                }
            } catch (\Exception $e) {
                $menu->channels()->syncWithoutDetaching([$channel->getKey() => [
                    'status' => BotMenuStatusEnum::異常,
                    'status_message' => $e->getMessage(),
                ]]);
            }
        }

        return $menu;
    }

    /**
     * 建立圖文選單實例
     *
     * @param  mixed $size
     * @param  mixed $name
     * @param  mixed $areas
     * @param  mixed $selected
     * @param  mixed $chatBarText
     * @return \LINE\LINEBot\RichMenuBuilder
     */
    protected function buildRichMenuInstance(string $size, string $name, array $areas = [], bool $selected = true, string $chatBarText = '查看更多資訊', \App\Models\BotChannel $channel, string|int $menuId): \LINE\LINEBot\RichMenuBuilder
    {
        /** @var \LINE\LINEBot\RichMenuBuilder */
        $areaBuilders = [];

        foreach ($areas as $area) {
            $action = $area['action'];

            $actionBuilder = match (ActionTypeEnum::tryFrom($action['type'])) {
                ActionTypeEnum::訊息發送 => new \LINE\LINEBot\TemplateActionBuilder\MessageTemplateActionBuilder($action['label'], $action['text']),
                ActionTypeEnum::開啟連結 => new \LINE\LINEBot\TemplateActionBuilder\UriTemplateActionBuilder($action['label'], $action['uri']),
                ActionTypeEnum::切換選單 => new \LINE\LINEBot\TemplateActionBuilder\RichMenuSwitchTemplateActionBuilder($action['menu_id'], http_build_query($action), $action['label']),
                /** 已整合的服務 */
                ActionTypeEnum::申請入會,
                ActionTypeEnum::申請進度查詢,
                ActionTypeEnum::訂位專區 => new \LINE\LINEBot\TemplateActionBuilder\UriTemplateActionBuilder($action['label'], $channel->getWebViewUrl($action['type'])),
                ActionTypeEnum::自訂頁面 => new \LINE\LINEBot\TemplateActionBuilder\UriTemplateActionBuilder($action['label'], $channel->getWebViewUrl($action['route'])),
                default => null,
            };

            if (!$actionBuilder) continue;

            $bounds = $area['bounds'];

            $boundsBuilder = new \LINE\LINEBot\RichMenuBuilder\RichMenuAreaBoundsBuilder($bounds['x'], $bounds['y'], $bounds['width'], $bounds['height']);

            $areaBuilders[] = new \LINE\LINEBot\RichMenuBuilder\RichMenuAreaBuilder($boundsBuilder, $actionBuilder);
        }

        $ref = new \ReflectionClass('LINE\LINEBot\RichMenuBuilder');

        return $ref->newInstanceArgs([
            match ($size) {
                'compact' => \LINE\LINEBot\RichMenuBuilder\RichMenuSizeBuilder::getHalf(),
                'large' => \LINE\LINEBot\RichMenuBuilder\RichMenuSizeBuilder::getFull(),
            },
            $selected,
            $name,
            $chatBarText,
            $areaBuilders
        ]);
    }

    public function getLineMenuByCardTier(string $cardTier)
    {
        return $this->botMenuRepository->firstByCardTier($cardTier);
    }
}
