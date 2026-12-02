import { splitUnits } from '@/lib/unitFormat';
import { useUomLabel } from '@/lib/useUomLabel';

interface Props {
    quantity: number;
    baseUom: string;
    conversions: Record<string, number> | null;
}

/** A stock balance in packs, with the base-unit total underneath when packs are used. */
export function StockQuantity({ quantity, baseUom, conversions }: Props) {
    const uomLabel = useUomLabel();
    const parts = splitUnits(quantity, baseUom, conversions);
    const sign = quantity < 0 ? '−' : '';
    const inPacks = parts.some((part) => part.uom !== baseUom);

    return (
        <span>
            <bdi className="font-medium text-primary">
                {sign}
                {parts.map((part) => `${part.qty} ${uomLabel(part.uom)}`).join(' + ')}
            </bdi>
            {inPacks && (
                <span className="block text-xs text-muted">
                    <bdi>= {sign}{Math.abs(quantity)} {uomLabel(baseUom)}</bdi>
                </span>
            )}
        </span>
    );
}
