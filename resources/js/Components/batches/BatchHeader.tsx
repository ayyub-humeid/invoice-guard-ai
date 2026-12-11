import { Archive, Layers, Trash2 } from 'lucide-react';
import { useCanWrite } from '@/lib/useCanWrite';
import { BatchStatusChip } from '@/Components/batches/BatchStatusChip';
import { Button } from '@/Components/ui/Button';
import { useTranslate } from '@/lib/useTranslate';
import type { Batch } from '@/types';

interface Props {
    batch: Batch;
    onArchive: () => void;
    onDelete: () => void;
}

export function BatchHeader({ batch, onArchive, onDelete }: Props) {
    const t = useTranslate();
    const canWrite = useCanWrite();

    return (
        <div className="mb-6 rounded-lg border border-border bg-surface-raised p-6">
            <div className="flex flex-col gap-4 md:flex-row md:items-start md:justify-between">
                <div className="min-w-0 flex-1">
                    <div className="mb-2 flex flex-wrap items-center gap-3">
                        <h2 className="flex items-center gap-2 text-lg font-bold text-primary">
                            <Layers className="h-5 w-5 text-gold" />
                            {batch.name}
                        </h2>
                        <BatchStatusChip status={batch.status} />
                    </div>
                    {batch.description && <p className="text-sm text-secondary">{batch.description}</p>}
                    <div className="mt-3 flex flex-wrap items-center gap-4 text-xs text-muted">
                        <span>
                            {t('batches.creator')}: <span className="text-secondary">{batch.creator?.name ?? '—'}</span>
                        </span>
                        {batch.vendor && (
                            <span>
                                {t('batches.vendor')}: <span className="text-secondary">{batch.vendor.name}</span>
                            </span>
                        )}
                    </div>
                </div>
                <div className={canWrite ? 'flex shrink-0 gap-2' : 'hidden'}>
                    {batch.status !== 'archived' && (
                        <Button variant="outline" size="sm" onClick={onArchive}>
                            <Archive className="h-4 w-4" />
                            {t('batches.archive')}
                        </Button>
                    )}
                    <Button
                        variant="outline"
                        size="sm"
                        className="border-danger/30 text-danger hover:bg-danger-bg"
                        onClick={onDelete}
                    >
                        <Trash2 className="h-4 w-4" />
                        {t('batches.delete')}
                    </Button>
                </div>
            </div>

            {batch.notes && (
                <div className="mt-4 rounded-md border border-border bg-surface p-3">
                    <p className="whitespace-pre-line text-sm text-secondary">{batch.notes}</p>
                </div>
            )}
        </div>
    );
}
