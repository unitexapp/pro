<?php

namespace App\Modules\Administration\Database\Seeders;

use Illuminate\Database\Seeder;
use App\Modules\Administration\Services\PermissionService;

class AdministrationPermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionService::class)->synchronize([
            ['name' => 'administration.users.view'],
            ['name' => 'administration.users.create'],
            ['name' => 'administration.users.update'],
            ['name' => 'administration.users.delete'],

            ['name' => 'administration.groups.view'],
            ['name' => 'administration.groups.create'],
            ['name' => 'administration.groups.update'],
            ['name' => 'administration.groups.delete'],

            ['name' => 'administration.permissions.view'],
            ['name' => 'administration.permissions.assign'],

            ['name' => 'administration.settings.view'],
            ['name' => 'administration.settings.update'],
        ]);
    }
}
