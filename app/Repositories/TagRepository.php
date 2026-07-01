<?php

namespace App\Repositories;

class TagRepository extends Repository
{
    /**
     * Specify Model class name
     *
     * @return string
     */
    public function model(): string
    {
        return \App\Models\Spatie\Tag::class;
    }
}
