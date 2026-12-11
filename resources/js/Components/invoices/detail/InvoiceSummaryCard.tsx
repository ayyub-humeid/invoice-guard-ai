import { usePage } from '@inertiajs/react';
import { useCanWrite } from '@/lib/useCanWrite';
import { formatCalendarDate } from '@/lib/date';
import type { PageProps } from '@/types';
import { Link, router } from '@inertiajs/react';
import { AlertTriangle, FileText, RotateCcw } from 'lucide-react';
import { reviewableStatuses } from '@/Components/invoices/status';
import { StatusBadge } from '@/Components/invoices/StatusBadge';
import { Button } from '@/Components/ui/Button';
import { money } from '@/lib/money';
import { useTranslate } from '@/lib/useTranslate';
import { cn } from '@/lib/utils';
import type { Invoice, InvoiceStatus } from '@/types';

interface Props {
    invoice: Invoice;
    status: InvoiceStatus;
    highlight: boolean;
}

/** Header facts of one invoice with its next action and duplicate warning. */
export function InvoiceSummaryCard({ invoice, status, highlight }: Props) {
    const t = useTranslate();
    const canWrite = useCanWrite();
    const { locale } = usePage<PageProps>().props;

    const facts = [
        [t('invoices.vendor'), invoice.vendor?.name ?? '—'],
        [t('invoices.invoice_number'), invoice.invoice_number ?? '—'],
        [t('invoices.invoice_date'), invoice.invoice_date ? formatCalendarDate(invoice.invoice_date, locale) : '—'],
        [t('invoices.total'), invoice.total_amount > 0 ? money(invoice.total_amount, invoice.currency) : '—'],
    ];

    return (
        <div className={cn(
            'mb-6 rounded-lg border border-border bg-surface-raised p-6 transition-all',
            highlight && 'status-changed',
        )}>
            <div className="flex flex-col gap-4 md:flex-row md:items-start md:justify-between">
                <div className="space-y-2">
                    <div className="flex items-center gap-3">
                        <h2 className="text-lg font-bold text-primary">
                            <FileText className="me-2 inline h-5 w-5 text-muted" />
                            <bdi dir="ltr">{invoice.original_filename ?? t('invoices.filename')}</bdi>
                        </h2>
                        <StatusBadge status={status} />
                    </div>
                    <div className="grid grid-cols-2 gap-x-8 gap-y-2 text-sm md:grid-cols-4">
                        {facts.map(([label, value]) => (
                            <div key={label}>
                                <span className="block text-xs text-muted">{label}</span>
                                <span className="font-medium text-primary">{value}</span>
                            </div>
                        ))}
                    </div>
                </div>
                <div className="flex shrink-0 gap-2">
                    {canWrite && status === 'extraction_failed' && (
                        <Button
                            variant="outline"
                            onClick={() => router.post(`/invoices/${invoice.id}/retry`, {}, { preserveScroll: true })}
                        >
                            <RotateCcw className="h-4 w-4" />
                            {t('invoices.retry')}
                        </Button>
                    )}
                    {reviewableStatuses.includes(status) && (
                        <Button onClick={() => router.visit(`/invoices/${invoice.id}/review`)}>
                            {t('invoices.review')}
                        </Button>
                    )}
                </div>
            </div>

            {status === 'duplicate_suspect' && invoice.duplicate_of && (
                <div className="mt-4 flex items-center gap-3 rounded-md border border-warning/20 bg-warning-bg p-3">
                    <AlertTriangle className="h-5 w-5 shrink-0 text-warning" />
                    <div>
                        <p className="text-sm font-medium text-warning">
                            {t('invoices.duplicate_of', { id: invoice.duplicate_of })}
                        </p>
                        <Link href={`/invoices/${invoice.duplicate_of}`} className="text-xs text-warning hover:underline">
                            {t('invoices.view_details')}
                        </Link>
                    </div>
                </div>
            )}
        </div>
    );
}
