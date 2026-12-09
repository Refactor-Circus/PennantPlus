# PennantPlus v3: move to Keystone 3, Keen 3 and Cortex 3 — Shaping Notes

Ticket: [#16](https://github.com/Refactor-Circus/PennantPlus/issues/16). Release: v3.0.0, with the rest of the suite.

## Scope

Move PennantPlus onto Keystone 3.0 (generic helpers only), Keen 3.0 (owns audit and serves every package's history) and Cortex 3.0 (pulls every package from Keystone's registry). No change to the feature flag behaviour, the JSON API's own routes, the MCP tools other than history, the Actions, events, driver or gate.

In scope:
- Composer constraints, branch alias, the Keen requirement and the Cortex `suggest` entry.
- `PennantPlusServiceProvider`: drop `registerCortex()` and `loadHistoryRoutes()`, move the history rule to Keen.
- Delete `Mcp\Tools\ListPennantPlusHistoryTool` and its `TOOLS` entry.
- `FeatureValueUpdatedActionEvent` implements Keen's `Auditable`.
- Tests that named the removed Keystone APIs; test cases and `testbench.yaml` boot Keen.
- Regenerated `openapi.json` and `client/`, and the Atrium module build if its hashed inputs change.
- CHANGELOG, a new UPGRADE.md, README, config banners, the Boost skill and CLAUDE.md.

## Decisions

- D-001 Keen goes in `require` (`^3.0`): `FeatureValueUpdatedActionEvent` implements `Auditable` and PennantPlus keeps its own history rule (the `history` ability), which only Keen can hold now (brief rule 3; Keen UPGRADE step 1).
- D-002 The history rule moves unchanged into `boot()` as `Keen::authorizeHistory('pennantplus', fn (?Authenticatable $user): bool => FeatureFlagManager::allows($user, 'history'))`, through Keen's facade (Keen UPGRADE step 3).
- D-003 Cortex stays in `require-dev` only (`^3.0`), for `tests/Cortex`; its `suggest` entry goes (Cortex UPGRADE, "Suite packages" table). The `cortex.*` config section stays as it is; Cortex v3 reads it.
- D-004 The `audit` and `cortex` config sections stay (Keystone UPGRADE step 7); `routes.middleware` is already a list of strings (`['api', 'auth:api']`), so step 9 needs no code change.
- D-005 No `Surface::enter()` without `leave()` exists in PennantPlus (step 8 needs nothing).
- D-006 The Atrium VCS repository and the without-atrium suite and CI job stay as they are. Cortex v3 no longer requires Atrium, so the repository may be dead weight, but removing it is a separate cleanup.

## Context

- Upgrade guides: Keystone, Keen and Cortex `UPGRADE.md` in their v3 worktrees (see references.md).
- Affected files (from the brief's grep): `src/PennantPlusServiceProvider.php`, `src/Mcp/PennantPlusServer.php`, `src/Mcp/Tools/ListPennantPlusHistoryTool.php`, `src/Domains/Feature/Events/FeatureValueUpdatedActionEvent.php`, `tests/Feature/HistoryTest.php`, `tests/Feature/AuditContextTest.php`, `tests/Feature/AuthorizationTest.php`, `tests/Feature/Http/RouteListTest.php`, `tests/Feature/ComposerTest.php`, `tests/Cortex/CortexTest.php`, `tests/Feature/Mcp/WithoutCortexTest.php`, `tests/OpenApi/OpenApiTest.php`, `tests/TestCase.php`, `tests/OpenApiTestCase.php`, `testbench.yaml`, `config/pennantplus.php`, `README.md`, `CHANGELOG.md`, `CLAUDE.md`, `resources/boost/skills/pennantplus-development/SKILL.md`.
- The history route already exists today (Keystone 2.x's `loadHistoryRoutes()`, answering 404 without Keen) and is in `openapi.json`; under v3 Keen serves it at the same path and name.

## Standards

architecture/dependencies, architecture/service-providers, architecture/configuration, architecture/public-api, testing/test-layers, testing/arch-tests.
