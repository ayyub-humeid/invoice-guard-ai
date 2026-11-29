import { useState, useEffect } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import { Button } from '@/Components/ui/Button';
import {
    Table, TableHeader, TableBody, TableRow, TableHead, TableCell,
} from '@/Components/ui/Table';
import { ArrowRight, RotateCcw, AlertTriangle, Check, Clock, FileText } from 'lucide-react';
import { useTranslate } from '@/lib/useTranslate';
import { cn } from '@/lib/utils';
import echo from '@/bootstrap';
import type { PageProps, Invoice, InvoiceStatus, InvoiceEvent } from '@/types';

interface Props extends PageProps {
    invoice: Invoice;
}

// ── Status badge config (same as Index) ──
const statusConfig: Record<InvoiceStatus, { color: string; pulse?: boolean }> = {
    uploaded:           { color: 'badge-gray' },
    queued:             { color: 'badge-gray', pulse: true },
    extracting:         { color: 'badge-blue', pulse: true },
    extracted:          { color: 'badge-blue' },
    extraction_failed:  { color: 'bg-danger-bg text-danger' },
    matching:           { color: 'badge-blue' },
    needs_review:       { color: 'bg-warning-bg text-warning' },
    matched:            { color: 'bg-success-bg text-success' },
    duplicate_suspect:  { color: 'badge-orange' },
    pending_approval:   { color: 'badge-blue' },
    approved:           { color: 'bg-success-bg text-success' },
    partially_approved: { color: 'bg-warning-bg text-warning' },
    on_hold:            { color: 'badge-gray' },
    rejected:           { color: 'bg-danger-bg text-danger' },
    posted:             { color: 'bg-success-bg text-success' },
};

function getPipelineStep(status: InvoiceStatus): number {
    const map: Record<InvoiceStatus, number> = {
        uploaded: 0, queued: 0, duplicate_suspect: 0,
        extracting: 1, extracted: 1, extraction_failed: 1,
        matching: 2, needs_review: 2, matched: 2,
        pending_approval: 3, approved: 3, partially_approved: 3, on_hold: 3, rejected: 3, posted: 3,
    };
    return map[status] ?? 0;
}

function StatusBadge({ status, t }: { status: InvoiceStatus; t: ReturnType<typeof useTranslate> }) {
    const config = statusConfig[status];
    return (
        <span className={cn(
            'inline-flex items-center rounded px-2.5 py-1 text-xs font-medium',
            config?.color,
            config?.pulse && 'badge-pulse',
        )}>
            {t(`invoices.status_labels.${status}`)}
        </span>
    );
}

