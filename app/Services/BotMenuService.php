<?php

namespace App\Services;

use App\Enums\BotMember\BotMemberMetaKeyEnum;
use App\Enums\BotMenu\BotMenuStatusEnum;
use App\Enums\BotMenu\BotMenuTypeEnum;
use App\Enums\ChannelPlatformEnum;
use App\Repositories\BotChannelRepository;
use App\Repositories\BotMemberRepository;
use App\Repositories\BotMenuRepository;
use App\Services\Service;
use Support\Core\LineBotManager;
use Support\Core\TelegramBotManager;

class BotMenuService extends Service
{
    public function __construct(protected BotMenuRepository $botMenuRepository, protected BotChannelRepository $botChannelRepository, protected BotMemberRepository $botMemberRepository)
    {
    }

    /**
     * 指派選單至成員
     *
     * @param  mixed $menuId
     * @param  mixed $memberId
     * @return void
     */
    public function assignBotMenu(string $menuId, string $memberId)
    {
        $menu = $this->botMenuRepository->findOrFail($menuId);

        if ($menu->type !== BotMenuTypeEnum::群組選單) throw new \Exception('只能指派至群組選單');

        $member = $this->botMemberRepository->findOrFail($memberId);

        $menu->members()->syncWithoutDetaching([$member->getKey()]);

        $this->applyBotMenuToMembers($menu->getKey());

        return $menu;
    }

    /**
     * 取消指派選單至成員
     *
     * @param  mixed $menuId
     * @param  mixed $memberId
     * @return void
     */
    public function unassignBotMenu(string $menuId, string $memberId)
    {
        $menu = $this->botMenuRepository->findOrFail($menuId);

        if ($menu->type !== BotMenuTypeEnum::群組選單) throw new \Exception('只能取消指派至群組選單');

        $member = $this->botMemberRepository->findOrFail($memberId);

        $this->revokeBotMenuFromMembers($menu->getKey());

        $menu->members()->detach($member->getKey());

        return $menu;
    }

    /**
     * 刪除選單
     *
     * @param  mixed $menuId
     * @return void
     */
    public function deleteBotMenu(string $menuId)
    {
        $menu = $this->botMenuRepository->findOrFail($menuId);

        $this->revokeBotMenuFromMembers($menu->getKey());

        $this->removeBotMenuFromChannels($menu->getKey());

        return $this->botMenuRepository->delete($menuId);
    }

    /**
     * 套用選單至成員
     *
     * @param  mixed $menuId
     * @return mixed
     */
    public function applyBotMenuToMembers(string $menuId)
    {
        $menu = $this->botMenuRepository->findOrFail($menuId);

        if ($menu->is_default === true) return $menu;

        $parentMenu = match ($menu->type) {
            BotMenuTypeEnum::群組選單 => $menu,
            default => $menu->parent,
        };

        if (count($parentMenu->members) === 0) return $menu;

        $baseMenu = match ($menu->type) {
            BotMenuTypeEnum::群組選單 => $this->botMenuRepository->findBaseMenuForPlatform($parentMenu->platform, $parentMenu->getKey(), BotMenuStatusEnum::運行中),
            default => $menu,
        };

        foreach ($parentMenu->members as $member) {
            try {
                $mebmerChannel = $baseMenu->channels->where('id', $member->channel_id)->first();

                if (!$platformId = $mebmerChannel->pivot->platform_id) continue;

                switch ($mebmerChannel->platform) {
                    case ChannelPlatformEnum::Line官方帳號:
                        $manager = LineBotManager::config($mebmerChannel->channel_secret, $mebmerChannel->channel_access_token)->setThrow(false);

                        $manager->linkRichMenu($member->platform_user_id, $platformId);
                        $member->setMeta(BotMemberMetaKeyEnum::PageRunMenuId(), $platformId);
                        break;
                    default:
                        break;
                }

                $menu->channels()->syncWithoutDetaching([$mebmerChannel->getKey() => [
                    'status' => BotMenuStatusEnum::運行中,
                    'status_message' => null,
                ]]);
            } catch (\Exception $e) {
            }
        }

        $menu->fill(['status' => BotMenuStatusEnum::運行中])->save();

        return $menu;
    }

    /**
     * 撤銷選單至成員
     *
     * @param  mixed $menuId
     * @return mixed
     */
    public function revokeBotMenuFromMembers(string $menuId)
    {
        $menu = $this->botMenuRepository->findOrFail($menuId);

        if ($menu->is_default === true) return $menu;

        if ($menu->type !== BotMenuTypeEnum::群組選單) $menu = $menu->parent;

        if (count($menu->members) === 0) return $menu;

        foreach ($menu->members as $member) {
            try {
                $mebmerChannel = $member->channel;

                switch ($mebmerChannel->platform) {
                    case ChannelPlatformEnum::Line官方帳號:
                        $manager = LineBotManager::config($mebmerChannel->channel_secret, $mebmerChannel->channel_access_token)->setThrow(false);

                        $manager->unlinkRichMenu($member->platform_user_id);
                        break;
                    default:
                        break;
                }

                $menu->channels()->syncWithoutDetaching([$mebmerChannel->getKey() => [
                    'status' => BotMenuStatusEnum::暫停,
                    'status_message' => null,
                ]]);
            } catch (\Exception $e) {
            }
        }

        return $menu;
    }

    /**
     * 移除選單至渠道
     *
     * @param  mixed $menuId
     * @return mixed
     */
    public function removeBotMenuFromChannels(string $menuId)
    {
        $menu = $this->botMenuRepository->findOrFail($menuId);

        // 移除選單
        foreach ($menu->channels as $channel) {
            try {
                switch ($channel->platform) {
                    case ChannelPlatformEnum::Line官方帳號:
                        if (!$channel->pivot->platform_id) continue 2;

                        $manager = LineBotManager::config($channel->channel_secret, $channel->channel_access_token)->setThrow(false);

                        $response = $manager->deleteRichMenu($channel->pivot->platform_id);

                        if (isset($response) && !$response->ok()) throw new \Exception('刪除圖文選單失敗: ' . $response->json('message'));

                        break;
                    case ChannelPlatformEnum::Telegram:
                        $manager = TelegramBotManager::create($channel->access_token)->setThrow(false);

                        $response = $manager->deleteMyCommands();

                        if (isset($response) && !$response->ok()) throw new \Exception('刪除指令失敗: ' . $response->json('description'));

                        break;
                    default:
                        throw new \Exception('不支援的平台');
                }

                $menu->channels()->detach($channel->getKey());
            } catch (\Exception $e) {
                $menu->channels()->syncWithoutDetaching([$channel->getKey() => [
                    'status' => BotMenuStatusEnum::異常,
                    'status_message' => $e->getMessage(),
                ]]);

                throw $e;
            }
        }

        $menu->fill(['status' => BotMenuStatusEnum::暫停])->save();

        return $menu;
    }
}
