import { Link } from '@inertiajs/react';
import { CheckCircle2, Package } from 'lucide-react';
import { Button } from '@/Components/ui/Button';
import { useTranslate } from '@/lib/useTranslate';
import type { LineStatus } from '@/types';

interface Props {
    invoiceId: number;
    statuses: LineStatus[];
    canReceive: boolean;
}

/** Shown once every line is approved, held or rejected. */
export function ReviewSummary({ invoiceId, statuses, canReceive }: Props) {
    const t = useTranslate();
    const count = (status: LineStatus) => statuses.filter((s) => s === status).length;
    const approved = count('approved');
    const held = count('held');
    const rejected = count('rejected');

    if (statuses.length === 0 || approved + held + rejected < statuses.length) return null;

    return (
        <div className="rounded-lg border border-success/30 bg-success-bg p-5">
            <h3 className="mb-3 flex items-center gap-2 text-base font-bold text-success">
                <CheckCircle2 className="h-5 w-5" />
                {t('review.summary_title')}
            </h3>
            <div className="flex items-center gap-6 text-sm">
                {approved > 0 && (
                    <span className="font-medium text-success">
                        {t('review.summary_approved', { count: approved })}
                    </span>
                )}
                {held > 0 && (
                    <span className="font-medium text-secondary">{t('review.summary_held', { count: held })}</span>
                )}
                {rejected > 0 && (
                    <span className="font-medium text-danger">
                        {t('review.summary_rejected', { count: rejected })}
                    </span>
                )}
            </div>
            <div className="mt-4 flex items-center gap-3">
                {canReceive && (
                    <Link href={`/invoices/${invoiceId}/receive`}>
                        <Button variant="outline" size="sm">
                            <Package className="h-4 w-4" />
                            {t('review.go_to_receiving')}
                        </Button>
                    </Link>
                )}
                <Link href="/inventory">
                    <Button variant="outline" size="sm">{t('review.go_to_inventory')}</Button>
                </Link>
            </div>
        </div>
    );
}
