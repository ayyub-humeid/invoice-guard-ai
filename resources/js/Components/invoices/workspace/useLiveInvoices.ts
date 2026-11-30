import { useEffect } from 'react';
import { router } from '@inertiajs/react';
import echo from '@/bootstrap';

/** Reload the list once when any visible invoice changes status. */
export function useLiveInvoices(ids: number[]) {
    useEffect(() => {
        let timer: number | undefined;
        const refresh = () => {
            window.clearTimeout(timer);
            timer = window.setTimeout(() => router.reload({
                only: ['invoices', 'viewCounts', 'batches', 'selectedBatch'],
            }), 500);
        };

        ids.forEach((id) => echo.private(`invoices.${id}`).listen('.InvoiceStatusChanged', refresh));

        return () => {
            window.clearTimeout(timer);
            ids.forEach((id) => echo.leave(`invoices.${id}`));
        };
    }, [ids.join(',')]);
}
