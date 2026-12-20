<?php

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Testing\PendingCommand;
use Spatie\Activitylog\Models\Activity;
use Symfony\Component\Console\Command\Command;

/** @param array<string, string|null> $overrides */
function answerTalentumInstaller(array $overrides = []): PendingCommand
{
    $answers = array_replace([
        'Nombres' => '  Cuenta   de prueba ',
        'Apellidos' => ' Instalación ',
        'Tipo de documento' => ' CC ',
        'Número de documento' => ' 987654321 ',
        'Correo electrónico' => ' root-demo@example.test ',
        'Teléfono (opcional)' => null,
        'Contraseña' => '  contraseña ficticia para instalación  ',
        'Confirmar contraseña' => '  contraseña ficticia para instalación  ',
    ], $overrides);

    $command = test()->artisan('talentum:install');

    foreach ($answers as $question => $answer) {
        $command->expectsQuestion($question, $answer);
    }

    return $command;
}

it('crea una cuenta raíz activa y audita la operación sin exponer la contraseña', function () {
    $this->seed(DatabaseSeeder::class);
    $password = '  contraseña ficticia para instalación  ';

    answerTalentumInstaller()
        ->expectsConfirmation('¿Desea finalizar la instalación?', 'yes')
        ->expectsOutput('Instalación completada. Cuenta de superadministrador registrada.')
        ->doesntExpectOutputToContain(trim($password))
        ->assertSuccessful()
        ->run();

    $this->assertDatabaseCount('users', 1);
    $user = User::sole();
    expect($user->first_names)->toBe('Cuenta de prueba');
    expect($user->last_names)->toBe('Instalación');
    expect($user->document_type)->toBe('CC');
    expect($user->document_number)->toBe('987654321');
    expect($user->email)->toBe('root-demo@example.test');
    expect($user->phone)->toBeNull();
    expect($user->administrative_status)->toBe('ACTIVO');
    expect($user->disabled_at)->toBeNull();
    expect($user->email_verified_at)->toBeNull();
    expect($user->getRoleNames()->all())->toBe(['superadministrador']);
    expect($user->getDirectPermissions())->toBeEmpty();
    expect($user->password)->not->toBe($password);
    expect(Hash::check($password, $user->password))->toBeTrue();
    expect(Hash::check(trim($password), $user->password))->toBeFalse();

    $activity = Activity::sole();
    expect($activity->log_name)->toBe('system');
    expect($activity->event)->toBe('initial_superadmin_created');
    expect($activity->subject->is($user))->toBeTrue();
    expect($activity->causer_id)->toBeNull();
    expect($activity->created_at)->not->toBeNull();
    expect($activity->properties->all())->toBe(['origin' => 'artisan']);
    expect($activity->attribute_changes)->toBeEmpty();
});

it('rechaza la identidad duplicada aunque el usuario esté eliminado lógicamente', function (string $field, string $message) {
    $this->seed(DatabaseSeeder::class);
    $existing = User::factory()->create($field === 'Correo electrónico'
        ? ['email' => 'root-demo@example.test']
        : ['document_type' => 'CC', 'document_number' => '987654321']);
    $existing->delete();

    answerTalentumInstaller()->expectsOutput($message)->assertFailed()->run();

    $this->assertDatabaseCount('users', 1);
    $this->assertDatabaseCount('activity_log', 0);
})->with([
    'correo' => ['Correo electrónico', 'El correo electrónico ya está registrado.'],
    'documento' => ['Número de documento', 'El documento ya está registrado para ese tipo.'],
]);

it('rechaza contraseñas inválidas sin crear cuentas ni eventos', function (string $password, string $confirmation, string $message) {
    $this->seed(DatabaseSeeder::class);

    answerTalentumInstaller(['Contraseña' => $password, 'Confirmar contraseña' => $confirmation])
        ->expectsOutput($message)
        ->assertFailed()
        ->run();

    $this->assertDatabaseCount('users', 0);
    $this->assertDatabaseCount('activity_log', 0);
})->with([
    'mínimo' => ['corta', 'corta', 'La contraseña debe tener al menos 15 caracteres.'],
    'confirmación exacta' => ['contraseña ficticia ', 'contraseña ficticia', 'Las contraseñas no coinciden.'],
    'límite bcrypt en bytes' => [str_repeat('ñ', 37), str_repeat('ñ', 37), 'Bcrypt admite contraseñas de hasta 72 bytes.'],
]);

