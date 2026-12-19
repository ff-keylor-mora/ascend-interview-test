import { render, screen } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { describe, expect, it, vi } from 'vitest';
import { ListItemRow } from './ListItemRow';

const item = { id: 1, productId: 1, name: 'Rice', isActive: true };

describe('ListItemRow', () => {
    it('unchecks immediately and reports the change', async () => {
        const onToggle = vi.fn();
        render(
            <ul>
                <ListItemRow item={item} onToggle={onToggle} onRemove={vi.fn()} />
            </ul>,
        );

        await userEvent.click(screen.getByRole('checkbox', { name: 'Rice' }));

        expect(screen.getByRole('checkbox', { name: /Rice/ })).not.toBeChecked();
        expect(screen.getByText('Hidden')).toBeInTheDocument();
        expect(onToggle).toHaveBeenCalledWith(item, false, expect.any(Function));
    });

    it('goes back if the server rejects the change', async () => {
        const onToggle = vi.fn((_item, _value, revert: () => void) => revert());
        render(
            <ul>
                <ListItemRow item={item} onToggle={onToggle} onRemove={vi.fn()} />
            </ul>,
        );

        await userEvent.click(screen.getByRole('checkbox', { name: 'Rice' }));

        expect(screen.getByRole('checkbox', { name: 'Rice' })).toBeChecked();
    });
});
