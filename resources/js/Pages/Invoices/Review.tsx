import { useState, useEffect, useCallback, useRef } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import { Button } from '@/Components/ui/Button';
import { Input } from '@/Components/ui/Input';
import { Badge } from '@/Components/ui/Badge';
import {
    ArrowRight, Check, X, Pause, ChevronDown, ChevronUp,
    Search, AlertTriangle, CheckCircle2, Package, Keyboard,
    ZoomIn, ZoomOut, Move,
} from 'lucide-react';
import { useTranslate } from '@/lib/useTranslate';
import { cn } from '@/lib/utils';
import type {
    PageProps, Invoice, Vendor, InvoiceEvent, LineStatus,
    ReceivingStatus, LineEvidence, ReviewLine, Item,
} from '@/types';

// ── Props from InvoiceReviewController ──

interface Props extends PageProps {
    invoice: Invoice;
    vendor: Vendor | null;
    lines: ReviewLine[];
    events: InvoiceEvent[];
    totalOvercharge: number;
    allPricesMatch: boolean;
    canApprove: boolean;
    canConfirmMatch: boolean;
}

// ── Line status badge ──

const lineStatusVariant: Record<string, 'default' | 'success' | 'danger' | 'warning'> = {
    matched: 'success',
    approved: 'success',
    price_mismatch: 'danger',
    rejected: 'danger',
    no_contract: 'warning',
    review_needed: 'warning',
    not_found: 'warning',
    held: 'default',
    pending: 'default',
    uom_mismatch: 'warning',
    disputed: 'default',
};

const receivingVariant: Record<ReceivingStatus, 'default' | 'success' | 'danger' | 'warning'> = {
    not_received: 'default',
    partial: 'warning',
    complete: 'success',
    over: 'danger',
};

function isException(status: LineStatus): boolean {
    return ['price_mismatch', 'no_contract', 'review_needed', 'not_found', 'uom_mismatch'].includes(status);
}

function isUnconfirmed(status: LineStatus): boolean {
    return ['review_needed', 'not_found'].includes(status);
}

function isDecided(status: LineStatus): boolean {
    return ['approved', 'rejected'].includes(status);
}

function needsReason(status: LineStatus): boolean {
    return ['price_mismatch', 'no_contract'].includes(status);
}

function formatMoney(minorUnits: number, currency?: string): string {
    const val = (minorUnits / 100).toFixed(2);
    return currency ? `${currency}${val}` : val;
}

// ── Item search dropdown ──

function ItemSearchDropdown({
    invoiceId,
    lineId,
    t,
    canConfirm,
}: {
    invoiceId: number;
    lineId: number;
    t: ReturnType<typeof useTranslate>;
    canConfirm: boolean;
}) {
    const [query, setQuery] = useState('');
    const [results, setResults] = useState<Item[]>([]);
    const [loading, setLoading] = useState(false);
    const [open, setOpen] = useState(false);
    const [selected, setSelected] = useState<Item | null>(null);
    const ref = useRef<HTMLDivElement>(null);
    const debounceRef = useRef<ReturnType<typeof setTimeout>>();

    useEffect(() => {
        const handleOutside = (e: MouseEvent) => {
            if (ref.current && !ref.current.contains(e.target as Node)) {
                setOpen(false);
            }
        };
        document.addEventListener('mousedown', handleOutside);
        return () => document.removeEventListener('mousedown', handleOutside);
    }, []);

    const search = useCallback((q: string) => {
        if (q.length < 1) {
            setResults([]);
            return;
        }
        setLoading(true);
        fetch(`/invoices/items/search?q=${encodeURIComponent(q)}`)
            .then(r => r.json())
            .then((items: Item[]) => {
                setResults(items);
                setLoading(false);
            })
            .catch(() => setLoading(false));
    }, []);

    const handleInput = (val: string) => {
        setQuery(val);
        setOpen(true);
        clearTimeout(debounceRef.current);
        debounceRef.current = setTimeout(() => search(val), 250);
    };

    const handleSelect = (item: Item) => {
        setSelected(item);
        setQuery(item.name);
        setOpen(false);
    };

    const handleConfirm = () => {
        if (!selected) return;
        router.post(
            `/invoices/${invoiceId}/lines/${lineId}/confirm-match`,
            { item_id: selected.id },
            { preserveScroll: true },
        );
    };

    return (
        <div ref={ref} className="relative flex items-center gap-2">
            <div className="relative flex-1">
                <Search className="absolute start-2 top-1/2 -translate-y-1/2 h-3.5 w-3.5 text-muted" />
                <Input
                    value={query}
                    onChange={e => handleInput(e.target.value)}
                    onFocus={() => query.length > 0 && setOpen(true)}
                    placeholder={t('review.select_item')}
                    className="ps-8 h-8 text-xs"
                    disabled={!canConfirm}
                />
                {open && (
                    <div className="absolute z-50 top-full mt-1 w-full rounded-md border border-border bg-surface-raised shadow-sm max-h-48 overflow-y-auto">
                        {loading && (
                            <div className="px-3 py-2 text-xs text-muted">{t('review.searching')}</div>
                        )}
                        {!loading && results.length === 0 && query.length > 0 && (
                            <div className="px-3 py-2 text-xs text-muted">{t('review.no_items_found')}</div>
                        )}
                        {results.map(item => (
                            <button
                                key={item.id}
                                type="button"
                                className="w-full text-start px-3 py-2 text-sm hover:bg-surface transition-colors flex items-center justify-between"
                                onClick={() => handleSelect(item)}
                            >
                                <span className="font-medium text-primary">{item.name}</span>
                                {item.sku && <span className="text-xs text-muted">{item.sku}</span>}
                            </button>
                        ))}
                    </div>
                )}
            </div>
            {selected && (
                <Button
                    size="sm"
                    onClick={handleConfirm}
                    disabled={!canConfirm}
                    className="h-8 text-xs"
                >
                    <Check className="h-3 w-3" />
                    {t('review.confirm_item')}
                </Button>
            )}
        </div>
    );
}

