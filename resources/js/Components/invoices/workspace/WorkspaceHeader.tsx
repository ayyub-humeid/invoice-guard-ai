import { useRef } from 'react';
import { useCanWrite } from '@/lib/useCanWrite';
import { Pencil, Upload } from 'lucide-react';
import { SelectedBatchSummary } from '@/Components/invoices/workspace/SelectedBatchSummary';
import { Button } from '@/Components/ui/Button';
import { useTranslate } from '@/lib/useTranslate';
import type { Batch, BatchMetrics } from '@/types';

interface Props {
    title: string;
    batch: (Batch & { metrics: BatchMetrics }) | null;
    currency: string;
    uploading: boolean;
    onUpload: (files: FileList) => void;
    onEdit: (batch: Batch) => void;
}

export function WorkspaceHeader({ title, batch, currency, uploading, onUpload, onEdit }: Props) {
    const t = useTranslate();
    const canWrite = useCanWrite();
    const fileInput = useRef<HTMLInputElement>(null);
    const archived = batch?.status === 'archived';

    return (
        <header className="mb-4 flex flex-wrap items-start justify-between gap-3">
            <div className="min-w-0 flex-1">
                <div className="flex items-center gap-2">
                    <h2 className="truncate text-xl font-bold text-primary">{title}</h2>
                    {canWrite && batch && !archived && (
                        <Button
                            variant="ghost"
                            size="icon"
                            className="h-8 w-8 shrink-0"
                            aria-label={t('batches.edit')}
                            title={t('batches.edit')}
                            onClick={() => onEdit(batch)}
                        >
                            <Pencil className="h-4 w-4" />
                        </Button>
                    )}
                </div>
                {batch && <SelectedBatchSummary batch={batch} currency={currency} />}
                {archived && <p className="mt-2 text-sm text-secondary">{t('invoices.archived_no_upload')}</p>}
            </div>

            <input
                ref={fileInput}
                type="file"
                multiple
                accept=".pdf,.jpg,.jpeg,.png"
                className="hidden"
                onChange={(e) => {
                    if (e.target.files) onUpload(e.target.files);
                    e.target.value = '';
                }}
            />
            {canWrite && (
                <Button disabled={archived || uploading} onClick={() => fileInput.current?.click()}>
                    <Upload className="h-4 w-4" />
                    {t('invoices.upload')}
                </Button>
            )}
        </header>
    );
}
