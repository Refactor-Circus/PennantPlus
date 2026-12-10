# PennantPlus v3: move to Keystone 3, Keen 3 and Cortex 3

Ticket: [#16](https://github.com/Refactor-Circus/PennantPlus/issues/16). Release: v3.0.0.

## Goal

PennantPlus builds on Keystone 3.0, Keen 3.0 and Cortex 3.0 and can be released as v3.0.0 with the suite. Keen now serves PennantPlus's history route and MCP tool under PennantPlus's own history rule, and Cortex v3 offers the MCP server to agents without PennantPlus calling it. Flag behaviour, the JSON API's own routes, the other MCP tools, the Actions, events, driver and gate do not change.

## Acceptance criteria

### Dependencies

1. `composer.json` `require` has `refactor-circus/keystone` `^3.0` and `refactor-circus/keen` `^3.0`, and these two are the only `refactor-circus/*` packages in `require`; `tests/Feature/ComposerTest.php` asserts it (its "requires no suite package but keystone" test becomes "requires no suite package but keystone and keen").
2. `require-dev` has `refactor-circus/cortex` `^3.0` and no `refactor-circus/keen`; `suggest` has no `refactor-circus/cortex` entry (the `suggest` key goes if it is left empty); `repositories` has a `vcs` entry for `https://github.com/Refactor-Circus/Keen.git`.
3. `extra.branch-alias.dev-main` is `3.0.x-dev`.

### Provider, server and events

4. `PennantPlusServiceProvider::definition()` no longer calls `authorizeHistory()`, and `boot()` no longer calls `registerCortex()` or `loadHistoryRoutes()`. Instead `boot()` registers the same rule with `Keen::authorizeHistory('pennantplus', ...)`: the user may read the history only when `FeatureFlagManager::allows($user, 'history')` is true.
5. `src/Mcp/Tools/ListPennantPlusHistoryTool.php` is deleted; `PennantPlusServer::TOOLS` has 9 entries and no history tool.
6. `FeatureValueUpdatedActionEvent` implements `RefactorCircus\Keen\Audit\Contracts\Auditable` and returns the same subject (`null`) and context (`feature`, `scope`, `value`) as before; `tests/Feature/AuditContextTest.php` imports Keen's `Auditable`.
7. A new `tests/Feature/NoKeystoneV2ApisTest.php` scans `src/`, `config/`, `tests/` (except itself), `workbench/`, `resources/` and `README.md`, and fails on any of these strings: `Keystone\Audit\`, `Keystone\Cortex\`, `Keystone\Contracts\UnauditedActionEvent`, `ListHistoryTool`, `withoutHistory(`, `registerCortex(`, `loadHistoryRoutes(`, `->authorizeHistory(`, `CortexIntegration`. The scan finds none.

### History, served by Keen

8. `tests/TestCase.php` and `tests/OpenApiTestCase.php` boot `RefactorCircus\Keen\KeenServiceProvider`, and `tests/TestCase.php` loads Keen's migrations. `testbench.yaml` lists Keen's provider and its migrations.
9. `tests/Feature/HistoryTest.php` is rewritten. `GET pennantplus/history` (route `pennantplus.history.index`, same path as 2.x) answers 401 to a guest and 403 to a user holding only `pennantplus.features.view` and `pennantplus.features.update`. A user holding `pennantplus.audit.view` gets 200, with an entry for a flag value set through `UpdateFeatureValueAction` earlier in the test.
10. While `pennantplus.audit.enabled` is on, the PennantPlus MCP server offers Keen's `list-pennantplus-history-tool` (found through its `ToolSearch` group). With it off, the tool is not offered and the history route answers 404.
11. In `tests/Feature/AuthorizationTest.php`, a user with only the history ability now gets 200 from the history route: the 404 special case and its comment are gone. `tests/Feature/Http/RouteListTest.php` still lists `pennantplus.history.index` as `GET|HEAD pennantplus/history`.

### Cortex v3

12. `tests/Cortex/CortexTest.php` passes against Cortex v3 with no Cortex call from PennantPlus. These still hold: the server is registered as `pennantplus` with its declared instructions, every `PennantPlusServer::TOOLS` tool is in the tool registry tagged `pennantplus` (count 9), the `cortex.tools` filter and the `cortex.server` name work, overrides published in Cortex are served, and an agent can call `check-feature-tool`. The turned-off test uses `Cortex::packages()->for($package)` in place of `CortexIntegration::for()`.
13. `tests/Feature/Mcp/WithoutCortexTest.php` drops the `CortexIntegration::active()` line and keeps the instructions and description assertions.

### Generated artifacts

14. `openapi.json`, `client/openapi.json` and `client/src/schema.d.ts` are regenerated with `composer client:generate`. The operation list in `tests/OpenApi/OpenApiTest.php` is unchanged (it keeps `GET /history`, now served by Keen). If `client/src` changed, `dist/atrium/` is rebuilt so `tests/Feature/AtriumModuleTest.php` passes.

### Docs and release

15. `CHANGELOG.md` "Unreleased" starts with "To be released as v3.0.0", followed by a **Breaking** section (Keystone, Keen and Cortex `^3.0`; Keen now required; `ListPennantPlusHistoryTool` removed; `Auditable` moved to Keen's namespace; Cortex `suggest` dropped) and a **Changed** section (Keen serves the history route and tool under the same path, name and rule; Cortex v3 offers the server on its own).
16. A new `UPGRADE.md` has "Upgrading to 3.0 from 2.x" for PennantPlus users. It covers: requiring the suite at v3 together and running Keen's migrations; history now served by Keen at the same path, route name and tool name, behind the same ability; `RefactorCircus\Keystone\Audit\Contracts\Auditable` becoming `RefactorCircus\Keen\Audit\Contracts\Auditable` for listeners type-checking it; `ListPennantPlusHistoryTool` being gone; Cortex picking the server up automatically, still switched by `pennantplus.cortex.*`; and `routes.middleware` having to be a list of strings.
17. `README.md`, the `audit` and `cortex` banners in `config/pennantplus.php`, `resources/boost/skills/pennantplus-development/SKILL.md` and `CLAUDE.md` describe the v3 wiring: Keen is required and serves the history route and tool; Cortex v3 pulls the server, with no registration and no `CortexIntegration`. The README's "Optional: Cortex is not a dependency" point stays true (it is still dev-only). `tests/Unit/DocumentationTest.php` passes.
18. `composer test` (PHPStan, Pint, type coverage, Pest, without-atrium suite) passes in the job worktree.

## Design

### Layout

- `src/PennantPlusServiceProvider.php`: `definition()` keeps `label()` and `server()`. `boot()` drops `loadHistoryRoutes()` and `registerCortex()` and adds `Keen::authorizeHistory('pennantplus', fn (?Authenticatable $user): bool => $this->app->make(FeatureFlagManager::class)->allows($user, 'history'))` through `RefactorCircus\Keen\Facades\Keen`.
- `src/Mcp/PennantPlusServer.php`: drop the `// History` entry and its import. Delete `src/Mcp/Tools/ListPennantPlusHistoryTool.php` (and `src/Mcp/Tools/` if it is left empty).
- `src/Domains/Feature/Events/FeatureValueUpdatedActionEvent.php`: import Keen's `Auditable`.
- Tests: boot Keen and load its migrations the way Cortex v3's `tests/TestCase.php` does (`dirname((new ReflectionClass(KeenServiceProvider::class))->getFileName(), 2).'/database/migrations'`). Leave the WithoutAtrium suite's providers alone unless it fails. Keen's facade resolves without Keen's provider (its `HistoryRules` is then a throwaway instance), so PennantPlus still boots there.

### Building before the tags

Keystone, Keen and Cortex v3 are open PRs (Keystone #21, Keen #15, Cortex #24), not tagged yet. The job worktree builds against their worktrees through a gitignored `composer.local.json`: a copy of `composer.json` with `path` repositories (symlinked, `versions` `3.0.x-dev`) to `/Users/jay/Projects/packages/Keystone--2026-12-09-1718-keystone-v3-keep-only-generic-helpers`, `/Users/jay/Projects/packages/Keen--2026-12-09-1728-keen-v3-own-audit-and-serve-every-packag` and `/Users/jay/Projects/packages/Cortex--2026-12-09-1729-cortex-v3-pull-suite-packages-audit-thro`, listed before the `vcs` entries. Install with `COMPOSER=composer.local.json composer update`; never `composer local:install`. When `composer.json` changes, carry the change into `composer.local.json` and update again.

### Standards

See standards.md. `architecture/dependencies` (Standards PR #4) now has packages require the siblings they integrate with, which covers Keen in `require`. Cortex stays dev-only because PennantPlus has no code that names it.

## Out of scope

- Dropping the Atrium VCS repository, the without-atrium suite or its CI job. Cortex v3 no longer pulls in Atrium, so these are candidates for a later cleanup.
- Any change to flag behaviour, the API's own routes, the other MCP tools or the Atrium module's sources.
- Publishing, tagging or releasing.

## Risks and open questions

- Keen's history controller and request may document a different response in Scramble than Keystone 2.x's did (no "No audit log is installed" 404 body), so the OpenAPI document and client schema change. That changes a hashed input of `dist/atrium` (`../client/src`), so the module must be rebuilt (`cd atrium && pnpm install && pnpm build`). The Atrium module does not read history.
- Keen also registers its own routes and MCP server in the test app. `RouteListTest` and the Scramble export must stay scoped to PennantPlus's routes; adjust the filter, not the expectation, if Keen's routes leak in.
- Keen's history-reading rules are stricter: the whole history now needs the package rule, `viewAuditLog` or `keen.entries.view`. PennantPlus has a rule, so its readers are unaffected; UPGRADE.md says so.
- Open questions: none.

## Addendum 2026-12-09: cross-package review decisions (D-007, D-008)

- Criterion 8: the base `tests/TestCase.php` always loads Keen's provider and migrations. Tests that count queries or read the query log (`PerformanceTest`, `GlobalAwareDatabaseDriverTest`, and `ActionTransactionTest` if its `DB::listen` failure injection is tripped by Keen's writes) set `pennantplus.audit.enabled` to false. `src/` gets no runtime guard for Keen: no `app()->bound()` check and no `NullAuditTrail` binding.
- Criteria 4 and 9: the history permission is PennantPlus's own `pennantplus.audit.view` (`pennantplus.abilities.history`, declared in `PennantPlusAbilities`), registered with `Keen::authorizeHistory('pennantplus', ...)`. It is never Keen's `keen.entries.view`.
