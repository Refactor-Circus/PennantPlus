Risk: high

## What changed
- Dependencies: `composer.json` now requires Keystone `^3.0` and Keen `^3.0`; Cortex `^3.0` is dev-only and its `suggest` entry is gone. Keen has a VCS repository entry, and the branch alias is `3.0.x-dev`.
- Provider and server: `PennantPlusServiceProvider::boot()` registers the history rule with `Keen::authorizeHistory('pennantplus', ...)`. It no longer calls `registerCortex()` or `loadHistoryRoutes()`. `ListPennantPlusHistoryTool` is deleted, so the MCP server has 9 tools. `FeatureValueUpdatedActionEvent` implements Keen's `Auditable`.
- Tests: Keen's provider and migrations are loaded in the test base classes and `testbench.yaml`. `HistoryTest`, `CortexTest`, `ComposerTest` and `AuthorizationTest` are rewritten. A new `NoKeystoneV2ApisTest` scans for removed 2.x APIs.
- Generated artifacts: `openapi.json`, the client schema and `dist/atrium/build.json` are regenerated.
- Docs: `CHANGELOG.md`, a new `UPGRADE.md`, `README.md`, the config banners and the Boost skill describe the v3 wiring.

## Why
PennantPlus has to move to Keystone 3, Keen 3 and Cortex 3 so it can ship as v3.0.0 with the suite. Keen now serves the history route and MCP tool under PennantPlus's own rule. Cortex v3 picks up the MCP server by itself. Flag behaviour, the API's own routes, the other tools, the Actions and the gate do not change.
- D-007: tests always load Keen. The tests that count queries turn auditing off. `src/` has no runtime guards for Keen.
- D-008: the history permission stays PennantPlus's own `pennantplus.audit.view`, not Keen's `keen.entries.view`.
- D-009: the `WorkbenchServiceProvider` change is committed with the job.
- D-010: route tests tell routes apart by controller namespace, not by name prefix.

## Look at
- `composer.json`: the dependency move, the Keen VCS entry, and Cortex now dev-only. This is a major-version break.
- `src/PennantPlusServiceProvider.php:46`: the history rule registered with Keen. It decides who can read history.
- `src/Mcp/PennantPlusServer.php`: the history tool is gone. The public tool class `ListPennantPlusHistoryTool` is removed.
- `tests/Feature/HistoryTest.php`: the 401, 403 and 200 cases and the audit-off 404.
- `UPGRADE.md`: the migration steps for consumers.

## Tested
- Criteria 1-3: `ComposerTest`.
- Criteria 4 and 7: `NoKeystoneV2ApisTest` and the `HistoryTest` ability cases.
- Criterion 5: `CortexTest`, which counts 9 tools.
- Criterion 6: `AuditContextTest`.
- Criteria 9-10: `HistoryTest`, covering guest 401, no ability 403, ability 200 with an entry, tool search, and audit off giving 404 with no tool.
- Criterion 11: `AuthorizationTest` and `RouteListTest`.
- Criteria 12-13: `CortexTest` and `WithoutCortexTest`.
- Criterion 14: `OpenApiTest` and `AtriumModuleTest`.
- Criteria 15-17: `DocumentationTest`.
- Criterion 18: the round 2 gate passed. PHPStan reported 0 errors, Pint and type coverage were clean, Pest ran 203/203, and the without-atrium suite ran 7/7.

## Risks
- This is a breaking public change: the removed tool class, the moved `Auditable` namespace, Keen as a hard requirement, and the Keystone, Keen and Cortex v3 floors.
- Keen, Keystone and Cortex v3 are not tagged yet. The job was built against local path repositories through a gitignored `composer.local.json`. The Composer constraints must resolve once the suite is tagged.
- Keen's history rules are stricter. PennantPlus has its own rule, so its readers are unaffected, and `UPGRADE.md` says so.
- The generated OpenAPI and client output changed, and `dist/atrium` was rebuilt.
- Open findings: none (nits: 0).
