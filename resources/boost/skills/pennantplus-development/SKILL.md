---
name: pennantplus-development
description: >
  Configure and apply the PennantPlus package in Laravel applications: a
  Pennant driver that layers per-user values over one global value, a
  FeatureGate (and `feature:` middleware) for routes and MCP tools, and
  feature flag management through a JSON API, an MCP server, and a generated
  TypeScript client.
license: MIT
metadata:
  author: Jay Fletcher
---

# PennantPlus

Use this skill when a Laravel application uses `refactor-circus/pennantplus` to layer Pennant feature flags (one global value, per-user overrides), gate routes or MCP tools on them, or manage stored flag values through the JSON API, the MCP tools, or the TypeScript client.

PennantPlus has no server-rendered UI. It ships its Atrium 2.1 front-end module (the optional feature flags screen, prebuilt in `dist/atrium/` against Atrium's shared API 2.0 and declared under `extra.atrium` in `composer.json`), which Atrium 2.1 loads when installed (Atrium 2.0 refuses it); the module calls the same JSON API with the Passport cookie Atrium sets.

## Primary Goal

- apply the `refactor-circus/pennantplus` package's public API in the smallest correct way

## Workflow

### 1. Install and point Pennant at the driver

```bash
composer require refactor-circus/pennantplus
php artisan vendor:publish --tag="pennantplus-config"
php artisan migrate # refactor-circus/keen's audit tables; Keen is required
```

PennantPlus 3.x requires `refactor-circus/keystone` `^3.0` and `refactor-circus/keen` `^3.0`; upgrade every suite package together (see `UPGRADE.md`, "Upgrading to 3.0 from 2.x").

```php
// config/pennant.php — same options as the `database` driver
'database' => ['driver' => 'pennantplus', 'connection' => null, 'table' => 'features'],
```

A scope (user) with no stored value is resolved and compared with the global (null-scope) value; when they match nothing is written, so the scope keeps following the global value. Only a value that differs from global (an explicit `activate()`/`deactivate()` for that scope, or a resolver rule that treats it differently) is stored.

The driver loads each scope's stored values in one query the first time the scope is checked, then answers from memory. Checking many features for one user therefore costs two queries. `Feature::flushCache()` (run by Pennant per Octane request and per queued job) and every write through the driver clear it. A row written straight to the table shows up only after that flush.

Recommend the optional indexes (never auto-run; PennantPlus owns no tables): `php artisan vendor:publish --tag="pennantplus-migrations" && php artisan migrate` adds `(scope, name)`, `(updated_at)` and `(name, updated_at)` to the managed store's table.

### 2. Write features whose users follow the global value

```php
use RefactorCircus\PennantPlus\Domains\Feature\Support\OffLayeredFeature;
use RefactorCircus\PennantPlus\Domains\Feature\Support\OnLayeredFeature;

class ReportsFeature extends OnLayeredFeature {}           // global default: on

class ExternalWritesFeature extends OffLayeredFeature {}   // global default: off
```

Both extend `LayeredFeature`, whose `resolve()` returns the default for the global scope and the current global value for any other scope.

Keep the global default `false` only for kill switches that must stay dark until flipped. Never fold another flag into a feature's `resolve()`: a stored user value would snapshot both and go stale.

### 3. Gate entry surfaces with the FeatureGate

- `RefactorCircus\PennantPlus\Domains\Feature\Services\FeatureGate::allows($feature, $user)`: features matching `pennantplus.gate.global_only` (default `*SupportFeature`) are checked globally only; every other feature must be active globally **and** for the user (globally only without a user).
- Register a bypass once, e.g. in a service provider: `app(FeatureGate::class)->bypassUsing(fn (Authenticatable $user): bool => $user->hasRole('developer'));`
- Routes: alias `feature` to `RefactorCircus\PennantPlus\Domains\Feature\Http\Middleware\EnsureFeatureActive` and use `->middleware('feature:'.ReportsFeature::class)`; it aborts 403 when the gate refuses.
- MCP tools: return `app(FeatureGate::class)->allows($feature, auth()->user())` from `shouldRegister()`.

### 4. Secure the management surface before exposing it

The API and the MCP server change flags for **every** user. Routes and the MCP web transport are on by default and run `['api', 'auth:api']` (Laravel Passport's guard, which Composer installs with PennantPlus); the local transport (`php artisan mcp:start pennantplus`) is on only while `APP_ENV=local`. Each switch has an env variable: `PENNANTPLUS_ROUTES_ENABLED`, `PENNANTPLUS_MCP_WEB_ENABLED`, `PENNANTPLUS_MCP_LOCAL_ENABLED`, `PENNANTPLUS_AUTHORIZATION_ENABLED`, `PENNANTPLUS_AUDIT_ENABLED`, `PENNANTPLUS_CORTEX_ENABLED`. Set Passport up once: `php artisan passport:install`, the `api` guard on the `passport` driver in `config/auth.php`, and `Laravel\Passport\HasApiTokens` on the user model. Atrium 2.1 runs Passport's `CreateFreshApiToken`, so the module's calls carry the `laravel_token` cookie. To keep another guard, override the middleware:

```php
// config/pennantplus.php
'routes' => ['enabled' => true, 'prefix' => 'pennantplus', 'middleware' => ['api', 'auth:sanctum']], // default ['api', 'auth:api']
'mcp' => [
    'web' => ['enabled' => true, 'route' => 'mcp/pennantplus', 'middleware' => ['api', 'auth:sanctum']], // default ['api', 'auth:api']
    'local' => ['enabled' => true, 'handle' => 'pennantplus'], // php artisan mcp:start pennantplus; default APP_ENV === 'local'
],
'authorization' => ['enabled' => true], // false: every signed-in caller passes every ability check
'abilities' => ['view' => 'pennantplus.features.view', /* update, update_scoped, purge, history */], // the ability each endpoint and tool asks for
'policies' => [], // feature flags have no models
```

Or register `RefactorCircus\PennantPlus\Mcp\PennantPlusServer` yourself in `routes/ai.php` behind your own auth group. Do not gate the management surface behind a Pennant feature: that could lock admins out of turning it back on. Restrict it with the PennantPlus abilities instead:

- `pennantplus.features.view` (every read route and tool; `admin`), `pennantplus.features.update` (set or forget a global value; no default role), `pennantplus.features.update-scoped` (set or forget a value for one scope, asked in the scope model; `admin`), `pennantplus.features.purge` (purge a feature; no default role), `pennantplus.audit.view` (history; `admin`).
- With refactor-circus/guardian, run `php artisan guardian:sync-permissions` and grant them to roles. Without a role store, define them on the Gate (`Gate::define('pennantplus.features.view', ...)` or a `Gate::before` for `pennantplus.*`): an undefined ability is denied.
- `pennantplus.abilities.*` names the ability each action asks for; null drops that check.
- `pennantplus.authorization.enabled` (default true) switches every check: off, any signed-in caller may view, change and purge every flag (guests still get 401 from the middleware, and are still asked). A plain `'authorization' => false` from an older published config is still read. Leave it on in production.

### 5. Manage flags via the API (or the matching MCP tools)

A scope is picked with `scope` (as Pennant stores it: `__laravel_null`, `App\Models\User|5`, or any string) or with `scope_type` (`global`, `other`, or a configured model type) plus `scope_id`. Without either, the global scope.

- `GET /pennantplus/features` — every defined, discoverable or stored feature: `name`, `defined`, `global` (stored), `global_stored`, `overrides`. MCP `list-features-tool`.
- `GET /pennantplus/features/{feature}` — the same plus the resolved global `value`. MCP `show-feature-tool` (under `data`, as over HTTP).
- `GET /pennantplus/features/{feature}/check?scope_type=&scope_id=` — `global`, the scope's `value`, `active`, and `gate` (FeatureGate result; null for non-user scopes). MCP `check-feature-tool`.
- `DELETE /pennantplus/features/{feature}` — purge every stored value. MCP `purge-feature-tool`.
- `GET /pennantplus/values?feature=&scope=&scope_id=&page=&per_page=` — stored values, newest first (scope filter: `global`, `other`, or a model type). MCP `list-feature-values-tool`.
- `PUT /pennantplus/values` `{feature, scope|scope_type+scope_id, value}` — store a value (any JSON). Setting the **global** value forgets every other scope's value of that feature (`purge_scopes_on_global_update`), in id chunks after the global value commits. MCP `set-feature-value-tool` takes `value` JSON-encoded (`"true"`, `"false"`, `"{...}"`) and answers the stored value under `data`.
- `DELETE /pennantplus/values` `{feature, scope|scope_type+scope_id}` — forget one scope's value so it follows global again. MCP `forget-feature-value-tool`.
- `GET /pennantplus/scopes` — scope types (cached for `scope_types_cache_seconds`; writes forget the cache). MCP `list-scope-types-tool`.
- `GET /pennantplus/scopes/{type}/models?q=` — find models of a configured type, with the serialized `scope` to reuse. MCP `search-scope-models-tool`.
- `GET /pennantplus/history?subject_type=&subject_id=&action=&cursor=&per_page=` (`pennantplus.history.index`) — the package's audit entries, newest first, served through refactor-circus/keen (`Keen::historyRoutes('pennantplus')`, while `pennantplus.keen.history.routes` is `true`) under PennantPlus's `pennantplus.audit.view` ability (registered with `Keen::authorizeHistory('pennantplus', ...)` in the provider's `boot()`); 404 while `pennantplus.audit.enabled` is false. MCP `list-pennantplus-history-tool`, Keen's tool, which `PennantPlusServer::createContext()` adds with `Keen::historyTools('pennantplus')` (not in `PennantPlusServer::TOOLS`) while auditing and `pennantplus.keen.history.mcp` are on. Never declare a history route or tool class of PennantPlus's own, and never reach for Keystone's `McpHooks`.

Class-based feature names contain backslashes; URL-encode them in paths. Guests get 401, signed-in users without the route's ability 403. Every MCP tool with structured content declares an `outputSchema()`.

From code, call the Actions with Data objects (`RefactorCircus\Keystone\Data\Data`) - never arrays:

```php
app(UpdateFeatureValueAction::class)->execute(new UpdateFeatureValueData('new-checkout', true, scope: Feature::serializeScope($user)));
app(DeleteFeatureValueAction::class)->execute(new DeleteFeatureValueData('new-checkout', scopeType: 'global'));
app(ListFeatureValuesAction::class)->execute(ListFeatureValuesData::from($request->all())); // from() validates untrusted input
```

The Data classes live in `RefactorCircus\PennantPlus\Domains\Feature\Data` (`CheckFeatureData`, `ShowFeatureData`, `PurgeFeatureData`, `ListFeatureValuesData`, `UpdateFeatureValueData`, `DeleteFeatureValueData`) and `Domains\Scope\Data\SearchScopeModelsData`.

### 6. Call the API from TypeScript

`openapi.json` at the package root is the OpenAPI 3.1 document of the JSON API (paths relative to the `/pennantplus` prefix). `client/` is `@refactor-circus/pennantplus-client`, an `openapi-fetch` client typed from it. It is not on a registry: install it as a git dependency on the v2 tag, which builds it on install (pnpm: `pnpm add "github:Refactor-Circus/PennantPlus#v2.1.0&path:/client"`).

```ts
import { createPennantPlusClient } from '@refactor-circus/pennantplus-client';

const pennant = createPennantPlusClient({ baseUrl: '/pennantplus', credentials: 'include' });

const { data, error } = await pennant.GET('/values', { params: { query: { feature: 'new-checkout' } } });
```

`createPennantPlusClient(options)` takes any openapi-fetch option and returns `Client<paths>`; the `paths`, `components` and `operations` types are exported too. `openapi.json`, `client/openapi.json` and `client/src/schema.d.ts` are generated: after an API change, run `npm --prefix client ci` then `composer client:generate` and commit the result. Tests and CI fail on a stale document or client.

### 7. Configure discovery and scope models

```php
'features' => [app_path('Features'), app_path('Domains/*/Features')], // globbed, so features list before first use
'scopes' => [App\Models\User::class => ['label' => 'Users', 'search' => ['name', 'email'], 'title' => 'name']],
```

### 8. Cortex

With `refactor-circus/cortex` 3.x installed, Cortex picks up the PennantPlus MCP server on its own: it registers it as `pennantplus`, and every tool in `PennantPlusServer::TOOLS` (not Keen's history tool) joins its tool registry as `pennantplus__{tool}` (e.g. `pennantplus__check-feature-tool`; the MCP server itself keeps the bare names) tagged with the server name, so Cortex agents can use them; published instruction and tool description overrides are served to MCP clients and agents. PennantPlus calls nothing in Cortex and does not require it, and there is nothing to register in the app. Configure under `pennantplus.cortex`, which Cortex reads: `enabled` (false keeps PennantPlus out of Cortex), `server` (the name in Cortex), `tools` (null for all, or a list of bare tool names), `tags`. Names already registered in the app's `config/cortex.php` are left alone.

### 9. React to changes

Every write fires an action event pair from `RefactorCircus\PennantPlus\Domains\Feature\Events`: `FeatureValueUpdating`/`FeatureValueUpdated`, `FeatureValueDeleting`/`FeatureValueDeleted`, `FeaturePurging`/`FeaturePurged` (suffixed `ActionEvent`). Reads fire pairs too (`FeaturesListing`, `FeatureShowing`, `FeatureChecking`, `FeatureValuesListing`, and in `Domains\Scope\Events` `ScopeTypesListing`, `ScopeModelsSearching`, with their `-ed`/`Shown` partners); the audit log skips them. Listen to `RefactorCircus\Keystone\Contracts\ActionFinishedEvent` (from refactor-circus/keystone) for all of them; writes run in one transaction on the Pennant store's connection (`FeatureFlagManager::transaction()`) and finished events fire after commit. Starting events carry the input Data (`$event->data`), plus the serialized `$event->scope` on the value events. A stored value's audit entry (refactor-circus/keen) has no subject and carries `feature`, `scope` and `value` context (`FeatureValueUpdatedActionEvent` implements `RefactorCircus\Keen\Audit\Contracts\Auditable`).

## Rules, References, and Templates

Read before executing:

- `config/pennantplus.php` — store, purge switch, discovery, scopes, gate patterns, then the shared sections: routes, MCP transports, authorization, abilities, policies, audit, Cortex
- `README.md` — driver, gate, API, OpenAPI and client, and MCP reference
- `openapi.json` — the exact request and response shapes of the JSON API

## Anti-patterns

- do not expose the routes or enable the MCP web transport without auth middleware
- do not change a global value outside the API or the MCP tools (e.g. tinker) and expect user values to follow — only those surfaces purge the stored user values
- do not hand-write `resolve()` returning a hard-coded default for user scopes; extend `OnLayeredFeature` or `OffLayeredFeature` so users follow global flips
- do not check `*SupportFeature` (global-only) flags per user
- do not edit `openapi.json` or the client's `schema.d.ts` by hand; regenerate them with `composer client:generate`
