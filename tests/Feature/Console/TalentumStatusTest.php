<?php

use App\Models\ProductiveStageOption;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;

it('distingue entre seeders pendientes y cuenta raíz pendiente', function () {
    $this->artisan('talentum:status')
        ->expectsOutput('Estado de instalación: INICIALIZACIÓN DE DATOS PENDIENTE')
        ->assertFailed()
        ->run();

    $this->seed(DatabaseSeeder::class);

    $this->artisan('talentum:status')
        ->expectsOutput('Estado de instalación: SUPERADMINISTRADOR PENDIENTE')
        ->assertFailed();
});

it('detecta migraciones pendientes en el historial efectivo', function () {
    $migration = DB::table('migrations')->orderByDesc('id')->value('migration');
    DB::table('migrations')->where('migration', $migration)->delete();

    $this->artisan('talentum:status')
        ->expectsOutput('Estado de instalación: MIGRACIONES PENDIENTES')
        ->assertFailed();
});

it('informa si la base de datos configurada es inaccesible', function () {
    config(['database.connections.unavailable' => [
        ...config('database.connections.mysql'),
        'database' => 'talentum_missing_status_test',
    ]]);
    DB::setDefaultConnection('unavailable');

    try {
        $this->artisan('talentum:status')
            ->expectsOutput('Estado de instalación: BASE DE DATOS INACCESIBLE')
            ->assertFailed()
            ->run();
    } finally {
        DB::setDefaultConnection('mysql');
    }
});

it('acepta alternativas adicionales y consulta la instalación completa sin escrituras ni datos privados', function () {
    $this->seed(DatabaseSeeder::class);
    ProductiveStageOption::create([
        'code' => 'EXTRA',
        'name' => 'Alternativa adicional',
        'requires_company' => false,
        'is_active' => true,
    ]);
    $root = User::factory()->create()->assignRole('superadministrador');
    DB::flushQueryLog();
    DB::enableQueryLog();

    $this->artisan('talentum:status')
        ->expectsOutputToContain('Registrado')
        ->expectsOutput('Estado de instalación: COMPLETADO')
        ->doesntExpectOutputToContain($root->email)
        ->doesntExpectOutputToContain($root->document_number)
        ->doesntExpectOutputToContain($root->password)
        ->assertSuccessful()
        ->run();

    $queries = DB::getQueryLog();
    DB::disableQueryLog();

    expect($queries)->not->toBeEmpty();

    foreach ($queries as $query) {
        expect(strtolower($query['query']))->toStartWith('select ');
    }
});

it('detecta privilegios administrativos delegados fuera del rol raíz', function () {
    $this->seed(DatabaseSeeder::class);
    Role::create(['name' => 'operador', 'guard_name' => 'web'])->givePermissionTo('administrators.create');

    $this->artisan('talentum:status')
        ->expectsOutput('Estado de instalación: CONFIGURACIÓN INCONSISTENTE')
        ->assertFailed();
});

it('detecta permisos requeridos sin asignar', function () {
    $this->seed(DatabaseSeeder::class);
    Role::findByName('superadministrador', 'web')->revokePermissionTo('administrators.view');

    $this->artisan('talentum:status')
        ->expectsOutput('Estado de instalación: INICIALIZACIÓN DE DATOS PENDIENTE')
        ->assertFailed();
});

it('informa que una cuenta raíz inhabilitada requiere recuperación', function () {
    $this->seed(DatabaseSeeder::class);
    User::factory()->create(['administrative_status' => 'INACTIVO', 'disabled_at' => now()])
        ->assignRole('superadministrador');

    $this->artisan('talentum:status')
        ->expectsOutput('Estado de instalación: SUPERADMINISTRADOR INHABILITADO O ELIMINADO')
        ->assertFailed();
});

it('detecta la existencia de dos cuentas con el rol raíz', function () {
    $this->seed(DatabaseSeeder::class);
    User::factory()->count(2)->create()->each->assignRole('superadministrador');

    $this->artisan('talentum:status')
        ->expectsOutputToContain('Existe más de una cuenta raíz.')
        ->assertFailed();
});
