import * as RadixDialog from '@radix-ui/react-dialog';
import { X } from 'lucide-react';
import type { ReactNode } from 'react';
import { cn } from '../../lib/utils';
import { Button } from './button';

export const Dialog = RadixDialog.Root;
export const DialogTrigger = RadixDialog.Trigger;
export const DialogClose = RadixDialog.Close;

type DialogContentProps = {
    title: string;
    description?: ReactNode;
    children?: ReactNode;
    className?: string;
};

export function DialogContent({ title, description, children, className }: DialogContentProps) {
    return (
        <RadixDialog.Portal>
            <RadixDialog.Overlay className="fixed inset-0 z-40 bg-black/40" />
            <RadixDialog.Content
                className={cn(
                    'fixed inset-x-0 bottom-0 z-50 max-h-[90dvh] overflow-y-auto rounded-t-2xl bg-white p-5 shadow-xl sm:inset-x-auto sm:top-1/2 sm:bottom-auto sm:left-1/2 sm:w-full sm:max-w-lg sm:-translate-x-1/2 sm:-translate-y-1/2 sm:rounded-2xl',
                    className,
                )}
            >
                <div className="mb-4 flex items-start justify-between gap-4">
                    <div>
                        <RadixDialog.Title className="text-lg font-bold">{title}</RadixDialog.Title>
                        {description ? (
                            <RadixDialog.Description className="mt-1 text-muted">{description}</RadixDialog.Description>
                        ) : (
                            <RadixDialog.Description className="sr-only">{title}</RadixDialog.Description>
                        )}
                    </div>
                    <RadixDialog.Close asChild>
                        <Button variant="ghost" size="icon" aria-label="Close">
                            <X />
                        </Button>
                    </RadixDialog.Close>
                </div>
                {children}
            </RadixDialog.Content>
        </RadixDialog.Portal>
    );
}

type ConfirmDialogProps = {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    title: string;
    description: ReactNode;
    confirmLabel: string;
    onConfirm: () => void;
    destructive?: boolean;
    processing?: boolean;
};

export function ConfirmDialog({
    open,
    onOpenChange,
    title,
    description,
    confirmLabel,
    onConfirm,
    destructive = false,
    processing = false,
}: ConfirmDialogProps) {
    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent title={title} description={description}>
                <div className="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                    <DialogClose asChild>
                        <Button variant="secondary">Cancel</Button>
                    </DialogClose>
                    <Button variant={destructive ? 'danger' : 'primary'} onClick={onConfirm} disabled={processing}>
                        {confirmLabel}
                    </Button>
                </div>
            </DialogContent>
        </Dialog>
    );
}
