<?php

use App\Http\Controllers;
use App\Http\Middleware\FrontendMiddleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

/**
 * tinymce 上傳圖片空間用
 */
Route::post('/backend/upload', Controllers\FileUploadController::class);
Route::post('/backend/upload/imagemap', [Controllers\FileUploadController::class, 'imagemap']);
Route::get('/backend/upload/file/{path}', [Controllers\FileUploadController::class, 'show'])->where('path', '.*');

/**
 * Gateway
 */
// Line Bot WebHook
Route::post('line/webhook/{channel}', Controllers\Webhook\LineWebhookController::class)->name('line.webhook');

// Telegram Bot WebHook
Route::post('telegram/webhook/{channel}', Controllers\Webhook\TelegramWebhookController::class)->name('telegram.webhook');

// Facebook Bot WebHook
Route::get('facebook/webhook', [Controllers\Webhook\FacebookWebhookController::class, 'verify']);
Route::post('facebook/webhook', Controllers\Webhook\FacebookWebhookController::class);

// Instagram Bot WebHook
Route::get('instagram/webhook', [Controllers\Webhook\InstagramWebhookController::class, 'verify']);
Route::post('instagram/webhook', Controllers\Webhook\InstagramWebhookController::class);

/**
 * Backend
 */
Route::prefix('backend')->middleware([
    Illuminate\Foundation\Http\Middleware\HandlePrecognitiveRequests::class,
    App\Http\Middleware\HandlePrecognitiveRequests::class,
])->group(function () {
    /**
     身分驗證 Auth
     */
    Route::middleware([])->group(function () {
        // 授權登入
        Route::post('/auth/login', [Controllers\AuthController::class, 'login']);

        // 獲取用戶
        Route::get('/auth/user', [Controllers\AuthController::class, 'user'])->middleware('auth:sanctum');

        // 獲取權限
        Route::get('/auth/permissions', [Controllers\AuthController::class, 'permissions'])->middleware('auth:sanctum');

        // 驗證用戶
        Route::post('/auth/verify-user', [Controllers\AuthController::class, 'verify']);

        // 發送驗證通知
        Route::post('/auth/verification-notification', [Controllers\AuthController::class, 'send'])->middleware('throttle:6,1');

        // 掃描 QR Code
        Route::post('/qrcode/scan-qrcode', [Controllers\Api\Tenancy\ExternalController::class, 'scanQrcode']);

        // 新增推播
        Route::post('/broadcast/external', [Controllers\Api\Tenancy\ExternalController::class, 'createBroadcast']);

        // 取得會員 LINE 個人資料（display_name + picture_url）
        Route::get('/members/{lineUserId}/profile', [Controllers\Api\Tenancy\ExternalController::class, 'getMemberProfile']);

        // 取得會員詳細資料
        Route::get('/members/{lineUserId}/detail', [Controllers\Api\Tenancy\ExternalController::class, 'getMemberDetail']);

        // 更新會員等級
        Route::put('/members/{lineUserId}/update-card-tier', [Controllers\Api\Tenancy\ExternalController::class, 'updateMemberCardTier']);

        // 取得渠道列表
        Route::get('/channels/list', [Controllers\Api\Tenancy\ExternalController::class, 'getChannelList']);

        // 取得渠道詳細資料
        Route::get('/channels/{channelId}/detail', [Controllers\Api\Tenancy\ExternalController::class, 'getChannelDetail']);
    });

    /**
     總控端 Backend
     */
    Route::middleware(\Illuminate\Auth\Middleware\Authorize::using('manage'))->group(function () {
        Route::middleware('auth:sanctum')->group(function () {
            // 帳號管理
            Route::apiResource('/users', Controllers\Api\UserController::class);
            Route::post('/users/options', [Controllers\Api\UserController::class, 'options']);
            Route::delete('/users/{id}/revoke', [Controllers\Api\UserController::class, 'revoke']);

            // 角色管理
            Route::apiResource('/roles', Controllers\Api\RoleController::class);
            Route::post('/roles/options', [Controllers\Api\RoleController::class, 'options']);
        });
    });

    /**
     租戶端 Backend
     */
    Route::middleware([])->group(function () {
        // 身分驗證路由
        Route::middleware('auth:sanctum')->group(function () {
            // 統計分析
            Route::get('analysis/bot', [Controllers\Api\Tenancy\DashboardController::class, 'botAnalysis']);
            Route::get('analysis/messages', [Controllers\Api\Tenancy\DashboardController::class, 'messageAnalysis']);

            // 連線設定
            Route::get('connection-settings', [Controllers\Api\ConnectionSettingController::class, 'index']);
            Route::post('connection-settings', [Controllers\Api\ConnectionSettingController::class, 'update']);

            // Bot 渠道
            Route::apiResource('/channels', Controllers\Api\Tenancy\BotChannelController::class);
            Route::post('/channels/options', [Controllers\Api\Tenancy\BotChannelController::class, 'options']); // 渠道選項
            Route::post('/channels/authorize', [Controllers\Api\Tenancy\BotChannelController::class, 'authorize']); // 設定授權
            Route::put('/channels/{id}/status', [Controllers\Api\Tenancy\BotChannelController::class, 'status']); // 設定狀態
            Route::post('/channels/{id}/sync-members', [Controllers\Api\Tenancy\BotChannelController::class, 'syncMembers']); // 同步會員資料

            // 對話訊息
            Route::get('chats', [Controllers\Api\Tenancy\ChatMessageController::class, 'index']);
            Route::get('chats/find-member-id', [Controllers\Api\Tenancy\ChatMessageController::class, 'findMemberId']);
            Route::get('chats/{memberId}', [Controllers\Api\Tenancy\ChatMessageController::class, 'show']);
            Route::post('chats', [Controllers\Api\Tenancy\ChatMessageController::class, 'store']);
            Route::delete('chats/{id}', [Controllers\Api\Tenancy\ChatMessageController::class, 'destroy']);

            // 模板管理
            Route::apiResource('/templates', Controllers\Api\Tenancy\BotTemplateController::class);

            // 推播管理
            Route::apiResource('/broadcast', Controllers\Api\Tenancy\BotBroadcastController::class);
            Route::post('/broadcast/import', [Controllers\Api\Tenancy\BotBroadcastController::class, 'import']);
            Route::post('/broadcast/reference-table', [Controllers\Api\Tenancy\BotBroadcastController::class, 'getReferenceTable']);

            // 會員管理
            Route::apiResource('/members', Controllers\Api\Tenancy\BotMemberController::class)->only(['index', 'show', 'update', 'destroy']);
            Route::post('/members/options', [Controllers\Api\Tenancy\BotMemberController::class, 'options']);
            Route::post('/members/export', [Controllers\Api\Tenancy\BotMemberController::class, 'export']);
            Route::post('/members/import', [Controllers\Api\Tenancy\BotMemberController::class, 'import']);
            Route::put('/members/{id}/metas/{key}', [Controllers\Api\Tenancy\BotMemberController::class, 'updateMeta']);
            Route::delete('/members/{id}/metas/{key}', [Controllers\Api\Tenancy\BotMemberController::class, 'destroyMeta']);
            Route::get('/members/options/card-types', [Controllers\Api\Tenancy\BotMemberController::class, 'cardTypeOptions']);

            // 選單管理
            Route::apiResource('/menus', Controllers\Api\Tenancy\BotMenuController::class);
            Route::post('/menus/options', [Controllers\Api\Tenancy\BotMenuController::class, 'options']);
            Route::post('/menus/{id}/pause', [Controllers\Api\Tenancy\BotMenuController::class, 'pause']);
            Route::post('/menus/{id}/assign', [Controllers\Api\Tenancy\BotMenuController::class, 'assign']);
            Route::post('/menus/{id}/unassign', [Controllers\Api\Tenancy\BotMenuController::class, 'unassign']);

            // 自動回覆
            Route::apiResource('/auto-replies', Controllers\Api\Tenancy\BotAutoReplyController::class);
            Route::post('/auto-replies/{id}/status', [Controllers\Api\Tenancy\BotAutoReplyController::class, 'status']);

            // 團隊成員
            Route::apiResource('/team-users', Controllers\Api\Tenancy\TeamUserController::class);

            // 團隊群組
            Route::apiResource('/team-groups', Controllers\Api\Tenancy\TeamGroupController::class);
            Route::post('/team-groups/options', [Controllers\Api\Tenancy\TeamGroupController::class, 'options']);

            // 標籤管理
            Route::apiResource('/tags', Controllers\Api\Tenancy\TagController::class)->only(['index', 'destroy']);
            Route::post('/tags/options', [Controllers\Api\Tenancy\TagController::class, 'options']);
            Route::post('/tags/attach', [Controllers\Api\Tenancy\TagController::class, 'attach']);
            Route::post('/tags/detach', [Controllers\Api\Tenancy\TagController::class, 'detach']);
        });
    });
});

