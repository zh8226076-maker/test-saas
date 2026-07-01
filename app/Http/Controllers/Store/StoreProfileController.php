<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Repositories\BotChannelRepository;
use App\Repositories\BotMemberRepository;
use App\Repositories\ChatMessageRepository;
use App\Repositories\TeamGroupRepository;
use App\Repositories\TeamUserRepository;
use App\Services\ChatMessageService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class StoreProfileController extends Controller
{
    protected $teamUserId = [];

    public function __construct(protected ChatMessageRepository $chatMessageRepository, protected ChatMessageService $chatMessageService, protected BotChannelRepository $botChannelRepository, protected TeamUserRepository $teamUserRepository, protected TeamGroupRepository $teamGroupRepository, protected BotMemberRepository $botMemberRepository)
    {
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(Request $request)
    {
        $teamUser = $this->teamUserRepository->find(auth()->id());

        $data = $teamUser->attributesToArray();

        $data['picture_url'] = $teamUser->getMeta('picture_url');

        $data['group'] = $teamUser->group?->toArray();

        return Inertia::render('Store/Profile', [
            'value' => $data,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $attributes = $request->validate([
            'name'          => 'required|string',
            'picture_url'   => 'nullable',
        ]);

        try {
            DB::beginTransaction();

            $teamUser = $this->teamUserRepository->findOrFail($id = auth()->id());

            /** @var \Illuminate\Http\UploadedFile $file */
            if (isset($attributes['picture_url']) && ($file = $attributes['picture_url']) instanceof \Illuminate\Http\UploadedFile) {
                $filename = now()->rawFormat('Uu') . '.' . $file->getClientOriginalExtension();

                $folder = sprintf('avatars/media/%s', $teamUser->getKey());

                $filePath = $file->storePubliclyAs($folder, $filename, 'public');

                $url = \Illuminate\Support\Facades\Storage::disk('public')->url($filePath);

                $attributes['picture_url'] = $url;
            }

            // 更新團隊成員資料
            $teamUser->update($attributes);

            DB::commit();

            return redirect()->back()->with('success', '您與顧問綁定成功囉！');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->withErrors(['t' => $e->getMessage()]);
        }
    }
}
