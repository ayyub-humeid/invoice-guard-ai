import { useState, useCallback, useRef, useEffect } from 'react';
import { Head, router, Link } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import { Button } from '@/Components/ui/Button';
import { Select } from '@/Components/ui/Select';
import { Input } from '@/Components/ui/Input';
import {
    Table, TableHeader, TableBody, TableRow, TableHead, TableCell,
} from '@/Components/ui/Table';
import { Pagination } from '@/Components/ui/Pagination';
import { Upload, FileText, Search, RotateCcw, Eye, AlertTriangle, Check } from 'lucide-react';
import { useTranslate } from '@/lib/useTranslate';
import { cn } from '@/lib/utils';
import echo from '@/bootstrap';
import type { PageProps, Invoice, InvoiceStatus, PaginatedData } from '@/types';

interface Props extends PageProps {
    invoices: PaginatedData<Invoice>;
    filters: { search?: string; status?: string };
}

// ── Status badge config ──
const statusConfig: Record<InvoiceStatus, { color: string; pulse?: boolean; clickable?: boolean }> = {
    uploaded: { color: 'badge-gray' },
    queued: { color: 'badge-gray', pulse: true },
    extracting: { color: 'badge-blue', pulse: true },
    extracted: { color: 'badge-blue' },
    extraction_failed: { color: 'bg-danger-bg text-danger' },
    matching: { color: 'badge-blue' },
    needs_review: { color: 'bg-warning-bg text-warning', clickable: true },
    matched: { color: 'bg-success-bg text-success', clickable: true },
    duplicate_suspect: { color: 'badge-orange' },
    pending_approval: { color: 'badge-blue' },
    approved: { color: 'bg-success-bg text-success' },
    partially_approved: { color: 'bg-warning-bg text-warning' },
    rejected: { color: 'bg-danger-bg text-danger' },
    posted: { color: 'bg-success-bg text-success' },
};

// ── Pipeline step mapping ──
function getPipelineStep(status: InvoiceStatus): number {
    const map: Record<InvoiceStatus, number> = {
        uploaded: 0, queued: 0, duplicate_suspect: 0,
        extracting: 1, extracted: 1, extraction_failed: 1,
        matching: 2, needs_review: 2, matched: 2,
        pending_approval: 3, approved: 3, partially_approved: 3, rejected: 3, posted: 3,
    };
    return map[status] ?? 0;
}

// ── StatusBadge component ──
function StatusBadge({ status, t }: { status: InvoiceStatus; t: ReturnType<typeof useTranslate> }) {
    const config = statusConfig[status];
    return (
        <span
            className={cn(
                'inline-flex items-center rounded px-2 py-0.5 text-xs font-medium',
                config?.color,
                config?.pulse && 'badge-pulse',
            )}
        >
            {t(`invoices.status_labels.${status}`)}
        </span>
    );
}

// ── LiveTableBadge component ──
function LiveTableBadge({ invoice, t }: { invoice: Invoice; t: ReturnType<typeof useTranslate> }) {
    const [currentStatus, setCurrentStatus] = useState<InvoiceStatus>(invoice.status);

    useEffect(() => {
        setCurrentStatus(invoice.status);
    }, [invoice.status]);

    useEffect(() => {
        console.log(`LiveTableBadge: Subscribing to Echo channel invoices.${invoice.id}`);
        const channel = echo.private(`invoices.${invoice.id}`);
        channel.listen('.InvoiceStatusChanged', (e: { id: number; status: InvoiceStatus }) => {
            console.log(`LiveTableBadge: Received status update for ${invoice.id}:`, e.status);
            setCurrentStatus(e.status);
        });
        return () => {
            console.log(`LiveTableBadge: Unsubscribing from invoices.${invoice.id}`);
            echo.leave(`invoices.${invoice.id}`);
        };
    }, [invoice.id]);

    return <StatusBadge status={currentStatus} t={t} />;
}

// ── PipelineProgress component ──
function PipelineProgress({ status, t }: { status: InvoiceStatus; t: ReturnType<typeof useTranslate> }) {
    const currentStep = getPipelineStep(status);
    const steps = [
        t('invoices.pipeline.upload'),
        t('invoices.pipeline.extract'),
        t('invoices.pipeline.match'),
        t('invoices.pipeline.review'),
    ];

    return (
        <div className="flex items-center gap-0 w-full">
            {steps.map((label, i) => {
                const isCompleted = i < currentStep;
                const isActive = i === currentStep;
                return (
                    <div key={i} className="flex items-center flex-1 last:flex-none">
                        <div className="flex flex-col items-center gap-1">
                            <div
                                className={cn(
                                    'pipeline-dot',
                                    isCompleted && 'pipeline-dot--completed',
                                    isActive && 'pipeline-dot--active',
                                    !isCompleted && !isActive && 'pipeline-dot--pending',
                                )}
                            >
                                {isCompleted ? <Check className="h-3.5 w-3.5" /> : i + 1}
                            </div>
                            <span className={cn(
                                'text-[10px] font-medium whitespace-nowrap',
                                isCompleted ? 'text-success' : isActive ? 'text-gold' : 'text-muted',
                            )}>
                                {label}
                            </span>
                        </div>
                        {i < steps.length - 1 && (
                            <div className={cn(
                                'pipeline-connector mx-1',
                                isCompleted && 'pipeline-connector--completed',
                            )} />
                        )}
                    </div>
                );
            })}
        </div>
    );
}

