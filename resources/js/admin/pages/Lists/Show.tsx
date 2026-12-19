import { Link, router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import { ListManager } from '../../components/lists/ListManager';
import type { ListItemData, ListKey, PickChoice, PickerProduct } from '../../components/lists/types';
import AdminLayout from '../../layouts/AdminLayout';

type Props = {
    list: { key: ListKey; title: string; otherTitle: string; otherPath: string };
    items: ListItemData[];
    products: PickerProduct[];
};

export default function ListShow({ list, items, products }: Props) {
    const { props } = usePage<{ errors: Record<string, string> }>();
    const [processing, setProcessing] = useState(false);
    const options = { preserveScroll: true, onStart: () => setProcessing(true), onFinish: () => setProcessing(false) };

    function add(choice: PickChoice) {
        const data = 'productId' in choice ? { product_id: choice.productId } : { name: choice.name };
        router.post(`/admin/lists/${list.key}/items`, data, options);
    }

    function toggle(item: ListItemData, isActive: boolean, revert: () => void) {
        router.patch(
            `/admin/list-items/${item.id}`,
            { is_active: isActive },
            { preserveScroll: true, onError: revert, onCancel: revert },
        );
    }

    function remove(item: ListItemData) {
        router.delete(`/admin/list-items/${item.id}`, { preserveScroll: true });
    }

    return (
        <AdminLayout
            title={list.title}
            description={
                <>
                    Shown on the public page. Adding a product that is on{' '}
                    <Link href={list.otherPath} className="font-semibold text-brand-700 underline underline-offset-2">
                        {list.otherTitle}
                    </Link>{' '}
                    moves it here.
                </>
            }
        >
            <ListManager
                listKey={list.key}
                items={items}
                products={products}
                onAdd={add}
                onToggle={toggle}
                onRemove={remove}
                processing={processing}
                error={props.errors.name ?? props.errors.product_id}
            />
        </AdminLayout>
    );
}
