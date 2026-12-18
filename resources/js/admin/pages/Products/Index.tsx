import { useForm } from '@inertiajs/react';
import { Plus, Search } from 'lucide-react';
import { useMemo, useRef, useState, type FormEvent } from 'react';
import { ListBadge } from '../../components/lists/ListBadge';
import type { ListKey } from '../../components/lists/types';
import { ImportDialog } from '../../components/products/ImportDialog';
import { ProductRow, type ProductRowData } from '../../components/products/ProductRow';
import { Button } from '../../components/ui/button';
import { Card } from '../../components/ui/card';
import { Input } from '../../components/ui/input';
import AdminLayout from '../../layouts/AdminLayout';
import { matchesSearch } from '../../lib/search';

type Props = { products: (ProductRowData & { list: ListKey | null })[] };

export default function ProductsIndex({ products }: Props) {
    const form = useForm({ name: '' });
    const inputRef = useRef<HTMLInputElement>(null);
    const [filter, setFilter] = useState('');

    const visible = useMemo(() => products.filter((p) => matchesSearch(p.name, filter)), [products, filter]);

    function add(event: FormEvent) {
        event.preventDefault();
        form.post('/admin/products', {
            preserveScroll: true,
            onSuccess: () => {
                form.reset();
                inputRef.current?.focus();
            },
        });
    }

    return (
        <AdminLayout
            title="Products"
            description="All the products you might ask for. Pick from this list on the “need” pages."
            actions={<ImportDialog />}
        >
            <Card className="mb-4">
                <form onSubmit={add} noValidate>
                    <label htmlFor="new-product" className="mb-1.5 block text-sm font-semibold">
                        Add a product
                    </label>
                    <div className="flex gap-2">
                        <Input
                            id="new-product"
                            ref={inputRef}
                            placeholder="e.g. Canned tuna"
                            autoComplete="off"
                            value={form.data.name}
                            onChange={(e) => form.setData('name', e.target.value)}
                            aria-invalid={form.errors.name ? true : undefined}
                            aria-describedby={form.errors.name ? 'new-product-error' : undefined}
                        />
                        <Button type="submit" disabled={form.processing || form.data.name.trim() === ''}>
                            <Plus /> Add
                        </Button>
                    </div>
                    {form.errors.name && (
                        <p id="new-product-error" role="alert" className="mt-1.5 text-sm font-medium text-stop-700">
                            {form.errors.name}
                        </p>
                    )}
                </form>
            </Card>

            <Card className="p-0 sm:p-0">
                <div className="flex flex-wrap items-center gap-2 border-b border-line p-3">
                    <h2 className="mr-auto font-bold">
                        {products.length} {products.length === 1 ? 'product' : 'products'}
                    </h2>
                    {products.length > 5 && (
                        <div className="relative w-full sm:w-64">
                            <Search className="pointer-events-none absolute top-1/2 left-3 size-5 -translate-y-1/2 text-muted" />
                            <label htmlFor="filter" className="sr-only">
                                Search products
                            </label>
                            <Input
                                id="filter"
                                type="search"
                                placeholder="Search…"
                                className="pl-10"
                                value={filter}
                                onChange={(e) => setFilter(e.target.value)}
                            />
                        </div>
                    )}
                </div>
                {products.length === 0 ? (
                    <p className="p-6 text-center text-muted">
                        No products yet. Add one above or import a spreadsheet.
                    </p>
                ) : visible.length === 0 ? (
                    <p className="p-6 text-center text-muted">No products match “{filter}”.</p>
                ) : (
                    <ul className="divide-y divide-line">
                        {visible.map((product) => (
                            <ProductRow
                                key={product.id}
                                product={product}
                                badge={product.list ? <ListBadge list={product.list} /> : undefined}
                            />
                        ))}
                    </ul>
                )}
            </Card>
        </AdminLayout>
    );
}
