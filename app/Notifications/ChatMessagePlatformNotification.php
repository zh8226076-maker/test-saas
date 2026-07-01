<?php

namespace App\Notifications;

use App\Enums\ChannelPlatformEnum;
use App\Enums\ChatMessage\ChatMessageContentTypeEnum;
use App\Models\ChatMessage;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Support\Core\Channels\FacebookBotChannel;
use Support\Core\Channels\LineBotChannel;
use Support\Core\Channels\TelegramBotChannel;

class ChatMessagePlatformNotification extends Notification
{
    use Queueable;

    /**
     * Create a new notification instance.
     */
    public function __construct(protected ChatMessage $chatMessage)
    {
        //
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable)
    {
        return match ($notifiable->channel?->platform) {
            ChannelPlatformEnum::Line官方帳號 => LineBotChannel::class,
            ChannelPlatformEnum::Facebook, ChannelPlatformEnum::Instagram => FacebookBotChannel::class,
            ChannelPlatformEnum::Telegram => TelegramBotChannel::class,
            default => null,
        };
    }

    public function toLineBot(object $notifiable): array
    {
        return [
            'token' => $notifiable->channel->channel_access_token,
            'payload' => [
                'to'        => $notifiable->platform_user_id,
                'messages'  => [
                    [
                        ...match ($this->chatMessage->content_type) {
                            ChatMessageContentTypeEnum::圖片 => [
                                'type'                  => 'image',
                                'originalContentUrl'    => $this->chatMessage['payload']['url'],
                                'previewImageUrl'       => $this->chatMessage['payload']['url'],
                            ],
                            default => [
                                'type'  => 'text',
                                'text'  => $this->chatMessage['payload']['text'] ?? '傳送了一個未知的訊息類型',
                            ],
                        },
                        'sender'        => [
                            'name'      => $this->chatMessage['sender']['display_name'] ?? $this->chatMessage['sender']['name'] ?? null,
                            'iconUrl'   => $this->chatMessage['sender']['picture_url'] ?? null,
                        ],
                    ],
                ],
            ],
        ];
    }

    public function toFacebook(object $notifiable): array
    {
        return [
            'token' => $notifiable->channel->page_access_token,
            'payload' => [
                'recipient' => ['id' => $notifiable->platform_user_id],
                'message'   => ['text' => $this->chatMessage['payload']['text']],
            ],
        ];
    }

    public function toTelegram(object $notifiable): array
    {
        return [
            'token' => $notifiable->channel->access_token,
            'payload' => [
                'chat_id'   => $notifiable->platform_user_id,
                'text'      => $this->chatMessage['payload']['text'],
            ],
        ];
    }

    /**
     * 獲得聊天訊息 Model
     *
     * @return ChatMessage
     */
    public function getChatMessage(): ChatMessage
    {
        return $this->chatMessage;
    }
}
