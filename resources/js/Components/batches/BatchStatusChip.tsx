import { useTranslate } from '@/lib/useTranslate';
import { cn } from '@/lib/utils';
import type { BatchStatus } from '@/types';

const styles: Record<BatchStatus, { chip: string; dot: string }> = {
    open:         { chip: 'bg-warning-bg text-warning border-warning/20', dot: 'bg-warning' },
    under_review: { chip: 'bg-gold/10 text-gold border-gold/20', dot: 'bg-gold' },
    closed:       { chip: 'bg-success-bg text-success border-success/20', dot: 'bg-success' },
    archived:     { chip: 'badge-gray', dot: 'bg-muted' },
};

export const batchStatuses = Object.keys(styles) as BatchStatus[];

export function BatchStatusChip({ status }: { status: BatchStatus }) {
    const t = useTranslate();

    return (
        <span className={cn(
            'inline-flex shrink-0 items-center gap-1.5 rounded border px-2 py-0.5 text-xs font-medium',
            styles[status].chip,
        )}>
            <span className={cn('h-1.5 w-1.5 rounded-full', styles[status].dot)} />
            {t(`batches.status_labels.${status}`)}
        </span>
    );
}
