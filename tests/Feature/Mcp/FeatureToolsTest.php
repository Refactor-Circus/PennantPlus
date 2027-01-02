<?php

declare(strict_types=1);

use Illuminate\Foundation\Auth\User;
use Illuminate\Testing\Fluent\AssertableJson;
use Laravel\Pennant\Feature;
use RefactorCircus\PennantPlus\Domains\Feature\Mcp\Tools\CheckFeatureTool;
use RefactorCircus\PennantPlus\Domains\Feature\Mcp\Tools\ForgetFeatureValueTool;
use RefactorCircus\PennantPlus\Domains\Feature\Mcp\Tools\ListFeaturesTool;
use RefactorCircus\PennantPlus\Domains\Feature\Mcp\Tools\ListFeatureValuesTool;
use RefactorCircus\PennantPlus\Domains\Feature\Mcp\Tools\PurgeFeatureTool;
use RefactorCircus\PennantPlus\Domains\Feature\Mcp\Tools\SetFeatureValueTool;
use RefactorCircus\PennantPlus\Domains\Feature\Mcp\Tools\ShowFeatureTool;
use RefactorCircus\PennantPlus\Domains\Scope\Mcp\Tools\ListScopeTypesTool;
use RefactorCircus\PennantPlus\Domains\Scope\Mcp\Tools\SearchScopeModelsTool;

const PENNANTPLUS_FLAGS = ['pennantplus.api', 'pennantplus.cortex', 'pennantplus.history.api', 'pennantplus.history.mcp', 'pennantplus.keen', 'pennantplus.mcp', 'pennantplus.spotlight'];

beforeEach(function (): void {
    config(['pennantplus.scopes' => [User::class => ['search' => ['name', 'email'], 'title' => 'email']]]);

    signInToApi();
});

it('lists features with parity to the http payload', function (): void {
    Feature::for(null)->activate('beta');
    Feature::for(makeUser())->deactivate('beta');

    // A first call stores the flags it checks itself.
    mcpTool(ListFeaturesTool::class)->assertOk();

    $http = $this->getJson(route('pennantplus.features.index'))->json('data');

    mcpTool(ListFeaturesTool::class)->assertOk()->assertStructuredContent(['data' => $http]);
});

it('lists only the features packages define when nothing else is', function (): void {
    mcpTool(ListFeaturesTool::class)->assertOk();

    $http = $this->getJson(route('pennantplus.features.index'))->json('data');

    mcpTool(ListFeaturesTool::class)->assertOk()->assertStructuredContent(['data' => $http]);

    expect(array_diff(array_column($http, 'name'), ['keen.api', 'keen.cortex', 'keen.mcp', 'keen.spotlight', ...PENNANTPLUS_FLAGS]))->toBe([]);
});

it('shows a feature with parity to the http payload', function (): void {
    Feature::for(null)->activate('beta');

    $http = $this->getJson(route('pennantplus.features.show', 'beta'))->json('data');

    mcpTool(ShowFeatureTool::class, ['feature' => 'beta'])->assertOk()->assertStructuredContent(['data' => $http]);
});

it('checks a feature for a model scope with parity to the http payload', function (): void {
    $ada = makeUser();

    Feature::define('beta', fn (): bool => true);
    Feature::for($ada)->deactivate('beta');

    $input = ['feature' => 'beta', 'scope_type' => User::class, 'scope_id' => (string) $ada->getKey()];

    $http = $this->getJson(route('pennantplus.features.check', $input))->json('data');

    mcpTool(CheckFeatureTool::class, $input)
        ->assertOk()
        ->assertStructuredContent($http)
        ->assertStructuredContent(fn (AssertableJson $json) => $json->where('value', false)->where('gate', false)->etc());
});

it('sets a JSON-encoded global value and forgets user values', function (): void {
    $ada = makeUser();

    Feature::for($ada)->activate('beta');

    mcpTool(SetFeatureValueTool::class, ['feature' => 'beta', 'scope_type' => 'global', 'value' => 'false'])
        ->assertOk()
        ->assertStructuredContent(fn (AssertableJson $json) => $json->where('data.global', true)->where('data.value', false)->etc());

    $this->assertDatabaseMissing('features', ['name' => 'beta', 'scope' => Feature::serializeScope($ada)]);
});

it('rejects a value that is not JSON', function (): void {
    mcpTool(SetFeatureValueTool::class, ['feature' => 'beta', 'scope_type' => 'global', 'value' => 'yes please'])
        ->assertHasErrors();

    $this->assertDatabaseMissing('features', ['name' => 'beta']);
});

it('forgets a stored value', function (): void {
    $ada = makeUser();

    Feature::for($ada)->activate('beta');

    mcpTool(ForgetFeatureValueTool::class, ['feature' => 'beta', 'scope' => Feature::serializeScope($ada)])->assertOk();

    $this->assertDatabaseMissing('features', ['name' => 'beta']);
});

it('purges a feature', function (): void {
    Feature::for(null)->activate('beta');

    mcpTool(PurgeFeatureTool::class, ['feature' => 'beta'])->assertOk()->assertSee('Feature purged.');

    $this->assertDatabaseMissing('features', ['name' => 'beta']);
});

it('lists stored values with page metadata', function (): void {
    $ada = makeUser();

    Feature::for($ada)->activate('reports');

    $http = $this->getJson(route('pennantplus.values.index', ['scope' => User::class, 'feature' => 'reports']))->json('data');

    mcpTool(ListFeatureValuesTool::class, ['scope' => User::class, 'feature' => 'reports'])
        ->assertOk()
        ->assertStructuredContent(['data' => $http, 'meta' => ['current_page' => 1, 'last_page' => 1, 'per_page' => 25, 'total' => 1]]);
});

it('lists scope types and searches their models', function (): void {
    $bob = makeUser('bob@example.com');

    $types = $this->getJson(route('pennantplus.scopes.index'))->json('data');

    mcpTool(ListScopeTypesTool::class)->assertOk()->assertStructuredContent(['data' => $types]);

    mcpTool(SearchScopeModelsTool::class, ['type' => User::class, 'q' => 'bob'])
        ->assertOk()
        ->assertStructuredContent(fn (AssertableJson $json) => $json->where('data.0.scope', Feature::serializeScope($bob))->etc());

    mcpTool(SearchScopeModelsTool::class, ['type' => 'App\\Nope', 'q' => 'bob'])->assertHasErrors();
});
