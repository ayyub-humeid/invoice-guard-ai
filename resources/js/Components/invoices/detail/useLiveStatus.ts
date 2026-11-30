import { useEffect, useState } from 'react';
import echo from '@/bootstrap';
import type { InvoiceStatus } from '@/types';

/** The invoice status, kept current over the websocket. `changed` flashes briefly on updates. */
export function useLiveStatus(invoiceId: number, initial: InvoiceStatus) {
    const [status, setStatus] = useState<InvoiceStatus>(initial);
    const [changed, setChanged] = useState(false);

    useEffect(() => {
        echo.private(`invoices.${invoiceId}`)
            .listen('.InvoiceStatusChanged', (event: { status: InvoiceStatus }) => {
                setStatus(event.status);
                setChanged(true);
                setTimeout(() => setChanged(false), 300);
            });

        return () => {
            echo.leave(`invoices.${invoiceId}`);
        };
    }, [invoiceId]);

    return { status, changed };
}
