<?php

namespace App\Repositories;

use App\Enums\ChatMessage\ChatMessageSourceTypeEnum;
use App\Repositories\Repository;
use Illuminate\Database\Eloquent\Model;

class ChatMessageRepository extends Repository
{
    /**
     * Specify Model class name
     *
     * @return string
     */
    public function model(): string
    {
        return \App\Models\ChatMessage::class;
    }

    /**
     * 取得訊息列表
     *
     * @param  mixed $recipient
     * @param  mixed $sourceType
     * @param  mixed $perPage
     * @return \Illuminate\Pagination\CursorPaginator
     */
    public function cursorPaginateMessages(Model $recipient, ChatMessageSourceTypeEnum $sourceType = null, int $perPage = 20)
    {
        return $this->model->query()
            ->with('sender')
            ->when(isset($sourceType), fn ($query) => $query->where('source_type', $sourceType))
            ->where('recipient_type', $recipient->getMorphClass())
            ->where('recipient_id', $recipient->getKey())
            ->orderBy('created_at', 'desc')
            ->orderBy('id', 'desc')
            ->cursorPaginate($perPage);
    }

    /**
     * 標記訊息為已讀
     *
     * @param  mixed $recipient
     * @param  mixed $sender
     * @param  mixed $sourceType
     * @return int
     */
    public function markAsRead(Model $recipient, Model $sender, ChatMessageSourceTypeEnum $sourceType = null): int
    {
        return $this->model->query()
            ->when(isset($sourceType), fn ($query) => $query->where('source_type', $sourceType))
            ->where('recipient_type', $recipient->getMorphClass())
            ->where('recipient_id', $recipient->getKey())
            ->where('sender_type', $sender->getMorphClass())
            ->where('sender_id', $sender->getKey())
            ->update(['read_at' => now()]);
    }
}
