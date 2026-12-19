<?php

namespace Tests;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected function beforeRefreshingDatabase(): void
    {
        self::verifyDatabaseTarget();
    }

    public static function verifyDatabaseTarget(): void
    {
        if (app()->configurationIsCached() || ! app()->environment('testing')
            || config('database.default') !== 'mysql'
            || config('database.connections.mysql.driver') !== 'mysql'
            || config('database.connections.mysql.database') !== 'talentum_testing'
            || filled(config('database.connections.mysql.url'))) {
            throw new RuntimeException('Reconstrucción bloqueada: configuración de pruebas no autorizada.');
        }

        if (DB::connection()->getPdo()->query('SELECT DATABASE()')->fetchColumn() !== 'talentum_testing') {
            throw new RuntimeException('Reconstrucción bloqueada: destino efectivo de escritura no autorizado.');
        }
    }
}
