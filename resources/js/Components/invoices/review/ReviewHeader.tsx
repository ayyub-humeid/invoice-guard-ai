import { usePage } from '@inertiajs/react';
import { formatCalendarDate } from '@/lib/date';
import type { PageProps } from '@/types';
import { AlertTriangle, CheckCircle2 } from 'lucide-react';
import { Button } from '@/Components/ui/Button';
import { formatAmount } from '@/lib/money';
import { useTranslate } from '@/lib/useTranslate';
import type { Invoice, Vendor } from '@/types';

interface Props {
    invoice: Invoice;
    vendor: Vendor | null;
    currency: string;
    totalOvercharge: number;
    allPricesMatch: boolean;
    canApprove: boolean;
    onApproveAll: () => void;
    bulkPending?: boolean;
    bulkError?: string | null;
}

/** Invoice identity and the verdict: how much is over contract, or that all prices match. */
export function ReviewHeader({
    invoice, vendor, currency, totalOvercharge, allPricesMatch, canApprove, onApproveAll,
    bulkPending = false, bulkError = null,
}: Props) {
    const t = useTranslate();
    const { locale } = usePage<PageProps>().props;

    return (
        <div className="rounded-lg border border-border bg-surface-raised p-5">
            <div className="flex items-start justify-between gap-4">
                <div className="space-y-1">
                    <div className="flex flex-wrap items-center gap-3">
                        <h2 className="text-base font-bold text-primary">{vendor?.name ?? '—'}</h2>
                        <span dir="ltr" className="text-sm text-secondary">#{invoice.invoice_number ?? '—'}</span>
                        <span className="text-sm text-muted">{invoice.invoice_date ? formatCalendarDate(invoice.invoice_date, locale) : '—'}</span>
                    </div>

                    {/* The variance badge is the loudest element on the screen. */}
                    {totalOvercharge > 0 ? (
                        <div className="mt-2 inline-flex items-center gap-2 rounded-md border border-warning/30 bg-warning-bg px-4 py-2">
                            <AlertTriangle className="h-5 w-5 text-warning" />
                            <span className="text-lg font-bold text-warning">
                                {t('review.needs_review_badge', { currency, amount: formatAmount(totalOvercharge) })}
                            </span>
                        </div>
                    ) : allPricesMatch ? (
                        <div className="mt-2 inline-flex items-center gap-2 rounded-md border border-success/30 bg-success-bg px-4 py-2">
                            <CheckCircle2 className="h-5 w-5 text-success" />
                            <span className="font-bold text-success">{t('review.all_prices_match')}</span>
                        </div>
                    ) : null}
                </div>

                {canApprove && (
                    <Button onClick={onApproveAll} className="shrink-0" disabled={bulkPending}>
                        <CheckCircle2 className="h-4 w-4" />
                        {t('review.approve_all_matched')}
                    </Button>
                )}
            </div>
            {bulkError && (
                <div
                    role="alert"
                    className="mt-3 rounded border border-destructive/40 bg-destructive/10 px-3 py-2 text-sm text-destructive"
                >
                    {bulkError}
                </div>
            )}
        </div>
    );
}
