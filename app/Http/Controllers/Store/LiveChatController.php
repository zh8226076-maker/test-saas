<?php

namespace App\Http\Controllers\Store;

use App\Enums\BotMember\BotMemberMetaKeyEnum;
use App\Enums\ChatMessage\ChatMessageContentTypeEnum;
use App\Enums\ChatMessage\ChatMessageSourceTypeEnum;
use App\Http\Controllers\Controller;
use App\Notifications\ChatMessagePlatformNotification;
use App\Notifications\MessageReminderNotification;
use App\Repositories\BotChannelRepository;
use App\Repositories\BotMemberRepository;
use App\Repositories\ChatMessageRepository;
use App\Repositories\TeamGroupRepository;
use App\Repositories\TeamUserRepository;
use App\Services\ChatMessageService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Response;
use Inertia\Inertia;

class LiveChatController extends Controller
{
    protected $teamUserId = [];

    public function __construct(protected ChatMessageRepository $chatMessageRepository, protected ChatMessageService $chatMessageService, protected BotChannelRepository $botChannelRepository, protected TeamUserRepository $teamUserRepository, protected TeamGroupRepository $teamGroupRepository, protected BotMemberRepository $botMemberRepository)
    {
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $attributes = $request->validate([
            'team_user_id'  => 'nullable|string',
            'channel_id'    => 'nullable|string',
        ]);

        //
        $stateMembers = $this->botMemberRepository->query()
            ->whereAssignedOf(auth()->user())
            ->when(isset($attributes['channel_id']), fn ($query) => $query->where('channel_id', $attributes['channel_id']))
            ->when(isset($attributes['team_user_id']), fn ($query) => $query->whereMeta(BotMemberMetaKeyEnum::AttributionUserId, $attributes['team_user_id']))
            ->selectRaw('bot_members.*')
            ->selectRaw('COALESCE(chat_last_message.created_at, "1970-01-01") as last_message_time')
            ->leftJoin('chat_messages as chat_last_message', fn ($join) => $join
                ->on('bot_members.id', '=', 'chat_last_message.recipient_id')
                ->whereRaw('chat_last_message.id = (SELECT MAX(id) FROM chat_messages WHERE recipient_id = bot_members.id)'))
            ->with('attributionUser:id,name')
            ->with('lastMessage')
            ->with('channel:id,name,platform')
            ->withCount([
                'messages as unread_messages_count' => fn ($query) => $query
                    ->where('sender_type', $this->botMemberRepository->getModel()->getMorphClass())
                    ->whereNull('read_at'),
            ])
            ->orderBy('last_message_time', 'desc')
            ->orderBy('bot_members.id', 'desc')
            ->cursorPaginate(30);

        if ($request->wantsJson()) return Response::make(['data' => $stateMembers], 200);

        return \Inertia\Inertia::render('Store/LiveChatMessage', [
            'value' => $stateMembers,
            'attributes' => $attributes,
            'teamUsers' => fn () => $this->teamUserRepository->whereTeamGroupOf(auth()->user())->get(['id', 'name']),
            'channels' => fn () => $this->botChannelRepository->get(),
        ]);
    }

