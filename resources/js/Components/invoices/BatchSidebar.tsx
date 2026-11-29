import { useEffect, useRef, useState } from 'react';
import { router } from '@inertiajs/react';
import { Inbox, Layers, Plus, Search } from 'lucide-react';
import { Input } from '@/Components/ui/Input';
import { Select } from '@/Components/ui/Select';
import { Button } from '@/Components/ui/Button';
import { useTranslate } from '@/lib/useTranslate';
import { cn } from '@/lib/utils';
import type { Batch } from '@/types';

export type Filters = {
    search?: string;
    batch?: string;
    view?: string;
    batch_search?: string;
};

export function visitInvoices(filters: Filters) {
    const query = Object.fromEntries(Object.entries(filters).filter(([, value]) => value));
    router.get('/invoices', query, { preserveState: true, preserveScroll: true, replace: true });
}

interface Props {
    batches: Batch[];
    totals: { all: number; unassigned: number };
    filters: Filters;
    onCreate: () => void;
}

export function BatchSidebar({ batches, totals, filters, onCreate }: Props) {
    const t = useTranslate();
    const current = filters.batch ?? '';
    const [query, setQuery] = useState(filters.batch_search ?? '');
    const timer = useRef<number>(undefined);

    useEffect(() => () => window.clearTimeout(timer.current), []);

    const select = (batch: string) => visitInvoices({ batch, batch_search: filters.batch_search });

    const search = (value: string) => {
        setQuery(value);
        window.clearTimeout(timer.current);
        timer.current = window.setTimeout(() => visitInvoices({ ...filters, batch_search: value }), 300);
    };

    const row = (value: string, label: string, count: number, icon: React.ReactNode, attention = 0) => (
        <li key={value}>
            <button
                type="button"
                onClick={() => select(value)}
                aria-current={current === value ? 'true' : undefined}
                className={cn(
                    'flex w-full cursor-pointer items-center gap-2.5 rounded-md px-2.5 py-2 text-start text-sm transition-colors duration-150',
                    'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring',
                    current === value
                        ? 'bg-gold/15 font-semibold text-primary'
                        : 'text-secondary hover:bg-surface hover:text-primary',
                )}
            >
                {icon}
                <span className="min-w-0 flex-1 truncate" title={label}>{label}</span>
                {attention > 0 && (
                    <span
                        className="rounded bg-warning-bg px-1.5 text-xs font-semibold text-amber-800"
                        title={`${t('invoices.views.action')}: ${attention}`}
                    >
                        {attention}
                    </span>
                )}
                <span className="min-w-6 text-end text-xs text-secondary">{count}</span>
            </button>
        </li>
    );

    return (
        <>
            {/* Small screens: the same choice as a select. */}
            <div className="flex gap-2 lg:hidden">
                <Select value={current} onChange={(e) => select(e.target.value)} aria-label={t('batches.title')}>
                    <option value="">{t('invoices.all_invoices')} ({totals.all})</option>
                    <option value="none">{t('invoices.unassigned')} ({totals.unassigned})</option>
                    {batches.map((b) => (
                        <option key={b.id} value={String(b.id)}>{b.name} ({b.invoices_count ?? 0})</option>
                    ))}
                </Select>
                <Button variant="outline" size="icon" onClick={onCreate} aria-label={t('batches.create')} className="shrink-0">
                    <Plus className="h-4 w-4" />
                </Button>
            </div>

            <aside className="hidden self-start rounded-lg border border-border bg-surface-raised p-3 lg:sticky lg:top-20 lg:block">
                <div className="mb-2 flex items-center justify-between gap-2">
                    <h2 className="text-sm font-bold text-primary">{t('batches.title')}</h2>
                    <Button variant="outline" size="sm" onClick={onCreate}>
                        <Plus className="h-3.5 w-3.5" />
                        {t('batches.create')}
                    </Button>
                </div>

                <ul className="space-y-0.5">
                    {row('', t('invoices.all_invoices'), totals.all, <Inbox className="h-4 w-4 shrink-0" />)}
                    {row('none', t('invoices.unassigned'), totals.unassigned, <Inbox className="h-4 w-4 shrink-0 opacity-50" />)}
                </ul>

                <div className="relative mb-2 mt-3 border-t border-border pt-3">
                    <Search className="pointer-events-none absolute start-2.5 top-[calc(50%+0.375rem)] h-3.5 w-3.5 -translate-y-1/2 text-secondary" />
                    <Input
                        type="search"
                        value={query}
                        onChange={(e) => search(e.target.value)}
                        placeholder={t('invoices.search_batches')}
                        aria-label={t('invoices.search_batches')}
                        className="h-8 ps-8 text-xs"
                    />
                </div>

                <ul className="max-h-[calc(100vh-20rem)] space-y-0.5 overflow-y-auto">
                    {batches.map((b) => row(
                        String(b.id),
                        b.name,
                        b.invoices_count ?? 0,
                        <Layers className="h-4 w-4 shrink-0" />,
                        b.action_count,
                    ))}
                </ul>
                {batches.length === 0 && (
                    <p className="px-2.5 py-2 text-xs text-secondary">
                        {query ? t('invoices.no_batches_found') : t('batches.empty')}
                    </p>
                )}
            </aside>
        </>
    );
}
