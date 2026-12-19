---
paths:
  - "resources/views/public/**"
  - "resources/js/public.ts"
  - "resources/css/public.css"
  - "app/Services/PublicSnapshot.php"
  - "app/Http/Controllers/Public*.php"
---

# Public page rules — fast on old phones, readable by everyone

The audience includes older people on old, small, slow phones. Every change here is judged by that.

## Hard rules

- **No frameworks or packages** in `public.ts` — plain TypeScript and DOM APIs only (ESLint blocks package imports). No React, Alpine, jQuery, date libraries…
- **Works without JavaScript.** The Blade page renders the full content from `PublicSnapshot`. JS only *refreshes* it (polling) — it never creates content the server didn't render first.
- **Same markup, one source.** Blade partials in `resources/views/public/partials/` render each section; `public.ts` replaces a section's HTML with the `html` fragments returned by `/api/public/snapshot`. Never duplicate templates in JS.
- **Budgets** (enforced by `npm run check:size` and Lighthouse CI):
  - public JS ≤ 10 KB gzip (target ≈ 2 KB), CSS ≤ 15 KB gzip, total page ≤ 100 KB
  - Lighthouse mobile: Performance ≥ 95, Accessibility ≥ 95
- No web fonts, no images except inline SVG icons, no third-party scripts, no analytics.
- **`public.css` is plain, hand-written CSS — no Tailwind.** Tailwind v4 output (`@layer`, `oklch()`) is dropped by Safari < 16.4 / Chrome < 111, i.e. the old phones we target. Use the CSS variables at the top of the file (they mirror `theme.css`), flexbox (no `gap` on flex — unsupported before Safari 14.1), and no `:has()`, `@layer`, nesting or `color-mix()`.
- `public.ts` is transpiled to ES2017 (`build.target` in `vite.config.ts`); still prefer simple loops and DOM APIs over newer built-ins.

## Layout & accessibility

- Mobile-first, must look right at **320px** wide with no horizontal scrolling; long product names wrap (`break-words`).
- Base font 18px (set on `html`); body text never below `1rem`. Line height ≥ 1.5.
- WCAG AA contrast. Use the CSS variables in `resources/css/public.css`.
- **Never color alone**: status and lists use an icon **and** a word (✓ Needed / ✗ Not needed, OPEN / CLOSED).
- Semantic HTML: one `<h1>`, sections with `<h2>`, lists as `<ul>`, schedule as a `<table>` or `<dl>` with real headers. `lang="en"`.
- Live updates announce politely: the status region uses `aria-live="polite"`; don't move focus.
- Respect `prefers-reduced-motion`.
- Times shown in 12-hour format with AM/PM ("9:00 AM"), dates as "Tue, Dec 22".
