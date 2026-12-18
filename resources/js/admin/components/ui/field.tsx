import type { ReactNode } from 'react';
import { cn } from '../../lib/utils';

type FieldProps = {
    label: string;
    htmlFor: string;
    error?: string;
    hint?: string;
    className?: string;
    children: ReactNode;
};

/** Label + control + hint/error. Pass `aria-invalid` and `aria-describedby={`${htmlFor}-error`}` to the control. */
export function Field({ label, htmlFor, error, hint, className, children }: FieldProps) {
    return (
        <div className={cn('space-y-1.5', className)}>
            <label htmlFor={htmlFor} className="block text-sm font-semibold text-ink">
                {label}
            </label>
            {children}
            {hint && !error && <p className="text-sm text-muted">{hint}</p>}
            {error && (
                <p id={`${htmlFor}-error`} role="alert" className="text-sm font-medium text-stop-700">
                    {error}
                </p>
            )}
        </div>
    );
}
