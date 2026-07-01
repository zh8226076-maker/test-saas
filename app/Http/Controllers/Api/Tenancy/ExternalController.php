<?php

namespace App\Http\Controllers\Api\Tenancy;

use App\Enums\BotBroadcast\BotBroadcastStatusEnum;
use App\Enums\BotMember\BotMemberMetaKeyEnum;
use App\Http\Controllers\Controller;
use App\Models\BotMember;
use App\Models\BotChannel;
use App\Models\BotTemplate;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Response;
use App\Repositories\BotMemberRepository;
use App\Repositories\BotBroadcastRepository;
use App\Services\BotMenu\LineBotMenuService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Log;

class ExternalController extends Controller
{
    protected $client;

    public function __construct(
        protected BotMemberRepository $botMemberRepository,
        protected BotBroadcastRepository $botBroadcastRepository,
        protected LineBotMenuService $lineBotMenuService
    ) {
        $this->client = Http::baseUrl(config('services.sololive.url'))->withToken(config('services.sololive.token'));
    }

    /**
     * 掃描 QR Code
     */
    public function scanQrcode(Request $request)
    {
        $attributes = $request->validate([
            'qrcode'        => 'required|string',
            'guest_name'    => 'nullable|string',
        ], [], [
            'qrcode'        => 'QRCode',
            'guest_name'    => '客人姓名',
        ]);

        try {
            $response = $this->client->post('/api/line-bot/booking/decrypt-uuid', [
                'encrypted_uuid' => $attributes['qrcode'],
            ]);

            if (!$response->successful()) {
                return response()->json([
                    'message'   => $response->json()['message'] ?? "error",
                    'data'      => $response->json()['errors'] ?? [],
                    'http_code' => 500,
                ], 500);
            }

            $responseData = $response->json()['line_user_id'];

            // 如果返回的是序列化字串，反序列化後提取 line_user_id
            if (is_string($responseData) && preg_match('/^a:\d+:/', $responseData)) {
                $unserialized = @unserialize($responseData);
                if ($unserialized !== false && is_array($unserialized)) {
                    $lineUserId = $unserialized['line_user_id'] ?? null;
                } else {
                    $lineUserId = $responseData; // 如果反序列化失敗，使用原始值
                }
            } else {
                $lineUserId = $responseData;
            }

            if (!$lineUserId) {
                return response()->json([
                    'message'   => '無法取得 line_user_id',
                    'data'      => [],
                    'http_code' => 500,
                ], 500);
            }

            $response = $this->client->post('/api/line-bot/booking/invitation/scan', [
                'line_user_id' => $lineUserId,
                'token' => $attributes['qrcode'],
                'guest_name' => $attributes['guest_name'] ?? "訪客姓名",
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
     * 新增推播
     */
    public function createBroadcast(Request $request)
    {
        $attributes = $request->validate([
            'line_user_id'      => 'required|string',
            'channel_id'        => 'nullable|string',
            'broad_message'     => 'nullable|string',
            'broad_images'      => 'nullable|array|max:4',
            'template_handle'   => 'nullable|string',
            'params'            => 'nullable|array',
        ], [], [
            'line_user_id'  => 'LINE使用者',
            'channel_id'    => 'LINE頻道',
            'broad_message' => '推播訊息',
        ]);

        try {
            $member = BotMember::query()
                ->where('platform_user_id', $attributes['line_user_id'])
                ->when(isset($attributes['channel_id']), fn ($query) => $query->where('channel_id', $attributes['channel_id']))
                ->firstOrFail();

            if (isset($attributes['template_handle'])) {
                $template = BotTemplate::where('handle', $attributes['template_handle'])->firstOrFail();

                $params = $attributes['params'] ?? [];

                $member->notify(new \App\Notifications\MemberPushMessageNotification($template->eventMessages, $template, $params));
            } else {
                $member->notify(new \App\Notifications\LineTextBroadcastNotification(text: $attributes['broad_message'], images: $attributes['broad_images'] ?? [], senderName: '系統通知'));
            }

            return Response::make([
                'success' => true,
                'message' => '推播已發送',
            ], 201);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return Response::make([
                'success' => false,
                'message' => '驗證失敗',
                'errors'  => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            return Response::make([
                'success' => false,
                'message' => $e->getMessage() ?: '請聯絡管理員',
            ], 400);
        }
    }

    /**
     * 取得會員 LINE 個人資料（display_name + picture_url）
     *
     * 純查 BotMember by platform_user_id，不額外呼叫 sololive。
     * 用途：sololive 訂位寫入時同步暱稱、未來其他需要 LINE 暱稱的場景。
     */
    public function getMemberProfile(Request $request, $lineUserId)
    {
        $attributes = $request->validate([
            'channel_id' => 'nullable|string',
        ], [], [
            'channel_id' => 'LINE頻道',
        ]);

        $member = BotMember::query()
            ->where('platform_user_id', $lineUserId)
            ->when(
                isset($attributes['channel_id']),
                fn ($query) => $query->where('channel_id', $attributes['channel_id'])
            )
            ->first();

        if (! $member) {
            return response()->json([
                'message' => '找不到對應的 LINE 會員',
                'data'    => null,
            ], 404);
        }

        return response()->json([
            'message' => 'success',
            'data'    => [
                'line_user_id' => $member->platform_user_id,
                'display_name' => $member->name,
                'picture_url'  => $member->picture_url,
            ],
        ], 200);
    }

    /**
     * 取得會員詳細資料
     */
    public function getMemberDetail(Request $request, $lineUserId)
    {
        $attributes = $request->validate([
            'channel_id'    => 'nullable|string',
        ], [], [
            'channel_id'    => 'LINE頻道',
        ]);

        try {
            $response = $this->client->post('/api/line-bot/auth/referral-code', [
                'line_user_id' => $lineUserId,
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

            $member = BotMember::query()
                ->where('platform_user_id', $lineUserId)
                ->when(isset($attributes['channel_id']), fn ($query) => $query->where('channel_id', $attributes['channel_id']))
                ->firstOrFail();

            return response()->json([
                'message'   => $response->json()['message'] ?? "success",
                'data'      => [
                    'line_user_id'  => $lineUserId,
                    'channel_id'    => $member->channel->id,
                    'channel_liff'  => $member->channel->liff_webview,
                    'referral_code' => $referralCode,
                    'nfc_card'      => $nfcCard,
                    'share_url'     => "https://liff.line.me/{$member->channel->liff_webview}?route=apply&liffId={$member->channel->liff_webview}&nfcCard={$nfcCard}",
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
     * 更新會員等級
     */
    public function updateMemberCardTier(Request $request, $lineUserId)
    {
        $attributes = $request->validate([
            'channel_id'    => 'nullable|string',
            'card_tier'     => 'required|string',
        ], [], [
            'channel_id'    => 'LINE頻道',
            'card_tier'     => '會員等級',
        ]);

        try {
            DB::beginTransaction();

            $member = $this->botMemberRepository
                ->when(isset($attributes['channel_id']), fn ($query) => $query->where('channel_id', $attributes['channel_id']))
                ->where('platform_user_id', $lineUserId)
                ->firstOrFail();

            $member->setMeta(BotMemberMetaKeyEnum::會員等級->value, $attributes['card_tier']);

            $member->save();

            DB::commit();

            try {
                $menu = $this->lineBotMenuService->getLineMenuByCardTier($attributes['card_tier'] ?? null);

                if ($member->menus->count() > 0) $this->lineBotMenuService->updateLineMenuMebmer($member->menus->first()->getKey(), $member->getKey(), 'unassign');

                if ($menu) $this->lineBotMenuService->updateLineMenuMebmer($menu->getKey(), $member->getKey(), 'assign');
            } catch (\Exception $e) {
                return Response::make(['message' => '選單更新失敗'], 400);
            }

            return Response::make(['message' => '更新成功', 'data' => $member], 200);
        } catch (ModelNotFoundException $e) {
            DB::rollBack();
            return Response::make(['message' => '找無此資料'], 404);
        } catch (\Exception $e) {
            DB::rollBack();
            return Response::make(['message' => $e->getMessage() ?: '請聯絡管理員'], 400);
        }
    }

    /**
     * 取得渠道列表
     */
    public function getChannelList(Request $request)
    {
        try {
            $channels = BotChannel::all();

            $data = $channels->map(function ($channel) {
                return array_merge($channel->attributesToArray(), $channel->getMeta()->toArray());
            });

            return response()->json([
                'message'   => "success",
                'data'      => $data,
                'http_code' => 200,
            ], 200);
        } catch (ModelNotFoundException $e) {
            return response()->json([
                'message'   => "error",
                'data'      => [],
                'http_code' => 404,
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'message'   => $e->getMessage() ?? "error",
                'data'      => [],
                'http_code' => 500,
            ], 500);
        }
    }

    /**
     * 取得渠道詳細資料
     */
    public function getChannelDetail(Request $request, $channelId)
    {
        try {
            $record = BotChannel::where('id', $channelId)->firstOrFail();

            $meta = $record->getMeta();

            $data = array_merge($record->attributesToArray(), $meta->toArray());

            return response()->json([
                'message'   => "success",
                'data'      => $data,
                'http_code' => 200,
            ], 200);
        } catch (ModelNotFoundException $e) {
            return response()->json([
                'message'   => "error",
                'data'      => [],
                'http_code' => 404,
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'message'   => $e->getMessage() ?? "error",
                'data'      => [],
                'http_code' => 500,
            ], 500);
        }
    }
}
