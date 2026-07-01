<?php

namespace App\Http\Controllers\Api\Tenancy;

use App\Enums\ChatMessage\ChatMessageSourceTypeEnum;
use App\Http\Controllers\Controller;
use App\Models\BotMember;
use App\Models\ChatMessage;
use App\Notifications\ChatMessagePlatformNotification;
use App\Repositories\BotMemberRepository;
use App\Repositories\ChatMessageRepository;
use App\Services\ChatMessageService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Response;

class ChatMessageController extends Controller
{
    public function __construct(protected ChatMessageService $chatMessageService, protected ChatMessageRepository $chatMessageRepository, protected BotMemberRepository $botMemberRepository)
    {
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $attributes = $request->validate([
            //
        ]);

        try {
            $member = $this->botMemberRepository
                ->query()
                ->with('channel', 'lastMessage')
                ->orderByDesc(
                    ChatMessage::query()
                        ->select('updated_at')
                        ->whereColumn('recipient_id', 'bot_members.id')
                        ->where('recipient_type', BotMember::class)
                        ->orderBy('created_at', 'desc')
                        ->limit(1)
                )
                ->get();

            $data['chatsContacts'] = $member->toArray();

            $data['contacts'] = [];

            $data['profileUser'] = $request->user();

            return Response::make(['message' => '獲取成功', 'data' => $data], 200);
        } catch (\Exception $e) {
            return Response::make(['message' => $e->getMessage() ?: '請聯絡管理員'], 400);
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $attributes = $request->validate([
            'mid'           => 'required|string',
            'member'        => 'required|string',
            'message'       => 'required|string',
            'chatroom_id'   => 'nullable|string',
        ]);

        try {
            DB::beginTransaction();

            if (!$member = $this->botMemberRepository->find($attributes['member'])) throw new \Exception('找不到用戶資料');

            // 創建聊天記錄
            $record = $this->chatMessageService->createTextMessage(
                recipient: $member,
                sender: $request->user(),
                text: $attributes['message'],
                sourceType: isset($attributes['chatroom_id']) ? ChatMessageSourceTypeEnum::即時聊天室 : ChatMessageSourceTypeEnum::主要對話,
                mid: $attributes['mid'],
            );

            if ($record->source_type === ChatMessageSourceTypeEnum::主要對話) $member->notify($notification = new ChatMessagePlatformNotification($record));

            $data = $record->toArray();

            DB::commit();

            return Response::make(['message' => '發送成功', 'data' => $data], 200);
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
            'per_page'      => 'nullable',
            'cursor'        => 'nullable',
            'chatroom_id'   => 'nullable',
        ]);

        try {
            $member = $this->botMemberRepository->with('channel')->findOrFail($id);

            $sourceType = empty($attributes['chatroom_id']) ? ChatMessageSourceTypeEnum::主要對話 : ChatMessageSourceTypeEnum::即時聊天室;

            $result = $this->chatMessageRepository->cursorPaginateMessages($member, $sourceType);

            $data['contact'] = $member->toArray();

            $data['chat'] = array_reverse($result->items());

            $data['next_cursor'] = $result->nextCursor()?->encode();

            return Response::make(['message' => '獲取成功', 'data' => $data], 200);
        } catch (ModelNotFoundException $e) {
            return Response::make(['message' => '找無此資料'], 404);
        } catch (\Exception $e) {
            return Response::make(['message' => $e->getMessage() ?: '請聯絡管理員'], 400);
        }
    }

    /**
     * 根據 channel_id 和 platform_user_id 查找會員 ID
     */
    public function findMemberId(Request $request)
    {
        $attributes = $request->validate([
            'channel_id'        => 'required|string',
            'platform_user_id'  => 'required|string',
        ]);

        try {
            $member = $this->botMemberRepository
                ->query()
                ->where('channel_id', $attributes['channel_id'])
                ->where('platform_user_id', $attributes['platform_user_id'])
                ->first();

            if (!$member) {
                return Response::make(['message' => '找不到對應的會員資料'], 404);
            }

            return Response::make([
                'message' => '獲取成功',
                'data' => [
                    'member_id'         => $member->getKey(),
                    'channel_id'        => $member->channel_id,
                    'platform_user_id'  => $member->platform_user_id,
                ]
            ], 200);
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

            $menu = $this->chatMessageRepository->delete($id);

            DB::commit();

            return Response::make(['message' => '刪除成功'], 202);
        } catch (ModelNotFoundException $e) {
            DB::rollBack();
            return Response::make(['message' => '找無此資料'], 404);
        } catch (\Exception $e) {
            DB::rollBack();
            return Response::make(['message' => $e->getMessage() ?: '請聯絡管理員'], 400);
        }
    }
}