it('permite contraseñas superiores a 72 bytes cuando el proyecto usa Argon2id', function () {
    config(['hashing.driver' => 'argon2id']);
    $this->seed(DatabaseSeeder::class);
    $password = ' '.str_repeat('frase larga ', 10).' ';

    answerTalentumInstaller(['Contraseña' => $password, 'Confirmar contraseña' => $password])
        ->expectsConfirmation('¿Desea finalizar la instalación?', 'yes')
        ->assertSuccessful()
        ->run();

    expect(Hash::check($password, User::sole()->password))->toBeTrue();
});

it('cancela sin persistir al rechazar la confirmación final', function () {
    $this->seed(DatabaseSeeder::class);

    answerTalentumInstaller()
        ->expectsConfirmation('¿Desea finalizar la instalación?', 'no')
        ->expectsOutput('Instalación cancelada. No se realizaron modificaciones.')
        ->assertSuccessful()
        ->run();

    $this->assertDatabaseCount('users', 0);
    $this->assertDatabaseCount('activity_log', 0);
});

it('no permite iniciar la instalación sin los seeders ni en modo no interactivo', function () {
    $this->artisan('talentum:install')->expectsOutputToContain('php artisan db:seed')->assertFailed()->run();
    $this->seed(DatabaseSeeder::class);

    $this->artisan('talentum:install', ['--no-interaction' => true])
        ->expectsOutputToContain('terminal interactiva')
        ->assertFailed()
        ->run();

    $this->assertDatabaseCount('users', 0);
});

it('no reemplaza una cuenta raíz existente', function (string $state, int $exitCode, string $message) {
    $this->seed(DatabaseSeeder::class);
    $root = User::factory()->create([
        'administrative_status' => $state === 'inhabilitada' ? 'INACTIVO' : 'ACTIVO',
        'disabled_at' => $state === 'inhabilitada' ? now() : null,
    ])->assignRole('superadministrador');

    if ($state === 'eliminada') {
        $root->delete();
    }

    $before = $root->fresh()->getRawOriginal();

    $this->artisan('talentum:install')->expectsOutputToContain($message)->assertExitCode($exitCode)->run();

    $this->assertDatabaseCount('users', 1);
    $this->assertDatabaseCount('activity_log', 0);
    expect($root->fresh()->getRawOriginal())->toBe($before);
})->with([
    'activa' => ['activa', Command::SUCCESS, 'Talentum ya se encuentra instalado.'],
    'inhabilitada' => ['inhabilitada', Command::FAILURE, 'recuperación administrativa'],
    'eliminada' => ['eliminada', Command::FAILURE, 'recuperación administrativa'],
]);

it('vuelve a verificar la existencia de la cuenta raíz después de bloquear el rol', function () {
    $this->seed(DatabaseSeeder::class);
    $competingRoot = null;
    DB::listen(function (QueryExecuted $query) use (&$competingRoot): void {
        if ($competingRoot === null && str_contains($query->sql, 'from `roles`') && str_ends_with($query->sql, 'for update')) {
            $competingRoot = User::factory()->create();
            $competingRoot->assignRole('superadministrador');
        }
    });

    answerTalentumInstaller()
        ->expectsConfirmation('¿Desea finalizar la instalación?', 'yes')
        ->expectsOutputToContain('Ya existe una cuenta de superadministrador.')
        ->assertFailed()
        ->run();

    expect(User::sole()->is($competingRoot))->toBeTrue();
    $this->assertDatabaseCount('model_has_roles', 1);
    $this->assertDatabaseCount('activity_log', 0);
});

it('revierte la cuenta y el rol si falla la auditoría', function () {
    $this->seed(DatabaseSeeder::class);
    Activity::creating(fn () => throw new RuntimeException('Fallo simulado de auditoría.'));

    answerTalentumInstaller()
        ->expectsConfirmation('¿Desea finalizar la instalación?', 'yes')
        ->expectsOutputToContain('No se pudo completar la instalación.')
        ->doesntExpectOutputToContain('Fallo simulado')
        ->assertFailed()
        ->run();

    $this->assertDatabaseCount('users', 0);
    $this->assertDatabaseCount('model_has_roles', 0);
    $this->assertDatabaseCount('activity_log', 0);
});
