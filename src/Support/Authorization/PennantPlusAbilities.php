<?php

declare(strict_types=1);

namespace RefactorCircus\PennantPlus\Support\Authorization;

use RefactorCircus\Keystone\Authorization\Abilities;

/**
 * The abilities PennantPlus checks, declared in Keystone's `Abilities`
 * registry from `PennantPlusServiceProvider::boot()`, so a role store can
 * list and grant them.
 *
 * Feature flags have no models, so no policy holds these: every API request
 * and MCP tool asks Keystone's `Permissions` for the ability its
 * `pennantplus.abilities.*` config entry names. A scoped change is asked
 * about in the scope model the value is stored for, so a role store can
 * grant it per scope.
 *
 * `grantTo` names the default roles a role store may seed with each ability.
 * The `admin` role gets everything but the install-wide changes (a feature's
 * global value, which every user follows, and purging a feature's stored
 * values); the `member` role gets none, since feature flags are an
 * administrators' tool, not something ordinary users browse.
 */
final class PennantPlusAbilities
{
    /**
     * Every ability PennantPlus declares, with its description.
     *
     * @var array<string, string>
     */
    public const array ABILITIES = [
        'pennantplus.features.view' => 'View feature flags, their stored values and scopes, and check how a feature resolves.',
        'pennantplus.features.update' => "Set or forget a feature's global value, for every user.",
        'pennantplus.features.update-scoped' => "Set or forget a feature's value for one scope.",
        'pennantplus.features.purge' => 'Purge every stored value of a feature.',
        'pennantplus.audit.view' => "Read PennantPlus's history of flag changes in the audit log.",
    ];

    /**
     * The `pennantplus.abilities` config key of each ability, the action the
     * API and MCP tools check it for.
     *
     * @var array<string, string>
     */
    public const array CONFIG = [
        'view' => 'pennantplus.features.view',
        'update' => 'pennantplus.features.update',
        'update_scoped' => 'pennantplus.features.update-scoped',
        'purge' => 'pennantplus.features.purge',
        'history' => 'pennantplus.audit.view',
    ];

    /**
     * Abilities the default `admin` role does not get: changes that reach the
     * whole install.
     *
     * @var array<int, string>
     */
    private const array NOT_FOR_ADMIN = ['pennantplus.features.update', 'pennantplus.features.purge'];

    /**
     * Define every PennantPlus ability in the registry.
     */
    public static function define(Abilities $abilities): void
    {
        foreach (self::ABILITIES as $ability => $description) {
            $abilities->define($ability, $description, self::grantTo($ability));
        }
    }

    /**
     * The default roles an ability is granted to.
     *
     * @return array<int, string>
     */
    public static function grantTo(string $ability): array
    {
        return in_array($ability, self::NOT_FOR_ADMIN, true) ? [] : ['admin'];
    }
}
