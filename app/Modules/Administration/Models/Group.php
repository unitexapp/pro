<?php

namespace App\Modules\Administration\Models;

use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Spatie\Permission\Models\Role as SpatieRole;

class Group extends SpatieRole
{
    public function users(): MorphToMany
    {
        $columns = config('permission.column_names');

        return $this->morphedByMany(
            config('auth.providers.users.model'),
            'model',
            config('permission.table_names.model_has_roles'),
            $columns['role_pivot_key'] ?? 'role_id',
            $columns['model_morph_key'] ?? 'model_id'
        );
    }
}
