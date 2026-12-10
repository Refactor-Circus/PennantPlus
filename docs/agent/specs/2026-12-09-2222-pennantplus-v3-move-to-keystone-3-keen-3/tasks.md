# Tasks: PennantPlus v3: move to Keystone 3, Keen 3 and Cortex 3

Builds against the unreleased Keystone v3, Keen v3 and Cortex v3, in their job worktrees (`/Users/jay/Projects/packages/Keystone--2026-12-09-1718-keystone-v3-keep-only-generic-helpers`, `/Users/jay/Projects/packages/Keen--2026-12-09-1728-keen-v3-own-audit-and-serve-every-packag`, `/Users/jay/Projects/packages/Cortex--2026-12-09-1729-cortex-v3-pull-suite-packages-audit-thro`).

Do not use group worktrees: `build.worktree.setup` (`composer local:install`) would rebuild `composer.local.json` against the sibling main checkouts (2.x). Build the groups in order in the job worktree. Install only with `COMPOSER=composer.local.json composer update`; never run `composer local:install` or `local:update`. `composer.local.json` is gitignored and never committed.

## Group 1: Move the code and tests to Keystone 3, Keen 3 and Cortex 3
depends on: none
files: composer.json, composer.local.json, testbench.yaml, src/PennantPlusServiceProvider.php, src/Mcp/PennantPlusServer.php, src/Mcp/Tools/ListPennantPlusHistoryTool.php, src/Domains/Feature/Events/FeatureValueUpdatedActionEvent.php, tests/TestCase.php, tests/OpenApiTestCase.php, tests/Feature/ComposerTest.php, tests/Feature/NoKeystoneV2ApisTest.php, tests/Feature/HistoryTest.php, tests/Feature/AuditContextTest.php, tests/Feature/AuthorizationTest.php, tests/Feature/Http/RouteListTest.php, tests/Cortex/CortexTest.php, tests/Feature/Mcp/WithoutCortexTest.php, tests/Feature/PerformanceTest.php, tests/Feature/GlobalAwareDatabaseDriverTest.php, tests/Feature/ActionTransactionTest.php, openapi.json, client/openapi.json, client/src/schema.d.ts, dist/atrium/
criteria: 1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14

- [x] 1.1 Write the tests first. In `ComposerTest`: the only suite packages in `require` are `refactor-circus/keen` and `refactor-circus/keystone`, both `^3.0`; `require-dev` has cortex `^3.0` and no keen; no cortex `suggest`; there is a Keen `vcs` repository; the alias is `3.0.x-dev` (criteria 1–3). Add a new `NoKeystoneV2ApisTest` (criterion 7). Rewrite `HistoryTest` for criteria 9–10. In `AuditContextTest`, use Keen's `Auditable` (criterion 6). In `AuthorizationTest`, expect 200 from the history route (criterion 11). In `CortexTest`, use `Cortex::packages()->for()` and a count of 9 (criterion 12). In `WithoutCortexTest`, drop the `active()` line (criterion 13). Boot `KeenServiceProvider` in `TestCase` and `OpenApiTestCase`, load Keen's migrations in `TestCase`, and add Keen's provider and migrations to `testbench.yaml` (criterion 8). In `PerformanceTest` and `GlobalAwareDatabaseDriverTest` (and in `ActionTransactionTest` if Keen's writes trip its `DB::listen` failure injection), set `pennantplus.audit.enabled` to false. Add no runtime guard to `src/` (D-007).
- [x] 1.2 Update `composer.json` for criteria 1–3. Copy the change into `composer.local.json`, keeping its `path` repositories (Keystone, Keen and Cortex worktrees, `3.0.x-dev`, symlinked) first, then run `COMPOSER=composer.local.json composer update --no-interaction`.
- [x] 1.3 `PennantPlusServiceProvider` (criterion 4): drop `->authorizeHistory()`, `loadHistoryRoutes()` and `registerCortex()`, and add `Keen::authorizeHistory('pennantplus', ...)` in `boot()`. The rule keeps asking PennantPlus's own `history` ability (`pennantplus.audit.view`), never `keen.entries.view` (D-008). Delete `ListPennantPlusHistoryTool` and its `TOOLS` entry (criterion 5). Switch `FeatureValueUpdatedActionEvent` to Keen's `Auditable` (criterion 6). Then run `COMPOSER=composer.local.json composer update --no-interaction` again. While the provider was broken, the `post-autoload-dump` script failed, so `phpstan/extension-installer` never wrote Larastan into its generated config, and PHPStan rejects `configDirectories` until it does.
- [x] 1.4 Run `composer client:generate` (run `npm --prefix client ci` first), and keep `OpenApiTest`'s operation list unchanged (criterion 14). If `client/src` changed, run `cd atrium && pnpm install && pnpm build` and keep `dist/atrium/`.
- [ ] 1.5 Run `vendor/bin/pest` and fix any failures until it passes.

## Group 2: Docs and release notes
depends on: 1
files: CHANGELOG.md, UPGRADE.md, README.md, config/pennantplus.php, resources/boost/skills/pennantplus-development/SKILL.md, CLAUDE.md
criteria: 15, 16, 17, 18

- [ ] 2.1 Write the checks first. `tests/Unit/DocumentationTest.php` and `NoKeystoneV2ApisTest` already guard the docs. Run them before the edits to see which docs they flag.
- [ ] 2.2 In `CHANGELOG.md`, add the "Unreleased" section: "To be released as v3.0.0", then Breaking and Changed (criterion 15). Write a new `UPGRADE.md` "Upgrading to 3.0 from 2.x" (criterion 16).
- [ ] 2.3 Update for v3 (criterion 17): the README Configuration, History, MCP, Events and Cortex sections; the `audit` and `cortex` banners in `config/pennantplus.php` (keys and defaults unchanged); the Boost skill; and `CLAUDE.md` (Keystone section, layout list, the Cortex sentence).
- [ ] 2.4 Run `composer test` (Pint, PHPStan, type coverage, Pest, the without-atrium suite) and `vendor/bin/pest`; both must pass (criterion 18).
