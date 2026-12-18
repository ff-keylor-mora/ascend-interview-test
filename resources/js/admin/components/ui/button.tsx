import { cva, type VariantProps } from 'class-variance-authority';
import type { ComponentProps } from 'react';
import { cn } from '../../lib/utils';

export const buttonVariants = cva(
    'inline-flex shrink-0 cursor-pointer items-center justify-center gap-2 rounded-lg font-semibold whitespace-nowrap transition-colors disabled:pointer-events-none disabled:opacity-50 [&_svg]:size-5 [&_svg]:shrink-0',
    {
        variants: {
            variant: {
                primary: 'bg-brand-700 text-white hover:bg-brand-800 active:bg-brand-900',
                secondary: 'border border-line bg-white text-ink hover:bg-stone-50 active:bg-stone-100',
                ghost: 'text-ink hover:bg-stone-100 active:bg-stone-200',
                danger: 'bg-stop-700 text-white hover:bg-stop-800',
                'danger-ghost': 'text-stop-700 hover:bg-stop-50',
            },
            size: {
                md: 'min-h-11 px-4 text-base',
                sm: 'min-h-9 px-3 text-sm',
                icon: 'size-11',
            },
        },
        defaultVariants: { variant: 'primary', size: 'md' },
    },
);

type ButtonProps = ComponentProps<'button'> & VariantProps<typeof buttonVariants>;

export function Button({ className, variant, size, type = 'button', ...props }: ButtonProps) {
    return <button type={type} className={cn(buttonVariants({ variant, size }), className)} {...props} />;
}
