<?php

namespace Tests;

final class DatabaseIsolation
{
    public static function check(string $environment, string $connection, array $config): void
    {
        $database = $config['database'] ?? null;
        $memory = $connection === 'sqlite' && $database === ':memory:';
        $postgres = $connection === 'pgsql' && $database === 'envax_local_test'
            && in_array([$config['host'] ?? null, (string) ($config['port'] ?? '')], [
                ['postgres', '5432'], ['127.0.0.1', '55432'], ['localhost', '55432'],
            ], true);

        if ($environment !== 'testing' || ($config['driver'] ?? null) !== $connection
            || (! $memory && ! $postgres) || ! empty($config['url'])
            || isset($config['read']) || isset($config['write'])) {
            throw new \LogicException('Unsafe PHPUnit database target. Check test settings and cached configuration.');
        }
    }
}
