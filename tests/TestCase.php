<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;

abstract class TestCase extends BaseTestCase
{
    public function createApplication()
    {
        $app = parent::createApplication();
        // Runs before RefreshDatabase and other test traits.
        $config = $app['config'];
        if (!$app->environment('testing') || $app->configurationIsCached()
            || $config->get('database.default') !== 'sqlite'
            || $config->get('database.connections.sqlite.driver') !== 'sqlite'
            || $config->get('database.connections.sqlite.database') !== ':memory:'
            || !empty($config->get('database.connections.sqlite.url'))
            || $config->get('cache.default') !== 'array'
            || $config->get('session.driver') !== 'array'
            || $config->get('mail.default') !== 'array') {
            throw new \RuntimeException('Unsafe testing configuration; use isolated SQLite memory and clear config cache.');
        }
        return $app;
    }

    protected function migrateSelected(array $names): void
    {
        if (!app()->environment('testing') || DB::connection()->getDriverName() !== 'sqlite'
            || DB::connection()->getDatabaseName() !== ':memory:'
            || DB::selectOne('PRAGMA database_list')->file !== '') {
            throw new \RuntimeException('Migration refused outside isolated testing database.');
        }
        foreach ($names as $name) {
            $files = glob(database_path("migrations/*_{$name}.php"));
            $this->assertCount(1, $files, $name);
            (require $files[0])->up();
        }
    }
}
