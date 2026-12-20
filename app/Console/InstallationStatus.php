<?php

namespace App\Console;

use App\Models\ProductiveStageOption;
use App\Models\User;
use Database\Seeders\ProductiveStageOptionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Migrations\Migrator;
use Illuminate\Support\Facades\DB;
use PDOException;
use Spatie\Activitylog\Exceptions\InvalidConfiguration;
use Spatie\Activitylog\Support\Config as ActivitylogConfig;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class InstallationStatus
{
    public const string READY = 'SUPERADMINISTRADOR PENDIENTE';

    public const string COMPLETE = 'COMPLETADO';

    public const string RECOVERY_REQUIRED = 'SUPERADMINISTRADOR INHABILITADO O ELIMINADO';

    private const string INCONSISTENT = 'CONFIGURACIÓN INCONSISTENTE';

    public function __construct(private Migrator $migrator) {}

    /**
     * @return array{state: string, message: string, details: array<string, int|string>}
     */
    public function inspect(): array
    {
        $connection = DB::connection();
        $details = [
            'Entorno' => app()->environment(),
            'Conexión' => $connection->getName().' ('.$connection->getDriverName().')',
            'Base de datos' => $connection->getDatabaseName(),
        ];

        try {
            $connection->getPdo();
        } catch (PDOException) {
            return $this->result('BASE DE DATOS INACCESIBLE', 'Verifique la conexión configurada y vuelva a ejecutar php artisan talentum:status.', $details);
        }

        try {
            return $this->inspectDatabase($details);
        } catch (PDOException|InvalidConfiguration) {
            return $this->result(self::INCONSISTENT, 'No fue posible consultar el esquema. Revise la conexión, los permisos y php artisan migrate:status.', $details);
        }
    }

    /**
     * @param  array<string, int|string>  $details
     * @return array{state: string, message: string, details: array<string, int|string>}
     */
    private function inspectDatabase(array $details): array
    {
        $migrations = array_keys($this->migrator->getMigrationFiles([
            ...$this->migrator->paths(),
            database_path('migrations'),
        ]));
        $applied = $this->migrator->repositoryExists() ? $this->migrator->getRepository()->getRan() : [];
        $pending = array_diff($migrations, $applied);
        $details['Migraciones'] = (count($migrations) - count($pending)).'/'.count($migrations);

        if ($pending !== []) {
            return $this->result('MIGRACIONES PENDIENTES', 'Ejecute php artisan migrate y vuelva a comprobar el estado.', $details);
        }

        $activity = ActivitylogConfig::activityModelInstance();

        if (! $activity instanceof Model || config('permission.teams')) {
            return $this->result(self::INCONSISTENT, 'Revise el modelo de auditoría y la configuración de Spatie.', $details);
        }

        $tables = [
            (new User)->getTable(),
            (new ProductiveStageOption)->getTable(),
            $activity->getTable(),
            ...array_values(config('permission.table_names')),
        ];

        $connection = DB::connection();
        $expectedTables = array_map(fn (string $table): string => $connection->getTablePrefix().$table, $tables);
        $existingTables = $connection->getSchemaBuilder()->getTableListing($connection->getDatabaseName(), false);

        if (array_diff($expectedTables, $existingTables) !== []) {
            return $this->result(self::INCONSISTENT, 'Revise las tablas requeridas y la configuración de Spatie con php artisan migrate:status.', $details);
        }

        $roles = Role::query()->useWritePdo()->where('guard_name', 'web')
            ->with(['permissions' => fn (BelongsToMany $relation) => $relation->getQuery()->useWritePdo()])
            ->get()->keyBy('name');
        $permissions = Permission::query()->useWritePdo()->where('guard_name', 'web')->get();
        $options = ProductiveStageOption::query()->useWritePdo()->pluck('code');
        $initialOptions = $options->intersect(array_keys(ProductiveStageOptionSeeder::INITIAL_OPTIONS));

        $details += [
            'Roles' => $roles->count(),
            'Permisos' => $permissions->count(),
            'Asociaciones' => $roles->sum(fn (Role $role): int => $role->permissions->count()),
            'Alternativas iniciales' => $initialOptions->count(),
            'Alternativas totales' => $options->count(),
        ];

        $rootRole = $roles->get(RolePermissionSeeder::ROOT_ROLE);
        $roots = $rootRole === null ? collect() : $this->rootAccounts($rootRole)->limit(2)->get();
        $root = $roots->first();
        $needsRecovery = $root !== null && ($root->trashed() || $root->administrative_status !== 'ACTIVO' || $root->disabled_at !== null);
        $details['Superadministrador'] = match (true) {
            $roots->count() > 1 => 'Múltiples cuentas',
            $needsRecovery => 'Requiere recuperación',
            $root !== null => 'Registrado',
            default => 'Pendiente',
        };

        if ($roots->count() > 1) {
            return $this->result(self::INCONSISTENT, 'Existe más de una cuenta raíz. Se requiere recuperación administrativa.', $details);
        }

        if ($needsRecovery) {
            return $this->result(self::RECOVERY_REQUIRED, 'La cuenta raíz requiere recuperación administrativa. No se realizaron modificaciones.', $details);
        }

        $catalogMissing = $initialOptions->count() !== count(ProductiveStageOptionSeeder::INITIAL_OPTIONS);

        foreach (RolePermissionSeeder::PERMISSIONS_BY_ROLE as $name => $required) {
            $role = $roles->get($name);
            $assigned = $role?->permissions->where('guard_name', 'web')->pluck('name')->all() ?? [];
            $catalogMissing = $catalogMissing || $role === null || array_diff($required, $assigned) !== [];

            if (array_diff($assigned, $required) !== [] || $role?->permissions->count() > count($assigned)) {
                return $this->result(self::INCONSISTENT, 'La matriz de permisos no coincide con la oficial. Revise las asignaciones y ejecute php artisan db:seed.', $details);
            }
        }

        $restricted = $permissions->whereIn('name', RolePermissionSeeder::ADMINISTRATOR_PERMISSIONS)->modelKeys();
        $restrictedRole = $rootRole?->getKey();
        $roleColumn = config('permission.column_names.role_pivot_key') ?: 'role_id';
        $permissionColumn = config('permission.column_names.permission_pivot_key') ?: 'permission_id';
        $delegated = DB::table(config('permission.table_names.role_has_permissions'))->useWritePdo()
            ->whereIn($permissionColumn, $restricted)->where($roleColumn, '!=', $restrictedRole)->exists();
        $direct = DB::table(config('permission.table_names.model_has_permissions'))->useWritePdo()
            ->whereIn($permissionColumn, $restricted)->exists();

        if ($delegated || $direct || ($root !== null && (
            $root->roles()->getQuery()->useWritePdo()->count() !== 1
            || $root->permissions()->getQuery()->useWritePdo()->exists()
        ))) {
            return $this->result(self::INCONSISTENT, 'Revise las asignaciones de la cuenta raíz y la exclusividad de sus permisos administrativos.', $details);
        }

        if ($catalogMissing) {
            return $this->result('INICIALIZACIÓN DE DATOS PENDIENTE', 'Ejecute php artisan db:seed para inicializar roles, permisos y alternativas.', $details);
        }

        return $root === null
            ? $this->result(self::READY, 'Ejecute php artisan talentum:install para crear la cuenta raíz.', $details)
            : $this->result(self::COMPLETE, 'Talentum ya se encuentra instalado. Existe una cuenta de superadministrador registrada.', $details);
    }

    /** @return Builder<User> */
    public function rootAccounts(Role $role): Builder
    {
        return User::withTrashed()->role($role)->useWritePdo()
            ->select(['id', 'administrative_status', 'disabled_at', 'deleted_at']);
    }

    /**
     * @param  array<string, int|string>  $details
     * @return array{state: string, message: string, details: array<string, int|string>}
     */
    private function result(string $state, string $message, array $details): array
    {
        return ['state' => $state, 'message' => $message, 'details' => $details];
    }
}
