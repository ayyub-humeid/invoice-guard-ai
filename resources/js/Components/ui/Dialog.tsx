import * as React from 'react';
import { cn } from '@/lib/utils';

/* ── Dialog overlay + container ── */

interface DialogProps {
    open: boolean;
    onClose: () => void;
    children: React.ReactNode;
}

function Dialog({ open, onClose, children }: DialogProps) {
    React.useEffect(() => {
        if (!open) return;
        const handleEsc = (e: KeyboardEvent) => {
            if (e.key === 'Escape') onClose();
        };
        document.addEventListener('keydown', handleEsc);
        return () => document.removeEventListener('keydown', handleEsc);
    }, [open, onClose]);

    if (!open) return null;

    return (
        <div className="fixed inset-0 z-50 flex items-center justify-center">
            {/* Backdrop */}
            <div
                className="fixed inset-0 bg-primary/40 transition-opacity duration-150"
                onClick={onClose}
            />
            {/* Content */}
            <div className="relative z-50 w-full max-w-lg">{children}</div>
        </div>
    );
}

/* ── DialogContent ── */

function DialogContent({
    className,
    children,
    ...props
}: React.HTMLAttributes<HTMLDivElement>) {
    return (
        <div
            className={cn(
                'rounded-lg border border-border bg-surface-raised p-6 shadow-sm',
                className,
            )}
            {...props}
        >
            {children}
        </div>
    );
}

/* ── DialogHeader ── */

function DialogHeader({
    className,
    ...props
}: React.HTMLAttributes<HTMLDivElement>) {
    return (
        <div
            className={cn('mb-4 space-y-1.5', className)}
            {...props}
        />
    );
}

/* ── DialogTitle ── */

function DialogTitle({
    className,
    ...props
}: React.HTMLAttributes<HTMLHeadingElement>) {
    return (
        <h2
            className={cn('text-lg font-semibold text-primary', className)}
            {...props}
        />
    );
}

/* ── DialogFooter ── */

function DialogFooter({
    className,
    ...props
}: React.HTMLAttributes<HTMLDivElement>) {
    return (
        <div
            className={cn(
                'mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-start',
                className,
            )}
            {...props}
        />
    );
}

export { Dialog, DialogContent, DialogHeader, DialogTitle, DialogFooter };
