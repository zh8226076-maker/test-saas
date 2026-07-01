<?php

namespace App\Http\Middleware\Liff;

use App\Repositories\BotChannelRepository;
use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Contracts\Auth\Factory as Auth;
use Illuminate\Http\Request;

class LiffAuthenticate extends Authenticate
{
    public function __construct(Auth $auth, protected BotChannelRepository $botChannelRepository)
    {
        $this->auth = $auth;
    }

    public function handle($request, \Closure $next, ...$guards)
    {
        $this->authenticate($request, $guards);

        // 檢查並驗證 channel
        if ($this->hasChannelMismatch($request)) {
            // 執行登出
            $this->auth->guard()->logout();

            // 清除會話數據
            $request->session()->invalidate();

            // 生成新的 CSRF 令牌
            $request->session()->regenerateToken();

            return $this->unauthenticated($request, $guards);
        }

        return $next($request);
    }

    protected function hasChannelMismatch(Request $request): bool
    {
        // 如果請求中沒有 channel，則無需驗證
        if (!$request->has('channel')) return false;

        // 如果 channel 不存在，根據需求決定是否要處理
        if (!$channel = $this->botChannelRepository->find($request->input('channel'))) return false;

        // 比較使用者的 channel_id 是否與查找到的 channel 一致
        return $request->user()->channel_id !== $channel->getKey();
    }

    protected function redirectTo(Request $request)
    {
        if ($request->has('channel')) return route('oauth2.redirect', ['channel' => $request->channel]);

        if ($request->has('liffId')) return route('liff.index', ['liffId' => $request->liffId, 'redirect_uri' => $request->url()]);

        return parent::redirectTo($request);
    }
}
