<?php

namespace App\Http\Controllers\Api\Tenancy;

use App\Enums\BotMenu\BotMenuStatusEnum;
use App\Enums\BotMenu\BotMenuTypeEnum;
use App\Enums\ChannelPlatformEnum;
use App\Http\Controllers\Controller;
use App\Repositories\BotMenuRepository;
use App\Services\BotMenu\LineBotMenuService;
use App\Services\BotMenuService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Response;
use Prettus\Validator\Contracts\ValidatorInterface;
use Prettus\Validator\LaravelValidator;

class BotMenuController extends Controller
{
    public function __construct(protected BotMenuService $botMenuService, protected LineBotMenuService $lineBotMenuService, protected BotMenuRepository $botMenuRepository, protected LaravelValidator $validator)
    {
        $this->validator
            ->setRules([
                'parent_id'     => 'nullable',
                'platform'      => 'required|string|in:' . collect(array_column(ChannelPlatformEnum::cases(), 'value'))->implode(','),
                'type'          => 'required|string|in:' . collect(array_column(BotMenuTypeEnum::cases(), 'value'))->implode(','),
                'name'          => 'required|max:20|string',
                'starts_at'     => 'nullable',
                'ends_at'       => 'nullable',
                'is_draft'      => 'nullable|boolean',
                // ! 以下為 Meta 資料 !
                'card_tier'     => 'nullable|string',
                // LINE
                // 'image'         => 'required_if:platform,LINE|required_if:type,normal,period|string',
                // 'chat_bar_text' => 'required_if:platform,LINE|required_if:type,normal,period|string',
                // 'selected'      => 'required_if:platform,LINE|required_if:type,normal,period|boolean',
                // 'size'          => 'required_if:platform,LINE|required_if:type,normal,period|string|in:compact,large',
                // 'areas'         => 'nullable|array',
                // Telegram
                // 'commands'      => 'required_if:platform,TELEGRAM|array',
            ])
            ->setMessages([
                //
            ])
            ->setAttributes([
                //
            ]);
    }

