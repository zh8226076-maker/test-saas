<?php

namespace Support\Auth;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\ServiceProvider;

class GuardServiceProvider extends ServiceProvider
{
    /**
     * Register the service provider.
     *
     * @return void
     */
    public function register()
    {
        Auth::extend('session', function ($app, $name, array $config) {
            $guard = new SessionGuard(
                $name,
                Auth::createUserProvider($config['provider']),
                $this->app['session.store'],
                rehashOnLogin: $this->app['config']->get('hashing.rehash_on_login', true),
            );

            if (method_exists($guard, 'setCookieJar')) $guard->setCookieJar($this->app['cookie']);

            if (method_exists($guard, 'setDispatcher')) $guard->setDispatcher($this->app['events']);

            if (method_exists($guard, 'setRequest')) $guard->setRequest($this->app->refresh('request', $guard, 'setRequest'));

            if (isset($config['remember'])) $guard->setRememberDuration($config['remember']);

            return $guard;
        });
    }
}
