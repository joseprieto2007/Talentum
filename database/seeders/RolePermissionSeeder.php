<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $rolePermissions = [
            'administrador' => [
                'training_programs.manage',
                'training_groups.manage',
                'training_groups.assign',
                'instructors.manage',
                'apprentices.manage',
                'productive_stage_options.manage',
                'imports.create',
                'dashboard.view',
                'cloud_accounts.link',
                'documents.view',
                'activity_logs.view',
            ],

            'instructor' => [
                'companies.manage',
                'productive_stages.activate',
                'documents.view',
                'logbooks.view',
                'logbooks.view_document',
                'logbooks.approve',
                'logbooks.request_correction',
                'follow_up_visits.create',
                'follow_up_visits.view',
                'follow_up_visits.view_document',
            ],

            'aprendiz' => [
                'logbooks.submit',
                'logbooks.view',
                'follow_up_visits.view',
                'follow_up_visits.view_document',
            ],
        ];

        DB::transaction(function () use ($rolePermissions) {
            foreach ($rolePermissions as $roleName => $permissions) {
                $role = Role::findByName($roleName, 'web');

                $role->syncPermissions($permissions);
            }
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
