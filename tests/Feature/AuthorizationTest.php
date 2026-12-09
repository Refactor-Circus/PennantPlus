<?php

declare(strict_types=1);

use Illuminate\Foundation\Auth\User;
use Illuminate\Support\Facades\Gate;
use Laravel\Mcp\Server\Tool;
use Laravel\Pennant\Feature;
use RefactorCircus\Keystone\Authorization\Abilities;
use RefactorCircus\PennantPlus\Domains\Feature\Mcp\Tools\CheckFeatureTool;
use RefactorCircus\PennantPlus\Domains\Feature\Mcp\Tools\ForgetFeatureValueTool;
use RefactorCircus\PennantPlus\Domains\Feature\Mcp\Tools\ListFeaturesTool;
use RefactorCircus\PennantPlus\Domains\Feature\Mcp\Tools\ListFeatureValuesTool;
use RefactorCircus\PennantPlus\Domains\Feature\Mcp\Tools\PurgeFeatureTool;
use RefactorCircus\PennantPlus\Domains\Feature\Mcp\Tools\SetFeatureValueTool;
use RefactorCircus\PennantPlus\Domains\Feature\Mcp\Tools\ShowFeatureTool;
use RefactorCircus\PennantPlus\Domains\Scope\Mcp\Tools\ListScopeTypesTool;
use RefactorCircus\PennantPlus\Domains\Scope\Mcp\Tools\SearchScopeModelsTool;
use RefactorCircus\PennantPlus\Support\Authorization\PennantPlusAbilities;

beforeEach(function (): void {
    config(['pennantplus.scopes' => [User::class => ['search' => ['name', 'email'], 'title' => 'email']]]);

    Feature::for(null)->activate('beta');
});

/**
 * Sign a user in to the `api` guard holding only the given abilities.
 *
 * @param  array<int, string>  $abilities
 */
function actingWith(array $abilities, mixed $scope = null, string $email = 'flags@example.com'): User
{
    $user = makeUser($email);

    grantAbilities($user, $abilities, $scope);

    test()->actingAs($user, 'api');

    return $user;
}

/**
 * Each API route, how to call it, and the ability it needs.
 *
 * @return array<string, array{string, string, array<string, mixed>, string}>
 */
function routeAbilities(): array
{
    return [
        'features.index' => ['getJson', 'pennantplus.features.index', [], 'pennantplus.features.view'],
        'features.show' => ['getJson', 'pennantplus.features.show', ['feature' => 'beta'], 'pennantplus.features.view'],
        'features.check' => ['getJson', 'pennantplus.features.check', ['feature' => 'beta'], 'pennantplus.features.view'],
        'values.index' => ['getJson', 'pennantplus.values.index', [], 'pennantplus.features.view'],
        'scopes.index' => ['getJson', 'pennantplus.scopes.index', [], 'pennantplus.features.view'],
        'scopes.models' => ['getJson', 'pennantplus.scopes.models', ['type' => User::class, 'q' => 'a'], 'pennantplus.features.view'],
        'features.destroy' => ['deleteJson', 'pennantplus.features.destroy', ['feature' => 'beta'], 'pennantplus.features.purge'],
        'values.update' => ['putJson', 'pennantplus.values.update', ['feature' => 'beta', 'scope_type' => 'global', 'value' => false], 'pennantplus.features.update'],
        'values.destroy' => ['deleteJson', 'pennantplus.values.destroy', ['feature' => 'beta', 'scope_type' => 'global'], 'pennantplus.features.update'],
        'history.index' => ['getJson', 'pennantplus.history.index', [], 'pennantplus.audit.view'],
    ];
}

/**
 * Each MCP tool, its arguments, and the ability it needs.
 *
 * @return array<string, array{class-string<Tool>, array<string, mixed>, string}>
 */
