# References

- Keystone v3 job: `/Users/jay/Projects/packages/Keystone--2026-12-09-1718-keystone-v3-keep-only-generic-helpers` (Keystone #21): `UPGRADE.md`, `CHANGELOG.md` "Unreleased".
- Keen v3 job: `/Users/jay/Projects/packages/Keen--2026-12-09-1728-keen-v3-own-audit-and-serve-every-packag` (Keen #15): `UPGRADE.md` "Steps for packages"; `src/Keen.php` (`authorizeHistory()`, `audits()`), `src/Facades/Keen.php`, `src/Audit/Contracts/Auditable.php`.
- Cortex v3 job: `/Users/jay/Projects/packages/Cortex--2026-12-09-1729-cortex-v3-pull-suite-packages-audit-thro` (Cortex #24): `UPGRADE.md` "Suite packages"; `src/Facades/Cortex.php` (`packages()->for($package)`); its `tests/TestCase.php` boots `KeenServiceProvider` and loads Keen's migrations (the pattern to copy).
- Standards PR #4 rewrites `architecture/dependencies` for the new direction (packages require the siblings they integrate with).
- Previous PennantPlus spec: `docs/agent/specs/2026-11-23-0943-pennantplus-v2-api-and-mcp-only`.
