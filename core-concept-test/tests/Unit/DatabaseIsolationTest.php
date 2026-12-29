<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use Tests\DatabaseIsolation;

class DatabaseIsolationTest extends TestCase
{
    public function test_compose_cannot_override_test_target(): void
    {
        self::assertSame('testing', getenv('APP_ENV'));
        self::assertSame('testing', $_SERVER['APP_ENV']);
        self::assertSame(getenv('DB_CONNECTION') === 'sqlite' ? ':memory:' : 'envax_local_test', getenv('DB_DATABASE'));
        self::assertSame(getenv('DB_DATABASE'), $_SERVER['DB_DATABASE']);
    }

    public function test_rejects_cached_or_redirected_connections(): void
    {
        $safe = ['driver' => 'pgsql', 'database' => 'envax_local_test', 'host' => 'postgres', 'port' => '5432'];
        DatabaseIsolation::check('testing', 'pgsql', $safe);
        DatabaseIsolation::check('testing', 'sqlite', ['driver' => 'sqlite', 'database' => ':memory:']);
        foreach ([
            ['local', $safe],
            ['testing', ['database' => 'envax_local'] + $safe],
            ['testing', ['host' => 'remote'] + $safe],
            ['testing', ['url' => 'pgsql://postgres/envax_local'] + $safe],
            ['testing', ['write' => ['database' => 'envax_local']] + $safe],
        ] as [$env, $config]) {
            try {
                DatabaseIsolation::check($env, 'pgsql', $config);
                self::fail('Unsafe DB configuration accepted.');
            } catch (\LogicException $error) {
                self::assertStringContainsString('Unsafe', $error->getMessage());
            }
        }
    }
}
