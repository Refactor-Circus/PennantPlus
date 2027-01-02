<p align="center">
    <img src="art/icon.png" width="160" alt="PennantPlus icon">
</p>

# PennantPlus

Layered [Laravel Pennant](https://laravel.com/docs/pennant) feature flags: one global value per feature with per-user overrides, a gate for entry surfaces (routes, MCP tools), and a JSON API and an MCP server for managing stored values. The API is described by a committed OpenAPI document and has a generated TypeScript client.

PennantPlus also ships its [Atrium 2.1](https://github.com/Refactor-Circus/Atrium) front-end module: the optional feature flags screen, built on the JSON API and the client, which Atrium 2.1 loads when it is installed (see [Atrium module](#atrium-module)).

## Installation

```bash
composer require refactor-circus/pennantplus
php artisan vendor:publish --tag="pennantplus-config"
php artisan passport:install
php artisan migrate
```

Composer installs [`refactor-circus/keen`](https://github.com/Refactor-Circus/Keen), the suite's audit log, with PennantPlus; `php artisan migrate` creates its tables. Upgrading from 2.x? See [UPGRADE.md](UPGRADE.md).

### Authentication

The management API and the MCP web transport (both on by default) sign users in through [Laravel Passport](https://laravel.com/docs/passport), which Composer installs with PennantPlus. Its routes run `['api', 'auth:api']`. After `php artisan passport:install`:

- give your `api` guard the `passport` driver in `config/auth.php`:

  ```php
  'guards' => [
      'web' => ['driver' => 'session', 'provider' => 'users'],
      'api' => ['driver' => 'passport', 'provider' => 'users'],
  ],
  ```

- add Passport's `Laravel\Passport\HasApiTokens` trait to your user model (and implement `Laravel\Passport\Contracts\OAuthenticatable`).

Atrium 2.1's page runs Passport's `CreateFreshApiToken`, so the PennantPlus screen in Atrium calls the API with the `laravel_token` cookie the page set, with no setup of its own. Other clients send a Passport access token in the `Authorization` header. Guests are answered 401.

To keep another guard, override the middleware in the published `config/pennantplus.php`, e.g. `'middleware' => ['api', 'auth:sanctum']` under `routes` and under `mcp.web`. Never drop the guard: the API changes flags for every user.

### Configuration switches

`config/pennantplus.php` lists PennantPlus's own settings first, then the sections every Refactor Circus package shares, in the same order and with the same meaning:

| Key | Default | Env | Controls |
|---|---|---|---|
| `routes.enabled` | `true` | `PENNANTPLUS_ROUTES_ENABLED` | The management API under `routes.prefix` (`pennantplus`), behind `routes.middleware` (`['api', 'auth:api']`) |
| `mcp.web.enabled` | `true` | `PENNANTPLUS_MCP_WEB_ENABLED` | The MCP server over HTTP at `mcp.web.route` (`mcp/pennantplus`), behind `mcp.web.middleware` (`['api', 'auth:api']`) |
| `mcp.local.enabled` | `APP_ENV === 'local'` | `PENNANTPLUS_MCP_LOCAL_ENABLED` | The MCP server over stdio: `php artisan mcp:start pennantplus` |
| `authorization.enabled` | `true` | `PENNANTPLUS_AUTHORIZATION_ENABLED` | The ability checks below. Off, every signed-in caller may take every action |
| `abilities` | see Permissions | | The ability each action asks for |
| `policies` | `[]` | | None: feature flags have no models |
| `audit.enabled` | `true` | `PENNANTPLUS_AUDIT_ENABLED` | Keen recording PennantPlus's changes, and PennantPlus serving their history route and tool |
| `keen.history.routes` | `true` | `PENNANTPLUS_KEEN_HISTORY_ROUTES` | Register the history route (only the boolean `true` serves it; re-run `route:cache` after changing it) |
| `keen.history.mcp` | `true` | `PENNANTPLUS_KEEN_HISTORY_MCP` | Offer the history tool on the MCP server (only the boolean `true` offers it) |
| `cortex.enabled` | `true` | `PENNANTPLUS_CORTEX_ENABLED` | Cortex offering the MCP server and its tools to its agents, when Cortex is installed |

Keep an authentication middleware on `routes.middleware` and `mcp.web.middleware` whatever guard you use. `routes.middleware` must be a list of strings, such as `['api', 'auth:sanctum']`: any other value is ignored in favour of the default `['api', 'auth:api']`.

## The `pennantplus` driver

Point your Pennant store at the `pennantplus` driver. It takes the same `connection` and `table` options as `database`:

```php
// config/pennant.php
'database' => [
    'driver' => 'pennantplus',
    'connection' => null,
    'table' => 'features',
],
```

For a non-null scope with no stored value, the driver resolves the feature and compares it with the global (null-scope) value. When they match nothing is written, so the scope keeps following the global value. Only a value that differs from global is stored. Explicit `activate()` / `deactivate()` calls store as usual.

The driver reads stored values one scope at a time:

- The first check against a scope loads every value stored for it in one query. Later checks against that scope are answered from memory.
- Checking many features for one user costs two queries: the user's values and the global ones. A gate in front of many routes or MCP tools stays cheap.
- Pennant flushes the loaded values with its own cache: `Feature::flushCache()`, which runs at the start of each Octane request, task and tick and after each queued job.
- Every write through the driver flushes them too.

### Recommended indexes

Pennant's `features` table only has a unique index on `(name, scope)`, which cannot serve the driver's per-scope read (`where scope = ?`) or the newest-first listing of stored values (`GET values`). PennantPlus owns no tables, so it ships the indexes as an optional migration that is never run unless you publish it:

```bash
php artisan vendor:publish --tag="pennantplus-migrations"
php artisan migrate
```

It adds `(scope, name)`, `(updated_at)` and `(name, updated_at)` to the managed store's table (`pennantplus.store`, else Pennant's default store), named after the table (`features_scope_name_index`, ...). It is recommended for any store using the `pennantplus` driver. Publishing everything with `--tag=pennantplus` leaves it out.

Pair it with features whose user value follows the global one:

```php
use RefactorCircus\PennantPlus\Domains\Feature\Support\OffLayeredFeature;
use RefactorCircus\PennantPlus\Domains\Feature\Support\OnLayeredFeature;

class ReportsFeature extends OnLayeredFeature {}           // global default: on

class ExternalWritesFeature extends OffLayeredFeature {}   // global default: off
```

Both extend `LayeredFeature`, whose `resolve()` returns the default for the global scope and the current global value for any other scope.

## The feature gate

`RefactorCircus\PennantPlus\Domains\Feature\Services\FeatureGate::allows($feature, $user)`:

- features matching `pennantplus.gate.global_only` (default `*SupportFeature`) are checked against the global scope only;
- every other feature must be active globally **and** for the user (globally only when there is no user);
- users accepted by the bypass callback pass every feature.

```php
app(FeatureGate::class)->bypassUsing(fn (Authenticatable $user): bool => $user->isDeveloper());
```

Use it on routes through the bundled middleware:

```php
->withMiddleware(function (Middleware $middleware): void {
    $middleware->alias(['feature' => \RefactorCircus\PennantPlus\Domains\Feature\Http\Middleware\EnsureFeatureActive::class]);
})

Route::get('/reports', ReportController::class)->middleware('feature:'.ReportsFeature::class);
```

The middleware aborts with a 403 when the gate refuses.

## Management API

Enabled by default under `pennantplus.routes` (prefix `pennantplus`, `['api', 'auth:api']` middleware: Passport's guard, see [Authentication](#authentication)). Every endpoint and MCP tool also checks its PennantPlus ability (see [Permissions](#permissions)). It uses the managed store (`pennantplus.store`), the discovered `features` and the configured `scopes`.

A scope is picked with `scope` (as Pennant stores it: `__laravel_null`, `App\Models\User|5`, or any string) or with `scope_type` (`global`, `other`, or a configured model type) plus `scope_id`; without either, the global scope.

| Method | Path | |
|---|---|---|
| GET | `features` | Every defined, discoverable or stored feature with its stored global value and override count |
| GET | `features/{feature}` | One feature, plus its resolved global value |
| GET | `features/{feature}/check` | How the feature resolves for a scope, and whether the FeatureGate lets it through |
| DELETE | `features/{feature}` | Purge every stored value |
| GET | `values` | Stored values, filtered by `feature`, `scope`, `scope_id`; paginated (`page`, `per_page` up to 100, default 25) |
| PUT | `values` | Store `{feature, scope…, value}`; a global value purges every other scope's value |
| DELETE | `values` | Forget one scope's value |
| GET | `scopes` | Scope types |
| GET | `scopes/{type}/models?q=` | Find models of a configured scope type |

Feature names that are class names contain backslashes: URL-encode them.

Setting a **global** value forgets every other scope's value of that feature (`pennantplus.purge_scopes_on_global_update`). Those values are deleted once the global value is committed, a thousand rows per query, so a heavily overridden feature never holds one long transaction. The list of model types that have values (`GET scopes`) is cached for `pennantplus.scope_types_cache_seconds` (300 by default, 0 to read it every time); writes through PennantPlus forget it at once.

Guests are answered 401 and signed-in users without the route's ability 403.

### History

`GET history` (route name `pennantplus.history.index`) lists PennantPlus's audit entries, newest first. It filters by `action`, or by `subject_type` with `subject_id`, and pages with `per_page` and the previous page's `next_cursor` as `cursor`. PennantPlus serves Keen's route in its own route group, behind the same middleware (`Keen::historyRoutes('pennantplus')`), and adds Keen's matching `list-pennantplus-history-tool` to its MCP server (`Keen::historyTools('pennantplus')`), each while its flag, `pennantplus.keen.history.routes` / `pennantplus.keen.history.mcp`, is the boolean `true` (both on by default). Both ask PennantPlus's own history ability, `pennantplus.abilities.history` (`pennantplus.audit.view`), which `PennantPlusServiceProvider::boot()` registers with `Keen::authorizeHistory('pennantplus', ...)`: guests get 401 and users without the ability 403. While `pennantplus.audit.enabled` is false the route answers 404 and the tool is not offered. Keen's `keen.history.enabled` turns every package's history off (see Keen's README).

## Package flags

Each package of the suite holds its own flags, such as `showroom.transfers` or `impex.api`, and declares them in its own service provider. PennantPlus defines none of them: it lists and manages them like the flags you define yourself. With the `pennantplus` driver a flag's value for everyone reaches every user who has none of their own.

PennantPlus's own are:

| Flag | Config switch in `config/pennantplus.php` | Default | What it covers |
|---|---|---|---|
| `pennantplus.api` | `routes.enabled` | on | The JSON API |
| `pennantplus.mcp` | `mcp.web.enabled` | on | The web MCP server |
| `pennantplus.history.api` | `keen.history.routes` | on | The route that lists this package's history, served through Keen |
| `pennantplus.history.mcp` | `keen.history.mcp` | on | The history tool on the MCP server |
| `pennantplus.cortex` | `cortex.enabled` | on | Offering the MCP server and its tools to agents, with Cortex installed. One value for everyone |

The config switch is only a flag's starting value: once Pennant has stored it, change the flag and not the config. Routes are always registered and answer 404 while their flag is off. Turning `pennantplus.api` off closes the screen you would turn it back on with, so do that from code: `Feature::for(null)->activate('pennantplus.api')`, and with Pennant's own `database` driver, which keeps a copy for each user it has checked, `Feature::activateForEveryone('pennantplus.api')` as well.

## Permissions

Feature flags have no models, so PennantPlus has no policies: every API route and MCP tool asks Keystone's `Permissions` for one named ability. `PennantPlusServiceProvider::boot()` declares them in Keystone's `Abilities` registry (`RefactorCircus\PennantPlus\Support\Authorization\PennantPlusAbilities`), so a role store such as refactor-circus/guardian lists them, and seeds them into its default roles (`php artisan guardian:sync-permissions`).

| Ability | Allows | Routes and MCP tools | Granted to |
|---|---|---|---|
| `pennantplus.features.view` | View feature flags, their stored values and scopes, and check how a feature resolves | `GET features`, `features/{feature}`, `features/{feature}/check`, `values`, `scopes`, `scopes/{type}/models`; the list, show, check, list-values, list-scope-types and search-scope-models tools | `admin` |
| `pennantplus.features.update` | Set or forget a feature's global value, for every user | `PUT values` and `DELETE values` for the global scope; set-feature-value and forget-feature-value for it | none |
| `pennantplus.features.update-scoped` | Set or forget a feature's value for one scope, asked in the scope's model when it is a configured scope model | `PUT values` and `DELETE values` for any other scope; the same tools for it | `admin` |
| `pennantplus.features.purge` | Purge every stored value of a feature | `DELETE features/{feature}`; purge-feature-tool | none |
| `pennantplus.audit.view` | Read the history of flag changes | `GET history`; list-pennantplus-history-tool | `admin` |
| `pennantplus.keen` | `audit.enabled` | on | Keen recording this package's changes, and serving their history. One value for everyone |
| `pennantplus.spotlight` | `spotlight.enabled` | on | Tracking this package's events with Spotlight, when it is installed |

The default `admin` role gets everything but the changes that reach the whole install (a global value, which every user follows, and a purge); the `member` role gets none, since feature flags are an administrators' tool. Grant the rest to the roles that need them.

A scoped grant counts in its scope only: a user granted `pennantplus.features.update-scoped` in one model's scope may set that model's value and no other. A global grant counts in every scope.

Each check reads its ability from `pennantplus.abilities` (`view`, `update`, `update_scoped`, `purge`, `history`); point an entry at your own ability to swap it, or set it to null to drop that check and leave the route and MCP middleware alone to decide.

`pennantplus.authorization.enabled` (default `true`, `PENNANTPLUS_AUTHORIZATION_ENABLED`) switches every one of these checks. Turned off, every signed-in caller passes them and may view, change and purge every flag and read the history; the route and MCP middleware still authenticate callers, and a guest is still asked. A published config from v2.0 holding a plain `'authorization' => false` is read the same way. It is a security setting: leave it on in production.

Without a role store, Keystone asks your Gate, and an ability it does not know is denied. Define them there:

```php
Gate::define('pennantplus.features.view', fn (User $user): bool => $user->isAdmin());
// or every PennantPlus ability at once:
Gate::before(fn (User $user, string $ability): ?bool => str_starts_with($ability, 'pennantplus.') && $user->isAdmin() ? true : null);
```

## OpenAPI and TypeScript client

`openapi.json`, at the package root, is the OpenAPI 3.1 document of the JSON API above (`info.version` `2.1.0`, paths relative to the `/pennantplus` prefix). It is generated with [Scramble](https://scramble.dedoc.co), a development dependency only, so your app installs nothing extra.

`client/` holds `@refactor-circus/pennantplus-client`, a typed fetch client built on [openapi-fetch](https://openapi-ts.dev/openapi-fetch/) whose types are generated from that document. It is not published to a registry: install it as a git dependency on the v2 tag, and its `prepare` script builds it on install. pnpm installs the `client/` folder directly:

```bash
pnpm add "github:Refactor-Circus/PennantPlus#v2.1.0&path:/client"
```

```ts
import { createPennantPlusClient } from '@refactor-circus/pennantplus-client';

const pennant = createPennantPlusClient({ baseUrl: '/pennantplus', credentials: 'include' });

const { data: features } = await pennant.GET('/features');

const { data: values, error } = await pennant.GET('/values', {
    params: { query: { feature: 'new-checkout', per_page: 50 } },
});
```

`createPennantPlusClient()` takes any openapi-fetch option (`baseUrl`, `headers`, `credentials`, a custom `fetch`) and returns an openapi-fetch client typed by the document. The `paths`, `components` and `operations` types are exported too.

`openapi.json`, `client/openapi.json` and `client/src/schema.d.ts` are generated, never edited by hand. After changing the API, regenerate all three from the package root:

```bash
npm --prefix client ci
composer client:generate
```

The test suite fails while the committed document differs from a fresh export, or the client's copy differs from it, and CI fails on a stale client.

## MCP server

`RefactorCircus\PennantPlus\Mcp\PennantPlusServer` exposes the same operations as nine tools behind ToolSearch (`PennantPlusServer::TOOLS`): `list-features-tool`, `show-feature-tool`, `check-feature-tool`, `purge-feature-tool`, `list-feature-values-tool`, `set-feature-value-tool` (value JSON-encoded), `forget-feature-value-tool`, `list-scope-types-tool` and `search-scope-models-tool`. The server adds Keen's `list-pennantplus-history-tool` as a tenth (see [History](#history)) while `pennantplus.audit.enabled` and `pennantplus.keen.history.mcp` are on. Every tool that answers with structured content declares its output schema; tools answering with one record or a list put it under `data`, as the HTTP API does. Its transports are configured under `pennantplus.mcp`: the web transport is on by default at `mcp/pennantplus`, and the local one (`php artisan mcp:start pennantplus`) only while `APP_ENV=local`. Turn either off there to register the server yourself behind your own auth. The web transport runs `['api', 'auth:api']` by default: an MCP client sends a Passport access token, and for the OAuth sign-in flow register laravel/mcp's `Mcp::oauthRoutes()` in your routes.

## Events

Every write fires an action event pair from `RefactorCircus\PennantPlus\Domains\Feature\Events`: `FeatureValueUpdating`/`FeatureValueUpdated`, `FeatureValueDeleting`/`FeatureValueDeleted`, and `FeaturePurging`/`FeaturePurged` (each suffixed `ActionEvent`). Reads fire a pair too - `FeaturesListing`/`FeaturesListed`, `FeatureShowing`/`FeatureShown`, `FeatureChecking`/`FeatureChecked`, `FeatureValuesListing`/`FeatureValuesListed`, and in `Domains\Scope\Events` `ScopeTypesListing`/`ScopeTypesListed` and `ScopeModelsSearching`/`ScopeModelsSearched` - which the audit log does not record. Every read pair implements Keystone's `ReadActionEvent` marker, which is how the audit log knows they only read. Starting events carry the action's input Data (`FeatureValueUpdating` and `FeatureValueDeleting` also the scope as Pennant serializes it). Each write runs in one database transaction on the Pennant store's connection; finished events fire only once it commits, and a failed write fires none.

Keen records the write events while `pennantplus.audit.enabled` is on. `FeatureValueUpdatedActionEvent` implements Keen's `RefactorCircus\Keen\Audit\Contracts\Auditable`: its entry has no subject and records `feature`, `scope` and `value` as context, while the forget and purge events' `feature` and `scope` properties are recorded as they are.

## Cortex

When [`refactor-circus/cortex`](https://github.com/Refactor-Circus/cortex) 3.0 is installed, Cortex picks up PennantPlus's MCP server on its own, as it does for every package of the suite. PennantPlus calls nothing in Cortex, and nothing needs registering in your app.

- **Agents can manage flags.** Every PennantPlus MCP tool joins Cortex's tool registry under the package key and its own name (`pennantplus__list-features-tool`, `pennantplus__check-feature-tool`, `pennantplus__set-feature-value-tool`, ...), so an agent can inspect and change feature flags. PennantPlus's own MCP server keeps the bare names, and `tools` and published description overrides take them too. Cortex pulls only `PennantPlusServer::TOOLS`, so the history tool stays on PennantPlus's own server. They are tagged with the server name (`pennantplus`), so they filter together in the Cortex dashboard.
- **Agent changes are marked.** Changes an agent makes through one of the tools record `cortex` as their surface, so an audit log tells agents and people apart. A tool still asks its PennantPlus ability when an agent calls it.
- **Instructions and descriptions can change without a deploy.** The server is registered with Cortex as `pennantplus`, so its instructions get Cortex's versioned, publishable overrides, and so does each tool's description. Published overrides are served both to MCP clients and to agents.

Cortex reads PennantPlus's `cortex` section to decide what it takes:

```php
// config/pennantplus.php
'cortex' => [
    'enabled' => true,          // false keeps PennantPlus out of Cortex (PENNANTPLUS_CORTEX_ENABLED)
    'server' => 'pennantplus',  // the server's name in Cortex
    'tools' => null,            // null for every tool, or a list of bare names ('list-features-tool')
    // 'tags' => ['pennantplus'], // the Cortex tags, default the server name
],
```

About how it works:

- **Optional:** Cortex is not a dependency. PennantPlus has no code that names it (it is a development dependency for the package's own tests), and without it nothing Cortex-related loads.
- **Pulled, not pushed:** Cortex walks the suite's registered packages when its registries are first used, so it finds PennantPlus whatever order the providers boot in.
- **Your config wins:** a name already registered with Cortex, for example in your own `config/cortex.php`, is left alone; Cortex skips PennantPlus's and logs it.
- **Tool list from the server:** the tools come from `PennantPlusServer::TOOLS`, which is also the catalog the server serves, so a tool added to PennantPlus reaches Cortex without any change in your app.

## Shared runtime

PennantPlus stands on [`refactor-circus/keystone`](https://github.com/Refactor-Circus/Keystone) 3.0, the shared runtime of the Refactor Circus package suite, and on [`refactor-circus/keen`](https://github.com/Refactor-Circus/Keen) 3.0, its audit log; Composer installs both with it. Its action events implement `RefactorCircus\Keystone\Contracts\ActionStartingEvent` and `ActionFinishedEvent`, so one listener can follow every package in the suite.

The Actions take their input as Data objects (`RefactorCircus\Keystone\Data\Data`) that carry their own validation rules. Build one with `new` for values your code vouches for, or with `from()` to validate untrusted input:

```php
use Laravel\Pennant\Feature;
use RefactorCircus\PennantPlus\Domains\Feature\Actions\UpdateFeatureValueAction;
use RefactorCircus\PennantPlus\Domains\Feature\Data\UpdateFeatureValueData;

app(UpdateFeatureValueAction::class)->execute(
    new UpdateFeatureValueData('new-checkout', true, scope: Feature::serializeScope($user)),
);

// Validated, picking the scope by type and key as the API does:
app(UpdateFeatureValueAction::class)->execute(UpdateFeatureValueData::from([
    'feature' => 'new-checkout',
    'scope_type' => 'global',
    'value' => false,
]));
```

## Atrium module

When [Atrium 2.1](https://github.com/Refactor-Circus/Atrium) or later is installed, it shows the feature flags screen at `/pennantplus/features`. PennantPlus ships that screen as an Atrium module: JavaScript and CSS only, prebuilt and committed in `dist/atrium/` (`atrium.js`, its chunks, `atrium.css` and `build.json`, built against Atrium's shared API 2.0, so Atrium 2.0 refuses it) and declared under `extra.atrium` in `composer.json`. Atrium discovers it from Composer's installed packages (`php artisan atrium:discover`, which `package:discover` runs) and loads it while the `pennantplus` integration is active. No PHP code in PennantPlus refers to Atrium, and Composer does not require it; without Atrium the files are inert.

The module also declares its Atrium integration in a JSON manifest, `atrium/src/integration.json`: the `pennantplus.atrium` feature flag that gates it, the **Feature flags** nav item (group System) and the `pennantplus.features` list screen at `/pennantplus/features`. PennantPlus adds no widget, settings panel, search source or hook on other packages' screens. The build validates the manifest against Atrium's schema and writes it to `dist/atrium/integration.json`, which `extra.atrium.integration` points at; Atrium reads it when it registers the integration. To change what PennantPlus declares, edit `atrium/src/integration.json` and rebuild.

The module's sources (Vue, TypeScript and Vitest tests) live in `atrium/`, which is left out of the dist archive, and use the generated client's types (`client/src/schema.d.ts`). After changing them, rebuild and commit `dist/atrium/`:

```bash
cd atrium
pnpm install
pnpm typecheck && pnpm test && pnpm build
```

The PHP suite fails when `dist/atrium/build.json` is older than the sources, and the CI `ui` job fails when a rebuild changes `dist/atrium/`.

The module's components compose Nuxt UI as Atrium compiles it (`@refactor-circus/atrium/ui`) and the SDK's `Atrium*` components; `atrium/test/nuxt-ui-guard.test.ts` fails when a page or component renders a raw `<button>`, `<input>`, `<select>`, `<textarea>`, `<table>`, `<details>` or `<a href>`.

## Failed actions and analytics

Every action that fires an event when it starts and when it finishes also fires one when it fails: `...FailedActionEvent`, named after the starting event. It carries the exception first, then what the starting event carried, and the exception still reaches the caller. Failed events fire at once, not after a commit, since the action's own work was rolled back.

```php
use RefactorCircus\PennantPlus\Domains\Feature\Events\FeatureValueUpdatingFailedActionEvent;

Event::listen(function (FeatureValueUpdatingFailedActionEvent $event): void {
    report_to_ops($event->exception);
});
```

An exception often cannot be serialized, so in a queued listener copy what you need from it first. Listen for every failure in the suite with `RefactorCircus\Keystone\Contracts\ActionFailedEvent`.

With `keen.failures` on, [Keen](https://github.com/Refactor-Circus/Keen) records failed actions in the audit log too, without the message or the input.

With [Spotlight](https://github.com/Refactor-Circus/Spotlight) installed, the events named in `pennantplus.spotlight.events` are tracked for signed-in users. Set `PENNANTPLUS_SPOTLIGHT_ENABLED=false`, or turn off the `pennantplus.spotlight` flag, to stop. PennantPlus does not require Spotlight.

## Testing

```bash
composer test
```

It runs PHPStan, Pint, 100% type coverage, the Pest suite (which includes the `openapi.json` and client staleness checks) and a suite with no UI package installed. After changing the API, run `composer client:generate` (see above) and commit the regenerated files.

Local development against sibling Refactor Circus checkouts uses a gitignored `composer.local.json` that installs each sibling checkout from its committed branch as a local git repository: `composer local:install`, or `composer local:update`. To use a sibling's job worktree instead, name it in the gitignored `composer.local.overrides.json` (see `bin/composer-local.php`).

## Changelog

Please see [CHANGELOG](CHANGELOG.md) for more information on what has changed recently.
