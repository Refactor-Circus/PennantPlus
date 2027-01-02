# Release Notes

## [Unreleased](https://github.com/Refactor-Circus/PennantPlus/compare/v4.0.1...HEAD)

### Added

- Keen's audit of PennantPlus is behind the `pennantplus.keen` feature, on by default: with Pennant the flag decides, without it `pennantplus.audit.enabled` (`PENNANTPLUS_AUDIT_ENABLED`) does, as before.
- PennantPlus's own features each have a flag, `pennantplus.api`, `pennantplus.mcp`, `pennantplus.history.api`, `pennantplus.history.mcp` and `pennantplus.cortex`, starting at its config switch. See "Package flags" in the README.
- Every action fires a failed event, `...FailedActionEvent`, when it throws. The exception still reaches the caller.
- With Spotlight installed, the events in `pennantplus.spotlight.events` are tracked for signed-in users, behind the `pennantplus.spotlight` feature (`PENNANTPLUS_SPOTLIGHT_ENABLED`, on by default).

### Changed

- Requires `refactor-circus/keystone` and `refactor-circus/keen` `^4.1`.
- The API and the web MCP server are always registered and answer 404 while their flag is off. Rebuild the route cache when upgrading.

## [v4.0.1](https://github.com/Refactor-Circus/PennantPlus/compare/v4.0.0...v4.0.1) - 2026-12-30

Released as v4.0.1, a patch release with no change for consumers.

### Changed

- Development tooling: the agent workflow plugin and its shared standards package are no longer dev dependencies (`require-dev`, the Composer repositories and plugins, CI, `.gitignore` and the agent hooks), and `AGENTS.md` points only at the package's own standards in `docs/agent/`.
- The old agent spec records under `docs/agent/specs/` are removed; git history keeps them.

## [v4.0.0](https://github.com/Refactor-Circus/PennantPlus/compare/v3.0.2...v4.0.0) - 2026-12-21

Released as v4.0.0, a major release.

### Breaking

- Require `refactor-circus/keystone` `^4.0` (and `refactor-circus/cortex` `^4.0` in `require-dev`). `dev-main` is now aliased to `4.0.x-dev`.
- Require `refactor-circus/keen` `^4.0`. PennantPlus serves its own history: `Keen::historyRoutes('pennantplus')` in its API group and `Keen::historyTools('pennantplus')` in `PennantPlusServer::createContext()`, behind the new strict `pennantplus.keen.history.routes` / `pennantplus.keen.history.mcp` flags (both on by default). Cortex 4 reads the tools `PennantPlusServer`'s context serves, so it offers `pennantplus__list-pennantplus-history-tool` while the flag is on. See [UPGRADE.md](UPGRADE.md).

### Changed

- The test suite refuses stray HTTP requests (`Http::preventStrayRequests()`), and the without-Atrium suite boots Keen, as a host that discovers PennantPlus's required packages does.
- Require `laravel/mcp` `^1.3`, up from its earlier minimum: past both fixed advisories (the OAuth redirect, fixed in 1.0.1, and the client redirect SSRF, fixed in 1.2.1).

### Fixed

- Composer no longer ignores `PKSA-4hy6-m98j-dz9f`, `PKSA-8qx3-n5y5-vvnd`, `PKSA-88pq-9bwm-q4nh`: Packagist has corrected those advisories' version ranges, so the ignore entries are no longer needed.

## [v3.0.2](https://github.com/Refactor-Circus/PennantPlus/compare/v3.0.1...v3.0.2) - 2026-12-10

### Changed

- Require `laravel/mcp` `^1.3`, up from its earlier minimum: past both fixed advisories (the OAuth redirect, fixed in 1.0.1, and the client redirect SSRF, fixed in 1.2.1).

### Fixed

- Composer no longer ignores `PKSA-4hy6-m98j-dz9f`, `PKSA-8qx3-n5y5-vvnd`, `PKSA-88pq-9bwm-q4nh`: Packagist has corrected those advisories' version ranges, so the ignore entries are no longer needed.

## [v3.0.1](https://github.com/Refactor-Circus/PennantPlus/compare/v3.0.0...v3.0.1) - 2026-12-10

### Changed

- Require Laravel `^13.46` (`laravel/framework`), up from `^13.35`.

### Fixed

- Composer could not install any Laravel 13 release: Packagist lists two advisories, `PKSA-4hy6-m98j-dz9f` and `PKSA-8qx3-n5y5-vvnd`, with version ranges that match every later release. `composer.json` now ignores those two IDs; the issues they describe were fixed in Laravel 13.27.0 and 12.1.1.

## [v3.0.0](https://github.com/Refactor-Circus/PennantPlus/compare/v2.1.0...v3.0.0) - 2026-12-09

Released as v3.0.0, with Keystone 3.0, Keen 3.0 and Cortex 3.0. Keystone 3.0 keeps only generic helpers: the audit seams and the history PennantPlus used to serve through it moved to Keen, and the Cortex wiring moved to Cortex. Keen now serves PennantPlus's history route and MCP tool under PennantPlus's own history rule, and Cortex 3.0 offers the MCP server to its agents without PennantPlus calling it. Flag behaviour, the JSON API's own routes, the other MCP tools, the Actions, the events, the driver and the gate are unchanged. Follow [UPGRADE.md](UPGRADE.md), "Upgrading to 3.0 from 2.x".

### Breaking

