<?php

namespace App\Modules\Administration\Services;

use App\Modules\Administration\Models\Permission;

class PermissionService
{
    public function paginate(int $perPage = 50)
    {
        return Permission::query()
            ->where('guard_name', config('administration.guard', 'web'))
            ->orderBy('name')
            ->paginate($perPage);
    }

    /**
     * Synchronise les permissions déclarées par les modules.
     * Les permissions non présentes dans cette liste ne sont pas supprimées.
     */
    public function synchronize(array $definitions): void
    {
        foreach ($definitions as $definition) {
            Permission::query()->updateOrCreate(
                [
                    'name' => $definition['name'],
                    'guard_name' => config('administration.guard', 'web'),
                ],
                [
                    'name' => $definition['name'],
                ]
            );
        }
    }
}
