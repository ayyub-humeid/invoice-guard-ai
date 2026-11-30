import { useEffect, useRef, useState } from 'react';
import { Head, router } from '@inertiajs/react';
import { Search } from 'lucide-react';
import AppLayout from '@/Layouts/AppLayout';
import { HistoryTable } from '@/Components/review-center/HistoryTable';
import { QueueTable } from '@/Components/review-center/QueueTable';
import { Input } from '@/Components/ui/Input';
import { Pagination } from '@/Components/ui/Pagination';
import { useTranslate } from '@/lib/useTranslate';
import { cn } from '@/lib/utils';
import type { DecisionEvent, Invoice, PageProps, PaginatedData } from '@/types';

type Tab = 'queue' | 'history';

interface Props extends PageProps {
    tab: Tab;
    queue: PaginatedData<Invoice> | null;
    history: PaginatedData<DecisionEvent> | null;
    queueCount: number;
    filters: { search: string };
}

const visit = (tab: Tab, search: string) =>
    router.get(
        '/review-center',
        Object.fromEntries(Object.entries({ tab: tab === 'queue' ? '' : tab, search }).filter(([, v]) => v)),
        { preserveState: true, preserveScroll: true, replace: true },
    );

export default function ReviewCenterIndex({ tab, queue, history, queueCount, filters }: Props) {
    const t = useTranslate();
    const timer = useRef<number>(undefined);
    const [search, setSearch] = useState(filters.search);

    useEffect(() => () => window.clearTimeout(timer.current), []);

    const changeSearch = (value: string) => {
        setSearch(value);
        window.clearTimeout(timer.current);
        timer.current = window.setTimeout(() => visit(tab, value), 300);
    };

    const page = tab === 'queue' ? queue : history;
    const empty = t(tab === 'queue' ? 'review_center.queue_empty' : 'review_center.history_empty');

    return (
        <AppLayout title={t('review_center.title')}>
            <Head title={t('review_center.title')} />

            <div className="rounded-lg border border-border bg-surface-raised">
                <div className="flex flex-wrap items-center justify-between gap-3 border-b border-border p-3">
                    <div className="flex flex-wrap gap-1" role="tablist" aria-label={t('review_center.title')}>
                        {(['queue', 'history'] as const).map((key) => (
                            <button
                                key={key}
                                type="button"
                                role="tab"
                                aria-selected={tab === key}
                                onClick={() => visit(key, search)}
                                className={cn(
                                    'inline-flex cursor-pointer items-center gap-1.5 rounded-md px-3 py-1.5 text-sm transition-colors duration-150',
                                    'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring',
                                    tab === key
                                        ? 'bg-surface-nav font-semibold text-on-nav-active'
                                        : 'text-secondary hover:bg-surface hover:text-primary',
                                )}
                            >
                                {t(`review_center.tabs.${key}`)}
                                {key === 'queue' && <span className="tabular-nums opacity-80">{queueCount}</span>}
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

                {page && page.data.length > 0 ? (
                    <>
                        {tab === 'queue' && queue && <QueueTable invoices={queue.data} />}
                        {tab === 'history' && history && <HistoryTable events={history.data} />}
                        <Pagination links={page.links} from={page.from} to={page.to} total={page.total} />
                    </>
                ) : (
                    <p className="px-6 py-14 text-center text-sm text-secondary">
                        {search ? t('invoices.empty_search') : empty}
                    </p>
                )}
            </div>
        </AppLayout>
    );
}
