export type ListKey = 'need' | 'dont_need';

export type PickerProduct = { id: number; name: string; list: ListKey | null };

export type ListItemData = { id: number; productId: number; name: string; isActive: boolean };

export type PickChoice = { productId: number } | { name: string };

export const LIST_SHORT_LABEL: Record<ListKey, string> = {
    need: 'Need',
    dont_need: 'Don’t need',
};
