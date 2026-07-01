<?php

namespace App\Services;

use App\Enums\ActionTypeEnum;
use App\Enums\ChannelPlatformEnum;
use App\Enums\ChatMessage\ChatMessageContentTypeEnum;
use App\Enums\ChatMessage\ChatMessageSourceTypeEnum;
use App\Enums\ChatMessage\ChatMessageStatusEnum;
use App\Enums\EventMessage\EventMessageTypeEnum;
use App\Repositories\ChatMessageRepository;
use App\Services\Service;
use Illuminate\Database\Eloquent\Model;

class EventMessageService extends Service
{
    public function __construct(protected ChatMessageRepository $chatMessageRepository)
    {
    }

    /**
     * 儲存事件訊息
     */
    public function saveEventMessage(Model $recipient, Model $sender, Model $eventMessage, array $params = []): ?Model
    {
        try {
            $data = $eventMessage->value;

            $contentType = match ($eventMessage->type) {
                EventMessageTypeEnum::文字訊息  => ChatMessageContentTypeEnum::文字,
                EventMessageTypeEnum::圖像訊息  => ChatMessageContentTypeEnum::圖片,
                EventMessageTypeEnum::影片訊息  => ChatMessageContentTypeEnum::影片,
                default                        => ChatMessageContentTypeEnum::未知, // 尚未支援
            };

            $message = match ($eventMessage->type) {
                EventMessageTypeEnum::文字訊息 => [
                    'type'      => 'text',
                    'text'      => $this->renderTemplate($data['text'], $params),
                    'actions'   => $data['actions'] ?? [],
                ],
                EventMessageTypeEnum::圖像訊息 => [
                    'type'      => 'image',
                    'url'       => $data,
                ],
                EventMessageTypeEnum::影片訊息 => [
                    'type'      => 'video',
                    'url'       => $data,
                ],
                default => null,
            };

            $record = $this->chatMessageRepository->create([
                'source_type'       => ChatMessageSourceTypeEnum::主要對話,
                'content_type'      => $contentType,
                'recipient_type'    => $recipient->getMorphClass(),
                'recipient_id'      => $recipient->getKey(),
                'sender_type'       => $sender->getMorphClass(),
                'sender_id'         => $sender->getKey(),
                'payload'           => $message,
                'raw_payload'       => $eventMessage,
                'status'            => ChatMessageStatusEnum::發送,
            ]);

            return $record;
        } catch (\Throwable $e) {
            return null;
        }
    }

    public function saveEventMessageToArray(Model $recipient, Model $sender, Model $eventMessage, array $params = []): ?array
    {
        if (!$this->saveEventMessage($recipient, $sender, $eventMessage, $params)) return null;

        if (!$recipient instanceof \App\Models\BotMember) return null;

        if (!($channel = $recipient->channel) instanceof \App\Models\BotChannel) return null;

        return match ($channel->platform) {
            ChannelPlatformEnum::Line官方帳號 => $this->buildLineMessageToArray($eventMessage, $recipient, $channel, $params),
            default => null,
        };
    }

    protected function buildLineMessageToArray(Model $eventMessage, Model $member, \App\Models\BotChannel $channel, array $params = []): ?array
    {
        $actionToArray = fn ($action) => match (ActionTypeEnum::tryFrom($action['type'])) {
            ActionTypeEnum::訊息發送 => ['type' => 'message', 'label' => $action['label'], 'text' => $action['text']],
            ActionTypeEnum::開啟連結 => ['type' => 'uri', 'label' => $action['label'], 'uri' => $action['uri']],
        };

        $carouseToArray = fn ($data) => array_filter([
            'size' => 'kilo',
            'type' => 'bubble',
            'hero' => empty($data['image_url']) ? null : [
                'type' => 'image',
                'url' => $data['image_url'],
                'size' => 'full',
                'aspectRatio' => '20:13',
                'aspectMode' => 'cover',
            ],
            'body' => [
                'type' => 'box',
                'layout' => 'vertical',
                'contents' => array_values(array_filter([
                    empty($data['title']) ? null : [
                        'type' => 'text',
                        'text' => $data['title'],
                        'weight' => 'bold',
                    ],
                    empty($data['text']) ? null : [
                        'type' => 'text',
                        'text' => $data['text'],
                        'color' => '#aaaaaa',
                    ],
                ])),
            ],
            'footer' => empty($data['actions']) ? null : [
                'type' => 'box',
                'layout' => 'vertical',
                'contents' => array_map(fn ($action) => [
                    'type' => 'button',
                    'height' => 'sm',
                    'action' => $actionToArray($action),
                ], $data['actions']),
            ],
            'styles' => ['footer' => ['separator' => true]],
        ]);

        $data = $eventMessage->value;

        $message = match ($eventMessage->type) {
            EventMessageTypeEnum::文字訊息 => empty($data['actions']) ? [
                'type' => 'text',
                'text' => $this->renderTemplate($data['text'], $params),
            ] : [
                'type' => 'template',
                'altText' => '您有一則文字訊息',
                'template' => [
                    'type' => 'buttons',
                    'text' => $this->renderTemplate($data['text'], $params),
                    'actions' => array_map(fn ($action) => $actionToArray($action), $data['actions']),
                ],
            ],
            EventMessageTypeEnum::圖像訊息 => [
                'type' => 'image',
                'originalContentUrl' => $data,
                'previewImageUrl' => $data,
            ],
            EventMessageTypeEnum::影片訊息 => [
                'type' => 'video',
                'originalContentUrl' => $data,
                'previewImageUrl' => $data,
            ],
            EventMessageTypeEnum::影像地圖 => [
                'type' => 'imagemap',
                'baseUrl' => $data['baseUrl'],
                'altText' => '你有一則影像地圖',
                'baseSize' => ['height' => 1040, 'width' => 1040],
                'actions' => $data['actions'],
            ],
            // EventMessageTypeEnum::橫向卷軸 => [
            //     'type' => 'template',
            //     'altText' => '你有一則訊息',
            //     'template' => [
            //         'type' => 'carousel',
            //         'columns' => array_map(fn ($column) => [
            //             'thumbnailImageUrl' => $column['image_url'] ?? null,
            //             'title' => $column['title'],
            //             'text' => $column['text'],
            //             'actions' => array_map(fn ($action) => $actionToArray($action), $column['actions']),
            //         ], $data),
            //     ],
            // ],
            EventMessageTypeEnum::橫向卷軸 => [
                'type' => 'flex',
                'altText' => '你有一則訊息',
                'contents' => [
                    'type' => 'carousel',
                    'contents' => array_map(fn ($data) => $carouseToArray($data), $data),
                ],
            ],
            EventMessageTypeEnum::模組訊息 => $data,
            default => null,
        };

        return $message;
    }

    protected function renderTemplate(string $content, array $params = []): string
    {
        return preg_replace_callback('/{{\s*(.*?)\s*}}/', function ($matches) use ($params) {
            $key = $matches[1];

            return $params[$key] ?? '';
        }, $content);
    }
}
