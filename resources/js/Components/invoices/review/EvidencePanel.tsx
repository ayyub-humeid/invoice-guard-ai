import { symbolMoney } from '@/lib/money';
import { useTranslate } from '@/lib/useTranslate';
import type { LineEvidence } from '@/types';

/** Why the line was judged: contract, validity, price tier, unit conversion and match confidence. */
export function EvidencePanel({ evidence, currency }: { evidence: LineEvidence; currency: string }) {
    const t = useTranslate();

    return (
        <div className="mt-2 space-y-2 rounded-md border border-border bg-surface p-4 text-sm">
            <h4 className="text-xs font-bold uppercase tracking-wide text-primary">
                {t('review.evidence_title')}
            </h4>
            <div className="grid grid-cols-2 gap-x-6 gap-y-1.5 text-secondary">
                <div>
                    <span className="text-xs text-muted">{t('review.contract_label')}</span>
                    <p className="font-medium text-primary">
                        {evidence.contract_number ?? `#${evidence.contract_id}`}
                    </p>
                </div>
                <div>
                    <span className="text-xs text-muted">
                        {t('review.validity', { from: evidence.valid_from, to: evidence.valid_to ?? '—' })}
                    </span>
                    <p className="font-medium text-primary">
                        {evidence.valid_from} → {evidence.valid_to ?? '∞'}
                    </p>
                </div>
                {evidence.tier_min_qty !== null && evidence.tier_agreed_price !== null && (
                    <div>
                        <span className="text-xs text-muted">
                            {t('review.tier_label', {
                                qty: evidence.tier_min_qty,
                                price: symbolMoney(evidence.tier_agreed_price, currency),
                            })}
                        </span>
                    </div>
                )}
                {evidence.uom_factor !== null && evidence.uom_to && (
                    <div>
                        <span className="text-xs text-muted">
                            {t('review.uom_conversion', {
                                qty: 1,
                                from: evidence.uom_from,
                                result: evidence.uom_factor,
                                to: evidence.uom_to,
                            })}
                        </span>
                    </div>
                )}
                <div>
                    <span className="text-xs text-muted">
                        {t('review.match_confidence', { value: `${(evidence.confidence * 100).toFixed(0)}%` })}
                    </span>
                </div>
            </div>
        </div>
    );
}
