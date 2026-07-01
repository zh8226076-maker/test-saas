<?php

use App\Http\Controllers;
use App\Http\Middleware;
use Illuminate\Support\Facades\Route;

// Route::get('/', function () {
//     return view('welcome');
// });

// 後台 SSO 登入服務
Route::any(env('VITE_BACKEND_PREFIX', 'backend') . '/sso/callback', [Controllers\BackendAuthController::class, 'callback']);

// 後台路由
Route::get(env('VITE_BACKEND_PREFIX', 'backend') . '/{backendAny?}', fn () => view('backend'))->where('backendAny',  '.*')->name('backend');

/**
 * 外部服務整合路由
 */
Route::group([
    //
], function () {
    // OAuth2 服務
    Route::get('/oauth2/redirect', [Controllers\OAuth2Controller::class, 'redirect'])->name('oauth2.redirect');
    Route::get('/oauth2/callback', [Controllers\OAuth2Controller::class, 'callback'])->name('oauth2.callback');
    Route::post('/oauth2/token', [Controllers\OAuth2Controller::class, 'token'])->withoutMiddleware(Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class);


    // Line Notify 服務
    Route::get('/notify/redirect', [Controllers\LineNotifyController::class, 'redirect'])->name('notify.redirect');
    Route::get('/notify/callback', [Controllers\LineNotifyController::class, 'callback'])->name('notify.callback');
    Route::delete('/notify/revoke', [Controllers\LineNotifyController::class, 'revoke'])->name('notify.revoke');

    // EC 電商服務
    Route::get('/ec/redirect', [Controllers\ECommerceController::class, 'redirect'])->name('ec.redirect');
    Route::get('/ec/callback', [Controllers\ECommerceController::class, 'callback'])->name('ec.callback');

    // SSO 服務
    Route::get('/sso/callback', [Controllers\OAuth2Controller::class, 'callback'])->name('sso');

    // 短連結重導向
    Route::get('/s/{code}', [Controllers\ShortLinkController::class, 'redirect'])->name('short-link.redirect');
});

/**
 * 商家路由
 */
Route::group([
    'prefix' => '/store',
    'middleware' => [
        Middleware\HandleInertiaRequests::class,
        Qirolab\Theme\Middleware\ThemeMiddleware::class . ':common',
    ],
], function () {
    // 商家登入
    Route::get('/login', [Controllers\Store\StoreAuthController::class, 'create'])->name('store.login');
    Route::post('/login', [Controllers\Store\StoreAuthController::class, 'store']);

    // 商家路由
    Route::group([
        'middleware' => [
            Middleware\HandleInertiaRequests::class,
        ],
    ], __DIR__ . '/includes/stores.php');
});

/**
 * Liff 路由
 */
Route::group([
    'prefix' => '/liff',
    'middleware' => [
        Qirolab\Theme\Middleware\ThemeMiddleware::class . ':common',
    ],
], __DIR__ . '/includes/liffs.php');
