<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        foreach (array_keys(RolePermissionSeeder::PERMISSIONS_BY_ROLE) as $role) {
            Role::findOrCreate($role, 'web');
        }
    }
}
