<?php

namespace App\Http\Controllers\Webhook;

use App\Enums\ChannelPlatformEnum;
use App\Http\Controllers\Controller;
use App\Repositories\BotChannelRepository;
use App\Services\BotAutoReplyService;
use App\Services\BotMemberService;
use App\Services\ChatMessageService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Response;
use Support\Core\TelegramBotManager;

class TelegramWebhookController extends Controller
{
    /** @var TelegramBotManager */
    protected $manager;

    public function __construct(protected BotAutoReplyService $botAutoReplyService, protected ChatMessageService $chatMessageService, protected BotMemberService $botMemberService, protected BotChannelRepository $botChannelRepository)
    {
        $this->manager = app(TelegramBotManager::class);
    }

    /**
     * Handle the incoming request.
     */
    public function __invoke(Request $request)
    {
        Log::build(['driver' => 'daily', 'path' => storage_path('logs/webhook/telegram/laravel.log'), 'level' => env('LOG_LEVEL', 'debug')])->debug('Received Telegram webhook payload', ['payload' => $request->all()]);

        try {
            if (!$channel = $this->botChannelRepository->findForPlatform($request->route('channel'), ChannelPlatformEnum::Telegram)) throw new ModelNotFoundException();

            // 初始化 Telegram Bot
            $this->manager->configure($channel->access_token);

            // 解析事件訊息
            $event = $this->manager->parseEvent($request);

            if (!isset($event['message'])) return 'OK';

            $message = $event['message'];

            // 獲得會員資料
            $member = $this->botMemberService->getUserInfo($channel->getKey(), $message['from']['id'], touch: true);

            if (!isset($message['text'])) return 'OK';

            return 'OK';
        } catch (ModelNotFoundException $e) {
            info($e);
            return Response::make(['message' => 'Invalid channel'], 404);
        } catch (\Exception $e) {
            info($e);
            return Response::make(['message' => $e->getMessage()], 400);
        }
    }
}
