import { useState } from 'react';
import { useCanWrite } from '@/lib/useCanWrite';
import { Head, router } from '@inertiajs/react';
import { Layers, Plus, Search } from 'lucide-react';
import AppLayout from '@/Layouts/AppLayout';
import { BatchCard } from '@/Components/batches/BatchCard';
import { BatchFormDialog } from '@/Components/batches/BatchFormDialog';
import { batchStatuses } from '@/Components/batches/BatchStatusChip';
import { Button } from '@/Components/ui/Button';
import { Input } from '@/Components/ui/Input';
import { Pagination } from '@/Components/ui/Pagination';
import { Select } from '@/Components/ui/Select';
import { useTranslate } from '@/lib/useTranslate';
import type { Batch, PageProps, PaginatedData, Vendor } from '@/types';

interface Props extends PageProps {
    batches: PaginatedData<Batch>;
    filters: { search?: string; status?: string };
    vendors?: Vendor[];
}

export default function BatchesIndex({ batches, filters, vendors = [] }: Props) {
    const t = useTranslate();
    const canWrite = useCanWrite();
    const [creating, setCreating] = useState(false);

    const applyFilters = (changes: Props['filters']) => {
        router.get('/batches', { ...filters, ...changes }, { preserveState: true, replace: true });
    };

    const createButton = canWrite && (
        <Button onClick={() => setCreating(true)}>
            <Plus className="h-4 w-4" />
            {t('batches.create')}
        </Button>
    );

    return (
        <AppLayout title={t('batches.title')}>
            <Head title={t('batches.title')} />

            <div className="mb-6 flex flex-col gap-2 md:flex-row md:items-end md:justify-between">
                <div>
                    <h2 className="flex items-center gap-2 text-xl font-bold text-primary">
                        <Layers className="h-5 w-5 text-gold" />
                        {t('batches.title')}
                    </h2>
                    <p className="mt-1 text-sm text-secondary">{t('batches.subtitle')}</p>
                </div>
                {createButton}
            </div>

            <div className="mb-5 flex flex-col gap-3 sm:flex-row">
                <div className="relative max-w-md flex-1">
                    <Search className="absolute start-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted" />
                    <Input
                        type="search"
                        placeholder={t('search')}
                        defaultValue={filters.search ?? ''}
                        onChange={(e) => applyFilters({ search: e.target.value || undefined })}
                        className="ps-9"
                    />
                </div>
                <Select
                    value={filters.status ?? ''}
                    onChange={(e) => applyFilters({ status: e.target.value || undefined })}
                    className="sm:w-48"
                >
                    <option value="">{t('batches.all_statuses')}</option>
                    {batchStatuses.map((status) => (
                        <option key={status} value={status}>{t(`batches.status_labels.${status}`)}</option>
                    ))}
                </Select>
            </div>

            {batches.data.length === 0 ? (
                <div className="rounded-lg border border-border bg-surface-raised p-12 text-center">
                    <Layers className="mx-auto mb-3 h-10 w-10 text-muted" />
                    <p className="mb-4 text-sm text-secondary">{t('batches.empty')}</p>
                    {createButton}
                </div>
            ) : (
                <div className="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
                    {batches.data.map((batch) => <BatchCard key={batch.id} batch={batch} />)}
                </div>
            )}

            <div className="mt-6">
                <Pagination links={batches.links} from={batches.from} to={batches.to} total={batches.total} />
            </div>

            <BatchFormDialog open={creating} batch={null} vendors={vendors} onClose={() => setCreating(false)} />
        </AppLayout>
    );
}
