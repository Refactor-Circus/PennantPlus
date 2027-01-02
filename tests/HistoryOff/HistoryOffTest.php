<?php

declare(strict_types=1);

it('answers 404 on its history route while the flag starts at pennantplus.keen.history.routes off', function (): void {
    signInToApi();

    $this->getJson(route('pennantplus.history.index'))->assertNotFound();
    $this->getJson(route('pennantplus.features.index'))->assertOk();
});

it('offers no history tool while pennantplus.keen.history.mcp is off', function (): void {
    expect(pennantPlusSearchedTools('history'))->not->toContain('list-pennantplus-history-tool');
});
