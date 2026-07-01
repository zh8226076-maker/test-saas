<?php

namespace App\Listeners\BotMember;

use App\Enums\BotMember\BotMemberMetaKeyEnum;
use App\Events\BotMember\BotMemberMetaed;
use App\Notifications\MessageReminderNotification;
use App\Repositories\TeamUserRepository;
use Illuminate\Support\Facades\Log;

class SendMessageNotification
{
    /**
     * Create the event listener.
     */
    public function __construct(protected TeamUserRepository $teamUserRepository)
    {
        //
    }

    /**
     * Handle the event.
     */
    public function handle(BotMemberMetaed $event): void
    {
        try {
            if ($event->metaKey !== BotMemberMetaKeyEnum::AttributionUserId->value) return;

            if (!$user = $event->botMember->attributionUser) return;

            $user->notify(new MessageReminderNotification(
                senderName: $event->botMember->display_name ?? $event->botMember->name,
                channelName: $event->botMember->channel->name,
                message: '已被分配至您的客服',
                redirectUrl: route('store.livechat.show', ['id' => $event->botMember->getKey()]),
            ));
        } catch (\Exception $e) {
            Log::error('[BotMember][SendMessageNotification] failed', [
                'message' => $e->getMessage(),
                'trace' => $e->getTrace(),
            ]);
        }
    }
}
