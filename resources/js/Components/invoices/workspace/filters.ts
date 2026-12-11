import { router } from '@inertiajs/react';

export type Filters = {
    search?: string;
    batch?: string;
    view?: string;
    batch_search?: string;
};

export type View = 'all' | 'action' | 'processing' | 'done' | 'overcharged';

/** Reload the workspace with these filters, leaving empty ones out of the URL. */
export function visitInvoices(filters: Filters) {
    const query = Object.fromEntries(Object.entries(filters).filter(([, value]) => value));
    router.get('/invoices', query, { preserveState: true, preserveScroll: true, replace: true });
}
