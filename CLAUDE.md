# Food Pantry Platform

A pantry coordinator publishes **"What we need" / "What we don't need"** lists and the pantry's **opening schedule** from a password-protected admin area. The community reads them on a public page that refreshes by itself and must load fast on old, small phones.

v1 is a **local-only prototype**. Public hosting, extra languages, product categories and an "urgent" flag are out of scope; don't add them unless asked.

## Stack

| Layer | Tech |
|---|---|
| Backend | PHP 8.4, Laravel 13, SQLite (`database/database.sqlite`) |
| Admin UI | Inertia v3 + React 19 + TypeScript (strict) + Tailwind v4 — `resources/js/admin/` |
| Public page | Server-rendered Blade + plain CSS + one tiny framework-free script — `resources/views/public/`, `resources/css/public.css`, `resources/js/public.ts` |
| Tests | Pest (PHP), Vitest + Testing Library (admin React), Playwright (e2e) |
| Quality | Pint, Larastan (level 6), ESLint, Prettier, `tsc` |
| Runtime | Docker (`compose.yaml`), driven by the `Makefile` |

## Commands — always through `make`

PHP, Composer and Node run **inside Docker**. Never call `php`, `composer` or `npm` on the host.

```sh
make setup          # first time: deps, .env, DB + seed, assets
make up             # app on :8000 + Vite hot reload on :5173
make down
make test           # Pest + Vitest
make test-php args="--filter=ListItem"   # pass extra args
make lint           # Pint, Larastan, ESLint, Prettier, tsc (same as CI)
make fix            # auto-format everything
make e2e            # Playwright (320px + desktop) on an isolated app :8001 with its own DB
make lighthouse     # Lighthouse CI mobile budgets on the e2e app
make size           # public JS/CSS gzip budget
make fresh          # reset DEV DB + seed (destroys data; ask the user first)
make artisan cmd="make:migration add_x"  # any artisan command
make shell          # bash inside the container
```

## Folder map

```
app/
  Http/Controllers/Admin/   thin controllers for the admin (Inertia responses)
  Http/Controllers/         PublicController, PublicSnapshotController
  Http/Requests/            Form Requests — all validation lives here
  Http/Middleware/          EnsureAdmin
  Models/                   Product, ListItem, WeeklyShift, ScheduleOverride, OverrideShift, Setting
  Services/                 business logic (ScheduleResolver, PantryStatus, ProductImporter, PublicSnapshot, ListManager)
  Support/                  small pure helpers (ProductName, PantryList enum)
resources/js/admin/
  pages/                    one file per Inertia page (name = route component)
  components/ui/            shared primitives (Button, Input, Dialog…)
  components/               feature components (ListManager, ShiftEditor…)
  layouts/AdminLayout.tsx
resources/js/public.ts      public live-update script (no imports from packages!)
resources/views/public/     public Blade page + partials
tests/Unit, tests/Feature   Pest
tests/e2e                   Playwright
```

## Data rules (do not break these)

- **The two lists are exclusive.** `list_items.product_id` is unique, so a product is on at most one list. Moving a product to the other list *updates* the row; never insert a second one. Use `App\Services\ListManager`.
- **Product names are deduplicated** case/space-insensitively through `App\Support\ProductName::normalize()` and the unique `products.normalized_name` column. Every path that creates or renames a product (manual add, list "create & add", import) must go through it.
- **Deleting a product removes it from the lists** (FK `cascadeOnDelete`). Don't soft-delete.
- **Unchecking** a list item sets `is_active = false`: it stays in the admin list but is hidden from the public page.
- **Time is always the pantry's timezone** (`Setting` `timezone`). Compute open/closed and "today" only in `App\Services\PantryStatus` / `ScheduleResolver`, never in the browser and never with `now()` in UTC.
- **Public data has one source:** `App\Services\PublicSnapshot`. The Blade page and `/api/public/snapshot` both render from it. Any content change bumps `content_version` (model observer), which invalidates the cache and the ETag.
- **Admin credentials** come from `.env` (`ADMIN_EMAIL`, `ADMIN_PASSWORD_HASH`), read through `config('admin.*')`. Never hardcode or log them.

## Conventions

- Detailed rules live in `.claude/rules/` — read the one for the area you touch:
  `backend.md`, `admin-frontend.md`, `public-page.md`, `testing.md`.
- English only for UI text.
- Keep controllers thin: validate in a Form Request, act in a Service, return an Inertia response or redirect with a flash toast (`Inertia::flash('toast', [...])`).

## Definition of done

1. `make lint` passes.
2. `make test` passes, and new behaviour has tests (see `.claude/rules/testing.md`).
3. If you touched the public page: it still works with JavaScript disabled, has no horizontal scroll at 320px, and `npm run build && npm run check:size` stays within budget.
4. Docs updated (`README.md`, this file or a rule) when a command or convention changes.
