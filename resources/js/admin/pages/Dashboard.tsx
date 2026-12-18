import { Link } from '@inertiajs/react';
import { ChevronRight } from 'lucide-react';
import AdminLayout, { NAV_ITEMS } from '../layouts/AdminLayout';

export default function Dashboard() {
    return (
        <AdminLayout title="Welcome back" description="What would you like to update today?">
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
                                <span className="flex-1">{item.label}</span>
                                <ChevronRight className="size-5 text-muted" aria-hidden />
                            </Link>
                        </li>
                    );
                })}
            </ul>
        </AdminLayout>
    );
}
