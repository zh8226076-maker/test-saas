<?php

namespace App\Repositories;

use App\Repositories\Repository;

class BotBroadcastRepository extends Repository
{
    /**
     * Specify Model class name
     *
     * @return string
     */
    public function model(): string
    {
        return \App\Models\BotBroadcast::class;
    }
}
