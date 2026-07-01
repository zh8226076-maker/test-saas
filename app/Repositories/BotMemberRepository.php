<?php

namespace App\Repositories;

use App\Enums\ChannelPlatformEnum;
use App\Enums\MetaDateKeyEnum;
use App\Repositories\Criteria\BotMemberRequestCriteria;
use App\Repositories\Repository;
use Illuminate\Support\Collection;

class BotMemberRepository extends Repository
{
    protected $fieldSearchable = [
        'tags.id',
        'platform_user_id' => 'like',
        'name'             => 'like',
        'display_name'     => 'like',
    ];

    public function boot(): void
    {
        $this->pushCriteria(app(BotMemberRequestCriteria::class));
    }

    public function getFieldsSearchable(): array
    {
        return $this->fieldSearchable;
    }

    /**
     * Specify Model class name
     *
     * @return string
     */
    public function model(): string
    {
        return \App\Models\BotMember::class;
    }

    /**
     * 取得基本資料
     */
    public function findPublicProfile($id): ?array
    {
        if (!$record = $this->find($id)) return null;

        $result = $record->only('id', 'channel_id', 'name', 'display_name', 'picture_url');

        $meta = $record->getMeta()->only(array_column(MetaDateKeyEnum::cases(), 'value'));

        return $result + [
            'meta_data'     => $meta->toArray(),
        ] + $meta->toArray();
    }

    public function getMembersForPlatform(ChannelPlatformEnum|string $platform): Collection
    {
        return $this->model->whereHas('channel', fn($query) => $query->where('platform', $platform))->get();
    }
}
