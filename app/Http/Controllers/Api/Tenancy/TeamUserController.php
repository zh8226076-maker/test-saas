<?php

namespace App\Http\Controllers\Api\Tenancy;

use App\Enums\TeamUser\TeamUserRoleEnum;
use App\Http\Controllers\Controller;
use App\Repositories\TeamUserRepository;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Response;
use Prettus\Validator\Contracts\ValidatorInterface;
use Prettus\Validator\LaravelValidator;

class TeamUserController extends Controller
{
    public function __construct(protected TeamUserRepository $teamUserRepository, protected LaravelValidator $validator)
    {
        $this->validator
            ->setRules([
                ValidatorInterface::RULE_CREATE => [
                    'group_id'              => 'nullable|string',
                    'name'                  => 'required|string',
                    'email'                 => 'required|unique:team_users,email|email',
                    'password'              => 'required|min:6|string',
                    'password_confirmation' => 'required|same:password|string',
                    'role'                  => 'required|in:' . collect(array_column(TeamUserRoleEnum::cases(), 'value'))->implode(','),
                ],
                ValidatorInterface::RULE_UPDATE => [
                    'group_id'              => 'nullable|string',
                    'name'                  => 'required|string',
                    'password'              => 'nullable|min:6|string',
                    'password_confirmation' => 'required_with:password|same:password|string',
                    'role'                  => 'required|in:' . collect(array_column(TeamUserRoleEnum::cases(), 'value'))->implode(','),
                ]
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
            $data = $this->teamUserRepository->with(['group'])->orderBy('created_at')->paginate($attributes['per_page'] ?? null);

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

            $record = $this->teamUserRepository->create([
                'group_id'  => $attributes['group_id'] ?? null,
                'name'      => $attributes['name'],
                'email'     => $attributes['email'],
                'password'  => bcrypt($attributes['password']),
                'role'      => $attributes['role'],
            ]);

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
            $record = $this->teamUserRepository->findOrFail($id);

            $data = $record->toArray();

            return Response::make(['data' => $data], 200);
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

            $record = $this->teamUserRepository->findOrFail($id);

            if (isset($attributes['password'])) $record->fill(['password' => bcrypt($attributes['password'])]);

            $record->fill([
                'group_id'  => $attributes['group_id'] ?? null,
                'name'      => $attributes['name'],
                'role'      => $attributes['role'],
            ]);

            $record->save();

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
            $record = $this->teamUserRepository->findOrFail($id);

            //
            $data = $this->teamUserRepository->delete($id);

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
