import { Head, Link, usePage } from '@inertiajs/react';
import { useCanWrite } from '@/lib/useCanWrite';
import {
    AlertTriangle,
    Archive,
    ArrowUpRight,
    ClipboardCheck,
    Package,
    Receipt,
    ShieldAlert,
    Upload,
} from 'lucide-react';
import AppLayout from '@/Layouts/AppLayout';
import { StatusBadge } from '@/Components/invoices/StatusBadge';
import { formatAmount } from '@/lib/money';
import { formatCalendarDate } from '@/lib/date';
import { useTranslate } from '@/lib/useTranslate';
import type { InvoiceStatus, PageProps } from '@/types';

interface DashboardInvoice {
    id: number;
    invoice_number: string | null;
    vendor_name: string | null;
    status: InvoiceStatus;
    total_amount: number;
    total_variance: number;
    currency: string;
    flagged_lines: number;
    invoice_date: string | null;
    created_at: string;
}

interface Props extends PageProps {
    stats: {
        review_queue: number;
        exception_lines: number;
        total_overcharges: number;
        items_in_stock: number;
    };
    pipeline: { processing: number; action: number; done: number };
    recentInvoices: DashboardInvoice[];
}

function StatCard({ label, value, icon: Icon, href, accent }: {
    label: string;
    value: string | number;
    icon: React.ComponentType<{ className?: string }>;
    href: string;
    accent?: 'danger' | 'warning' | 'success' | 'default';
}) {
    const colorMap = {
        danger: 'text-danger',
        warning: 'text-warning',
        success: 'text-success',
        default: 'text-primary',
    };

    return (
        <Link
            href={href}
            className="group flex items-start gap-4 rounded-lg border border-border bg-surface-raised p-4 transition-colors hover:border-gold/40"
        >
            <div className="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-surface">
                <Icon className="h-5 w-5 text-secondary" />
            </div>
            <div className="min-w-0 flex-1">
                <p className="text-sm text-secondary">{label}</p>
                <p className={`mt-0.5 text-2xl font-bold tabular-nums ${colorMap[accent ?? 'default']}`}>
                    {value}
                </p>
            </div>
            <ArrowUpRight className="h-4 w-4 shrink-0 text-muted opacity-0 transition-opacity group-hover:opacity-100" />
        </Link>
    );
}

function PipelineBar({ pipeline, t }: { pipeline: Props['pipeline']; t: (k: string) => string }) {
    const total = pipeline.processing + pipeline.action + pipeline.done;
    if (total === 0) return null;

    const segments = [
        { key: 'processing', count: pipeline.processing, color: 'bg-[#2563EB]', label: t('dashboard.processing') },
        { key: 'action', count: pipeline.action, color: 'bg-warning', label: t('dashboard.action_needed') },
        { key: 'done', count: pipeline.done, color: 'bg-success', label: t('dashboard.done') },
    ];

    return (
        <div className="rounded-lg border border-border bg-surface-raised p-4">
            <h2 className="mb-3 text-sm font-semibold text-primary">{t('dashboard.pipeline')}</h2>
            <div className="mb-3 flex h-2.5 overflow-hidden rounded-full bg-surface">
                {segments.map((seg) =>
                    seg.count > 0 ? (
                        <div
                            key={seg.key}
                            className={`${seg.color} transition-all duration-300`}
                            style={{ width: `${(seg.count / total) * 100}%` }}
                        />
                    ) : null,
                )}
            </div>
            <div className="flex flex-wrap gap-x-6 gap-y-1">
                {segments.map((seg) => (
                    <div key={seg.key} className="flex items-center gap-2 text-sm">
                        <span className={`inline-block h-2.5 w-2.5 rounded-full ${seg.color}`} />
                        <span className="text-secondary">{seg.label}</span>
                        <span className="font-semibold tabular-nums text-primary">{seg.count}</span>
                    </div>
                ))}
            </div>
        </div>
    );
}

