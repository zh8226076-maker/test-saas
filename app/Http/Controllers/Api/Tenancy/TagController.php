<?php

namespace App\Http\Controllers\Api\Tenancy;

use App\Http\Controllers\Controller;
use App\Repositories\BotMemberRepository;
use App\Repositories\TagRepository;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Response;
use Prettus\Validator\Contracts\ValidatorInterface;
use Prettus\Validator\LaravelValidator;

class TagController extends Controller
{
    public function __construct(protected TagRepository $tagRepository, protected BotMemberRepository $botMemberRepository, protected LaravelValidator $validator)
    {
        $this->validator
            ->setRules([
                //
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
            $data = $this->tagRepository->withCount('members')->ordered()->paginate($attributes['per_page'] ?? null);

            return \Illuminate\Http\Resources\Json\JsonResource::collection($data);
        } catch (\Exception $e) {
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
            $record = $this->tagRepository->findOrFail($id);

            //
            $data = $this->tagRepository->delete($id);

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

    public function options(Request $request)
    {
        $attributes = $request->validate([
            //
        ]);

        try {
            DB::beginTransaction();

            $record = $this->tagRepository->get();

            DB::commit();

            return Response::make(['message' => '查詢成功', 'data' => $record], 200);
        } catch (ModelNotFoundException $e) {
            DB::rollBack();
            return Response::make(['message' => '找無此資料'], 404);
        } catch (\Exception $e) {
            DB::rollBack();
            return Response::make(['message' => $e->getMessage() ?: '請聯絡管理員'], 400);
        }
    }

    public function attach(Request $request)
    {
        $attributes = $request->validate([
            'member_id' => 'required|string',
            'name'      => 'required|string',
        ]);

        try {
            if (!$member = $this->botMemberRepository->find($attributes['member_id'])) throw new \Exception('會員不存在');

            $record = $member->attachTag($attributes['name'], $member->getMorphClass());

            return Response::make(['message' => '新增成功', 'data' => $record], 200);
        } catch (\Exception $e) {
            DB::rollBack();
            return Response::make(['message' => $e->getMessage() ?: '請聯絡管理員'], 400);
        }
    }

    public function detach(Request $request)
    {
        $attributes = $request->validate([
            'member_id' => 'required|string',
            'name'      => 'required|string',
        ]);

        try {
            if (!$member = $this->botMemberRepository->find($attributes['member_id'])) throw new \Exception('會員不存在');

            $record = $member->detachTag($attributes['name'], $member->getMorphClass());

            return Response::make(['message' => '刪除成功', 'data' => $record], 200);
        } catch (\Exception $e) {
            DB::rollBack();
            return Response::make(['message' => $e->getMessage() ?: '請聯絡管理員'], 400);
        }
    }
}
