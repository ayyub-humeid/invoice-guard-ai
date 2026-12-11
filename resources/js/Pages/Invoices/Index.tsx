import { useEffect, useState } from 'react';
import { useCanWrite } from '@/lib/useCanWrite';
import { Head } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import { BatchFormDialog } from '@/Components/batches/BatchFormDialog';
import { BatchSidebar } from '@/Components/invoices/workspace/BatchSidebar';
import { FileDropArea } from '@/Components/invoices/workspace/FileDropArea';
import type { Filters, View } from '@/Components/invoices/workspace/filters';
import { InvoiceTable } from '@/Components/invoices/workspace/InvoiceTable';
import { MoveBar } from '@/Components/invoices/workspace/MoveBar';
import { UploadNotices } from '@/Components/invoices/workspace/UploadNotices';
import { useInvoiceUpload } from '@/Components/invoices/workspace/useInvoiceUpload';
import { useLiveInvoices } from '@/Components/invoices/workspace/useLiveInvoices';
import { WorkspaceHeader } from '@/Components/invoices/workspace/WorkspaceHeader';
import { WorkspaceToolbar } from '@/Components/invoices/workspace/WorkspaceToolbar';
import { Pagination } from '@/Components/ui/Pagination';
import { useTranslate } from '@/lib/useTranslate';
import type { Batch, BatchMetrics, Invoice, PageProps, PaginatedData } from '@/types';

interface Props extends PageProps {
    invoices: PaginatedData<Invoice>;
    viewCounts: Record<View, number>;
    totals: { all: number; unassigned: number };
    batches: Batch[];
    selectedBatch: (Batch & { metrics: BatchMetrics }) | null;
    filters: Filters;
    errors: Record<string, string>;
    canDelete: boolean;
}

export default function InvoicesIndex({
    invoices, viewCounts, totals, batches, selectedBatch, filters, errors, canDelete,
}: Props) {
    const t = useTranslate();
    const canWrite = useCanWrite();
    const [selected, setSelected] = useState<number[]>([]);
    const [dialog, setDialog] = useState<{ open: boolean; batch: Batch | null }>({ open: false, batch: null });
    const { upload, progress, skipped } = useInvoiceUpload(selectedBatch);

    useLiveInvoices(invoices.data.map((invoice) => invoice.id));

    // A new list means the old selection no longer applies.
    useEffect(() => setSelected([]), [filters.batch, filters.view, filters.search, invoices.current_page]);

    const title = selectedBatch?.name
        ?? t(filters.batch === 'none' ? 'invoices.unassigned' : 'invoices.all_invoices');

    const uploadErrors = Object.entries(errors ?? {})
        .filter(([key]) => /^(files|batch_id|batch|invoice_ids)/.test(key))
        .map(([, message]) => message);

    const emptyMessage = () => {
        if (filters.search) return t('invoices.empty_search');
        if (filters.view) return t('invoices.empty_view');

        return selectedBatch ? t('invoices.empty_batch') : t('invoices.no_invoices');
    };

    return (
        <AppLayout title={t('invoices.title')}>
            <Head title={t('invoices.title')} />

            <div className="grid gap-4 lg:grid-cols-[17rem_minmax(0,1fr)] lg:gap-6">
                <BatchSidebar
                    batches={batches}
                    totals={totals}
                    filters={filters}
                    onCreate={() => setDialog({ open: true, batch: null })}
                />

                <FileDropArea
                    disabled={!canWrite || selectedBatch?.status === 'archived'}
                    label={selectedBatch
                        ? t('invoices.drop_into', { name: selectedBatch.name })
                        : t('invoices.drop_here')}
                    onFiles={upload}
                >
                    <WorkspaceHeader
                        title={title}
                        batch={selectedBatch}
                        currency={invoices.data[0]?.currency ?? 'ILS'}
                        uploading={progress !== null}
                        onUpload={upload}
                        onEdit={(batch) => setDialog({ open: true, batch })}
                    />
                    <UploadNotices progress={progress} skipped={skipped} errors={uploadErrors} />

                    <div className="rounded-lg border border-border bg-surface-raised">
                        <WorkspaceToolbar filters={filters} counts={viewCounts} />

                        {selected.length > 0 && (
                            <MoveBar selected={selected} batches={batches} onClear={() => setSelected([])} />
                        )}

                        {invoices.data.length === 0 ? (
                            <p className="px-6 py-14 text-center text-sm text-secondary">{emptyMessage()}</p>
                        ) : (
                            <InvoiceTable
                                invoices={invoices.data}
                                selected={selected}
                                onSelect={setSelected}
                                showBatch={!filters.batch}
                                canDelete={canDelete}
                            />
                        )}

                        <Pagination
                            links={invoices.links}
                            from={invoices.from}
                            to={invoices.to}
                            total={invoices.total}
                        />
                    </div>
                </FileDropArea>
            </div>

            <BatchFormDialog
                open={dialog.open}
                batch={dialog.batch}
                returnTo="invoices"
                onClose={() => setDialog({ open: false, batch: null })}
            />
        </AppLayout>
    );
}
