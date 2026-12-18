import { CircleCheck, CircleX } from 'lucide-react';
import { cn } from '../../lib/utils';
import { LIST_SHORT_LABEL, type ListKey } from './types';

export function ListBadge({ list, className }: { list: ListKey; className?: string }) {
    const Icon = list === 'need' ? CircleCheck : CircleX;
    return (
        <span
            className={cn(
                'inline-flex shrink-0 items-center gap-1 rounded-full px-2 py-0.5 text-xs font-semibold',
                list === 'need' ? 'bg-brand-100 text-brand-800' : 'bg-stop-100 text-stop-800',
                className,
            )}
        >
            <Icon className="size-3.5" aria-hidden />
            {LIST_SHORT_LABEL[list]}
        </span>
    );
}
