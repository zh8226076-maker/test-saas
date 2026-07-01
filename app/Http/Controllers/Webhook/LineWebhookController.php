<?php

namespace App\Http\Controllers\Webhook;

use App\Enums\ActionTypeEnum;
use App\Enums\BotAutoReply\BotAutoReplyActionsEnum;
use App\Enums\BotAutoReply\BotAutoReplyStatusEnum;
use App\Enums\BotMember\BotMemberMetaKeyEnum;
use App\Enums\ChannelPlatformEnum;
use App\Enums\ChatMessage\ChatMessageSourceTypeEnum;
use App\Http\Controllers\Controller;
use App\Repositories\BotChannelRepository;
use App\Repositories\BotMenuRepository;
use App\Repositories\TeamUserRepository;
use App\Services\BotAutoReplyService;
use App\Services\BotMemberService;
use App\Services\BotMenu\LineBotMenuService;
use App\Services\ChatMessageService;
use App\Services\EventMessageService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Response;
use LINE\LINEBot\Event;
use LINE\LINEBot\MessageBuilder\MultiMessageBuilder;
use LINE\LINEBot\MessageBuilder\RawMessageBuilder;
use Support\Core\LineBotManager;

class LineWebhookController extends Controller
{
    /** @var \Support\Core\LineBotManager */
    protected $manager;

    /** @var \App\Models\BotChannel 當前處理的頻道 */
    protected $channel;

    /** @var \App\Models\BotMember 當前處理的接收者 */
    protected $recipient;

    public function __construct(protected BotAutoReplyService $botAutoReplyService, protected ChatMessageService $chatMessageService, protected EventMessageService $eventMessageService, protected BotMemberService $botMemberService, protected BotChannelRepository $botChannelRepository, protected TeamUserRepository $teamUserRepository, protected BotMenuRepository $botMenuRepository, protected LineBotMenuService $lineBotMenuService)
    {
        // 
    }

