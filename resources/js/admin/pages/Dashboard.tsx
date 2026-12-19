import { Link } from '@inertiajs/react';
import { ChevronRight, CircleCheck, Clock, Megaphone } from 'lucide-react';
import { Card } from '../components/ui/card';
import AdminLayout, { NAV_ITEMS } from '../layouts/AdminLayout';
import { cn } from '../lib/utils';

type Props = {
    status: { isOpen: boolean; headline: string; detail: string };
    counts: { need: number; dontNeed: number; products: number };
    announcement: string | null;
};

export default function Dashboard({ status, counts, announcement }: Props) {
    const countFor: Record<string, string> = {
        '/admin/needs': `${counts.need} shown`,
        '/admin/dont-need': `${counts.dontNeed} shown`,
        '/admin/products': `${counts.products} total`,
    };

    return (
        <AdminLayout title="Welcome back" description="What would you like to update today?">
            <Card
                className={cn(
                    'mb-4 flex items-center gap-3 border-2',
                    status.isOpen ? 'border-brand-600 bg-brand-50' : 'border-stone-300',
                )}
            >
                {status.isOpen ? (
                    <CircleCheck className="size-9 shrink-0 text-brand-700" aria-hidden />
                ) : (
                    <Clock className="size-9 shrink-0 text-muted" aria-hidden />
                )}
                <div>
                    <p className="text-lg font-bold">{status.headline}</p>
                    <p className="text-muted">{status.detail}</p>
                </div>
            </Card>

            {announcement && (
                <Link
                    href="/admin/settings"
                    className="mb-4 flex items-start gap-3 rounded-xl border border-notice-200 bg-notice-50 p-4 text-notice-900"
                >
                    <Megaphone className="mt-0.5 size-5 shrink-0" aria-hidden />
                    <span>
                        <span className="font-semibold">Announcement is on:</span> {announcement}
                    </span>
                </Link>
            )}

            <ul className="grid gap-3 sm:grid-cols-2">
                {NAV_ITEMS.map((item) => {
                    const Icon = item.icon;
                    return (
                        <li key={item.href}>
                            <Link
                                href={item.href}
                                className="flex min-h-16 items-center gap-3 rounded-xl border border-line bg-white p-4 font-semibold shadow-xs hover:border-brand-600"
                            >
                                <Icon className="size-7 text-brand-700" aria-hidden />
                                <span className="flex-1">
                                    {item.label}
                                    {countFor[item.href] && (
                                        <span className="block text-sm font-normal text-muted">
                                            {countFor[item.href]}
                                        </span>
                                    )}
                                </span>
                                <ChevronRight className="size-5 text-muted" aria-hidden />
                            </Link>
                        </li>
                    );
                })}
            </ul>
        </AdminLayout>
    );
}