export default function InvoicesShow({ invoice }: Props) {
    const t = useTranslate();
    const [currentStatus, setCurrentStatus] = useState<InvoiceStatus>(invoice.status);
    const [statusChanged, setStatusChanged] = useState(false);

    // Listen to Echo for live status updates.
    useEffect(() => {
        const channel = echo.private(`invoices.${invoice.id}`);

        channel.listen('.InvoiceStatusChanged', (e: { id: number; status: InvoiceStatus; updated_at: string }) => {
            setCurrentStatus(e.status);
            setStatusChanged(true);
            setTimeout(() => setStatusChanged(false), 300);
        });

        return () => {
            echo.leave(`invoices.${invoice.id}`);
        };
    }, [invoice.id]);

    const currentStep = getPipelineStep(currentStatus);
    const pipelineSteps = [
        { label: t('invoices.pipeline.upload'), step: 0 },
        { label: t('invoices.pipeline.extract'), step: 1 },
        { label: t('invoices.pipeline.match'), step: 2 },
        { label: t('invoices.pipeline.review'), step: 3 },
    ];

    return (
        <AppLayout title={t('invoices.invoice_details')}>
            <Head title={`${invoice.original_filename ?? t('invoices.invoice_details')} — ${t('invoices.title')}`} />

            {/* ── Back link ── */}
            <div className="mb-4">
                <Link href="/invoices" className="text-sm text-gold hover:underline flex items-center gap-1">
                    <ArrowRight className="h-3 w-3 rtl:rotate-180" />
                    {t('invoices.back_to_list')}
                </Link>
            </div>

            {/* ── Invoice header card ── */}
            <div className={cn(
                'rounded-lg border border-border bg-surface-raised p-6 mb-6 transition-all',
                statusChanged && 'status-changed',
            )}>
                <div className="flex flex-col md:flex-row md:items-start md:justify-between gap-4">
                    <div className="space-y-2">
                        <div className="flex items-center gap-3">
                            <h2 className="text-lg font-bold text-primary">
                                <FileText className="inline h-5 w-5 me-2 text-muted" />
                                {invoice.original_filename ?? t('invoices.filename')}
                            </h2>
                            <StatusBadge status={currentStatus} t={t} />
                        </div>
                        <div className="grid grid-cols-2 md:grid-cols-4 gap-x-8 gap-y-2 text-sm">
                            <div>
                                <span className="text-muted block text-xs">{t('invoices.vendor')}</span>
                                <span className="text-primary font-medium">
                                    {invoice.vendor?.name ?? '—'}
                                </span>
                            </div>
                            <div>
                                <span className="text-muted block text-xs">{t('invoices.invoice_number')}</span>
                                <span className="text-primary font-medium">
                                    {invoice.invoice_number ?? '—'}
                                </span>
                            </div>
                            <div>
                                <span className="text-muted block text-xs">{t('invoices.invoice_date')}</span>
                                <span className="text-primary font-medium">
                                    {invoice.invoice_date ?? '—'}
                                </span>
                            </div>
                            <div>
                                <span className="text-muted block text-xs">{t('invoices.total')}</span>
                                <span className="text-primary font-medium">
                                    {invoice.total_amount > 0
                                        ? `${(invoice.total_amount / 100).toFixed(2)} ${invoice.currency}`
                                        : '—'}
                                </span>
                            </div>
                        </div>
                    </div>
                    <div className="flex gap-2 flex-shrink-0">
                        {currentStatus === 'extraction_failed' && (
                            <Button
                                variant="outline"
                                onClick={() => router.post(`/invoices/${invoice.id}/retry`, {}, { preserveScroll: true })}
                            >
                                <RotateCcw className="h-4 w-4" />
                                {t('invoices.retry')}
                            </Button>
                        )}
                        {(currentStatus === 'matched' || currentStatus === 'needs_review'
                            || currentStatus === 'partially_approved' || currentStatus === 'on_hold') && (
                            <Button
                                onClick={() => router.visit(`/invoices/${invoice.id}/review`)}
                            >
                                {t('invoices.review')}
                            </Button>
                        )}
                    </div>
                </div>

                {/* Duplicate warning */}
                {currentStatus === 'duplicate_suspect' && invoice.duplicate_of && (
                    <div className="mt-4 p-3 rounded-md bg-warning-bg border border-warning/20 flex items-center gap-3">
                        <AlertTriangle className="h-5 w-5 text-warning flex-shrink-0" />
                        <div>
                            <p className="text-sm font-medium text-warning">
                                {t('invoices.duplicate_of', { id: String(invoice.duplicate_of) })}
                            </p>
                            <Link
                                href={`/invoices/${invoice.duplicate_of}`}
                                className="text-xs text-warning hover:underline"
                            >
                                {t('invoices.view_details')}
                            </Link>
                        </div>
                    </div>
                )}
            </div>

            {/* ── 4-step pipeline visualization ── */}
            <div className="rounded-lg border border-border bg-surface-raised p-6 mb-6">
                <div className="flex items-center justify-between gap-2">
                    {pipelineSteps.map((ps, i) => {
                        const isCompleted = i < currentStep;
                        const isActive = i === currentStep;
                        return (
                            <div key={i} className="flex items-center flex-1 last:flex-none">
                                <div className="flex flex-col items-center gap-2">
                                    <div className={cn(
                                        'w-10 h-10 rounded-full flex items-center justify-center text-sm font-bold transition-all duration-300',
                                        isCompleted && 'bg-success text-white',
                                        isActive && 'bg-gold/15 text-gold border-2 border-gold',
                                        !isCompleted && !isActive && 'bg-surface text-muted border-2 border-border',
                                    )}>
                                        {isCompleted ? <Check className="h-5 w-5" /> : i + 1}
                                    </div>
                                    <span className={cn(
                                        'text-xs font-medium',
                                        isCompleted ? 'text-success' : isActive ? 'text-gold' : 'text-muted',
                                    )}>
                                        {ps.label}
                                    </span>
                                </div>
                                {i < pipelineSteps.length - 1 && (
                                    <div className={cn(
                                        'h-0.5 flex-1 mx-3 rounded transition-colors duration-300',
                                        isCompleted ? 'bg-success' : 'bg-border',
                                    )} />
                                )}
                            </div>
                        );
                    })}
                </div>
            </div>

            {/* ── Invoice lines ── */}
            <div className="rounded-lg border border-border bg-surface-raised mb-6">
                <div className="px-6 py-4 border-b border-border">
                    <h3 className="text-sm font-bold text-primary">{t('invoices.lines')}</h3>
                </div>
                {invoice.lines && invoice.lines.length > 0 ? (
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>#</TableHead>
                                <TableHead>{t('items.name')}</TableHead>
                                <TableHead>{t('items.sku')}</TableHead>
                                <TableHead className="text-end">{t('contracts.min_qty')}</TableHead>
                                <TableHead className="text-end">{t('contracts.agreed_price')}</TableHead>
                                <TableHead className="text-end">{t('invoices.total')}</TableHead>
                                <TableHead>{t('invoices.status')}</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {invoice.lines.map((line, idx) => (
                                <TableRow key={line.id}>
                                    <TableCell className="text-muted">{idx + 1}</TableCell>
                                    <TableCell className="font-medium">
                                        {line.item?.name ?? line.description ?? '—'}
                                    </TableCell>
                                    <TableCell className="text-secondary">
                                        {line.item?.sku ?? '—'}
                                    </TableCell>
                                    <TableCell className="text-end text-secondary">
                                        {line.quantity}
                                    </TableCell>
                                    <TableCell className="text-end text-secondary">
                                        {(line.unit_price / 100).toFixed(2)}
                                    </TableCell>
                                    <TableCell className="text-end font-medium">
                                        {(line.line_total / 100).toFixed(2)}
                                    </TableCell>
                                    <TableCell>
                                        <span className="text-xs text-secondary">{line.status}</span>
                                    </TableCell>
                                </TableRow>
                            ))}
                        </TableBody>
                    </Table>
                ) : (
                    <div className="px-6 py-8 text-center text-muted text-sm">
                        {t('invoices.no_lines')}
                    </div>
                )}
            </div>

            {/* ── Timeline (events) ── */}
            {invoice.events && invoice.events.length > 0 && (
                <div className="rounded-lg border border-border bg-surface-raised">
                    <div className="px-6 py-4 border-b border-border">
                        <h3 className="text-sm font-bold text-primary">{t('invoices.timeline')}</h3>
                    </div>
                    <div className="p-6">
                        <div className="space-y-4">
                            {invoice.events.map((event: InvoiceEvent) => (
                                <div key={event.id} className="flex items-start gap-3">
                                    <div className="w-8 h-8 rounded-full bg-surface border border-border flex items-center justify-center flex-shrink-0 mt-0.5">
                                        <Clock className="h-3.5 w-3.5 text-muted" />
                                    </div>
                                    <div className="flex-1 min-w-0">
                                        <div className="flex items-center gap-2 flex-wrap">
                                            <span className="text-sm font-medium text-primary">
                                                {event.event_type}
                                            </span>
                                            {event.from_status && event.to_status && (
                                                <span className="text-xs text-secondary">
                                                    {t(`invoices.status_labels.${event.from_status}`)}
                                                    {' → '}
                                                    {t(`invoices.status_labels.${event.to_status}`)}
                                                </span>
                                            )}
                                        </div>
                                        <p className="text-xs text-muted mt-0.5">
                                            {new Date(event.created_at).toLocaleString()}
                                        </p>
                                    </div>
                                </div>
                            ))}
                        </div>
                    </div>
                </div>
            )}
        </AppLayout>
    );
}
