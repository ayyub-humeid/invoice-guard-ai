import { Link } from '@inertiajs/react';
import { ArrowRight, FileText } from 'lucide-react';
import { BatchStatusChip } from '@/Components/batches/BatchStatusChip';
import { useTranslate } from '@/lib/useTranslate';
import type { Batch } from '@/types';

export function BatchCard({ batch }: { batch: Batch }) {
    const t = useTranslate();

    return (
        <Link
            href={`/batches/${batch.id}`}
            className="group block rounded-lg border border-border bg-surface-raised p-5 transition-all duration-150 hover:border-gold/40 hover:shadow-sm"
        >
            <div className="mb-3 flex items-start justify-between gap-3">
                <div className="min-w-0 flex-1">
                    <h3 className="truncate text-base font-bold text-primary transition-colors group-hover:text-gold">
                        {batch.name}
                    </h3>
                    {batch.description && (
                        <p className="mt-0.5 line-clamp-2 text-xs text-secondary">{batch.description}</p>
                    )}
                </div>
                <BatchStatusChip status={batch.status} />
            </div>

            <div className="mb-3 flex items-center gap-4 text-xs text-secondary">
                <span className="flex items-center gap-1.5">
                    <FileText className="h-3.5 w-3.5 text-muted" />
                    {t('batches.invoice_count', { count: batch.invoices_count ?? 0 })}
                </span>
                {batch.vendor && <span className="truncate text-muted">· {batch.vendor.name}</span>}
            </div>

            <div className="flex items-center justify-between border-t border-border pt-3">
                <span className="text-xs text-muted">{batch.creator?.name ?? '—'}</span>
                <span className="flex items-center gap-1 text-xs text-gold transition-all group-hover:gap-2">
                    {t('batches.view_batch')}
                    <ArrowRight className="h-3 w-3 rtl:rotate-180" />
                </span>
            </div>
        </Link>
    );
}
