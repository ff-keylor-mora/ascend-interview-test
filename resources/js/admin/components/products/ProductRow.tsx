import { router, useForm } from '@inertiajs/react';
import { Check, Pencil, Trash2, X } from 'lucide-react';
import { useState, type FormEvent, type ReactNode } from 'react';
import { Button } from '../ui/button';
import { ConfirmDialog } from '../ui/dialog';
import { Input } from '../ui/input';

export type ProductRowData = { id: number; name: string };

type Props = { product: ProductRowData; badge?: ReactNode };

export function ProductRow({ product, badge }: Props) {
    const [editing, setEditing] = useState(false);
    const [confirming, setConfirming] = useState(false);
    const [deleting, setDeleting] = useState(false);
    const form = useForm({ name: product.name });
    const inputId = `product-${product.id}-name`;

    function save(event: FormEvent) {
        event.preventDefault();
        form.put(`/admin/products/${product.id}`, {
            preserveScroll: true,
            onSuccess: () => setEditing(false),
        });
    }

    function remove() {
        setDeleting(true);
        router.delete(`/admin/products/${product.id}`, {
            preserveScroll: true,
            onFinish: () => {
                setDeleting(false);
                setConfirming(false);
            },
        });
    }

    if (editing) {
        return (
            <li className="px-3 py-2">
                <form onSubmit={save} className="flex items-start gap-1">
                    <div className="flex-1">
                        <label htmlFor={inputId} className="sr-only">
                            Product name
                        </label>
                        <Input
                            id={inputId}
                            autoFocus
                            value={form.data.name}
                            onChange={(e) => form.setData('name', e.target.value)}
                            onKeyDown={(e) => e.key === 'Escape' && setEditing(false)}
                            aria-invalid={form.errors.name ? true : undefined}
                            aria-describedby={form.errors.name ? `${inputId}-error` : undefined}
                        />
                        {form.errors.name && (
                            <p id={`${inputId}-error`} role="alert" className="mt-1 text-sm font-medium text-stop-700">
                                {form.errors.name}
                            </p>
                        )}
                    </div>
                    <Button type="submit" size="icon" aria-label="Save name" disabled={form.processing}>
                        <Check />
                    </Button>
                    <Button
                        variant="ghost"
                        size="icon"
                        aria-label="Cancel editing"
                        onClick={() => {
                            form.reset();
                            form.clearErrors();
                            setEditing(false);
                        }}
                    >
                        <X />
                    </Button>
                </form>
            </li>
        );
    }

    return (
        <li className="flex min-h-14 items-center gap-1 py-1 pr-1 pl-3">
            <span className="min-w-0 flex-1 break-words">{product.name}</span>
            {badge}
            <Button variant="ghost" size="icon" aria-label={`Rename ${product.name}`} onClick={() => setEditing(true)}>
                <Pencil />
            </Button>
            <Button
                variant="danger-ghost"
                size="icon"
                aria-label={`Delete ${product.name}`}
                onClick={() => setConfirming(true)}
            >
                <Trash2 />
            </Button>
            <ConfirmDialog
                open={confirming}
                onOpenChange={setConfirming}
                title={`Delete “${product.name}”?`}
                description="It will also be removed from the “What we need” and “What we don’t need” lists. This can’t be undone."
                confirmLabel="Delete product"
                destructive
                processing={deleting}
                onConfirm={remove}
            />
        </li>
    );
}
