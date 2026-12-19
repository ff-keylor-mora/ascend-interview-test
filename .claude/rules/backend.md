---
paths:
  - "app/**/*.php"
  - "routes/**/*.php"
  - "database/**/*.php"
  - "config/**/*.php"
---

# Backend rules (Laravel)

- Every PHP file starts with `declare(strict_types=1);` (Pint enforces it).
- **Controllers are thin**: type-hint a Form Request, call a Service, return an Inertia response or `back()`/`redirect()` with a flash toast. No queries with business rules inside controllers.
- **Validation lives in Form Requests** in `app/Http/Requests/` (`Admin\…Request`). Use `prepareForValidation()` to normalize input (trim, `ProductName::display()`).
- **Business logic lives in `app/Services/`**, one class per responsibility, resolved through the container (constructor injection). Services must be testable without HTTP.
- Wrap multi-row writes in `DB::transaction()`.
- **Models**: declare `$fillable`, `casts()`, and typed relations with generics in PHPDoc, e.g. `@return BelongsTo<Product, $this>`. No business logic in models beyond scopes and accessors.
- **Migrations**: add DB-level guarantees (unique indexes, foreign keys with `cascadeOnDelete`) instead of relying only on validation. Never edit a migration that is already on `master`; add a new one.
- **Time**: never call `now()` for pantry logic. Use `PantryStatus`/`ScheduleResolver`, which work in the pantry timezone from `Setting::timezone()`.
- **Settings**: read/write through `App\Models\Setting` helpers, never raw queries on the `settings` table.
- **Content changes** must bump `content_version` (handled by `ContentObserver`). If you add a new model that affects the public page, register the observer for it in `AppServiceProvider`.
- Routes: admin routes go in the `admin.` name prefix group behind the `admin` middleware. Use named routes everywhere.
- Larastan must pass at level 6 — add generics/array shapes rather than `@phpstan-ignore`.
