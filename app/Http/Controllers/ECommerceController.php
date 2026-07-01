<?php

namespace App\Http\Controllers;

use App\Enums\BotMember\BotMemberMetaKeyEnum;
use App\Http\Controllers\Controller;
use App\Repositories\BotChannelRepository;
use Illuminate\Http\Request;

class ECommerceController extends Controller
{
    public function __construct(protected BotChannelRepository $botChannelRepository) {}

    public function redirect(Request $request)
    {
        $attributes = $request->validate([
            'channel'       => 'nullable',
            'user_id'       => 'nullable',
        ]);

        $query = http_build_query([
            'carry' => encrypt(json_encode(['member' => $attributes['user_id']])),
            'sign' => md5(route('ec.callback', ['member' => $attributes['user_id']])),
        ]);

        return redirect(sprintf('https://%s/near7/connect?', setting('tenant_domain')) . $query);
    }

    public function callback(Request $request)
    {
        $attributes = $request->validate([
            'carry'             => 'nullable',
            'crm_id'            => 'nullable',
        ]);

        try {
            if (!isset($attributes['carry']) || !isset($attributes['crm_id'])) throw new \Exception('參數不足');

            $result = json_decode(decrypt($attributes['carry']), true);

            if (!isset($result['member'])) throw new \Exception('解析參數失敗');

            $member = \App\Models\BotMember::query()->findOrFail($result['member']);

            $member->setAttribute(BotMemberMetaKeyEnum::電商帳號->value, $attributes['crm_id']);

            $member->save();

            return redirect()->route('liff.recent-orders')->with('success', '綁定成功');
        } catch (\Throwable $e) {
            return $e->getMessage();
        }
    }
}
