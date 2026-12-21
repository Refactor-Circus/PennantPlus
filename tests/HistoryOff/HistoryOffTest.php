<?php

declare(strict_types=1);

it('registers no history route while pennantplus.keen.history.routes is off', function (): void {
    expect(app('router')->getRoutes()->getByName('pennantplus.history.index'))->toBeNull()
        ->and(app('router')->getRoutes()->getByName('pennantplus.features.index'))->not->toBeNull();
});

it('offers no history tool while pennantplus.keen.history.mcp is off', function (): void {
    expect(pennantPlusSearchedTools('history'))->not->toContain('list-pennantplus-history-tool');
});
