# Standards Feedback

Every time work has to break a standard, add a row. `/ring-master-discover-standards` reads this log, so changes to the shared standards are based on evidence.

| Date | Spec | Standard | Deviation | Why |
| --- | --- | --- | --- | --- |
| 2026-10-30 | 2026-10-29-2038-declare-screen-extensions | models/lifecycle-events, testing/arch-tests | `RefactorCircus\PennantPlus\Atrium\Data\FeatureValueRow` extends Eloquent's `Model` but is excluded by name from `tests/ArchTest.php`'s `every model fires an event for every lifecycle hook`, and is not a `{Entity}Model` in `Models/` with a table and policy. A separate arch rule asserts it is final and declares no table. | Atrium's `row.actions` row slot takes a `Model` per row, and a stored Pennant value is not one. The stand-in (after Atrium's `SettingsPanelRow`) is unsaved and read-only (`save()`, `fresh()`, `refresh()` and `delete()` throw), so it has no lifecycle to announce (D-036, D-040, D-042). |
| 2026-12-04 | (none: Atrium 2.1 suite update) | architecture/dependencies | `laravel/passport` is a hard `require`, and the API routes default to `['api', 'auth:api']` (the MCP web transport to `['auth:api']`), against "an optional integration is never in require" | User decision 2026-12-04: Passport by default with Atrium 2.1. Atrium 2.1's page signs its modules in with Passport's `laravel_token` cookie, so the API needs Passport's `api` guard to answer PennantPlus's module; a guard behind `class_exists()` would leave the API open by default |
