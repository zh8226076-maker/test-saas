<?php

namespace App\Repositories;

use App\Repositories\Repository;

class BotAutoReplyRepository extends Repository
{
    /**
     * Specify Model class name
     *
     * @return string
     */
    public function model(): string
    {
        return \App\Models\BotAutoReply::class;
    }
}
