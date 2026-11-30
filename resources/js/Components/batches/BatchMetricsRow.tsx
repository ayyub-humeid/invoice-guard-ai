import { AlertTriangle, CheckCircle2, FileText, TrendingUp } from 'lucide-react';
import { MetricTile } from '@/Components/batches/MetricTile';
import { symbolMoney } from '@/lib/money';
import { useTranslate } from '@/lib/useTranslate';
import type { BatchMetrics } from '@/types';

export function BatchMetricsRow({ metrics }: { metrics: BatchMetrics }) {
    const t = useTranslate();
    const progress = Math.round(metrics.progress * 100);

    return (
        <div className="mb-6 grid grid-cols-2 gap-4 md:grid-cols-4">
            <MetricTile
                icon={FileText}
                label={t('batches.metrics.invoices')}
                value={String(metrics.invoice_count)}
                tone="neutral"
            />
            <MetricTile
                icon={AlertTriangle}
                label={t('batches.metrics.flagged')}
                value={String(metrics.flagged_count)}
                tone={metrics.flagged_count > 0 ? 'warning' : 'neutral'}
            />
            <MetricTile
                icon={TrendingUp}
                label={t('batches.metrics.overcharge')}
                value={metrics.total_overcharge > 0 ? symbolMoney(metrics.total_overcharge, '₪') : '—'}
                tone={metrics.total_overcharge > 0 ? 'danger' : 'neutral'}
            />
            <MetricTile
                icon={CheckCircle2}
                label={t('batches.metrics.progress')}
                value={`${progress}%`}
                tone={progress === 100 ? 'success' : 'neutral'}
                footer={(
                    <div className="mt-2 h-1 w-full overflow-hidden rounded-full bg-border">
                        <div className="h-full bg-gold transition-all duration-500" style={{ width: `${progress}%` }} />
                    </div>
                )}
            />
        </div>
    );
}
