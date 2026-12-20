<?php

namespace App\Console\Commands;

use App\Console\InstallationStatus;
use App\Models\User;
use Closure;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use RuntimeException;
use SensitiveParameter;
use Spatie\Activitylog\Support\Config as ActivitylogConfig;
use Spatie\Permission\Models\Role;
use Symfony\Component\Console\Exception\RuntimeException as ConsoleException;
use Symfony\Component\Console\Question\Question;
use Throwable;

#[Signature('talentum:install')]
#[Description('Crea la cuenta inicial de superadministrador de Talentum')]
class InstallTalentum extends Command
{
    public function handle(InstallationStatus $installation): int
    {
        $this->info('TALENTUM · Configuración inicial del sistema');
        $status = $installation->inspect();

        if ($status['state'] !== InstallationStatus::READY) {
            $this->line($status['message'].' Estado: '.$status['state'].'.');
            $this->line('No se realizaron modificaciones.');

            return $status['state'] === InstallationStatus::COMPLETE ? self::SUCCESS : self::FAILURE;
        }

        if (! $this->input->isInteractive()) {
            $this->error('Ejecute php artisan talentum:install en una terminal interactiva.');

            return self::FAILURE;
        }

        $connection = (new User)->getConnection();
        $activity = ActivitylogConfig::activityModelInstance();

        if (! $activity instanceof Model || $activity->getConnection() !== $connection
            || ! config('activitylog.enabled') || config('activitylog.buffer.enabled')) {
            $this->error('Configure la auditoría de Spatie sin búfer en la misma conexión antes de ejecutar php artisan talentum:install.');

            return self::FAILURE;
        }

        $this->line('Creación del superadministrador');

        try {
            $data = [
                'first_names' => Str::squish((string) $this->ask('Nombres')),
                'last_names' => Str::squish((string) $this->ask('Apellidos')),
                'document_type' => Str::squish((string) $this->ask('Tipo de documento')),
                'document_number' => Str::squish((string) $this->ask('Número de documento')),
                'email' => Str::trim((string) $this->ask('Correo electrónico')),
                'phone' => Str::trim((string) $this->ask('Teléfono (opcional)')),
                'password' => $this->readPassword('Contraseña'),
                'password_confirmation' => $this->readPassword('Confirmar contraseña'),
            ];
        } catch (ConsoleException) {
            $this->error('Entrada cancelada o no disponible de forma segura. No se realizaron modificaciones.');

            return self::FAILURE;
        }

        $data['phone'] = $data['phone'] === '' ? null : $data['phone'];
        $validator = Validator::make($data, [
            'first_names' => ['required', 'string', 'max:100'],
            'last_names' => ['required', 'string', 'max:100'],
            'document_type' => ['required', 'string', 'max:12'],
            'document_number' => ['bail', 'required', 'string', 'max:32', Rule::unique(User::class)->where('document_type', $data['document_type'])],
            'email' => ['bail', 'required', 'string', 'email', 'max:254', Rule::unique(User::class)],
            'phone' => ['nullable', 'string', 'max:32'],
            'password' => ['bail', 'required', 'string', 'min:15', 'confirmed', $this->validatePassword(...)],
        ], [
            'required' => 'El campo :attribute es obligatorio.',
            'max' => 'El campo :attribute admite hasta :max caracteres.',
            'email.email' => 'El correo electrónico no es válido.',
            'email.unique' => 'El correo electrónico ya está registrado.',
            'document_number.unique' => 'El documento ya está registrado para ese tipo.',
            'password.min' => 'La contraseña debe tener al menos 15 caracteres.',
            'password.confirmed' => 'Las contraseñas no coinciden.',
        ], [
            'first_names' => 'nombres',
            'last_names' => 'apellidos',
            'document_type' => 'tipo de documento',
            'document_number' => 'número de documento',
            'email' => 'correo electrónico',
            'phone' => 'teléfono',
            'password' => 'contraseña',
        ]);

        try {
            if ($validator->fails()) {
                foreach ($validator->errors()->all() as $error) {
                    $this->error($error);
                }

                return self::FAILURE;
            }

            if (! $this->confirm('¿Desea finalizar la instalación?')) {
                $this->line('Instalación cancelada. No se realizaron modificaciones.');

                return self::SUCCESS;
            }

            $attributes = Arr::except($validator->validated(), 'password_confirmation');
            $created = $connection->transaction(fn (): bool => $this->createRoot($installation, $attributes));
        } catch (Throwable) {
            $this->error('No se pudo completar la instalación. Verifique el estado y la configuración de auditoría con php artisan talentum:status.');

            return self::FAILURE;
        }

        if (! $created) {
            $this->warn('Ya existe una cuenta de superadministrador. No se realizaron modificaciones.');
            $this->line('Consulte php artisan talentum:status para verificar si se requiere recuperación administrativa.');

            return self::FAILURE;
        }

        $this->info('Instalación completada. Cuenta de superadministrador registrada.');

        return self::SUCCESS;
    }

    private function readPassword(string $label): string
    {
        $question = (new Question($label))->setHidden(true)->setHiddenFallback(false)->setTrimmable(false);

        // Descarta solo el fin de línea de la terminal; los espacios pertenecen a la contraseña.
        return preg_replace('/\r?\n\z/', '', (string) $this->output->askQuestion($question)) ?? '';
    }

    private function validatePassword(string $attribute, #[SensitiveParameter] string $password, Closure $fail): void
    {
        if (Hash::isHashed($password) || str_contains($password, "\0")) {
            $fail('Introduzca una contraseña válida en texto plano.');
        }

        if (config('hashing.driver') === 'bcrypt' && strlen($password) > 72) {
            $fail('Bcrypt admite contraseñas de hasta 72 bytes.');
        }
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createRoot(InstallationStatus $installation, #[SensitiveParameter] array $attributes): bool
    {
        $role = Role::query()->where(['name' => RolePermissionSeeder::ROOT_ROLE, 'guard_name' => 'web'])
            ->lockForUpdate()->firstOrFail();

        if ($installation->rootAccounts($role)->lockForUpdate()->first() !== null) {
            return false;
        }

        $user = new User($attributes);
        $user->administrative_status = 'ACTIVO';
        $user->save();
        $user->assignRole($role);

        $activity = activity('system')
            ->performedOn($user)
            ->causedByAnonymous()
            ->event('initial_superadmin_created')
            ->withProperty('origin', 'artisan')
            ->log('Creación del superadministrador inicial');

        if (! $activity instanceof Model || ! $activity->exists) {
            throw new RuntimeException('No se registró la actividad de instalación.');
        }

        return true;
    }
}