// ── InvoiceCard component ──
function InvoiceCard({ invoice, t }: { invoice: Invoice; t: ReturnType<typeof useTranslate> }) {
    const [currentStatus, setCurrentStatus] = useState<InvoiceStatus>(invoice.status);
    const [statusChanged, setStatusChanged] = useState(false);

    // Catch up to any changes that come via Inertia props (e.g. after uploading a new file)
    useEffect(() => {
        setCurrentStatus(invoice.status);
    }, [invoice.status]);

    // Listen to Echo for live status updates.
    useEffect(() => {
        console.log(`InvoiceCard: Subscribing to Echo channel invoices.${invoice.id}`);
        const channel = echo.private(`invoices.${invoice.id}`);

        channel.listen('.InvoiceStatusChanged', (e: { id: number; status: InvoiceStatus; updated_at: string }) => {
            console.log(`InvoiceCard: Received status update for ${invoice.id}:`, e.status);
            setCurrentStatus(e.status);
            setStatusChanged(true);
            setTimeout(() => setStatusChanged(false), 300);
        });

        return () => {
            console.log(`InvoiceCard: Unsubscribing from invoices.${invoice.id}`);
            echo.leave(`invoices.${invoice.id}`);
        };
    }, [invoice.id]);

    const config = statusConfig[currentStatus];

    return (
        <div
            className={cn(
                'rounded-lg border border-border bg-surface-raised p-4 transition-all duration-200',
                statusChanged && 'status-changed',
            )}
        >
            {/* Header: filename + status badge */}
            <div className="flex items-start justify-between gap-2 mb-3">
                <div className="min-w-0 flex-1">
                    <p className="text-sm font-medium text-primary truncate" title={invoice.original_filename ?? ''}>
                        <FileText className="inline h-4 w-4 me-1 text-muted" />
                        {invoice.original_filename ?? t('invoices.filename')}
                    </p>
                    {invoice.vendor && (
                        <p className="text-xs text-secondary mt-0.5">{invoice.vendor.name}</p>
                    )}
                </div>
                <StatusBadge status={currentStatus} t={t} />
            </div>

            {/* 4-step pipeline */}
            <div className="mb-3">
                <PipelineProgress status={currentStatus} t={t} />
            </div>

            {/* Actions row */}
            <div className="flex items-center justify-between">
                <div className="flex gap-1">
                    {currentStatus === 'extraction_failed' && (
                        <Button
                            size="sm"
                            variant="outline"
                            onClick={() => router.post(`/invoices/${invoice.id}/retry`, {}, { preserveScroll: true })}
                            className="text-xs"
                        >
                            <RotateCcw className="h-3 w-3" />
                            {t('invoices.retry')}
                        </Button>
                    )}
                    {(currentStatus === 'matched' || currentStatus === 'needs_review') && (
                        <Button size="sm" variant="outline" className="text-xs">
                            {t('invoices.review')}
                        </Button>
                    )}
                    {currentStatus === 'duplicate_suspect' && invoice.duplicate_of && (
                        <Link href={`/invoices/${invoice.duplicate_of}`} className="text-xs text-warning flex items-center gap-1 hover:underline">
                            <AlertTriangle className="h-3 w-3" />
                            {t('invoices.duplicate_of', { id: String(invoice.duplicate_of) })}
                        </Link>
                    )}
                </div>
                <Link href={`/invoices/${invoice.id}`} className="text-xs text-gold hover:underline flex items-center gap-1">
                    <Eye className="h-3 w-3" />
                    {t('invoices.view_details')}
                </Link>
            </div>
        </div>
    );
}

// ── Upload file item ──
function UploadFileItem({ file, progress }: { file: File; progress: number }) {
    return (
        <div className="flex items-center gap-3 py-2">
            <FileText className="h-4 w-4 text-muted flex-shrink-0" />
            <div className="flex-1 min-w-0">
                <p className="text-xs text-primary truncate">{file.name}</p>
                <div className="upload-progress-track mt-1">
                    <div className="upload-progress-fill" style={{ width: `${progress}%` }} />
                </div>
            </div>
            <span className="text-xs text-muted flex-shrink-0">{progress}%</span>
        </div>
    );
}