export default function Dashboard({ stats, pipeline, recentInvoices }: Props) {
    const t = useTranslate();
    const canWrite = useCanWrite();
    const { locale, auth } = usePage<PageProps>().props;

    const allActions = [
        { href: '/invoices', label: t('dashboard.upload_invoices'), icon: Upload, writes: true },
        { href: '/review-center', label: t('dashboard.review_center'), icon: ClipboardCheck },
        { href: '/invoices', label: t('dashboard.receive_goods'), icon: Package, writes: true },
        { href: '/inventory', label: t('dashboard.view_inventory'), icon: Archive },
    ];
    const quickActions = allActions.filter((action) => canWrite || !action.writes);

    return (
        <AppLayout title={t('dashboard.title')}>
            <Head title={t('dashboard.title')} />

            <div className="space-y-6">
                {/* ── Welcome header ── */}
                <div>
                    <h1 className="text-xl font-bold text-primary">
                        {t('dashboard.welcome', { name: auth.user.name })}
                    </h1>
                    <p className="mt-1 text-sm text-secondary">
                        {t('dashboard.welcome_desc')}
                    </p>
                </div>

                {/* ── Stat cards ── */}
                <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <StatCard
                        label={t('dashboard.review_queue')}
                        value={stats.review_queue}
                        icon={ClipboardCheck}
                        href="/review-center"
                        accent={stats.review_queue > 0 ? 'warning' : 'default'}
                    />
                    <StatCard
                        label={t('dashboard.exception_lines')}
                        value={stats.exception_lines}
                        icon={AlertTriangle}
                        href="/review-center"
                        accent={stats.exception_lines > 0 ? 'danger' : 'default'}
                    />
                    <StatCard
                        label={t('dashboard.total_overcharges')}
                        value={stats.total_overcharges > 0 ? formatAmount(stats.total_overcharges) : '0'}
                        icon={ShieldAlert}
                        href="/invoices?view=overcharged"
                        accent={stats.total_overcharges > 0 ? 'danger' : 'success'}
                    />
                    <StatCard
                        label={t('dashboard.items_in_stock')}
                        value={stats.items_in_stock}
                        icon={Archive}
                        href="/inventory"
                    />
                </div>

                {/* ── Pipeline bar ── */}
                <PipelineBar pipeline={pipeline} t={t} />

                {/* ── Quick actions ── */}
                <div className="flex flex-wrap gap-2">
                    {quickActions.map((action) => (
                        <Link
                            key={action.href + action.label}
                            href={action.href}
                            className="inline-flex items-center gap-2 rounded-md border border-border bg-surface-raised px-4 py-2.5 text-sm font-medium text-primary transition-colors hover:border-gold/40 hover:bg-surface"
                        >
                            <action.icon className="h-4 w-4 text-secondary" />
                            {action.label}
                        </Link>
                    ))}
                </div>

                {/* ── Recent invoices needing action ── */}
                <div className="rounded-lg border border-border bg-surface-raised">
                    <div className="flex items-center justify-between border-b border-border px-4 py-3">
                        <h2 className="text-sm font-semibold text-primary">{t('dashboard.recent_invoices')}</h2>
                        <Link href="/review-center" className="text-xs font-medium text-gold hover:text-gold-hover">
                            {t('dashboard.view_all')}
                        </Link>
                    </div>

                    {recentInvoices.length === 0 ? (
                        <p className="p-8 text-center text-sm text-muted">{t('dashboard.no_invoices')}</p>
                    ) : (
                        <div className="divide-y divide-border">
                            {recentInvoices.map((inv) => (
                                <Link
                                    key={inv.id}
                                    href={`/invoices/${inv.id}/review`}
                                    className="flex flex-wrap items-center gap-x-4 gap-y-1 px-4 py-3 transition-colors hover:bg-surface"
                                >
                                    <div className="min-w-0 flex-1">
                                        <p className="truncate text-sm font-medium text-primary">
                                            <bdi>{inv.invoice_number ?? `#${inv.id}`}</bdi>
                                            {inv.vendor_name && (
                                                <span className="text-secondary"> · <bdi>{inv.vendor_name}</bdi></span>
                                            )}
                                        </p>
                                        {inv.invoice_date && (
                                            <p className="text-xs text-muted">{formatCalendarDate(inv.invoice_date, locale)}</p>
                                        )}
                                    </div>

                                    <div className="flex items-center gap-3">
                                        {inv.flagged_lines > 0 && (
                                            <span className="flex items-center gap-1 text-xs text-danger">
                                                <AlertTriangle className="h-3.5 w-3.5" />
                                                {t('dashboard.flagged_lines', { count: inv.flagged_lines })}
                                            </span>
                                        )}
                                        {inv.total_variance > 0 && (
                                            <span className="text-xs font-medium tabular-nums text-danger">
                                                +{formatAmount(inv.total_variance)}
                                            </span>
                                        )}
                                        <StatusBadge status={inv.status} />
                                    </div>
                                </Link>
                            ))}
                        </div>
                    )}
                </div>
            </div>
        </AppLayout>
    );
}
