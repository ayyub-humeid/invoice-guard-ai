import { useState, useCallback } from 'react';
import { Head, Link, router, useForm } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import { Button } from '@/Components/ui/Button';
import { Input } from '@/Components/ui/Input';
import { Label } from '@/Components/ui/Label';
import { Select } from '@/Components/ui/Select';
import {
    Dialog, DialogContent, DialogHeader, DialogTitle, DialogFooter,
} from '@/Components/ui/Dialog';
import { Pagination } from '@/Components/ui/Pagination';
import { Plus, Search, Layers, FileText, AlertTriangle, CheckCircle2, ArrowRight } from 'lucide-react';
import { useTranslate } from '@/lib/useTranslate';
import { cn } from '@/lib/utils';
import type { PageProps, Batch, BatchStatus, PaginatedData, Vendor } from '@/types';

interface Props extends PageProps {
    batches: PaginatedData<Batch>;
    filters: { search?: string; status?: string };
    vendors?: Vendor[];
}

const statusConfig: Record<BatchStatus, { chipClass: string; dotClass: string }> = {
    open:         { chipClass: 'bg-warning-bg text-warning border-warning/20',        dotClass: 'bg-warning' },
    under_review: { chipClass: 'bg-gold/10 text-gold border-gold/20',                 dotClass: 'bg-gold' },
    closed:       { chipClass: 'bg-success-bg text-success border-success/20',       dotClass: 'bg-success' },
    archived:     { chipClass: 'badge-gray',                                          dotClass: 'bg-muted' },
};

type BatchForm = {
    name: string;
    description: string;
    notes: string;
    vendor_id: string;
};

const emptyForm: BatchForm = {
    name: '',
    description: '',
    notes: '',
    vendor_id: '',
};

export default function BatchesIndex({ batches, filters, vendors = [] }: Props) {
    const t = useTranslate();
    const [dialogOpen, setDialogOpen] = useState(false);

    const form = useForm<BatchForm>({ ...emptyForm });

    const handleSearch = useCallback((value: string) => {
        router.get('/batches', { ...filters, search: value || undefined }, {
            preserveState: true,
            replace: true,
        });
    }, [filters]);

    const handleStatusFilter = (status: string) => {
        router.get('/batches', { ...filters, status: status || undefined }, {
            preserveState: true,
            replace: true,
        });
    };

    const openCreate = () => {
        form.setData({ ...emptyForm });
        form.clearErrors();
        setDialogOpen(true);
    };

    const handleSubmit = (e: React.FormEvent) => {
        e.preventDefault();
        form.post('/batches', {
            onSuccess: () => {
                setDialogOpen(false);
                form.reset();
            },
            preserveScroll: true,
        });
    };

    return (
        <AppLayout title={t('batches.title')}>
            <Head title={t('batches.title')} />

            {/* Header */}
            <div className="mb-6 flex flex-col gap-2 md:flex-row md:items-end md:justify-between">
                <div>
                    <h2 className="text-xl font-bold text-primary flex items-center gap-2">
                        <Layers className="h-5 w-5 text-gold" />
                        {t('batches.title')}
                    </h2>
                    <p className="text-sm text-secondary mt-1">{t('batches.subtitle')}</p>
                </div>
                <Button onClick={openCreate}>
                    <Plus className="h-4 w-4" />
                    {t('batches.create')}
                </Button>
            </div>

            {/* Filter row */}
            <div className="mb-5 flex flex-col sm:flex-row gap-3">
                <div className="relative flex-1 max-w-md">
                    <Search className="absolute start-3 top-1/2 -translate-y-1/2 h-4 w-4 text-muted" />
                    <Input
                        type="search"
                        placeholder={t('search')}
                        defaultValue={filters.search ?? ''}
                        onChange={(e) => handleSearch(e.target.value)}
                        className="ps-9"
                    />
                </div>
                <Select
                    value={filters.status ?? ''}
                    onChange={(e) => handleStatusFilter(e.target.value)}
                    className="sm:w-48"
                >
                    <option value="">{t('batches.all_statuses')}</option>
                    {(['open', 'under_review', 'closed', 'archived'] as BatchStatus[]).map((s) => (
                        <option key={s} value={s}>{t(`batches.status_labels.${s}`)}</option>
                    ))}
                </Select>
            </div>

            {/* Grid of batch cards */}
            {batches.data.length === 0 ? (
                <div className="rounded-lg border border-border bg-surface-raised p-12 text-center">
                    <Layers className="h-10 w-10 mx-auto text-muted mb-3" />
                    <p className="text-sm text-secondary">{t('batches.empty')}</p>
                    <Button onClick={openCreate} className="mt-4">
                        <Plus className="h-4 w-4" />
                        {t('batches.create')}
                    </Button>
                </div>
            ) : (
                <div className="grid gap-4 grid-cols-1 md:grid-cols-2 lg:grid-cols-3">
                    {batches.data.map((batch) => (
                        <BatchCard key={batch.id} batch={batch} t={t} />
                    ))}
                </div>
            )}

            <div className="mt-6">
                <Pagination
                    links={batches.links}
                    from={batches.from}
                    to={batches.to}
                    total={batches.total}
                />
            </div>

            {/* Create dialog */}
            <Dialog open={dialogOpen} onClose={() => setDialogOpen(false)}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>{t('batches.create')}</DialogTitle>
                    </DialogHeader>
                    <form onSubmit={handleSubmit} className="space-y-4">
                        <div>
                            <Label htmlFor="name">{t('batches.name')}</Label>
                            <Input
                                id="name"
                                value={form.data.name}
                                onChange={(e) => form.setData('name', e.target.value)}
                                placeholder={t('batches.name_placeholder')}
                                autoFocus
                            />
                            {form.errors.name && (
                                <p className="mt-1 text-xs text-danger">{form.errors.name}</p>
                            )}
                        </div>

                        <div>
                            <Label htmlFor="description">{t('batches.description')}</Label>
                            <Input
                                id="description"
                                value={form.data.description}
                                onChange={(e) => form.setData('description', e.target.value)}
                                placeholder={t('batches.description_placeholder')}
                            />
                        </div>

                        {vendors.length > 0 && (
                            <div>
                                <Label htmlFor="vendor_id">{t('batches.vendor')}</Label>
                                <Select
                                    id="vendor_id"
                                    value={form.data.vendor_id}
                                    onChange={(e) => form.setData('vendor_id', e.target.value)}
                                >
                                    <option value="">{t('batches.vendor_all')}</option>
                                    {vendors.map((v) => (
                                        <option key={v.id} value={v.id}>{v.name}</option>
                                    ))}
                                </Select>
                            </div>
                        )}

                        <div>
                            <Label htmlFor="notes">{t('batches.notes')}</Label>
                            <textarea
                                id="notes"
                                rows={3}
                                className="flex w-full rounded-md border border-border bg-surface-raised px-3 py-1.5 text-sm text-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:border-ring"
                                value={form.data.notes}
                                onChange={(e) => form.setData('notes', e.target.value)}
                                placeholder={t('batches.notes_placeholder')}
                            />
                        </div>

                        <DialogFooter>
                            <Button type="button" variant="outline" onClick={() => setDialogOpen(false)}>
                                {t('cancel')}
                            </Button>
                            <Button type="submit" disabled={form.processing}>
                                {form.processing ? '...' : t('save')}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
        </AppLayout>
    );
}

