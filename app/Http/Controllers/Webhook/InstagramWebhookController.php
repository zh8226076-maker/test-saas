<?php

namespace App\Http\Controllers\Webhook;

use App\Enums\ChannelPlatformEnum;
use App\Http\Controllers\Controller;
use App\Repositories\BotChannelRepository;
use App\Services\BotAutoReplyService;
use App\Services\BotMemberService;
use App\Services\ChatMessageService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Response;

class InstagramWebhookController extends Controller
{
    protected $manager;

    public function __construct(protected BotAutoReplyService $botAutoReplyService, protected ChatMessageService $chatMessageService, protected BotMemberService $botMemberService, protected BotChannelRepository $botChannelRepository) {}

    public function verify(Request $request)
    {
        $attributes = $request->validate([
            'hub_mode'          => 'nullable',
            'hub_challenge'     => 'required',
            'hub_verify_token'  => 'required',
        ]);

        return Response::make($attributes['hub_challenge']);
    }

    /**
     * Handle the incoming request.
     */
    public function __invoke(Request $request)
    {
        Log::build(['driver' => 'daily', 'path' => storage_path('logs/webhook/instagram/laravel.log'), 'level' => env('LOG_LEVEL', 'debug')])->debug('Received Instagram webhook payload', ['payload' => $request->all()]);

        try {
            // 解析事件訊息
            $events = $request->input('entry');

            foreach ($events as $event) {
                if (!$channel = $this->botChannelRepository->findForPlatform($event['id'], ChannelPlatformEnum::Instagram)) continue;

                try {
                    foreach ($event['messaging'] as $message) {
                        if (isset($message['message']['is_echo']) && $message['message']['is_echo'] === true) continue;

                        // 獲得會員資料
                        $member = $this->botMemberService->getUserInfo($channel->getKey(), $message['sender']['id']);
                    }
                } catch (\Exception $e) {
                    info($event);
                    continue;
                }
            }

            return 'OK';
        } catch (\Exception $e) {
            info($e);
            return Response::make(['message' => $e->getMessage()], 400);
        }
    }
}
