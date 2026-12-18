import type { ComponentProps } from 'react';
import { cn } from '../../lib/utils';

export function Checkbox({ className, ...props }: Omit<ComponentProps<'input'>, 'type'>) {
    return (
        <input
            type="checkbox"
            className={cn('size-6 shrink-0 cursor-pointer rounded accent-brand-700', className)}
            {...props}
        />
    );
}
