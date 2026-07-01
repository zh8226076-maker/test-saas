<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\SettingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Response;

class ConnectionSettingController extends Controller
{
    public function __construct(protected SettingService $settingService) {}

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        try {
            $record = collect($this->settingService->group('connection')->all());

            $data = (object) $record->only('open_ecommerce', 'tenant_domain', 'tenant_id')->toArray();

            return Response::make(['data' => $data], 200);
        } catch (\Exception $e) {
            return Response::make(['message' => $e->getMessage() ?: '請聯絡管理員'], 400);
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request)
    {
        $attributes = $request->validate([
            'open_ecommerce'    => 'required|boolean',
            'tenant_domain'     => 'required|string',
            'tenant_id'         => 'required|string',
        ]);

        try {
            DB::beginTransaction();

            $this->settingService->group('connection')->set($attributes);

            DB::commit();

            return Response::make(['message' => '更新成功'], 200);
        } catch (\Exception $e) {
            DB::rollBack();
            return Response::make(['message' => $e->getMessage() ?: '請聯絡管理員'], 400);
        }
    }
}
