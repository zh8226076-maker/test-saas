<?php

namespace App\Http\Controllers\Api\Tenancy;

use App\Enums\BotMember\BotMemberMetaKeyEnum;
use App\Enums\ChannelPlatformEnum;
use App\Exports\MemberExport;
use App\Imports\MemberImport;
use App\Http\Controllers\Controller;
use App\Repositories\BotMemberRepository;
use App\Services\BotMemberService;
use App\Services\BotMenu\LineBotMenuService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Response;
use Maatwebsite\Excel\Facades\Excel;
use Prettus\Validator\LaravelValidator;
use Support\Core\LineBotManager;

class BotMemberController extends Controller
{
    public function __construct(protected BotMemberService $botMemberService, protected BotMemberRepository $botMemberRepository, protected LineBotMenuService $lineBotMenuService, protected LaravelValidator $validator)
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
            $repo = $this->botMemberRepository
                ->with(['channel', 'bindingMenus', 'attributionUser', 'tags']);

            // 未指定排序時，預設依最後互動時間 (updated_at) 新到舊
            if (!$request->filled('orderBy')) {
                $repo->orderBy('updated_at', 'desc');
            }

            $data = $repo->paginate($attributes['per_page'] ?? null);

            return \Illuminate\Http\Resources\Json\JsonResource::collection($data);
        } catch (\Exception $e) {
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
            $record = $this->botMemberRepository->findOrFail($id);

            $data = $record->toArray();

            $data['channel'] = $record->channel?->toArray();

            $data['attribution_user'] = $record->attributionUser?->toArray();

            $data['tags'] = $record->tags?->pluck('name')?->toArray();

            if (isset($record->{BotMemberMetaKeyEnum::電商帳號->value})) {
                $response = Http::asForm()
                    ->baseUrl(config('services.ecommerce.endpoint'))
                    ->withHeader('X-Tenant', setting('tenant_id'))
                    ->get('/api/gateway/sale-order', [
                        'page'      => 1,
                        'per_page'  => 5,
                        'search'    => 'member_id:' . $record->{BotMemberMetaKeyEnum::電商帳號->value},
                        'orderBy'   => 'created_at',
                        'sortedBy'  => 'desc',
                    ]);

                $data['recent_orders'] = $response->json('data');
            }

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
        $attributes = $request->validate([
            //
        ]);

        try {
            DB::beginTransaction();

            $record = $this->botMemberService->updateUserInfo($id);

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

            $record = $this->botMemberRepository->findOrFail($id);

            $data = $this->botMemberRepository->delete($id);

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

    public function updateMeta(Request $request, $id, $key)
    {
        $attributes = $request->validate([
            'value' => 'required|string',
        ]);

        try {
            DB::beginTransaction();

            $record = $this->botMemberRepository->findOrFail($id);

            $record->setMeta($key, $attributes['value']);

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

    public function destroyMeta(Request $request, $id, $key)
    {
        $attributes = $request->validate([
            //
        ]);

        try {
            DB::beginTransaction();

            $record = $this->botMemberRepository->findOrFail($id);

            // 如果刪除圖文選單ID，則解除連結
            if ($key === BotMemberMetaKeyEnum::PageRunMenuId()) {
                LineBotManager::config($record->channel->channel_secret, $record->channel->channel_access_token)->unlinkRichMenu($record->platform_user_id);
            }

            $record->unsetMeta($key);

            $record->save();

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
            'platform'  => 'nullable|string|in:' . collect(array_column(ChannelPlatformEnum::cases(), 'value'))->implode(','),
        ]);

        try {
            $record = $this->botMemberRepository
                ->when(isset($attributes['platform']), fn($query) => $query->whereHas('channel', fn($query) => $query->where('platform', $attributes['platform'])))
                ->get();

            return Response::make(['message' => '查詢成功', 'data' => $record], 200);
        } catch (\Exception $e) {
            DB::rollBack();
            return Response::make(['message' => $e->getMessage() ?: '請聯絡管理員'], 400);
        }
    }

    /**
     * Export members to Excel
     */
    public function export(Request $request)
    {
        try {
            // 獲取所有會員資料（不進行分頁，但應用查詢條件）
            // Repository 會自動處理 RequestCriteria，所以查詢參數會被應用
            $members = $this->botMemberRepository
                ->with(['channel', 'attributionUser', 'tags'])
                ->all();

            // 設定檔案名稱
            $filename = 'members-export-' . date('Y-m-d-His') . '.xlsx';

            // 使用 Laravel Excel 匯出
            return Excel::download(new MemberExport($members), $filename);
        } catch (\Exception $e) {
            return Response::make(['message' => $e->getMessage() ?: '匯出失敗，請聯絡管理員'], 400);
        }
    }

    /**
     * Import members from Excel
     */
    public function import(Request $request)
    {
        $attributes = $request->validate([
            'file' => 'required|file|mimes:xlsx,xls|max:10240', // 最大 10MB
        ]);

        try {
            $file = $request->file('file');

            $import = new MemberImport();
            Excel::import($import, $file);

            $successCount = $import->getSuccessCount();
            $errorCount = $import->getErrorCount();
            $errors = $import->getErrors();

            return Response::make([
                'message' => "匯入完成：成功 {$successCount} 筆，失敗 {$errorCount} 筆",
                'data' => [
                    'success_count' => $successCount,
                    'error_count' => $errorCount,
                    'errors' => $errors,
                ],
            ], 200);
        } catch (\Exception $e) {
            return Response::make(['message' => $e->getMessage() ?: '匯入失敗，請聯絡管理員'], 400);
        }
    }

    public function cardTypeOptions(Request $request)
    {
        $client = Http::baseUrl(config('services.sololive.url'))->withToken(config('services.sololive.token'));

        $lineUserId = env('DEV_LINE_UUID', Auth::guard('sanctum')->user()->platform_user_id);

        try {
            $response = $client->get('/api/external/member/card-types', [
                'line_user_id' => $lineUserId,
            ]);

            if (!$response->successful()) {
                return response()->json([
                    'message'   => $response->json()['message'] ?? "error",
                    'data'      => $response->json()['errors'] ?? [],
                    'http_code' => 500,
                ], 500);
            }

            return response()->json([
                'message'   => $response->json()['message'] ?? "success",
                'data'      => $response->json() ?? [],
                'http_code' => 200,
            ], 200);
        } catch (RequestException $e) {
            return response()->json([
                'message'   => $e->getMessage() ?? "error",
                'data'      => [],
                'http_code' => 500,
            ], 500);
        }
    }
}
