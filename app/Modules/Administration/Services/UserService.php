<?php

namespace App\Modules\Administration\Services;

use App\Modules\Administration\Models\Group;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class UserService
{
    /**
     * Retourne les utilisateurs avec leur groupe principal.
     */
    public function paginate(array $filters = [], int $perPage = 20)
    {
        $userModel = config('auth.providers.users.model');
        $query = $userModel::query()->with('roles');

        if (! empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function (Builder $builder) use ($search) {
                $builder->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if (array_key_exists('is_active', $filters)) {
            $query->where('is_active', (bool) $filters['is_active']);
        }

        return $query->orderBy('id')->paginate($perPage);
    }

    public function create(array $data)
    {
        $userModel = config('auth.providers.users.model');
        $user = new $userModel;

        $user->forceFill([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
        ]);

        if (array_key_exists('phone', $data)) {
            $user->setAttribute('phone', $data['phone']);
        }

        if (array_key_exists('is_active', $data)) {
            $user->setAttribute('is_active', $data['is_active']);
        }

        $user->save();

        if (! empty($data['group_id'])) {
            $this->assignGroup($user, (int) $data['group_id']);
        }

        return $user->load('roles');
    }

    public function update(int $id, array $data)
    {
        return DB::transaction(function () use ($id, $data) {
            $userModel = config('auth.providers.users.model');
            $user = $userModel::query()->findOrFail($id);

            $this->protectSuperAdmin($user);

            $attributes = array_intersect_key($data, array_flip([
                'name', 'email', 'phone', 'is_active',
            ]));

            if (! empty($data['password'])) {
                $attributes['password'] = Hash::make($data['password']);
            }

            $isBeingDeactivated = array_key_exists('is_active', $data)
                && $user->is_active
                && ! (bool) $data['is_active'];

            $user->forceFill($attributes)->save();

            if ($isBeingDeactivated) {
                $user->tokens()->delete();
            }

            if (array_key_exists('group_id', $data)) {
                if ($data['group_id'] === null) {
                    $user->syncRoles([]);
                } else {
                    $this->assignGroup($user, (int) $data['group_id']);
                }
            }

            return $user->refresh()->load('roles');
        });
    }

    public function delete(int $id): void
    {
        $userModel = config('auth.providers.users.model');
        $user = $userModel::query()->findOrFail($id);

        $this->protectSuperAdmin($user);
        $user->delete();
    }

    public function assignGroup($user, int $groupId): void
    {
        $group = Group::query()->findOrFail($groupId);
        $guard = config('administration.guard', 'web');

        if ($group->guard_name !== $guard) {
            throw ValidationException::withMessages([
                'group_id' => 'Ce groupe utilise un guard différent.',
            ]);
        }

        // syncRoles garantit qu'un utilisateur ne conserve qu'un seul groupe.
        $user->syncRoles([$group]);
    }

    private function protectSuperAdmin($user): void
    {
        $superAdminId = config('administration.super_admin_id');

        if ($superAdminId !== null && (string) $user->getKey() === (string) $superAdminId) {
            throw ValidationException::withMessages([
                'user' => 'Le compte Super Admin ne peut pas être modifié ou supprimé ici.',
            ]);
        }
    }
}
