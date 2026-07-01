<?php

namespace App\Console\Commands;

use App\Enums\ChannelPlatformEnum;
use App\Enums\ChatMessage\ChatMessageContentTypeEnum;
use App\Models\ChatMessage;
use Illuminate\Console\Command;
use Support\Core\LineBotManager;

class UpdateChatMessageContentTypeHandler extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'chat-messages:update-content-type';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = '聊天訊息內容類型更新';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        //
        $this->info('開始更新聊天訊息內容類型');

        ChatMessage::query()
            ->where('content_type', ChatMessageContentTypeEnum::未知)
            ->with('customer.channel')
            ->whereHas('customer.channel', fn($query) => $query->where('platform', ChannelPlatformEnum::Line官方帳號))
            ->chunk(100, function ($chatMessages) {
                foreach ($chatMessages as $chatMessage) {
                    try {
                        $chatMessage->timestamps = false;

                        if (isset($chatMessage['data']['type']) && $chatMessage['data']['type'] === 'follow') {
                            $chatMessage->fill(['content_type' => ChatMessageContentTypeEnum::追隨])->saveQuietly();
                        } else if (isset($chatMessage['data']['type']) && $chatMessage['data']['type'] === 'unfollow') {
                            $chatMessage->fill(['content_type' => ChatMessageContentTypeEnum::封鎖])->saveQuietly();
                        } else if (isset($chatMessage['data']['message']['type']) && isset($chatMessage['data']['message']['id']) && $chatMessage['data']['message']['type'] === 'image') {
                            $manager = LineBotManager::config($chatMessage['customer']['channel']['channel_secret'], $chatMessage['customer']['channel']['channel_access_token']);

                            $chatMessage
                                ->fill([
                                    'content_type' => ChatMessageContentTypeEnum::圖片,
                                    'data' => [
                                        'payload' => $manager->downloadMediaUrl($chatMessage['data']['message']['id'], sprintf('%s/message/media/%s/%s', $chatMessage['customer']['channel']['id'], $chatMessage['customer']['id']))
                                    ],
                                ])
                                ->saveQuietly();
                        } else if (isset($chatMessage['data']['message']['type']) && isset($chatMessage['data']['message']['id']) && $chatMessage['data']['message']['type'] === 'file') {
                            $manager = LineBotManager::config($chatMessage['customer']['channel']['channel_secret'], $chatMessage['customer']['channel']['channel_access_token']);

                            $chatMessage
                                ->fill([
                                    'content_type' => ChatMessageContentTypeEnum::檔案,
                                    'data' => [
                                        'filename' => $chatMessage['data']['message']['fileName'],
                                        'payload' => $manager->downloadMediaUrl($chatMessage['data']['message']['id'], sprintf('%s/message/media/%s/%s', $chatMessage['customer']['channel']['id'], $chatMessage['customer']['id']))
                                    ],
                                ])
                                ->saveQuietly();
                        } else if (isset($chatMessage['data']['message']['type']) && isset($chatMessage['data']['message']['id']) && $chatMessage['data']['message']['type'] === 'video') {
                            $manager = LineBotManager::config($chatMessage['customer']['channel']['channel_secret'], $chatMessage['customer']['channel']['channel_access_token']);

                            $chatMessage
                                ->fill([
                                    'content_type' => ChatMessageContentTypeEnum::影片,
                                    'data' => [
                                        'payload' => $manager->downloadMediaUrl($chatMessage['data']['message']['id'], sprintf('%s/message/media/%s/%s', $chatMessage['customer']['channel']['id'], $chatMessage['customer']['id']))
                                    ],
                                ])
                                ->saveQuietly();
                        } else {
                            continue;
                        }

                        $chatMessage->timestamps = true;

                        $this->info('更新聊天訊息內容類型：' . ($chatMessage->content_type?->value ?? $chatMessage->content_type));
                    } catch (\Throwable $e) {
                        $this->error('更新聊天訊息內容類型失敗：' . $e->getMessage());
                    }
                }
            });
    }
}
