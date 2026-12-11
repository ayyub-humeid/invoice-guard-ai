import { useEffect, useRef, useState } from 'react';
import { Search } from 'lucide-react';
import { visitInvoices, type Filters, type View } from '@/Components/invoices/workspace/filters';
import { Input } from '@/Components/ui/Input';
import { useTranslate } from '@/lib/useTranslate';
import { cn } from '@/lib/utils';

const views: View[] = ['all', 'action', 'processing', 'done', 'overcharged'];

interface Props {
    filters: Filters;
    counts: Record<View, number>;
}

/** Work-state tabs and the invoice search box. */
export function WorkspaceToolbar({ filters, counts }: Props) {
    const t = useTranslate();
    const timer = useRef<number>(undefined);
    const [search, setSearch] = useState(filters.search ?? '');
    const view = (filters.view ?? 'all') as View;

    // Switching batch starts a fresh search.
    useEffect(() => setSearch(filters.search ?? ''), [filters.batch]);
    useEffect(() => () => window.clearTimeout(timer.current), []);

    const changeSearch = (value: string) => {
        setSearch(value);
        window.clearTimeout(timer.current);
        timer.current = window.setTimeout(() => visitInvoices({ ...filters, search: value }), 300);
    };

    return (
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
                        {t(`invoices.views.${v}`)} <span className="opacity-80">{counts[v]}</span>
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
    );
}
