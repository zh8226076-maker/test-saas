<?php

namespace App\Services;

use App\Enums\BotMember\BotMemberMetaKeyEnum;
use App\Enums\BotMember\BotMemberStatusEnum;
use App\Enums\ChannelPlatformEnum;
use App\Repositories\BotChannelRepository;
use App\Repositories\BotMemberRepository;
use App\Services\Service;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Http;
use Support\Core\FacebookBotManager;
use Support\Core\LineBotManager;

class BotMemberService extends Service
{
    public function __construct(protected BotMemberRepository $botMemberRepository, protected BotChannelRepository $botChannelRepository)
    {
    }

    /**
     * 將會員加入同步佇列
     * 如果記錄已存在則不動作，不存在則建立
     *
     * @param string $channelId 頻道 ID
     * @param string $followerId 追蹤者 ID
     * @return Model|null
     */
    public function queueMemberSync(string $channelId, string $followerId)
    {
        try {
            /** @var Model 讀取會員資料，不存在將自動建立 */
            $member = $this->botMemberRepository->firstOrCreate([
                'channel_id'        => $channelId,
                'platform_user_id'  => $followerId,
            ], [
                'name'              => '同步中...',
                'status'            => BotMemberStatusEnum::同步中,
            ]);

            return $member;
        } catch (\Exception $e) {
            info('queueMemberSync error', [
                '錯誤訊息：' => $e->getMessage(),
                '錯誤代碼：' => $e->getCode(),
                '檔案路徑：' => $e->getFile(),
                '錯誤行數：' => $e->getLine(),
                'channel_id' => $channelId,
                'follower_id' => $followerId,
            ]);

            return null;
        }
    }

    public function updateUserInfo(string $memberId)
    {
        try {
            /** @var Model 讀取會員資料，不存在將自動建立 */
            if (!$member = $this->botMemberRepository->find($memberId)) {
                throw new \Exception('找不到會員');
            }

            if (!($channel = $member->channel) && $channel->platform === ChannelPlatformEnum::Line官方帳號) {
                throw new \Exception('找不到頻道或頻道不是 Line 官方帳號');
            }

            $response = LineBotManager::config($channel->channel_secret, $channel->channel_access_token)->getProfile($member->platform_user_id);

            // 解析資料
            $member->fill([
                'name'          => $response->json('displayName'),
                'picture_url'   => $response->json('pictureUrl'),
            ]);

            $response = LineBotManager::config($channel->channel_secret, $channel->channel_access_token)->getRichMenuId($member->platform_user_id);

            // 設定圖文選單 ID
            $member->setMeta(BotMemberMetaKeyEnum::PageRunMenuId(), $response->json('richMenuId'));

            $member->setAttribute('status', BotMemberStatusEnum::追蹤);

            $member->touch();

            return $member;
        } catch (\Exception $e) {
            info('updateUserInfo error', [
                '錯誤訊息：' => $e->getMessage(),
                '錯誤代碼：' => $e->getCode(),
                '檔案路徑：' => $e->getFile(),
                '錯誤行數：' => $e->getLine(),
            ]);

            return null;
        }
    }

    /**
     * 獲取用戶資料
     */
    public function getUserInfo(string $channelId, string $userId, bool $touch = false): ?Model
    {
        if (!$channel = $this->botChannelRepository->find($channelId)) throw new \Exception('找不到平台頻道');

        try {
            /** @var Model 讀取會員資料，不存在將自動建立 */
            $member = $this->botMemberRepository->firstOrNew([
                'channel_id'        => $channel->getKey(),
                'platform_user_id'  => $userId,
            ]);

            // 新建立的會員
            if (!$member->exists || $touch) {
                // Call API 取得用戶資料
                $response = match ($channel->platform) {
                    ChannelPlatformEnum::Line官方帳號 => LineBotManager::config($channel->channel_secret, $channel->channel_access_token)->getProfile($userId),
                    ChannelPlatformEnum::Facebook => FacebookBotManager::configure($channel->page_access_token ?? 'null')->setThrow(false)->getUserProfile($userId, 'name,profile_pic'),
                    ChannelPlatformEnum::Instagram => FacebookBotManager::configure($channel->page_access_token ?? 'null')->setThrow(false)->getUserProfile($userId, 'name,profile_pic'),
                    ChannelPlatformEnum::Telegram => Http::baseUrl('https://api.telegram.org/bot' . $channel['access_token'])->get('/getChat', ['chat_id' => $userId]),
                    default => throw new \Exception('未支援的平台'),
                };

                // 解析資料
                $member->fill(match ($channel->platform) {
                    ChannelPlatformEnum::Line官方帳號 => [
                        'name'          => $response->json('displayName'),
                        'picture_url'   => $response->json('pictureUrl'),
                    ],
                    ChannelPlatformEnum::Facebook => [
                        'name'          => $response->json('name', $userId),
                        'picture_url'   => $response->json('profile_pic'),
                    ],
                    ChannelPlatformEnum::Instagram => [
                        'name'          => $response->json('name', $userId),
                        'picture_url'   => $response->json('profile_pic'),
                    ],
                    ChannelPlatformEnum::Telegram => [
                        'name'          => $response->json('result.last_name') . $response->json('result.first_name'),
                        'picture_url'   => null,
                    ],
                });

                $member->setAttribute('status', BotMemberStatusEnum::追蹤);

                $member->touch();
            }

            return $member;
        } catch (\Exception $e) {
            info('getUserInfoV2 error', [
                '錯誤訊息：' => $e->getMessage(),
                '錯誤代碼：' => $e->getCode(),
                '檔案路徑：' => $e->getFile(),
                '錯誤行數：' => $e->getLine(),
            ]);

            return null;
        }
    }