    /**
     * Display the specified resource.
     */
    public function show(Request $request, string $id)
    {
        $customer = $this->botMemberRepository
            ->whereAssignedOf(auth()->user())
            ->withCount([
                'messages as main_unread_count' => fn ($query) => $query
                    ->where('source_type', ChatMessageSourceTypeEnum::主要對話)
                    ->where('sender_type', $this->botMemberRepository->getModel()->getMorphClass())
                    ->whereNull('read_at'),
                'messages as live_unread_count' => fn ($query) => $query
                    ->where('source_type', ChatMessageSourceTypeEnum::即時聊天室)
                    ->where('sender_type', $this->botMemberRepository->getModel()->getMorphClass())
                    ->whereNull('read_at'),
            ])
            ->findOrFail($id);

        $sourceType = $request->input('chatroom_id') ? ChatMessageSourceTypeEnum::即時聊天室 : ChatMessageSourceTypeEnum::主要對話;

        $chatMessages = $this->chatMessageRepository->cursorPaginateMessages($customer, $sourceType);

        $this->chatMessageRepository->markAsRead(recipient: $customer, sender: $customer, sourceType: $sourceType);

        if ($request->wantsJson()) return Response::make(['data' => $chatMessages], 200);

        return Inertia::render('Store/LiveChatRoom', [
            'pageTitle' => '與 ' . $customer->display_name . ' 的對話',
            'customer' => array_merge($customer->toArray(), [
                'tags' => $customer->tags?->pluck('name')?->toArray() ?? [],
            ]),
            'value' => $chatMessages,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request, $id)
    {
        $attributes = $request->validate([
            'mid'           => 'required|string',
            'chatroom_id'   => 'nullable|string',
            'content_type'  => 'required|string|in:text,image',
            'created_at'    => 'required|string',
            'payload'       => 'required|array',
            'payload.type'  => 'required|string|in:text,image',
            'payload.text'  => 'required_if:type,text|string',
            'payload.url'   => 'required_if:type,image|string',
            'payload.file'  => 'required_if:type,image|file',
        ]);

        try {
            DB::beginTransaction();

            // 取得客戶
            $customer = $this->botMemberRepository->whereAssignedOf(auth()->user())->findOrFail($id);

            /** @var \Illuminate\Database\Eloquent\Model */
            if (!$sender = auth()->user()) throw new \Exception('找不到發送者');

            /** @var \Illuminate\Http\UploadedFile $file */
            if ($attributes['payload']['type'] === 'image' && ($file = $attributes['payload']['file']) instanceof \Illuminate\Http\UploadedFile) {
                // 定義文件上傳的目錄路徑，使用會員的唯一鍵作為子目錄
                $uploadPath = sprintf('message/media/%s', $customer->getKey());

                // 上傳文件到指定的路徑，並設置可見性為公開
                if (!$success = \Illuminate\Support\Facades\Storage::cloud()->putFile($uploadPath, $file, ['visibility' => 'public'])) throw new \Exception('圖片上傳失敗');

                // 將文件的公開 URL 和路徑存入 payload 中
                $attributes['payload'] = [
                    'type'  => 'image',
                    'url'   => str_replace('\\', '/', \Illuminate\Support\Facades\Storage::cloud()->url($success)),
                    'path'  => $success,
                ];
            }

            // 設置訊息來源類型
            $sourceType = isset($attributes['chatroom_id']) ? ChatMessageSourceTypeEnum::即時聊天室 : ChatMessageSourceTypeEnum::主要對話;

            // 創建訊息
            $record = $this->chatMessageService->createRawMessage($customer, $sender, $attributes['payload'], sourceType: $sourceType, mid: $attributes['mid'] ?? null);

            // 發送平台通知
            if ($sourceType === ChatMessageSourceTypeEnum::主要對話) {
                $customer->notify($notification = new ChatMessagePlatformNotification($record));
            }

            // 發送用戶通知
            if ($sourceType === ChatMessageSourceTypeEnum::即時聊天室) {
                $customer->notify(new MessageReminderNotification(
                    senderName: $sender->display_name ?? $sender->name,
                    channelName: $customer->channel->name,
                    message: match ($record->content_type) {
                        ChatMessageContentTypeEnum::文字 => $record->payload['text'],
                        default => '發送了一則訊息',
                    },
                    redirectUrl: null,
                ));
            }

            DB::commit();

            return Response::make(['message' => '發送成功', 'data' => $record->toArray()], 200);
        } catch (\Exception $e) {
            DB::rollBack();
            return Response::make(['message' => $e->getMessage() ?: '請聯絡管理員'], 400);
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $attributes = $request->validate([
            'display_name'  => 'nullable|string',
            'tags'          => 'nullable|array',
        ]);

        try {
            DB::beginTransaction();

            $customer = $this->botMemberRepository->whereAssignedOf(auth()->user())->findOrFail($id);

            $customer->update(['display_name' => $attributes['display_name']]);

            $customer->syncTags($attributes['tags']);

            DB::commit();

            return redirect()->back()->with('success', '保存成功');
        } catch (\Exception $e) {
            DB::rollBack();
            return Response::make(['message' => $e->getMessage() ?: '請聯絡管理員'], 400);
        }
    }
}
