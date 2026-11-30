import { useState } from 'react';
import { router } from '@inertiajs/react';
import { needsReason } from '@/Components/invoices/review/lineStatus';
import type { LineStatus, ReviewLine } from '@/types';

/** Approve, hold and reject, with the typed reasons and the optimistic line statuses. */
export function useLineDecisions(invoiceId: number) {
    const [reasons, setReasons] = useState<Record<number, string>>({});
    const [rejectConfirmed, setRejectConfirmed] = useState<Record<number, boolean>>({});
    const [optimistic, setOptimistic] = useState<Record<number, LineStatus>>({});

    const statusOf = (line: ReviewLine) => optimistic[line.id] ?? (line.status as LineStatus);
    const hasReason = (line: ReviewLine) => Boolean(reasons[line.id]?.trim());

    const send = (line: ReviewLine, action: string, status: LineStatus, data: Record<string, string | boolean | null>) => {
        setOptimistic((prev) => ({ ...prev, [line.id]: status }));
        router.post(`/invoices/${invoiceId}/lines/${line.id}/${action}`, data, { preserveScroll: true });
    };

    return {
        statusOf,
        hasReason,
        reasonFor: (line: ReviewLine) => reasons[line.id] ?? '',
        setReason: (line: ReviewLine, reason: string) => setReasons((prev) => ({ ...prev, [line.id]: reason })),
        isRejectConfirmed: (line: ReviewLine) => rejectConfirmed[line.id] ?? false,
        setRejectConfirmed: (line: ReviewLine, confirmed: boolean) =>
            setRejectConfirmed((prev) => ({ ...prev, [line.id]: confirmed })),
        approve: (line: ReviewLine) => {
            if (needsReason(line.status as LineStatus) && !hasReason(line)) return;
            send(line, 'approve', 'approved', { reason: reasons[line.id] || null });
        },
        hold: (line: ReviewLine) => {
            if (!hasReason(line)) return;
            send(line, 'hold', 'held', { reason: reasons[line.id] });
        },
        reject: (line: ReviewLine) => {
            if (!hasReason(line) || !rejectConfirmed[line.id]) return;
            send(line, 'reject', 'rejected', { reason: reasons[line.id], confirm: true });
        },
        approveAllMatched: () =>
            router.post(`/invoices/${invoiceId}/approve-all-matched`, {}, { preserveScroll: true }),
    };
}

export type LineDecisions = ReturnType<typeof useLineDecisions>;
