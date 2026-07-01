<?php

namespace App\Http\Middleware\Store;

use Detection\MobileDetect;
use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Contracts\Auth\Factory as Auth;
use Illuminate\Http\Request;

class StoreAuthenticate extends Authenticate
{
    public function __construct(Auth $auth, protected MobileDetect $agent)
    {
        $this->auth = $auth;
    }

    protected function redirectTo(Request $request)
    {
        if ($this->agent->isMobile()) return route('store.login');

        return parent::redirectTo($request);
    }
}