// ── All statuses for filter ──
const allStatuses: InvoiceStatus[] = [
    'uploaded', 'queued', 'extracting', 'extracted', 'extraction_failed',
    'matching', 'needs_review', 'matched', 'duplicate_suspect',
    'pending_approval', 'approved', 'partially_approved', 'rejected', 'posted',
];

export default function InvoicesIndex({ invoices, filters }: Props) {
    const t = useTranslate();
    const [dragOver, setDragOver] = useState(false);
    const [uploadFiles, setUploadFiles] = useState<File[]>([]);
    const [uploadProgress, setUploadProgress] = useState<Record<string, number>>({});
    const [isUploading, setIsUploading] = useState(false);
    const fileInputRef = useRef<HTMLInputElement>(null);

    // ── Search ──
    const handleSearch = useCallback((value: string) => {
        router.get('/invoices', {
            search: value || undefined,
            status: filters.status || undefined,
        }, { preserveState: true, replace: true });
    }, [filters.status]);

    // ── Status filter ──
    const handleStatusFilter = useCallback((status: string) => {
        router.get('/invoices', {
            search: filters.search || undefined,
            status: status || undefined,
        }, { preserveState: true, replace: true });
    }, [filters.search]);

    // ── File validation ──
    const validTypes = ['application/pdf', 'image/jpeg', 'image/png', 'image/jpg'];
    const maxFileSize = 10 * 1024 * 1024; // 10MB
    const maxFiles = 20;

    const validateFiles = (files: FileList | File[]): File[] => {
        const valid: File[] = [];
        const fileArray = Array.from(files);

        for (const file of fileArray.slice(0, maxFiles)) {
            if (!validTypes.includes(file.type)) continue;
            if (file.size > maxFileSize) continue;
            valid.push(file);
        }
        return valid;
    };

    // ── Upload handler ──
    const handleUpload = (files: File[]) => {
        if (files.length === 0 || isUploading) return;

        setUploadFiles(files);
        setIsUploading(true);

        const formData = new FormData();
        files.forEach((file) => formData.append('files[]', file));

        // Initialise progress for all files.
        const initialProgress: Record<string, number> = {};
        files.forEach((f) => { initialProgress[f.name] = 0; });
        setUploadProgress(initialProgress);

        router.post('/invoices', formData, {
            forceFormData: true,
            preserveScroll: true,
            onProgress: (progress) => {
                if (progress?.percentage !== undefined) {
                    // Spread progress evenly across all files.
                    const pct = progress.percentage;
                    const updated: Record<string, number> = {};
                    files.forEach((f) => { updated[f.name] = pct; });
                    setUploadProgress(updated);
                }
            },
            onSuccess: () => {
                setUploadFiles([]);
                setUploadProgress({});
                setIsUploading(false);
            },
            onError: (errors) => {
                console.error('Upload errors:', errors);
                alert(Object.values(errors).join('\n'));
            },
            onFinish: () => {
                setIsUploading(false);
            },
        });
    };

    // ── Drag & drop ──
    const handleDrop = (e: React.DragEvent) => {
        e.preventDefault();
        setDragOver(false);
        const validated = validateFiles(e.dataTransfer.files);
        handleUpload(validated);
    };

    const handleDragOver = (e: React.DragEvent) => {
        e.preventDefault();
        setDragOver(true);
    };

    const handleDragLeave = (e: React.DragEvent) => {
        e.preventDefault();
        setDragOver(false);
    };

    // ── File input change ──
    const handleFileSelect = (e: React.ChangeEvent<HTMLInputElement>) => {
        if (e.target.files) {
            const validated = validateFiles(e.target.files);
            handleUpload(validated);
        }
    };

    // Recent invoices (last 20 created) for cards.
    const recentInvoices = invoices.data.slice(0, 12);

    return (
        <AppLayout title={t('invoices.title')}>
            <Head title={t('invoices.title')} />

            {/* ── Upload dropzone ── */}
            <div
                className={cn('upload-dropzone mb-6', dragOver && 'drag-over')}
                onDrop={handleDrop}
                onDragOver={handleDragOver}
                onDragLeave={handleDragLeave}
                onClick={() => fileInputRef.current?.click()}
            >
                <input
                    ref={fileInputRef}
                    type="file"
                    multiple
                    accept=".pdf,.jpg,.jpeg,.png"
                    className="hidden"
                    onChange={handleFileSelect}
                />
                <Upload className="mx-auto h-10 w-10 text-muted mb-3" />
                <p className="text-sm font-medium text-primary">{t('invoices.drag_here')}</p>
                <p className="text-xs text-secondary mt-1">{t('invoices.drag_desc')}</p>
                <p className="text-xs text-muted mt-1">{t('invoices.max_files')}</p>
            </div>

            {/* ── Upload progress ── */}
            {isUploading && uploadFiles.length > 0 && (
                <div className="rounded-lg border border-border bg-surface-raised p-4 mb-6">
                    <p className="text-sm font-medium text-primary mb-2">{t('invoices.uploading')}</p>
                    {uploadFiles.map((file) => (
                        <UploadFileItem
                            key={file.name}
                            file={file}
                            progress={uploadProgress[file.name] ?? 0}
                        />
                    ))}
                </div>
            )}

            {/* ── Toolbar: search + filter ── */}
            <div className="mb-4 flex items-center justify-between gap-4 flex-wrap">
                <div className="relative w-72">
                    <Search className="absolute start-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted" />
                    <Input
                        id="invoice-search"
                        placeholder={t('search')}
                        defaultValue={filters.search ?? ''}
                        onChange={(e) => handleSearch(e.target.value)}
                        className="ps-9"
                    />
                </div>
                <div className="flex items-center gap-3">
                    <Select
                        id="invoice-status-filter"
                        value={filters.status ?? ''}
                        onChange={(e) => handleStatusFilter(e.target.value)}
                    >
                        <option value="">{t('invoices.all_statuses')}</option>
                        {allStatuses.map((s) => (
                            <option key={s} value={s}>
                                {t(`invoices.status_labels.${s}`)}
                            </option>
                        ))}
                    </Select>
                    <Button className="bg-red" id="invoice-upload-btn" onClick={() => fileInputRef.current?.click()}>
                        <Upload className="h-4 w-4 " />
                        {t('invoices.upload')}
                    </Button>
                </div>
            </div>

            {/* ── Invoice cards grid ── */}
            {recentInvoices.length > 0 && (
                <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 mb-6">
                    {recentInvoices.map((invoice) => (
                        <InvoiceCard key={invoice.id} invoice={invoice} t={t} />
                    ))}
                </div>
            )}

            {/* ── Paginated table ── */}
            <div className="rounded-lg border border-border bg-surface-raised">
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>{t('invoices.filename')}</TableHead>
                            <TableHead>{t('invoices.vendor')}</TableHead>
                            <TableHead>{t('invoices.invoice_number')}</TableHead>
                            <TableHead>{t('invoices.invoice_date')}</TableHead>
                            <TableHead>{t('invoices.status')}</TableHead>
                            <TableHead>{t('invoices.created_at')}</TableHead>
                            <TableHead className="w-20">{t('actions')}</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        {invoices.data.length === 0 ? (
                            <TableRow>
                                <TableCell colSpan={7} className="text-center text-muted py-8">
                                    {t('invoices.no_invoices')}
                                </TableCell>
                            </TableRow>
                        ) : (
                            invoices.data.map((invoice) => (
                                <TableRow key={invoice.id}>
                                    <TableCell className="font-medium">
                                        <div className="flex items-center gap-2">
                                            <FileText className="h-4 w-4 text-muted flex-shrink-0" />
                                            <span className="truncate max-w-[180px]" title={invoice.original_filename ?? ''}>
                                                {invoice.original_filename ?? '—'}
                                            </span>
                                        </div>
                                    </TableCell>
                                    <TableCell className="text-secondary">
                                        {invoice.vendor?.name ?? '—'}
                                    </TableCell>
                                    <TableCell className="text-secondary">
                                        {invoice.invoice_number ?? '—'}
                                    </TableCell>
                                    <TableCell className="text-secondary">
                                        {invoice.invoice_date ?? '—'}
                                    </TableCell>
                                    <TableCell>
                                        <LiveTableBadge invoice={invoice} t={t} />
                                    </TableCell>
                                    <TableCell className="text-secondary text-xs">
                                        {new Date(invoice.created_at).toLocaleDateString()}
                                    </TableCell>
                                    <TableCell>
                                        <div className="flex gap-1">
                                            <Button
                                                variant="ghost"
                                                size="icon"
                                                onClick={() => router.get(`/invoices/${invoice.id}`)}
                                                aria-label={t('invoices.view_details')}
                                            >
                                                <Eye className="h-4 w-4" />
                                            </Button>
                                            {invoice.status === 'extraction_failed' && (
                                                <Button
                                                    variant="ghost"
                                                    size="icon"
                                                    onClick={() => router.post(`/invoices/${invoice.id}/retry`, {}, { preserveScroll: true })}
                                                    aria-label={t('invoices.retry')}
                                                    className="text-warning"
                                                >
                                                    <RotateCcw className="h-4 w-4" />
                                                </Button>
                                            )}
                                        </div>
                                    </TableCell>
                                </TableRow>
                            ))
                        )}
                    </TableBody>
                </Table>
                <Pagination
                    links={invoices.links}
                    from={invoices.from}
                    to={invoices.to}
                    total={invoices.total}
                />
            </div>
        </AppLayout>
    );
}
