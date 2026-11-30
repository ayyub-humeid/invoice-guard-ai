import { Link, usePage } from '@inertiajs/react';
import { StatusBadge } from '@/Components/invoices/StatusBadge';
import { buttonVariants } from '@/Components/ui/Button';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/Components/ui/Table';
import { formatDate } from '@/lib/date';
import { money } from '@/lib/money';
import { useTranslate } from '@/lib/useTranslate';
import type { Invoice, PageProps } from '@/types';

/** Invoices waiting for a person, oldest first. */
export function QueueTable({ invoices }: { invoices: Invoice[] }) {
    const t = useTranslate();
    const { locale } = usePage<PageProps>().props;

    return (
        <Table>
            <TableHeader>
                <TableRow>
                    <TableHead>{t('invoices.invoice')}</TableHead>
                    <TableHead>{t('invoices.vendor')}</TableHead>
                    <TableHead className="text-end">{t('review_center.lines_to_check')}</TableHead>
                    <TableHead className="text-end">{t('review_center.over_contract')}</TableHead>
                    <TableHead>{t('invoices.status')}</TableHead>
                    <TableHead><span className="sr-only">{t('actions')}</span></TableHead>
                </TableRow>
            </TableHeader>
            <TableBody>
                {invoices.map((invoice) => {
                    const flagged = invoice.flagged_lines_count ?? 0;
                    // A suspected duplicate is decided on its detail page, not line by line.
                    const href = invoice.status === 'duplicate_suspect'
                        ? `/invoices/${invoice.id}`
                        : `/invoices/${invoice.id}/review`;

                    return (
                        <TableRow key={invoice.id}>
                            <TableCell className="max-w-64">
                                <Link href={href} className="block truncate font-semibold text-primary hover:underline">
                                    {invoice.invoice_number ?? invoice.original_filename ?? `#${invoice.id}`}
                                </Link>
                                <span className="block text-xs text-secondary">
                                    {t('review_center.received')} {formatDate(invoice.created_at, locale)}
                                </span>
                            </TableCell>
                            <TableCell className="text-secondary">{invoice.vendor?.name ?? '—'}</TableCell>
                            <TableCell className={flagged > 0 ? 'text-end font-semibold text-amber-800 tabular-nums' : 'text-end text-secondary tabular-nums'}>
                                {flagged}
                            </TableCell>
                            <TableCell className="whitespace-nowrap text-end tabular-nums">
                                {invoice.total_variance > 0
                                    ? <span className="font-semibold text-amber-800">{money(invoice.total_variance, invoice.currency)}</span>
                                    : <span className="text-secondary">—</span>}
                            </TableCell>
                            <TableCell><StatusBadge status={invoice.status} /></TableCell>
                            <TableCell className="text-end">
                                <Link
                                    href={href}
                                    className={buttonVariants({ size: 'sm', variant: invoice.status === 'duplicate_suspect' ? 'outline' : 'default' })}
                                >
                                    {t(invoice.status === 'duplicate_suspect' ? 'review_center.view' : 'review_center.open')}
                                </Link>
                            </TableCell>
                        </TableRow>
                    );
                })}
            </TableBody>
        </Table>
    );
}
