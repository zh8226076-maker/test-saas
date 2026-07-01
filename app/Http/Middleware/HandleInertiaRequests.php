<?php

namespace App\Http\Middleware;

use App\Enums\BotMember\BotMemberMetaKeyEnum;
use App\Enums\MetaDateKeyEnum;
use App\Repositories\BotChannelRepository;
use App\Repositories\BotMemberRepository;
use App\Repositories\TeamUserRepository;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    public function __construct(protected BotChannelRepository $botChannelRepository, protected BotMemberRepository $botMemberRepository, protected TeamUserRepository $teamUserRepository) {}

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return array_merge(parent::share($request), [
            'auth' => function () use ($request) {
                return [
                    'channel' => $this->botChannelRepository->findBaseChannel(auth('crm')->user()?->channel_id),
                    'user' => $this->botMemberRepository->findPublicProfile(auth('crm')->id()),
                    'member' => $this->botMemberRepository->findPublicProfile(auth('crm')->id()),
                    'attribution_user' => $this->teamUserRepository->findBaseProfile(auth('crm')->user()?->{BotMemberMetaKeyEnum::AttributionUserId()}),
                    'team_user' => $this->teamUserRepository->findPublicProfile(auth('store')->id()),
                ];
            },
            'flash' => function () use ($request) {
                return [
                    'success' => $request->session()->get('success'),
                    'error' => $request->session()->get('error'),
                ];
            },
            'version' => function () use ($request) {
                return exec('git describe --tags');
            },
        ]);
    }
}
