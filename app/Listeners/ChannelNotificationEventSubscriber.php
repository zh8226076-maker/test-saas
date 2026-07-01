<?php

namespace App\Listeners;

use App\Enums\ChatMessage\ChatMessageStatusEnum;
use Illuminate\Notifications\Events\NotificationFailed;
use Illuminate\Notifications\Events\NotificationSending;
use Illuminate\Notifications\Events\NotificationSent;

class ChannelNotificationEventSubscriber
{
    /**
     * Create the event listener.
     */
    public function __construct()
    {
        //
    }

    public function handleNotificationSending(NotificationSending $event): void
    {
        $notification = $event->notification;

        if ($notification instanceof \App\Notifications\ChatMessagePlatformNotification) {
            $notification->getChatMessage()->update([
                'status_message' => null,
            ]);
        }
    }

    public function handleNotificationSent(NotificationSent $event): void
    {
        $notification = $event->notification;

        if ($notification instanceof \App\Notifications\ChatMessagePlatformNotification) {
            $notification->getChatMessage()->update([
                'status' => ChatMessageStatusEnum::發送,
            ]);
        }
    }

    public function handleNotificationFailed(NotificationFailed $event): void
    {
        $notification = $event->notification;

        if ($notification instanceof \App\Notifications\ChatMessagePlatformNotification) {
            $notification->getChatMessage()->update([
                'status' => ChatMessageStatusEnum::失敗,
                'status_message' => collect($event->data)->get('error'),
            ]);
        }
    }

    public function subscribe(): array
    {
        return [
            NotificationSending::class => 'handleNotificationSending',
            NotificationSent::class => 'handleNotificationSent',
            NotificationFailed::class => 'handleNotificationFailed',
        ];
    }
}
