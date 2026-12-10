# Build

## Group 1 (salvaged)

The build agent ended without returning a result. There was no index lock and no merge or rebase in progress.

### What was found

The agent's work was uncommitted in the job worktree, and it covered tasks 1.1 to 1.4:

- `composer.json`: Keen and Keystone `^3.0` in `require`, Cortex `^3.0` in `require-dev`, no `suggest`, a Keen `vcs` repository, and the `3.0.x-dev` alias. `composer.local.json` (gitignored) has the same change, with the Keystone, Keen and Cortex worktree `path` repositories first. `vendor/refactor-circus/{keystone,keen,cortex}` are symlinked to those worktrees, and PHPStan's generated config includes Larastan.
- `PennantPlusServiceProvider`: `authorizeHistory()`, `loadHistoryRoutes()` and `registerCortex()` are removed. `boot()` adds `Keen::authorizeHistory('pennantplus', ...)`, which asks `FeatureFlagManager::allows($user, 'history')` (D-008). `ListPennantPlusHistoryTool` and its `TOOLS` entry are deleted. `FeatureValueUpdatedActionEvent` uses Keen's `Auditable`.
- Tests: `ComposerTest` covers criteria 1 to 3, and the new `NoKeystoneV2ApisTest` covers criterion 7. `HistoryTest` is rewritten for criteria 9 and 10. `AuditContextTest`, `AuthorizationTest` (200), `CortexTest` (`Cortex::packages()->for()`, count 9) and `WithoutCortexTest` are updated. `TestCase` and `OpenApiTestCase` boot Keen, and `testbench.yaml` lists Keen's provider and migrations. `PerformanceTest` and `GlobalAwareDatabaseDriverTest` turn `pennantplus.audit.enabled` off (D-007).
- `ActionTransactionTest` is unchanged: it fakes the finished event, and its `DB::listen` failure fires on the first query, so Keen's writes cannot trip it.
- `RouteListTest` is unchanged: it still expects `pennantplus.history.index`.
- Generated files: `openapi.json`, `client/openapi.json` and `client/src/schema.d.ts` are regenerated. The only change is Keen's 404 message, "No audit log is available." The atrium bundle is rebuilt, and only the input hash in `dist/atrium/build.json` changed.

During the salvage, Pint (`src`, `tests`) and PHPStan (0 errors) passed. Pest was not run: the gate runs it.

### What was committed

The group's paths listed above.

### What is left

- 1.5: `vendor/bin/pest` was not run in the salvage. The gate runs it.
- `workbench/app/Providers/WorkbenchServiceProvider.php` is modified in the worktree but is not in the group's file list, so it was left uncommitted. The change pins Scramble to reflection for Keystone's `JsonResource` and `ResourceCollection`, so that `openapi.json` comes out the same whether Keystone is symlinked from a sibling checkout or installed in `vendor/`. With the symlinked install, `OpenApiTest` may depend on it. It needs an owner: commit it with this job, or drop it.
- The Boost skill still names `RefactorCircus\Keystone\Audit\Contracts\Auditable`, which `NoKeystoneV2ApisTest` flags. The skill belongs to group 2.

## Group 1

Task 1.5, after D-009 and D-010.

### Files

- `tests/Feature/Http/RouteListTest.php`: PennantPlus's routes are now picked by controller class (`RefactorCircus\PennantPlus\`), not by the `pennantplus.` name prefix (D-010). The list no longer includes the history route, because Keen's controller serves it. A second test checks that `pennantplus.history.index` is still listed as `GET|HEAD pennantplus/history` (criterion 11). Nothing excludes Keen's route by name.
- `workbench/app/Providers/WorkbenchServiceProvider.php`: was already committed in bf90345 (D-009). No further change.

No other test picks routes by the `pennantplus.` prefix. The remaining `'pennantplus.'` literals, in `WithoutAtriumTest` and the workbench provider, are `Gate::before` ability checks, not route selection. The Scramble export is scoped by `scramble.api_path`, so Keen's own routes stay out of it.

### Tests

- `vendor/bin/pest tests/Feature/Http/RouteListTest.php`: 2 passed.
- `pint --test` on the file: passed. `composer analyse`: 0 errors.
- The full suite was not run here; the gate runs it. The Boost skill finding from `NoKeystoneV2ApisTest` (above) belongs to group 2.

### Deviations

None.

## Group 1

Task 1.5, retry.

### Files

