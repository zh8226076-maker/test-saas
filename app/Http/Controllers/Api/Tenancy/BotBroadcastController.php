<?php

namespace App\Http\Controllers\Api\Tenancy;

use App\Enums\BotBroadcast\BotBroadcastStatusEnum;
use App\Enums\EventMessage\EventMessageTypeEnum;
use App\Http\Controllers\Controller;
use App\Imports\BroadcastImport;
use App\Models\BotMember;
use App\Repositories\BotBroadcastRepository;
use App\Repositories\BotChannelRepository;
use App\Repositories\TagRepository;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Response;
use Maatwebsite\Excel\Facades\Excel;
use Prettus\Validator\Contracts\ValidatorInterface;
use Prettus\Validator\LaravelValidator;

class BotBroadcastController extends Controller
{
    public function __construct(
        protected BotBroadcastRepository $botBroadcastRepository,
        protected BotChannelRepository $botChannelRepository,
        protected TagRepository $tagRepository,
        protected LaravelValidator $validator
    )
    {
        $this->validator
            ->setRules([
                'name'                          => 'required|unique:bot_broadcasts,name|max:50|string',
                'platform'                      => 'required|array',
                'criteria'                      => 'required',
                'time_type'                     => 'nullable|in:immdediate,scheduled',
                'scheduled_at'                  => 'nullable|required_if:time_type,scheduled|date|after:now',
                //
                'event_messages'                => 'required|min:1|array',
                'event_messages.*.type'         => 'required|in:' . collect(array_column(EventMessageTypeEnum::cases(), 'value'))->implode(','),
                'event_messages.*.value'        => 'required',
                'event_messages.*.sort_order'   => 'required',
            ])
            ->setMessages([
                //
            ])
            ->setAttributes([
                'name'              => '推播名稱',
                'platform'          => '平台',
                'criteria'          => '條件',
                'time_type'         => '發送時間',
                'scheduled_at'      => '預約時間',
                //
                'event_messages'    => '訊息模組',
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
            $data = $this->botBroadcastRepository->paginate($attributes['per_page'] ?? null);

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

        try {
            DB::beginTransaction();

            // 新增資料
            $record = $this->botBroadcastRepository->create([
                'name'          => $attributes['name'],
                'platform'      => $attributes['platform'],
                'criteria'      => $attributes['criteria'],
                'scheduled_at'  => $scheduledAt = ($attributes['scheduled_at'] ?? null),
                'status'        => $scheduledAt === null ? BotBroadcastStatusEnum::進行中 : BotBroadcastStatusEnum::已排定,
            ]);

            // 新增關聯資料
            $this->botBroadcastRepository->proccesRelationWithRequest($record->eventMessages(), $attributes['event_messages']);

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
            $record = $this->botBroadcastRepository->findOrFail($id);

            $data = $record->toArray();

            $data['event_messages'] = $record->eventMessages->toArray();

            return Response::make(['message' => '查詢成功', 'data' => $data], 200);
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

        try {
            DB::beginTransaction();

            $record = $this->botBroadcastRepository->findOrFail($id);

            if ($record->status === BotBroadcastStatusEnum::已完成) throw new \Exception('已完成的推播無法修改');

            // 更新資料
            $data = $this->botBroadcastRepository->update([
                'name'          => $attributes['name'],
                'platform'      => $attributes['platform'],
                'criteria'      => $attributes['criteria'],
                'scheduled_at'  => $scheduledAt = ($attributes['scheduled_at'] ?? null),
                'status'        => $scheduledAt === null ? BotBroadcastStatusEnum::進行中 : BotBroadcastStatusEnum::已排定,
            ], $id);

            // 更新關聯資料
            $this->botBroadcastRepository->proccesRelationWithRequest($record->eventMessages(), $attributes['event_messages']);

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

            $data = $this->botBroadcastRepository->delete($id);

            DB::commit();

            return Response::make(['message' => '刪除成功', 'data' => $data], 200);
        } catch (ModelNotFoundException $e) {
            DB::rollBack();
            return Response::make(['message' => '找無此資料'], 404);
        } catch (\Exception $e) {
            DB::rollBack();
            return Response::make(['message' => $e->getMessage() ?: '請聯絡管理員'], 400);
        }
    }

    /**
     * Import broadcasts from Excel/CSV file.
     */
    public function import(Request $request)
    {
        try {
            $attributes = $request->validate([
                'file' => 'required|file|mimes:xlsx,xls,csv,txt|max:10240', // 最大 10MB，支援 Excel 和 CSV
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return Response::make([
                'message' => '檔案驗證失敗',
                'errors' => $e->errors(),
            ], 422);
        }

        try {
            $file = $request->file('file');

            // 使用 maatwebsite/excel 匯入
            $import = new BroadcastImport();
            Excel::import($import, $file);

            $successCount = $import->getSuccessCount();
            $failedCount = $import->getFailedCount();
            $errors = $import->getErrors();

            // 如果沒有任何資料行
            if ($successCount === 0 && $failedCount === 0) {
                return Response::make([
                    'message' => 'Excel 檔案中沒有有效的資料行',
                    'errors' => ['請確認 Excel 檔案格式是否正確，應包含標題列和至少一筆資料'],
                ], 400);
            }

            return Response::make([
                'message' => "匯入完成，成功 {$successCount} 筆，失敗 {$failedCount} 筆",
                'data' => [
                    'success_count' => $successCount,
                    'failed_count' => $failedCount,
                    'errors' => $errors,
                    'warnings' => [],
                ],
            ], 200);
        } catch (\Exception $e) {
            return Response::make([
                'message' => '匯入失敗：' . $e->getMessage(),
                'errors' => [$e->getMessage()],
            ], 400);
        }
    }

    /**
     * Get reference table for import (channels and tags with IDs and names).
     */
    public function getReferenceTable(Request $request)
    {
        try {
            // 取得所有平台
            $channels = $this->botChannelRepository->get();
            $channelData = $channels->map(function ($channel) {
                return [
                    'id' => $channel->id,
                    'name' => $channel->name,
                    'platform' => $channel->platform->value ?? $channel->platform,
                ];
            })->toArray();

            // 取得所有標籤
            $tags = $this->tagRepository->get();
            $tagData = $tags->map(function ($tag) {
                // Spatie Tags 的 name 是 JSON 格式，會被自動轉換為陣列
                $nameArray = is_array($tag->name) ? $tag->name : (is_string($tag->name) ? json_decode($tag->name, true) : []);
                $nameZh = $nameArray['zh_TW'] ?? '';
                $nameEn = $nameArray['en'] ?? '';
                $name = $nameZh ?: $nameEn ?: (is_string($tag->name) ? $tag->name : '');

                return [
                    'id' => $tag->id,
                    'name' => $name,
                    'name_zh_TW' => $nameZh,
                    'name_en' => $nameEn,
                ];
            })->toArray();

            return Response::make([
                'message' => '查詢成功',
                'data' => [
                    'channels' => $channelData,
                    'tags' => $tagData,
                ],
            ], 200);
        } catch (\Exception $e) {
            return Response::make(['message' => $e->getMessage() ?: '請聯絡管理員'], 400);
        }
    }
}
