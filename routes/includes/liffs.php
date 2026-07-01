<?php

use App\Http\Controllers;
use App\Http\Middleware;
use Illuminate\Support\Facades\Route;

// Index
Route::inertia('/', 'Index')->middleware(Middleware\HandleInertiaRequests::class)->name('liff.index');

// 未通過身分驗證
Route::middleware(Middleware\Liff\LiffRedirectIfAuthenticated::class . ':crm')->group(function () {
    // 登入
    Route::get('/auth', [Controllers\Liff\AuthenticatedController::class, 'create']);

    // oauth token 請求
    Route::post('/oauth/token', [Controllers\Liff\AuthenticatedController::class, 'store'])->name('liff.oauth.token');
});

// 已通過身分驗證
Route::middleware(Middleware\HandleInertiaRequests::class, Middleware\Liff\LiffAuthenticate::class . ':crm')->group(function () {
    // 登出路由
    Route::post('/logout', [Controllers\Liff\AuthenticatedController::class, 'destroy'])->name('liff.logout');

    // 非會員
    Route::group([
        'prefix' => 'member',
    ], function () {
        // 消費模式
        Route::get('consumption_mode', [Controllers\Liff\MemberController::class, 'consumption_mode'])->name('liff.member.consumption_mode');
        // 社群平台
        Route::get('social_platform', [Controllers\Liff\MemberController::class, 'social_platform'])->name('liff.member.social_platform');
        // 申請入會
        Route::get('apply_membership', [Controllers\Liff\MemberController::class, 'apply_membership'])->name('liff.member.apply_membership');
        // 申請進度查詢
        Route::get('apply_progress', [Controllers\Liff\MemberController::class, 'apply_progress'])->name('liff.member.apply_progress');
        // 會員條款
        Route::get('membership_terms', [Controllers\Liff\MemberController::class, 'membership_terms'])->name('liff.member.membership_terms');
        // 常見問題
        Route::get('common_questions', [Controllers\Liff\MemberController::class, 'common_questions'])->name('liff.member.common_questions');
        // 活動
        Route::get('activities', [Controllers\Liff\MemberController::class, 'activities'])->name('liff.member.activities');
        // 交通資訊
        Route::get('transportation_info', [Controllers\Liff\MemberController::class, 'transportation_info'])->name('liff.member.transportation_info');
    });
});
