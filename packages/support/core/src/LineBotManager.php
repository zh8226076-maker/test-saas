<?php

namespace Support\Core;

use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Request;
use Support\Core\Exceptions\HttpResponseException;
use Symfony\Component\Mime\MimeTypes;

/**
 * @method static \Illuminate\Http\Client\Response getBotInfo()
 * @method static \Illuminate\Http\Client\Response getProfile(string $userId)
 * @method static \Illuminate\Http\Client\Response getFollowerIds(string $start = null)
 * @method static \Illuminate\Http\Client\Response getAllFollowerIds()
 * @method static \Illuminate\Http\Client\Response getMessageContent(string $messageId)
 * @method static \Illuminate\Http\Client\Response replyMessage(string $replyToken, MessageBuilder $messageBuilder)
 * @method static \Illuminate\Http\Client\Response replyText(string $replyToken, string $text, $extraTexts = null)
 * @method static \Illuminate\Http\Client\Response pushMessage(string $to, MessageBuilder $messageBuilder)
 * @method static \Illuminate\Http\Client\Response getGroupMemberProfile(string $groupId, string $userId)
 * @method static \Illuminate\Http\Client\Response getGroupSummary(string $groupId)
 * @method static \Illuminate\Http\Client\Response deleteRichMenu(string $richMenuId)
 * @method static \Illuminate\Http\Client\Response setDefaultRichMenuId(string $richMenuId)
 * @method static \Illuminate\Http\Client\Response getDefaultRichMenuId()
 * @method static \Illuminate\Http\Client\Response cancelDefaultRichMenuId()
 * @method static \Illuminate\Http\Client\Response getRichMenuId(string $userId)
 * @method static \Illuminate\Http\Client\Response linkRichMenu(string $userId, string $richMenuId)
 * @method static \Illuminate\Http\Client\Response unlinkRichMenu(string $userId)
 * @method static \Illuminate\Http\Client\Response uploadRichMenuImage(string $richMenuId, string $imagePath, string $contentType)
 * @method static \Illuminate\Http\Client\Response getRichMenuList()
 * @method static \Illuminate\Http\Client\Response createRichMenuAlias(string $richMenuAliasId, string $richMenuId)
 * @method static \Illuminate\Http\Client\Response deleteRichMenuAlias(string $richMenuAliasId)
 * @method static \Illuminate\Http\Client\Response createChannelAccessToken(string $channelId)
 * @method static \Illuminate\Http\Client\Response revokeChannelAccessToken(string $channelAccessToken)
 * @method static \Illuminate\Http\Client\Response getWebhookEndpointInfo(t)
 * @method static \Illuminate\Http\Client\Response setWebhookEndpoint(string $endpoint)
 * @method static \Illuminate\Http\Client\Response testWebhookEndpoint()
 *
 * @see \LINE\LINEBot
 */
class LineBotManager extends AbstractManager
{
    /** @var string */
    protected $channelAccessToken;

    /** @var \LINE\LINEBot */
    protected $linebot;

    public function __construct($channelSecret, $channelAccessToken)
    {
        $httpClient = new \LINE\LINEBot\HTTPClient\CurlHTTPClient($channelAccessToken);

        $this->channelAccessToken = $channelAccessToken;

        $this->linebot = new \LINE\LINEBot($httpClient, ['channelSecret' => $channelSecret]);
    }

    public static function config(string $channelSecret, string $channelAccessToken)
    {
        return new self($channelSecret, $channelAccessToken);
    }

    public static function configure(string $channelSecret, string $channelAccessToken)
    {
        return new self($channelSecret, $channelAccessToken);
    }

    public function __call($method, $arguments)
    {
        $response = $this->linebot->$method(...$arguments);

        return $this->response($response);
    }

    public function parseEvents(Request $request)
    {
        if (!$signature = $request->headers->get(\LINE\LINEBot\Constant\HTTPHeader::LINE_SIGNATURE)) throw new \Exception('X-Line-Signature header is not found');

        // Check request with signature and parse request
        return $events = $this->linebot->parseEventRequest($request->getContent(), $signature);
    }

