<?php

namespace App\Http\Controllers\Api\Tenancy;

use App\Enums\BotBroadcast\BotBroadcastStatusEnum;
use App\Enums\EventMessage\EventMessageTypeEnum;
use App\Http\Controllers\Controller;
use App\Repositories\BotTemplateRepository;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Response;
use Prettus\Validator\Contracts\ValidatorInterface;
use Prettus\Validator\LaravelValidator;

class BotTemplateController extends Controller
{
    public function __construct(protected BotTemplateRepository $botTemplateRepository, protected LaravelValidator $validator)
    {
        $this->validator
            ->setRules([
                'name'                          => 'required|unique:bot_templates,name|max:50|string',
                'handle'                        => 'required|unique:bot_templates,handle|max:50|string',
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
                'handle'            => '識別符',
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
            $data = $this->botTemplateRepository->paginate($attributes['per_page'] ?? null);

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
            $record = $this->botTemplateRepository->create([
                'name'          => $attributes['name'],
                'handle'        => $attributes['handle'],
            ]);

            // 新增關聯資料
            $this->botTemplateRepository->proccesRelationWithRequest($record->eventMessages(), $attributes['event_messages']);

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
            $record = $this->botTemplateRepository->findOrFail($id);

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

            $record = $this->botTemplateRepository->findOrFail($id);

            if ($record->status === BotBroadcastStatusEnum::已完成) throw new \Exception('已完成的推播無法修改');

            // 更新資料
            $data = $this->botTemplateRepository->update([
                'name'          => $attributes['name'],
                'handle'        => $attributes['handle'],
            ], $id);

            // 更新關聯資料
            $this->botTemplateRepository->proccesRelationWithRequest($record->eventMessages(), $attributes['event_messages']);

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

            $data = $this->botTemplateRepository->delete($id);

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
}
