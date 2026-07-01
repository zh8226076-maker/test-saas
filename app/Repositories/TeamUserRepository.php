<?php

namespace App\Repositories;

use App\Enums\MetaDateKeyEnum;

class TeamUserRepository extends Repository
{
    /**
     * Specify Model class name
     *
     * @return string
     */
    public function model(): string
    {
        return \App\Models\TeamUser::class;
    }

    /**
     * 取得基本資料
     */
    public function findBaseProfile($id): ?array
    {
        if (!$record = $this->find($id)) return null;

        $result = $record->only('id', 'name', 'invitation_code');

        return $result + [
            'picture_url'   => $record->picture_url,
        ];
    }

    /**
     * 取得公開資料
     */
    public function findPublicProfile($id): ?array
    {
        if (!$record = $this->find($id)) return null;

        $result = $record->only('id', 'name', 'invitation_code');

        $meta = $record->getMeta()->only(array_column(MetaDateKeyEnum::cases(), 'value'));

        return $result + [
            'picture_url'   => $record->picture_url,
            'meta_data'     => $meta->toArray(),
        ] + $meta->toArray();
    }
}
