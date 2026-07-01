<?php

namespace App\Http\Controllers\Api\Tenancy;

use App\Enums\BotAutoReply\BotAutoReplyActionsEnum;
use App\Enums\BotAutoReply\BotAutoReplyConditionEnum;
use App\Enums\BotAutoReply\BotAutoReplyStatusEnum;
use App\Enums\EventMessage\EventMessageTypeEnum;
use App\Http\Controllers\Controller;
use App\Repositories\BotAutoReplyRepository;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Response;
use Prettus\Validator\Contracts\ValidatorInterface;
use Prettus\Validator\LaravelValidator;

class BotAutoReplyController extends Controller
{
    public function __construct(protected BotAutoReplyRepository $botAutoReplyRepository, protected LaravelValidator $validator)
    {
        $this->validator
            ->setRules([
                'name'                          => 'required|unique:bot_auto_replies,name|max:30|string',
                'condition'                     => 'required|in:' . collect(array_column(BotAutoReplyConditionEnum::cases(), 'value'))->implode(',') . '|unique:bot_auto_replies,condition,null,id,condition,friend_welcome',
                'keywords'                      => 'required_unless:condition,friend_welcome|array',
                'actions'                       => 'nullable|array',
                'tags'                          => 'nullable|array',
                //
                'event_messages'                => 'required|array',
                'event_messages.*.type'         => 'required|in:' . collect(array_column(EventMessageTypeEnum::cases(), 'value'))->implode(','),
                'event_messages.*.value'        => 'required',
                'event_messages.*.sort_order'   => 'required',
            ])
            ->setMessages([
                //
            ])
            ->setAttributes([
                //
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
            $data = $this->botAutoReplyRepository->orderBy('created_at')->paginate($attributes['per_page'] ?? null);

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

            if (isset($attributes['tags'])) {
                $actions[] = [
                    'type'  => BotAutoReplyActionsEnum::添加標籤,
                    'value' => $attributes['tags'],
                ];
            }

            // 新增資料
            $record = $this->botAutoReplyRepository->create([
                'name'      => $attributes['name'],
                'condition' => $attributes['condition'],
                'keywords'  => $attributes['keywords'] ?? [],
                'actions'   => $actions ?? [],
            ]);

            // 新增關聯資料
            $this->botAutoReplyRepository->proccesRelationWithRequest($record->eventMessages(), $attributes['event_messages']);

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
            $record = $this->botAutoReplyRepository->findOrFail($id);

            $data = $record->toArray();

            $data['tags'] = collect($record->actions)->where('type', BotAutoReplyActionsEnum::添加標籤->value)->pluck('value')->flatten()->toArray();

            $data['event_messages'] = $record->eventMessages->toArray();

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

            if (isset($attributes['tags'])) {
                $actions[] = [
                    'type'  => BotAutoReplyActionsEnum::添加標籤,
                    'value' => $attributes['tags'],
                ];
            }

            $record = $this->botAutoReplyRepository->findOrFail($id);

            // 更新資料
            $record->fill([
                'name'      => $attributes['name'],
                'condition' => $attributes['condition'],
                'keywords'  => $attributes['keywords'] ?? [],
                'actions'   => $actions ?? [],
            ]);

            // 保存資料
            $record->save();

            // 更新關聯資料
            $this->botAutoReplyRepository->proccesRelationWithRequest($record->eventMessages(), $attributes['event_messages']);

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

            $record = $this->botAutoReplyRepository->findOrFail($id);

            $data = $this->botAutoReplyRepository->delete($id);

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

    public function status(Request $request, $id)
    {
        $attributes = $request->validate([
            'status'    => 'required|in:' . collect(array_column(BotAutoReplyStatusEnum::cases(), 'value'))->implode(','),
        ]);

        try {
            DB::beginTransaction();

            $record = $this->botAutoReplyRepository->update([
                'status'            => $attributes['status'],
                'status_message'    => null,
            ], $id);

            DB::commit();

            return Response::make(['message' => '變更成功', 'data' => $record], 200);
        } catch (ModelNotFoundException $e) {
            DB::rollBack();
            return Response::make(['message' => '找無此資料'], 404);
        } catch (\Exception $e) {
            DB::rollBack();
            return Response::make(['message' => $e->getMessage() ?: '請聯絡管理員'], 400);
        }
    }
}
