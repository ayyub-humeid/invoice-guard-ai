import { router } from '@inertiajs/react';
import { useCanWrite } from '@/lib/useCanWrite';
import { RotateCcw } from 'lucide-react';
import { reviewableStatuses } from '@/Components/invoices/status';
import { Button } from '@/Components/ui/Button';
import { useTranslate } from '@/lib/useTranslate';
import type { Invoice } from '@/types';

/** The one next step for an invoice: review it, retry it, or open it. */
export function InvoiceRowAction({ invoice }: { invoice: Invoice }) {
    const t = useTranslate();
    const canWrite = useCanWrite();

    if (reviewableStatuses.includes(invoice.status)) {
        return (
            <Button size="sm" onClick={() => router.visit(`/invoices/${invoice.id}/review`)}>
                {t('invoices.review')}
            </Button>
        );
    }

    if (canWrite && invoice.status === 'extraction_failed') {
        return (
            <Button
                size="sm"
                variant="outline"
                onClick={() => router.post(`/invoices/${invoice.id}/retry`, {}, { preserveScroll: true })}
            >
                <RotateCcw className="h-3.5 w-3.5" />
                {t('invoices.retry')}
            </Button>
        );
    }

    return (
        <Button size="sm" variant="ghost" onClick={() => router.visit(`/invoices/${invoice.id}`)}>
            {t('invoices.view_details')}
        </Button>
    );
}
