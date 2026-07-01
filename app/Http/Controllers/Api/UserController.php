<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Repositories\UserRepository;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Response;
use Prettus\Validator\Contracts\ValidatorInterface;
use Prettus\Validator\LaravelValidator;

class UserController extends Controller
{
    public function __construct(protected UserRepository $userRepository, protected LaravelValidator $validator)
    {
        $this->validator
            ->setRules([
                ValidatorInterface::RULE_CREATE => [
                    'name'                  => 'required|string',
                    'email'                 => 'required|unique:users,email|email',
                    'password'              => 'required|min:6|string',
                    'password_confirmation' => 'required|same:password|string',
                ],
                ValidatorInterface::RULE_UPDATE => [
                    'name'                  => 'required|string',
                    'email'                 => 'required|unique:users,email|email',
                    // 'current_password'      => 'current_password:api',
                    // 'password'              => 'current_password:api',
                    'password'              => 'nullable|min:6|string',
                    'password_confirmation' => 'required_with:password|same:password|string',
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
            $data = $this->userRepository->orderBy('created_at')->paginate($attributes['per_page'] ?? null);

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

            $attributes['password'] = bcrypt($attributes['password']);

            $record = $this->userRepository->create($attributes);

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
            $record = $this->userRepository->findOrFail($id);

            $data = $record->toArray();

            $data['tokens'] = $record->tokens->toArray();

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

            if (isset($attributes['password'])) $attributes['password'] = bcrypt($attributes['password']);

            $record = $this->userRepository->update($attributes, $id);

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
            $record = $this->userRepository->findOrFail($id);

            // 不能刪除自己
            if ($record->id === auth()->id()) throw new \Exception('無法刪除自己');

            //
            $data = $this->userRepository->delete($id);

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
            $record = $this->userRepository->get();

            $data = $record->toArray();

            return Response::make(['data' => $data], 200);
        } catch (\Exception $e) {
            DB::rollBack();
            return Response::make(['message' => $e->getMessage() ?: '請聯絡管理員'], 400);
        }
    }

    public function revoke(Request $request, $id)
    {
        $attributes = $request->validate([
            'token_id' => 'required|exists:personal_access_tokens,id',
        ]);

        try {
            DB::beginTransaction();

            //
            $record = $this->userRepository->findOrFail($id);

            //
            $record->tokens()->where('id', $attributes['token_id'])->delete();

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
}
