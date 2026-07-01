<?php

namespace App\Http\Controllers\Store;

use App\Enums\ChannelPlatformEnum;
use App\Http\Controllers\Controller;
use App\Repositories\BotChannelRepository;
use Illuminate\Http\Request;

class StoreServiceController extends Controller
{
    public function __construct(protected BotChannelRepository $botChannelRepository)
    {
    }

    /**
     * 專員二維碼
     */
    public function qrcode(Request $request)
    {
        return \Inertia\Inertia::render('Store/QrCode', [
            'channels' => $this->botChannelRepository->getForPlatform(ChannelPlatformEnum::Line官方帳號),
        ]);
    }
}
