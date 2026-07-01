<?php

namespace App\Console\Commands;

use App\Enums\BotMember\BotMemberStatusEnum;
use App\Enums\ChannelPlatformEnum;
use App\Models\BotMember;
use App\Models\SyncMemberPending;
use App\Services\BotMemberService;
use Illuminate\Console\Command;

class SyncMemberPendingCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'members:sync-pending {--limit=100 : 每次處理的數量}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = '同步暫存的會員資料';

    /**
     * Execute the console command.
     */
    public function handle(BotMemberService $botMemberService)
    {
        $limit = (int) $this->option('limit');

        // 取得未同步的暫存資料
        $pendingItems = BotMember::query()
            ->whereHas('channel', fn($query) => $query->where('platform', ChannelPlatformEnum::Line官方帳號))
            ->where('status', BotMemberStatusEnum::同步中)
            ->orderBy('created_at', 'asc')
            ->limit($limit)
            ->get();

        if ($pendingItems->isEmpty()) {
            $this->warn('沒有待同步的會員資料');
            return;
        }

        $this->info("開始同步 {$pendingItems->count()} 個會員資料...");

        [$successCount, $failCount] = [0, 0];

        foreach ($pendingItems as $item) {
            try {
                $botMemberService->getUserInfo($item->channel_id, $item->platform_user_id, touch: true);

                $successCount++;

                $this->line("✓ 已同步: {$item->platform_user_id}");
            } catch (\Exception $e) {
                $item->update([
                    'error_message' => $e->getMessage(),
                ]);

                $failCount++;

                $this->error("✗ 同步失敗: {$item->platform_user_id} - {$e->getMessage()}");
            }
        }

        $this->info("同步完成: 成功 {$successCount} 個，失敗 {$failCount} 個");
    }
}
