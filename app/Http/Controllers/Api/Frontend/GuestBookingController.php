<?php

namespace App\Http\Controllers\Api\Frontend;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * 中轉站：非會員訂位
 *
 * 前端 LIFF 帶 line_user_id + 訂位資料 →
 * 本 controller 透傳到 sololive `POST /api/line-bot/booking/guest`（需 Sanctum）。
 */
class GuestBookingController extends Controller
{
    protected PendingRequest $client;

    public function __construct()
    {
        $this->client = Http::baseUrl((string) config('services.sololive.url'))
            ->withToken((string) config('services.sololive.token'))
            ->acceptJson()
            ->timeout(10)
            ->connectTimeout(3);
    }

    public function store(Request $request): JsonResponse
    {
        $attr = $request->validate([
            // 前端 LIFF 取出後直接帶在 body；relay 不再從其他來源 fallback
            'line_user_id' => 'required|string|max:64',
            'name'         => 'required|string|max:255',
            'phone'        => 'required|string|max:50',
            'birthday'     => 'required|date',
            'booking_date' => 'required|date',
            'booking_time' => 'required|string|max:20',
            'party_size'   => 'required|integer|min:1|max:999',
        ], [], [
            'line_user_id' => 'LINE User ID',
            'name'         => '訂位大名',
            'phone'        => '聯絡電話',
            'birthday'     => '出生年月日',
            'booking_date' => '訂位日期',
            'booking_time' => '訂位時間',
            'party_size'   => '訂位人數',
        ]);

        try {
            $response = $this->client->post('/api/line-bot/booking/guest', $attr);
        } catch (\Throwable $e) {
            Log::error('relay → sololive 訂位呼叫失敗', [
                'error'        => $e->getMessage(),
                'line_user_id' => $attr['line_user_id'],
            ]);

            return response()->json([
                'success' => false,
                'message' => '訂位服務暫時無法使用，請稍後再試',
            ], 503);
        }

        // 把上游原始狀態碼一起轉回前端，避免 422 / 429 被當成 200
        $body = $response->json() ?? [
            'success' => false,
            'message' => '上游服務無有效回應',
        ];

        return response()->json($body, $response->status());
    }
}
