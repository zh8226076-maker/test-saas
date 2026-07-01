<?php

namespace App\Http\Controllers;

use App\Enums\ShortLinkTypeEnum;
use App\Models\BotMember;
use App\Models\ShortLink;
use App\Models\User;
use App\Services\ShortLinkService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Response;

class ShortLinkController extends Controller
{
    public function __construct(protected ShortLinkService $shortLinkService)
    {
    }

    /**
     * 重導向到原始 URL
     */
    public function redirect(string $code)
    {
        try {
            $shortLink = $this->shortLinkService->getShortLinkByCode($code);

            // 檢查是否已過期
            if ($shortLink->isExpired()) {
                return Response::make(['message' => '此短連結已過期'], 410);
            }

            // 增加點擊次數
            $shortLink->incrementClicks();

            // 重導向到原始 URL
            return redirect($shortLink->original_url, 302);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return Response::make(['message' => '找不到此短連結'], 404);
        } catch (\Exception $e) {
            return Response::make(['message' => $e->getMessage() ?: '請聯絡管理員'], 400);
        }
    }

    /**
     * 建立短連結
     */
    public function store(Request $request)
    {
        $attributes = $request->validate([
            'url' => 'required|url|max:2048',
            'short_code' => 'nullable|string|max:50|unique:short_links,short_code',
            'type' => 'nullable|string|in:' . collect(array_column(ShortLinkTypeEnum::cases(), 'value'))->implode(','),
            'expires_at' => 'nullable|date|after:now',
            'member_id' => 'nullable|string', // 可選的 member_id
        ]);

        try {
            $creator = null;

            // 如果提供了 member_id，查找 BotMember；否則使用當前登入的 User
            if (isset($attributes['member_id'])) {
                $creator = BotMember::find($attributes['member_id']);
                if (!$creator) {
                    return Response::make(['message' => '找不到指定的會員'], 404);
                }
            } elseif (auth()->check()) {
                $creator = auth()->user();
            }

            $result = $this->shortLinkService->createShortLink($attributes, $creator);

            $shortLink = $result['short_link'];
            $isExisting = $result['is_existing'];

            $data = $this->shortLinkService->formatShortLinkData($shortLink);

            return Response::make([
                'message' => $isExisting ? '已存在相同的短連結' : '短連結建立成功',
                'data' => $data,
            ], $isExisting ? 200 : 201);
        } catch (\Exception $e) {
            return Response::make(['message' => $e->getMessage() ?: '請聯絡管理員'], 400);
        }
    }

    /**
     * 獲取短連結資訊
     */
    public function show(string $code)
    {
        try {
            $shortLink = $this->shortLinkService->getShortLinkByCode($code);

            $data = $this->shortLinkService->formatShortLinkData($shortLink);

            return Response::make([
                'data' => $data,
            ], 200);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return Response::make(['message' => '找不到此短連結'], 404);
        } catch (\Exception $e) {
            return Response::make(['message' => $e->getMessage() ?: '請聯絡管理員'], 400);
        }
    }
}
