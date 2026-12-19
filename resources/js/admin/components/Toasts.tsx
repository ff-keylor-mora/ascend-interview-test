import { useEffect, useState } from 'react';
import { Toaster } from 'sonner';
import { setToasterReady } from '../lib/toast';

/** Seconds a toast stays on screen (paused while hovered or when the tab is hidden). */
const TOAST_DURATION_MS = 4000;

/** Below `lg` the bottom tab bar is visible, so lift the toasts above it. */
function useAboveTabBar(): boolean {
    const query = '(max-width: 1023.98px)';
    const [matches, setMatches] = useState(() => window.matchMedia(query).matches);
    useEffect(() => {
        const media = window.matchMedia(query);
        const onChange = () => setMatches(media.matches);
        media.addEventListener('change', onChange);
        return () => media.removeEventListener('change', onChange);
    }, []);
    return matches;
}

export function Toasts() {
    const aboveTabBar = useAboveTabBar();

    // Child effects (Toaster subscribing) run before this one, so queued toasts are not lost.
    useEffect(() => {
        setToasterReady(true);
        return () => setToasterReady(false);
    }, []);

    const offset = { bottom: aboveTabBar ? 88 : 24, right: 16 };

    return (
        <Toaster
            position="bottom-right"
            duration={TOAST_DURATION_MS}
            offset={offset}
            mobileOffset={{ ...offset, left: 16 }}
            richColors
            closeButton
            toastOptions={{ className: 'text-base' }}
        />
    );
}
