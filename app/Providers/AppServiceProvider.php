<?php

namespace App\Providers;

use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
        // \Illuminate\Support\Facades\Event::listen(\Illuminate\Database\Events\QueryExecuted::class, function ($event) {
        //     if (str($event->sql)->is('*telescope_entries*')) {
        //         return;
        //     }
        //     if (str($event->sql)->is('*telescope_monitoring*')) {
        //         return;
        //     }
        //     // 日誌參數
        //     $logs = logs()->build(['driver' => 'daily', 'path' => storage_path('logs/database/query.log')]);

        //     //
        //     $bindings = collect($event->bindings)->map(fn ($value) => $value instanceof \DateTime ? $value->format('Y-m-d H:i:s') : $value)->all();

        //     // SQL 紀錄
        //     $string = str($event->sql)->replaceArray('?', $bindings);

        //     // 寫入日誌
        //     $logs->info($event->connectionName);
        //     $logs->info($string);
        // });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // if (\Illuminate\Support\Facades\Request::server('HTTP_X_FORWARDED_PROTO') == 'https') {
        //     \Illuminate\Support\Facades\URL::forceScheme('https');
        // }

        // 設定 Sanctum 使用自定義的 PersonalAccessToken
        // \Laravel\Sanctum\Sanctum::usePersonalAccessTokenModel(\App\Models\Sanctum\PersonalAccessToken::class);

        Gate::before(function ($user, $ability) {
            if (in_array($user->email, ['admin@gmail.com'])) return true;

            return null;
        });
    }
}
