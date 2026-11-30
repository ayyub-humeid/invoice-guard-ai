import { Head } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import { BackLink } from '@/Components/BackLink';
import { EventTimeline } from '@/Components/invoices/detail/EventTimeline';
import { InvoiceLinesTable } from '@/Components/invoices/detail/InvoiceLinesTable';
import { InvoiceSummaryCard } from '@/Components/invoices/detail/InvoiceSummaryCard';
import { PipelineSteps } from '@/Components/invoices/detail/PipelineSteps';
import { useLiveStatus } from '@/Components/invoices/detail/useLiveStatus';
import { useTranslate } from '@/lib/useTranslate';
import type { Invoice, PageProps } from '@/types';

interface Props extends PageProps {
    invoice: Invoice;
}

export default function InvoicesShow({ invoice }: Props) {
    const t = useTranslate();
    const { status, changed } = useLiveStatus(invoice.id, invoice.status);

    return (
        <AppLayout title={t('invoices.invoice_details')}>
            <Head title={`${invoice.original_filename ?? t('invoices.invoice_details')} — ${t('invoices.title')}`} />

            <BackLink href="/invoices" label={t('invoices.back_to_list')} />
            <InvoiceSummaryCard invoice={invoice} status={status} highlight={changed} />
            <PipelineSteps status={status} />
            <InvoiceLinesTable lines={invoice.lines ?? []} />
            <EventTimeline events={invoice.events ?? []} />
        </AppLayout>
    );
}
