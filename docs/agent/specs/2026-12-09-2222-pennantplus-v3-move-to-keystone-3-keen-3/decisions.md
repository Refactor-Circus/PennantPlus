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
