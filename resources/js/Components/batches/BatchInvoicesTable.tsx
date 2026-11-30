import { usePage } from '@inertiajs/react';
import { formatCalendarDate } from '@/lib/date';
import type { PageProps } from '@/types';
import { Link } from '@inertiajs/react';
import { ArrowRight } from 'lucide-react';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/Components/ui/Table';
import { useTranslate } from '@/lib/useTranslate';
import type { Invoice } from '@/types';

export function BatchInvoicesTable({ invoices }: { invoices: Invoice[] }) {
    const t = useTranslate();
    const { locale } = usePage<PageProps>().props;

    return (
        <div className="rounded-lg border border-border bg-surface-raised">
            <div className="border-b border-border px-6 py-4">
                <h3 className="text-sm font-bold text-primary">{t('batches.invoices_in_batch')}</h3>
            </div>

            {invoices.length === 0 ? (
                <div className="px-6 py-10 text-center text-sm text-muted">{t('batches.no_invoices')}</div>
            ) : (
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>{t('invoices.filename')}</TableHead>
                            <TableHead>{t('invoices.vendor')}</TableHead>
                            <TableHead>{t('invoices.invoice_number')}</TableHead>
                            <TableHead>{t('invoices.invoice_date')}</TableHead>
                            <TableHead>{t('invoices.status')}</TableHead>
                            <TableHead className="text-end" />
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        {invoices.map((invoice) => (
                            <TableRow key={invoice.id}>
                                <TableCell className="font-medium">{invoice.original_filename ?? '—'}</TableCell>
                                <TableCell className="text-secondary">{invoice.vendor?.name ?? '—'}</TableCell>
                                <TableCell className="text-secondary">{invoice.invoice_number ?? '—'}</TableCell>
                                <TableCell className="text-secondary">{invoice.invoice_date ? formatCalendarDate(invoice.invoice_date, locale) : '—'}</TableCell>
                                <TableCell>
                                    <span className="text-xs text-secondary">
                                        {t(`invoices.status_labels.${invoice.status}`)}
                                    </span>
                                </TableCell>
                                <TableCell className="text-end">
                                    <Link
                                        href={`/invoices/${invoice.id}`}
                                        className="inline-flex items-center gap-1 text-xs text-gold hover:underline"
                                    >
                                        {t('invoices.view_details')}
                                        <ArrowRight className="h-3 w-3 rtl:rotate-180" />
                                    </Link>
                                </TableCell>
                            </TableRow>
                        ))}
                    </TableBody>
                </Table>
            )}
        </div>
    );
}
