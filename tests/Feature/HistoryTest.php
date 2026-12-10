<?php

declare(strict_types=1);

use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\SearchTools;
use Laravel\Mcp\Server\Transport\FakeTransporter;
use Laravel\Pennant\Feature;
use RefactorCircus\PennantPlus\Domains\Feature\Actions\UpdateFeatureValueAction;
use RefactorCircus\PennantPlus\Domains\Feature\Data\UpdateFeatureValueData;
use RefactorCircus\PennantPlus\Mcp\PennantPlusServer;

/*
 * Keen serves PennantPlus's history: the `pennantplus.history.index` route
 * and the `list-pennantplus-history-tool` MCP tool, under PennantPlus's own
 * history rule (`pennantplus.abilities.history`).
 */

/**
 * The tool names the PennantPlus server's tool search finds for a query.
 *
 * @return array<int, string>
 */
function pennantPlusSearchedTools(string $query): array
{
    $search = (new PennantPlusServer(new FakeTransporter))->createContext()->tools()
        ->first(fn (Tool $tool): bool => $tool instanceof SearchTools);

    expect($search)->toBeInstanceOf(SearchTools::class);

    /** @var SearchTools $search */
    $response = PennantPlusServer::tool($search, ['query' => $query, 'limit' => 50])->assertOk();

    /** @var array{result: array{content: list<array{text: string}>}} $payload */
    $payload = (fn (): array => $this->response->toArray())->call($response);

    /** @var array{tools: list<array{name: string}>} $found */
    $found = json_decode($payload['result']['content'][0]['text'], true, 512, JSON_THROW_ON_ERROR);

    return array_column($found['tools'], 'name');
}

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

it('offers no history tool and answers the route with 404 while auditing is off', function (): void {
    config(['pennantplus.audit.enabled' => false]);

    expect(pennantPlusSearchedTools('history'))->not->toContain('list-pennantplus-history-tool');

    signInToApi(['pennantplus.audit.view']);

    $this->getJson(route('pennantplus.history.index'))->assertNotFound();
});
