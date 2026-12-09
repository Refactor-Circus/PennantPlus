# Standards for PennantPlus v3: move to Keystone 3, Keen 3 and Cortex 3

From `refactor-circus/standards` (dev-main, a5b675396232) via `docs/agent/standards.index.yml`.

- **architecture/dependencies**: a package requires the sibling packages it integrates with (Standards PR #4); shared runtime only from Keystone. Keen goes in `require` because PennantPlus emits `Auditable` and registers a history rule. Cortex stays in `require-dev` because no PennantPlus code names it.
- **architecture/service-providers**: wiring stays in `PennantPlusServiceProvider::boot()`; the Keen history rule is registered there, not in `definition()`.
- **architecture/configuration**: one self-documenting `config/pennantplus.php`. The `audit` and `cortex` banners must describe what reads them (Keen, Cortex v3). Keys and defaults do not change.
- **architecture/public-api**: removing `ListPennantPlusHistoryTool` and moving `Auditable` are breaking public API changes, recorded in CHANGELOG "Breaking" and UPGRADE.md, released as a major version.
- **testing/test-layers**: behaviour is proven through public surfaces (the history route, the MCP server, the Cortex registries, composer.json), not internals.
- **testing/arch-tests**: the scan for removed Keystone 2.x APIs is an arch-style guard test.
