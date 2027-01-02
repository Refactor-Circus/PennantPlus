<?php

declare(strict_types=1);

use Laravel\Pennant\Feature;
use RefactorCircus\Keystone\Contracts\ActionFinishedEvent;
use RefactorCircus\Keystone\Packages\PackageRegistry;

/*
 * The events Spotlight tracks for PennantPlus when it is installed. Nothing here
 * needs Spotlight: PennantPlus only names them.
 */

it('names finished action events of its own, each once', function (): void {
    $events = (array) config('pennantplus.spotlight.events');

    expect($events)->not->toBeEmpty()
        ->and(array_unique($events))->toHaveCount(count($events));

    foreach ($events as $class => $name) {
        expect(is_subclass_of((string) $class, ActionFinishedEvent::class))->toBeTrue("{$class} is not a finished action event.")
            ->and(app(PackageRegistry::class)->for((string) $class)?->key)->toBe('pennantplus')
            ->and($name)->toBeString()->not->toBe('');
    }
});

it('is tracked until its flag is turned off', function (): void {
    $package = app(PackageRegistry::class)->get('pennantplus');

    expect($package->declares('spotlight'))->toBeTrue()
        ->and($package->active('spotlight'))->toBeTrue();

    Feature::for(null)->deactivate('pennantplus.spotlight');

    expect($package->active('spotlight'))->toBeFalse();
});
