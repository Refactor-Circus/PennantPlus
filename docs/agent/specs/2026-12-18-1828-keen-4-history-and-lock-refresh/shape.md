# Keen 4 history and lock refresh — Shaping Notes

## Scope

Adopt Keen 4.0 in PennantPlus and refresh the local lock. Keen 4 stops adding a history route and MCP tool to other packages, so PennantPlus serves its own (`Keen::historyRoutes('pennantplus')` in its API group, `Keen::historyTools('pennantplus')` inside the ToolSearch group in `PennantPlusServer::createContext()`), behind strict `pennantplus.keen.history.routes` / `.mcp` flags. Fix tests that expected injected history, boot Keen in the without-Atrium suite, and guard the suite against stray HTTP calls. Check the reported install failure (a private dependency with no repository listed).

## Decisions

Decided during build, pending owner review:

- **No backwards compatibility** (owner instruction): require `refactor-circus/keen` `^4.0` only.
- **Both flags default on**: PennantPlus's API and MCP are behind `auth:api`.
- **Route registered from `PennantPlusServiceProvider::boot()`** through `loadApiRoutesFrom(closure)`.
- **The without-Atrium suite now boots `KeenServiceProvider`**: `Keen::historyRoutes()` needs Keen's package registered, and a host discovers Keen because PennantPlus requires it.
- **Install failure not reproduced**: the committed manifest resolves from its VCS repositories (`composer update --dry-run` on main's `composer.json` in a scratch folder: 167 packages, no missing repository), and the worktree's local install resolves with Keen 4 linked. Every `refactor-circus/*` package in the graph (keen, keystone, cortex, ringside, standards) has a listed repository. The only oddity is an unused `Atrium` VCS repository (Cortex 3.x no longer requires Atrium); left in place, pending owner review, rather than changing the manifest without a reproduced failure.
- **`pennantPlusSearchedTools()` moved to tests/Pest.php** for the new HistoryOff suite.
- **Cortex no longer offers the history tool**: Cortex pulls `PennantPlusServer::TOOLS`; CortexTest asserts it is absent.
- **No `redact()` to replace and no McpHooks use** in PennantPlus.
- **Local linking mirrors the Keen 4 and Keystone worktrees**; Keen 4 is inline-aliased `as 3.1.99` in the gitignored `composer.local.json` so Cortex 3.2 (`keen ^3.0`) resolves.

## Context

- Keen 4 README / UPGRADE.md "Upgrading to 4.0" (worktree `Keen--2026-12-18-1750-history-is-opt-in-per-package`).
- Sibling adoption in Polycart (`Polycart--2026-12-18-1805-keen-4-history-and-lock-refresh`) for the same pattern.

- No UI surface; no visuals.

## Standards

- architecture/configuration — New `keen.history.*` config keys
- architecture/dependencies — `refactor-circus/keen` `^4.0`
- http/routes — History route in the package API group
- testing/test-layers — Feature, mode and Cortex tests
