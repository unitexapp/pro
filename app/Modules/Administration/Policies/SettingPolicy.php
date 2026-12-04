<?php

namespace App\Modules\Administration\Policies;

class SettingPolicy
{
    public function viewAny($user): bool { return $user->can('administration.settings.view'); }
    public function update($user): bool { return $user->can('administration.settings.update'); }
}
