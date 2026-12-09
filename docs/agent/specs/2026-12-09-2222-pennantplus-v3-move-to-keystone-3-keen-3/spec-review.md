# Spec review

## Round 1 (fallback mode: one reviewer, three lenses in turn)

### Scope
- Added criterion 2's Keen `vcs` repository. Keen is a new `require` and does not resolve from Packagist.
- Added the Cortex `suggest` removal (Cortex UPGRADE, "Suite packages") and `CLAUDE.md` to criterion 17. CLAUDE.md describes `registerCortex()`, `loadHistoryRoutes()` and `CortexIntegration`, which no longer exist.
- Put the Atrium VCS repository and the without-atrium suite out of scope (D-006), so the migration does not grow into a cleanup.

### Risk
- Added `tests/OpenApiTestCase.php` and `testbench.yaml` to criterion 8. Without Keen's provider, the Scramble export would lose `GET /history` and `OpenApiTest` would fail.
- Added the `dist/atrium` rebuild to criterion 14. `build.json` hashes `../client/src`, so a regenerated `schema.d.ts` makes `AtriumModuleTest` fail unless the module is rebuilt.
- Noted that Keen's own routes and server must not leak into `RouteListTest` or the export (Risks).
- Checked that PennantPlus still boots without Keen's provider (the WithoutAtrium suite does not load it): Keen's facade auto-resolves.

### Testability
- Criterion 9 had said only that "history works". It now names the statuses (401, 403, 200), the abilities involved and an observable entry.
- Criterion 7: the removed-API guard is now a named test file with an explicit list of strings and directories. CHANGELOG and UPGRADE are excluded because they must name the old APIs.
- Criterion 12 lists the CortexTest assertions that must keep holding and the new tool count (9).

No architectural questions for the user.
