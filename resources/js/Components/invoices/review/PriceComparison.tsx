import { symbolMoney } from '@/lib/money';
import { useTranslate } from '@/lib/useTranslate';
import type { LineStatus, ReviewLine } from '@/types';

interface Props {
    line: ReviewLine;
    status: LineStatus;
    currency: string;
}

/** Billed price against the contract price. */
export function PriceComparison({ line, status, currency }: Props) {
    const t = useTranslate();
    const billed = symbolMoney(line.billed_price, currency);

    if (status === 'price_mismatch' && line.resolved_price !== null) {
        return (
            <span className="text-base font-bold leading-tight text-danger">
                {billed}
                <span className="mx-1 text-xs font-normal text-muted">→</span>
                {symbolMoney(line.resolved_price, currency)}
                <span className="block text-sm font-bold text-danger">
                    (+{symbolMoney(line.variance_amount ?? 0, currency)})
                </span>
            </span>
        );
    }

    if (status === 'matched' || status === 'approved') {
        return <span className="font-medium text-success">{billed}</span>;
    }

    if (status === 'no_contract') {
        return (
            <span>
                <span className="text-primary">{billed}</span>
                <span className="block text-xs text-warning">{t('review.no_contract_label')}</span>
            </span>
        );
    }

    return <span className="text-primary">{billed}</span>;
}
