# Upgrade Guide

## Upgrading to 4.0 from 3.x

PennantPlus 4.0 builds on Keystone 4.0 and Keen 4.0. Keen 4 no longer adds a history route or tool to other packages: PennantPlus serves its own.

1. **Upgrade the suite together.** `composer require refactor-circus/pennantplus:^4.0` brings `refactor-circus/keystone` `^4.0` and `refactor-circus/keen` `^4.0` (with Cortex, require `refactor-circus/cortex:^4.0` too); follow Keen's upgrade guide for the host (drop `routes`, `mcp` and `except` from a published `config/keen.php`).
2. **History flags.** `GET /pennantplus/history` (`pennantplus.history.index`) and `list-pennantplus-history-tool` keep their path, names and ability and are on by default. Turn either off with `pennantplus.keen.history.routes` / `pennantplus.keen.history.mcp` (`PENNANTPLUS_KEEN_HISTORY_ROUTES`, `PENNANTPLUS_KEEN_HISTORY_MCP`); only the boolean `true` serves. Add the `keen` section to a published `config/pennantplus.php`, and re-run `php artisan route:cache`.
3. **Cortex agents keep the history tool.** Cortex 4 reads the tools `PennantPlusServer`'s context serves, so agents see `pennantplus__list-pennantplus-history-tool` while `pennantplus.keen.history.mcp` is on.

## Upgrading to 3.0 from 2.x

PennantPlus 3.0 builds on Keystone 3.0, Keen 3.0 and Cortex 3.0. Keystone 3.0 keeps only generic helpers: the audit seams moved to Keen, which now serves every package's history, and the Cortex wiring moved to Cortex, which now offers every package's MCP server on its own. Flag behaviour, the JSON API's own routes, the other MCP tools, the Actions, the events, the `pennantplus` driver and the `FeatureGate` are unchanged, and so are stored feature values.

### 1. Require the suite at 3.0 together

```bash
composer require refactor-circus/pennantplus:^3.0 refactor-circus/keystone:^3.0 refactor-circus/keen:^3.0
php artisan migrate
```

PennantPlus 3.0 requires `refactor-circus/keystone` `^3.0` and `refactor-circus/keen` `^3.0`. Keen is no longer optional, so run its migrations (`php artisan migrate`) before the first flag change: Keen records every change PennantPlus makes. They share Keystone, so upgrade in lockstep: every other Refactor Circus package you use (Cortex `^3.0`, for one) must move to its release on Keystone 3.0 in the same step. If you cached your routes, run `php artisan route:cache` again.

### 2. History is served by Keen

Keen now serves PennantPlus's history in place of Keystone:

- `GET pennantplus/history` keeps its path, its route name (`pennantplus.history.index`) and PennantPlus's `routes.middleware`.
- The MCP tool keeps its name, `list-pennantplus-history-tool`, on the PennantPlus server. Keen adds it there.
- Both ask the same ability as before: `pennantplus.abilities.history`, by default `pennantplus.audit.view`. PennantPlus registers the rule with Keen (`Keen::authorizeHistory('pennantplus', ...)`), so your readers keep their access. Keen 3.0 is stricter only for packages without a rule of their own, which PennantPlus is not: you do not need Keen's `keen.entries.view` or a `viewAuditLog` Gate ability to read PennantPlus's history.
- While `pennantplus.audit.enabled` is off, the tool is not offered and the route answers 404. Keen's `keen.history.*` keys can also turn package history off (see Keen's README).

Before, the route answered 404 until Keen was installed; Keen is always installed now, so a user with the ability gets the history. The 404 message for a missing audit log is now Keen's ("No audit log is available."), and `openapi.json` and the client document `GET /history` from Keen's controller.

### 3. Listeners that type-check `Auditable`

`FeatureValueUpdatedActionEvent` now implements `RefactorCircus\Keen\Audit\Contracts\Auditable`. `RefactorCircus\Keystone\Audit\Contracts\Auditable` is gone from Keystone 3.0, with no alias. If your code checks `instanceof` against it, or type-hints it, switch the import:

```php
// before
use RefactorCircus\Keystone\Audit\Contracts\Auditable;
// after
use RefactorCircus\Keen\Audit\Contracts\Auditable;
```

The event's audit entry is unchanged: no subject, and `feature`, `scope` and `value` as context.

### 4. `ListPennantPlusHistoryTool` is gone

`RefactorCircus\PennantPlus\Mcp\Tools\ListPennantPlusHistoryTool` is deleted, and `PennantPlusServer::TOOLS` lists 9 tools, without the history tool. MCP clients and agents calling `list-pennantplus-history-tool` reach Keen's tool under the same name. If you registered the class yourself, or listed it from `PennantPlusServer::TOOLS`, drop it.

### 5. Cortex picks the server up on its own

With Cortex 3.0 installed, Cortex offers the PennantPlus MCP server and its tools to its agents by itself. PennantPlus no longer calls Cortex, and `composer.json` no longer suggests it. The `pennantplus.cortex` section still decides what Cortex takes, with the same keys and defaults: `enabled` (`PENNANTPLUS_CORTEX_ENABLED`), `server`, `tools` and `tags`. Keep the section in a published `config/pennantplus.php`; without it, Cortex offers everything under the default names. A server or tool name you registered with Cortex yourself still wins. Cortex 3.0 offers the tools to its agents as `pennantplus__{tool}` (`pennantplus__check-feature-tool`), so use those names wherever Cortex asks for a registered tool (an agent's tool list, `GET /cortex/tools`); `pennantplus.cortex.tools` and published description overrides keep the bare names, and the PennantPlus MCP server's own tool names are unchanged.

### 6. `routes.middleware` must be a list of strings

Keystone 3.0 reads `pennantplus.routes.middleware` only when it is a list of strings, such as `['api', 'auth:sanctum']`. 2.x cast a single string or a keyed array to an array; 3.0 ignores any other value and applies the default `['api', 'auth:api']`, with no error. Check a published `config/pennantplus.php` that sets it.

### Nothing else changes

Config keys and defaults, the API's own paths and payloads, the other MCP tool names, the abilities, the events and the stored values are as in 2.1.
