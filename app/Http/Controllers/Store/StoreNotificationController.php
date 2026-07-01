<?php

namespace App\Http\Controllers\Store;

use App\Enums\MetaDateKeyEnum;
use App\Http\Controllers\Controller;
use App\Repositories\TeamUserRepository;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StoreNotificationController extends Controller
{
    protected $teamUserId = [];

    public function __construct(protected TeamUserRepository $teamUserRepository)
    {
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $attributes = $request->validate([
            'type'          => 'required|string|in:fcm_web',
            'fcm_web_token' => 'required_if:type,fcm_web|string',
        ]);

        try {
            DB::beginTransaction();

            if (isset($attributes['type']) && $attributes['type'] === 'fcm_web') {
                $this->teamUserRepository->update([
                    MetaDateKeyEnum::FCM網頁() => $attributes['fcm_web_token'],
                ], auth()->id());
            }

            DB::commit();

            return redirect()->back()->with('success', '更新成功');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->withErrors(['t' => $e->getMessage()]);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request)
    {
        $attributes = $request->validate([
            'type'          => 'required|string|in:fcm_web',
        ]);

        try {
            DB::beginTransaction();

            $authUser = $this->teamUserRepository->find(auth()->id());

            if (isset($attributes['type']) && $attributes['type'] === 'fcm_web') {
                $authUser->unsetMeta(MetaDateKeyEnum::FCM網頁());
            }

            $authUser->save();

            DB::commit();

            return redirect()->back()->with('success', '刪除成功');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->withErrors(['t' => $e->getMessage()]);
        }
    }
}
