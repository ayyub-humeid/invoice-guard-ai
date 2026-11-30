import { useState } from 'react';
import { Head, router } from '@inertiajs/react';
import { Archive, Trash2 } from 'lucide-react';
import AppLayout from '@/Layouts/AppLayout';
import { BackLink } from '@/Components/BackLink';
import { ConfirmDialog } from '@/Components/ConfirmDialog';
import { BatchHeader } from '@/Components/batches/BatchHeader';
import { BatchInvoicesTable } from '@/Components/batches/BatchInvoicesTable';
import { BatchMetricsRow } from '@/Components/batches/BatchMetricsRow';
import { useTranslate } from '@/lib/useTranslate';
import type { Batch, BatchMetrics, Invoice, PageProps } from '@/types';

interface Props extends PageProps {
    batch: Batch;
    invoices: Invoice[];
    metrics: BatchMetrics;
}

export default function BatchesShow({ batch, invoices, metrics }: Props) {
    const t = useTranslate();
    const [confirming, setConfirming] = useState<'archive' | 'delete' | null>(null);
    const close = () => setConfirming(null);

    const archive = () => router.post(`/batches/${batch.id}/archive`, {}, { onSuccess: close, preserveScroll: true });
    const destroy = () => router.delete(`/batches/${batch.id}`, { onSuccess: close });

    return (
        <AppLayout title={batch.name}>
            <Head title={`${batch.name} — ${t('batches.title')}`} />

            <BackLink href="/batches" label={t('batches.back_to_list')} />
            <BatchHeader
                batch={batch}
                onArchive={() => setConfirming('archive')}
                onDelete={() => setConfirming('delete')}
            />
            <BatchMetricsRow metrics={metrics} />
            <BatchInvoicesTable invoices={invoices} />

            <ConfirmDialog
                open={confirming === 'archive'}
                title={t('batches.confirm_archive')}
                description={batch.name}
                confirmLabel={t('batches.archive')}
                icon={<Archive className="h-4 w-4" />}
                onConfirm={archive}
                onClose={close}
            />
            <ConfirmDialog
                open={confirming === 'delete'}
                title={t('batches.confirm_delete')}
                description={batch.name}
                confirmLabel={t('batches.delete')}
                icon={<Trash2 className="h-4 w-4" />}
                destructive
                onConfirm={destroy}
                onClose={close}
            />
        </AppLayout>
    );
}
