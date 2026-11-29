import { useState } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import { Button } from '@/Components/ui/Button';
import {
    Dialog, DialogContent, DialogHeader, DialogTitle, DialogFooter,
} from '@/Components/ui/Dialog';
import {
    Table, TableHeader, TableBody, TableRow, TableHead, TableCell,
} from '@/Components/ui/Table';
import {
    ArrowRight, FileText, Archive, Trash2, AlertTriangle,
    TrendingUp, CheckCircle2, Clock, Layers,
} from 'lucide-react';
import { useTranslate } from '@/lib/useTranslate';
import { cn } from '@/lib/utils';
import type { PageProps, Batch, BatchStatus, BatchMetrics, Invoice } from '@/types';

interface Props extends PageProps {
    batch: Batch;
    invoices: Invoice[];
    metrics: BatchMetrics;
}

const statusConfig: Record<BatchStatus, { chipClass: string; dotClass: string }> = {
    open:         { chipClass: 'bg-warning-bg text-warning border-warning/20',        dotClass: 'bg-warning' },
    under_review: { chipClass: 'bg-gold/10 text-gold border-gold/20',                 dotClass: 'bg-gold' },
    closed:       { chipClass: 'bg-success-bg text-success border-success/20',       dotClass: 'bg-success' },
    archived:     { chipClass: 'badge-gray',                                          dotClass: 'bg-muted' },
};