    public function validateReplyMessage(\LINE\LINEBot\MessageBuilder $messageBuilder)
    {
        $response = \Illuminate\Support\Facades\Http::withToken($this->channelAccessToken)
            ->post('https://api.line.me/v2/bot/message/validate/reply', [
                'messages' => $messageBuilder->buildMessage(),
            ]);

        return $this->response($response);
    }

    public function downloadMediaUrl(string $messageId, string $path): string
    {
        try {
            $response = $this->linebot->getMessageContent($messageId);

            $path .= '/' . $messageId;

            if (($extension = (new MimeTypes())->getExtensions($response->getHeader('content-type'))[0] ?? null)) {
                $path .= '.' . $extension;
            }

            if (!\Illuminate\Support\Facades\Storage::cloud()->put($path, $response->getRawBody(), ['visibility' => 'public'])) throw new \Exception('Failed to save file');
        } catch (\Exception $e) {
            return '';
        }

        return urldecode(\Illuminate\Support\Facades\Storage::cloud()->url($path));
    }

    public function pushText(string $to, string $text)
    {
        $ref = new \ReflectionClass('LINE\LINEBot\MessageBuilder\TextMessageBuilder');

        /** @var \LINE\LINEBot\MessageBuilder\TextMessageBuilder $textMessageBuilder */
        $textMessageBuilder = $ref->newInstanceArgs(array_merge([$text]));

        $response = $this->linebot->pushMessage($to, $textMessageBuilder);

        return $this->response($response);
    }

    public function createAndUploadRichMenu(\LINE\LINEBot\RichMenuBuilder $richMenuBuilder, $imageStream, string $contentType, string|int $meunId)
    {
        // Call API
        $createRichMenu = $this->response($this->linebot->createRichMenu($richMenuBuilder));

        // 上傳圖片
        try {
            $this->uploadRichMenuImage($createRichMenu['richMenuId'], $imageStream, $contentType);
        } catch (\Throwable $e) {
            $this->linebot->deleteRichMenu($createRichMenu['richMenuId']);

            throw $e;
        }

        // 創建選單別名
        try {
            $this->linebot->createRichMenuAlias($meunId, $createRichMenu['richMenuId']);
        } catch (\Throwable $e) {
            $this->linebot->deleteRichMenu($createRichMenu['richMenuId']);

            throw $e;
        }

        return $this->response($createRichMenu);
    }

    public function uploadRichMenuImage($richMenuId, $imageStream, $contentType)
    {
        $url = sprintf('https://api-data.line.me/v2/bot/richmenu/%s/content', urlencode($richMenuId));

        $response = \Illuminate\Support\Facades\Http::withHeaders([
            'Authorization' => 'Bearer ' . $this->channelAccessToken,
            'Content-Type' => $contentType,
        ])->withBody($imageStream, $contentType)->post($url);

        if (!$response->ok()) throw new RequestException($response);

        return $this->response($response);
    }

    public function createRichMenu(string $size, string $name, array $areas = [], bool $selected = true, string $chatBarText = '查看更多資訊')
    {
        /** @var \LINE\LINEBot\RichMenuBuilder */
        $areaBuilders = [];

        foreach ($areas as $area) {
            $action = $area['action'];

            switch ($action['type']) {
                case 'message':
                    $actionBuilder = new \LINE\LINEBot\TemplateActionBuilder\MessageTemplateActionBuilder(label: '標籤', text: $action['text']);
                    break;
                case 'uri':
                    $actionBuilder = new \LINE\LINEBot\TemplateActionBuilder\UriTemplateActionBuilder(label: '標籤', uri: $action['uri']);
                    break;
                default:
                    continue 2;
            }

            $bounds = $area['bounds'];

            $boundsBuilder = new \LINE\LINEBot\RichMenuBuilder\RichMenuAreaBoundsBuilder($bounds['x'], $bounds['y'], $bounds['width'], $bounds['height']);

            $areaBuilders[] = new \LINE\LINEBot\RichMenuBuilder\RichMenuAreaBuilder($boundsBuilder, $actionBuilder);
        }

        $ref = new \ReflectionClass('LINE\LINEBot\RichMenuBuilder');

        $richMenuBuilder = $ref->newInstanceArgs([
            match ($size) {
                'compact' => \LINE\LINEBot\RichMenuBuilder\RichMenuSizeBuilder::getHalf(),
                'large' => \LINE\LINEBot\RichMenuBuilder\RichMenuSizeBuilder::getFull(),
            },
            $selected,
            $name,
            $chatBarText,
            $areaBuilders
        ]);

        $response = $this->linebot->createRichMenu($richMenuBuilder);

        return $this->response($response);
    }

