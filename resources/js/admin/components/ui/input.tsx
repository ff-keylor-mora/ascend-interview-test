import type { ComponentProps } from 'react';
import { cn } from '../../lib/utils';

export const inputClass =
    'block min-h-11 w-full rounded-lg border border-stone-300 bg-white px-3 text-base text-ink placeholder:text-stone-400 focus:border-brand-600 focus:ring-2 focus:ring-brand-200 focus:outline-none aria-invalid:border-stop-700 disabled:bg-stone-100';

export function Input({ className, ...props }: ComponentProps<'input'>) {
    return <input className={cn(inputClass, className)} {...props} />;
}

export function Textarea({ className, ...props }: ComponentProps<'textarea'>) {
    return <textarea className={cn(inputClass, 'min-h-24 py-2', className)} {...props} />;
}

export function Select({ className, ...props }: ComponentProps<'select'>) {
    return <select className={cn(inputClass, 'pr-8', className)} {...props} />;
}
