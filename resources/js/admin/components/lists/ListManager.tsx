import { Card } from '../ui/card';
import { ListItemRow } from './ListItemRow';
import { ProductPicker } from './ProductPicker';
import type { ListItemData, ListKey, PickChoice, PickerProduct } from './types';

type Props = {
    listKey: ListKey;
    items: ListItemData[];
    products: PickerProduct[];
    onAdd: (choice: PickChoice) => void;
    onToggle: (item: ListItemData, isActive: boolean, revert: () => void) => void;
    onRemove: (item: ListItemData) => void;
    processing?: boolean;
    error?: string;
};

/** Shared by “What we need” and “What we don’t need”. Pure UI: the page wires the requests. */
export function ListManager({ listKey, items, products, onAdd, onToggle, onRemove, processing, error }: Props) {
    const shown = items.filter((i) => i.isActive).length;
    const hidden = items.length - shown;

    return (
        <>
            <Card className="mb-4">
                <ProductPicker
                    products={products}
                    currentList={listKey}
                    onPick={onAdd}
                    processing={processing}
                    error={error}
                />
            </Card>

            <Card className="p-0 sm:p-0">
                <div className="border-b border-line p-3">
                    <h2 className="font-bold">
                        {shown} shown on the public page
                        {hidden > 0 && <span className="font-normal text-muted"> · {hidden} hidden</span>}
                    </h2>
                    {items.length > 0 && (
                        <p className="text-sm text-muted">Uncheck a product to hide it without removing it.</p>
                    )}
                </div>
                {items.length === 0 ? (
                    <p className="p-6 text-center text-muted">This list is empty. Search above to add products.</p>
                ) : (
                    <ul className="divide-y divide-line" aria-label="Products on this list">
                        {items.map((item) => (
                            <ListItemRow
                                key={`${item.id}-${item.isActive}`}
                                item={item}
                                onToggle={onToggle}
                                onRemove={onRemove}
                            />
                        ))}
                    </ul>
                )}
            </Card>
        </>
    );
}
