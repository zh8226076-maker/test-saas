<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class BackendAuthController extends Controller
{
    public function __construct()
    {
        // 
    }

    public function callback(Request $request)
    {
        $attributes = $request->validate([
            'token'             => 'nullable',
            'redirect_url'      => 'nullable',
        ]);

        // 用 APP_URL / VITE_APP_URL 組出絕對 URL，避免本地/代理環境下 URL generator 少前綴
        $appBaseUrl = rtrim((string) (env('VITE_APP_URL') ?: config('app.url')), '/');
        if ($appBaseUrl === '') {
            $appBaseUrl = $request->getSchemeAndHttpHost();
        }
        $backendPrefix = env('VITE_BACKEND_PREFIX', 'backend');
        $backendLoginUrl = $appBaseUrl . '/' . ltrim($backendPrefix . '/login', '/');

        $response = Http::baseUrl(config('services.sololive.url'))->get('/api/sso/resolve', [
            'token' => $attributes['token'],
        ]);

        // resolve 失敗時不要噴 500，導回登入頁讓前端顯示錯誤
        if (! $response->ok() || ! $response->json('data')) {
            $query = array_filter([
                'error' => 'invalid_or_expired_token',
                'redirect_url' => $attributes['redirect_url'] ?? null,
            ], fn ($v) => ! is_null($v) && $v !== '');

            return redirect()->away($backendLoginUrl . (empty($query) ? '' : ('?' . http_build_query($query))));
        }

        $user = User::updateOrCreate([
            'email' => $response->json('data.user_id'),
        ], [
            'name' => $response->json('data.name'),
            'password' => '',
        ]);

        $user->syncPermissions(['manage']);

        $query = array_filter([
            'access_token' => $user->createToken('backend-token')->plainTextToken,
            'redirect_url' => $attributes['redirect_url'] ?? null,
        ], fn ($v) => ! is_null($v) && $v !== '');

        return redirect()->away($backendLoginUrl . (empty($query) ? '' : ('?' . http_build_query($query))));
    }
}
