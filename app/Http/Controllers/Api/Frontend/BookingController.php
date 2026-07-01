<?php

namespace App\Http\Controllers\Api\Frontend;

use App\Http\Controllers\Controller;
use App\Models\BotChannel;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\PngWriter;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;

class BookingController extends Controller
{
    protected $client;

    protected $lineUserId;

    public function __construct()
    {
        $this->client = Http::baseUrl(config('services.sololive.url'))->withToken(config('services.sololive.token'));

        $this->lineUserId = env('DEV_LINE_UUID', Auth::guard('sanctum')->user()->platform_user_id);
    }

    /**
     * 查詢訂位列表 (List)
     */
    public function index(Request $request)
    {
        $attributes = $request->validate([
            'status' => 'required|string|in:upcoming,history,cancelled',
        ], [], [
            'status' => '訂位狀態',
        ]);

        try {
            $response = $this->client->get('/api/line-bot/booking/list', [
                'line_user_id' => $this->lineUserId,
                'status' => $attributes['status'],
            ]);

            if (!$response->successful()) {
                return response()->json([
                    'message'   => $response->json()['message'] ?? "error",
                    'data'      => $response->json()['errors'] ?? [],
                    'http_code' => 500,
                ], 500);
            }

            return response()->json([
                'message'   => $response->json()['message'] ?? "success",
                'data'      => $response->json() ?? [],
                'http_code' => 200,
            ], 200);
        } catch (RequestException $e) {
            return response()->json([
                'message'   => $e->getMessage() ?? "error",
                'data'      => [],
                'http_code' => 500,
            ], 500);
        }
    }

    /**
     * 查詢訂位詳情 (Detail)
     */
    public function show(Request $request, $bookingId)
    {
        $attributes = $request->validate([
            'user_token' => 'nullable|string',
        ], [], [
            'user_token' => '用戶憑證',
        ]);

        try {
            $lineUserId = $this->resolveLineUserId($attributes['user_token'] ?? null) ?? $this->lineUserId;

            $response = $this->client->get("/api/line-bot/booking/{$bookingId}", [
                'line_user_id' => $lineUserId,
            ]);

            if (!$response->successful()) {
                return response()->json([
                    'message'   => $response->json()['message'] ?? 'error',
                    'data'      => $response->json()['errors'] ?? [],
                    'http_code' => 500,
                ], 500);
            }

            $data = $response->json() ?? [];

            $data['qrcode_url'] = $this->qrcodeStringToDataUri($bookingId, $lineUserId);

            $channel = BotChannel::first();

            $data['share_url'] =  $channel->getWebViewUrl('booking/qrcode', ['b' => $bookingId, 'u' => Crypt::encryptString($lineUserId)]);

            return response()->json([
                'message'   => $response->json()['message'] ?? 'success',
                'data'      => $data,
                'http_code' => 200,
            ], 200);
        } catch (RequestException $e) {
            return response()->json([
                'message'   => $e->getMessage() ?? "error",
                'data'      => [],
                'http_code' => 500,
            ], 500);
        }
    }

    /**
     * 修改訂位 (Update)
     */
    public function update(Request $request, $bookingId)
    {
        $attributes = $request->validate([
            'slot_id' => 'required|string',
            'people' => 'required|integer',
            'table_ids' => 'required|array',
            'preferred_time' => 'nullable|date_format:H:i',
        ], [], [
            'slot_id' => '時段',
            'people' => '人數',
            'preferred_time' => '偏好時間',
        ]);

        try {
            $response = $this->client->put("/api/line-bot/booking/{$bookingId}", [
                'line_user_id' => $this->lineUserId,
                'time_slot_id' => $attributes['slot_id'],
                'party_size' => $attributes['people'],
                'table_ids' => $attributes['table_ids'] ?? [],
                'note' => $attributes['note'] ?? "修改人數",
                'preferred_time' => $attributes['preferred_time'] ?? null,
            ]);

            if (!$response->successful()) {
                return response()->json([
                    'message'   => $response->json()['message'] ?? "error",
                    'data'      => $response->json()['errors'] ?? [],
                    'http_code' => 500,
                ], 500);
            }

            return response()->json([
                'message'   => $response->json()['message'] ?? "success",
                'data'      => $response->json('booking') ?? [],
                'http_code' => 200,
            ], 200);
        } catch (RequestException $e) {
            return response()->json([
                'message'   => $e->getMessage() ?? "error",
                'data'      => [],
                'http_code' => 500,
            ], 500);
        }
    }

    /**
     * 取消訂位 (Cancel)
     */
    public function destroy(Request $request, $bookingId)
    {
        try {
            $response = $this->client->delete("/api/line-bot/booking/{$bookingId}", [
                'line_user_id' => $this->lineUserId,
            ]);

            if (!$response->successful()) {
                return response()->json([
                    'message'   => $response->json()['message'] ?? "error",
                    'data'      => $response->json()['errors'] ?? [],
                    'http_code' => 500,
                ], 500);
            }

            return response()->json([
                'message'   => $response->json()['message'] ?? "success",
                'data'      => $response->json() ?? [],
                'http_code' => 200,
            ], 200);
        } catch (RequestException $e) {
            return response()->json([
                'message'   => $e->getMessage() ?? "error",
                'data'      => [],
                'http_code' => 500,
            ], 500);
        }
    }

    /**
     * 解析 line_user_id：有傳 user_token 則先解密，沒有則用預設 lineUserId
     * 前端可傳明文或後端 Crypt::encrypt($lineUserId) 產生的加密字串
     * Crypt::encrypt('123132132')
     */
    protected function resolveLineUserId(?string $userToken): string
    {
        if ($userToken === null || $userToken === '') {
            return $this->lineUserId;
        }

        try {
            return Crypt::decryptString($userToken);
        } catch (\Throwable) {
            return $userToken;
        }
    }

    /**
     * 將字串轉成 QR Code 圖片，回傳 Data URI（可直接用於 <img src="...">）
     */
    protected function qrcodeStringToDataUri(string $bookingId, string $lineUserId): string
    {
        $response = $this->client->get("/api/line-bot/booking/{$bookingId}/share-token", [
            'line_user_id' => $lineUserId,
        ]);

        if (!$response->successful()) throw new \Exception('Failed to get share token');

        $qrCode = new QrCode($response->json('token'));

        $writer = new PngWriter;

        $result = $writer->write($qrCode);

        return $result->getDataUri();
    }
}