function toolAbilities(): array
{
    return [
        'list-features' => [ListFeaturesTool::class, [], 'pennantplus.features.view'],
        'show-feature' => [ShowFeatureTool::class, ['feature' => 'beta'], 'pennantplus.features.view'],
        'check-feature' => [CheckFeatureTool::class, ['feature' => 'beta'], 'pennantplus.features.view'],
        'list-feature-values' => [ListFeatureValuesTool::class, [], 'pennantplus.features.view'],
        'list-scope-types' => [ListScopeTypesTool::class, [], 'pennantplus.features.view'],
        'search-scope-models' => [SearchScopeModelsTool::class, ['type' => User::class, 'q' => 'a'], 'pennantplus.features.view'],
        'purge-feature' => [PurgeFeatureTool::class, ['feature' => 'beta'], 'pennantplus.features.purge'],
        'set-feature-value' => [SetFeatureValueTool::class, ['feature' => 'beta', 'scope_type' => 'global', 'value' => 'false'], 'pennantplus.features.update'],
        'forget-feature-value' => [ForgetFeatureValueTool::class, ['feature' => 'beta', 'scope_type' => 'global'], 'pennantplus.features.update'],
    ];
}

it('defines every ability with a description and its default roles', function (): void {
    $defined = app(Abilities::class)->all();

    expect(array_keys(PennantPlusAbilities::ABILITIES))->toBe([
        'pennantplus.features.view',
        'pennantplus.features.update',
        'pennantplus.features.update-scoped',
        'pennantplus.features.purge',
        'pennantplus.audit.view',
    ]);

    foreach (PennantPlusAbilities::ABILITIES as $ability => $description) {
        expect($defined)->toHaveKey($ability)
            ->and($defined[$ability]['description'])->toBe($description)->not->toBe('');
    }

    expect($defined['pennantplus.features.view']['grantTo'])->toBe(['admin'])
        ->and($defined['pennantplus.features.update-scoped']['grantTo'])->toBe(['admin'])
        ->and($defined['pennantplus.audit.view']['grantTo'])->toBe(['admin'])
        ->and($defined['pennantplus.features.update']['grantTo'])->toBe([])
        ->and($defined['pennantplus.features.purge']['grantTo'])->toBe([]);
});

it('defaults every config entry to its ability', function (): void {
    expect(config('pennantplus.abilities'))->toBe(PennantPlusAbilities::CONFIG)
        ->and(array_values(PennantPlusAbilities::CONFIG))->toEqualCanonicalizing(array_keys(PennantPlusAbilities::ABILITIES));
});

it('refuses every route to a user without its ability', function (string $method, string $route, array $parameters, string $ability): void {
    $abilities = array_values(array_diff(array_keys(PennantPlusAbilities::ABILITIES), [$ability]));

    actingWith($abilities);

    $this->{$method}(route($route, $method === 'getJson' ? $parameters : array_intersect_key($parameters, ['feature' => true])), $parameters)
        ->assertForbidden();

    expect(Feature::for(null)->value('beta'))->toBeTrue();
})->with(routeAbilities());

it('lets a user with only its ability through every route', function (string $method, string $route, array $parameters, string $ability): void {
    actingWith([$ability]);

    $status = $this->{$method}(route($route, $method === 'getJson' ? $parameters : array_intersect_key($parameters, ['feature' => true])), $parameters)
        ->status();

    // The history route answers 404 while Keen is not installed.
    expect($status)->toBeIn($route === 'pennantplus.history.index' ? [404] : [200, 204]);
})->with(routeAbilities());

it('asks guests to sign in', function (): void {
    $this->getJson(route('pennantplus.features.index'))->assertUnauthorized();
    $this->putJson(route('pennantplus.values.update'), ['feature' => 'beta', 'scope_type' => 'global', 'value' => false])->assertUnauthorized();

    expect(Feature::for(null)->value('beta'))->toBeTrue();
});

it('refuses every tool to a user without its ability', function (string $tool, array $arguments, string $ability): void {
    actingWith(array_values(array_diff(array_keys(PennantPlusAbilities::ABILITIES), [$ability])));

    mcpTool($tool, $arguments)->assertHasErrors(['Unauthorized.']);

    expect(Feature::for(null)->value('beta'))->toBeTrue();
})->with(toolAbilities());

it('lets a user with only its ability call every tool', function (string $tool, array $arguments, string $ability): void {
    actingWith([$ability]);

    mcpTool($tool, $arguments)->assertOk();
})->with(toolAbilities());

