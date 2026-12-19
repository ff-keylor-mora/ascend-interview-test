/*
 * Public page live updates. Plain TypeScript, no packages (see .claude/rules/public-page.md).
 *
 * The page is complete without JavaScript. This script only:
 *  1. polls /api/public/snapshot every 30 s while the tab is visible (304 when nothing changed),
 *  2. swaps in the server-rendered HTML of any section that changed,
 *  3. turns "Lists updated Dec 22 at 10:04 AM" into "Lists updated 5 minutes ago",
 *  4. highlights the section you are reading in the sticky link bar.
 */

type Snapshot = { etag: string; sections: Record<string, string> };

const root = document.documentElement;
const POLL_MS = Math.max(2, Number(root.getAttribute('data-poll-seconds')) || 30) * 1000;
const url = root.getAttribute('data-snapshot-url');
let etag = root.getAttribute('data-etag') ?? '';
let busy = false;

function relative(from: Date): string | null {
    const minutes = Math.round((Date.now() - from.getTime()) / 60_000);
    if (minutes < 1) return 'just now';
    if (minutes === 1) return '1 minute ago';
    if (minutes < 60) return `${minutes} minutes ago`;
    const hours = Math.round(minutes / 60);
    if (hours < 24) return hours === 1 ? '1 hour ago' : `${hours} hours ago`;
    return null; // older: keep the absolute date
}

function updateRelativeTimes(): void {
    const times = document.querySelectorAll<HTMLTimeElement>('time[data-relative]');
    for (let i = 0; i < times.length; i++) {
        const el = times[i]!;
        const text = relative(new Date(el.dateTime));
        if (text) {
            el.title = el.title || el.textContent || '';
            el.textContent = text;
        }
    }
}

async function refresh(): Promise<void> {
    if (!url || busy || document.hidden) return;
    busy = true;
    try {
        const res = await fetch(url, {
            headers: { Accept: 'application/json', 'If-None-Match': `"${etag}"` },
            cache: 'no-cache',
        });
        if (res.status !== 200) return; // 304 = nothing changed
        const data = (await res.json()) as Snapshot;
        etag = data.etag;
        const names = Object.keys(data.sections);
        for (let i = 0; i < names.length; i++) {
            const name = names[i]!;
            const el = document.querySelector(`[data-section="${name}"]`);
            const html = data.sections[name]!;
            if (el && el.innerHTML.trim() !== html.trim()) {
                el.innerHTML = html;
            }
        }
        updateRelativeTimes();
    } catch {
        // Offline or server restarting: keep showing the last data.
    } finally {
        busy = false;
    }
}

/** Mark the jump link of the section currently on screen (skipped on browsers without IntersectionObserver). */
function trackCurrentSection(): void {
    if (!('IntersectionObserver' in window)) return;
    const links = document.querySelectorAll<HTMLAnchorElement>('.jumpbar a[href^="#"]');
    const visible: Record<string, boolean> = {};
    const observer = new IntersectionObserver(
        (entries) => {
            for (let i = 0; i < entries.length; i++) {
                visible[entries[i]!.target.id] = entries[i]!.isIntersecting;
            }
            let current = '';
            for (let i = 0; i < links.length; i++) {
                const id = links[i]!.hash.slice(1);
                if (!current && visible[id]) current = id;
            }
            for (let i = 0; i < links.length; i++) {
                const link = links[i]!;
                if (link.hash.slice(1) === current) {
                    link.setAttribute('aria-current', 'true');
                    if (link.parentElement) {
                        link.parentElement.scrollLeft = link.offsetLeft - 16;
                    }
                } else {
                    link.removeAttribute('aria-current');
                }
            }
        },
        // A section counts as "current" when it crosses the upper part of the screen.
        { rootMargin: '-64px 0px -55% 0px' },
    );
    for (let i = 0; i < links.length; i++) {
        const target = document.getElementById(links[i]!.hash.slice(1));
        if (target) observer.observe(target);
    }
}

updateRelativeTimes();
trackCurrentSection();
window.setInterval(() => void refresh(), POLL_MS);
window.setInterval(updateRelativeTimes, 60_000);
document.addEventListener('visibilitychange', () => {
    if (!document.hidden) void refresh();
});
