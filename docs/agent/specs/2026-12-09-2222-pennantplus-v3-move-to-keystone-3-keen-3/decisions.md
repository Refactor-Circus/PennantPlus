# Decisions

## D-007: How do tests run with Keen installed?
- Choice: The base `tests/TestCase.php` loads `KeenServiceProvider` and Keen's migrations. Tests where query counts or the query log matter turn auditing off (`pennantplus.audit.enabled` false): `tests/Feature/PerformanceTest.php`, `tests/Feature/GlobalAwareDatabaseDriverTest.php`, and `tests/Feature/ActionTransactionTest.php` if Keen's writes trip its `DB::listen` failure injection. No runtime guards in `src/` (no `app()->bound()` checks, no `NullAuditTrail` binding).
- Rationale: the user's suite-wide decision; Keen is a hard `require`, so PennantPlus code can rely on it being present.
- Date: 2026-12-09
- Raised by: spec review (cross-package consistency)

## D-008: Whose permission guards PennantPlus's history?
- Choice: PennantPlus's own. It keeps its rule and registers it with `Keen::authorizeHistory('pennantplus', ...)` in `boot()`. The rule asks `FeatureFlagManager::allows($user, 'history')`, which resolves `pennantplus.abilities.history`, by default `pennantplus.audit.view`. PennantPlus declares that ability itself in `Support/Authorization/PennantPlusAbilities.php`; it is not Keen's `keen.entries.view`.
- Rationale: the user's suite-wide decision that every package has its own history permission. PennantPlus already complies; criteria 4 and 9 stand.
- Date: 2026-12-09
- Raised by: spec review (cross-package consistency)

## D-009: Commit the WorkbenchServiceProvider change (Scramble reads Keystone's resources by reflection) with this job?
- Choice: Commit it with group 1; the file joins group 1's file list.
- Rationale: user chose the recommendation: workbench-only, keeps openapi.json the same whether Keystone is symlinked or installed in vendor/.
- Date: 2026-12-09
- Raised by: build (group 1)

## D-010: Route tests that pick a package's routes by name prefix count Keen's `{key}.history.index`; how should they tell them apart?
- Choice: A route is PennantPlus's when its controller class is under `RefactorCircus\PennantPlus\`, not when its name starts with `pennantplus.`. No hard-coded exclusion of Keen's route.
- Rationale: user asked for the root fix across the suite: Keen (and any later hook) registers routes in a package's group, so name prefixes no longer mean ownership.
- Date: 2026-12-09
- Raised by: build (Atrium group 1, applied suite-wide)

## D-011: Cortex 3 now namespaces pulled package tools as `{key}__{tool}` (Cortex D-014); what changes here?
- Choice: Cortex tests and docs use the namespaced names; the package's own tool names are unchanged.
- Rationale: user chose namespacing in Cortex to end 8 cross-package name collisions
- Date: 2026-12-09
- Raised by: Cortex rework (D-014)

## D-012: tests/Cortex was not in any phpunit test suite, so `composer test` and CI never ran it; fix it here?
- Choice: Add a `Cortex` test suite (tests/Cortex) to phpunit.xml.dist, as Impex, Roster, Polycart and Showroom have. `composer test` now runs 211 tests (8 Cortex).
- Rationale: a Cortex test was already broken unnoticed; the assistant fixed it as a root fix while applying Cortex D-014.
- Date: 2026-12-09
- Raised by: Cortex rework follow-up
