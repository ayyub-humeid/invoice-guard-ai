import { Link } from '@inertiajs/react';
import { StockQuantity } from '@/Components/StockQuantity';
import { Badge } from '@/Components/ui/Badge';
import { Button } from '@/Components/ui/Button';
import { Input } from '@/Components/ui/Input';
import { Select } from '@/Components/ui/Select';
import { receivingVariant } from '@/Components/invoices/review/lineStatus';
import { countingUnit, lineTotals, remaining, unitFactor, type Entry } from '@/lib/receiving';
import { splitUnits } from '@/lib/unitFormat';
import { useTranslate } from '@/lib/useTranslate';
import { useUomLabel } from '@/lib/useUomLabel';
import type { ReceivingLine } from '@/types';

function formatPacksLoose(
    r: { packs: number; loose: number },
    packUom: string,
    baseUom: string,
    uomLabel: (u: string) => string,
): string {
    const parts: string[] = [];
    if (r.packs) parts.push(`${r.packs} ${uomLabel(packUom)}`);
    if (r.loose) parts.push(`${r.loose} ${uomLabel(baseUom)}`);
    return parts.join(' + ') || `0 ${uomLabel(baseUom)}`;
}

interface Props {
    line: ReceivingLine;
    invoiceId: number;
    entry: Entry;
    disabled: boolean;
    onChange: (entry: Entry) => void;
}

