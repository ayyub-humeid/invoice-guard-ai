import { useState } from 'react';
import { router } from '@inertiajs/react';
import { needsReason } from '@/Components/invoices/review/lineStatus';
import { useTranslate } from '@/lib/useTranslate';
import type { LineStatus, ReviewLine } from '@/types';

type Payload = Record<string, string | boolean | null>;

/**
 * Approve, hold, and reject with per-line optimistic status that ROLLS BACK on
 * server error. Each request:
 *  - disables the line (prevents duplicate financial actions),
 *  - on success: clears the reason + confirmation, keeps the optimistic status
 *    until the next page refresh brings the server's truth,
 *  - on error: removes the optimistic status and surfaces the server message
 *    for that line, so nothing is silently accepted.
 */
export function useLineDecisions(invoiceId: number) {
    const t = useTranslate();
    const [reasons, setReasons] = useState<Record<number, string>>({});
    const [rejectConfirmed, setRejectConfirmed] = useState<Record<number, boolean>>({});
    const [optimistic, setOptimistic] = useState<Record<number, LineStatus>>({});
    const [pending, setPending] = useState<Record<number, boolean>>({});
    const [errors, setErrors] = useState<Record<number, string>>({});
    const [bulkPending, setBulkPending] = useState(false);
    const [bulkError, setBulkError] = useState<string | null>(null);

    const statusOf = (line: ReviewLine) => optimistic[line.id] ?? (line.status as LineStatus);
    const hasReason = (line: ReviewLine) => Boolean(reasons[line.id]?.trim());
    const isPending = (line: ReviewLine) => Boolean(pending[line.id]);
    const errorFor = (line: ReviewLine) => errors[line.id] ?? null;

    const send = (line: ReviewLine, action: string, status: LineStatus, data: Payload) => {
        if (pending[line.id]) return; // guard against double-click

        const previous = optimistic[line.id];
        setOptimistic((prev) => ({ ...prev, [line.id]: status }));
        setPending((prev) => ({ ...prev, [line.id]: true }));
        setErrors((prev) => {
            const next = { ...prev };
            delete next[line.id];
            return next;
        });

        router.post(`/invoices/${invoiceId}/lines/${line.id}/${action}`, data, {
            preserveScroll: true,
            onSuccess: (page) => {
                const flash = (page.props?.errors as Record<string, string> | undefined) ?? {};
                const serverError = flash.approval ?? flash.confirm ?? flash.receiving;
                if (serverError) {
                    rollback(line.id, previous, serverError);
                    return;
                }
                setReasons((prev) => {
                    const next = { ...prev };
                    delete next[line.id];
                    return next;
                });
                setRejectConfirmed((prev) => {
                    const next = { ...prev };
                    delete next[line.id];
                    return next;
                });
            },
            onError: (bag) => {
                const message = Object.values(bag ?? {})[0] ?? t('request_failed');
                rollback(line.id, previous, String(message));
            },
            onFinish: () => {
                setPending((prev) => {
                    const next = { ...prev };
                    delete next[line.id];
                    return next;
                });
            },
        });
    };

    const rollback = (lineId: number, previous: LineStatus | undefined, message: string) => {
        setOptimistic((prev) => {
            const next = { ...prev };
            if (previous === undefined) delete next[lineId];
            else next[lineId] = previous;
            return next;
        });
        setErrors((prev) => ({ ...prev, [lineId]: message }));
    };

    return {
        statusOf,
        hasReason,
        isPending,
        errorFor,
        bulkPending,
        bulkError,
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
        approveAllMatched: () => {
            if (bulkPending) return;
            setBulkPending(true);
            setBulkError(null);
            router.post(`/invoices/${invoiceId}/approve-all-matched`, {}, {
                preserveScroll: true,
                onError: (bag) => {
                    const message = Object.values(bag ?? {})[0] ?? t('request_failed');
                    setBulkError(String(message));
                },
                onFinish: () => setBulkPending(false),
            });
        },
    };
}

export type LineDecisions = ReturnType<typeof useLineDecisions>;
