import { Check, Pause, X } from 'lucide-react';
import { isUnpriced, needsReason } from '@/Components/invoices/review/lineStatus';
import { Button } from '@/Components/ui/Button';
import { useTranslate } from '@/lib/useTranslate';
import type { LineStatus } from '@/types';

interface Props {
    status: LineStatus;
    onApprove: () => void;
    /** Opens the line so a reason can be typed. */
    onOpen: () => void;
}

export function LineRowActions({ status, onApprove, onOpen }: Props) {
    const t = useTranslate();

    return (
        <div className="flex items-center justify-end gap-1">
            {!isUnpriced(status) && (
                <Button
                    size="sm"
                    variant="outline"
                    className="h-7 border-success/30 text-xs text-success hover:bg-success-bg"
                    onClick={needsReason(status) ? onOpen : onApprove}
                >
                    <Check className="h-3 w-3" />
                    {t('review.approve')}
                </Button>
            )}
            <Button size="sm" variant="outline" className="h-7 text-xs" onClick={onOpen}>
                <Pause className="h-3 w-3" />
                {t('review.hold')}
            </Button>
            <Button
                size="sm"
                variant="outline"
                className="h-7 border-danger/30 text-xs text-danger hover:bg-danger-bg"
                onClick={onOpen}
            >
                <X className="h-3 w-3" />
                {t('review.reject')}
            </Button>
        </div>
    );
}
