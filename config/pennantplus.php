<?php

declare(strict_types=1);

use RefactorCircus\PennantPlus\Domains\Feature\Events\FeaturePurgedActionEvent;
use RefactorCircus\PennantPlus\Domains\Feature\Events\FeatureValueDeletedActionEvent;
use RefactorCircus\PennantPlus\Domains\Feature\Events\FeatureValueUpdatedActionEvent;

return [

    /*
    |--------------------------------------------------------------------------
    | Managed store
    |--------------------------------------------------------------------------
    |
    | The Pennant store the API endpoints and MCP tools manage, null for
    | Pennant's default. Listing stored values needs a store using the
    | `database` or `pennantplus` driver.
    |
    */

    'store' => null,

    /*
    |--------------------------------------------------------------------------
    | Global updates
    |--------------------------------------------------------------------------
    |
    | Setting a feature's global value forgets the values stored for every
    | other scope, so they follow the new global value.
    |
    */

    'purge_scopes_on_global_update' => true,

    /*
    |--------------------------------------------------------------------------
    | Scope type cache
    |--------------------------------------------------------------------------
    |
    | How many seconds the model types that have stored values (the
    | `GET scopes` endpoint and the list-scope-types MCP tool) are cached
    | in the default cache store. Writes through PennantPlus forget the cache at
    | once; a model type first stored elsewhere shows up when it expires.
    | 0 reads them afresh every time.
    |
    */

    'scope_types_cache_seconds' => 300,

    /*
    |--------------------------------------------------------------------------
    | Feature discovery
    |--------------------------------------------------------------------------
    |
    | The directories holding class-based features, so every feature is
    | listed before Pennant has resolved it. Paths are globs, so one entry can
    | match a Features directory inside every domain.
    |
    */

    'features' => [
        // app_path('Features'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Scope models
    |--------------------------------------------------------------------------
    |
    | The models a value can be scoped to. Each entry is a model class, or a
    | class mapped to options: a "label", the "search" columns used to find a
    | model, and the "title" attribute shown for it.
    |
    */

    'scopes' => [
        // App\Models\User::class => [
        //     'label' => 'Users',
        //     'search' => ['name', 'email'],
        //     'title' => 'name',
        // ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Feature gate
    |--------------------------------------------------------------------------
    |
    | "global_only" lists the features (Str::is patterns) the FeatureGate
    | checks against the global scope only, never per user. Every other
    | feature must be active both globally and for the user.
    |
    */

    'gate' => [
        'global_only' => [
            '*SupportFeature',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | HTTP API routes
    |--------------------------------------------------------------------------
    |
    | The management API, named `pennantplus.*`, served under `prefix` behind
    | `middleware`. It changes feature flags for every user.
    |
    | enabled:    Serve the routes. On by default (PENNANTPLUS_ROUTES_ENABLED).
    | prefix:     The URL prefix (`pennantplus`).
    | middleware: The route middleware. It runs behind Laravel Passport's
    |             `auth:api` by default, so install Passport (`php artisan
    |             passport:install`, the `api` guard on the `passport` driver
    |             in config/auth.php, `HasApiTokens` on the user model). A page
    |             running Passport's CreateFreshApiToken signs its calls in
    |             with the `laravel_token` cookie; scripts send a Passport
    |             access token. A guest gets 401. To keep another guard,
    |             replace `auth:api` (`['api', 'auth:sanctum']`), but always
    |             keep an authentication middleware here: without one anyone
    |             who reaches the routes is asked about as a guest.
    |
    */

    'routes' => [
        'enabled' => filter_var(env('PENNANTPLUS_ROUTES_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
        'prefix' => 'pennantplus',
        'middleware' => ['api', 'auth:api'],
    ],

    /*
    |--------------------------------------------------------------------------
    | MCP
    |--------------------------------------------------------------------------
    |
    | PennantPlus's MCP server (list, check and change feature flags).
    |
    | web:   Serve it over HTTP at `route`, behind `middleware`. On by default
    |        (PENNANTPLUS_MCP_WEB_ENABLED). It runs behind Passport's
    |        `auth:api`, as the JSON API; an MCP client sends a Passport
    |        access token, and laravel/mcp's `Mcp::oauthRoutes()` adds the
    |        OAuth sign-in flow. Replace it to keep another guard, but always
    |        keep an authentication middleware here.
    | local: Serve it over stdio as `php artisan mcp:start pennantplus`
    |        (`handle`). On only while APP_ENV is `local`
    |        (PENNANTPLUS_MCP_LOCAL_ENABLED).
    |
    */

    'mcp' => [
        'web' => [
            'enabled' => filter_var(env('PENNANTPLUS_MCP_WEB_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
            'route' => 'mcp/pennantplus',
            'middleware' => ['api', 'auth:api'],
        ],
        'local' => [
            'enabled' => filter_var(env('PENNANTPLUS_MCP_LOCAL_ENABLED', env('APP_ENV') === 'local'), FILTER_VALIDATE_BOOLEAN),
            'handle' => 'pennantplus',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Authorization
    |--------------------------------------------------------------------------
    |
    | enabled: On (the default, PENNANTPLUS_AUTHORIZATION_ENABLED), the JSON
    |          API, the MCP tools and the history endpoint act as the
    |          signed-in user and ask Keystone's Permissions for the abilities
    |          below. Off, every signed-in caller passes PennantPlus's ability
    |          checks and may view, change and purge every flag; the route
    |          middleware still authenticates them, and guests are still
    |          asked. This is a security setting: leave it on in production.
    |
    | `abilities` names the ability each action asks for. With a role store
    | such as refactor-circus/guardian installed, its roles grant them;
    | without one, define them on your Gate (`Gate::define()` or
    | `Gate::before()`).
    |
    | - `view`: list and show features, their stored values and the scopes,
    |   and check how a feature resolves.
    | - `update`: set or forget a feature's global value (every user).
    | - `update_scoped`: set or forget a value for one scope, asked in the
    |   scope's model when it is a configured scope model.
    | - `purge`: purge every stored value of a feature.
    | - `history`: read the history of flag changes (with Keen).
    |
    | Point an entry at your own ability to swap it. Setting one to null
    | drops the check, leaving the route and MCP middleware alone to decide:
    | anyone they let through may then take that action.
    |
    | `policies` is empty: feature flags have no models to hold a policy.
    |
    */

    'authorization' => [
        'enabled' => filter_var(env('PENNANTPLUS_AUTHORIZATION_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
    ],

    'abilities' => [
        'view' => 'pennantplus.features.view',
        'update' => 'pennantplus.features.update',
        'update_scoped' => 'pennantplus.features.update-scoped',
        'purge' => 'pennantplus.features.purge',
        'history' => 'pennantplus.audit.view',
    ],

    'policies' => [],

    /*
    |--------------------------------------------------------------------------
    | Auditing
    |--------------------------------------------------------------------------
    |
    | PennantPlus keeps no audit log of its own: refactor-circus/keen, which
    | it requires, records every flag change PennantPlus makes. PennantPlus
    | serves their history through Keen, on the `GET /pennantplus/history`
    | route (`pennantplus.history.index`) and the
    | `list-pennantplus-history-tool` MCP tool, both asking the `history`
    | ability below.
    |
    | enabled:             On by default (PENNANTPLUS_AUDIT_ENABLED). Set to
    |                      false to keep PennantPlus out of the audit log:
    |                      Keen records nothing of PennantPlus's, the history
    |                      route answers 404 and the history tool is not
    |                      offered.
    | keen.history.routes: Whether PennantPlus registers its history route.
    |                      On by default (PENNANTPLUS_KEEN_HISTORY_ROUTES);
    |                      only the boolean true serves it. Re-run
    |                      `route:cache` after changing it.
    | keen.history.mcp:    Whether the MCP server offers the history tool. On
    |                      by default (PENNANTPLUS_KEEN_HISTORY_MCP); only the
    |                      boolean true offers it.
    |
    | With Laravel Pennant, `audit.enabled` is only the starting value of the
    | `pennantplus.keen` flag, which then decides, for everyone.
    |
    */

    'audit' => [
        'enabled' => filter_var(env('PENNANTPLUS_AUDIT_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
    ],

    'keen' => [
        'history' => [
            'routes' => filter_var(env('PENNANTPLUS_KEEN_HISTORY_ROUTES', true), FILTER_VALIDATE_BOOLEAN),
            'mcp' => filter_var(env('PENNANTPLUS_KEEN_HISTORY_MCP', true), FILTER_VALIDATE_BOOLEAN),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Spotlight
    |--------------------------------------------------------------------------
    |
    | refactor-circus/spotlight, the suite's analytics, tracks these events
    | for signed-in users when it is installed. Without it, nothing reads
    | this section.
    |
    | enabled: On by default (PENNANTPLUS_SPOTLIGHT_ENABLED). With Laravel Pennant
    |          this is only the starting value of `pennantplus.spotlight`.
    | events:  The events to track, by class, and the name of each in your
    |          analytics. Each stores the keys of its models and its enums,
    |          numbers and booleans, never text. Remove a line to stop
    |          tracking it, or add any other event of PennantPlus's, such as a
    |          failed one (`...FailedActionEvent`). `spotlight.events` in
    |          Spotlight's own config wins over this list.
    |
    */

    'spotlight' => [
        'enabled' => filter_var(env('PENNANTPLUS_SPOTLIGHT_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
        'events' => [
            FeatureValueUpdatedActionEvent::class => 'Feature Flag Updated',
            FeatureValueDeletedActionEvent::class => 'Feature Flag Value Deleted',
            FeaturePurgedActionEvent::class => 'Feature Flag Purged',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Cortex
    |--------------------------------------------------------------------------
    |
    | With refactor-circus/cortex installed, Cortex picks up PennantPlus's
    | MCP server on its own (PennantPlus calls nothing in Cortex) and reads
    | this section: the server is registered with it, so its instructions
    | can be overridden, and the tools join its registry, so Cortex agents
    | can inspect and change feature flags.
    |
    | enabled: Offer PennantPlus's server and tools to Cortex. On by default
    |          (PENNANTPLUS_CORTEX_ENABLED).
    | server:  The name the MCP server is registered under in Cortex.
    | tools:   Limits which tools are offered (null offers all), e.g.
    |          ['list-features-tool', 'check-feature-tool'].
    | tags:    The tools' Cortex tags (not set: the server name).
    |
    */

    'cortex' => [
        'enabled' => filter_var(env('PENNANTPLUS_CORTEX_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
        'server' => 'pennantplus',
        'tools' => null,
    ],

];
