import { Plus } from 'lucide-react';
import { useId, useMemo, useState, type KeyboardEvent } from 'react';
import { normalizeName, matchesSearch } from '../../lib/search';
import { cn } from '../../lib/utils';
import { Button } from '../ui/button';
import { Input } from '../ui/input';
import { ListBadge } from './ListBadge';
import type { ListKey, PickChoice, PickerProduct } from './types';

const MAX_SUGGESTIONS = 8;

type Option = { kind: 'product'; product: PickerProduct } | { kind: 'create'; name: string };

type Props = {
    products: PickerProduct[];
    currentList: ListKey;
    onPick: (choice: PickChoice) => void;
    processing?: boolean;
    error?: string;
};

/**
 * Search box over the general product list (ARIA combobox pattern).
 * Enter adds the highlighted option, an exact match, or creates a new product.
 */
export function ProductPicker({ products, currentList, onPick, processing = false, error }: Props) {
    const id = useId();
    const listboxId = `${id}-listbox`;
    const [query, setQuery] = useState('');
    const [open, setOpen] = useState(false);
    const [activeIndex, setActiveIndex] = useState(-1);

    const trimmed = query.trim();
    const exactMatch = useMemo(
        () => (trimmed === '' ? undefined : products.find((p) => normalizeName(p.name) === normalizeName(trimmed))),
        [products, trimmed],
    );
    const alreadyHere = exactMatch?.list === currentList;

    const options = useMemo<Option[]>(() => {
        if (trimmed === '') return [];
        const found = products.filter((p) => matchesSearch(p.name, trimmed));
        // Products already on this list are shown last, disabled, so the coordinator knows why.
        const matches: Option[] = [
            ...found.filter((p) => p.list !== currentList),
            ...found.filter((p) => p.list === currentList),
        ]
            .slice(0, MAX_SUGGESTIONS)
            .map((product) => ({ kind: 'product', product }));
        if (!exactMatch) {
            matches.push({ kind: 'create', name: trimmed });
        }
        return matches;
    }, [products, currentList, trimmed, exactMatch]);

    const expanded = open && options.length > 0;

    const isDisabled = (option: Option | undefined) =>
        option?.kind === 'product' && option.product.list === currentList;

    function choose(option: Option) {
        if (isDisabled(option)) return;
        onPick(option.kind === 'product' ? { productId: option.product.id } : { name: option.name });
        setQuery('');
        setActiveIndex(-1);
        setOpen(false);
    }

    function submitTyped() {
        const highlighted = activeIndex >= 0 ? options[activeIndex] : undefined;
        if (highlighted) {
            choose(highlighted);
        } else if (exactMatch && !alreadyHere) {
            choose({ kind: 'product', product: exactMatch });
        } else if (!exactMatch && trimmed !== '') {
            choose({ kind: 'create', name: trimmed });
        }
    }

    function onKeyDown(event: KeyboardEvent<HTMLInputElement>) {
        if (event.key === 'ArrowDown') {
            event.preventDefault();
            setOpen(true);
            setActiveIndex((i) => Math.min(i + 1, options.length - 1));
        } else if (event.key === 'ArrowUp') {
            event.preventDefault();
            setActiveIndex((i) => Math.max(i - 1, -1));
        } else if (event.key === 'Enter') {
            event.preventDefault();
            submitTyped();
        } else if (event.key === 'Escape') {
            setOpen(false);
            setActiveIndex(-1);
        }
    }

    const hintId = `${id}-hint`;
    const errorId = `${id}-error`;

    return (
        <div>
            <label htmlFor={`${id}-input`} className="mb-1.5 block text-sm font-semibold">
                Add a product
            </label>
            <div className="relative flex gap-2">
                <div className="relative flex-1">
                    <Input
                        id={`${id}-input`}
                        role="combobox"
                        aria-expanded={expanded}
                        aria-controls={listboxId}
                        aria-autocomplete="list"
                        aria-activedescendant={expanded && activeIndex >= 0 ? `${id}-opt-${activeIndex}` : undefined}
                        aria-describedby={error ? errorId : hintId}
                        aria-invalid={error ? true : undefined}
                        autoComplete="off"
                        placeholder="Type to search or add…"
                        value={query}
                        disabled={processing}
                        onChange={(e) => {
                            setQuery(e.target.value);
                            setOpen(true);
                            setActiveIndex(-1);
                        }}
                        onFocus={() => setOpen(true)}
                        onBlur={() => setTimeout(() => setOpen(false), 150)}
                        onKeyDown={onKeyDown}
                    />
                    <ul
                        id={listboxId}
                        role="listbox"
                        aria-label="Matching products"
                        hidden={!expanded}
                        className="absolute inset-x-0 top-full z-20 mt-1 max-h-80 overflow-y-auto rounded-lg border border-line bg-white py-1 shadow-lg"
                    >
                        {options.map((option, index) => (
                            <li
                                key={option.kind === 'product' ? option.product.id : 'create'}
                                id={`${id}-opt-${index}`}
                                role="option"
                                aria-selected={index === activeIndex}
                                aria-disabled={isDisabled(option) || undefined}
                                onMouseDown={(e) => e.preventDefault()}
                                onClick={() => choose(option)}
                                onMouseEnter={() => setActiveIndex(index)}
                                className={cn(
                                    'flex min-h-11 cursor-pointer items-center gap-2 px-3 py-2',
                                    index === activeIndex && 'bg-brand-50',
                                    isDisabled(option) && 'cursor-default text-muted',
                                )}
                            >
                                {option.kind === 'product' ? (
                                    <>
                                        <span className="min-w-0 flex-1 break-words">{option.product.name}</span>
                                        {option.product.list === currentList ? (
                                            <span className="text-xs">already on this list</span>
                                        ) : (
                                            option.product.list && (
                                                <span className="flex items-center gap-1 text-xs text-muted">
                                                    moves from <ListBadge list={option.product.list} />
                                                </span>
                                            )
                                        )}
                                    </>
                                ) : (
                                    <span className="flex items-center gap-2 font-semibold text-brand-700">
                                        <Plus className="size-5" aria-hidden />
                                        Create “{option.name}” and add
                                    </span>
                                )}
                            </li>
                        ))}
                    </ul>
                </div>
                <Button
                    onClick={submitTyped}
                    disabled={processing || trimmed === '' || alreadyHere}
                    aria-label="Add product to list"
                >
                    <Plus />
                    <span className="hidden sm:inline">Add</span>
                </Button>
            </div>
            {error ? (
                <p id={errorId} role="alert" className="mt-1.5 text-sm font-medium text-stop-700">
                    {error}
                </p>
            ) : (
                <p id={hintId} className="mt-1.5 text-sm text-muted">
                    {alreadyHere
                        ? `“${exactMatch?.name}” is already on this list.`
                        : 'New names are also saved to your Products list.'}
                </p>
            )}
        </div>
    );
}