- Requires `refactor-circus/keystone` `^3.0` and `refactor-circus/keen` `^3.0`; `refactor-circus/cortex` `^3.0` in `require-dev`. `dev-main` aliases `3.0.x-dev`. Upgrade the suite together: every Refactor Circus package you use needs its release on Keystone 3.0.
- `refactor-circus/keen` is now required (it was optional). Run its migrations (`php artisan migrate`) after upgrading.
- `RefactorCircus\PennantPlus\Mcp\Tools\ListPennantPlusHistoryTool` is removed, and `PennantPlusServer::TOOLS` lists 9 tools. Keen adds its own `list-pennantplus-history-tool`, with the same name, to the PennantPlus server.
- `FeatureValueUpdatedActionEvent` implements `RefactorCircus\Keen\Audit\Contracts\Auditable` (was `RefactorCircus\Keystone\Audit\Contracts\Auditable`, gone in Keystone 3.0). Its subject (`null`) and context (`feature`, `scope`, `value`) are unchanged.
- `composer.json` no longer suggests `refactor-circus/cortex`.
- `pennantplus.routes.middleware` must be a list of strings (Keystone 3.0). Any other value, such as a single string, is ignored in favour of `['api', 'auth:api']`.

### Changed

- Keen serves the history: `GET pennantplus/history` keeps its path, its route name `pennantplus.history.index` and PennantPlus's route middleware, and the MCP tool keeps its name, `list-pennantplus-history-tool`. Both ask the same rule as before: `pennantplus.abilities.history` (`pennantplus.audit.view`), registered with `Keen::authorizeHistory('pennantplus', ...)`. A user holding it now gets 200 where 2.x answered 404 without Keen. While `pennantplus.audit.enabled` is off, the tool is not offered and the route answers 404 (Keen's message).
- Cortex 3.0 offers the MCP server and its tools to agents on its own: PennantPlus no longer registers with Cortex, and `pennantplus.cortex.*` (`enabled`, `server`, `tools`, `tags`) still decides what Cortex takes. The history tool Keen adds is offered too while PennantPlus audits.
- `openapi.json` and the client document `GET /history` from Keen's controller; its 404 reads "No audit log is available."
- The README, the config banners for `audit` and `cortex`, and the Boost skill describe the v3 wiring.

## [v2.1.0](https://github.com/Refactor-Circus/PennantPlus/compare/v2.0.0...v2.1.0) - 2026-12-09

PennantPlus follows Atrium 2.1. Atrium's front end is now Nuxt 4 and its shared module API is 2.0, so PennantPlus's Atrium module is rebuilt against the 2.1 SDK. Atrium 2.1 also moved its API to Laravel Passport, and its page sets Passport's `laravel_token` cookie, so PennantPlus's API now ships behind Passport's `auth:api` guard too: the module reaches it with that cookie and no setup of its own. The JSON API's paths and payloads, the MCP tools, the Actions, the events, the driver and the gate are unchanged, but every route and tool now asks for a named PennantPlus ability, which a role store (or your Gate) grants.

### Breaking

- The Atrium module (`dist/atrium/`) is built for Atrium 2.1 (`build.json` `shared_api` `2.0`). Atrium 2.0 refuses it; install Atrium 2.1 or later for the feature flags screen.
- The API routes' default middleware is now `['api', 'auth:api']` (was `['api']`): a request needs a user signed in to Passport's `api` guard, and a guest gets 401.
- The MCP web transport's default middleware is now `['api', 'auth:api']` (was `[]`).
- `laravel/passport` (`^13.12`) is now required.
- Every `refactor-circus/*` constraint is `^2.1` (`refactor-circus/keystone`; `refactor-circus/cortex` in require-dev), and `dev-main` aliases `2.1.x-dev`.
- Every API route and MCP tool now asks Keystone's `Permissions` for a named ability (see README, Permissions): `pennantplus.features.view` for every read, `pennantplus.features.update` to set or forget a global value, `pennantplus.features.update-scoped` to set or forget a value for one scope (asked in the scope's model), `pennantplus.features.purge` to purge a feature and `pennantplus.audit.view` for the history. They were open to any signed-in user before, unless `pennantplus.ability` was set. Without a role store, Keystone asks your Gate, which denies an ability it does not know, so every call is refused until you grant them.
- The MCP web transport is now on by default (`mcp.web.enabled`, `PENNANTPLUS_MCP_WEB_ENABLED`), served at `mcp/pennantplus` behind `['api', 'auth:api']`, and the local transport (`php artisan mcp:start pennantplus`) is on while `APP_ENV=local` (`PENNANTPLUS_MCP_LOCAL_ENABLED`). Set `mcp.web.enabled` to false to keep the old behaviour.
- The config file follows the suite's shared pattern: its own settings come first, then `routes`, `mcp`, `authorization`, `abilities`, `policies`, `audit` and `cortex`, in that order. Every switch reads an env variable: `PENNANTPLUS_ROUTES_ENABLED`, `PENNANTPLUS_MCP_WEB_ENABLED`, `PENNANTPLUS_MCP_LOCAL_ENABLED`, `PENNANTPLUS_AUTHORIZATION_ENABLED`, `PENNANTPLUS_AUDIT_ENABLED`, `PENNANTPLUS_CORTEX_ENABLED`. No key was renamed.
- The `pennantplus.ability` config key is gone; `pennantplus.abilities` (`view`, `update`, `update_scoped`, `purge`, `history`) names the ability each check asks for, and an entry set to null drops that check.