// ── Evidence panel ──

function EvidencePanel({ evidence, t, currency }: {
    evidence: LineEvidence;
    t: ReturnType<typeof useTranslate>;
    currency: string;
}) {
    return (
        <div className="bg-surface rounded-md border border-border p-4 mt-2 space-y-2 text-sm">
            <h4 className="text-xs font-bold text-primary uppercase tracking-wide">
                {t('review.evidence_title')}
            </h4>
            <div className="grid grid-cols-2 gap-x-6 gap-y-1.5 text-secondary">
                <div>
                    <span className="text-muted text-xs">{t('review.contract_label')}</span>
                    <p className="font-medium text-primary">
                        {evidence.contract_number ?? `#${evidence.contract_id}`}
                    </p>
                </div>
                <div>
                    <span className="text-muted text-xs">{t('review.validity', {
                        from: evidence.valid_from,
                        to: evidence.valid_to ?? '—',
                    }).replace('validity', '')}</span>
                    <p className="font-medium text-primary">
                        {evidence.valid_from} → {evidence.valid_to ?? '∞'}
                    </p>
                </div>
                {evidence.tier_min_qty !== null && evidence.tier_agreed_price !== null && (
                    <div>
                        <span className="text-muted text-xs">
                            {t('review.tier_label', {
                                qty: String(evidence.tier_min_qty),
                                price: formatMoney(evidence.tier_agreed_price, currency),
                            })}
                        </span>
                    </div>
                )}
                {evidence.uom_factor !== null && evidence.uom_to && (
                    <div>
                        <span className="text-muted text-xs">
                            {t('review.uom_conversion', {
                                qty: '1',
                                from: evidence.uom_from,
                                result: String(evidence.uom_factor),
                                to: evidence.uom_to,
                            })}
                        </span>
                    </div>
                )}
                <div>
                    <span className="text-muted text-xs">
                        {t('review.match_confidence', {
                            value: `${(evidence.confidence * 100).toFixed(0)}%`,
                        })}
                    </span>
                </div>
            </div>
        </div>
    );
}

// ── Main page ──

