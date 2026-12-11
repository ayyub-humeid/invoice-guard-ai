import { Link, usePage } from '@inertiajs/react';
import { useCanWrite } from '@/lib/useCanWrite';
import { DeleteInvoiceButton } from '@/Components/invoices/workspace/DeleteInvoiceButton';
import { StatusBadge } from '@/Components/invoices/StatusBadge';
import { InvoiceRowAction } from '@/Components/invoices/workspace/InvoiceRowAction';
import { Checkbox } from '@/Components/ui/Checkbox';
import { TableCell, TableRow } from '@/Components/ui/Table';
import { formatCalendarDate, formatDate } from '@/lib/date';
import { money } from '@/lib/money';
import { useTranslate } from '@/lib/useTranslate';
import { cn } from '@/lib/utils';
import type { Invoice, PageProps } from '@/types';

interface Props {
    invoice: Invoice;
    selected: boolean;
    showBatch: boolean;
    canDelete: boolean;
    onToggle: (selected: boolean) => void;
}

export function InvoiceRow({ invoice, selected, showBatch, canDelete, onToggle }: Props) {
    const t = useTranslate();
    const canWrite = useCanWrite();
    const { locale } = usePage<PageProps>().props;
    const flagged = invoice.flagged_lines_count ?? 0;

    return (
        <TableRow className={cn(selected && 'bg-gold/5')}>
            {canWrite && (
                <TableCell>
                    <Checkbox
                        checked={selected}
                        onCheckedChange={onToggle}
                        aria-label={`${t('invoices.select_one')} ${invoice.invoice_number ?? invoice.original_filename ?? invoice.id}`}
                    />
                </TableCell>
            )}
            <TableCell className="max-w-64">
                <Link
                    href={`/invoices/${invoice.id}`}
                    className="block truncate font-semibold text-primary hover:underline"
                    title={invoice.original_filename ?? ''}
                >
                    {invoice.invoice_number ?? invoice.original_filename ?? `#${invoice.id}`}
                </Link>
                <span className="block truncate text-xs text-secondary">
                    {invoice.invoice_date
                        ? formatCalendarDate(invoice.invoice_date, locale)
                        : formatDate(invoice.created_at, locale)}
                    {showBatch && invoice.batch && ` · ${invoice.batch.name}`}
                </span>
            </TableCell>
            <TableCell className="text-secondary">{invoice.vendor?.name ?? '—'}</TableCell>
            <TableCell className="whitespace-nowrap text-end">
                <span className="text-primary">
                    {invoice.total_amount > 0 ? money(invoice.total_amount, invoice.currency) : '—'}
                </span>
                {invoice.total_variance > 0 && (
                    <span className="block text-xs font-bold text-amber-800">
                        {t('invoices.variance_over', { amount: money(invoice.total_variance, invoice.currency) })}
                    </span>
                )}
            </TableCell>
            <TableCell>
                <StatusBadge status={invoice.status} />
                {flagged > 0 && (
                    <span className="mt-1 block text-xs text-secondary">
                        {t('invoices.lines_to_check', { count: flagged })}
                    </span>
                )}
            </TableCell>
            <TableCell className="text-end">
                <div className="inline-flex items-center gap-1">
                    <InvoiceRowAction invoice={invoice} />
                    {canDelete && <DeleteInvoiceButton invoice={invoice} />}
                </div>
            </TableCell>
        </TableRow>
    );
}
