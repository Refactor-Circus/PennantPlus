<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Laravel\Mcp\Server\Registrar;
use Laravel\Pennant\Feature;
use RefactorCircus\Keystone\Testing\ConfigShape;
use RefactorCircus\PennantPlus\Domains\Feature\Mcp\Tools\PurgeFeatureTool;
use RefactorCircus\PennantPlus\Domains\Feature\Mcp\Tools\SetFeatureValueTool;
use RefactorCircus\PennantPlus\PennantPlusServiceProvider;

it('ships a config that follows the suite pattern', function (): void {
    ConfigShape::assertFollowsSuitePattern('pennantplus', dirname(__DIR__, 2).'/config/pennantplus.php');
});

it('serves the API and web MCP behind auth:api by default, and no local MCP outside local', function (): void {
    expect(Route::has('pennantplus.features.index'))->toBeTrue()
        ->and(Route::getRoutes()->getByName('pennantplus.features.index')?->gatherMiddleware())->toContain('api', 'auth:api')
        ->and(app(Registrar::class)->getWebServer('mcp/pennantplus'))->not->toBeNull()
        ->and(app(Registrar::class)->getLocalServer('pennantplus'))->toBeNull();
});

it('registers the local MCP server under APP_ENV=local', function (): void {
    $previous = getenv('APP_ENV');

    putenv('APP_ENV=local');

    try {
        $shipped = require dirname(__DIR__, 2).'/config/pennantplus.php';
    } finally {
        putenv($previous === false ? 'APP_ENV' : 'APP_ENV='.$previous);
    }

    config(['pennantplus.mcp' => $shipped['mcp']]);

    $provider = app()->getProvider(PennantPlusServiceProvider::class);

    expect($provider)->not->toBeNull();

    (fn () => $this->registerMcpServer())->call($provider);

    expect(config('pennantplus.mcp.local.enabled'))->toBeTrue()
        ->and(app(Registrar::class)->getLocalServer('pennantplus'))->not->toBeNull();
});

describe('authorization', function (): void {
    beforeEach(function (): void {
        Feature::for(null)->activate('beta');
    });

    it('is on by default, refusing a signed-in user without the abilities', function (): void {
        expect(config('pennantplus.authorization.enabled'))->toBeTrue();

        $this->actingAs(makeUser(), 'api');

        $this->getJson(route('pennantplus.features.index'))->assertForbidden();
        $this->putJson(route('pennantplus.values.update'), ['feature' => 'beta', 'scope_type' => 'global', 'value' => false])->assertForbidden();
        mcpTool(SetFeatureValueTool::class, ['feature' => 'beta', 'scope_type' => 'global', 'value' => 'false'])->assertHasErrors(['Unauthorized.']);

        expect(Feature::for(null)->value('beta'))->toBeTrue();
    });

    it('lets every signed-in user through every check when off', function (mixed $authorization): void {
        config(['pennantplus.authorization' => $authorization]);

        $this->actingAs(makeUser(), 'api');

        $this->getJson(route('pennantplus.features.index'))->assertOk();
        $this->putJson(route('pennantplus.values.update'), ['feature' => 'beta', 'scope_type' => 'global', 'value' => false])->assertOk();
        mcpTool(SetFeatureValueTool::class, ['feature' => 'beta', 'scope_type' => 'global', 'value' => 'true'])->assertOk();
        mcpTool(PurgeFeatureTool::class, ['feature' => 'beta'])->assertOk();
    })->with([
        'enabled false' => [['enabled' => false]],
        'env string' => [['enabled' => 'false']],
        'legacy bool' => [false],
    ]);

    it('still asks guests to sign in when off', function (): void {
        config(['pennantplus.authorization.enabled' => false]);

        $this->getJson(route('pennantplus.features.index'))->assertUnauthorized();
        $this->putJson(route('pennantplus.values.update'), ['feature' => 'beta', 'scope_type' => 'global', 'value' => false])->assertUnauthorized();

        expect(Feature::for(null)->value('beta'))->toBeTrue();
    });
});
