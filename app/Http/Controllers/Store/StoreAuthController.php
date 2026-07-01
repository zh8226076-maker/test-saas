<?php

namespace App\Http\Controllers\Store;

use App\Enums\MetaDateKeyEnum;
use App\Http\Controllers\Controller;
use App\Repositories\TeamUserRepository;
use Illuminate\Auth\Recaller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Inertia\Inertia;

class StoreAuthController extends Controller
{
    public function __construct(protected TeamUserRepository $teamUserRepository)
    {
        Auth::shouldUse('store');
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(Request $request)
    {
        // 未登入則導向登入頁
        return Inertia::render('Login');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $attributes = $request->validate([
            'code'      => 'required',
            'email'     => 'required',
            'password'  => 'required',
            'fcm_token' => 'nullable',
        ]);

        $teamUser = $this->teamUserRepository->firstWhere('email', $attributes['email']);

        if (!Hash::check($attributes['password'], $teamUser?->password)) return redirect()->back()->withErrors(['password' => '帳號或密碼錯誤']);

        auth('store')->login($teamUser, true);

        if (isset($attributes['fcm_token'])) {
            $teamUser->setMeta(MetaDateKeyEnum::FCM通知(),  $attributes['fcm_token']);

            $teamUser->save();
        }

        return redirect()->route('store.dashboard');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request)
    {
        auth('store')->logout();

        if ($request->hasSession()) {
            $request->session()->regenerateToken();
        }

        return redirect()->route('store.login');
    }
}
