<?php

declare(strict_types=1);

use Laravel\Pennant\Feature;
use RefactorCircus\Keystone\Packages\PackageRegistry;

it('declares the flag of each of its own features', function (): void {
    expect(array_keys(app(PackageRegistry::class)->get('pennantplus')->features))
        ->toBe(['api', 'mcp', 'history.api', 'history.mcp', 'cortex', 'keen', 'spotlight'])
        ->and(Feature::defined())->toContain('pennantplus.api', 'pennantplus.mcp', 'pennantplus.history.api', 'pennantplus.history.mcp', 'pennantplus.cortex', 'pennantplus.keen', 'pennantplus.spotlight');
});

it('closes its api while its flag is off', function (): void {
    signInToApi();
    Feature::for(null)->deactivate('pennantplus.api');

    $this->getJson(route('pennantplus.features.index'))->assertNotFound();

    Feature::for(null)->activate('pennantplus.api');
    Feature::activateForEveryone('pennantplus.api'); // Pennant's own store kept the user's copy.

    $this->getJson(route('pennantplus.features.index'))->assertOk();
});
