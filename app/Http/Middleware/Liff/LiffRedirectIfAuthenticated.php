<?php

namespace App\Http\Middleware\Liff;

use Illuminate\Auth\Middleware\RedirectIfAuthenticated;
use Illuminate\Http\Request;

class LiffRedirectIfAuthenticated extends RedirectIfAuthenticated
{
    protected function redirectTo(Request $request): ?string
    {
        return route('liff.index');
    }
}
