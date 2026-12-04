<?php

namespace App\Modules\Administration\Policies;

class GroupPolicy
{
    public function viewAny($user): bool
    {
        return $user->can('administration.groups.view');
    }

    public function view($user, $group): bool
    {
        return $user->can('administration.groups.view');
    }

    public function create($user): bool
    {
        return $user->can('administration.groups.create');
    }

    public function update($user, $group): bool
    {
        return $user->can('administration.groups.update');
    }

    public function delete($user, $group): bool
    {
        return $user->can('administration.groups.delete');
    }

    public function assignPermissions($user, $group): bool
    {
        return $user->can('administration.permissions.assign');
    }
}