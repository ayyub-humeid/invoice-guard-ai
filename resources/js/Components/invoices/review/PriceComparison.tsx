import { symbolMoney } from '@/lib/money';
import { useTranslate } from '@/lib/useTranslate';
import { cn } from '@/lib/utils';
import type { LineStatus, ReviewLine } from '@/types';

interface Props {
    line: ReviewLine;
    status: LineStatus;
    currency: string;
}

/** Billed price against the contract price, both per billed unit, with the whole line's difference. */
export function PriceComparison({ line, status, currency }: Props) {
    const t = useTranslate();
    const billed = symbolMoney(line.billed_price, currency);

    if (status === 'price_mismatch' && line.expected_price !== null) {
        const variance = line.variance_amount ?? 0;
        const over = variance > 0;

        return (
            <span className={cn('text-base font-bold leading-tight', over ? 'text-danger' : 'text-amber-800')}>
                {billed}
                <span className="mx-1 text-xs font-normal text-muted">→</span>
                {symbolMoney(line.expected_price, currency)}
                <span className="block text-sm font-bold">
                    {t(over ? 'review.over_line' : 'review.under_line', {
                        amount: symbolMoney(Math.abs(variance), currency),
                    })}
                </span>
            </span>
        );
    }

    if (status === 'matched' || status === 'approved') {
        return <span className="font-medium text-success">{billed}</span>;
    }

    if (status === 'no_contract' || status === 'uom_mismatch') {
        return (
            <span>
                <span className="text-primary">{billed}</span>
                <span className="block text-xs text-amber-800">
                    {t(status === 'no_contract' ? 'review.no_contract_label' : 'review.no_conversion')}
                </span>
            </span>
        );
    }

    return <span className="text-primary">{billed}</span>;
}