    /**
     * 獲取群組資料
     */
    public function getGroupInfo(string $channelId, string $groupId, bool $touch = false): ?Model
    {
        if (!$channel = $this->botChannelRepository->find($channelId)) throw new \Exception('找不到平台頻道');

        try {
            /** @var Model 讀取會員資料，不存在將自動建立 */
            $member = $this->botMemberRepository->firstOrNew([
                'channel_id'        => $channel->getKey(),
                'platform_user_id'  => $groupId,
            ]);

            // 新建立的會員
            if (!$member->exists || $touch) {
                // Call API 取得群組資料
                $response = match ($channel->platform) {
                    ChannelPlatformEnum::Line官方帳號 => LineBotManager::config($channel->channel_secret, $channel->channel_access_token)->getGroupSummary($groupId),
                    default => throw new \Exception('未支援的平台'),
                };

                // 解析資料
                $member->fill(match ($channel->platform) {
                    ChannelPlatformEnum::Line官方帳號 => [
                        'name'          => $response->json('groupName'),
                        'picture_url'   => $response->json('pictureUrl'),
                    ],
                });

                $member->setAttribute('status', BotMemberStatusEnum::追蹤);

                $member->save(['touch' => true]);
            }

            return $member;
        } catch (\Exception $e) {
            info('getGroupInfo error', [
                '錯誤訊息：' => $e->getMessage(),
                '錯誤代碼：' => $e->getCode(),
                '檔案路徑：' => $e->getFile(),
                '錯誤行數：' => $e->getLine(),
            ]);

            return null;
        }
    }

    public function getUserInfoForGroup(string $channelId, string $groupId, string $userId, bool $touch = false): ?Model
    {
        if (!$channel = $this->botChannelRepository->find($channelId)) throw new \Exception('找不到平台頻道');

        /** @var Model 讀取會員資料，不存在將自動建立 */
        $member = $this->botMemberRepository->firstOrNew([
            'channel_id'        => $channel->getKey(),
            'platform_user_id'  => $userId,
        ]);

        if (!$member->exists) {
            // 回傳的資料
            $response = match ($channel->platform) {
                ChannelPlatformEnum::Line官方帳號 => LineBotManager::config($channel->channel_secret, $channel->channel_access_token)->setThrow(false)->getProfile($userId),
                default => throw new \Exception('未支援的平台'),
            };

            $member->setAttribute('status', $response->ok() ? BotMemberStatusEnum::追蹤 : BotMemberStatusEnum::非好友);
        }

        // 新建立的會員
        if (!$member->exists || $touch) {
            try {
                // 回傳的資料
                $response = match ($channel->platform) {
                    ChannelPlatformEnum::Line官方帳號 => LineBotManager::config($channel->channel_secret, $channel->channel_access_token)->getGroupMemberProfile($groupId, $userId),
                    default => throw new \Exception('未支援的平台'),
                };

                // 解析資料
                $attributes = match ($channel->platform) {
                    ChannelPlatformEnum::Line官方帳號 => [
                        'name'          => $response->json('displayName'),
                        'picture_url'   => $response->json('pictureUrl'),
                    ],
                };

                $member->fill($attributes);

                $member->save(['touch' => true]);
            } catch (\Exception $e) {
                info('getUserInfoForGroup error', [
                    '錯誤訊息：' => $e->getMessage(),
                    '錯誤代碼：' => $e->getCode(),
                    '檔案路徑：' => $e->getFile(),
                    '錯誤行數：' => $e->getLine(),
                ]);
                return null;
            }
        }

        return $member;
    }
}