### Upgrade

- Run `php artisan passport:install`.
- Give your `api` guard the `passport` driver in `config/auth.php`: `'api' => ['driver' => 'passport', 'provider' => 'users']`.
- Add `Laravel\Passport\HasApiTokens` to your user model (and implement `Laravel\Passport\Contracts\OAuthenticatable`).
- Update Atrium to 2.1 if you use the feature flags screen; its page signs the module in with Passport's cookie.
- Republish the config (`php artisan vendor:publish --tag=pennantplus-config --force`) or add the new `authorization` and `policies` sections and the env-driven switches to your published copy. Set `mcp.web.enabled` to false if you do not want the MCP web transport.
- To keep another guard, set `routes.middleware` (e.g. `['api', 'auth:sanctum']`) and `mcp.web.middleware` (e.g. `['api', 'auth:sanctum']`) in a published `config/pennantplus.php`. A published config that already sets `routes.middleware` keeps its own value.
- Other API clients send a Passport access token in the `Authorization` header.
- With refactor-circus/guardian, run `php artisan guardian:sync-permissions`, then grant the new `pennantplus.*` abilities to your existing roles. Roles Guardian creates from now on get them by default: `admin` gets `pennantplus.features.view`, `pennantplus.features.update-scoped` and `pennantplus.audit.view`; `pennantplus.features.update` and `pennantplus.features.purge`, which reach the whole install, and every ability for `member`, are granted by hand.
- Without a role store, define the abilities on your Gate, e.g. `Gate::before(fn ($user, string $ability) => str_starts_with($ability, 'pennantplus.') && $user->isAdmin() ? true : null)`.
- If you set `pennantplus.ability`, grant your users the new abilities instead, or point the `pennantplus.abilities.*` entries at your ability.

### Added

- `pennantplus.authorization.enabled` (default `true`, `PENNANTPLUS_AUTHORIZATION_ENABLED`), with the meaning it has across the suite: off, every signed-in caller passes PennantPlus's ability checks on the API, the MCP tools and the history; the middleware still authenticates them. A plain `authorization` bool is read too.
- `policies` (empty: feature flags have no models), so the config carries every shared section.
- `RefactorCircus\PennantPlus\Support\Authorization\PennantPlusAbilities` declares the five abilities in Keystone's `Abilities` registry from `boot()`, with their default roles, so a role store can list, seed and grant them.

### Changed

- The Atrium module's SDK is pinned to Atrium 2.1 (`github:refactor-circus/atrium#71c347dd9be4c39da38fa43f0fdec7f84e96ea76&path:ui/sdk`); the module's code is unchanged.
- `openapi.json` (`info.version` `2.1.0`) documents the 401 answer on every route, and the client (`@refactor-circus/pennantplus-client` `2.1.0`, git tag `v2.1.0`) is regenerated from it.
- The config banners for `routes` and `mcp` describe the Passport setup and how to swap the guard.
- The workbench signs its demo user in to the `api` guard, so `composer serve` still opens the API without a token.

## [v2.0.0](https://github.com/Refactor-Circus/PennantPlus/compare/v0.1.0...v2.0.0) - 2026-11-28

PennantPlus now ships its JSON API, its MCP server and its Atrium front-end module. The PHP Atrium integration is gone: Atrium v2 hosts the feature flags UI by loading PennantPlus's prebuilt module (JavaScript only), which calls the API through the new OpenAPI document and TypeScript client. No PHP code in the package names Atrium any more. The JSON API, the MCP tools, the Actions, the events, the `pennantplus` driver and the `FeatureGate` are unchanged.

### Breaking

- The Atrium **Feature flags** page and its plugin are removed: `RefactorCircus\PennantPlus\Atrium\PennantPlugin`, `FeatureFlagController`, its form requests and the `atrium.pennant.*` routes. `composer.json` no longer declares `extra.atrium.plugins`, so Atrium discovers no PHP plugin from PennantPlus (only the front-end module below), and `refactor-circus/atrium` is gone from `require-dev`, `suggest` and `conflict`.
- PennantPlus no longer registers Atrium's feature resolver, so `NavItem::feature()`, plugin `features()` and the `atrium.feature` middleware no longer go through the `FeatureGate`. The `pennantplus.atrium` config section and its `pennantplus.atrium.resolve_features` key are removed; delete them from a published `config/pennantplus.php`.
- The `@pennantplusManages` / `@elsepennantplusManages` / `@endpennantplusManages` Blade conditional is removed. Ask the `pennantplus.ability` Gate ability yourself, for example with `@can`.
- `RefactorCircus\PennantPlus\Atrium\FeatureFlagAccess` is removed. `FeatureFlagManager::allowsManagement()` still answers the same `pennantplus.ability` check.
- `RefactorCircus\PennantPlus\Atrium\Data\FeatureValueRow` is removed, and with it the page's `pennantplus.features` screen on Atrium's screen extensions registry. Sections registered there no longer render.
- The views are removed: `resources/views` is gone, the `pennantplus::` view namespace is no longer loaded, and the `pennantplus-views` publish tag no longer exists. `--tag=pennantplus` publishes only the config and lang files. Delete any published `resources/views/vendor/pennantplus`.
- `lang/en/pennantplus.php` keeps only the keys the API and MCP tools use: `global`, `other`, `scope_missing` and `feature_disabled`. Every key the page used is removed (`group`, `features`, `description`, `feature`, `scope`, `value`, `forget`, `purge`, `value_saved`, `feature_purged` and the rest).

