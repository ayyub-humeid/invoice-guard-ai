import type { LineStatus, ReceivingStatus } from '@/types';

type BadgeVariant = 'default' | 'success' | 'danger' | 'warning';

export const lineStatusVariant: Record<LineStatus, BadgeVariant> = {
    pending: 'default',
    matched: 'success',
    approved: 'success',
    price_mismatch: 'danger',
    rejected: 'danger',
    no_contract: 'warning',
    review_needed: 'warning',
    not_found: 'warning',
    uom_mismatch: 'warning',
    held: 'default',
    disputed: 'default',
};

export const receivingVariant: Record<ReceivingStatus, BadgeVariant> = {
    not_received: 'default',
    partial: 'warning',
    complete: 'success',
    over: 'danger',
};

/** The item must be confirmed before the line can be decided. */
export const isUnconfirmed = (status: LineStatus) => status === 'review_needed' || status === 'not_found';

/** A final human decision. */
export const isDecided = (status: LineStatus) => status === 'approved' || status === 'rejected';

/** Approving these lines requires a written reason. */
export const needsReason = (status: LineStatus) => status === 'price_mismatch' || status === 'no_contract';
