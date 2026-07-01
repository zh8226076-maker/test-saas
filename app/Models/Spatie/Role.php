<?php

namespace App\Models\Spatie;

class Role extends \Spatie\Permission\Models\Role
{
    protected $guard_name = '*';

    /**
     * 同步權限
     *
     * @param  mixed $permissions
     * @return void
     */
    public function syncPermissions(...$permissions)
    {
        $permissions = collect($permissions)->flatten()->toArray();

        $permissions = array_map(function ($permission) {
            if ($permission instanceof \BackedEnum) $permission = $permission->value;

            if (is_string($permission)) return $this->getPermissionClass()::findOrCreate($permission, $this->guard_name)->getKey();
        }, $permissions);

        return $this->permissions()->sync($permissions);
    }

    public function scopeWithUsage(\Illuminate\Database\Eloquent\Builder $query): void
    {
        $query
            ->selectRaw('roles.*, COUNT(model_has_roles.role_id) as usage_count')
            ->leftJoin('model_has_roles', 'roles.id', '=', 'model_has_roles.role_id')
            ->groupBy('roles.id');
    }
}
