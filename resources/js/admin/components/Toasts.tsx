import { useEffect } from 'react';
import { Toaster } from 'sonner';
import { setToasterReady } from '../lib/toast';

export function Toasts() {
    // Child effects (Toaster subscribing) run before this one, so queued toasts are not lost.
    useEffect(() => {
        setToasterReady(true);
        return () => setToasterReady(false);
    }, []);

    return <Toaster position="top-center" richColors closeButton toastOptions={{ className: 'text-base' }} />;
}
