<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        api: __DIR__ . '/../routes/api.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
        // then: function () {
        //     $centralDomains = config('tenancy.central_domains');

        //     foreach ($centralDomains as $domain) {
        //         Illuminate\Support\Facades\Route::middleware('web')
        //             ->domain($domain)
        //             ->group(base_path('routes/web.php'));
        //     }
        // },
    )
    ->withBroadcasting(
        __DIR__ . '/../routes/channels.php',
        ['middleware' => ['web', 'universal']],
    )
    ->withSchedule(function (Illuminate\Console\Scheduling\Schedule $schedule) {
        // 廣播訊息排程 (每分鐘)
        $schedule->command('sned:broadcast')->everyMinute();

        // 機器人選單排程 (每分鐘)
        $schedule->command('menus:process-schedule')->everyMinute();

        // 同步會員資料排程 (每分鐘)
        $schedule->command('members:sync-pending')->everyMinute();
    })
    ->withMiddleware(function (Middleware $middleware) {
        //
        $middleware->trustProxies('*')->group('universal', []);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->respond(function (Symfony\Component\HttpFoundation\Response $response) {
            if ($response->getStatusCode() === 419) return back()->with(['error' => '您的會話已過期，為了安全起見，請再次重試。']);

            return $response;
        });
    })->create();
