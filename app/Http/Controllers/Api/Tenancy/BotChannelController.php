<?php

namespace App\Http\Controllers\Api\Tenancy;

use App\Enums\ChannelPlatformEnum;
use App\Http\Controllers\Controller;
use App\Models\SyncMemberPending;
use App\Repositories\BotChannelRepository;
use App\Services\BotChannelService;
use App\Services\BotMemberService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Response;
use Prettus\Validator\Contracts\ValidatorInterface;
use Prettus\Validator\LaravelValidator;

class BotChannelController extends Controller
{
    public function __construct(protected BotChannelRepository $botChannelRepository, protected BotChannelService $botChannelService, protected BotMemberService $botMemberService, protected LaravelValidator $validator)
    {
        $this->validator
            ->setRules([
                ValidatorInterface::RULE_CREATE => [
                    'platform'              => 'required|string|in:' . collect(array_column(ChannelPlatformEnum::cases(), 'value'))->implode(','),
                    // Line 驗證
                    'channel_id'            => 'required_if:platform,LINE|string|unique:bot_channels_meta,value,null,bot_channel_id,key,channel_id',
                    'channel_secret'        => 'required_if:platform,LINE|string|unique:bot_channels_meta,value,null,bot_channel_id,key,channel_secret',
                    'channel_access_token'  => 'required_if:platform,LINE|string|unique:bot_channels_meta,value,null,bot_channel_id,key,channel_access_token',
                    'client_id'             => 'nullable|string',
                    'client_secret'         => 'nullable|string',
                    // Telegram 驗證
                    'access_token'          => 'required_if:platform,TELEGRAM|string|unique:bot_channels_meta,value,null,bot_channel_id,key,access_token',
                ],
                ValidatorInterface::RULE_UPDATE => [
                    'platform'              => 'required|string|in:' . collect(array_column(ChannelPlatformEnum::cases(), 'value'))->implode(','),
                    // Line 驗證
                    'channel_id'            => 'required_if:platform,LINE|string|unique:bot_channels_meta,value,null,bot_channel_id,key,channel_id',
                    'channel_secret'        => 'required_if:platform,LINE|string|unique:bot_channels_meta,value,null,bot_channel_id,key,channel_secret',
                    'channel_access_token'  => 'required_if:platform,LINE|string|unique:bot_channels_meta,value,null,bot_channel_id,key,channel_access_token',
                    'client_id'             => 'nullable|string',
                    'client_secret'         => 'nullable|string',
                    // Telegram 驗證
                    'access_token'          => 'required_if:platform,TELEGRAM|string|unique:bot_channels_meta,value,null,bot_channel_id,key,access_token',
                ],
            ])
            ->setMessages([
                //
            ])
            ->setAttributes([
                'channel_id' => 'Channel ID',
                'channel_secret' => 'Channel Secret',
                'channel_access_token' => 'Channel Access Token',
            ]);
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $attributes = $request->validate([
            'page'      => 'nullable|integer',
            'per_page'  => 'nullable|max:100|integer|multiple_of:5',
        ]);

        try {
            $data = $this->botChannelRepository
                ->orderByRaw("
                    CASE platform
                        WHEN 'LINE' THEN 1
                        WHEN 'FACEBOOK' THEN 2
                        WHEN 'INSTAGRAM' THEN 3
                        WHEN 'TELEGRAM' THEN 4
                        ELSE 5
                    END
                ")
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
        $attributes = $request->validate($this->validator->getRules(ValidatorInterface::RULE_CREATE), $this->validator->getMessages(), $this->validator->getAttributes());

        try {
            DB::beginTransaction();

            $record = $this->botChannelService->saveBotChannel($attributes);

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
            $record = $this->botChannelRepository->findOrFail($id);

            $meta = $record->getMeta();

            $data = array_merge($record->attributesToArray(), $meta->toArray());

            return Response::make($data, 200);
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
        $attributes = $request->validate($this->validator->setId($id)->getRules(ValidatorInterface::RULE_UPDATE), $this->validator->getMessages(), $this->validator->getAttributes());

        try {
            DB::beginTransaction();

            $record = $this->botChannelService->saveBotChannel($attributes, $id);

            DB::commit();

            return Response::make(['message' => '更新成功', 'data' => $record], 200);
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

            //
            $record = $this->botChannelRepository->findOrFail($id);

            //
            $data = $this->botChannelRepository->delete($id);

            DB::commit();

            return Response::make(['message' => '刪除成功', 'data' => $record], 200);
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
            'optional_fields' => 'nullable|string',
        ]);

        try {
            $record = $this->botChannelRepository->get();

            $data = $record->when(isset($attributes['optional_fields']), fn ($q) => $q->append(str($attributes['optional_fields'])->split('/[\s,]+/')->toArray()))->toArray();

            return Response::make(['data' => $data], 200);
        } catch (\Exception $e) {
            DB::rollBack();
            return Response::make(['message' => $e->getMessage() ?: '請聯絡管理員'], 400);
        }
    }

    public function authorize(Request $request)
    {
        $attributes = $request->validate([
            'platform'      => 'required|string|in:' . collect(array_column(ChannelPlatformEnum::cases(), 'value'))->implode(','),
            'access_token'  => 'required|string',
        ]);

        try {
            DB::beginTransaction();

            $this->botChannelService->authorize($attributes['platform'], $attributes['access_token']);

            DB::commit();

            return Response::make(['message' => '設定成功'], 200);
        } catch (\Exception $e) {
            DB::rollBack();
            return Response::make(['message' => $e->getMessage() ?: '請聯絡管理員'], 400);
        }
    }

    public function status(Request $request, $id)
    {
        $attributes = $request->validate([
            'status' => 'required|string|in:active,inactive',
        ]);

        try {
            DB::beginTransaction();

            if ($attributes['status'] === 'active') $this->botChannelService->setConnect($id);

            else if ($attributes['status'] === 'inactive') $this->botChannelService->setDisconnect($id);

            DB::commit();

            $message = match ($attributes['status']) {
                'active' => '連結成功',
                'inactive' => '取消連結成功',
                default => '設定成功',
            };

            return Response::make(['message' => $message], 200);
        } catch (\Exception $e) {
            DB::rollBack();
            return Response::make(['message' => $e->getMessage() ?: '請聯絡管理員'], 400);
        }
    }

    /**
     * 同步渠道會員資料
     */
    public function syncMembers(Request $request, $id)
    {
        $attributes = $request->validate([
            //
        ]);

        try {
            DB::beginTransaction();

            // 獲取所有追蹤者 ID
            $followerIds = $this->botChannelService->getFollowerIds($id);

            foreach ($followerIds as $followerId) {
                $this->botMemberService->queueMemberSync($id, $followerId);
            }

            DB::commit();

            return Response::make(['message' => '已暫存 ' . count($followerIds) . ' 個會員資料，將由排程自動同步'], 200);
        } catch (ModelNotFoundException $e) {
            DB::rollBack();
            return Response::make(['message' => '找無此資料'], 404);
        } catch (\Exception $e) {
            DB::rollBack();
            return Response::make(['message' => $e->getMessage() ?: '請聯絡管理員'], 400);
        }
    }
}
