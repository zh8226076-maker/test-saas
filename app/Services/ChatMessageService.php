<?php

namespace App\Services;

use App\Enums\ActionTypeEnum;
use App\Enums\ChannelPlatformEnum;
use App\Enums\ChatMessage\ChatMessageContentTypeEnum;
use App\Enums\ChatMessage\ChatMessageSourceTypeEnum;
use App\Enums\ChatMessage\ChatMessageStatusEnum;
use App\Enums\EventMessage\EventMessageTypeEnum;
use App\Repositories\BotChannelRepository;
use App\Repositories\BotMemberRepository;
use App\Repositories\ChatMessageRepository;
use App\Services\Service;
use Illuminate\Database\Eloquent\Model;
use Support\Core\LineBotManager;

class ChatMessageService extends Service
{
    /** @var \App\Models\BotChannel 當前處理的頻道 */
    protected $channel;

    /** @var \App\Models\BotMember 當前處理的接收者 */
    protected $member;

    public function __construct(protected ChatMessageRepository $chatMessageRepository, protected BotMemberRepository $botMemberRepository, protected BotChannelRepository $botChannelRepository)
    {
    }

    public function setChannel(string|int|\App\Models\BotChannel $channel)
    {
        if (!$channel instanceof \App\Models\BotChannel) $channel = $this->botChannelRepository->find($channel);

        $this->channel = $channel;
    }

    public function setMember(string|int|\App\Models\BotMember $member)
    {
        if (!$member instanceof \App\Models\BotMember) $member = $this->botChannelRepository->find($member);

        $this->member = $member;
    }

    public function createRawMessage(Model $recipient, ?Model $sender, array $payload, ChatMessageSourceTypeEnum $sourceType = null, string $mid = null)
    {
        $contentType = match ($payload['type']) {
            'text'      => ChatMessageContentTypeEnum::文字,
            'image'     => ChatMessageContentTypeEnum::圖片,
            default     => ChatMessageContentTypeEnum::未知,
        };

        $record = $this->chatMessageRepository->create([
            'mid'               => $mid,
            'source_type'       => $sourceType,
            'content_type'      => $contentType,
            'recipient_type'    => $recipient->getMorphClass(),
            'recipient_id'      => $recipient->getKey(),
            'sender_type'       => $sender?->getMorphClass(),
            'sender_id'         => $sender?->getKey(),
            'payload'           => $payload,
            'raw_payload'       => $payload,
            'created_at'        => $timestamp ?? now(),
            'status'            => ChatMessageStatusEnum::發送,
        ]);

        return $record;
    }

    public function createTextMessage(Model $recipient, ?Model $sender, string $text, ChatMessageSourceTypeEnum $sourceType, string $mid = null)
    {
        $payload = ['type' => 'text', 'text' => $text];

        $record = $this->chatMessageRepository->create([
            'mid'               => $mid,
            'source_type'       => $sourceType,
            'content_type'      => ChatMessageContentTypeEnum::文字,
            'recipient_type'    => $recipient->getMorphClass(),
            'recipient_id'      => $recipient->getKey(),
            'sender_type'       => $sender?->getMorphClass(),
            'sender_id'         => $sender?->getKey(),
            'payload'           => $payload,
            'raw_payload'       => $payload,
            'created_at'        => now(),
            'status'            => ChatMessageStatusEnum::發送,
        ]);

        return $record;
    }

    /**
     * 儲存 Webhook 訊息
     */
    public function saveWebhookMessage(string $recipient, string $sender, array $payload): ?Model
    {
        try {
            if (!$recipient = $this->botMemberRepository->find($recipient)) return null;

            if (!$channel = $recipient->channel) return null;

            if (!$sender = $this->botMemberRepository->find($sender)) return null;

            [$contentType, $message] = match ($channel->platform) {
                ChannelPlatformEnum::Line官方帳號 => $this->parseLineMessageToArray($payload, $channel, $recipient),
                default => throw new \Exception('未知的訊息類型'),
            };

            if (!$contentType) return null;

            $record = $this->chatMessageRepository->create([
                'source_type'       => ChatMessageSourceTypeEnum::主要對話,
                'content_type'      => $contentType,
                'recipient_type'    => $recipient->getMorphClass(),
                'recipient_id'      => $recipient->getKey(),
                'sender_type'       => $sender->getMorphClass(),
                'sender_id'         => $sender->getKey(),
                'payload'           => $message,
                'raw_payload'       => $payload,
                'status'            => ChatMessageStatusEnum::發送,
            ]);

            return $record;
        } catch (\Throwable $e) {
            return null;
        }
    }

    protected function parseLineMessageToArray(array $event, \App\Models\BotChannel $channel, \App\Models\BotMember $member): ?array
    {
        if (!isset($event['type'])) return null;

        if ($event['type'] !== 'message') {
            $eventType = match ($event['type']) {
                'follow'    => ChatMessageContentTypeEnum::追隨,
                'unfollow'  => ChatMessageContentTypeEnum::封鎖,
                default     => null,
            };

            return [$eventType, null];
        }

        if (!isset($event['message']['type'])) return null;

        $manager = LineBotManager::configure($channel->channel_secret, $channel->channel_access_token);

        // 解析訊息
        $message = match ($event['message']['type']) {
            'text' => [
                'text' => $event['message']['text'],
            ],
            'image', 'video' => [
                'url' => $manager->downloadMediaUrl($event['message']['id'], sprintf('message/media/%s/%s', $channel->getKey(), $member->getKey())),
            ],
            'file' => [
                'filename' => $event['message']['fileName'],
                'url' => $manager->downloadMediaUrl($event['message']['id'], sprintf('message/media/%s/%s', $channel->getKey(), $member->getKey())),
            ],
            default => null,
        };

        // 解析類型
        $messageType = match ($event['message']['type']) {
            'text'      => ChatMessageContentTypeEnum::文字,
            'image'     => ChatMessageContentTypeEnum::圖片,
            'video'     => ChatMessageContentTypeEnum::影片,
            'audio'     => ChatMessageContentTypeEnum::未知, // 尚未支援
            'file'      => ChatMessageContentTypeEnum::檔案,
            'location'  => ChatMessageContentTypeEnum::未知, // 尚未支援
            'sticker'   => ChatMessageContentTypeEnum::未知, // 尚未支援
            default     => ChatMessageContentTypeEnum::未知, // 尚未支援
        };

        return [$messageType, $message];
    }
}
