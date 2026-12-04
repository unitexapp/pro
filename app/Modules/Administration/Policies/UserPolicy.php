<?php

namespace App\Modules\Administration\Policies;

class UserPolicy
{
    public function viewAny($user): bool { return $user->can('administration.users.view'); }
    public function view($user, $target): bool { return $user->can('administration.users.view'); }
    public function create($user): bool { return $user->can('administration.users.create'); }
    public function update($user, $target): bool { return $user->can('administration.users.update'); }
    public function delete($user, $target): bool { return $user->can('administration.users.delete'); }
}
