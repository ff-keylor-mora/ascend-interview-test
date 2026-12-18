---
paths:
  - "tests/**"
  - "**/*.test.ts"
  - "**/*.test.tsx"
---

# Testing rules

- **Every backend change ships with Pest tests.** Services → `tests/Unit` (they may use the database; `RefreshDatabase` is applied to Unit and Feature). HTTP behaviour → `tests/Feature`.
- Use Pest syntax (`it()`, `expect()`), not PHPUnit classes. Use `describe()` to group by behaviour.
- Use model factories (`Product::factory()`) — don't hand-build rows with `DB::table`.
- **Time-dependent tests freeze time** with `$this->travelTo(CarbonImmutable::parse('2026-12-22 10:00', 'America/New_York'))`, and cover a non-UTC pantry timezone. Never rely on the real clock.
- Admin feature tests log in with the `actingAsAdmin()` helper from `tests/Pest.php`.
- Assert Inertia pages with `->assertInertia(fn (AssertableInertia $page) => …)`.
- Import tests use the fixtures in `tests/Fixtures/` (CSV and XLSX).
- React components with logic get a Vitest test next to them (`*.test.tsx`), using Testing Library queries by role/label — not by class names.
- E2E (Playwright, `tests/e2e/`) covers the coordinator's main journeys and the public page at 320px. Keep them few and stable; prefer `getByRole`/`getByLabel`.
- CI requires ≥ 80% PHP line coverage (`pest --coverage --min=80`).
