<?php

namespace App\Http\Controllers;

use App\Enums\ChannelPlatformEnum;
use App\Http\Controllers\Controller;
use App\Models\BotChannel;
use App\Repositories\BotChannelRepository;
use App\Services\BotMemberService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Response;

class OAuth2Controller extends Controller
{
    public function __construct(protected BotChannelRepository $botChannelRepository, protected BotMemberService $botMemberService)
    {
        //
    }

    public function redirect(Request $request)
    {
        $attributes = $request->validate([
            'channel'       => 'nullable',
            'redirect_uri'  => 'nullable',
        ]);

        try {
            // $channel = $this->botChannelRepository->findOrFail($attributes['channel']);
            $channel = BotChannel::query()->when(isset($attributes['channel']), fn ($query) => $query->where('id', $attributes['channel']))->firstOrFail();

            if (!$redirectUrl = $attributes['redirect_uri'] ?? null) throw new \Exception('redirect_uri 未設定');

            switch ($channel->platform) {
                case ChannelPlatformEnum::Line官方帳號:
                    if (!isset($channel->client_id) || !isset($channel->client_secret)) throw new \Exception('Channel 未設定登入資訊');

                    $query = http_build_query([
                        'client_id'     => $channel->client_id,
                        'redirect_uri'  => route('oauth2.callback'),
                        'response_type' => 'code',
                        'scope'         => 'profile openid email',
                        'state'         => $redirectUrl,
                        // 'nonce'         => '123456',
                        // 'prompt'        => 'consent',
                        // 'bot_prompt'    => 'aggressive',
                    ]);

                    return redirect('https://access.line.me/oauth2/v2.1/authorize?' . $query);
                    // case ChannelPlatformEnum::Telegram:
                    //     $html = sprintf(
                    //         '<script async src="https://telegram.org/js/telegram-widget.js" data-telegram-login="%s" data-size="large" data-userpic="false" data-auth-url="%s" data-request-access="write"></script>',
                    //         $channel->username,
                    //         route('oauth2.callback', ['state' => $redirectUrl]),
                    //     );

                    //     return '<!DOCTYPE html>
                    //     <html>
                    //         <head>
                    //             <meta charset="UTF-8" />

                    //             <title>Login using Telegram</title>
                    //         </head>
                    //         <body>
                    //             ' . $html . '
                    //         </body>
                    //     </html>';
            }

            throw new \Exception('Channel 平台不支援');
        } catch (\Exception $e) {
            return Response::make($e->getMessage() ?: '請聯絡管理員', 400);
        }
    }

    public function callback(Request $request)
    {
        $attributes = $request->validate([
            'id'                => 'nullable',
            'code'              => 'nullable',
            'state'             => 'nullable',
            'error'             => 'nullable',
            'error_description' => 'nullable',
        ]);

        // 解析 URL
        $parsedUrl = parse_url($attributes['state']);

        // 如果原 URL 有查詢參數，則解析它們
        parse_str($parsedUrl['query'] ?? '', $queryParams);

        // 重建查詢字符串
        $newQuery = http_build_query(array_merge($queryParams, $attributes));

        return redirect("$parsedUrl[scheme]://$parsedUrl[host]$parsedUrl[path]?$newQuery");
    }

    /**
     * 暫時給 Solo Live 使用，實際應該由 SSO 服務處理
     */
    public function token(Request $request)
    {
        $attributes = $request->validate([
            'code'              => 'nullable',
        ]);

        try {
            $channel = BotChannel::query()->when(isset($attributes['channel']), fn ($query) => $query->where('id', $attributes['channel']))->firstOrFail();

            if (!$code = $attributes['code'] ?? null) throw new \Exception('參數缺少 code');

            switch ($channel->platform) {
                case ChannelPlatformEnum::Line官方帳號:
                    if (!isset($channel->client_id) || !isset($channel->client_secret)) throw new \Exception('Channel 未設定登入資訊');

                    $response = Http::asForm()->post('https://api.line.me/oauth2/v2.1/token', [
                        'grant_type'    => 'authorization_code',
                        'code'          => $code,
                        'redirect_uri'  => route('oauth2.callback'),
                        'client_id'     => $channel->client_id,
                        'client_secret' => $channel->client_secret,
                    ]);

                    if (!$response->ok()) throw new \Exception($response->json('error_description'));

                    $idToken = str_replace(['-', '_'], ['+', '/'], $response->json('id_token'));

                    if (count($parts = explode('.', $idToken)) !== 3) throw new \Exception('Invalid id_token');

                    list($base64header, $base64payload, $signature) = $parts;

                    $payload = json_decode(base64_decode($base64payload), true);

                    return Response::make([
                        'message' => 'success',
                        'data' => $payload,
                        'client_back_url' => 'https://line.me/R/ti/p/' . $channel->basic_id,
                    ], 200);
            }

            throw new \Exception('Channel 平台不支援');
        } catch (\Exception $e) {
            return Response::make($e->getMessage() ?: '請聯絡管理員', 400);
        }
    }

    public function sso(Request $request, string $channel)
    {
        $attributes = $request->validate([
            'id'                => 'nullable',
            'code'              => 'nullable',
            'state'             => 'nullable',
            'error'             => 'nullable',
            'error_description' => 'nullable',
        ]);

        try {
            if (!$channel = $this->botChannelRepository->find($channel)) throw new \Exception('不存在的 Channel');

            switch ($channel->platform) {
                case ChannelPlatformEnum::Line官方帳號:
                    if (!isset($channel->client_id) || !isset($channel->client_secret)) throw new \Exception('Channel 未設定登入資訊');

                    $response = Http::asForm()->post('https://api.line.me/oauth2/v2.1/token', [
                        'grant_type'    => 'authorization_code',
                        'code'          => $attributes['code'],
                        'redirect_uri'  => route('oauth2.callback'),
                        'client_id'     => $channel->client_id,
                        'client_secret' => $channel->client_secret,
                    ]);

                    if (!$response->ok()) throw new \Exception($response->json('error_description'));

                    $idToken = str_replace(['-', '_'], ['+', '/'], $response->json('id_token'));

                    if (count($parts = explode('.', $idToken)) !== 3) throw new \Exception('Invalid id_token');

                    list($base64header, $base64payload, $signature) = $parts;

                    // Base64 解码
                    $header = json_decode(base64_decode($base64header), true);

                    $payload = json_decode(base64_decode($base64payload), true);

                    if (!$user = $this->botMemberService->getUserInfo($channel->getKey(), $payload['sub'])) {
                        // https://developers.line.biz/en/docs/line-login/using-line-url-scheme/#available-line-url-schemes
                        return redirect()->to('https://line.me/R/ti/p/' . $channel->basic_id);
                    }

                    auth('crm')->loginUsingId($user->getKey());

                    return redirect()->intended(route('store.dashboard'));
            }

            throw new \Exception('Channel 平台不支援');
        } catch (\Exception $e) {
            return Response::make($e->getMessage() ?: '請聯絡管理員', 400);
        }
    }
}
