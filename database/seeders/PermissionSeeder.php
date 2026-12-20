<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = [
            ...RolePermissionSeeder::ADMINISTRATOR_PERMISSIONS,

            // Administrative management
            'training_programs.manage',
            'training_groups.manage',
            'training_groups.assign',
            'instructors.manage',
            'apprentices.manage',
            'companies.manage',
            'productive_stage_options.manage',
            'imports.create',
            'dashboard.view',

            // Productive stages
            'productive_stages.activate',

            // Document management
            'cloud_accounts.link',
            'documents.view',

            // Logbooks
            'logbooks.submit',
            'logbooks.view',
            'logbooks.view_document',
            'logbooks.approve',
            'logbooks.request_correction',

            // Follow-up visits
            'follow_up_visits.create',
            'follow_up_visits.view',
            'follow_up_visits.view_document',

            // Activity logs
            'activity_logs.view',
        ];

        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission, 'web');
        }
    }
}
