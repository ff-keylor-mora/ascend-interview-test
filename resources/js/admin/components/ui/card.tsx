import type { ComponentProps } from 'react';
import { cn } from '../../lib/utils';

export function Card({ className, ...props }: ComponentProps<'section'>) {
    return (
        <section className={cn('rounded-xl border border-line bg-white p-4 shadow-xs sm:p-6', className)} {...props} />
    );
}

export function CardTitle({ className, ...props }: ComponentProps<'h2'>) {
    return <h2 className={cn('text-lg font-bold text-ink', className)} {...props} />;
}

export function CardDescription({ className, ...props }: ComponentProps<'p'>) {
    return <p className={cn('mt-1 text-sm text-muted', className)} {...props} />;
}
