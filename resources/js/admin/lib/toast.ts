import { toast } from 'sonner';
import type { Toast } from '../types';

/*
 * Server flash toasts can arrive before <Toaster> has mounted (Inertia fires the
 * initial `flash` event right after boot), so queue them until it's ready.
 */
let ready = false;
const queue: Toast[] = [];

function emit(t: Toast): void {
    if (t.type === 'error') {
        toast.error(t.message);
    } else if (t.type === 'info') {
        toast.info(t.message);
    } else {
        toast.success(t.message);
    }
}

export function showToast(t: Toast | undefined): void {
    if (!t) return;
    if (ready) {
        emit(t);
    } else {
        queue.push(t);
    }
}

export function setToasterReady(isReady: boolean): void {
    ready = isReady;
    if (ready) {
        queue.splice(0).forEach(emit);
    }
}
