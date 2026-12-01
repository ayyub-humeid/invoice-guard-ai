import { Check, Pause, X } from 'lucide-react';
import { isUnconfirmed, isUnpriced, needsReason } from '@/Components/invoices/review/lineStatus';
import type { LineDecisions } from '@/Components/invoices/review/useLineDecisions';
import { Button } from '@/Components/ui/Button';
import { Input } from '@/Components/ui/Input';
import { useTranslate } from '@/lib/useTranslate';
import type { LineStatus, ReviewLine } from '@/types';

/** Reason input with approve, hold and confirmed reject for one line. */
export function DecisionForm({ line, decisions }: { line: ReviewLine; decisions: LineDecisions }) {
    const t = useTranslate();
    const hasReason = decisions.hasReason(line);
    const confirmed = decisions.isRejectConfirmed(line);
    const pending = decisions.isPending(line);
    const error = decisions.errorFor(line);

    return (
        <div className="space-y-2">
            <Input
                value={decisions.reasonFor(line)}
                onChange={(e) => decisions.setReason(line, e.target.value)}
                placeholder={t('review.reason_placeholder')}
                className="text-sm"
                disabled={pending}
            />
            <div className="flex flex-wrap items-center gap-2">
                <Button
                    size="sm"
                    className="h-8 bg-success text-xs text-white hover:bg-success/90"
                    onClick={() => decisions.approve(line)}
                    disabled={
                        pending
                        || isUnpriced(line.status as LineStatus)
                        || isUnconfirmed(line.status as LineStatus)
                        || line.needs_confirmation
                        || (needsReason(line.status as LineStatus) && !hasReason)
                    }
                >
                    <Check className="h-3 w-3" />
                    {t('review.approve')}
                </Button>
                <Button
                    size="sm"
                    variant="outline"
                    className="h-8 text-xs"
                    onClick={() => decisions.hold(line)}
                    disabled={pending || !hasReason}
                >
                    <Pause className="h-3 w-3" />
                    {t('review.hold')}
                </Button>
                <div className="flex items-center gap-2">
                    <label className="flex cursor-pointer items-center gap-1.5 text-xs text-secondary">
                        <input
                            type="checkbox"
                            checked={confirmed}
                            onChange={(e) => decisions.setRejectConfirmed(line, e.target.checked)}
                            disabled={pending}
                            className="rounded border-border"
                        />
                        {t('review.confirm_reject')}
                    </label>
                    <Button
                        size="sm"
                        variant="destructive"
                        className="h-8 text-xs"
                        onClick={() => decisions.reject(line)}
                        disabled={pending || !hasReason || !confirmed}
                    >
                        <X className="h-3 w-3" />
                        {t('review.reject')}
                    </Button>
                </div>
            </div>
            {error && (
                <div
                    role="alert"
                    className="rounded border border-destructive/40 bg-destructive/10 px-3 py-2 text-xs text-destructive"
                >
                    {error}
                </div>
            )}
        </div>
    );
}
