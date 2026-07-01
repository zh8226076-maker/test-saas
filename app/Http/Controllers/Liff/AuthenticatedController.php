<?php

namespace App\Http\Controllers\Liff;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthenticatedController extends Controller
{
    public function __construct()
    {
        //
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(Request $request)
    {
        abort(404);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $attributes = $request->validate([
            // 'code'      => 'required',
            // 'email'     => 'required',
            // 'password'  => 'required',
            // 'fcm_token' => 'nullable',

            // 'grant_type'    => 'required',
            // 'access_token'  => 'required_if:grant_type,token',
            'access_token'  => 'nullable',
            'id_token'      => 'nullable',
            'redirect_uri'  => 'nullable',
            'liffId'        => 'nullable',
            // 'grant_type' => 'authorization_code',
            // 'client_id' => 'client-id',
            // 'client_secret' => 'client-secret',
            // 'redirect_uri' => 'http://third-party-app.com/callback',
            // 'code' => $request->code,
        ]);

        $response = \Illuminate\Support\Facades\Http::withToken($attributes['access_token'])->get('https://api.line.me/v2/profile');

        if (!$response->ok() || !$response->json('userId')) throw new \Illuminate\Http\Client\RequestException($response);

        $channel = \App\Models\BotChannel::whereMeta('liff_webview', $attributes['liffId'])->first();

        $member = \App\Models\BotMember::where('channel_id', $channel->getKey())->where('platform_user_id', $response->json('userId'))->first();

        auth('crm')->login($member);

        return redirect()->intended($attributes['redirect_uri'] ?? route('liff.index'));
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect()->route('liff.index');
    }
}
