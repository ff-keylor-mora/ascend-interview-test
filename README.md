# Food Pantry Platform

A small web app for a food pantry:

- **Admin area** (`/admin`): the coordinator manages a product catalog, a **"What we need"** list, a **"What we don't need"** list, the weekly **opening schedule** (with date overrides), and pantry info / announcements.
- **Public page** (`/`): anyone can see whether the pantry is **open now**, today's closing time, this week's schedule and both lists. It updates by itself every 30 seconds and is built to load fast on old, small phones.

> v1 is a prototype that runs **locally** with Docker. Public hosting is a later phase.

## Requirements

- Docker (Docker Desktop, OrbStack or Colima) with Compose v2 — `docker compose version`
- `make` (preinstalled on macOS/Linux; on Windows use WSL2)
- No local PHP, Composer or Node needed.

## Quick start

```sh
git clone https://github.com/ff-keylor-mora/ascend-interview-test.git food-pantry
cd food-pantry
make setup     # builds the image, installs deps, creates .env + SQLite DB with demo data
make up        # starts the app (and Vite hot reload)
```

| URL | What |
|---|---|
| http://localhost:8000 | Public page |
| http://localhost:8000/admin | Admin (demo login below) |

**Demo login** (from `.env.example`): `coordinator@pantry.local` / `pantry-demo-2026`

`make setup` loads demo content (products, both lists, a weekly schedule, one special date and an announcement) so every screen has something to show. The first `make e2e` downloads the Playwright image (~2 GB).

### Change the admin password

```sh
make hash-password            # prompts for a password, prints a hash
# paste it into .env as ADMIN_PASSWORD_HASH='…'  (keep the single quotes)
```

## Everyday commands

Run `make help` for the full list.

| Command | What it does |
|---|---|
| `make up` / `make down` | Start / stop the containers |
| `make test` | Pest (PHP) + Vitest (React) tests |
| `make lint` | Pint, Larastan, ESLint, Prettier, TypeScript — same checks as CI |
| `make fix` | Auto-format PHP and TS |
| `make e2e` | Playwright end-to-end tests (mobile 320px + desktop) on an **isolated** app at http://localhost:8001 with its own database (`database/e2e.sqlite`) — your dev data is never touched. Report: `playwright-report/index.html` |
| `make lighthouse` | Lighthouse CI (mobile) on the e2e app; fails below 95 Performance / Accessibility or above 100 KB |
| `make size` | Public page bundle budget (JS ≤ 10 KB, CSS ≤ 15 KB gzip) |
| `make fresh` | Reset the database with demo data (**deletes data**) |
| `make backup` | Copy the SQLite DB to `database/backups/` |
| `make preview` | Serve built assets without Vite — use this to open the site from a phone on your Wi-Fi at `http://<your-LAN-IP>:8000` |
| `make artisan cmd="…"` | Any artisan command |

## Tech stack

Laravel 13 (PHP 8.4) · SQLite · Inertia v3 + React 19 + TypeScript + Tailwind v4 (admin) · Blade + plain CSS + a < 1 KB script (public page) · Pest · Vitest · Playwright · Lighthouse CI · Docker.

### How "real time" works

The public page is rendered on the server and is complete without JavaScript. A tiny script asks `/api/public/snapshot` every 30 seconds (only while the tab is visible). The server answers **304 Not Modified** unless something changed — an edit in the admin, or the pantry opening/closing — and then returns the changed sections as ready-made HTML. No WebSockets or extra servers needed.

See [CLAUDE.md](CLAUDE.md) for architecture, data rules and conventions, and [`.claude/rules/`](.claude/rules) for area-specific rules. Claude Code reads these automatically; humans should too.

## CI

Every PR runs [`.github/workflows/ci.yml`](.github/workflows/ci.yml):

1. **Backend** — Pint, Larastan (level 6), Pest with ≥ 80% coverage
2. **Frontend** — ESLint, Prettier, `tsc`, Vitest, production build + public bundle size budget
3. **Docker** — the image builds from a clean checkout and serves the app
4. **E2E** — Playwright (320px + desktop) and Lighthouse CI (mobile Performance & Accessibility ≥ 95)

## Troubleshooting

- **`docker compose: unknown command`** — the Makefile falls back to `docker-compose`; or install the Compose v2 plugin.
- **Colima users**: Colima only shares folders listed in its `mounts` (default: your home folder). If containers see an empty project, add the repo's parent folder to the profile's mounts or use Docker Desktop.
- **Port 8000 or 5173 already in use** — `APP_PORT=8080 make up` (and/or `VITE_PORT`).
- **Page has no styles / "Vite manifest not found"** — run `make up` (starts Vite) or `make preview` (builds assets).
- **Permission errors on Linux** — the containers run as your user (`HOST_UID`/`HOST_GID`); if old root-owned files remain, `sudo chown -R $USER .`.
