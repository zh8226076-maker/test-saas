<?php

namespace App\Http\Controllers\Api\Frontend;

use App\Http\Controllers\Controller;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;

class BookingProcessController extends Controller
{
    protected $client;

    protected $lineUserId;

    public function __construct()
    {
        $this->client = Http::baseUrl(config('services.sololive.url'))->withToken(config('services.sololive.token'));

        $this->lineUserId = env('DEV_LINE_UUID', Auth::guard('sanctum')->user()->platform_user_id);
    }

    /**
     * 訂位檢查會員資格 (Booking Process Index)
     */
    public function index(Request $request)
    {
        try {
            $response = $this->client->get('/api/line-bot/booking/homepage', [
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
                'data'      => $response->json(),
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
     * 查詢月曆 (可預約日期)
     */
    public function calendar(Request $request)
    {
        $attributes = $request->validate([
            'year' => 'required|integer',
            'month' => 'required|integer',
        ], [], [
            'year' => '年份',
            'month' => '月份',
        ]);

        try {
            $response = $this->client->get('/api/line-bot/booking/calendar', [
                'line_user_id' => $this->lineUserId,
                'year' => $attributes['year'],
                'month' => $attributes['month'],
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
     * 查詢單日詳細資訊 (Date Detail)
     */
    public function dateDetail(Request $request)
    {
        $attributes = $request->validate([
            'date' => 'required|date',
        ], [], [
            'date' => '日期',
        ]);

        try {
            $response = $this->client->get('/api/line-bot/booking/date-detail', [
                'line_user_id' => $this->lineUserId,
                'date' => $attributes['date'],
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
     * 查詢時段 (Time Slots)
     */
    public function timeSlots(Request $request)
    {
        $attributes = $request->validate([
            'date' => 'required|date',
            'party_size' => 'nullable|integer',
        ], [], [
            'date' => '日期',
            'party_size' => '人數',
        ]);

        try {
            $response = $this->client->get('/api/line-bot/booking/time-slots', [
                'line_user_id' => $this->lineUserId,
                'date' => $attributes['date'],
                'party_size' => $attributes['party_size'] ?? null,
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
     * 查詢包廂 (Tables)
     */
    public function tables(Request $request)
    {
        $attributes = $request->validate([
            'date' => 'required|date',
            'time' => 'required|string',
            'people' => 'required|integer',
            'booking_id' => 'nullable|string',
        ], [], [
            'date' => '日期',
            'time' => '時間',
            'people' => '人數',
            'booking_id' => '訂位 ID',
        ]);

        try {
            $response = $this->client->get('/api/line-bot/booking/tables', [
                'line_user_id' => $this->lineUserId,
                'date' => $attributes['date'],
                'start_time' => $attributes['time'] ?? null,
                'party_size' => $attributes['people'] ?? null,
                'booking_id' => $attributes['booking_id'] ?? null,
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
     * 檢查電腦選位按鈕 (Check Auto-Select Enabled)
     */
    public function checkAutoSelectEnabled(Request $request)
    {
        $attributes = $request->validate([
            'party_size' => 'required|integer',
            'table_ids' => 'required|array',
        ], [], [
            'party_size' => '人數',
            'table_ids' => '包廂',
        ]);

        try {
            $response = $this->client->get('/api/line-bot/booking/check-auto-select-enabled', [
                'line_user_id' => $this->lineUserId,
                'party_size' => $attributes['party_size'],
                'selected_table_ids' => $attributes['table_ids'],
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
     * 驗證包廂 (Validate Tables)
     */
    public function validateTables(Request $request)
    {
        $attributes = $request->validate([
            'table_ids' => 'required|array',
            'people' => 'required|integer',
        ], [], [
            'table_ids' => '包廂',
            'people' => '人數',
        ]);

        try {
            $response = $this->client->post('/api/line-bot/booking/validate-tables', [
                'line_user_id' => $this->lineUserId,
                'table_ids' => $attributes['table_ids'],
                'party_size' => $attributes['people'],
            ]);

            if (!$response->successful()) {
                return response()->json([
                    'message'   => $response->json()['message'] ?? "error",
                    'data'      => $response->json()['errors'] ?? [],
                    'http_code' => 500,
                ], 500);
            }

            return response()->json([
                'valid'     => $response->json('valid'),
                'status'    => $response->json('status'),
                'message'   => $response->json('message') ?? "success",
                'data'      => $response->json('validation_details'),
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
     * 確認訂位 (Confirm)
     */
    public function confirm(Request $request)
    {
        $attributes = $request->validate([
            'date' => 'required|date',
            'people' => 'required|integer',
            'slot_id' => 'required|string',
            'table_ids' => 'required|array',
            'note' => 'nullable|string',
            'preferred_time' => 'nullable|date_format:H:i',
        ], [], [
            'date' => '日期',
            'people' => '人數',
            'slot_id' => '時段',
            'table_ids' => '包廂',
            'note' => '備註',
            'preferred_time' => '時間',
        ]);

        try {
            $response = $this->client->post('/api/line-bot/booking/confirm', [
                'line_user_id' => $this->lineUserId,
                'date' => $attributes['date'],
                'time_slot_id' => $attributes['slot_id'],
                'party_size' => $attributes['people'],
                'table_ids' => $attributes['table_ids'],
                'note' => $attributes['note'] ?? null,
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
}
