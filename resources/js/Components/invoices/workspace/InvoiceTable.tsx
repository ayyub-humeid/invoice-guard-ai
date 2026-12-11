import { InvoiceRow } from '@/Components/invoices/workspace/InvoiceRow';
import { useCanWrite } from '@/lib/useCanWrite';
import { Checkbox } from '@/Components/ui/Checkbox';
import { Table, TableBody, TableHead, TableHeader, TableRow } from '@/Components/ui/Table';
import { useTranslate } from '@/lib/useTranslate';
import type { Invoice } from '@/types';

interface Props {
    invoices: Invoice[];
    selected: number[];
    onSelect: (ids: number[]) => void;
    /** Show each invoice's batch name; useful when several batches are listed together. */
    showBatch: boolean;
    canDelete: boolean;
}

export function InvoiceTable({ invoices, selected, onSelect, showBatch, canDelete }: Props) {
    const t = useTranslate();
    const canWrite = useCanWrite();
    const ids = invoices.map((invoice) => invoice.id);
    const allSelected = ids.length > 0 && ids.every((id) => selected.includes(id));

    return (
        <Table>
            <TableHeader>
                <TableRow>
                    {canWrite && (
                        <TableHead className="w-10">
                            <Checkbox
                                checked={allSelected}
                                onCheckedChange={(on) => onSelect(on ? ids : [])}
                                aria-label={t('invoices.select_all')}
                            />
                        </TableHead>
                    )}
                    <TableHead>{t('invoices.invoice')}</TableHead>
                    <TableHead>{t('invoices.vendor')}</TableHead>
                    <TableHead className="text-end">{t('invoices.total')}</TableHead>
                    <TableHead>{t('invoices.status')}</TableHead>
                    <TableHead><span className="sr-only">{t('actions')}</span></TableHead>
                </TableRow>
            </TableHeader>
            <TableBody>
                {invoices.map((invoice) => (
                    <InvoiceRow
                        key={invoice.id}
                        invoice={invoice}
                        showBatch={showBatch}
                        canDelete={canDelete}
                        selected={selected.includes(invoice.id)}
                        onToggle={(on) => onSelect(
                            on ? [...selected, invoice.id] : selected.filter((id) => id !== invoice.id),
                        )}
                    />
                ))}
            </TableBody>
        </Table>
    );
}
