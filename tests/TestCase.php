<?php

declare(strict_types=1);

namespace RefactorCircus\PennantPlus\Tests;

use Illuminate\Contracts\Config\Repository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Laravel\Mcp\Server\McpServiceProvider;
use Laravel\Passport\PassportServiceProvider;
use Laravel\Pennant\PennantServiceProvider;
use Orchestra\Testbench\Concerns\WithLaravelMigrations;
use Orchestra\Testbench\TestCase as Orchestra;
use RefactorCircus\Keen\KeenServiceProvider;
use RefactorCircus\PennantPlus\PennantPlusServiceProvider;
use RefactorCircus\PennantPlus\Tests\Concerns\ConfiguresPassport;
use ReflectionClass;

abstract class TestCase extends Orchestra
{
    use ConfiguresPassport;
    use RefreshDatabase;
    use WithLaravelMigrations;

    /**
     * No test reaches the network: an HTTP call without a fake fails.
     */
    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
    }

    protected function getPackageProviders($app): array
    {
        return [
            PennantServiceProvider::class,
            PassportServiceProvider::class,
            McpServiceProvider::class,
            // Keen records PennantPlus's actions and serves its history.
            KeenServiceProvider::class,
            PennantPlusServiceProvider::class,
        ];
    }

    protected function defineDatabaseMigrations(): void
    {
        $this->loadMigrationsFrom(dirname(__DIR__).'/vendor/laravel/pennant/database/migrations');

        // Keen's audit tables, from wherever Composer installed it.
        $this->loadMigrationsFrom(dirname((string) (new ReflectionClass(KeenServiceProvider::class))->getFileName(), 2).'/database/migrations');
    }

    protected function defineEnvironment($app): void
    {
        tap($app->make(Repository::class), function (Repository $config): void {
            $config->set('app.key', 'base64:'.base64_encode(random_bytes(32)));

            $this->configurePassport($config);

            $config->set('database.default', 'testing');
            $config->set('database.connections.testing', [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
            ]);
        });
    }
}
