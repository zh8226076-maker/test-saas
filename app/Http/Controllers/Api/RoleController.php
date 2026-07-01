<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Repositories\RoleRepository;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Response;
use Prettus\Validator\Contracts\ValidatorInterface;
use Prettus\Validator\LaravelValidator;

class RoleController extends Controller
{
    public function __construct(protected RoleRepository $roleRepository, protected LaravelValidator $validator)
    {
        $this->validator
            ->setRules([
                'name'          => 'required|string|max:20',
                'display_name'  => 'required|string|max:20',
                'description'   => 'nullable|string|max:255',
                'permissions'   => 'nullable|array',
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
            $data = $this->roleRepository->withUsage()->with('permissions:name')->orderBy('created_at')->paginate($attributes['per_page'] ?? null);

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

            $record = $this->roleRepository->create([
                'guard_name'    => '*',
                'name'          => $attributes['name'],
                'display_name'  => $attributes['display_name'],
                'description'   => $attributes['description'] ?? null,
            ]);

            $record->syncPermissions($attributes['permissions'] ?? []);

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
            $record = $this->roleRepository->findOrFail($id);

            $data = $record->toArray();

            $data['permissions'] = $record->getPermissionNames()->toArray();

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

            $record = $this->roleRepository->update([
                'name'          => $attributes['name'],
                'display_name'  => $attributes['display_name'],
                'description'   => $attributes['description'] ?? null,
            ], $id);

            $record->syncPermissions($attributes['permissions'] ?? []);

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
            $record = $this->roleRepository->findOrFail($id);

            //
            $data = $this->roleRepository->delete($id);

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
            $record = $this->roleRepository->get();

            $data = $record->toArray();

            return Response::make(['data' => $data], 200);
        } catch (\Exception $e) {
            DB::rollBack();
            return Response::make(['message' => $e->getMessage() ?: '請聯絡管理員'], 400);
        }
    }
}
