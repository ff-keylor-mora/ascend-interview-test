import { Trash2 } from 'lucide-react';
import { useState } from 'react';
import { cn } from '../../lib/utils';
import { Button } from '../ui/button';
import { Checkbox } from '../ui/checkbox';
import type { ListItemData } from './types';

type Props = {
    item: ListItemData;
    /** Call `revert` if the server rejects the change. */
    onToggle: (item: ListItemData, isActive: boolean, revert: () => void) => void;
    onRemove: (item: ListItemData) => void;
};

export function ListItemRow({ item, onToggle, onRemove }: Props) {
    const checkboxId = `item-${item.id}`;
    // Optimistic: the checkbox reacts immediately, even on a slow phone connection.
    const [checked, setChecked] = useState(item.isActive);
    return (
        <li className={cn('flex min-h-14 items-center gap-1 py-1 pr-1 pl-3', !checked && 'bg-stone-50')}>
            <Checkbox
                id={checkboxId}
                checked={checked}
                onChange={(e) => {
                    const next = e.target.checked;
                    setChecked(next);
                    onToggle(item, next, () => setChecked(!next));
                }}
                aria-describedby={checked ? undefined : `${checkboxId}-hidden`}
            />
            <label htmlFor={checkboxId} className="flex min-h-11 min-w-0 flex-1 cursor-pointer items-center gap-2 pl-2">
                <span className={cn('break-words', !checked && 'text-muted line-through')}>{item.name}</span>
                {!checked && (
                    <span
                        id={`${checkboxId}-hidden`}
                        className="shrink-0 rounded-full bg-stone-200 px-2 py-0.5 text-xs font-semibold text-muted"
                    >
                        Hidden
                    </span>
                )}
            </label>
            <Button
                variant="danger-ghost"
                size="icon"
                aria-label={`Remove ${item.name} from this list`}
                onClick={() => onRemove(item)}
            >
                <Trash2 />
            </Button>
        </li>
    );
}
