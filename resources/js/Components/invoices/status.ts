import type { InvoiceStatus } from '@/types';

/** Invoice statuses from which the Review Center can be opened. */
export const reviewableStatuses: InvoiceStatus[] = ['needs_review', 'matched', 'partially_approved', 'on_hold'];
