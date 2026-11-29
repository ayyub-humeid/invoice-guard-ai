import { cn } from '@/lib/utils';
import { useTranslate } from '@/lib/useTranslate';
import type { InvoiceStatus } from '@/types';

const styles: Partial<Record<InvoiceStatus, string>> = {
    uploaded: 'badge-gray',
    queued: 'badge-gray badge-pulse',
    extracting: 'badge-blue badge-pulse',
    extracted: 'badge-blue',
    extraction_failed: 'bg-danger-bg text-danger',
    matching: 'badge-blue badge-pulse',
    needs_review: 'bg-warning-bg text-amber-800',
    matched: 'bg-success-bg text-emerald-800',
    duplicate_suspect: 'badge-orange',
    partially_approved: 'bg-warning-bg text-amber-800',
    on_hold: 'badge-gray',
    rejected: 'bg-danger-bg text-danger',
    posted: 'bg-success-bg text-emerald-800',
};

export function StatusBadge({ status }: { status: InvoiceStatus }) {
    const t = useTranslate();

    return (
        <span
            className={cn(
                'inline-flex items-center whitespace-nowrap rounded px-2 py-0.5 text-xs font-medium',
                styles[status] ?? 'badge-gray',
            )}
        >
            {t(`invoices.status_labels.${status}`)}
        </span>
    );
}
