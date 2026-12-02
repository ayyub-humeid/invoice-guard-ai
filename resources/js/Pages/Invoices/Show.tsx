import { Head, Link } from '@inertiajs/react';
import { Package } from 'lucide-react';
import { buttonVariants } from '@/Components/ui/Button';
import AppLayout from '@/Layouts/AppLayout';
import { BackLink } from '@/Components/BackLink';
import { EventTimeline } from '@/Components/invoices/detail/EventTimeline';
import { InvoiceLinesTable } from '@/Components/invoices/detail/InvoiceLinesTable';
import { InvoiceSummaryCard } from '@/Components/invoices/detail/InvoiceSummaryCard';
import { PipelineSteps } from '@/Components/invoices/detail/PipelineSteps';
import { useLiveStatus } from '@/Components/invoices/detail/useLiveStatus';
import { DeleteInvoiceButton } from '@/Components/invoices/workspace/DeleteInvoiceButton';
import { useTranslate } from '@/lib/useTranslate';
import type { Invoice, PageProps } from '@/types';

interface Props extends PageProps {
    invoice: Invoice;
    canDelete: boolean;
    canReceive: boolean;
}

export default function InvoicesShow({ invoice, canDelete, canReceive }: Props) {
    const t = useTranslate();
    const { status, changed } = useLiveStatus(invoice.id, invoice.status);

    return (
        <AppLayout title={t('invoices.invoice_details')}>
            <Head title={`${invoice.original_filename ?? t('invoices.invoice_details')} — ${t('invoices.title')}`} />

            <div className="mb-4 flex items-center justify-between gap-4">
                <BackLink href="/invoices" label={t('invoices.back_to_list')} />
                <div className="flex items-center gap-2">
                    {canReceive && (
                        <Link href={`/invoices/${invoice.id}/receive`} className={buttonVariants({ variant: 'outline', size: 'sm' })}>
                            <Package className="h-4 w-4" />
                            {t('receiving.title')}
                        </Link>
                    )}
                    {canDelete && <DeleteInvoiceButton invoice={invoice} />}
                </div>
            </div>
            <InvoiceSummaryCard invoice={invoice} status={status} highlight={changed} />
            <PipelineSteps status={status} extracted={(invoice.lines?.length ?? 0) > 0} />
            <InvoiceLinesTable lines={invoice.lines ?? []} />
            <EventTimeline events={invoice.events ?? []} />
        </AppLayout>
    );
}
