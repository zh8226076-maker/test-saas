<?php

namespace App\Http\Controllers\Api\Frontend;

use App\Http\Controllers\Controller;
use App\Models\BotChannel;
use App\Models\BotMember;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;

class MemberController extends Controller
{
    protected $client;

    protected $lineUserId;

    public function __construct()
    {
        $this->client = Http::baseUrl(config('services.sololive.url'))->withToken(config('services.sololive.token'));

        $this->lineUserId = env('DEV_LINE_UUID', Auth::guard('sanctum')->user()->platform_user_id);
    }

    /**
     * 提交會員申請
     */
    public function apply(Request $request)
    {
        $attributes = $request->validate([
            'line_display_name'   => 'required|string',
            'name'                => 'required|string',
            'phone'               => 'required|string',
            'birthday'            => 'required|date',
            'gender'              => 'required|in:male,female',
            'occupation_category' => 'nullable|string',
            'company_name'        => 'nullable|string',
            'job_title'           => 'nullable|string',
            'company_phone'       => 'nullable|string',
            'source'              => 'required|string',
            'referrer_code'       => 'nullable|string',
        ], [], [
            'line_display_name'   => '暱稱',
            'name'                => '真實姓名',
            'phone'               => '聯絡電話',
            'birthday'            => '出生年月日',
            'gender'              => '性別',
            'occupation_category' => '職業',
            'company_name'        => '公司名稱',
            'job_title'           => '職稱',
            'company_phone'       => '公司電話',
            'source'              => 'IG 帳號 或 臉書名稱',
            'referrer_code'       => '推薦人卡號',
        ]);

        try {
            $response = $this->client->post('/api/external/member/apply', [
                'line_user_id'        => $this->lineUserId,
                'line_display_name'   => $attributes['line_display_name'] ?? null,
                'name'                => $attributes['name'] ?? null,
                'phone'               => $attributes['phone'] ?? null,
                'birthday'            => $attributes['birthday'] ?? null,
                'gender'              => $attributes['gender'] ?? null,
                'occupation_category' => $attributes['occupation_category'] ?? '企業主管',
                'company_name'        => $attributes['company_name'] ?? '測試科技公司',
                'job_title'           => $attributes['job_title'] ?? '經理',
                'company_phone'       => $attributes['company_phone'] ?? '02-12345678',
                'social_media'        => $attributes['source'] ?? null,
                'referrer_code'       => $attributes['referrer_code'] ?? null,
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
                'data'      => $response->json()['data'] ?? [],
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
     * 新會員申請狀態 (Member Apply Status)
     */
    public function applyStatus(Request $request)
    {
        try {
            $response = $this->client->get('/api/external/member/apply-status', [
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
     * 會員卡號驗證 (Varify Activate Card)
     */
    public function varifyActivateCard(Request $request)
    {
        $attributes = $request->validate([
            'card_type'   => 'required|string|in:gold,black,platinum',
            'card_number' => 'required|string',
        ], [], [
            'card_type'   => '卡別',
            'card_number' => '卡號',
        ]);

        try {
            $response = $this->client->post('/api/line-bot/registration/verify-activation-card', [
                'card_type'   => $attributes['card_type'],
                'card_number' => $attributes['card_number'],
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
                'message'   => 'Card bound successfully',
                'data'      => $response->json(),
                'http_code' => 200,
            ], 200);
        } catch (RequestException $e) {
            return response()->json([
                'message'   => $e->getMessage(),
                'data'      => [],
                'http_code' => 500,
            ], 500);
        }
    }

    /**
     * 卡片開通 (Activate Card)
     */
    public function activateCard(Request $request)
    {
        $attributes = $request->validate([
            'card_type'      => 'required|string',
            'card_number'    => 'required|string',
            'nickname'       => 'required|string',
            'birthday'       => 'nullable|date',
            'phone'          => 'nullable|string',
            'referrer'       => 'nullable|string',
            'image'     => 'nullable|file|image',
        ], [], [
            'card_type'      => '卡別',
            'card_number'    => '卡號',
            'nickname'       => '暱稱',
            'birthday'       => '生日',
            'phone'          => '手機',
            'referrer'       => '推薦人',
            'image'     => '卡片正面照片',
        ]);

        try {
            $payload = [
                'line_user_id'  => $this->lineUserId,
                'card_type'     => $attributes['card_type'],
                'card_number'   => $attributes['card_number'],
                'nickname'      => $attributes['nickname'],
                'birthday'      => $attributes['birthday'] ?? null,
                'phone'         => $attributes['phone'] ?? null,
                'referrer_name' => $attributes['referrer'] ?? null,
            ];

            // 全部用 attach 組成 multipart，再 post 不帶 body，圖片才會一併送出
            $http = $this->client->asMultipart();
            foreach ($payload as $key => $value) {
                if ($value !== null && $value !== '') {
                    $http = $http->attach($key, (string) $value);
                }
            }
            if ($request->hasFile('image')) {
                $file = $request->file('image');
                $http = $http->attach(
                    'image',
                    $file->get(),
                    $file->getClientOriginalName(),
                    ['Content-Type' => $file->getMimeType()]
                );
            }

            $response = $http->post('/api/line-bot/registration/activate-card');

            if (!$response->successful()) {
                return response()->json([
                    'message'   => $response->json()['message'] ?? "error",
                    'data'      => $response->json()['errors'] ?? [],
                    'http_code' => 500,
                ], 500);
            }

            return response()->json([
                'message'   => $response->json()['message'],
                'data'      => $response->json(),
                'http_code' => 200,
            ], 200);
        } catch (RequestException $e) {
            return response()->json([
                'message'   => $e->getMessage(),
                'data'      => [],
                'http_code' => 500,
            ], 500);
        }
    }

    /**
     * 查詢消費記錄 (Get Consumption Records)
     */
    public function consumptionMode(Request $request)
    {
        $startDate = $request->input('start_date', now()->subDays(30)->toDateString());
        $endDate   = $request->input('end_date', now()->toDateString());

        try {
            $response = $this->client->get('/api/external/member/consumption', [
                'line_user_id' => $this->lineUserId,
                'start_date'   => $startDate,
                'end_date'     => $endDate,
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
                'data'      => $response->json()['data'] ?? [],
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
     * 查詢送禮記錄 (Get Gift Records)
     */
    public function gifts(Request $request)
    {
        $startDate = $request->input('start_date', now()->subDays(30)->toDateString());
        $endDate   = $request->input('end_date', now()->toDateString());

        try {
            $response = $this->client->get('/api/external/member/gifts', [
                'line_user_id' => $this->lineUserId,
                'start_date'   => $startDate,
                'end_date'     => $endDate,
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
                'data'      => $response->json()['data'] ?? [],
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
     * 查詢寄酒清單 (Get Wine Storage)
     */
    public function wineStorage(Request $request)
    {
        try {
            $response = $this->client->get('/api/external/member/wine-storage', [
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
                'data'      => $response->json()['data'] ?? [],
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
     * 查詢好友關係圖 (Get Friend Relationship)
     */
    public function referrals(Request $request)
    {
        try {
            $response = $this->client->get('/api/line-bot/registration/members/referrals', [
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
                'data'      => $response->json('data') ?? [],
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
     * 查詢分享連結 (Get Share Token)
     */
    public function shareToken(Request $request)
    {
        try {
            $response = $this->client->post('/api/line-bot/auth/referral-code', [
                'line_user_id' => $this->lineUserId,
            ]);

            if (!$response->successful()) {
                return response()->json([
                    'message'   => $response->json()['message'] ?? "error",
                    'data'      => $response->json()['errors'] ?? [],
                    'http_code' => 500,
                ], 500);
            }

            $referralCode = $response->json()['referral_code'];

            $nfcCard = $response->json()['nfc_card_id'];

            $member = BotMember::where('platform_user_id', $this->lineUserId)->first();

            if (!$member) {
                return response()->json([
                    'message'   => "member not found",
                    'data'      => [],
                    'http_code' => 404,
                ], 404);
            }

            $channel = BotChannel::where('id', $member->channel_id)->first();

            if (!$channel) {
                return response()->json([
                    'message'   => "channel not found",
                    'data'      => [],
                    'http_code' => 404,
                ], 404);
            }

            return response()->json([
                'message'   => $response->json()['message'] ?? "success",
                'data'      => [
                    'referral_code' => $referralCode,
                    'nfc_card'      => $nfcCard,
                    'share_url'     => "https://liff.line.me/{$channel->liff_webview}?route=apply&liffId={$channel->liff_webview}&nfcCard={$nfcCard}",
                ],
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
     * 查詢會員回饋金資料 (Get Member Cashback)
     */
    public function rebateHistory(Request $request)
    {
        try {
            $response = $this->client->get('/api/external/member/rebate-history', [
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
                'data'      => $response->json()['data'] ?? [],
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