    public function uploadRichMenuBase64Image(string $richMenuId, string $base64Image)
    {
        // 處理 base64 圖片
        if (preg_match('/^data:image\/(\w+);base64,/', $base64Image)) {
            $contents = substr($base64Image, strpos($base64Image, ',') + 1);

            $contents = base64_decode($contents);

            // 儲存圖片
            \Illuminate\Support\Facades\Storage::disk('public')->put("richmenu/{$richMenuId}.jpg", $contents);

            // 獲得在本地的路徑
            $storagePath = \Illuminate\Support\Facades\Storage::disk('public')->path("richmenu/{$richMenuId}.jpg");

            // Call API
            $response = $this->linebot->uploadRichMenuImage($richMenuId, $storagePath, \Illuminate\Support\Facades\File::mimeType($storagePath));

            // 刪除本地圖片
            \Illuminate\Support\Facades\Storage::disk('public')->delete("richmenu/{$richMenuId}.jpg");

            return $response;
        }
    }

    /**
     * 取得存取權杖
     *
     * @param  mixed $clientId
     * @param  mixed $clientSecret
     * @return string
     */
    public function getAccessToken(string $clientId, string $clientSecret): string
    {
        $response = \Illuminate\Support\Facades\Http::asForm()->post('https://api.line.me/v2/oauth/accessToken', [
            'grant_type'    => 'client_credentials',
            'client_id'     => $clientId,
            'client_secret' => $clientSecret,
        ]);

        if (!$response->ok()) throw new \Exception("Client ID: $clientId, 存取權杖失敗");

        if (!$accessToken = $response->json('access_token')) throw new \Exception("Client ID: $clientId, 存取權杖失敗");

        return $accessToken;
    }

    /**
     * 創建 LIFF 應用
     *
     * @param  mixed $accessToken
     * @param  mixed $type
     * @param  mixed $url
     * @param  mixed $description
     * @param  mixed $scope
     * @return string
     */
    public function createLiffApps(string $accessToken, string $type, string $url, string $description, array $scope = ['profile', 'chat_message.write', 'openid']): string
    {
        $response = \Illuminate\Support\Facades\Http::withToken($accessToken)
            ->asJson()
            ->post('https://api.line.me/liff/v1/apps', [
                'view' => [
                    'type'  => $type,
                    'url'   => $url,
                ],
                'description'   => $description,
                'scope'         => $scope,
            ]);

        if (!$response->ok()) throw new \Exception('LIFF 創建失敗' . $response->body());

        if (!$liffId = $response->json('liffId')) throw new \Exception('LIFF 創建失敗');

        return $liffId;
    }

    /**
     * 刪除 LIFF 應用
     *
     * @param  mixed $accessToken
     * @param  mixed $liffId
     * @return bool
     */
    public function deleteLiffApps(string $accessToken, string $liffId): bool
    {
        $response = \Illuminate\Support\Facades\Http::withToken($accessToken)
            ->delete('https://api.line.me/liff/v1/apps/' . $liffId);

        if (!$response->ok()) throw new \Exception('LIFF 刪除失敗' . $response->body());

        return true;
    }
}
