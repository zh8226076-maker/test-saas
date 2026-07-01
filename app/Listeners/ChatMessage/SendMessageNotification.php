<?php

namespace App\Listeners\ChatMessage;

use App\Enums\ChatMessage\ChatMessageContentTypeEnum;
use App\Enums\ChatMessage\ChatMessageStatusEnum;
use App\Enums\TeamUser\TeamUserMetaKeyEnum;
use App\Enums\TeamUser\TeamUserRoleEnum;
use App\Events\ChatMessage\ChatMessaged;
use App\Models\BotMember;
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
    public function handle(ChatMessaged $event): void
    {
        $chatMessage = $event->chatMessage;

        try {
            if ($chatMessage->status !== ChatMessageStatusEnum::發送) return;

            if (!$sender = $chatMessage->sender) return;

            if (!$sender instanceof BotMember) return;

            $users = $this->teamUserRepository
                ->whereExists(
                    fn($query) => $query
                        ->from('team_users_meta')
                        ->whereColumn('team_users_meta.team_user_id', 'team_users.id')
                        ->where('key', TeamUserMetaKeyEnum::角色)
                        ->where('value', TeamUserRoleEnum::管理者)
                )
                ->orWhere('team_users.id', $sender->attributionUser?->getKey())
                ->get();

            // 通知分配人員
            foreach ($users as $user) {
                $user->notify(new MessageReminderNotification(
                    senderName: $chatMessage->sender->display_name ?? $chatMessage->sender->name,
                    channelName: $chatMessage->sender->channel->name,
                    message: match ($chatMessage->content_type) {
                        ChatMessageContentTypeEnum::文字 => $chatMessage->payload['text'],
                        ChatMessageContentTypeEnum::檔案 => '傳送了檔案',
                        ChatMessageContentTypeEnum::圖片 => '傳送了照片',
                        ChatMessageContentTypeEnum::影片 => '傳送了影片',
                        default => '傳送了一則未知訊息',
                    },
                    redirectUrl: route('store.livechat.show', ['id' => $chatMessage->recipient_id, 'chatroom_id' => $chatMessage->chatroom_id]),
                ));
            }
        } catch (\Exception $e) {
            Log::error('[ChatMessage][SendMessageNotification] failed', [
                'chatMessageId' => $chatMessage->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
        }
    }
}
