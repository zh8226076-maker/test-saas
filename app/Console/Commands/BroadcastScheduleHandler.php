<?php

namespace App\Console\Commands;

use App\Enums\BotBroadcast\BotBroadcastStatusEnum;
use App\Enums\BotMember\BotMemberStatusEnum;
use Illuminate\Console\Command;

class BroadcastScheduleHandler extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'sned:broadcast';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        // 取得現在時間
        $nowTime = \Carbon\Carbon::now();

        $broadcasts = \App\Models\BotBroadcast::query()
            ->where(fn($query) => $query->where('scheduled_at', '<=', $nowTime)->orWhereNull('scheduled_at'))
            ->whereIn('status', [BotBroadcastStatusEnum::進行中, BotBroadcastStatusEnum::已排定])
            ->whereNull('last_broadcast_at')
            ->get();

        $broadcasts->each(function ($broadcast) {
            try {
                $memberQuery = \App\Models\BotMember::query()
                    ->where('status', BotMemberStatusEnum::追蹤)
                    ->whereHas('channel', fn($query) => $query->where('id', $broadcast->platform));

                // 處理所有篩選條件
                foreach ($broadcast->criteria as $criterion) {
                    switch ($criterion['key']) {
                        case 'tag':
                            $memberQuery->whereHas('tags', function ($query) use ($criterion) {
                                $query
                                    ->where('tags.id', $criterion['value'])
                                    ->where('tags.type', \App\Models\BotMember::class);
                            });
                            break;
                        case 'userMetas':
                            $metaKey = $criterion['value'];
                            $metaValue = $criterion[$metaKey] ?? null;

                            if ($metaKey === 'platform_user_id') $memberQuery->where('platform_user_id', $metaValue);
                            else $memberQuery->whereMeta($metaKey, $metaValue);

                            break;
                    }
                }

                $botMember = $memberQuery->get();

                $botMember->each(fn($member) => $member->notify(new \App\Notifications\MemberBroadcastNotification($broadcast)));

                $broadcast->update([
                    'last_broadcast_at' => now(),
                    'status' => BotBroadcastStatusEnum::已完成,
                    'status_message' => null,
                ]);
            } catch (\Throwable $e) {
                $broadcast->update([
                    'status' => BotBroadcastStatusEnum::已失敗,
                    'status_message' => $e->getMessage(),
                ]);
            }
        });
    }
}
