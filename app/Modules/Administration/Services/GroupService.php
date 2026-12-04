<?php

namespace App\Modules\Administration\Services;

use App\Modules\Administration\Models\Group;
use Illuminate\Validation\ValidationException;

class GroupService
{
    public function paginate(int $perPage = 20)
    {
        return Group::query()
            ->where('guard_name', config('administration.guard', 'web'))
            ->withCount('users')
            ->with('permissions')
            ->orderBy('name')
            ->paginate($perPage);
    }

    public function create(array $data): Group
    {
        return Group::query()->create([
            'name' => $data['name'],
            'guard_name' => config('administration.guard', 'web'),
        ]);
    }

    public function update(int $id, array $data): Group
    {
        $group = Group::query()->findOrFail($id);
        $this->protectSystemGroup($group);

        $group->update(['name' => $data['name']]);

        return $group->refresh();
    }

    public function delete(int $id): void
    {
        $group = Group::query()->withCount('users')->findOrFail($id);
        $this->protectSystemGroup($group);

        if ($group->users_count > 0) {
            throw ValidationException::withMessages([
                'group' => 'Impossible de supprimer un groupe qui contient des utilisateurs.',
            ]);
        }

        $group->delete();
    }

    public function syncPermissions(int $id, array $permissionIds): Group
    {
        $group = Group::query()->findOrFail($id);
        $this->protectSystemGroup($group);

        $permissionModel = config('permission.models.permission');
        $permissions = $permissionModel::query()
            ->where('guard_name', config('administration.guard', 'web'))
            ->whereIn('id', $permissionIds)
            ->get();

        if ($permissions->count() !== count(array_unique($permissionIds))) {
            throw ValidationException::withMessages([
                'permission_ids' => 'Une ou plusieurs permissions sont invalides.',
            ]);
        }

        $group->syncPermissions($permissions);

        return $group->refresh()->load('permissions');
    }

    private function protectSystemGroup(Group $group): void
    {
        $protected = config('administration.protected_groups', ['super-admin']);

        if (in_array($group->name, $protected, true)) {
            throw ValidationException::withMessages([
                'group' => 'Ce groupe système est protégé.',
            ]);
        }
    }
}
