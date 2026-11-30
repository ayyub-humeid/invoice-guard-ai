import { Check } from 'lucide-react';
import { useTranslate } from '@/lib/useTranslate';
import { cn } from '@/lib/utils';
import type { InvoiceStatus } from '@/types';

const steps = ['upload', 'extract', 'match', 'review'] as const;

const stepOf: Record<InvoiceStatus, number> = {
    uploaded: 0, queued: 0, duplicate_suspect: 0,
    extracting: 1, extracted: 1, extraction_failed: 1,
    matching: 2, needs_review: 2, matched: 2,
    pending_approval: 3, approved: 3, partially_approved: 3, on_hold: 3, rejected: 3, posted: 3,
};

/** Upload → Extract → Match → Review progress. */
export function PipelineSteps({ status, extracted = false }: { status: InvoiceStatus; extracted?: boolean }) {
    const t = useTranslate();
    // A finished review completes every step. A duplicate found by invoice number was already extracted.
    const finished = status === 'posted' || status === 'rejected';
    const current = finished
        ? steps.length
        : status === 'duplicate_suspect' && extracted ? 2 : stepOf[status] ?? 0;

    return (
        <div className="mb-6 rounded-lg border border-border bg-surface-raised p-6">
            <div className="flex items-center justify-between gap-2">
                {steps.map((step, i) => {
                    const completed = i < current;
                    const active = i === current;

                    return (
                        <div key={step} className="flex flex-1 items-center last:flex-none">
                            <div className="flex flex-col items-center gap-2">
                                <div className={cn(
                                    'flex h-10 w-10 items-center justify-center rounded-full text-sm font-bold transition-all duration-300',
                                    completed && 'bg-success text-white',
                                    active && 'border-2 border-gold bg-gold/15 text-gold',
                                    !completed && !active && 'border-2 border-border bg-surface text-muted',
                                )}>
                                    {completed ? <Check className="h-5 w-5" /> : i + 1}
                                </div>
                                <span className={cn(
                                    'text-xs font-medium',
                                    completed ? 'text-success' : active ? 'text-gold' : 'text-muted',
                                )}>
                                    {t(`invoices.pipeline.${step}`)}
                                </span>
                            </div>
                            {i < steps.length - 1 && (
                                <div className={cn(
                                    'mx-3 h-0.5 flex-1 rounded transition-colors duration-300',
                                    completed ? 'bg-success' : 'bg-border',
                                )} />
                            )}
                        </div>
                    );
                })}
            </div>
        </div>
    );
}
