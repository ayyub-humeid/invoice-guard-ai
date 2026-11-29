import { useEffect, useRef, useState } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import { Button } from '@/Components/ui/Button';
import { Checkbox } from '@/Components/ui/Checkbox';
import { Input } from '@/Components/ui/Input';
import { Select } from '@/Components/ui/Select';
import { Pagination } from '@/Components/ui/Pagination';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/Components/ui/Table';
import { BatchDialog } from '@/Components/invoices/BatchDialog';
import { BatchSidebar, visitInvoices, type Filters } from '@/Components/invoices/BatchSidebar';
import { StatusBadge } from '@/Components/invoices/StatusBadge';
import { Pencil, RotateCcw, Search, Upload } from 'lucide-react';
import { useTranslate } from '@/lib/useTranslate';
import { cn } from '@/lib/utils';
import echo from '@/bootstrap';
import type { Batch, BatchMetrics, Invoice, InvoiceStatus, PageProps, PaginatedData } from '@/types';

type View = 'all' | 'action' | 'processing' | 'done';

interface Props extends PageProps {
    invoices: PaginatedData<Invoice>;
    viewCounts: Record<View, number>;
    totals: { all: number; unassigned: number };
    batches: Batch[];
    selectedBatch: (Batch & { metrics: BatchMetrics }) | null;
    filters: Filters;
    errors: Record<string, string>;
}

const views: View[] = ['all', 'action', 'processing', 'done'];
const reviewable: InvoiceStatus[] = ['needs_review', 'matched', 'partially_approved', 'on_hold'];
const acceptedTypes = ['application/pdf', 'image/jpeg', 'image/png'];
const maxFileSize = 10 * 1024 * 1024;
const maxFiles = 20;

const money = (minor: number, currency: string) => `${(minor / 100).toFixed(2)} ${currency}`;

/** Reload the list once when any visible invoice changes status. */
function useLiveInvoices(ids: number[]) {
    useEffect(() => {
        let timer: number | undefined;
        const refresh = () => {
            window.clearTimeout(timer);
            timer = window.setTimeout(() => router.reload({
                only: ['invoices', 'viewCounts', 'batches', 'selectedBatch'],
            }), 500);
        };

        ids.forEach((id) => echo.private(`invoices.${id}`).listen('.InvoiceStatusChanged', refresh));

        return () => {
            window.clearTimeout(timer);
            ids.forEach((id) => echo.leave(`invoices.${id}`));
        };
    }, [ids.join(',')]);
}

