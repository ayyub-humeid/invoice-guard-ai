import { Link } from '@inertiajs/react';
import { money } from '@/lib/money';
import { useTranslate } from '@/lib/useTranslate';
import type { Batch, BatchMetrics } from '@/types';

interface Props {
    batch: Batch & { metrics: BatchMetrics };
    currency: string;
}

export function SelectedBatchSummary({ batch, currency }: Props) {
    const t = useTranslate();
    const { metrics } = batch;

    return (
        <>
            {batch.description && <p className="text-sm text-secondary">{batch.description}</p>}
            {batch.notes && (
                <p className="mt-1 max-w-[70ch] whitespace-pre-line text-sm text-secondary">
                    {t('batches.notes')}: {batch.notes}
                </p>
            )}
            <p className="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-secondary">
                <span>{t('batches.invoice_count', { count: metrics.invoice_count })}</span>
                {metrics.flagged_count > 0 && (
                    <span>{t('invoices.lines_to_check', { count: metrics.flagged_count })}</span>
                )}
                {metrics.total_overcharge > 0 && (
                    <span className="rounded bg-warning-bg px-2 py-0.5 font-bold text-amber-800">
                        {t('invoices.variance_over', { amount: money(metrics.total_overcharge, currency) })}
                    </span>
                )}
                <Link href={`/batches/${batch.id}`} className="text-primary underline decoration-gold underline-offset-4">
                    {t('invoices.open_batch')}
                </Link>
            </p>
        </>
    );
}
