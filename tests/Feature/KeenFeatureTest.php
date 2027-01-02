<?php

declare(strict_types=1);

use Laravel\Pennant\Feature;
use RefactorCircus\Keen\Domains\Audit\Models\AuditEntryModel;
use RefactorCircus\Keystone\Packages\PackageRegistry;
use RefactorCircus\PennantPlus\Domains\Feature\Actions\UpdateFeatureValueAction;
use RefactorCircus\PennantPlus\Domains\Feature\Data\UpdateFeatureValueData;

it('puts its audit behind a feature with one value for everyone', function (): void {
    $package = app(PackageRegistry::class)->get('pennantplus');

    expect($package->features['keen'] ?? null)->toBe([
        'config' => 'audit.enabled', 'default' => true, 'everyone' => true, 'strict' => false,
    ])->and($package->configuredFeature('keen'))->toBeTrue();

    config()->set('pennantplus.audit.enabled', false);

    expect($package->configuredFeature('keen'))->toBeFalse();
});

it('records the changes that turn its own audit off and on, and nothing in between', function (): void {
    $set = fn (string $feature, bool $value): mixed => app(UpdateFeatureValueAction::class)
        ->execute(new UpdateFeatureValueData($feature, $value, scope: Feature::serializeScope(null)));
    $recorded = fn (): int => AuditEntryModel::query()->where('source', 'pennantplus')->count();

    $set('pennantplus.keen', false);

    expect($recorded())->toBe(1);

    $set('beta', true);

    expect($recorded())->toBe(1);

    $set('pennantplus.keen', true);
    $set('beta', false);

    expect($recorded())->toBe(3);
});
