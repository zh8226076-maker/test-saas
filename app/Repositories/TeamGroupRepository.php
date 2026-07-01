<?php

namespace App\Repositories;

class TeamGroupRepository extends Repository
{
    /**
     * Specify Model class name
     *
     * @return string
     */
    public function model(): string
    {
        return \App\Models\TeamGroup::class;
    }
}
