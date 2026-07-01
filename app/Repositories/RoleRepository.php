<?php

namespace App\Repositories;

use Spatie\Permission\Models\Role;

class RoleRepository extends Repository
{
    /**
     * Specify Model class name
     *
     * @return string
     */
    public function model(): string
    {
        return \App\Models\Spatie\Role::class;
    }
}
