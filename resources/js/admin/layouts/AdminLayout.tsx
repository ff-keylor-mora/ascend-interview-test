import { Head, Link, router, usePage } from '@inertiajs/react';
import {
    CalendarClock,
    CircleCheck,
    CircleX,
    ExternalLink,
    LogOut,
    Package,
    Settings,
    type LucideIcon,
} from 'lucide-react';
import type { ReactNode } from 'react';
import { Toasts } from '../components/Toasts';
import { Button } from '../components/ui/button';
import { cn } from '../lib/utils';

type NavItem = { href: string; label: string; short: string; icon: LucideIcon };

export const NAV_ITEMS: NavItem[] = [
    { href: '/admin/needs', label: 'What we need', short: 'Need', icon: CircleCheck },
    { href: '/admin/dont-need', label: "What we don't need", short: "Don't need", icon: CircleX },
    { href: '/admin/products', label: 'Products', short: 'Products', icon: Package },
    { href: '/admin/schedule', label: 'Schedule', short: 'Schedule', icon: CalendarClock },
    { href: '/admin/settings', label: 'Settings', short: 'Settings', icon: Settings },
];

type Props = {
    title: string;
    description?: ReactNode;
    actions?: ReactNode;
    children: ReactNode;
};

export default function AdminLayout({ title, description, actions, children }: Props) {
    const { url, props } = usePage();
    const isActive = (href: string) => url === href || url.startsWith(`${href}/`) || url.startsWith(`${href}?`);

    return (
        <>
            <Head title={title} />
            <Toasts />
            <a
                href="#main"
                className="sr-only z-50 rounded bg-white p-2 focus:not-sr-only focus:fixed focus:top-2 focus:left-2"
            >
                Skip to content
            </a>

            <header className="sticky top-0 z-30 border-b border-line bg-white/95 backdrop-blur">
                <div className="mx-auto flex h-14 max-w-5xl items-center gap-2 px-4">
                    <Link href="/admin" className="mr-auto flex min-h-11 items-center gap-2 font-bold text-brand-800">
                        <span aria-hidden className="text-xl">
                            🥫
                        </span>
                        <span className="truncate">{props.appName}</span>
                    </Link>
                    <nav aria-label="Main" className="hidden items-center gap-1 lg:flex">
                        {NAV_ITEMS.map((item) => (
                            <Link
                                key={item.href}
                                href={item.href}
                                aria-current={isActive(item.href) ? 'page' : undefined}
                                className={cn(
                                    'rounded-lg px-3 py-2 text-sm font-semibold text-muted hover:bg-stone-100 hover:text-ink',
                                    isActive(item.href) && 'bg-brand-50 text-brand-800',
                                )}
                            >
                                {item.label}
                            </Link>
                        ))}
                    </nav>
                    <a
                        href="/"
                        target="_blank"
                        rel="noreferrer"
                        className="flex min-h-11 items-center gap-1 rounded-lg px-2 text-sm font-semibold text-brand-700 hover:bg-brand-50"
                    >
                        <ExternalLink className="size-4" aria-hidden />
                        <span className="hidden sm:inline">Public page</span>
                        <span className="sr-only sm:hidden">Open public page</span>
                    </a>
                    <Button
                        variant="ghost"
                        size="icon"
                        aria-label="Log out"
                        onClick={() => router.post('/admin/logout')}
                    >
                        <LogOut />
                    </Button>
                </div>
            </header>

            <main id="main" className="mx-auto max-w-3xl px-4 pt-5 pb-28 lg:pb-12">
                <div className="mb-5 flex flex-wrap items-end justify-between gap-3">
                    <div className="min-w-0">
                        <h1 className="text-2xl font-bold tracking-tight">{title}</h1>
                        {description && <p className="mt-1 text-muted">{description}</p>}
                    </div>
                    {actions && <div className="flex flex-wrap gap-2">{actions}</div>}
                </div>
                {children}
            </main>

            {/* Bottom tab bar on phones and tablets */}
            <nav
                aria-label="Main"
                className="fixed inset-x-0 bottom-0 z-30 border-t border-line bg-white pb-[env(safe-area-inset-bottom)] lg:hidden"
            >
                <ul className="mx-auto grid max-w-lg grid-cols-5">
                    {NAV_ITEMS.map((item) => {
                        const Icon = item.icon;
                        const active = isActive(item.href);
                        return (
                            <li key={item.href}>
                                <Link
                                    href={item.href}
                                    aria-current={active ? 'page' : undefined}
                                    className={cn(
                                        'flex min-h-16 flex-col items-center justify-center gap-0.5 px-1 text-center text-[0.7rem] leading-tight font-semibold text-muted',
                                        active && 'text-brand-800',
                                    )}
                                >
                                    <Icon className={cn('size-6', active && 'fill-brand-100')} aria-hidden />
                                    {item.short}
                                </Link>
                            </li>
                        );
                    })}
                </ul>
            </nav>
        </>
    );
}
