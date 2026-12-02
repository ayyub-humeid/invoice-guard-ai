import type { LineStatus, ReceivingStatus } from '@/types';

type BadgeVariant = 'default' | 'success' | 'success-dark' | 'danger' | 'warning';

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
    complete: 'success-dark',
    over: 'danger',
};

/** The item must be confirmed before the line can be decided. */
export const isUnconfirmed = (status: LineStatus) => status === 'review_needed' || status === 'not_found';

/** A final human decision. */
export const isDecided = (status: LineStatus) => status === 'approved' || status === 'rejected';

/** No unit conversion yet, so there is no price to approve. */
export const isUnpriced = (status: LineStatus) => status === 'uom_mismatch';

/** Approving these lines requires a written reason. */
export const needsReason = (status: LineStatus) => status === 'price_mismatch' || status === 'no_contract';

/** Row tint by status, so a reviewer can scan the invoice by colour before reading. */
export const lineStatusRow: Record<LineStatus, string> = {
    pending: '',
    matched: 'bg-success-bg/60',
    approved: 'bg-success-bg',
    price_mismatch: 'bg-danger-bg',
    rejected: 'bg-danger-bg',
    no_contract: 'bg-warning-bg',
    review_needed: 'bg-warning-bg',
    not_found: 'bg-warning-bg',
    uom_mismatch: 'bg-warning-bg',
    held: 'bg-surface',
    disputed: 'bg-surface',
};