it('lets a scoped grant change values in that scope only', function (): void {
    $bob = makeUser('bob@example.com');
    $eve = makeUser('eve@example.com');

    actingWith(['pennantplus.features.update-scoped'], $bob);

    $this->putJson(route('pennantplus.values.update'), ['feature' => 'beta', 'scope_type' => User::class, 'scope_id' => (string) $bob->getKey(), 'value' => false])->assertOk();
    $this->deleteJson(route('pennantplus.values.destroy'), ['feature' => 'beta', 'scope' => Feature::serializeScope($bob)])->assertNoContent();
    mcpTool(SetFeatureValueTool::class, ['feature' => 'beta', 'scope' => Feature::serializeScope($bob), 'value' => 'false'])->assertOk();

    $this->putJson(route('pennantplus.values.update'), ['feature' => 'beta', 'scope_type' => User::class, 'scope_id' => (string) $eve->getKey(), 'value' => false])->assertForbidden();
    $this->putJson(route('pennantplus.values.update'), ['feature' => 'beta', 'scope_type' => 'global', 'value' => false])->assertForbidden();
    mcpTool(SetFeatureValueTool::class, ['feature' => 'beta', 'scope' => Feature::serializeScope($eve), 'value' => 'false'])->assertHasErrors(['Unauthorized.']);

    $this->assertDatabaseMissing('features', ['name' => 'beta', 'scope' => Feature::serializeScope($eve)]);

    expect(Feature::for(null)->value('beta'))->toBeTrue()
        ->and(Feature::for($bob)->value('beta'))->toBeFalse();
});

it('keeps scoped and global changes apart', function (): void {
    $bob = makeUser('bob@example.com');

    actingWith(['pennantplus.features.update-scoped']);

    $this->putJson(route('pennantplus.values.update'), ['feature' => 'beta', 'scope_type' => User::class, 'scope_id' => (string) $bob->getKey(), 'value' => false])->assertOk();
    $this->putJson(route('pennantplus.values.update'), ['feature' => 'beta', 'scope_type' => 'other', 'scope_id' => 'team-a', 'value' => false])->assertOk();
    $this->putJson(route('pennantplus.values.update'), ['feature' => 'beta', 'scope_type' => 'global', 'value' => false])->assertForbidden();

    actingWith(['pennantplus.features.update'], email: 'global@example.com');

    $this->putJson(route('pennantplus.values.update'), ['feature' => 'beta', 'scope_type' => User::class, 'scope_id' => (string) $bob->getKey(), 'value' => true])->assertForbidden();
});

it('lets validation answer a missing scope model for those who may change scoped values', function (): void {
    actingWith(['pennantplus.features.update-scoped']);

    $this->putJson(route('pennantplus.values.update'), ['feature' => 'beta', 'scope_type' => User::class, 'scope_id' => '999', 'value' => false])
        ->assertUnprocessable();

    actingWith(['pennantplus.features.update'], email: 'global@example.com');

    $this->putJson(route('pennantplus.values.update'), ['feature' => 'beta', 'scope_type' => User::class, 'scope_id' => '999', 'value' => false])
        ->assertForbidden();
});

it('asks the host gate while no role store is installed', function (): void {
    $ada = makeUser();
    $bob = makeUser('bob@example.com');

    Gate::define('pennantplus.features.view', fn (User $user): bool => $user->is($ada));

    $this->actingAs($ada, 'api')->getJson(route('pennantplus.features.index'))->assertOk();
    $this->actingAs($bob, 'api')->getJson(route('pennantplus.features.index'))->assertForbidden();

    // An undefined ability is denied.
    $this->actingAs($ada, 'api')->putJson(route('pennantplus.values.update'), ['feature' => 'beta', 'scope_type' => 'global', 'value' => false])->assertForbidden();
});

it('checks the ability a config entry names instead', function (): void {
    config(['pennantplus.abilities.view' => 'manage-flags']);
    Gate::define('manage-flags', fn (User $user): bool => $user->email === 'ada@example.com');

    $this->actingAs(makeUser(), 'api')->getJson(route('pennantplus.features.index'))->assertOk();
    $this->actingAs(makeUser('bob@example.com'), 'api')->getJson(route('pennantplus.features.index'))->assertForbidden();
});

it('drops the check for a config entry set to null', function (): void {
    config(['pennantplus.abilities.view' => null]);

    $this->actingAs(makeUser(), 'api')->getJson(route('pennantplus.features.index'))->assertOk();
    $this->getJson(route('pennantplus.values.index'))->assertOk();
    $this->putJson(route('pennantplus.values.update'), ['feature' => 'beta', 'scope_type' => 'global', 'value' => false])->assertForbidden();
});
