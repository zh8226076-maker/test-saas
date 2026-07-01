<?php

namespace App\Http\Controllers\Api\Frontend;

use App\Http\Controllers\Controller;
use App\Models\BotChannel;
use App\Repositories\BotChannelRepository;
use App\Services\BotMemberService;
use App\Services\ShortLinkService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;

class FrontendAuthController extends Controller
{
    public function __construct(protected BotChannelRepository $botChannelRepository, protected BotMemberService $botMemberService, protected ShortLinkService $shortLinkService)
    {
        //
    }

    public function token(Request $request)
    {
        $attributes = $request->validate([
            'access_token'  => 'nullable',
            'id_token'      => 'nullable',
            'redirect_uri'  => 'nullable',
            'liff_id'       => 'nullable',
        ]);

        try {
            $response = Http::withToken($attributes['access_token'])->get('https://api.line.me/v2/profile');

            if (!$response->ok() || !$response->json('userId')) throw new \Illuminate\Http\Client\RequestException($response);

            $idToken = str_replace(['-', '_'], ['+', '/'], $attributes['id_token']);

            if (count($parts = explode('.', $idToken)) !== 3) throw new \Exception('Invalid id_token');

            list($base64header, $base64payload, $signature) = $parts;

            $payload = json_decode(base64_decode($base64payload), true);

            if (!$channel = BotChannel::whereMeta('client_id', $payload['aud'])->first()) throw new \Exception('找不到平台頻道');

            if (!$user = $this->botMemberService->getUserInfo($channel->getKey(), $payload['sub'])) throw new \Exception('LINE 驗證失敗');

            $accessToken = $user->getKey() === Auth::guard('sanctum')->id() ? $request->bearerToken() : $user->createToken('frontend-token')->plainTextToken;

            if ($channel->getAttribute('client_access_token')) {
                $response = Http::withToken($attributes['access_token'])->get('https://api.line.me/friendship/v1/status');

                if (!$response->ok() || !($isFriendFlag = $response->collect()->has('friendFlag'))) throw new \Illuminate\Http\Client\RequestException($response);
            }

            if (isset($isFriendFlag) && $response->json('friendFlag') === false) {
                $shortData = $this->shortLinkService->createShortLink([
                    'url' => $attributes['redirect_uri'],
                ], $user);

                $shortLink = route('short-link.redirect', ['code' => $shortData['short_link']['short_code']]);

                $redirectUri = route('oauth2.callback', ['state' => $shortLink]);

                $lineLoginUrl = "https://access.line.me/oauth2/v2.1/authorize?response_type=code&client_id=$channel->client_id&redirect_uri=$redirectUri&scope=profile%20openid&bot_prompt=aggressive&prompt=consent&state=$shortLink";

                return response()->json([
                    'message' => '需進行 LINE 加友授權',
                    'data'    => ['redirect_uri' => $lineLoginUrl],
                ], 200);
            }

            return response()->json(['message' => 'LINE 驗證成功', 'data' => [
                'user_data'     => $user->toArray(), // 用戶資料
                'channel_meta'  => $channel->getMeta()->toArray(),
                'access_token'  => $accessToken,
            ]], 200);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage() ?: '請聯絡管理員'], 400);
        }
    }
}
