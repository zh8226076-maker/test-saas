<?php

namespace App\Console\Commands;

use App\Enums\BotMenu\BotMenuStatusEnum;
use App\Enums\BotMenu\BotMenuTypeEnum;
use App\Repositories\BotChannelRepository;
use App\Repositories\BotMenuRepository;
use App\Services\BotMenu\LineBotMenuService;
use Illuminate\Console\Command;

class ProcessScheduledBotMenus extends Command
{

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'menus:process-schedule';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Activate or deactivate bot menus based on their schedule';

    /** @var LineBotMenuService */
    protected $lineBotMenuService;

    /** @var BotMenuRepository */
    protected $botMenuRepository;

    /** @var BotChannelRepository */
    protected $botChannelRepository;

    /**
     * Execute the console command.
     */
    public function handle(LineBotMenuService $lineBotMenuService, BotMenuRepository $botMenuRepository, BotChannelRepository $botChannelRepository)
    {
        $this->lineBotMenuService = $lineBotMenuService;

        $this->botMenuRepository = $botMenuRepository;

        $this->botChannelRepository = $botChannelRepository;

        $nowTime = \Carbon\Carbon::now()->toDateTimeString();

        $shouldHandleRichmenus = $this->botMenuRepository->query()
            ->where(function ($query) use ($nowTime) {
                // 開始時間比現在小 => 上架
                $query
                    ->where('type', BotMenuTypeEnum::限定期間運行選單)
                    ->where('status', BotMenuStatusEnum::排程)
                    ->where('starts_at', '<=', $nowTime)
                    ->whereRaw("(ends_at >= '$nowTime' OR ends_at IS NULL)");
            })
            ->orWhere(function ($query) use ($nowTime) {
                // 開始時間比現在小 => 上架
                $query
                    ->where('type', BotMenuTypeEnum::限定期間運行選單)
                    ->where('status', BotMenuStatusEnum::運行中)
                    ->where('starts_at', '<', $nowTime)
                    ->whereRaw("(ends_at <= '$nowTime' AND ends_at IS NOT NULL)");
            })
            ->orderByRaw('ends_at IS NULL ASC')
            ->orderBy('ends_at', 'ASC')
            ->get();

        foreach ($shouldHandleRichmenus as $menu) {
            $this->info('開始處理選單: ' . $menu->getKey() . ' - ' . $menu->name);
            if ($menu->status == BotMenuStatusEnum::排程) {
                $this->lineBotMenuService->runLineBotMenu($menu->getKey());
            } else if ($menu->status == BotMenuStatusEnum::運行中) {
                $this->lineBotMenuService->stopLineBotMenu($menu->getKey());
            }
        }
    }
}