- `tests/Feature/Http/RouteListTest.php`: no change. It already picks routes by controller namespace (`RefactorCircus\PennantPlus\`, D-010) and excludes no Keen route by name. No other test selects routes by the `pennantplus.` prefix (checked every `getRoutes()` and `getByName()` use).
- `resources/boost/skills/pennantplus-development/SKILL.md` (group 2's file, outside this group's list): a one-line fix. The Events paragraph now names Keen's `RefactorCircus\Keen\Audit\Contracts\Auditable` instead of `RefactorCircus\Keystone\Audit\Contracts\Auditable`. Without it, `NoKeystoneV2ApisTest` (criterion 7) fails, so `vendor/bin/pest` cannot pass after group 1. Group 2 still owns the full v3 rewrite of the skill (task 2.3).

### Tests

- `RouteListTest`, `NoKeystoneV2ApisTest`, `AuthorizationTest`, `HistoryTest`: 56 of 57 passed before the fix. The one failure was `NoKeystoneV2ApisTest` flagging `SKILL.md: Keystone\Audit\`.
- After the fix, `NoKeystoneV2ApisTest` and `tests/Unit/DocumentationTest.php` pass (19 tests).
- The full suite was not run here; the gate runs it.

### Deviations

- Touched `resources/boost/skills/pennantplus-development/SKILL.md`, which is outside group 1's file list. It is a one-line fix so the gate's `vendor/bin/pest` can pass.

## Group 2

Docs and release notes (criteria 15 to 18).

### Files

- `CHANGELOG.md`: "Unreleased" starts with "To be released as v3.0.0", then **Breaking** (Keystone, Keen and Cortex `^3.0`, Keen now required, `ListPennantPlusHistoryTool` removed, `Auditable` moved to Keen's namespace, the Cortex `suggest` dropped, `routes.middleware` as a list of strings) and **Changed** (Keen serves the history route and tool under the same path, name and rule; Cortex 3.0 offers the server on its own; Keen's 404 message in `openapi.json`). The `compare/v2.1.0...main` link is kept.
- `UPGRADE.md` (new): "Upgrading to 3.0 from 2.x", with six steps: require the suite at 3.0 together and run Keen's migrations; history served by Keen at the same path, route name and tool name, behind the same ability (no `keen.entries.view` needed); the `Auditable` import for listeners; `ListPennantPlusHistoryTool` gone; Cortex picking the server up on its own, still switched by `pennantplus.cortex.*`; `routes.middleware` as a list of strings.
- `README.md`: Installation adds `php artisan migrate` and links UPGRADE.md. In Configuration switches, the `audit` and `cortex` rows are reworded and there is a note that `routes.middleware` must be a list of strings. A new "History" subsection replaces the 404-until-Keen paragraph. The MCP section lists 9 tools, plus Keen's history tool. Events names Keen's `Auditable`. The Cortex section now describes Cortex 3.0 pulling the server; the "Optional: Cortex is not a dependency" point stays. Shared runtime names Keen.
- `config/pennantplus.php`: only the `audit` and `cortex` banners changed (Keen is required and serves the history; Cortex pulls the server and reads this section; `tags` is documented). Keys and defaults are unchanged.
- `resources/boost/skills/pennantplus-development/SKILL.md`: the install step adds `php artisan migrate` and the 3.0 requirements. The history endpoint is described as served by Keen under `pennantplus.audit.view`. The Cortex step says Cortex 3.x pulls the server.
- `CLAUDE.md` (a symlink to `AGENTS.md`, so the edit lands in `AGENTS.md`): the Cortex sentence now says Cortex is dev-only, pulls the server and has no `CortexIntegration`. The Atrium sentences no longer claim Cortex installs Atrium. The layout list drops `ListPennantPlusHistoryTool`. The Keystone section covers Keystone 3 and Keen 3, `Keen::authorizeHistory()` in `boot()`, no history routes and no Cortex call, Keen in the test cases, and `NoKeystoneV2ApisTest`. One duplicated Passport sentence is removed, and the MCP web route default is corrected to `['api', 'auth:api']`.

### Tests

- 2.1: before any edit, `tests/Unit/DocumentationTest.php` and `tests/Feature/NoKeystoneV2ApisTest.php` passed (19 tests). Group 1 had already fixed the skill's `Auditable` line, so neither flagged a doc. The new text avoids every string `NoKeystoneV2ApisTest` bans in the README, config and skill.
- After the edits: the same two files pass (19 tests, 100 assertions). `ConfigTest`, `NoAtriumTest` and `PublishTest` pass (20 tests). `pint --test config/pennantplus.php` passes.
- 2.4: the full `composer test` and `vendor/bin/pest` were not run here; the gate runs them.

### Deviations

- `AGENTS.md` is outside the group's file list. `CLAUDE.md` is a symlink to it, so editing CLAUDE.md means writing AGENTS.md. `DocumentationTest` also requires the two to match.

## Group 2

Retry. The earlier group 2 work (cc39022) was already committed, and its tasks were ticked.

### Files

- `CHANGELOG.md`: added the missing blank line between the "Unreleased" section and the `## [v2.1.0]` heading. No other change.
- I checked `UPGRADE.md`, `README.md`, the `audit` and `cortex` banners in `config/pennantplus.php`, the Boost skill and `CLAUDE.md`/`AGENTS.md` against criteria 15 to 17. Each point they require is covered, and none of them uses a name that `NoKeystoneV2ApisTest` bans.

### Tests

- No test was run in this retry. The gate runs `composer test` and `vendor/bin/pest` (criterion 18, task 2.4).

### Deviations

None.

## Rework round 1

### Fixes

- Blocker (gate): `tests/Feature/Mcp/OutputSchemaTest.php` expected 8 structured tools. Removing `ListPennantPlusHistoryTool` leaves 7, so the count now expects 7.

### Tests

- `composer test:unit`: 203 passed (642 assertions).
- `composer test`: phpstan 0 errors, pint passed, Pest 203 passed with 100% coverage, and the second Pest run 7 passed.

### Deviations

None.
