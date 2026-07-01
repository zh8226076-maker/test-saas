<?php

namespace App\Notifications;

use App\Enums\ChannelPlatformEnum;
use Illuminate\Bus\Queueable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Notification;
use Support\Core\Channels\LineBotChannel;

class MemberPushMessageNotification extends Notification
{
    use Queueable;

    /**
     * Create a new notification instance.
     */
    public function __construct(protected $eventMessages, protected Model $sender, protected array $params = [])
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
                // ChannelPlatformEnum::Facebook, ChannelPlatformEnum::Instagram => FacebookBotChannel::class,
                // ChannelPlatformEnum::Telegram => TelegramBotChannel::class,
            default => null,
        };
    }

    public function toLineBot(object $notifiable): array
    {
        $messageBuilder = new \LINE\LINEBot\MessageBuilder\MultiMessageBuilder();

        $this->eventMessages->each(function ($eventMessage) use ($messageBuilder, $notifiable) {
            // 轉換事件訊息為 LINE 訊息
            if (!$convert = app(\App\Services\EventMessageService::class)->saveEventMessageToArray($notifiable, $this->sender, $eventMessage, $this->params)) return;

            $messageBuilder->add(new \LINE\LINEBot\MessageBuilder\RawMessageBuilder($convert));
        });

        return [
            'token' => $notifiable->channel->channel_access_token,
            'payload' => [
                'to'        => $notifiable->platform_user_id,
                'messages'  => $messageBuilder->buildMessage(),
            ],
        ];
    }
}
