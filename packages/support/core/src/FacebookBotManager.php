<?php

namespace Support\Core;

use Illuminate\Support\Facades\Http;

class FacebookBotManager extends AbstractManager
{
    /** @var \Illuminate\Http\Client\PendingRequest */
    protected $httpClient;

    public function __construct(protected string $accessToken)
    {
        // 參考文件：https://developers.facebook.com/docs/messenger-platform
        $this->httpClient = Http::baseUrl('https://graph.facebook.com');
    }

    public static function configure(string $accessToken)
    {
        return new self($accessToken);
    }

    public function parseEvents($request)
    {
        // https://developers.facebook.com/docs/messenger-platform/reference/webhook-events
        return $request->input('entry');
    }

    public function getUserProfile(string $id, string $fields = 'name')
    {
        // https://developers.facebook.com/docs/messenger-platform/identity/user-profile
        $response = $this->httpClient->get('/' . $id, [
            'fields' => $fields,
            'access_token' => $this->accessToken,
        ]);

        return $this->response($response);
    }
}
