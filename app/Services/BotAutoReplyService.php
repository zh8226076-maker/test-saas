<?php

namespace App\Services;

use App\Enums\BotAutoReply\BotAutoReplyConditionEnum;
use App\Enums\BotAutoReply\BotAutoReplyStatusEnum;
use App\Repositories\BotAutoReplyRepository;
use App\Services\Service;
use Illuminate\Database\Eloquent\Model;

class BotAutoReplyService extends Service
{
    public function __construct(protected BotAutoReplyRepository $botAutoReplyRepository)
    {
    }

    public function findMatchingAutoReply(string $eventText): ?Model
    {
        $autoReplies = $this->botAutoReplyRepository
            ->where('status', BotAutoReplyStatusEnum::啟用)
            ->oldest()
            ->get();

        foreach ($autoReplies as $autoReply) {
            $reply = match (BotAutoReplyConditionEnum::tryFrom($autoReply->condition)) {
                BotAutoReplyConditionEnum::完全相符 => in_array($eventText, $autoReply->keywords) ? $autoReply : null,
                BotAutoReplyConditionEnum::含任一關鍵字 => str($eventText)->contains($autoReply->keywords) ? $autoReply : null,
                BotAutoReplyConditionEnum::含所有關鍵字 => str($eventText)->containsAll($autoReply->keywords) ? $autoReply : null,
                default => null,
            };

            if (isset($reply)) return $reply;
        }

        return null;
    }

    public function findFriendWelcomeReply(): ?Model
    {
        return $this->botAutoReplyRepository
            ->where('condition', BotAutoReplyConditionEnum::好友歡迎詞)
            ->where('status', BotAutoReplyStatusEnum::啟用)
            ->first();
    }
}
