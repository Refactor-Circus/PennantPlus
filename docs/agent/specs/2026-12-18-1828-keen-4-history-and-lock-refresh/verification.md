# Verification: Keen 4 history and lock refresh

Date: 2026-12-18 · Result: PASS

| Check | Result | Detail |
| --- | --- | --- |
| Criterion 1: `composer | pass | tests/Feature/ComposerTest.php "it requires no suite package but keystone and keen"; composer.local.lock: keen 4.0.0, keystone 3.0.4, laravel/framework v13.48.0 |
| Criterion 2: `config/pennantplus | pass | config/pennantplus.php; tests/Feature/ConfigTest.php (green) |
| Criterion 3: With the routes flag on, `pennantplus | pass | tests/Feature/HistoryTest.php "it serves the history at the same path and route name as 2.x", "it registers its history route in its own API group", "it asks a guest to sign in" |
| Criterion 4: With the routes flag off at boot, no history route is registered | pass | tests/HistoryOff/HistoryOffTest.php "it registers no history route while pennantplus.keen.history.routes is off" |
| Criterion 5: Tool search finds `list-pennantplus-history-tool` once while the MCP f | pass | tests/Feature/HistoryTest.php "it offers the history tool through tool search while PennantPlus audits", "it offers the history tool only while pennantplus.keen.history.mcp is the boolean true" (false, 'true', 1, null), "it adds the history tool once however often the context is built", "it offers no history tool and answers the route with 404 while auditing is off"; tests/HistoryOff "it offers no history tool ..." |
| Criterion 6: History authorization is unchanged | pass | tests/Feature/HistoryTest.php "it refuses a user without the history ability", "it lists a flag value change to a user with the history ability"; tests/Feature/AuthorizationTest.php history.index datasets |
| Criterion 7: Cortex no longer offers the history tool | pass | tests/Cortex/CortexTest.php (asserts `pennantplus__list-pennantplus-history-tool` absent) |
| Criterion 8: The test base refuses stray HTTP requests; the without-Atrium suite bo | pass | tests/TestCase.php setUp `Http::preventStrayRequests()`; tests/WithoutAtrium (7 green) |
| Criterion 9: The manifest installs: every suite dependency has a repository | pass | dry-run resolve of the committed manifest (167 packages); local `composer update` in the worktree |
| Criterion 10: Docs describe the change; `openapi | pass | tests/Unit/DocumentationTest.php, tests/OpenApi (green); README, AGENTS.md, UPGRADE.md, CHANGELOG.md, boost skill |
| Tasks | pass | all boxes ticked |
| Full gate | pass | `composer test` exit 0 (PHPStan, Pint, type coverage 100%, 219 tests (1 pre-existing skip: client npm deps not installed) + 7 without-Atrium) |
| Standards drift | pass | `vendor/bin/ringside check` exit 0 |

## Notes
- Local install only: the committed manifest needs Keen 4 tagged and a Cortex release that accepts `keen ^4`.
- The reported "private dependency with no repository" install failure did not reproduce; see shape.md Decisions.
