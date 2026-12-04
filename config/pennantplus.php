<?php

declare(strict_types=1);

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
    | Authorization
    |--------------------------------------------------------------------------
    |
    | The ability each API endpoint and MCP tool asks Keystone's Permissions
    | for, as the signed-in user or as a guest. With a role store such
    | as refactor-circus/guardian installed, its roles grant them; without
    | one, define them on your Gate (`Gate::define()` or `Gate::before()`).
    |
    | view:           List and show features, their stored values and the
    |                 scopes, and check how a feature resolves.
    | update:         Set or forget a feature's global value (every user).
    | update_scoped:  Set or forget a value for one scope, asked in the
    |                 scope's model when it is a configured scope model.
    | purge:          Purge every stored value of a feature.
    | history:        Read the history of flag changes (with Keen).
    |
    | Point an entry at your own ability to swap it. Setting one to null
    | drops the check, leaving the route and MCP middleware alone to decide:
    | anyone they let through may then take that action.
    |
    */

    'abilities' => [
        'view' => 'pennantplus.features.view',
        'update' => 'pennantplus.features.update',
        'update_scoped' => 'pennantplus.features.update-scoped',
        'purge' => 'pennantplus.features.purge',
        'history' => 'pennantplus.audit.view',
    ],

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
    | Auditing
    |--------------------------------------------------------------------------
    |
    | PennantPlus keeps no audit log of its own. With refactor-circus/keen
    | installed, Keen records every flag change PennantPlus makes, and
    | PennantPlus serves the history on its `GET /pennantplus/history` route
    | and its history MCP tool. Without Keen none of that exists.
    |
    | enabled: Set to false to keep PennantPlus out of the audit log even
    |          while Keen is installed: Keen records nothing of PennantPlus's,
    |          and PennantPlus offers no history.
    |
    */

    'audit' => [
        'enabled' => true,
    ],

    /*
    |--------------------------------------------------------------------------
    | HTTP API routes
    |--------------------------------------------------------------------------
    |
    | The management API, named `pennantplus.*`. It changes feature flags for
    | every user, so it ships behind a guard.
    |
    | enabled:     Set to false to register no API route at all.
    | prefix:      The URI prefix of every route. Default: `pennantplus`.
    | middleware:  The middleware of every route. Default: ['api', 'auth:api']:
    |              the `api` group, then Laravel Passport's guard.
    |
    | The API signs users in through Laravel Passport (`auth:api`): run
    | `php artisan passport:install`, give your `api` guard the `passport`
    | driver in config/auth.php and your user model Passport's HasApiTokens.
    | A page that runs Passport's CreateFreshApiToken middleware lets its
    | front end call this API with the `laravel_token` cookie it set, with
    | no setup of its own. Other clients send a Passport access token in
    | the `Authorization` header. A guest gets 401.
    |
    | To use another guard, swap `auth:api` for it, e.g. ['api',
    | 'auth:sanctum'] for Sanctum. Never drop the guard: without it anyone
    | who can reach the prefix is asked about as a guest, whom the
    | abilities above refuse only while each of them is set.
    |
    */

    'routes' => [
        'enabled' => true,
        'prefix' => 'pennantplus',
        'middleware' => ['api', 'auth:api'],
    ],

    /*
    |--------------------------------------------------------------------------
    | MCP server
    |--------------------------------------------------------------------------
    |
    | PennantPlus can register its MCP server for you. Both transports are
    | disabled by default.
    |
    | web.enabled:     Serve the server over HTTP at `web.route`.
    | web.middleware:  The web route's middleware. Default: ['auth:api'],
    |                  Laravel Passport's guard (set up as for the API
    |                  above); an MCP client sends a Passport access token.
    |                  For the OAuth sign-in flow, register laravel/mcp's
    |                  `Mcp::oauthRoutes()` in your routes. To use another
    |                  guard, swap it in, e.g. ['auth:sanctum']; never leave
    |                  it empty while the web transport is on.
    | local.enabled:   Register the server for `php artisan mcp:start` under
    |                  `local.handle`.
    |
    */

    'mcp' => [
        'web' => [
            'enabled' => false,
            'route' => 'mcp/pennantplus',
            'middleware' => ['auth:api'],
        ],
        'local' => [
            'enabled' => false,
            'handle' => 'pennantplus',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Cortex
    |--------------------------------------------------------------------------
    |
    | When refactor-circus/cortex is installed, the MCP server is registered with it, so
    | its instructions can be overridden, and the tools join its registry,
    | so Cortex agents can inspect and change feature flags. Set `tools` to
    | a list of tool names, such as ['list-features-tool',
    | 'check-feature-tool'], to offer only some of them.
    |
    */

    'cortex' => [
        'enabled' => true,
        'server' => 'pennantplus',
        'tools' => null,
    ],

];