    /**
     * 驗證器
     */
    public function validator(Request $request, string $platform)
    {
        if ($request->input('type') === 'group') return [];

        switch (ChannelPlatformEnum::tryFrom($platform)) {
            case ChannelPlatformEnum::Line官方帳號:
                $attributes = $request->validate([
                    'image'         => 'required_if:platform,LINE|string',
                    'chat_bar_text' => 'required_if:platform,LINE|string',
                    'selected'      => 'required_if:platform,LINE|boolean',
                    'size'          => 'required_if:platform,LINE|string|in:compact,large',
                    'areas'         => 'nullable|array',
                ]);
                return $attributes;
            case ChannelPlatformEnum::Telegram:
                $attributes = $request->validate([
                    'commands'      => 'required_if:platform,TELEGRAM|array',
                ]);
                return $attributes;
            default:
                return [];
        }
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $attributes = $request->validate([
            'platform'  => 'required|string|in:' . collect(array_column(ChannelPlatformEnum::cases(), 'value'))->implode(','),
            'type'      => 'nullable|string',
            'page'      => 'nullable|integer',
            'per_page'  => 'nullable|max:100|integer|multiple_of:5',
        ]);

        try {
            $data = $this->botMenuRepository
                ->with(['channels', 'members'])
                ->when(isset($attributes['type']), fn ($query) => $query->where('type', $attributes['type']), fn ($query) => $query->whereNot('type', 'group'))
                ->where('platform', $attributes['platform'])
                ->orderByRaw("CASE WHEN is_default = true THEN 0 ELSE 1 END")
                ->orderBy('created_at')
                ->paginate($attributes['per_page'] ?? null);

            return \Illuminate\Http\Resources\Json\JsonResource::collection($data);
        } catch (\Exception $e) {
            return Response::make(['message' => $e->getMessage() ?: '請聯絡管理員'], 400);
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $attributes = $request->validate($this->validator->getRules(ValidatorInterface::RULE_CREATE));

        $attributes = array_merge($attributes, $this->validator($request, $attributes['platform']));

        try {
            DB::beginTransaction();

            $record = $this->lineBotMenuService->saveLineMenu($attributes, isDraft: $attributes['is_draft'] ?? false);

            DB::commit();

            return Response::make(['message' => '新增成功', 'data' => $record], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return Response::make(['message' => $e->getMessage() ?: '請聯絡管理員'], 400);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(Request $request, $id)
    {
        $attributes = $request->validate([
            //
        ]);

        try {
            $record = $this->botMenuRepository->findOrFail($id);

            $data = array_merge($record->attributesToArray(), $record->getMeta()->toArray());

            return Response::make(['message' => '查詢成功', 'data' => $data], 201);
        } catch (ModelNotFoundException $e) {
            return Response::make(['message' => '找無此資料'], 404);
        } catch (\Exception $e) {
            return Response::make(['message' => $e->getMessage() ?: '請聯絡管理員'], 400);
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $attributes = $request->validate($this->validator->setId($id)->getRules(ValidatorInterface::RULE_UPDATE));

        $attributes = array_merge($attributes, $this->validator($request, $attributes['platform']));

        try {
            DB::beginTransaction();

            $record = $this->lineBotMenuService->saveLineMenu($attributes, $id, isDraft: $attributes['is_draft'] ?? false);

            $data = $record->toArray();

            DB::commit();

            return Response::make(['message' => '更新成功', 'data' => $data], 200);
        } catch (ModelNotFoundException $e) {
            DB::rollBack();
            return Response::make(['message' => '找無此資料'], 404);
        } catch (\Exception $e) {
            DB::rollBack();
            return Response::make(['message' => $e->getMessage() ?: '請聯絡管理員'], 400);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, $id)
    {
        $attributes = $request->validate([
            //
        ]);

        try {
            DB::beginTransaction();

            $menu = $this->botMenuRepository->findOrFail($id);

            if ($menu->type !== BotMenuTypeEnum::群組選單 && !in_array($menu->status, [BotMenuStatusEnum::已結束, BotMenuStatusEnum::草稿])) {
                throw new \Exception('僅能刪除已結束或草稿狀態的選單');
            }

            if ($menu->type === BotMenuTypeEnum::群組選單 && $menu->children()->count() > 0) {
                throw new \Exception('請先刪除子選單');
            }

            $record = $this->botMenuRepository->delete($id);

            DB::commit();

            return Response::make(['message' => '刪除成功'], 200);
        } catch (ModelNotFoundException $e) {
            DB::rollBack();
            return Response::make(['message' => '找無此資料'], 404);
        } catch (\Exception $e) {
            DB::rollBack();
            return Response::make(['message' => $e->getMessage() ?: '請聯絡管理員'], 400);
        }
    }

    public function options(Request $request)
    {
        $attributes = $request->validate([
            'self_id'   => 'nullable|string',
            'parent_id' => 'nullable|string',
            'platform'  => 'required|string|in:' . collect(array_column(ChannelPlatformEnum::cases(), 'value'))->implode(','),
            'type'      => 'nullable|string',
        ]);

        try {
            DB::beginTransaction();

            $record = $this->botMenuRepository
                ->with(['channels', 'members', 'metas'])
                ->when(array_key_exists('parent_id', $attributes), fn ($query) => $query->where('parent_id', $attributes['parent_id']))
                ->when(array_key_exists('type', $attributes), fn ($query) => $query->where('type', $attributes['type']), fn ($query) => $query->whereNot('type', 'group'))
                ->when(isset($attributes['self_id']), fn ($query) => $query->whereNot('id', $attributes['self_id']))
                ->where('platform', $attributes['platform'])
                ->orderByRaw("CASE WHEN is_default = true THEN 0 ELSE 1 END")
                ->orderBy('created_at')
                ->get();

            $cardTierLabels = $this->fetchCardTierLabels();

            $data = $record->map(function ($item) use ($cardTierLabels) {
                $meta = $item->getMeta()->toArray();
                if (array_key_exists('card_tier', $meta)) {
                    $meta['card_tier_label'] = $cardTierLabels[$meta['card_tier']] ?? $meta['card_tier'];
                }
                return $item->toArray() + [
                    'meta_data' => $meta,
                ];
            });

            DB::commit();

            return Response::make(['message' => '查詢成功', 'data' => $data], 200);
        } catch (ModelNotFoundException $e) {
            DB::rollBack();
            return Response::make(['message' => '找無此資料'], 404);
        } catch (\Exception $e) {
            DB::rollBack();
            return Response::make(['message' => $e->getMessage() ?: '請聯絡管理員'], 400);
        }
    }

    public function pause(Request $request, $id)
    {
        $attributes = $request->validate([
            //
        ]);

        try {
            DB::beginTransaction();

            $record = $this->lineBotMenuService->stopLineBotMenu($id, true);

            $data = $record->toArray();

            DB::commit();

            return Response::make(['message' => '暫停成功', 'data' => $data], 200);
        } catch (ModelNotFoundException $e) {
            DB::rollBack();
            return Response::make(['message' => '找無此資料'], 404);
        } catch (\Exception $e) {
            DB::rollBack();
            return Response::make(['message' => $e->getMessage() ?: '請聯絡管理員'], 400);
        }
    }

    public function assign(Request $request, $id)
    {
        $attributes = $request->validate([
            'member_id' => 'required|string',
        ]);

        try {
            DB::beginTransaction();

            $record = $this->lineBotMenuService->updateLineMenuMebmer($id, $attributes['member_id'], 'assign');

            DB::commit();

            return Response::make(['message' => '暫停成功', 'data' => $record ?? 0], 200);
        } catch (ModelNotFoundException $e) {
            DB::rollBack();
            return Response::make(['message' => '找無此資料'], 404);
        } catch (\Exception $e) {
            DB::rollBack();
            return Response::make(['message' => $e->getMessage() ?: '請聯絡管理員'], 400);
        }
    }

    public function unassign(Request $request, $id)
    {
        $attributes = $request->validate([
            'member_id' => 'required|string',
        ]);

        try {
            DB::beginTransaction();

            $record = $this->lineBotMenuService->updateLineMenuMebmer($id, $attributes['member_id'], 'unassign');

            DB::commit();

            return Response::make(['message' => '暫停成功', 'data' => $record ?? 0], 200);
        } catch (ModelNotFoundException $e) {
            DB::rollBack();
            return Response::make(['message' => '找無此資料'], 404);
        } catch (\Exception $e) {
            DB::rollBack();
            return Response::make(['message' => $e->getMessage() ?: '請聯絡管理員'], 400);
        }
    }

    /**
     * 與 BotMemberController::cardTypeOptions 同一來源，取得 tier => name 對照
     */
    private function fetchCardTierLabels(): array
    {
        if (!$baseUrl = config('services.sololive.url')) return [];
        $client = Http::baseUrl($baseUrl)->withToken(config('services.sololive.token'));
        $lineUserId = env('DEV_LINE_UUID', Auth::guard('sanctum')->user()->platform_user_id);

        try {
            $response = $client->get('/api/external/member/card-types', [
                'line_user_id' => $lineUserId,
            ]);

            if (!$response->successful()) {
                return [];
            }

            $payload = $response->json();
            $list = $payload['data']['data'] ?? $payload['data'] ?? [];

            if (!is_array($list)) {
                return [];
            }

            $labels = [];
            foreach ($list as $item) {
                $tier = $item['tier'] ?? null;
                $name = $item['name'] ?? $tier;
                if ($tier !== null) {
                    $labels[$tier] = $name;
                }
            }

            return $labels;
        } catch (RequestException $e) {
            return [];
        }
    }
}