function BatchCard({ batch, t }: { batch: Batch; t: ReturnType<typeof useTranslate> }) {
    const config = statusConfig[batch.status];
    const count = batch.invoices_count ?? 0;

    return (
        <Link
            href={`/batches/${batch.id}`}
            className="group block rounded-lg border border-border bg-surface-raised p-5 transition-all duration-150 hover:border-gold/40 hover:shadow-sm"
        >
            {/* Header row */}
            <div className="flex items-start justify-between gap-3 mb-3">
                <div className="min-w-0 flex-1">
                    <h3 className="text-base font-bold text-primary truncate group-hover:text-gold transition-colors">
                        {batch.name}
                    </h3>
                    {batch.description && (
                        <p className="text-xs text-secondary mt-0.5 line-clamp-2">
                            {batch.description}
                        </p>
                    )}
                </div>
                <span className={cn(
                    'inline-flex items-center gap-1.5 rounded px-2 py-0.5 text-xs font-medium border shrink-0',
                    config.chipClass,
                )}>
                    <span className={cn('h-1.5 w-1.5 rounded-full', config.dotClass)} />
                    {t(`batches.status_labels.${batch.status}`)}
                </span>
            </div>

            {/* Stats row */}
            <div className="flex items-center gap-4 text-xs text-secondary mb-3">
                <span className="flex items-center gap-1.5">
                    <FileText className="h-3.5 w-3.5 text-muted" />
                    {t('batches.invoice_count', { count: String(count) })}
                </span>
                {batch.vendor && (
                    <span className="text-muted truncate">· {batch.vendor.name}</span>
                )}
            </div>

            {/* Footer */}
            <div className="flex items-center justify-between pt-3 border-t border-border">
                <span className="text-xs text-muted">
                    {batch.creator?.name ?? '—'}
                </span>
                <span className="text-xs text-gold flex items-center gap-1 group-hover:gap-2 transition-all">
                    {t('batches.view_batch')}
                    <ArrowRight className="h-3 w-3 rtl:rotate-180" />
                </span>
            </div>
        </Link>
    );
}
