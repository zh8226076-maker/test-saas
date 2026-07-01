<?php

namespace Support\Core\Channels;

use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Http\Client\RequestException;
use Illuminate\Notifications\Events\NotificationFailed;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Http;

class FacebookBotChannel
{
    protected $graphApiVersion = '21.0';

    public function __construct(protected Dispatcher $events)
    {
        //
    }

    /**
     * Send the given notification.
     */
    public function send(object $notifiable, Notification $notification): ?array
    {
        try {
            // @phpstan-ignore-next-line
            $message = $notification->toFacebook($notifiable);

            // https://developers.facebook.com/docs/messenger-platform/instagram/features/send-message
            $response = Http::baseUrl('https://graph.facebook.com/v' . $this->graphApiVersion)
                ->withQueryParameters(['access_token' => $message['token']])
                ->post('/me/messages', $message['payload']);

            if (!$response->ok()) throw new RequestException($response);

            return $response instanceof \Illuminate\Http\Client\Response ? json_decode($response->body(), true, 512, JSON_THROW_ON_ERROR) : $response;
        } catch (\Throwable $e) {
            $this->events->dispatch(new NotificationFailed($notifiable, $notification, self::class, array_merge($message, ['error' => $e->getMessage()])));

            throw new \Exception($e->getMessage());
        }
    }
}