/**
 * Frontend (SOLO LIVE 專用，實際應該由 SSO 服務處理)
 */
Route::prefix('frontend')->group(function () {
    Route::middleware('auth:sanctum')->group(function () {
        // Member
        Route::post('/member/apply', [Controllers\Api\Frontend\MemberController::class, 'apply']);
        Route::get('/member/apply-status', [Controllers\Api\Frontend\MemberController::class, 'applyStatus']);
        Route::post('/member/varify-activate-card', [Controllers\Api\Frontend\MemberController::class, 'varifyActivateCard']);
        Route::post('/member/activate-card', [Controllers\Api\Frontend\MemberController::class, 'activateCard']);
        Route::get('/member/consumption', [Controllers\Api\Frontend\MemberController::class, 'consumptionMode']);
        Route::get('/member/gifts', [Controllers\Api\Frontend\MemberController::class, 'gifts']);
        Route::get('/member/wine-storage', [Controllers\Api\Frontend\MemberController::class, 'wineStorage']);
        Route::get('/member/referrals', [Controllers\Api\Frontend\MemberController::class, 'referrals']);
        Route::get('/member/share-token', [Controllers\Api\Frontend\MemberController::class, 'shareToken']);
        Route::get('/member/rebate-history', [Controllers\Api\Frontend\MemberController::class, 'rebateHistory']);

        // Booking Process
        Route::get('/booking/process', [Controllers\Api\Frontend\BookingProcessController::class, 'index']);
        Route::get('/booking/process/calendar', [Controllers\Api\Frontend\BookingProcessController::class, 'calendar']);
        Route::get('/booking/process/date-detail', [Controllers\Api\Frontend\BookingProcessController::class, 'dateDetail']);
        Route::get('/booking/process/time-slots', [Controllers\Api\Frontend\BookingProcessController::class, 'timeSlots']);
        Route::get('/booking/process/tables', [Controllers\Api\Frontend\BookingProcessController::class, 'tables']);
        Route::post('/booking/process/check-auto-select-enabled', [Controllers\Api\Frontend\BookingProcessController::class, 'checkAutoSelectEnabled']);
        Route::post('/booking/process/validate-tables', [Controllers\Api\Frontend\BookingProcessController::class, 'validateTables']);
        Route::post('/booking/process/confirm', [Controllers\Api\Frontend\BookingProcessController::class, 'confirm']);

        // Booking Management
        Route::get('/booking', [Controllers\Api\Frontend\BookingController::class, 'index']);
        Route::get('/booking/{bookingId}', [Controllers\Api\Frontend\BookingController::class, 'show']);
        Route::put('/booking/{bookingId}', [Controllers\Api\Frontend\BookingController::class, 'update']);
        Route::delete('/booking/{bookingId}', [Controllers\Api\Frontend\BookingController::class, 'destroy']);

        // 非會員訂位（受 Sanctum 保護；以 IP 計頻率限制，避免被腳本灌單轟炸 LINE / Telegram）
        Route::post('/booking/guest', [Controllers\Api\Frontend\GuestBookingController::class, 'store'])
            ->middleware('throttle:10,1');
    });

    // 身分驗證（token 換取、當前使用者、登出）
    Route::any('/auth/token', [Controllers\Api\Frontend\FrontendAuthController::class, 'token']);
});

