<?php

namespace App\Repositories;

use App\Repositories\Repository;

class BotTemplateRepository extends Repository
{
    /**
     * Specify Model class name
     *
     * @return string
     */
    public function model(): string
    {
        return \App\Models\BotTemplate::class;
    }
}