/** One invoice line: what was billed, what has arrived, and what is arriving now. */
export function ReceiveLine({ line, invoiceId, entry, disabled, onChange }: Props) {
    const t = useTranslate();
    const uomLabel = useUomLabel();
    const baseUom = line.base_uom ?? line.uom;
    const conversions = line.conversions ?? {};

    const selectedUom = countingUnit(line, entry);
    const factor = unitFactor(line, selectedUom) ?? 1;
    const packed = factor !== 1;
    const totals = lineTotals(entry, factor);
    const typed = Object.values(entry).some((value) => value !== '');

    const uomOptions = [
        baseUom,
        ...Object.keys(conversions).filter((k) => k.toLowerCase() !== baseUom.toLowerCase() && conversions[k] > 0),
    ];

    const fillRemaining = () => {
        const left = remaining(line.invoiced_base ?? 0, line.received_base, factor);
        onChange({ ...entry, received_qty: String(left.packs || ''), received_loose: String(left.loose || ''), receiving_uom: selectedUom });
    };

    const field = (name: keyof Entry, label: string, step: string) => (
        <label className="block min-w-0">
            <span className="mb-1 block truncate text-xs text-secondary">{label}</span>
            <Input
                type="number"
                inputMode="decimal"
                min="0"
                step={step}
                dir="ltr"
                value={entry[name]}
                disabled={disabled}
                aria-invalid={totals.problem !== null}
                className="h-10 text-center tabular-nums"
                onChange={(e) => onChange({ ...entry, [name]: e.target.value })}
                // A scroll over a focused number field must not change a quantity.
                onWheel={(e) => e.currentTarget.blur()}
            />
        </label>
    );

    return (
        <li className="grid gap-4 border-b border-border p-4 last:border-0 xl:grid-cols-[minmax(0,1fr)_minmax(0,28rem)] xl:gap-8">
            <div className="min-w-0 space-y-2">
                <div>
                    <h2 className="font-semibold text-primary">{line.item_name ?? line.raw_item_text}</h2>
                    <p className="truncate text-xs text-muted" title={line.raw_item_text}>{line.raw_item_text}</p>
                </div>
                <dl className="flex flex-wrap gap-x-6 gap-y-1 text-sm">
                    <div className="flex gap-1.5">
                        <dt className="text-secondary">{t('receiving.invoiced')}</dt>
                        <dd className="font-medium tabular-nums">
                            {line.invoiced_base != null && factor > 1 ? (
                                <bdi>{formatPacksLoose(remaining(line.invoiced_base, 0, factor), selectedUom, baseUom, uomLabel)}</bdi>
                            ) : (
                                <bdi>{line.invoiced_qty} {uomLabel(line.uom)}</bdi>
                            )}
                        </dd>
                    </div>
                    {line.base_uom && (
                        <div className="flex gap-1.5">
                            <dt className="text-secondary">{t('receiving.already')}</dt>
                            <dd className="tabular-nums">
                                {factor > 1 ? (
                                    <bdi>{formatPacksLoose(remaining(line.received_base, 0, factor), selectedUom, baseUom, uomLabel)}</bdi>
                                ) : (
                                    <StockQuantity quantity={line.received_base} baseUom={line.base_uom} conversions={line.conversions} />
                                )}
                            </dd>
                        </div>
                    )}
                    {line.receiving_status !== 'complete' && line.receiving_status !== 'over' && line.invoiced_base != null && (
                        <div className="flex gap-1.5">
                            <dt className="text-secondary">{t('receiving.remaining')}</dt>
                            <dd className="font-semibold text-primary tabular-nums">
                                {factor > 1 ? (
                                    <bdi>{formatPacksLoose(remaining(line.invoiced_base, line.received_base, factor), selectedUom, baseUom, uomLabel)}</bdi>
                                ) : (
                                    <bdi>{line.invoiced_base - line.received_base} {uomLabel(baseUom)}</bdi>
                                )}
                            </dd>
                        </div>
                    )}
                </dl>
                <Badge variant={receivingVariant[line.receiving_status]}>
                    {t(`review.receiving_status.${line.receiving_status}`)}
                </Badge>
            </div>

            {line.blocked ? (
                <div className="self-start rounded-md bg-warning-bg px-3 py-2 text-sm text-primary">
                    <p>{t(`receiving.blocked.${line.blocked}`)}</p>
                    <Link href={`/invoices/${invoiceId}/review`} className="font-medium underline underline-offset-4">
                        {t('receiving.open_review')}
                    </Link>
                </div>
            ) : (
                <fieldset className="min-w-0 space-y-3">
                    <legend className="sr-only">{line.item_name}</legend>
                    {uomOptions.length > 1 && (
                        <label className="block max-w-48">
                            <span className="mb-1 block text-xs text-secondary">{t('receiving.receiving_unit')}</span>
                            <Select
                                value={selectedUom}
                                disabled={disabled}
                                onChange={(e) => onChange({ ...entry, receiving_uom: e.target.value, received_qty: '', received_loose: '', damaged_qty: '', damaged_loose: '' })}
                                className="h-9"
                            >
                                {uomOptions.map((uom) => (
                                    <option key={uom} value={uom}>{uomLabel(uom)}{uom !== baseUom ? ` (${conversions[uom]} ${uomLabel(baseUom)})` : ''}</option>
                                ))}
                            </Select>
                        </label>
                    )}
                    <div className="grid grid-cols-2 gap-3 sm:grid-cols-4">
                        {field('received_qty', t('receiving.received_in', { unit: uomLabel(selectedUom) }), packed && factor > 1 ? '1' : 'any')}
                        {packed && field('received_loose', t('receiving.loose_in', { unit: uomLabel(baseUom) }), 'any')}
                        {field('damaged_qty', t('receiving.damaged_in', { unit: uomLabel(selectedUom) }), packed && factor > 1 ? '1' : 'any')}
                        {packed && field('damaged_loose', t('receiving.damaged_loose_in', { unit: uomLabel(baseUom) }), 'any')}
                    </div>
                    <div className="flex flex-wrap items-center justify-between gap-2">
                        <p aria-live="polite" className="text-sm">
                            {totals.problem ? (
                                <span className="font-medium text-danger">{t(`receiving.problem.${totals.problem}`)}</span>
                            ) : typed ? (
                                <>
                                    <span className="text-secondary">{t('receiving.to_stock')} </span>
                                    <bdi className="font-semibold tabular-nums">
                                        {splitUnits(totals.accepted, baseUom, line.conversions)
                                            .map((part) => `${part.qty} ${uomLabel(part.uom)}`)
                                            .join(' + ')}
                                    </bdi>
                                </>
                            ) : null}
                        </p>
                        <Button type="button" size="sm" disabled={disabled} onClick={fillRemaining} className="bg-primary text-white hover:bg-primary/90">
                            {t('receiving.fill_remaining')}
                        </Button>
                    </div>
                </fieldset>
            )}
        </li>
    );
}
