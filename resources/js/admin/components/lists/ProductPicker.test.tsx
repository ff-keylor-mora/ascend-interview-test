import { render, screen } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { describe, expect, it, vi } from 'vitest';
import { ProductPicker } from './ProductPicker';
import type { PickerProduct } from './types';

const products: PickerProduct[] = [
    { id: 1, name: 'Rice', list: null },
    { id: 2, name: 'Brown rice', list: 'dont_need' },
    { id: 3, name: 'Pasta', list: 'need' },
];

function setup() {
    const onPick = vi.fn();
    render(<ProductPicker products={products} currentList="need" onPick={onPick} />);
    return { onPick, input: screen.getByRole('combobox', { name: 'Add a product' }), user: userEvent.setup() };
}

describe('ProductPicker', () => {
    it('suggests matching products that are not already on this list', async () => {
        const { input, user } = setup();
        await user.type(input, 'ri');

        const options = screen.getAllByRole('option');
        expect(options.map((o) => o.textContent)).toEqual([
            'Rice',
            'Brown ricemoves from Don’t need',
            'Create “ri” and add',
        ]);
    });

    it('shows products already on this list as disabled', async () => {
        const { input, onPick, user } = setup();
        await user.type(input, 'pas');

        const pasta = screen.getByRole('option', { name: /Pasta/ });
        expect(pasta).toHaveAttribute('aria-disabled', 'true');
        expect(pasta).toHaveTextContent('already on this list');

        await user.click(pasta);
        expect(onPick).not.toHaveBeenCalled();
    });

    it('blocks adding an exact name that is already on this list', async () => {
        const { input, onPick, user } = setup();
        await user.type(input, 'pasta{Enter}');

        expect(screen.getByText('“Pasta” is already on this list.')).toBeInTheDocument();
        expect(screen.getByRole('button', { name: 'Add product to list' })).toBeDisabled();
        expect(onPick).not.toHaveBeenCalled();
    });

    it('adds an existing product on Enter when the typed name matches exactly (any case)', async () => {
        const { input, onPick, user } = setup();
        await user.type(input, 'RICE{Enter}');

        expect(onPick).toHaveBeenCalledWith({ productId: 1 });
        expect(input).toHaveValue('');
    });

    it('creates a new product when nothing matches', async () => {
        const { input, onPick, user } = setup();
        await user.type(input, 'Baby formula{Enter}');

        expect(onPick).toHaveBeenCalledWith({ name: 'Baby formula' });
    });

    it('lets the coordinator pick with the arrow keys', async () => {
        const { input, onPick, user } = setup();
        await user.type(input, 'rice');
        await user.keyboard('{ArrowDown}{ArrowDown}{Enter}');

        expect(onPick).toHaveBeenCalledWith({ productId: 2 });
    });

    it('picks an option with a tap', async () => {
        const { input, onPick, user } = setup();
        await user.type(input, 'brown');
        await user.click(screen.getByRole('option', { name: /Brown rice/ }));

        expect(onPick).toHaveBeenCalledWith({ productId: 2 });
    });
});
