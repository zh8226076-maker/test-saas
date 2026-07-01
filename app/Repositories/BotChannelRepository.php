<?php

namespace App\Repositories;

use App\Enums\BotChannel\BotChannelStatusEnum;
use App\Enums\ChannelPlatformEnum;
use App\Repositories\Repository;

class BotChannelRepository extends Repository
{
    /**
     * Specify Model class name
     *
     * @return string
     */
    public function model(): string
    {
        return \App\Models\BotChannel::class;
    }

    public function findBaseChannel($id): ?array
    {
        if (!$record = $this->find($id)) return null;

        $result = $record->only('id', 'platform', 'name', 'picture_url');

        return $result;
    }

    public function getForPlatform(string|ChannelPlatformEnum $platform, array $ids = null)
    {
        return $this->model->when(isset($ids), fn ($query) => $query->whereKey($ids))->where('platform', $platform)->get();
    }

    public function getActiveForPlatform(string|ChannelPlatformEnum $platform, array $ids = null)
    {
        return $this->model->when(isset($ids), fn ($query) => $query->whereKey($ids))->where('platform', $platform)->where('status', BotChannelStatusEnum::運作中)->get();
    }

    public function findForPlatform(string $channelId, string|ChannelPlatformEnum $platform)
    {
        return $this->model->whereKey($channelId)->where('platform', $platform)->first();
    }
}