### Upgrade

- For the feature flags UI, install Atrium v2. It loads PennantPlus's own Atrium module from `dist/atrium/`, which calls the PennantPlus JSON API with the generated client's types.
- For Atrium's own feature flags (`NavItem::feature()`, plugin `features()`, the `atrium.feature` middleware), use Atrium's own Pennant integration; see the Atrium v2 documentation. PennantPlus no longer answers them.
- Remove `pennantplus.atrium` from a published `config/pennantplus.php`, and delete published PennantPlus views and any `@pennantplusManages` use in your own views.
- Nothing changes for the API, the MCP server, the driver, the gate or stored values.

### Added

- `openapi.json` at the package root: the OpenAPI 3.1 document of the JSON API (`info.version` `2.0.0`), exported with `dedoc/scramble`, a development dependency only. A test fails while it differs from a fresh export.
- `client/`: `@refactor-circus/pennantplus-client`, a typed fetch client on `openapi-fetch` generated from `openapi.json`. `createPennantPlusClient(options)` returns a client typed by the document, and the `paths`, `components` and `operations` types are exported. It is installed as a git dependency on the v2 tag (pnpm: `github:Refactor-Circus/PennantPlus#v2.0.0&path:/client`) and builds on install.
- PennantPlus ships its Atrium module: the feature flags screen as a prebuilt ES module and stylesheet in `dist/atrium/`, declared under `extra.atrium` in `composer.json` (`key`, `scripts`, `styles`) and loaded by Atrium v2 while the `pennantplus` integration is active. Its Vue sources are in `atrium/` (left out of the dist archive); Composer still does not require Atrium.
- The Atrium module's screen is built from Nuxt UI (Atrium D-091): the stored values are a `UTable`, the forms `UForm` with `USelect` scope pickers, the empty list a `UEmpty` and the load error a `UAlert`; a guard test keeps raw interactive HTML out of `atrium/src`.
- PennantPlus declares its Atrium integration in a manifest: `dist/atrium/integration.json` (built from `atrium/src/integration.json`, declared as `extra.atrium.integration`) holds the `pennantplus.atrium` feature, the **Feature flags** nav item and the `pennantplus.features` screen, as static JSON with no Atrium PHP.
- `composer client:generate` regenerates `openapi.json`, `client/openapi.json` and `client/src/schema.d.ts`. A CI `client` job fails when any of them is stale.

## [v0.1.0](https://github.com/Refactor-Circus/PennantPlus/commits/v0.1.0) - 2026-10-30

### Changed

