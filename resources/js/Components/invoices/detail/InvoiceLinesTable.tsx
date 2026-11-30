import { useUomLabel } from '@/lib/useUomLabel';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/Components/ui/Table';
import { formatAmount } from '@/lib/money';
import { useTranslate } from '@/lib/useTranslate';
import type { InvoiceLine } from '@/types';

export function InvoiceLinesTable({ lines }: { lines: InvoiceLine[] }) {
    const t = useTranslate();
    const uomLabel = useUomLabel();

    return (
        <div className="mb-6 rounded-lg border border-border bg-surface-raised">
            <div className="border-b border-border px-6 py-4">
                <h3 className="text-sm font-bold text-primary">{t('invoices.lines')}</h3>
            </div>
            {lines.length === 0 ? (
                <div className="px-6 py-8 text-center text-sm text-muted">{t('invoices.no_lines')}</div>
            ) : (
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>#</TableHead>
                            <TableHead>{t('items.name')}</TableHead>
                            <TableHead>{t('items.sku')}</TableHead>
                            <TableHead className="text-end">{t('invoices.quantity')}</TableHead>
                            <TableHead className="text-end">{t('invoices.unit_price')}</TableHead>
                            <TableHead className="text-end">{t('invoices.total')}</TableHead>
                            <TableHead>{t('invoices.status')}</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        {lines.map((line, index) => (
                            <TableRow key={line.id}>
                                <TableCell className="text-muted">{index + 1}</TableCell>
                                <TableCell className="font-medium">
                                    {line.item?.name ?? line.raw_item_text ?? '—'}
                                </TableCell>
                                <TableCell className="text-secondary">{line.item?.sku ?? '—'}</TableCell>
                                <TableCell className="text-end text-secondary">{Number(line.quantity)} {uomLabel(line.uom)}</TableCell>
                                <TableCell className="text-end text-secondary">
                                    {formatAmount(line.billed_price)}
                                </TableCell>
                                <TableCell className="text-end font-medium">{formatAmount(line.line_total)}</TableCell>
                                <TableCell>
                                    <span className="text-xs text-secondary">{t(`review.line_status_labels.${line.status}`)}</span>
                                </TableCell>
                            </TableRow>
                        ))}
                    </TableBody>
                </Table>
            )}
        </div>
    );
}
