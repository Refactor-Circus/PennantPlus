<?php

declare(strict_types=1);

use Laravel\Mcp\Server\Transport\FakeTransporter;
use Laravel\Pennant\Feature;
use RefactorCircus\Keystone\Features\Features;
use RefactorCircus\PennantPlus\Domains\Feature\Actions\UpdateFeatureValueAction;
use RefactorCircus\PennantPlus\Domains\Feature\Data\UpdateFeatureValueData;
use RefactorCircus\PennantPlus\Mcp\PennantPlusServer;

/*
 * PennantPlus serves its history through Keen: the `pennantplus.history.index`
 * route and the `list-pennantplus-history-tool` MCP tool, each while its
 * `pennantplus.keen.history.*` flag is on, under PennantPlus's own history
 * rule (`pennantplus.abilities.history`).
 */

it('serves the history at the same path and route name as 2.x', function (): void {
    expect(route('pennantplus.history.index', absolute: false))->toBe('/pennantplus/history');
});

it('asks a guest to sign in', function (): void {
    $this->getJson(route('pennantplus.history.index'))->assertUnauthorized();
});

it('refuses a user without the history ability', function (): void {
    signInToApi(['pennantplus.features.view', 'pennantplus.features.update']);

    $this->getJson(route('pennantplus.history.index'))->assertForbidden();
});

it('lists a flag value change to a user with the history ability', function (): void {
    app(UpdateFeatureValueAction::class)->execute(new UpdateFeatureValueData('new-checkout', true, scope: Feature::serializeScope(null)));

    signInToApi(['pennantplus.audit.view']);

    $this->getJson(route('pennantplus.history.index'))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.source', 'pennantplus')
        ->assertJsonPath('data.0.action', 'feature_value.updated')
        ->assertJsonPath('data.0.subject', null)
        ->assertJsonPath('data.0.context.feature', 'new-checkout')
        ->assertJsonPath('data.0.context.scope', Feature::serializeScope(null))
        ->assertJsonPath('data.0.context.value', true)
        ->assertJsonPath('next_cursor', null);
});

it('offers the history tool through tool search while PennantPlus audits', function (): void {
    expect(pennantPlusSearchedTools('history'))->toContain('list-pennantplus-history-tool');
});

it('offers the history tool only while pennantplus.keen.history.mcp is the boolean true', function (mixed $flag): void {
    config()->set('pennantplus.keen.history.mcp', $flag);

    expect(pennantPlusSearchedTools('history'))->not->toContain('list-pennantplus-history-tool');
})->with([false, 'true', 1, null]);

it('adds the history tool once however often the context is built', function (): void {
    $server = new PennantPlusServer(new FakeTransporter);
    $server->createContext();
    $server->createContext();

    expect(array_count_values(pennantPlusSearchedTools('history'))['list-pennantplus-history-tool'] ?? 0)->toBe(1);
});

it('registers its history route in its own API group', function (): void {
    expect(app('router')->getRoutes()->getByName('pennantplus.history.index')?->gatherMiddleware())
        ->toBe([
            ...app('router')->getRoutes()->getByName('pennantplus.features.index')?->gatherMiddleware() ?? [],
            ...app(Features::class)->middleware('pennantplus.history.api'),
        ]);
});

it('offers no history tool and answers the route with 404 while auditing is off', function (): void {
    config(['pennantplus.audit.enabled' => false]);

    expect(pennantPlusSearchedTools('history'))->not->toContain('list-pennantplus-history-tool');

    signInToApi(['pennantplus.audit.view']);

    $this->getJson(route('pennantplus.history.index'))->assertNotFound();
});
