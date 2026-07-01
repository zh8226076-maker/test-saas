<?php

namespace App\Notifications;

use App\Enums\ChannelPlatformEnum;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Support\Core\Channels\LineBotChannel;

class LineTextBroadcastNotification extends Notification
{
    use Queueable;

    /**
     * Create a new notification instance.
     */
    public function __construct(
        protected string $text,
        protected array $images = [],
        protected ?string $senderName = null,
        protected ?string $senderIconUrl = null
    ) {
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
            default => null,
        };
    }

    /**
     * Get the Line Bot representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toLineBot(object $notifiable): array
    {
        $messages = [];

        if ($this->images) {
            foreach ($this->images as $image) {
                $messages[] = [
                    'type' => 'image',
                    'originalContentUrl' => $image,
                    'previewImageUrl' => $image,
                ];
            }
        }

        $textMessage = [
            'type' => 'text',
            'text' => $this->text,
        ];

        // 如果有設定發送者資訊，則加入 sender
        if ($this->senderName || $this->senderIconUrl) {
            $textMessage['sender'] = array_filter([
                'name' => $this->senderName,
                'iconUrl' => $this->senderIconUrl,
            ]);
        }

        $messages[] = $textMessage;

        return [
            'token' => $notifiable->channel->channel_access_token,
            'payload' => [
                'to' => $notifiable->platform_user_id,
                'messages' => $messages,
            ],
        ];
    }
}