export default function InvoiceReview({
    invoice, vendor, lines, events, totalOvercharge,
    allPricesMatch, canApprove, canConfirmMatch,
}: Props) {
    const t = useTranslate();
    const currency = invoice.currency === 'ILS' ? '₪' : invoice.currency;

    const [focusedIdx, setFocusedIdx] = useState(0);
    const [expandedIdx, setExpandedIdx] = useState<number | null>(null);
    const [reasons, setReasons] = useState<Record<number, string>>({});
    const [confirmReject, setConfirmReject] = useState<Record<number, boolean>>({});
    const [showHints, setShowHints] = useState(false);
    const [optimisticStatuses, setOptimisticStatuses] = useState<Record<number, LineStatus>>({});

    // Image viewer state
    const [zoom, setZoom] = useState(1);
    const [pan, setPan] = useState({ x: 0, y: 0 });
    const [dragging, setDragging] = useState(false);
    const dragStart = useRef({ x: 0, y: 0 });

    const lineRefs = useRef<(HTMLTableRowElement | null)[]>([]);

    // Computed summary
    const counts = lines.reduce(
        (acc, l) => {
            const st = optimisticStatuses[l.id] ?? l.status;
            if (st === 'approved') acc.approved++;
            else if (st === 'held') acc.held++;
            else if (st === 'rejected') acc.rejected++;
            else acc.undecided++;
            return acc;
        },
        { approved: 0, held: 0, rejected: 0, undecided: 0 },
    );
    const allResolved = counts.undecided === 0 && lines.length > 0;

    // ── Actions ──

    const doApprove = (line: ReviewLine) => {
        const st = line.status as LineStatus;
        if (needsReason(st) && !reasons[line.id]?.trim()) return;

        setOptimisticStatuses(prev => ({ ...prev, [line.id]: 'approved' }));
        router.post(
            `/invoices/${invoice.id}/lines/${line.id}/approve`,
            { reason: reasons[line.id] || null },
            { preserveScroll: true },
        );
    };

    const doHold = (line: ReviewLine) => {
        if (!reasons[line.id]?.trim()) return;

        setOptimisticStatuses(prev => ({ ...prev, [line.id]: 'held' }));
        router.post(
            `/invoices/${invoice.id}/lines/${line.id}/hold`,
            { reason: reasons[line.id] },
            { preserveScroll: true },
        );
    };

    const doReject = (line: ReviewLine) => {
        if (!reasons[line.id]?.trim() || !confirmReject[line.id]) return;

        setOptimisticStatuses(prev => ({ ...prev, [line.id]: 'rejected' }));
        router.post(
            `/invoices/${invoice.id}/lines/${line.id}/reject`,
            { reason: reasons[line.id], confirm: true },
            { preserveScroll: true },
        );
    };

    const doApproveAll = () => {
        router.post(
            `/invoices/${invoice.id}/approve-all-matched`,
            {},
            { preserveScroll: true },
        );
    };

    // ── Keyboard ──

    useEffect(() => {
        const handler = (e: KeyboardEvent) => {
            const target = e.target as HTMLElement;
            if (target.tagName === 'INPUT' || target.tagName === 'TEXTAREA') return;

            switch (e.key.toLowerCase()) {
                case 'j':
                    e.preventDefault();
                    setFocusedIdx(prev => Math.min(prev + 1, lines.length - 1));
                    break;
                case 'k':
                    e.preventDefault();
                    setFocusedIdx(prev => Math.max(prev - 1, 0));
                    break;
                case 'a': {
                    e.preventDefault();
                    const line = lines[focusedIdx];
                    if (!line || !canApprove) break;
                    const st = line.status as LineStatus;
                    if (needsReason(st) || isUnconfirmed(st)) {
                        setExpandedIdx(focusedIdx);
                    } else if (st === 'matched') {
                        doApprove(line);
                    }
                    break;
                }
                case 'h': {
                    e.preventDefault();
                    const line = lines[focusedIdx];
                    if (!line || !canApprove) break;
                    setExpandedIdx(focusedIdx);
                    break;
                }
                case 'r': {
                    e.preventDefault();
                    const line = lines[focusedIdx];
                    if (!line || !canApprove) break;
                    setExpandedIdx(focusedIdx);
                    break;
                }
                case '?':
                    e.preventDefault();
                    setShowHints(prev => !prev);
                    break;
            }
        };
        document.addEventListener('keydown', handler);
        return () => document.removeEventListener('keydown', handler);
    }, [focusedIdx, lines, canApprove]);

    useEffect(() => {
        lineRefs.current[focusedIdx]?.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
    }, [focusedIdx]);

    // ── Image pan/zoom ──

    const handleMouseDown = (e: React.MouseEvent) => {
        setDragging(true);
        dragStart.current = { x: e.clientX - pan.x, y: e.clientY - pan.y };
    };

    const handleMouseMove = (e: React.MouseEvent) => {
        if (!dragging) return;
        setPan({ x: e.clientX - dragStart.current.x, y: e.clientY - dragStart.current.y });
    };

    const handleMouseUp = () => setDragging(false);

    return (
        <AppLayout title={t('review.title')}>
            <Head title={`${t('review.title')} — ${invoice.original_filename ?? ''}`} />

            {/* Back link */}
            <div className="mb-4">
                <Link
                    href={`/invoices/${invoice.id}`}
                    className="text-sm text-gold hover:underline flex items-center gap-1"
                >
                    <ArrowRight className="h-3 w-3 rtl:rotate-180" />
                    {t('review.back_to_invoice')}
                </Link>
            </div>

            {/* Keyboard hints toast */}
            {showHints && (
                <div className="fixed bottom-6 start-1/2 -translate-x-1/2 z-50 bg-surface-nav text-on-nav px-5 py-3 rounded-lg shadow-lg text-sm flex items-center gap-3">
                    <Keyboard className="h-4 w-4 text-gold" />
                    <span>{t('review.keyboard_hints')}</span>
                    <button onClick={() => setShowHints(false)} className="text-on-nav/60 hover:text-on-nav">
                        <X className="h-4 w-4" />
                    </button>
                </div>
            )}

            {/* ── Split view ── */}
            <div className="flex gap-6 items-start" style={{ minHeight: 'calc(100vh - 10rem)' }}>

                {/* LEFT: Invoice image (40%) */}
                <div className="w-[40%] shrink-0 sticky top-20">
                    <div className="rounded-lg border border-border bg-surface-raised overflow-hidden">
                        {/* Zoom controls */}
                        <div className="flex items-center justify-between px-3 py-2 border-b border-border bg-surface">
                            <span className="text-xs text-muted font-medium">{invoice.original_filename}</span>
                            <div className="flex items-center gap-1">
                                <button
                                    onClick={() => setZoom(z => Math.max(0.5, z - 0.25))}
                                    className="p-1 rounded hover:bg-surface-raised text-secondary"
                                >
                                    <ZoomOut className="h-3.5 w-3.5" />
                                </button>
                                <span className="text-xs text-muted tabular-nums w-10 text-center">
                                    {Math.round(zoom * 100)}%
                                </span>
                                <button
                                    onClick={() => setZoom(z => Math.min(3, z + 0.25))}
                                    className="p-1 rounded hover:bg-surface-raised text-secondary"
                                >
                                    <ZoomIn className="h-3.5 w-3.5" />
                                </button>
                                <button
                                    onClick={() => { setZoom(1); setPan({ x: 0, y: 0 }); }}
                                    className="p-1 rounded hover:bg-surface-raised text-secondary"
                                >
                                    <Move className="h-3.5 w-3.5" />
                                </button>
                            </div>
                        </div>
                        {/* Image area */}
                        <div
                            className="relative bg-surface overflow-hidden select-none"
                            style={{ height: 'calc(100vh - 14rem)', cursor: dragging ? 'grabbing' : 'grab' }}
                            onMouseDown={handleMouseDown}
                            onMouseMove={handleMouseMove}
                            onMouseUp={handleMouseUp}
                            onMouseLeave={handleMouseUp}
                        >
                            {invoice.file_path ? (
                                <img
                                    src={`/storage/${invoice.file_path}`}
                                    alt={invoice.original_filename ?? 'Invoice'}
                                    className="max-w-none transition-transform duration-100"
                                    style={{
                                        transform: `translate(${pan.x}px, ${pan.y}px) scale(${zoom})`,
                                        transformOrigin: 'top start',
                                    }}
                                    draggable={false}
                                />
                            ) : (
                                <div className="flex items-center justify-center h-full text-muted text-sm">
                                    No preview available
                                </div>
                            )}
                        </div>
                    </div>
                </div>

                {/* RIGHT: Review panel (60%) */}
                <div className="flex-1 min-w-0 space-y-4">

                    {/* Header card */}
                    <div className="rounded-lg border border-border bg-surface-raised p-5">
                        <div className="flex items-start justify-between gap-4">
                            <div className="space-y-1">
                                <div className="flex items-center gap-3 flex-wrap">
                                    <h2 className="text-base font-bold text-primary">
                                        {vendor?.name ?? '—'}
                                    </h2>
                                    <span className="text-sm text-secondary">
                                        #{invoice.invoice_number ?? '—'}
                                    </span>
                                    <span className="text-sm text-muted">
                                        {invoice.invoice_date ?? '—'}
                                    </span>
                                </div>

                                {/* Variance badge — the loudest element */}
                                {totalOvercharge > 0 ? (
                                    <div className="inline-flex items-center gap-2 mt-2 px-4 py-2 rounded-md bg-warning-bg border border-warning/30">
                                        <AlertTriangle className="h-5 w-5 text-warning" />
                                        <span className="text-warning font-bold text-lg">
                                            {t('review.needs_review_badge', {
                                                currency,
                                                amount: (totalOvercharge / 100).toFixed(2),
                                            })}
                                        </span>
                                    </div>
                                ) : allPricesMatch ? (
                                    <div className="inline-flex items-center gap-2 mt-2 px-4 py-2 rounded-md bg-success-bg border border-success/30">
                                        <CheckCircle2 className="h-5 w-5 text-success" />
                                        <span className="text-success font-bold">
                                            {t('review.all_prices_match')}
                                        </span>
                                    </div>
                                ) : null}
                            </div>

                            {/* Approve All Matched */}
                            {canApprove && (
                                <Button onClick={doApproveAll} className="shrink-0">
                                    <CheckCircle2 className="h-4 w-4" />
                                    {t('review.approve_all_matched')}
                                </Button>
                            )}
                        </div>
                    </div>

                    {/* Lines table */}
                    <div className="rounded-lg border border-border bg-surface-raised">
                        <div className="overflow-x-auto">
                            <table className="w-full text-sm">
                                <thead>
                                    <tr className="border-b border-border text-muted text-xs uppercase tracking-wide">
                                        <th className="px-4 py-3 text-start font-medium">#</th>
                                        <th className="px-4 py-3 text-start font-medium">{t('review.raw_text')}</th>
                                        <th className="px-4 py-3 text-start font-medium">{t('review.matched_item')}</th>
                                        <th className="px-4 py-3 text-start font-medium">{t('review.qty_uom')}</th>
                                        <th className="px-4 py-3 text-start font-medium">{t('review.price_comparison')}</th>
                                        <th className="px-4 py-3 text-start font-medium">{t('invoices.status')}</th>
                                        <th className="px-4 py-3 text-end font-medium">{t('actions')}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {lines.map((line, idx) => {
                                        const st = (optimisticStatuses[line.id] ?? line.status) as LineStatus;
                                        const isFocused = idx === focusedIdx;
                                        const isExpanded = idx === expandedIdx;
                                        const decided = isDecided(st);
                                        const unconfirmed = isUnconfirmed(line.status as LineStatus);

                                        return (
                                            <tr
                                                key={line.id}
                                                ref={el => { lineRefs.current[idx] = el; }}
                                                className={cn(
                                                    'border-b border-border last:border-0 transition-colors cursor-pointer',
                                                    isFocused && 'bg-gold/5',
                                                    decided && 'opacity-60',
                                                )}
                                                onClick={() => {
                                                    setFocusedIdx(idx);
                                                    setExpandedIdx(isExpanded ? null : idx);
                                                }}
                                            >
                                                <td className="px-4 py-3 text-muted align-top">{idx + 1}</td>

                                                {/* Raw vendor text */}
                                                <td className="px-4 py-3 align-top max-w-[180px]">
                                                    <span className="text-secondary text-xs leading-tight block truncate" title={line.raw_item_text}>
                                                        {line.raw_item_text}
                                                    </span>
                                                </td>

                                                {/* Matched item or search dropdown */}
                                                <td className="px-4 py-3 align-top min-w-[200px]">
                                                    {unconfirmed ? (
                                                        <div onClick={e => e.stopPropagation()}>
                                                            <ItemSearchDropdown
                                                                invoiceId={invoice.id}
                                                                lineId={line.id}
                                                                t={t}
                                                                canConfirm={canConfirmMatch}
                                                            />
                                                        </div>
                                                    ) : (
                                                        <span className="font-medium text-primary">
                                                            {line.item?.name ?? '—'}
                                                        </span>
                                                    )}
                                                </td>

                                                {/* Qty + UOM with base conversion */}
                                                <td className="px-4 py-3 align-top whitespace-nowrap">
                                                    <span className="text-primary">{line.quantity} {line.uom}</span>
                                                    {line.evidence?.uom_factor && line.evidence.uom_to && line.evidence.uom_factor !== 1 && (
                                                        <span className="block text-xs text-muted">
                                                            = {(line.quantity * line.evidence.uom_factor).toFixed(0)} {line.evidence.uom_to}
                                                        </span>
                                                    )}
                                                </td>

                                                {/* Billed / Contract price comparison */}
                                                <td className="px-4 py-3 align-top">
                                                    {st === 'price_mismatch' && line.resolved_price !== null ? (
                                                        <span className="text-danger font-bold text-base leading-tight">
                                                            {formatMoney(line.billed_price, currency)}
                                                            <span className="mx-1 text-muted font-normal text-xs">→</span>
                                                            {formatMoney(line.resolved_price, currency)}
                                                            <span className="block text-danger text-sm font-bold">
                                                                (+{formatMoney(line.variance_amount ?? 0, currency)})
                                                            </span>
                                                        </span>
                                                    ) : st === 'matched' || st === 'approved' ? (
                                                        <span className="text-success font-medium">
                                                            {formatMoney(line.billed_price, currency)}
                                                        </span>
                                                    ) : st === 'no_contract' ? (
                                                        <span>
                                                            <span className="text-primary">{formatMoney(line.billed_price, currency)}</span>
                                                            <span className="block text-xs text-warning">{t('review.no_contract_label')}</span>
                                                        </span>
                                                    ) : (
                                                        <span className="text-primary">{formatMoney(line.billed_price, currency)}</span>
                                                    )}
                                                </td>

                                                {/* Status badge */}
                                                <td className="px-4 py-3 align-top">
                                                    <Badge variant={lineStatusVariant[st] ?? 'default'}>
                                                        {t(`review.line_status_labels.${st}`)}
                                                    </Badge>
                                                    <span className="block mt-1">
                                                        <Badge variant={receivingVariant[line.receiving_status]}>
                                                            {t(`review.receiving_status.${line.receiving_status}`)}
                                                        </Badge>
                                                    </span>
                                                </td>

                                                {/* Action buttons */}
                                                <td className="px-4 py-3 align-top text-end" onClick={e => e.stopPropagation()}>
                                                    {!decided && !unconfirmed && canApprove && (
                                                        <div className="flex items-center gap-1 justify-end">
                                                            <Button
                                                                size="sm"
                                                                variant="outline"
                                                                className="h-7 text-xs text-success border-success/30 hover:bg-success-bg"
                                                                onClick={() => {
                                                                    if (needsReason(st)) {
                                                                        setExpandedIdx(idx);
                                                                    } else {
                                                                        doApprove(line);
                                                                    }
                                                                }}
                                                            >
                                                                <Check className="h-3 w-3" />
                                                                {t('review.approve')}
                                                            </Button>
                                                            <Button
                                                                size="sm"
                                                                variant="outline"
                                                                className="h-7 text-xs"
                                                                onClick={() => setExpandedIdx(idx)}
                                                            >
                                                                <Pause className="h-3 w-3" />
                                                                {t('review.hold')}
                                                            </Button>
                                                            <Button
                                                                size="sm"
                                                                variant="outline"
                                                                className="h-7 text-xs text-danger border-danger/30 hover:bg-danger-bg"
                                                                onClick={() => setExpandedIdx(idx)}
                                                            >
                                                                <X className="h-3 w-3" />
                                                                {t('review.reject')}
                                                            </Button>
                                                        </div>
                                                    )}
                                                    {decided && (
                                                        <span className="text-xs text-muted">
                                                            {st === 'approved' ? <Check className="h-4 w-4 text-success inline" /> : <X className="h-4 w-4 text-danger inline" />}
                                                        </span>
                                                    )}
                                                </td>
                                            </tr>
                                        );
                                    })}
                                </tbody>
                            </table>
                        </div>

                        {/* Expanded row: reason input + evidence */}
                        {expandedIdx !== null && lines[expandedIdx] && (
                            <div className="border-t border-border px-4 py-4 bg-surface space-y-3">
                                {/* Reason input */}
                                {!isDecided((optimisticStatuses[lines[expandedIdx].id] ?? lines[expandedIdx].status) as LineStatus) && canApprove && (
                                    <div className="space-y-2">
                                        <Input
                                            value={reasons[lines[expandedIdx].id] ?? ''}
                                            onChange={e => setReasons(prev => ({
                                                ...prev,
                                                [lines[expandedIdx].id]: e.target.value,
                                            }))}
                                            placeholder={t('review.reason_placeholder')}
                                            className="text-sm"
                                        />
                                        <div className="flex items-center gap-2 flex-wrap">
                                            <Button
                                                size="sm"
                                                className="h-8 text-xs bg-success hover:bg-success/90 text-white"
                                                onClick={() => doApprove(lines[expandedIdx])}
                                                disabled={
                                                    needsReason(lines[expandedIdx].status as LineStatus)
                                                    && !reasons[lines[expandedIdx].id]?.trim()
                                                }
                                            >
                                                <Check className="h-3 w-3" />
                                                {t('review.approve')}
                                            </Button>
                                            <Button
                                                size="sm"
                                                variant="outline"
                                                className="h-8 text-xs"
                                                onClick={() => doHold(lines[expandedIdx])}
                                                disabled={!reasons[lines[expandedIdx].id]?.trim()}
                                            >
                                                <Pause className="h-3 w-3" />
                                                {t('review.hold')}
                                            </Button>
                                            <div className="flex items-center gap-2">
                                                <label className="flex items-center gap-1.5 text-xs text-secondary cursor-pointer">
                                                    <input
                                                        type="checkbox"
                                                        checked={confirmReject[lines[expandedIdx].id] ?? false}
                                                        onChange={e => setConfirmReject(prev => ({
                                                            ...prev,
                                                            [lines[expandedIdx].id]: e.target.checked,
                                                        }))}
                                                        className="rounded border-border"
                                                    />
                                                    {t('review.confirm_reject')}
                                                </label>
                                                <Button
                                                    size="sm"
                                                    variant="destructive"
                                                    className="h-8 text-xs"
                                                    onClick={() => doReject(lines[expandedIdx])}
                                                    disabled={
                                                        !reasons[lines[expandedIdx].id]?.trim()
                                                        || !confirmReject[lines[expandedIdx].id]
                                                    }
                                                >
                                                    <X className="h-3 w-3" />
                                                    {t('review.reject')}
                                                </Button>
                                            </div>
                                        </div>
                                    </div>
                                )}

                                {/* Evidence panel */}
                                {lines[expandedIdx].evidence && (
                                    <EvidencePanel
                                        evidence={lines[expandedIdx].evidence!}
                                        t={t}
                                        currency={currency}
                                    />
                                )}
                            </div>
                        )}
                    </div>

                    {/* Summary card — shown when all lines resolved */}
                    {allResolved && (
                        <div className="rounded-lg border border-success/30 bg-success-bg p-5">
                            <h3 className="text-base font-bold text-success flex items-center gap-2 mb-3">
                                <CheckCircle2 className="h-5 w-5" />
                                {t('review.summary_title')}
                            </h3>
                            <div className="flex items-center gap-6 text-sm">
                                {counts.approved > 0 && (
                                    <span className="text-success font-medium">
                                        {t('review.summary_approved', { count: String(counts.approved) })}
                                    </span>
                                )}
                                {counts.held > 0 && (
                                    <span className="text-secondary font-medium">
                                        {t('review.summary_held', { count: String(counts.held) })}
                                    </span>
                                )}
                                {counts.rejected > 0 && (
                                    <span className="text-danger font-medium">
                                        {t('review.summary_rejected', { count: String(counts.rejected) })}
                                    </span>
                                )}
                            </div>
                            <div className="flex items-center gap-3 mt-4">
                                <Link href={`/invoices/${invoice.id}/receive`}>
                                    <Button variant="outline" size="sm">
                                        <Package className="h-4 w-4" />
                                        {t('review.go_to_receiving')}
                                    </Button>
                                </Link>
                                <Link href="/inventory">
                                    <Button variant="outline" size="sm">
                                        {t('review.go_to_inventory')}
                                    </Button>
                                </Link>
                            </div>
                        </div>
                    )}
                </div>
            </div>
        </AppLayout>
    );
}
