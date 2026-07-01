<?php

namespace App\Repositories;

use App\Enums\BotMenu\BotMenuStatusEnum;
use App\Enums\BotMenu\BotMenuTypeEnum;
use App\Enums\ChannelPlatformEnum;
use App\Repositories\Repository;

class BotMenuRepository extends Repository
{
    /**
     * Specify Model class name
     *
     * @return string
     */
    public function model(): string
    {
        return \App\Models\BotMenu::class;
    }

    public function firstOrDefault(array $attributes, string $menuId = null)
    {
        $menu = $this->firstOrNew(['id' => $menuId ?? null], $newData = [
            'parent_id'     => $parentId = ($attributes['parent_id'] ?? null),
            'platform'      => $attributes['platform'],
            'type'          => $attributes['type'],
            'name'          => $attributes['name'],
            'is_default'    => true,
            'starts_at'     => $attributes['starts_at'] ?? null,
            'ends_at'       => $attributes['ends_at'] ?? null,
        ]);

        if ($menu->type === BotMenuTypeEnum::群組選單 || $parentId) {
            $newData['is_default'] = false;
        }

        return $menu->fill($newData);
    }

    public function findMenuForMember(string|ChannelPlatformEnum $platform, string $memberId)
    {
        return $this->model
            ->whereHas('members', fn ($query) => $query->where('bot_members.platform_user_id', $memberId))
            ->where('type', BotMenuTypeEnum::群組選單)
            ->where('platform', $platform)
            ->first();
    }

    public function findBaseMenuForPlatform(string|ChannelPlatformEnum $platform, ?string $parentId, string|BotMenuStatusEnum $status = null)
    {
        return $this->model
            ->where('parent_id', $parentId)
            ->where('type', BotMenuTypeEnum::常態性運行選單)
            ->where('platform', $platform)
            ->when($status, fn ($query) => $query->where('status', $status))
            ->first();
    }

    public function findRunningMenuForPlatform(string|ChannelPlatformEnum $platform, string $parentId)
    {
        return $this->model
            ->where('parent_id', $parentId)
            ->whereIn('type', [BotMenuTypeEnum::常態性運行選單, BotMenuTypeEnum::限定期間運行選單])
            ->where('platform', $platform)
            ->where('status', BotMenuStatusEnum::運行中)
            ->orderByRaw('CASE type WHEN ? THEN 0 WHEN ? THEN 1 ELSE 2 END', [
                BotMenuTypeEnum::限定期間運行選單->value,
                BotMenuTypeEnum::常態性運行選單->value,
            ])
            ->first();
    }

    public function getOverlappingMenus(string|ChannelPlatformEnum $platform, mixed $startsAt, mixed $endsAt, string $excludeId = null, string $parentId = null)
    {
        $query = $this->model
            ->where('parent_id', $parentId)
            ->where('platform', $platform)
            ->where('type', BotMenuTypeEnum::限定期間運行選單)
            ->where(function ($query) use ($startsAt, $endsAt) {
                if ($startsAt && $endsAt) {
                    $query
                        ->where('starts_at', '<', $endsAt)
                        ->where('ends_at', '>', $startsAt);
                } elseif ($startsAt) {
                    $query
                        ->where('starts_at', '<', $startsAt)
                        ->where('ends_at', '>', $startsAt);
                } elseif ($endsAt) {
                    $query
                        ->where('starts_at', '<', $endsAt)
                        ->where('ends_at', '>', $endsAt);
                }
            });

        if ($excludeId) $query->where('id', '!=', $excludeId);

        return $query->get();
    }

    /**
     * 依 card_tier（存於 bot_menus_meta）取得群組選單
     */
    public function firstByCardTier(string $cardTier)
    {
        $table = $this->model->getTable();

        return $this->model
            ->where("{$table}.type", BotMenuTypeEnum::群組選單)
            ->whereMeta('card_tier', $cardTier)
            ->firstOrFail();
    }
}