export default function InvoicesIndex({
    invoices, viewCounts, totals, batches, selectedBatch, filters, errors,
}: Props) {
    const t = useTranslate();
    const fileInput = useRef<HTMLInputElement>(null);
    const searchTimer = useRef<number>(undefined);
    const [search, setSearch] = useState(filters.search ?? '');
    const [selected, setSelected] = useState<number[]>([]);
    const [target, setTarget] = useState('');
    const [dialog, setDialog] = useState<{ open: boolean; batch: Batch | null }>({ open: false, batch: null });
    const [dragging, setDragging] = useState(false);
    const [progress, setProgress] = useState<{ count: number; percent: number } | null>(null);
    const [skipped, setSkipped] = useState(0);

    const view = (filters.view ?? 'all') as View;
    const archived = selectedBatch?.status === 'archived';
    const ids = invoices.data.map((i) => i.id);
    const allSelected = ids.length > 0 && ids.every((id) => selected.includes(id));

    useLiveInvoices(ids);

    // A new list means the old selection and search box no longer apply.
    useEffect(() => setSelected([]), [filters.batch, filters.view, filters.search, invoices.current_page]);
    useEffect(() => setSearch(filters.search ?? ''), [filters.batch]);
    useEffect(() => () => window.clearTimeout(searchTimer.current), []);

    const changeSearch = (value: string) => {
        setSearch(value);
        window.clearTimeout(searchTimer.current);
        searchTimer.current = window.setTimeout(() => visitInvoices({ ...filters, search: value }), 300);
    };

    const upload = (list: FileList) => {
        if (progress || archived) return;

        const all = Array.from(list);
        const files = all
            .filter((f) => acceptedTypes.includes(f.type) && f.size <= maxFileSize)
            .slice(0, maxFiles);
        setSkipped(all.length - files.length);
        if (files.length === 0) return;

        const data = new FormData();
        files.forEach((f) => data.append('files[]', f));
        if (selectedBatch) data.append('batch_id', String(selectedBatch.id));

        setProgress({ count: files.length, percent: 0 });
        router.post('/invoices', data, {
            forceFormData: true,
            preserveScroll: true,
            preserveState: true,
            onProgress: (p) => setProgress({ count: files.length, percent: p?.percentage ?? 0 }),
            onFinish: () => setProgress(null),
        });
    };

    const move = () => {
        router.post('/invoices/move-batch', {
            invoice_ids: selected,
            batch_id: target === 'none' ? null : Number(target),
        }, {
            preserveScroll: true,
            preserveState: true,
            onSuccess: () => {
                setSelected([]);
                setTarget('');
            },
        });
    };

    const heading = selectedBatch?.name
        ?? t(filters.batch === 'none' ? 'invoices.unassigned' : 'invoices.all_invoices');
    const errorText = Object.entries(errors ?? {})
        .filter(([key]) => /^(files|batch_id|batch|invoice_ids)/.test(key))
        .map(([, message]) => message);

    const emptyMessage = filters.search
        ? t('invoices.empty_search')
        : view !== 'all'
            ? t('invoices.empty_view')
            : selectedBatch ? t('invoices.empty_batch') : t('invoices.no_invoices');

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

                <section
                    className="relative min-w-0"
                    onDragOver={(e) => {
                        if (!e.dataTransfer.types.includes('Files')) return;
                        e.preventDefault();
                        setDragging(!archived);
                    }}
                    onDragLeave={(e) => {
                        if (!e.currentTarget.contains(e.relatedTarget as Node)) setDragging(false);
                    }}
                    onDrop={(e) => {
                        e.preventDefault();
                        setDragging(false);
                        upload(e.dataTransfer.files);
                    }}
                >
                    {dragging && (
                        <div className="pointer-events-none absolute inset-0 z-20 flex items-start justify-center rounded-lg border-2 border-dashed border-gold bg-surface/90 pt-24">
                            <p className="flex items-center gap-2 text-base font-bold text-primary">
                                <Upload className="h-5 w-5 text-gold" />
                                {selectedBatch
                                    ? t('invoices.drop_into', { name: selectedBatch.name })
                                    : t('invoices.drop_here')}
                            </p>
                        </div>
                    )}

                    <header className="mb-4 flex flex-wrap items-start justify-between gap-3">
                        <div className="min-w-0 flex-1">
                            <div className="flex items-center gap-2">
                                <h2 className="truncate text-xl font-bold text-primary">{heading}</h2>
                                {selectedBatch && !archived && (
                                    <Button
                                        variant="ghost"
                                        size="icon"
                                        className="h-8 w-8 shrink-0"
                                        aria-label={t('batches.edit')}
                                        title={t('batches.edit')}
                                        onClick={() => setDialog({ open: true, batch: selectedBatch })}
                                    >
                                        <Pencil className="h-4 w-4" />
                                    </Button>
                                )}
                            </div>
                            {selectedBatch && (
                                <>
                                    {selectedBatch.description && (
                                        <p className="text-sm text-secondary">{selectedBatch.description}</p>
                                    )}
                                    {selectedBatch.notes && (
                                        <p className="mt-1 max-w-[70ch] whitespace-pre-line text-sm text-secondary">
                                            {t('batches.notes')}: {selectedBatch.notes}
                                        </p>
                                    )}
                                    <p className="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-secondary">
                                        <span>{t('batches.invoice_count', { count: selectedBatch.metrics.invoice_count })}</span>
                                        {selectedBatch.metrics.flagged_count > 0 && (
                                            <span>{t('invoices.lines_to_check', { count: selectedBatch.metrics.flagged_count })}</span>
                                        )}
                                        {selectedBatch.metrics.total_overcharge > 0 && (
                                            <span className="rounded bg-warning-bg px-2 py-0.5 font-bold text-amber-800">
                                                {t('invoices.variance_over', {
                                                    amount: money(selectedBatch.metrics.total_overcharge, invoices.data[0]?.currency ?? 'ILS'),
                                                })}
                                            </span>
                                        )}
                                        <Link href={`/batches/${selectedBatch.id}`} className="text-primary underline decoration-gold underline-offset-4">
                                            {t('invoices.open_batch')}
                                        </Link>
                                    </p>
                                </>
                            )}
                            {archived && <p className="mt-2 text-sm text-secondary">{t('invoices.archived_no_upload')}</p>}
                        </div>

                        <input
                            ref={fileInput}
                            type="file"
                            multiple
                            accept=".pdf,.jpg,.jpeg,.png"
                            className="hidden"
                            onChange={(e) => {
                                if (e.target.files) upload(e.target.files);
                                e.target.value = '';
                            }}
                        />
                        <Button disabled={archived || progress !== null} onClick={() => fileInput.current?.click()}>
                            <Upload className="h-4 w-4" />
                            {t('invoices.upload')}
                        </Button>
                    </header>

                    <div aria-live="polite">
                        {progress && (
                            <div className="mb-3 rounded-lg border border-border bg-surface-raised p-3">
                                <p className="mb-2 text-sm text-primary">
                                    {t('invoices.uploading')} {progress.count} · {progress.percent}%
                                </p>
                                <div className="upload-progress-track">
                                    <div className="upload-progress-fill" style={{ width: `${progress.percent}%` }} />
                                </div>
                            </div>
                        )}
                        {(skipped > 0 || errorText.length > 0) && (
                            <div className="mb-3 rounded-lg border border-danger/30 bg-danger-bg p-3 text-sm text-danger">
                                {skipped > 0 && <p>{t('invoices.rejected_files', { count: skipped })}</p>}
                                {errorText.map((message) => <p key={message}>{message}</p>)}
                            </div>
                        )}
                    </div>

                    <div className="rounded-lg border border-border bg-surface-raised">
                        <div className="flex flex-wrap items-center justify-between gap-3 border-b border-border p-3">
                            <div className="flex flex-wrap gap-1" role="group" aria-label={t('invoices.status')}>
                                {views.map((v) => (
                                    <button
                                        key={v}
                                        type="button"
                                        aria-pressed={view === v}
                                        onClick={() => visitInvoices({ ...filters, view: v === 'all' ? '' : v })}
                                        className={cn(
                                            'cursor-pointer rounded-md px-3 py-1.5 text-sm transition-colors duration-150',
                                            'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring',
                                            view === v
                                                ? 'bg-surface-nav font-semibold text-on-nav-active'
                                                : 'text-secondary hover:bg-surface hover:text-primary',
                                        )}
                                    >
                                        {t(`invoices.views.${v}`)} <span className="opacity-80">{viewCounts[v]}</span>
                                    </button>
                                ))}
                            </div>
                            <div className="relative w-full sm:w-64">
                                <Search className="pointer-events-none absolute start-3 top-1/2 h-4 w-4 -translate-y-1/2 text-secondary" />
                                <Input
                                    type="search"
                                    value={search}
                                    onChange={(e) => changeSearch(e.target.value)}
                                    placeholder={t('invoices.search_placeholder')}
                                    aria-label={t('invoices.search_placeholder')}
                                    className="ps-9"
                                />
                            </div>
                        </div>

                        {selected.length > 0 && (
                            <div className="flex flex-wrap items-center gap-3 border-b border-border bg-gold/10 px-3 py-2">
                                <span className="text-sm font-semibold text-primary">
                                    {t('invoices.selected_count', { count: selected.length })}
                                </span>
                                <Select
                                    value={target}
                                    onChange={(e) => setTarget(e.target.value)}
                                    aria-label={t('invoices.move_to')}
                                    className="h-8 w-56 text-xs"
                                >
                                    <option value="" disabled>{t('invoices.move_to')}…</option>
                                    <option value="none">{t('invoices.unassigned')}</option>
                                    {batches.filter((b) => b.status !== 'archived').map((b) => (
                                        <option key={b.id} value={b.id}>{b.name}</option>
                                    ))}
                                </Select>
                                <Button size="sm" disabled={!target} onClick={move}>{t('invoices.move')}</Button>
                                <Button size="sm" variant="ghost" onClick={() => setSelected([])}>
                                    {t('invoices.clear_selection')}
                                </Button>
                            </div>
                        )}

                        {invoices.data.length === 0 ? (
                            <p className="px-6 py-14 text-center text-sm text-secondary">{emptyMessage}</p>
                        ) : (
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead className="w-10">
                                            <Checkbox
                                                checked={allSelected}
                                                onCheckedChange={(on) => setSelected(on ? ids : [])}
                                                aria-label={t('invoices.select_all')}
                                            />
                                        </TableHead>
                                        <TableHead>{t('invoices.invoice')}</TableHead>
                                        <TableHead>{t('invoices.vendor')}</TableHead>
                                        <TableHead className="text-end">{t('invoices.total')}</TableHead>
                                        <TableHead>{t('invoices.status')}</TableHead>
                                        <TableHead><span className="sr-only">{t('actions')}</span></TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {invoices.data.map((invoice) => (
                                        <TableRow key={invoice.id} className={cn(selected.includes(invoice.id) && 'bg-gold/5')}>
                                            <TableCell>
                                                <Checkbox
                                                    checked={selected.includes(invoice.id)}
                                                    onCheckedChange={(on) => setSelected((prev) => (
                                                        on ? [...prev, invoice.id] : prev.filter((id) => id !== invoice.id)
                                                    ))}
                                                    aria-label={`${t('invoices.select_one')} ${invoice.invoice_number ?? invoice.original_filename ?? invoice.id}`}
                                                />
                                            </TableCell>
                                            <TableCell className="max-w-64">
                                                <Link
                                                    href={`/invoices/${invoice.id}`}
                                                    className="block truncate font-semibold text-primary hover:underline"
                                                    title={invoice.original_filename ?? ''}
                                                >
                                                    {invoice.invoice_number ?? invoice.original_filename ?? `#${invoice.id}`}
                                                </Link>
                                                <span className="block truncate text-xs text-secondary">
                                                    {invoice.invoice_date?.slice(0, 10)
                                                        ?? new Date(invoice.created_at).toLocaleDateString()}
                                                    {!filters.batch && invoice.batch && ` · ${invoice.batch.name}`}
                                                </span>
                                            </TableCell>
                                            <TableCell className="text-secondary">{invoice.vendor?.name ?? '—'}</TableCell>
                                            <TableCell className="whitespace-nowrap text-end">
                                                <span className="text-primary">
                                                    {invoice.total_amount > 0
                                                        ? money(invoice.total_amount, invoice.currency)
                                                        : '—'}
                                                </span>
                                                {invoice.total_variance > 0 && (
                                                    <span className="block text-xs font-bold text-amber-800">
                                                        {t('invoices.variance_over', {
                                                            amount: money(invoice.total_variance, invoice.currency),
                                                        })}
                                                    </span>
                                                )}
                                            </TableCell>
                                            <TableCell>
                                                <StatusBadge status={invoice.status} />
                                                {(invoice.flagged_lines_count ?? 0) > 0 && (
                                                    <span className="mt-1 block text-xs text-secondary">
                                                        {t('invoices.lines_to_check', { count: invoice.flagged_lines_count! })}
                                                    </span>
                                                )}
                                            </TableCell>
                                            <TableCell className="text-end">
                                                {reviewable.includes(invoice.status) ? (
                                                    <Button size="sm" onClick={() => router.visit(`/invoices/${invoice.id}/review`)}>
                                                        {t('invoices.review')}
                                                    </Button>
                                                ) : invoice.status === 'extraction_failed' ? (
                                                    <Button
                                                        size="sm"
                                                        variant="outline"
                                                        onClick={() => router.post(`/invoices/${invoice.id}/retry`, {}, { preserveScroll: true })}
                                                    >
                                                        <RotateCcw className="h-3.5 w-3.5" />
                                                        {t('invoices.retry')}
                                                    </Button>
                                                ) : (
                                                    <Button size="sm" variant="ghost" onClick={() => router.visit(`/invoices/${invoice.id}`)}>
                                                        {t('invoices.view_details')}
                                                    </Button>
                                                )}
                                            </TableCell>
                                        </TableRow>
                                    ))}
                                </TableBody>
                            </Table>
                        )}

                        <Pagination
                            links={invoices.links}
                            from={invoices.from}
                            to={invoices.to}
                            total={invoices.total}
                        />
                    </div>
                </section>
            </div>

            <BatchDialog
                open={dialog.open}
                batch={dialog.batch}
                onClose={() => setDialog({ open: false, batch: null })}
            />
        </AppLayout>
    );
}