export default function BatchesShow({ batch, invoices, metrics }: Props) {
    const t = useTranslate();
    const [archiveOpen, setArchiveOpen] = useState(false);
    const [deleteOpen, setDeleteOpen] = useState(false);

    const config = statusConfig[batch.status];
    const progressPct = Math.round(metrics.progress * 100);
    const isArchivedOrClosed = batch.status === 'archived';

    const handleArchive = () => {
        router.post(`/batches/${batch.id}/archive`, {}, {
            onSuccess: () => setArchiveOpen(false),
            preserveScroll: true,
        });
    };

    const handleDelete = () => {
        router.delete(`/batches/${batch.id}`, {
            onSuccess: () => setDeleteOpen(false),
        });
    };

    return (
        <AppLayout title={batch.name}>
            <Head title={`${batch.name} — ${t('batches.title')}`} />

            {/* Back link */}
            <div className="mb-4">
                <Link href="/batches" className="text-sm text-gold hover:underline flex items-center gap-1">
                    <ArrowRight className="h-3 w-3 rtl:rotate-180" />
                    {t('batches.back_to_list')}
                </Link>
            </div>

            {/* Header card */}
            <div className="rounded-lg border border-border bg-surface-raised p-6 mb-6">
                <div className="flex flex-col md:flex-row md:items-start md:justify-between gap-4">
                    <div className="min-w-0 flex-1">
                        <div className="flex items-center gap-3 flex-wrap mb-2">
                            <h2 className="text-lg font-bold text-primary flex items-center gap-2">
                                <Layers className="h-5 w-5 text-gold" />
                                {batch.name}
                            </h2>
                            <span className={cn(
                                'inline-flex items-center gap-1.5 rounded px-2 py-0.5 text-xs font-medium border',
                                config.chipClass,
                            )}>
                                <span className={cn('h-1.5 w-1.5 rounded-full', config.dotClass)} />
                                {t(`batches.status_labels.${batch.status}`)}
                            </span>
                        </div>
                        {batch.description && (
                            <p className="text-sm text-secondary">{batch.description}</p>
                        )}
                        <div className="flex flex-wrap items-center gap-4 mt-3 text-xs text-muted">
                            <span>{t('batches.creator')}: <span className="text-secondary">{batch.creator?.name ?? '—'}</span></span>
                            {batch.vendor && (
                                <span>{t('batches.vendor')}: <span className="text-secondary">{batch.vendor.name}</span></span>
                            )}
                        </div>
                    </div>
                    <div className="flex gap-2 shrink-0">
                        {!isArchivedOrClosed && (
                            <Button variant="outline" size="sm" onClick={() => setArchiveOpen(true)}>
                                <Archive className="h-4 w-4" />
                                {t('batches.archive')}
                            </Button>
                        )}
                        <Button variant="outline" size="sm" className="text-danger border-danger/30 hover:bg-danger-bg" onClick={() => setDeleteOpen(true)}>
                            <Trash2 className="h-4 w-4" />
                            {t('batches.delete')}
                        </Button>
                    </div>
                </div>

                {batch.notes && (
                    <div className="mt-4 p-3 rounded-md bg-surface border border-border">
                        <p className="text-sm text-secondary whitespace-pre-line">{batch.notes}</p>
                    </div>
                )}
            </div>

            {/* Metrics row */}
            <div className="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
                <MetricTile
                    icon={FileText}
                    label={t('batches.metrics.invoices')}
                    value={String(metrics.invoice_count)}
                    tone="neutral"
                />
                <MetricTile
                    icon={AlertTriangle}
                    label={t('batches.metrics.flagged')}
                    value={String(metrics.flagged_count)}
                    tone={metrics.flagged_count > 0 ? 'warning' : 'neutral'}
                />
                <MetricTile
                    icon={TrendingUp}
                    label={t('batches.metrics.overcharge')}
                    value={metrics.total_overcharge > 0
                        ? `₪${(metrics.total_overcharge / 100).toFixed(2)}`
                        : '—'}
                    tone={metrics.total_overcharge > 0 ? 'danger' : 'neutral'}
                />
                <MetricTile
                    icon={CheckCircle2}
                    label={t('batches.metrics.progress')}
                    value={`${progressPct}%`}
                    tone={progressPct === 100 ? 'success' : 'neutral'}
                    footer={(
                        <div className="mt-2 h-1 w-full rounded-full bg-border overflow-hidden">
                            <div
                                className="h-full bg-gold transition-all duration-500"
                                style={{ width: `${progressPct}%` }}
                            />
                        </div>
                    )}
                />
            </div>

            {/* Invoices table */}
            <div className="rounded-lg border border-border bg-surface-raised">
                <div className="px-6 py-4 border-b border-border">
                    <h3 className="text-sm font-bold text-primary">
                        {t('batches.invoices_in_batch')}
                    </h3>
                </div>

                {invoices.length === 0 ? (
                    <div className="px-6 py-10 text-center text-sm text-muted">
                        {t('batches.no_invoices')}
                    </div>
                ) : (
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>{t('invoices.filename')}</TableHead>
                                <TableHead>{t('invoices.vendor')}</TableHead>
                                <TableHead>{t('invoices.invoice_number')}</TableHead>
                                <TableHead>{t('invoices.invoice_date')}</TableHead>
                                <TableHead>{t('invoices.status')}</TableHead>
                                <TableHead className="text-end"></TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {invoices.map((inv) => (
                                <TableRow key={inv.id}>
                                    <TableCell className="font-medium">
                                        {inv.original_filename ?? '—'}
                                    </TableCell>
                                    <TableCell className="text-secondary">
                                        {inv.vendor?.name ?? '—'}
                                    </TableCell>
                                    <TableCell className="text-secondary">
                                        {inv.invoice_number ?? '—'}
                                    </TableCell>
                                    <TableCell className="text-secondary">
                                        {inv.invoice_date ?? '—'}
                                    </TableCell>
                                    <TableCell>
                                        <span className="text-xs text-secondary">
                                            {t(`invoices.status_labels.${inv.status}`)}
                                        </span>
                                    </TableCell>
                                    <TableCell className="text-end">
                                        <Link
                                            href={`/invoices/${inv.id}`}
                                            className="text-xs text-gold hover:underline inline-flex items-center gap-1"
                                        >
                                            {t('invoices.view_details')}
                                            <ArrowRight className="h-3 w-3 rtl:rotate-180" />
                                        </Link>
                                    </TableCell>
                                </TableRow>
                            ))}
                        </TableBody>
                    </Table>
                )}
            </div>

            {/* Archive confirmation */}
            <Dialog open={archiveOpen} onClose={() => setArchiveOpen(false)}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>{t('batches.confirm_archive')}</DialogTitle>
                    </DialogHeader>
                    <p className="text-sm text-secondary">{batch.name}</p>
                    <DialogFooter>
                        <Button variant="outline" onClick={() => setArchiveOpen(false)}>
                            {t('cancel')}
                        </Button>
                        <Button onClick={handleArchive}>
                            <Archive className="h-4 w-4" />
                            {t('batches.archive')}
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>

            {/* Delete confirmation */}
            <Dialog open={deleteOpen} onClose={() => setDeleteOpen(false)}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>{t('batches.confirm_delete')}</DialogTitle>
                    </DialogHeader>
                    <p className="text-sm text-secondary">{batch.name}</p>
                    <DialogFooter>
                        <Button variant="outline" onClick={() => setDeleteOpen(false)}>
                            {t('cancel')}
                        </Button>
                        <Button variant="destructive" onClick={handleDelete}>
                            <Trash2 className="h-4 w-4" />
                            {t('batches.delete')}
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </AppLayout>
    );
}

type Tone = 'neutral' | 'success' | 'warning' | 'danger';

function MetricTile({
    icon: Icon,
    label,
    value,
    tone,
    footer,
}: {
    icon: typeof FileText;
    label: string;
    value: string;
    tone: Tone;
    footer?: React.ReactNode;
}) {
    const toneClass: Record<Tone, string> = {
        neutral: 'text-primary',
        success: 'text-success',
        warning: 'text-warning',
        danger:  'text-danger',
    };

    const iconClass: Record<Tone, string> = {
        neutral: 'text-muted',
        success: 'text-success',
        warning: 'text-warning',
        danger:  'text-danger',
    };

    return (
        <div className="rounded-lg border border-border bg-surface-raised p-4">
            <div className="flex items-center gap-2 mb-2">
                <Icon className={cn('h-4 w-4', iconClass[tone])} />
                <span className="text-xs text-muted font-medium uppercase tracking-wide">
                    {label}
                </span>
            </div>
            <div className={cn('text-2xl font-bold tabular-nums', toneClass[tone])}>
                {value}
            </div>
            {footer}
        </div>
    );
}