    /**
     * Handle the incoming request.
     */
    public function __invoke(Request $request)
    {
        Log::build(['driver' => 'daily', 'path' => storage_path('logs/webhook/linebot/laravel.log'), 'level' => env('LOG_LEVEL', 'debug')])->debug('Received LINE webhook payload', ['payload' => $request->all()]);

        try {
            if (!$this->channel = $channel = $this->botChannelRepository->findForPlatform($request->route('channel'), ChannelPlatformEnum::Line官方帳號)) throw new ModelNotFoundException();

            // 初始化 Line Bot
            $this->manager = LineBotManager::configure($channel->channel_secret, $channel->channel_access_token);

            // 解析事件
            $events = $this->manager->parseEvents($request);

            /** @var Event\BaseEvent $event */
            foreach ($events as $event) {
                if ($event->isUserEvent()) {
                    // 若是用戶事件，獲得接收者用戶資料
                    $this->recipient = $recipient = $sender = $this->botMemberService->getUserInfo($channel->getKey(), $event->getUserId(), touch: $event instanceof Event\UnfollowEvent ? false : true);
                } else if ($event->isGroupEvent()) {
                    // 若是群組事件，獲得接收者群組資料
                    $this->recipient = $recipient = $this->botMemberService->getGroupInfo($channel->getKey(), $event->getGroupId(), touch: $event instanceof Event\UnfollowEvent ? false : true);

                    // 獲得發送者用戶資料
                    $sender = $this->botMemberService->getUserInfoForGroup($channel->getKey(), $event->getGroupId(), $event->getUserId(), touch: $event instanceof Event\UnfollowEvent ? false : true);
                } else {
                    continue;
                }

                // 若找不到接收者，則跳過
                if (!$recipient) continue;

                // 儲存聊天訊息
                $this->chatMessageService->saveWebhookMessage($recipient->getKey(), $sender->getKey(), $event->getEvent());

                // 加入好友事件
                if ($event instanceof Event\FollowEvent) {
                    $this->replyMessage($event->getReplyToken(), $this->botAutoReplyService->findFriendWelcomeReply(), $sender);

                    $member = $this->botMemberService->getUserInfo($channel->getKey(), $event->getUserId(), touch: true);

                    // 檢查會員是否存在
                    if (!$member || !$member->getMeta(BotMemberMetaKeyEnum::會員等級->value)) continue;

                    $cardTier = $member->getMeta(BotMemberMetaKeyEnum::會員等級->value);

                    $menu = $this->lineBotMenuService->getLineMenuByCardTier($cardTier);

                    if ($member->menus->count() > 0) $this->lineBotMenuService->updateLineMenuMebmer($member->menus->first()->getKey(), $member->getKey(), 'unassign');

                    if ($menu) $this->lineBotMenuService->updateLineMenuMebmer($menu->getKey(), $member->getKey(), 'assign');

                    continue;
                }

                // 封鎖好友事件
                if ($event instanceof Event\UnfollowEvent) {
                    continue;
                }

                // 文字訊息事件
                if ($event instanceof Event\MessageEvent\TextMessage) {
                    // 訊息包含 assignToAgent. 關鍵字, 代表指定綁定團隊成員
                    if (preg_match('/\bassignToAgent\.(\w+)\b/', $event->getText(), $matches) && $teamUser = $this->teamUserRepository->findOneByField('invitation_code', $matches[1])) {
                        $sender->setMeta(BotMemberMetaKeyEnum::AttributionUserId(), $teamUser->getKey());

                        $sender->save();

                        // 創建文字訊息
                        $this->chatMessageService->createTextMessage($recipient, null, $text = '已指定綁定團隊成員', ChatMessageSourceTypeEnum::主要對話);

                        // 回覆訊息
                        $this->manager->setThrow(false)->replyText($event->getReplyToken(), $text);

                        continue;
                    }

                    // 自動回覆
                    $this->replyMessage($event->getReplyToken(), $this->botAutoReplyService->findMatchingAutoReply($event->getText()), $sender);

                    continue;
                }

                // 圖文選單事件
                if ($event instanceof Event\PostbackEvent) {
                    parse_str($event->getPostbackData(), $data);

                    // 切換選單事件
                    switch ($data['type']) {
                        case ActionTypeEnum::切換選單():
                            $manager = LineBotManager::config($channel->channel_secret, $channel->channel_access_token)->setThrow(false);

                            // 返回主選單：判斷當前選單組，返回到該組的主選單
                            if (($data['menu_id'] ?? null) === 'go_home') {
                                if (!$rootMenu = $this->botMenuRepository->findMenuForMember(\App\Enums\ChannelPlatformEnum::Line官方帳號, $event->getUserId())) {
                                    $manager->unlinkRichMenu($event->getUserId());
                                    $sender->unsetMeta(BotMemberMetaKeyEnum::PageRunMenuId());
                                    break;
                                }

                                if ($botMenu = $this->botMenuRepository->findRunningMenuForPlatform(\App\Enums\ChannelPlatformEnum::Line官方帳號, $rootMenu->getKey())) {
                                    $manager->linkRichMenu($event->getUserId(), $botMenu->channels->where('id', $channel->channel_id)->first()->pivot->platform_id);
                                    $sender->setMeta(BotMemberMetaKeyEnum::PageRunMenuId(), $botMenu->channels->where('id', $channel->channel_id)->first()->pivot->platform_id);
                                    break;
                                }
                            }

                            if (!$botMenu = $this->botMenuRepository->find($data['menu_id'])) break;

                            if (!$baseChannel = $botMenu->channels->where('id', $channel->channel_id)->first()) break;

                            if (!$richMenuId = $baseChannel->pivot->platform_id) break;

                            // $manager->linkRichMenu($event->getUserId(), $richMenuId);
                            $sender->setMeta(BotMemberMetaKeyEnum::PageRunMenuId(), $richMenuId);
                            break;
                        default:
                            break;
                    }

                    continue;
                }
            }

            return 'OK';
        } catch (\LINE\LINEBot\Exception\InvalidSignatureException $e) {
            Log::error('Invalid signature');
            return Response::make(['message' => 'Invalid signature'], 403);
        } catch (\LINE\LINEBot\Exception\InvalidEventRequestException $e) {
            Log::error('Invalid event request');
            return Response::make(['message' => 'Invalid event request'], 403);
        } catch (ModelNotFoundException $e) {
            Log::error('Invalid channel');
            return Response::make(['message' => 'Invalid channel'], 404);
        } catch (\Exception $e) {
            Log::error($e->getMessage());
            return Response::make(['message' => $e->getMessage()], 400);
        }
    }

    /**
     * 回覆訊息
     */
    protected function replyMessage(string $replyToken, ?\App\Models\BotAutoReply $autoReply, ?\App\Models\BotMember $member)
    {
        if (!$autoReply) return;

        try {
            if (isset($autoReply->actions)) {
                $tags = collect($autoReply->actions)->where('type', BotAutoReplyActionsEnum::添加標籤->value)->pluck('value')->flatten()->toArray();

                $member->attachTags($tags, $member->getMorphClass());
            }

            // 建立訊息建構器
            $messageBuilder = new MultiMessageBuilder();

            $autoReply->eventMessages->each(function ($eventMessage) use ($messageBuilder, $autoReply) {
                // 轉換事件訊息為 LINE 訊息
                if (!$convert = $this->eventMessageService->saveEventMessageToArray($this->recipient, $autoReply, $eventMessage)) return;

                $messageBuilder->add(new RawMessageBuilder($convert));
            });

            info('replyMessage', ['messageBuilder' => $messageBuilder->buildMessage()]);

            $response = $this->manager->setThrow(false)->replyMessage($replyToken, $messageBuilder);

            if (!$response->ok()) throw new \Exception($response->json('message'));
        } catch (\Exception $e) {
            $autoReply->update([
                'status' => BotAutoReplyStatusEnum::停用,
                'status_message' => 'LINE Webhook 自動回覆失敗: ' . $e->getMessage(),
            ]);

            Log::build(['driver' => 'daily', 'path' => storage_path('logs/webhook/linebot/laravel.log'), 'level' => env('LOG_LEVEL', 'debug')])->error('LINE Webhook 自動回覆失敗: ' . $e->getMessage(), [
                'exception' => $e,
                'replyToken' => $replyToken,
                'autoReplyId' => $autoReply?->getKey(),
            ]);
        }
    }
}
