<?php

declare(strict_types=1);

use Laravel\Mcp\Server\Transport\FakeTransporter;
use RefactorCircus\PennantPlus\Mcp\PennantPlusServer;
use RefactorCircus\PennantPlus\Mcp\Tools\ListPennantPlusHistoryTool;

it('answers the history route with 404 while no audit log is installed', function (): void {
    signInToApi();

    $this->getJson(route('pennantplus.history.index'))
        ->assertNotFound()
        ->assertJsonPath('message', 'No audit log is installed. Install refactor-circus/keen to record history.');
});

it('lists the history tool on the MCP server under the package name', function (): void {
    expect(PennantPlusServer::TOOLS)->toContain(ListPennantPlusHistoryTool::class)
        ->and(app(ListPennantPlusHistoryTool::class)->name())->toBe('list-pennantplus-history-tool');
});

it('offers the history tool only while PennantPlus audits', function (): void {
    expect((new PennantPlusServer(new FakeTransporter))->createContext()->tools()->contains(fn (mixed $tool): bool => $tool instanceof ListPennantPlusHistoryTool))->toBeFalse();
});

it('guards the history with its own ability', function (): void {
    $this->getJson(route('pennantplus.history.index'))->assertUnauthorized();

    signInToApi(['pennantplus.features.view', 'pennantplus.features.update']);

    $this->getJson(route('pennantplus.history.index'))->assertForbidden();
});
