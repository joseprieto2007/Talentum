<?php

use App\Models\ProductiveStageOption;
use Database\Seeders\DatabaseSeeder;
use Spatie\Permission\Models\Role;

test('el seeder principal carga los catálogos oficiales sin crear usuarios y conserva los permisos originales', function () {
    $this->seed(DatabaseSeeder::class);

    $this->assertDatabaseCount('roles', 4);
    $this->assertDatabaseCount('permissions', 26);
    $this->assertDatabaseCount('role_has_permissions', 32);
    $this->assertDatabaseCount('productive_stage_options', 3);
    $this->assertDatabaseCount('users', 0);

    $expected = [
        'superadministrador' => [
            'administrators.view', 'administrators.create', 'administrators.update', 'administrators.disable',
            'administrators.enable', 'dashboard.view', 'activity_logs.view',
        ],
        'administrador' => [
            'training_programs.manage', 'training_groups.manage', 'training_groups.assign', 'instructors.manage',
            'apprentices.manage', 'productive_stage_options.manage', 'imports.create', 'dashboard.view',
            'cloud_accounts.link', 'documents.view', 'activity_logs.view',
        ],
        'instructor' => [
            'companies.manage', 'productive_stages.activate', 'documents.view', 'logbooks.view',
            'logbooks.view_document', 'logbooks.approve', 'logbooks.request_correction', 'follow_up_visits.create',
            'follow_up_visits.view', 'follow_up_visits.view_document',
        ],
        'aprendiz' => [
            'logbooks.submit', 'logbooks.view', 'follow_up_visits.view', 'follow_up_visits.view_document',
        ],
    ];

    foreach ($expected as $name => $permissions) {
        expect(Role::findByName($name, 'web')->permissions->pluck('name')->all())->toEqualCanonicalizing($permissions);
    }
});

test('repetir los seeders preserva las alternativas añadidas y las modificadas', function () {
    $this->seed(DatabaseSeeder::class);
    $initial = ProductiveStageOption::where('code', 'INTERNSHIP')->firstOrFail();
    $initial->update(['name' => 'Pasantía personalizada', 'requires_company' => false, 'is_active' => false]);
    $extra = ProductiveStageOption::create([
        'code' => 'CUSTOM',
        'name' => 'Alternativa personalizada',
        'requires_company' => false,
        'is_active' => true,
    ]);
    $originalRoleIds = Role::query()->orderBy('id')->pluck('id')->all();

    $this->seed(DatabaseSeeder::class);

    $this->assertDatabaseCount('roles', 4);
    $this->assertDatabaseCount('permissions', 26);
    $this->assertDatabaseCount('role_has_permissions', 32);
    $this->assertDatabaseCount('productive_stage_options', 4);
    $this->assertDatabaseCount('users', 0);
    $this->assertModelExists($extra);
    expect(Role::query()->orderBy('id')->pluck('id')->all())->toBe($originalRoleIds);
    expect($initial->fresh()->name)->toBe('Pasantía personalizada');
    expect($initial->fresh()->requires_company)->toBeFalse();
    expect($initial->fresh()->is_active)->toBeFalse();
});