- Faster listing: `ListFeaturesAction` (`GET features`, `list-features-tool`) summarises every feature with two queries via the new `FeatureFlagManager::summaries(array $features)` instead of two per feature; `summary()` uses it. Feature directory discovery is scanned once per process and each Pennant store is told about the classes once.
- The model types that have stored values (`FeatureFlagManager::scopeTypes()`, the dashboard's scope filter, `GET scopes`) are cached for the new `pennantplus.scope_types_cache_seconds` (default 300, 0 disables); the update, delete and purge Actions forget the cache (`FeatureFlagManager::forgetScopeTypes()`).
- Setting a global value forgets the other scopes' values after the global value commits, in chunks of `FeatureFlagManager::FORGET_CHUNK` (1000) ids, instead of one unbounded delete inside the transaction. Should it fail part way, the global value stands; run the update again.
- The Atrium page asks `FeatureFlagAccess::allows()` once per page and passes `$manages` to its view, rather than once per table row; the `@pennantplusManages` directive is unchanged for published views.
- The configured scope models are built once per `pennantplus.scopes` value and looked up by class or type in one step.
- The `pennantplus` driver stores an unresolved global value without reading it a second time.

### Breaking

- Actions take their input as `final readonly` Data objects (on `RefactorCircus\Keystone\Data\Data`) instead of strings and arrays, and their validation `rules()` move onto those Data classes: `CheckFeatureData`, `DeleteFeatureValueData`, `ListFeatureValuesData`, `PurgeFeatureData`, `ShowFeatureData` and `UpdateFeatureValueData` in `Domains\Feature\Data`, `SearchScopeModelsData` in `Domains\Scope\Data`. Build one with `new` for values you vouch for, or with `XData::from($input)` to validate untrusted input. The scope is picked on the Data the same way as over the API: `scope`, or `scopeType` with `scopeId`. For example, `$action->execute($feature, $scope, $value)` becomes `$action->execute(new UpdateFeatureValueData($feature, $value, scope: $scope))`. `ListFeaturesAction` and `ListScopeTypesAction` take no input and no longer declare `rules()`.
  
- MCP tools answering with a resource wrap it under `data`: `show-feature-tool` and `set-feature-value-tool` answer `{"data": {...}}` (as the HTTP API does), and `list-feature-values-tool`'s `meta` also carries `per_page`.
  
- The starting events of the write Actions carry the input Data: `FeatureValueUpdatingActionEvent($data, $scope)` (was `($feature, $scope, $value)`), `FeatureValueDeletingActionEvent($data, $scope)` (was `($feature, $scope)`) and `FeaturePurgingActionEvent($data)` (was `($feature)`); read the feature as `$event->data->feature`.
  
- Guests are answered 401 instead of 403 when the `pennantplus.ability` check refuses them (Keystone's request base); signed-in users still get 403.
  
- With Atrium installed, PennantPlus needs Atrium 0.1.0 or later, the first release with the screen extensions registry: `composer.json` gains a `conflict` on `refactor-circus/atrium` below it. Atrium stays optional.
  
- The Feature flags page no longer renders its own history, and the package's navigation no longer links an audit log: history comes from refactor-circus/keen, which adds its History section to the page through the screen extensions registry. The `pennantplus/history` route and the `list-pennantplus-history-tool` MCP tool stay.
  
- Moved to the Refactor Circus organisation: the package is now `refactor-circus/pennantplus` with the PHP namespace `RefactorCircus\PennantPlus` (it was `jayi/pennantplus` and `JayI\PennantPlus`). Update `composer.json` requirements and `use` statements. Old class names are not kept as aliases, so stored values written under them - polymorphic `*_type` columns, audit subjects, Pennant feature names - need updating to the new names.
  

### Added

- An optional, publishable migration (`--tag=pennantplus-migrations`, not part of `--tag=pennantplus`, never auto-run) adding `(scope, name)`, `(updated_at)` and `(name, updated_at)` indexes to the managed store's Pennant table; recommended with the `pennantplus` driver.
- Every Action now fires a starting and a finished event, reads included: `FeaturesListing`/`FeaturesListed`, `FeatureShowing`/`FeatureShown`, `FeatureChecking`/`FeatureChecked`, `FeatureValuesListing`/`FeatureValuesListed` (in `Domains\Feature\Events`) and `ScopeTypesListing`/`ScopeTypesListed`, `ScopeModelsSearching`/`ScopeModelsSearched` (in `Domains\Scope\Events`), each suffixed `ActionEvent`. They are reads, so the audit log does not record them; the check and search pairs say so by implementing Keystone's `Contracts\ReadActionEvent`.
- `FeatureFlagManager::transaction()` runs feature value writes in one transaction on the managed Pennant store's connection (not the default connection), flushing Pennant's in-memory cache if it rolls back; the update, delete and purge Actions use it, so a failed write leaves every value as it was and fires no finished event.
- Every list and show event implements Keystone's `Contracts\ReadActionEvent`, as the check and search events already did.
- `tests/ArchTest.php` checks that Actions write inside a transaction and that any Eloquent model fires an event for every lifecycle hook.
- Every MCP tool that answers with structured content declares an `outputSchema()`; the API resources extend `RefactorCircus\Keystone\Http\Resources\JsonResource` and describe their fields with `schema()`.
- `list-feature-values-tool` and `GET values` accept `per_page` (1-100, default 25).
- An `audit.enabled` config key: false keeps PennantPlus out of the audit log, and its history off, even while refactor-circus/keen is installed.
- The package's section in Atrium's sidebar rail has its own icon (`flag`) and a fixed place in the rail.
- The Feature flags page declares itself on Atrium's screen extensions registry as the `pennantplus.features` list screen, so other packages add tabs (opened with `?tab=`) and sections in `header.actions`, `before`, `after` and the row slot `row.actions` without PennantPlus knowing them. An extension's `permission()` is a Gate ability, given the row in `row.actions`; each row is a `RefactorCircus\PennantPlus\Atrium\Data\FeatureValueRow`, an unsaved, read-only model carrying the `StoredFeatureValue` as `$record->value`. Nothing registered changes nothing, except a trailing actions cell in each value row for those who manage flags.
- A `WithoutAtrium` suite (`composer test:without-atrium`, run by `composer test`) and a CI job with Atrium uninstalled prove PennantPlus boots, serves its API and its MCP server without Atrium.

### Breaking

- PennantPlus now stands on `refactor-circus/keystone`, the suite's shared runtime, and requires it. The package's own copies of the shared pieces are gone in favour of Keystone's; update any imports:
  
  - `RefactorCircus\PennantPlus\Contracts\ActionStartingEvent` → `RefactorCircus\Keystone\Contracts\ActionStartingEvent`
  - `RefactorCircus\PennantPlus\Contracts\ActionFinishedEvent` → `RefactorCircus\Keystone\Contracts\ActionFinishedEvent`
  - `RefactorCircus\PennantPlus\Mcp\Tool` → `RefactorCircus\Keystone\Mcp\Tool`
  - `RefactorCircus\PennantPlus\Support\ServiceProvider` → `RefactorCircus\Keystone\Support\ServiceProvider`
  - `RefactorCircus\PennantPlus\Cortex\CortexIntegration` → `RefactorCircus\Keystone\Cortex\CortexIntegration` (built with `CortexIntegration::for($package)` rather than resolved from the container)
  
  `PennantPlusServiceProvider` extends Keystone's `PackageServiceProvider` and registers the package as `pennantplus`; `PennantPlusServer` extends `RefactorCircus\Keystone\Mcp\Server`; the base `Http\Request` and `Mcp\Request` extend Keystone's and keep the `pennantplus.ability` check. MCP calls now run inside Keystone's `mcp` surface, and changes a Cortex agent makes through a PennantPlus tool are marked with the `cortex` surface. Config keys, route names, tool names and behaviour are otherwise unchanged.
  
- The package is reorganised into domain modules (`src/Domains/Feature`, `src/Domains/Scope`), mirroring the mono application's layout. Classes move namespaces; there are no aliases for the old names, so update imports. Config keys, route names and paths, MCP tool names, publish tags, views, translations, the `pennantplus` driver name and the Atrium plugin are unchanged, and nothing PennantPlus stores is keyed by its own class names, so stored feature values are untouched. The management API routes now load from each domain (`routes/pennantplus.php` is gone). Old → new:
  
  - `RefactorCircus\PennantPlus\Actions\CheckFeatureAction` → `RefactorCircus\PennantPlus\Domains\Feature\Actions\CheckFeatureAction`
  - `RefactorCircus\PennantPlus\Actions\DeleteFeatureValueAction` → `RefactorCircus\PennantPlus\Domains\Feature\Actions\DeleteFeatureValueAction`
  - `RefactorCircus\PennantPlus\Actions\ListFeatureValuesAction` → `RefactorCircus\PennantPlus\Domains\Feature\Actions\ListFeatureValuesAction`
  - `RefactorCircus\PennantPlus\Actions\ListFeaturesAction` → `RefactorCircus\PennantPlus\Domains\Feature\Actions\ListFeaturesAction`
  - `RefactorCircus\PennantPlus\Actions\ListScopeTypesAction` → `RefactorCircus\PennantPlus\Domains\Scope\Actions\ListScopeTypesAction`
  - `RefactorCircus\PennantPlus\Actions\PurgeFeatureAction` → `RefactorCircus\PennantPlus\Domains\Feature\Actions\PurgeFeatureAction`
  - `RefactorCircus\PennantPlus\Actions\SearchScopeModelsAction` → `RefactorCircus\PennantPlus\Domains\Scope\Actions\SearchScopeModelsAction`
  - `RefactorCircus\PennantPlus\Actions\ShowFeatureAction` → `RefactorCircus\PennantPlus\Domains\Feature\Actions\ShowFeatureAction`
  - `RefactorCircus\PennantPlus\Actions\UpdateFeatureValueAction` → `RefactorCircus\PennantPlus\Domains\Feature\Actions\UpdateFeatureValueAction`
  - `RefactorCircus\PennantPlus\Drivers\GlobalAwareDatabaseDriver` → `RefactorCircus\PennantPlus\Domains\Feature\Support\GlobalAwareDatabaseDriver`
  - `RefactorCircus\PennantPlus\Events\Action\FeaturePurgedActionEvent` → `RefactorCircus\PennantPlus\Domains\Feature\Events\FeaturePurgedActionEvent`
  - `RefactorCircus\PennantPlus\Events\Action\FeaturePurgingActionEvent` → `RefactorCircus\PennantPlus\Domains\Feature\Events\FeaturePurgingActionEvent`
  - `RefactorCircus\PennantPlus\Events\Action\FeatureValueDeletedActionEvent` → `RefactorCircus\PennantPlus\Domains\Feature\Events\FeatureValueDeletedActionEvent`
  - `RefactorCircus\PennantPlus\Events\Action\FeatureValueDeletingActionEvent` → `RefactorCircus\PennantPlus\Domains\Feature\Events\FeatureValueDeletingActionEvent`
  - `RefactorCircus\PennantPlus\Events\Action\FeatureValueUpdatedActionEvent` → `RefactorCircus\PennantPlus\Domains\Feature\Events\FeatureValueUpdatedActionEvent`
  - `RefactorCircus\PennantPlus\Events\Action\FeatureValueUpdatingActionEvent` → `RefactorCircus\PennantPlus\Domains\Feature\Events\FeatureValueUpdatingActionEvent`
  - `RefactorCircus\PennantPlus\Exceptions\InvalidScopeModelException` → `RefactorCircus\PennantPlus\Domains\Scope\Exceptions\InvalidScopeModelException`
  - `RefactorCircus\PennantPlus\FeatureFlagManager` → `RefactorCircus\PennantPlus\Domains\Feature\Services\FeatureFlagManager`
  - `RefactorCircus\PennantPlus\FeatureGate` → `RefactorCircus\PennantPlus\Domains\Feature\Services\FeatureGate`
  - `RefactorCircus\PennantPlus\Http\Controllers\FeatureController` → `RefactorCircus\PennantPlus\Domains\Feature\Http\Controllers\FeatureController`
  - `RefactorCircus\PennantPlus\Http\Controllers\FeatureValueController` → `RefactorCircus\PennantPlus\Domains\Feature\Http\Controllers\FeatureValueController`
  - `RefactorCircus\PennantPlus\Http\Controllers\ScopeController` → `RefactorCircus\PennantPlus\Domains\Scope\Http\Controllers\ScopeController`
  - `RefactorCircus\PennantPlus\Http\Middleware\EnsureFeatureActive` → `RefactorCircus\PennantPlus\Domains\Feature\Http\Middleware\EnsureFeatureActive`
  - `RefactorCircus\PennantPlus\Http\Requests\CheckFeatureRequest` → `RefactorCircus\PennantPlus\Domains\Feature\Http\Requests\CheckFeatureRequest`
  - `RefactorCircus\PennantPlus\Http\Requests\DeleteFeatureValueRequest` → `RefactorCircus\PennantPlus\Domains\Feature\Http\Requests\DeleteFeatureValueRequest`
  - `RefactorCircus\PennantPlus\Http\Requests\IndexFeatureValuesRequest` → `RefactorCircus\PennantPlus\Domains\Feature\Http\Requests\IndexFeatureValuesRequest`
  - `RefactorCircus\PennantPlus\Http\Requests\IndexFeaturesRequest` → `RefactorCircus\PennantPlus\Domains\Feature\Http\Requests\IndexFeaturesRequest`
  - `RefactorCircus\PennantPlus\Http\Requests\IndexScopeTypesRequest` → `RefactorCircus\PennantPlus\Domains\Scope\Http\Requests\IndexScopeTypesRequest`
  - `RefactorCircus\PennantPlus\Http\Requests\PurgeFeatureRequest` → `RefactorCircus\PennantPlus\Domains\Feature\Http\Requests\PurgeFeatureRequest`
  - `RefactorCircus\PennantPlus\Http\Requests\SearchScopeModelsRequest` → `RefactorCircus\PennantPlus\Domains\Scope\Http\Requests\SearchScopeModelsRequest`
  - `RefactorCircus\PennantPlus\Http\Requests\ShowFeatureRequest` → `RefactorCircus\PennantPlus\Domains\Feature\Http\Requests\ShowFeatureRequest`
  - `RefactorCircus\PennantPlus\Http\Requests\UpdateFeatureValueRequest` → `RefactorCircus\PennantPlus\Domains\Feature\Http\Requests\UpdateFeatureValueRequest`
  - `RefactorCircus\PennantPlus\Http\Resources\FeatureResource` → `RefactorCircus\PennantPlus\Domains\Feature\Http\Resources\FeatureResource`
  - `RefactorCircus\PennantPlus\Http\Resources\FeatureValueResource` → `RefactorCircus\PennantPlus\Domains\Feature\Http\Resources\FeatureValueResource`
  - `RefactorCircus\PennantPlus\LayeredFeature` → `RefactorCircus\PennantPlus\Domains\Feature\Support\LayeredFeature`
  - `RefactorCircus\PennantPlus\Mcp\Requests\CheckFeatureMcpRequest` → `RefactorCircus\PennantPlus\Domains\Feature\Mcp\Requests\CheckFeatureMcpRequest`
  - `RefactorCircus\PennantPlus\Mcp\Requests\ForgetFeatureValueMcpRequest` → `RefactorCircus\PennantPlus\Domains\Feature\Mcp\Requests\ForgetFeatureValueMcpRequest`
  - `RefactorCircus\PennantPlus\Mcp\Requests\ListFeatureValuesMcpRequest` → `RefactorCircus\PennantPlus\Domains\Feature\Mcp\Requests\ListFeatureValuesMcpRequest`
  - `RefactorCircus\PennantPlus\Mcp\Requests\ListFeaturesMcpRequest` → `RefactorCircus\PennantPlus\Domains\Feature\Mcp\Requests\ListFeaturesMcpRequest`
  - `RefactorCircus\PennantPlus\Mcp\Requests\ListScopeTypesMcpRequest` → `RefactorCircus\PennantPlus\Domains\Scope\Mcp\Requests\ListScopeTypesMcpRequest`
  - `RefactorCircus\PennantPlus\Mcp\Requests\PurgeFeatureMcpRequest` → `RefactorCircus\PennantPlus\Domains\Feature\Mcp\Requests\PurgeFeatureMcpRequest`
  - `RefactorCircus\PennantPlus\Mcp\Requests\SearchScopeModelsMcpRequest` → `RefactorCircus\PennantPlus\Domains\Scope\Mcp\Requests\SearchScopeModelsMcpRequest`
  - `RefactorCircus\PennantPlus\Mcp\Requests\SetFeatureValueMcpRequest` → `RefactorCircus\PennantPlus\Domains\Feature\Mcp\Requests\SetFeatureValueMcpRequest`
  - `RefactorCircus\PennantPlus\Mcp\Requests\ShowFeatureMcpRequest` → `RefactorCircus\PennantPlus\Domains\Feature\Mcp\Requests\ShowFeatureMcpRequest`
  - `RefactorCircus\PennantPlus\Mcp\Tools\CheckFeatureTool` → `RefactorCircus\PennantPlus\Domains\Feature\Mcp\Tools\CheckFeatureTool`
  - `RefactorCircus\PennantPlus\Mcp\Tools\Concerns\DescribesScope` → `RefactorCircus\PennantPlus\Domains\Scope\Concerns\DescribesScope`
  - `RefactorCircus\PennantPlus\Mcp\Tools\ForgetFeatureValueTool` → `RefactorCircus\PennantPlus\Domains\Feature\Mcp\Tools\ForgetFeatureValueTool`
  - `RefactorCircus\PennantPlus\Mcp\Tools\ListFeatureValuesTool` → `RefactorCircus\PennantPlus\Domains\Feature\Mcp\Tools\ListFeatureValuesTool`
  - `RefactorCircus\PennantPlus\Mcp\Tools\ListFeaturesTool` → `RefactorCircus\PennantPlus\Domains\Feature\Mcp\Tools\ListFeaturesTool`
  - `RefactorCircus\PennantPlus\Mcp\Tools\ListScopeTypesTool` → `RefactorCircus\PennantPlus\Domains\Scope\Mcp\Tools\ListScopeTypesTool`
  - `RefactorCircus\PennantPlus\Mcp\Tools\PurgeFeatureTool` → `RefactorCircus\PennantPlus\Domains\Feature\Mcp\Tools\PurgeFeatureTool`
  - `RefactorCircus\PennantPlus\Mcp\Tools\SearchScopeModelsTool` → `RefactorCircus\PennantPlus\Domains\Scope\Mcp\Tools\SearchScopeModelsTool`
  - `RefactorCircus\PennantPlus\Mcp\Tools\SetFeatureValueTool` → `RefactorCircus\PennantPlus\Domains\Feature\Mcp\Tools\SetFeatureValueTool`
  - `RefactorCircus\PennantPlus\Mcp\Tools\ShowFeatureTool` → `RefactorCircus\PennantPlus\Domains\Feature\Mcp\Tools\ShowFeatureTool`
  - `RefactorCircus\PennantPlus\OffLayeredFeature` → `RefactorCircus\PennantPlus\Domains\Feature\Support\OffLayeredFeature`
  - `RefactorCircus\PennantPlus\OnLayeredFeature` → `RefactorCircus\PennantPlus\Domains\Feature\Support\OnLayeredFeature`
  - `RefactorCircus\PennantPlus\ScopeModel` → `RefactorCircus\PennantPlus\Domains\Scope\Data\ScopeModel`
  - `RefactorCircus\PennantPlus\StoredFeatureValue` → `RefactorCircus\PennantPlus\Domains\Feature\Data\StoredFeatureValue`
  - `RefactorCircus\PennantPlus\Support\ScopeRules` → `RefactorCircus\PennantPlus\Domains\Scope\Support\ScopeRules`
  
- Requires the domain-module release of `refactor-circus/atrium` (`RefactorCircus\Atrium\Domains\...`).
  

### Fixed

- The `pennantplus` driver no longer runs a query for every feature it checks.
  
  - It loads every value stored for a scope in one query, the first time that scope is checked, and answers later checks from memory. Checking many features for one user now costs two queries: the user's values and the global ones.
  - Before, each user check cost two or three queries. The global value was read again without going through Pennant's cache.
  - The driver implements `HasFlushableCache`. Pennant flushes it along with its own cache, at the start of each Octane request, task and tick and after each queued job.
  - Every write through the driver flushes it too. A value written straight to the table by another process shows up after the next flush, the same as with Pennant's own in-memory cache.
  
- The Feature flags page uses only Atrium's components and the utilities Atrium's stylesheet ships, so every class takes effect. PennantPlus no longer ships `resources/css/atrium.css` or adds styles through `Atrium::css()`.
  

### Added

- `GET pennantplus/history` (route `pennantplus.history.index`) and the `list-pennantplus-history-tool` MCP tool, from refactor-circus/keystone: PennantPlus's audit entries, newest first. Both answer "not found" until refactor-circus/keen is installed.
- `pennantplus` Pennant driver: stores a scope's value only when it differs from the global value.
- `OnLayeredFeature` and `OffLayeredFeature` base classes (on `LayeredFeature`): the global scope resolves to the class's default, every other scope follows the global value.
- `FeatureGate` and the `EnsureFeatureActive` middleware: global-only features, global-and-user checks for the rest, and a bypass callback.
- A management API (`pennantplus.routes`) and an MCP server (`PennantPlusServer`) to list, show, check, set, forget and purge feature values and find scopes, sharing actions and an optional `pennantplus.ability`.
- The Atrium **Feature flags** page, moved from `refactor-circus/atrium` (`RefactorCircus\PennantPlus\Atrium`). Setting a global value purges every other scope's value of that feature.
- Atrium's feature checks (`NavItem::feature()`, plugin `features()`, the `atrium.feature` middleware) are answered by the feature gate when Atrium is installed. Turn it off with `pennantplus.atrium.resolve_features`.
- The Atrium page's feature field and feature filter are searchable comboboxes over the discovered features (Atrium's `x-atrium::form.combobox`; the package's own combobox partial and `atriumPennantFeature` script are gone).
- `FeatureValueUpdatedActionEvent` implements refactor-circus/keystone's `Auditable`, so its audit entry has no subject and records the `feature`, `scope` and `value`.
- Cortex integration: when `refactor-circus/cortex` is installed, the MCP server registers with it as `pennantplus` and every tool joins its tool registry (tagged `pennantplus`), so agents can use them. Published instruction and tool description overrides are served to MCP clients and agents. Configured under `pennantplus.cortex`; Cortex stays optional.

### Changed

- The architecture test's transaction check counts Pennant's own write calls (`activate`, `deactivate`, `forget`, `purge`, ...), so a write Action without a transaction fails it.
- Requires PHP 8.5 (it was 8.4). Dependency constraints are raised to their latest releases, including Laravel 13.35, Testbench 11.3 and Pest 5.3; CI tests PHP 8.5 only.
- The Atrium **Feature flags** page follows Atrium's screen conventions: every action is an icon button with its label as tooltip, a value's active state is a status dot (`data-status="active|inactive"`), and the navigation item uses the Heroicons `flag` icon. Requires `refactor-circus/atrium` with the icon-button and status-dot components.
- Status and validation messages on the Feature flags page show through `x-atrium::flash`; the Atrium form requests flash `status` instead of `atrium.status`, and the status alert's test id is `flash-status` instead of `pennant-status`.
- The set-value form, each row's toggle and forget buttons, and the purge button are shown only to viewers `pennantplus.ability` allows, through one check (`RefactorCircus\PennantPlus\Atrium\FeatureFlagAccess`, `@pennantplusManages` in views) that the controller and form requests also refuse with. PennantPlus does not gate its own page behind a Pennant feature, so admins cannot lock themselves out of it.
