<?php

namespace App\Notifications;

use App\Enums\MetaDateKeyEnum;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use NotificationChannels\Fcm\FcmChannel;
use NotificationChannels\Fcm\FcmMessage;
use Support\Core\Channels\LineNotifyChannel;

class MessageReminderNotification extends Notification
{
    use Queueable;

    /**
     * Create a new notification instance.
     */
    public function __construct(protected string $senderName, protected string $channelName, protected string $message, protected ?string $redirectUrl)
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
        $channels = [];

        if (isset($notifiable[MetaDateKeyEnum::LINE通知()])) $channels[] = LineNotifyChannel::class;

        if (isset($notifiable[MetaDateKeyEnum::FCM通知()])) $channels[] = FcmChannel::class;

        return $channels;
    }

    public function toLineNotify(object $notifiable): array
    {
        return [
            'token'     => $notifiable[MetaDateKeyEnum::LINE通知()],
            'payload'   => [
                'message' => $this->senderName . '在 [' . $this->channelName . '] 傳送: ' . $this->message,
            ],
        ];
    }

    public function toFcm($notifiable): FcmMessage
    {
        return FcmMessage::create(
            notification: new \NotificationChannels\Fcm\Resources\Notification(
                title: $this->senderName . ' [' . $this->channelName . ']',
                body: $this->message,
            ),
            data: ['redirect_url' => $this->redirectUrl],
        );
    }

    public function toArray(object $notifiable): array
    {
        return [
            'message' => $this->senderName . '在 [' . $this->channelName . '] 傳送: ' . $this->message,
        ];
    }
}
