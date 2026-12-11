import { router } from '@inertiajs/react';
import { useUomLabel } from '@/lib/useUomLabel';
import { Check, X } from 'lucide-react';
import { ItemSearchDropdown } from '@/Components/invoices/review/ItemSearchDropdown';
import { LineRowActions } from '@/Components/invoices/review/LineRowActions';
import { isDecided, isUnconfirmed, lineStatusRow, lineStatusVariant, receivingVariant } from '@/Components/invoices/review/lineStatus';
import { PriceComparison } from '@/Components/invoices/review/PriceComparison';
import { Badge } from '@/Components/ui/Badge';
import { Button } from '@/Components/ui/Button';
import { Select } from '@/Components/ui/Select';
import { useTranslate } from '@/lib/useTranslate';
import { cn } from '@/lib/utils';
import type { LineStatus, ReviewLine } from '@/types';

interface Props {
    line: ReviewLine;
    number: number;
    status: LineStatus;
    invoiceId: number;
    currency: string;
    focused: boolean;
    canApprove: boolean;
    canConfirmMatch: boolean;
    rowRef: (row: HTMLTableRowElement | null) => void;
    onToggle: () => void;
    onOpen: () => void;
    onApprove: () => void;
}

export function ReviewLineRow({
    line, number, status, invoiceId, currency, focused, canApprove, canConfirmMatch,
    rowRef, onToggle, onOpen, onApprove,
}: Props) {
    const t = useTranslate();
    const uomLabel = useUomLabel();
    const decided = isDecided(status);
    const unconfirmed = isUnconfirmed(line.status as LineStatus) || line.needs_confirmation;
    const factor = line.evidence?.uom_factor;
    const baseUom = line.evidence?.uom_to;
    const ambiguous = line.mismatch_reason === 'uom_size_ambiguous';

    return (
        <tr
            ref={rowRef}
            className={cn(
                'cursor-pointer border-b border-border transition-colors last:border-0',
                lineStatusRow[status],
                focused && 'outline outline-2 -outline-offset-2 outline-gold',
            )}
            onClick={onToggle}
        >
            <td className="px-4 py-3 align-top text-muted">{number}</td>

            {/* The line as the vendor wrote it */}
            <td className="max-w-[180px] px-4 py-3 align-top">
                <span className="block truncate text-xs leading-tight text-secondary" title={line.raw_item_text}>
                    {line.raw_item_text}
                </span>
            </td>

            <td className="min-w-[200px] px-4 py-3 align-top">
                {unconfirmed ? (
                    <div onClick={(e) => e.stopPropagation()}>
                        <ItemSearchDropdown invoiceId={invoiceId} lineId={line.id} canConfirm={canConfirmMatch} />
                    </div>
                ) : (
                    <span className="font-medium text-primary">{line.item?.name ?? '—'}</span>
                )}
            </td>

            <td className="whitespace-nowrap px-4 py-3 align-top">
                <span className="text-primary">{Number(line.quantity)} {uomLabel(line.uom)}</span>
                {factor && factor !== 1 && baseUom ? (
                    <span className="block text-xs text-muted">
                        = {(line.quantity * factor).toFixed(0)} {uomLabel(baseUom)}
                    </span>
                ) : null}
                {canConfirmMatch && !decided && line.unit_choices.length > 0 && (
                    <div className="mt-1" onClick={(e) => e.stopPropagation()}>
                        {ambiguous && <span className="block text-xs font-medium text-warning">{t('review.choose_unit')}</span>}
                        <Select
                            aria-label={t('review.choose_unit')}
                            className="h-8 text-xs"
                            value={ambiguous ? '' : line.uom}
                            onChange={(e) => router.post(
                                `/invoices/${invoiceId}/lines/${line.id}/unit`,
                                { uom: e.target.value },
                                { preserveScroll: true },
                            )}
                        >
                            <option value="" disabled>{t('review.choose_unit')}</option>
                            {line.unit_choices.map(({ key, factor: size }) => (
                                <option key={key} value={key}>
                                    {uomLabel(key)} ({size} {uomLabel(line.item?.base_uom)})
                                </option>
                            ))}
                        </Select>
                    </div>
                )}
            </td>

            <td className="px-4 py-3 align-top">
                <PriceComparison line={line} status={status} currency={currency} />
            </td>

            <td className="px-4 py-3 align-top">
                <Badge variant={lineStatusVariant[status]}>{t(`review.line_status_labels.${status}`)}</Badge>
                <span className="mt-1 block">
                    <Badge variant={receivingVariant[line.receiving_status]}>
                        {t(`review.receiving_status.${line.receiving_status}`)}
                    </Badge>
                </span>
            </td>

            <td className="px-4 py-3 text-end align-top" onClick={(e) => e.stopPropagation()}>
                {!decided && !unconfirmed && canApprove && (
                    <LineRowActions status={status} onApprove={onApprove} onOpen={onOpen} />
                )}
                {/* Unconfirmed lines resolve by picking an item (the search box). When no catalog
                    item fits (vendor one-off), reject is the only way out — surface it here so the
                    reviewer isn't left with an empty actions cell and a stuck invoice. */}
                {!decided && unconfirmed && canApprove && (
                    <Button
                        size="sm"
                        variant="outline"
                        className="h-7 border-danger/30 text-xs text-danger hover:bg-danger-bg"
                        onClick={onOpen}
                    >
                        <X className="h-3 w-3" />
                        {t('review.reject')}
                    </Button>
                )}
                {decided && (
                    <span className="text-xs text-muted">
                        {status === 'approved'
                            ? <Check className="inline h-4 w-4 text-success" />
                            : <X className="inline h-4 w-4 text-danger" />}
                    </span>
                )}
            </td>
        </tr>
    );
}
