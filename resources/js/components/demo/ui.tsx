import { cn } from '@/lib/utils';
import { type ComponentProps, type PropsWithChildren, type ReactNode } from 'react';

/** Small shared pieces for the dark farm screens. */

export function Panel({ className, ...props }: ComponentProps<'section'>) {
    return <section className={cn('border-bone/12 bg-bone/[.045] min-w-0 rounded-2xl border p-4 sm:p-5', className)} {...props} />;
}

export function PanelTitle({ className, ...props }: ComponentProps<'h2'>) {
    return <h2 className={cn('text-base font-semibold', className)} {...props} />;
}

export function Fact({ label, children, note }: PropsWithChildren<{ label: string; note?: ReactNode }>) {
    return (
        <div>
            <dt className="text-bone/70 text-[13px]">{label}</dt>
            <dd className="mt-0.5 text-[15px]">
                {children}
                {note && <span className="text-bone/70 block text-[13px]">{note}</span>}
            </dd>
        </div>
    );
}

export function StatusBadge({ status, label }: { status: string; label: string }) {
    return (
        <span
            className={cn(
                'inline-flex items-center rounded-full px-2.5 py-1 text-[13px] font-medium whitespace-nowrap',
                status === 'ready' ? 'bg-tech text-forest' : 'bg-bone/10 text-bone',
            )}
        >
            {label}
        </span>
    );
}

export function ProgressBar({ percent, label, className }: { percent: number; label: string; className?: string }) {
    return (
        <div
            role="progressbar"
            aria-label={label}
            aria-valuenow={percent}
            aria-valuemin={0}
            aria-valuemax={100}
            className={cn('bg-bone/15 h-2 overflow-hidden rounded-full', className)}
        >
            <div className="bg-tech h-full rounded-full" style={{ width: `${percent}%` }} />
        </div>
    );
}

const BUTTON = 'inline-flex min-h-11 items-center justify-center gap-2 rounded-full px-5 text-[15px] font-semibold disabled:opacity-60';

export const primaryButton = cn(BUTTON, 'bg-tech text-forest hover:bg-[#cfdd52]');
export const secondaryButton = cn(BUTTON, 'border-bone/35 text-bone hover:border-bone border');

// 16px text: anything smaller makes iOS zoom the page when a field is focused.
export const field =
    'border-bone/25 bg-forest-deep text-bone min-h-11 w-full rounded-xl border px-3.5 py-2.5 text-base [color-scheme:dark] disabled:opacity-60 aria-invalid:border-amber';

interface FieldProps {
    id: string;
    label: string;
    hint?: ReactNode;
    error?: string;
}

/** Label, hint and error around a control. The control sets its own aria-describedby with describedBy(). */
export function Field({ id, label, hint, error, children }: PropsWithChildren<FieldProps>) {
    return (
        <div className="min-w-0">
            <label htmlFor={id} className="mb-1.5 block text-[15px] font-medium">
                {label}
            </label>
            {children}
            {hint && (
                <p id={`${id}-hint`} className="text-bone/70 mt-1.5 text-sm">
                    {hint}
                </p>
            )}
            <FieldError id={`${id}-error`} message={error} />
        </div>
    );
}

export function FieldError({ id, message }: { id?: string; message?: string }) {
    return message ? (
        <p id={id} role="alert" className="text-amber mt-1.5 text-sm">
            {message}
        </p>
    ) : null;
}

export function describedBy(id: string, error?: string) {
    return { 'aria-invalid': Boolean(error), 'aria-describedby': error ? `${id}-error` : `${id}-hint` };
}
