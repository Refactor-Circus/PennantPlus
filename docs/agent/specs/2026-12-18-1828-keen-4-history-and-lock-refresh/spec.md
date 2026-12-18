# Keen 4 history and lock refresh

## Goal
PennantPlus runs on Keen 4.0, serves its history on its own API and MCP server behind per-surface flags, and installs cleanly with a refreshed local lock.

## Acceptance criteria
1. `composer.json` requires `refactor-circus/keen` `^4.0`; the refreshed lock installs Keen 4 and `laravel/framework` satisfying `^13.46`.
2. `config/pennantplus.php` has `keen.history.routes` / `.mcp`, default `true`, coerced from env, documented in the README table.
3. With the routes flag on, `pennantplus.history.index` is at `/pennantplus/history` with the same middleware as the other routes; a guest gets 401.
4. With the routes flag off at boot, no history route is registered.
5. Tool search finds `list-pennantplus-history-tool` once while the MCP flag is the boolean `true` and PennantPlus audits; never otherwise.
6. History authorization is unchanged.
7. Cortex no longer offers the history tool.
8. The test base refuses stray HTTP requests; the without-Atrium suite boots with Keen.
9. The manifest installs: every suite dependency has a repository.
10. Docs describe the change; `openapi.json` matches a fresh export.

## Design
- Config `keen.history.{routes,mcp}` under the Auditing banner.
- `PennantPlusServiceProvider::boot()`: `loadApiRoutesFrom(fn () => Keen::historyRoutes('pennantplus'))`.
- `PennantPlusServer::createContext()`: `[ToolSearch::class => [...self::TOOLS, ...Keen::historyTools('pennantplus')]]`.
- Tests: HistoryOff suite (phpunit.xml.dist), flag cases in HistoryTest, Keen in WithoutAtriumTestCase.

## Out of scope
- Cortex picking up context-only tools.
- Release numbering.
- Pushing or publishing.

## Risks and open questions
- Cortex 3.2 requires `keen ^3.0`; the committed manifest resolves from VCS only once Keen 4 is tagged and Cortex accepts `keen ^4`.
