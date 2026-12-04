<?php

namespace App\Modules\Administration\Policies;

class PermissionPolicy
{
    public function viewAny($user): bool { return $user->can('administration.permissions.view'); }
    public function update($user): bool { return $user->can('administration.permissions.assign'); }
}
