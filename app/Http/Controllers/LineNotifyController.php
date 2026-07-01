<?php

namespace App\Http\Controllers;

use App\Enums\MetaDateKeyEnum;
use App\Http\Controllers\Controller;
use App\Repositories\BotMemberRepository;
use App\Repositories\TeamUserRepository;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Response;

class LineNotifyController extends Controller
{
    public function __construct(protected BotMemberRepository $botMemberRepository, protected TeamUserRepository $teamUserRepository) {}

    public function redirect(Request $request)
    {
        $attributes = $request->validate([
            'redirect_url'  => 'nullable',
        ]);

        $redirectUrl = route('notify.callback', [
            'redirect_url'  => $attributes['redirect_url'],
            'crm'           => auth('crm')->id(),
            'store'         => auth('store')->id(),
        ]);

        $query = http_build_query([
            'client_id'     => env('LINE_NOTIFY_CLIENT_ID', 'FC803J4doGuL0PW0Xjxg0R'),
            'redirect_uri'  => env('LINE_NOTIFY_REDIRECT_URI', route('notify.callback')),
            'response_type' => 'code',
            'scope'         => 'notify',
            'state'         => $redirectUrl,
        ]);

        return redirect('https://notify-bot.line.me/oauth/authorize?' . $query);
    }

    public function callback(Request $request)
    {
        $attributes = $request->validate([
            'code'              => 'nullable',
            'state'             => 'nullable',
            'error'             => 'nullable',
            'error_description' => 'nullable',
            'redirect_url'      => 'nullable',
            'crm'               => 'nullable',
            'store'             => 'nullable',
        ]);

        $response = Http::asForm()->post('https://notify-bot.line.me/oauth/token', [
            'grant_type'    => 'authorization_code',
            'code'          => $attributes['code'],
            'redirect_uri'  => env('LINE_NOTIFY_REDIRECT_URI', route('notify.callback')),
            'client_id'     => env('LINE_NOTIFY_CLIENT_ID', 'FC803J4doGuL0PW0Xjxg0R'),
            'client_secret' => env('LINE_NOTIFY_CLIENT_SECRET', 'UkApOUZd8XRomXSilz1lxtJ7bITPiYZqHh0orCfxNdi'),
        ]);

        if (!$response->ok()) throw new \Exception($response->json('message'));

        if (isset($attributes['crm'])) {
            $this->botMemberRepository->update([
                MetaDateKeyEnum::LINE通知() => $response->json('access_token')
            ], $attributes['crm']);
        }

        if (isset($attributes['store'])) {
            $this->teamUserRepository->update([
                MetaDateKeyEnum::LINE通知() => $response->json('access_token')
            ], $attributes['store']);
        }

        if (isset($attributes['redirect_url'])) return redirect($attributes['redirect_url'])->with('success', '通知連結成功');

        return '通知連結成功';
    }

    public function revoke(Request $request)
    {
        $attributes = $request->validate([
            'access_token'  => 'required',
            'crm'           => 'nullable',
            'store'         => 'nullable',
        ]);

        if (!auth('crm')->check() && !auth('store')->check()) return Response::make(['message' => '尚未登入'], 401);

        $response = Http::withToken($attributes['access_token'])->post('https://notify-api.line.me/api/revoke');

        if (!$response->ok()) return Response::make(['message' => $response->json('message')], 400);

        if (isset($attributes['crm'])) $authUser = $this->botMemberRepository->find($attributes['crm']);

        if (isset($attributes['store'])) $authUser = $this->teamUserRepository->find($attributes['store']);

        $authUser->unsetMeta(MetaDateKeyEnum::LINE通知());

        $authUser->save();

        return Response::make(['message' => '已成功解除連結'], 200);
    }
}
