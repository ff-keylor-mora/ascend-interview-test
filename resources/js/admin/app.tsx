import { createInertiaApp, router } from '@inertiajs/react';
import type { ComponentType } from 'react';
import { createRoot } from 'react-dom/client';
import { showToast } from './lib/toast';

type PageModule = { default: ComponentType };

const pages = import.meta.glob<PageModule>('./pages/**/*.tsx', { eager: true });

// Server-side flash toasts: Inertia::flash('toast', ['type' => 'success', 'message' => '…'])
router.on('flash', (event) => showToast(event.detail.flash.toast));

void createInertiaApp({
    title: (title) => (title ? `${title} · Pantry Admin` : 'Pantry Admin'),
    resolve: (name) => {
        const page = pages[`./pages/${name}.tsx`];
        if (!page) {
            throw new Error(`Admin page not found: ${name}`);
        }
        return page;
    },
    setup({ el, App, props }) {
        createRoot(el).render(<App {...props} />);
    },
    progress: { color: '#166534', delay: 150 },
});
