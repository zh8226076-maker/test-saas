<?php

use App\Http\Controllers;
use App\Http\Middleware;
use Illuminate\Support\Facades\Route;

// 已通過身分驗證
Route::middleware(Middleware\Store\StoreAuthenticate::class . ':store')->group(function () {
    // 登出路由
    Route::post('/logout', [Controllers\Store\StoreAuthController::class, 'destroy'])->name('store.logout');

    // 商家首頁
    Route::inertia('', 'Store/Dashboard')->name('store.dashboard');

    // 專員二維碼
    Route::get('qrcode', [Controllers\Store\StoreServiceController::class, 'qrcode'])->name('store.qrcode');

    // 聊天訊息管理
    Route::get('/livechat', [Controllers\Store\LiveChatController::class, 'index'])->name('store.livechat.index');
    Route::get('/livechat/{id}', [Controllers\Store\LiveChatController::class, 'show'])->name('store.livechat.show');
    Route::post('/livechat/{id}', [Controllers\Store\LiveChatController::class, 'store']);
    Route::put('/livechat/{id}', [Controllers\Store\LiveChatController::class, 'update']);

    // 個人資料
    Route::get('profile', [Controllers\Store\StoreProfileController::class, 'create'])->name('store.profile.create');
    Route::post('profile', [Controllers\Store\StoreProfileController::class, 'store'])->name('store.profile.store');

    // 通知設定
    Route::inertia('notification', 'Store/Notification')->name('store.notification');
    Route::post('notification', [Controllers\Store\StoreNotificationController::class, 'store'])->name('store.notification.store');
    Route::delete('notification', [Controllers\Store\StoreNotificationController::class, 'destroy'])->name('store.notification.destroy');
});
