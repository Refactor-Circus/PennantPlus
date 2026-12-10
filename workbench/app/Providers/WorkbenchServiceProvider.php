<?php

namespace Workbench\App\Providers;

use Dedoc\Scramble\Scramble;
use Illuminate\Contracts\Http\Kernel as HttpKernel;
use Illuminate\Foundation\Http\Kernel;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Laravel\Pennant\Feature;
use RefactorCircus\Keystone\Http\Resources\JsonResource;
use RefactorCircus\Keystone\Http\Resources\ResourceCollection;
use Workbench\App\Http\Middleware\SignInWorkbenchUser;
use Workbench\App\Models\User;

/**
 * Turns the workbench into a demo app: PennantPlus's layered store on the
 * workbench User, with the JSON API (start at /pennantplus/features) and
 * the MCP server managing its feature flags. It also configures Scramble,
 * which exports the JSON API's OpenAPI document.
 */
class WorkbenchServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        config([
            'auth.providers.users.model' => User::class,
            // Passport's `api` guard, which the API's `auth:api` asks.
            'auth.guards.api' => ['driver' => 'passport', 'provider' => 'users'],
            // Layered global + per-user values, as in a real application.
            'pennant.default' => 'pennantplus',
            'pennant.stores.pennantplus' => [
                'driver' => 'pennantplus',
                'connection' => null,
                'table' => 'features',
            ],
            'pennantplus.features' => [dirname(__DIR__).'/Features'],
            'pennantplus.scopes' => [
                User::class => [
                    'label' => 'Users',
                    'search' => ['name', 'email'],
                    'title' => 'name',
                ],
            ],
            // The OpenAPI document (openapi.json): `scramble:export` and
            // tests/OpenApi both read this one configuration, so the export
            // holds only the JSON API and nothing machine-specific.
            'scramble.api_path' => 'pennantplus',
            'scramble.ui.title' => 'PennantPlus',
            'scramble.info.version' => '2.1.0',
            'scramble.servers' => ['PennantPlus API' => 'http://localhost/pennantplus'],
        ]);
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        // Keep the workbench user signed in whatever URL is opened first.
        $this->callAfterResolving(HttpKernel::class, function (HttpKernel $kernel): void {
            if ($kernel instanceof Kernel) {
                $kernel->appendMiddlewareToGroup('web', SignInWorkbenchUser::class);
                $kernel->appendMiddlewareToGroup('api', SignInWorkbenchUser::class.':api');
            }
        });

        // No role store here, so the Gate grants the demo user every
        // PennantPlus ability, as an application's own rule would.
        Gate::before(fn (User $user, string $ability): ?bool => str_starts_with($ability, 'pennantplus.') ? true : null);

        // Scramble reads vendor classes by reflection but parses any other
        // file. A sibling checkout symlinked into vendor/ (composer.local.json)
        // resolves outside it, so pin Keystone's resource bases to reflection:
        // the document is then the same however Keystone is installed.
        Scramble::infer()->configure()->buildDefinitionsUsingReflectionFor([
            JsonResource::class,
            ResourceCollection::class,
        ]);

        // Closure features, defined the way an application would.
        Feature::define('dark-mode', fn (mixed $scope): bool => false);
        Feature::define('checkout-button-color', fn (mixed $scope): string => 'blue');
    }
}
