<?php

namespace App\Http\Controllers\Api\Tenancy;

use App\Enums\BotMember\BotMemberStatusEnum;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Response;

class DashboardController extends Controller
{
    public function botAnalysis(Request $request)
    {
        $attributes = $request->validate([
            'start' => 'required|date',
            'end'   => 'required|date',
        ]);

        try {
            $start = $attributes['start'];

            $end = $attributes['end'];

            $data['total'] = \App\Models\BotMember::count();

            $data['new'] = \App\Models\BotMember::whereBetween('created_at', [$start, $end])->count();

            $data['active'] = \App\Models\BotMember::whereBetween('updated_at',  [$start, $end])->count();

            $data['push'] = 0;

            $data['unfollow'] = \App\Models\BotMember::whereBetween('created_at',  [$start, $end])->where('status', BotMemberStatusEnum::封鎖)->count();

            $data['total_messages'] = \App\Models\ChatMessage::whereBetween('created_at',  [$start, $end])->count();

            return Response::make(['data' => $data], 200);
        } catch (\Exception $e) {
            return Response::make(['message' => $e->getMessage() ?: '請聯絡管理員'], 400);
        }
    }

    public function messageAnalysis(Request $request)
    {
        $attributes = $request->validate([
            'start' => 'required|date',
            'end'   => 'required|date',
        ]);

        try {
            $start = $attributes['start'];

            $end = $attributes['end'];

            $data = \App\Models\ChatMessage::query()
                ->select(
                    DB::raw('DATE(chat_messages.created_at) as date'),
                    'bot_channels.platform',
                    DB::raw('COUNT(*) as total')
                )
                ->join('bot_members', 'chat_messages.recipient_id', '=', 'bot_members.id')
                ->join('bot_channels', 'bot_members.channel_id', '=', 'bot_channels.id')
                ->whereBetween('chat_messages.created_at', [$start, $end])
                ->groupBy('date', 'bot_channels.platform')
                ->get();

            $data = $data->groupBy('platform');

            return Response::make(['data' => $data], 200);
        } catch (\Exception $e) {
            return Response::make(['message' => $e->getMessage() ?: '請聯絡管理員'], 400);
        }
    }
}
