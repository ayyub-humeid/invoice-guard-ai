import { useEffect, useRef, useState } from 'react';
import { router } from '@inertiajs/react';
import { Check, Search } from 'lucide-react';
import { Button } from '@/Components/ui/Button';
import { Input } from '@/Components/ui/Input';
import { useTranslate } from '@/lib/useTranslate';
import type { Item } from '@/types';

interface Props {
    invoiceId: number;
    lineId: number;
    canConfirm: boolean;
}

/** Search the catalog and confirm which item an invoice line refers to. */
export function ItemSearchDropdown({ invoiceId, lineId, canConfirm }: Props) {
    const t = useTranslate();
    const [query, setQuery] = useState('');
    const [results, setResults] = useState<Item[]>([]);
    const [loading, setLoading] = useState(false);
    const [open, setOpen] = useState(false);
    const [selected, setSelected] = useState<Item | null>(null);
    const container = useRef<HTMLDivElement>(null);
    const timer = useRef<number>(undefined);

    useEffect(() => {
        const closeOnOutsideClick = (e: MouseEvent) => {
            if (!container.current?.contains(e.target as Node)) setOpen(false);
        };
        document.addEventListener('mousedown', closeOnOutsideClick);
        return () => document.removeEventListener('mousedown', closeOnOutsideClick);
    }, []);

    //search here
    const search = (term: string) => {
        if (!term) {
            setResults([]);
            return;
        }
        setLoading(true);
        fetch(`/invoices/items/search?q=${encodeURIComponent(term)}`)
            .then((response) => response.json())
            .then((items: Item[]) => setResults(items))
            .catch(() => {})
            .finally(() => setLoading(false));
    };

    const type = (value: string) => {
        setQuery(value);
        setOpen(true);
        window.clearTimeout(timer.current);
        timer.current = window.setTimeout(() => search(value), 250);
    };

    const choose = (item: Item) => {
        setSelected(item);
        setQuery(item.name);
        setOpen(false);
    };

    const confirm = () => {
        if (!selected) return;
        router.post(
            `/invoices/${invoiceId}/lines/${lineId}/confirm-match`,
            { item_id: selected.id },
            { preserveScroll: true },
        );
    };

    return (
        <div ref={container} className="relative flex items-center gap-2">
            <div className="relative flex-1">
                <Search className="absolute start-2 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-muted" />
                <Input
                    value={query}
                    onChange={(e) => type(e.target.value)}
                    onFocus={() => query && setOpen(true)}
                    placeholder={t('review.select_item')}
                    className="h-8 ps-8 text-xs"
                    disabled={!canConfirm}
                />
                {open && (
                    <div className="absolute top-full z-50 mt-1 max-h-48 w-full overflow-y-auto rounded-md border border-border bg-surface-raised shadow-sm">
                        {loading && <div className="px-3 py-2 text-xs text-muted">{t('review.searching')}</div>}
                        {!loading && results.length === 0 && query && (
                            <div className="px-3 py-2 text-xs text-muted">{t('review.no_items_found')}</div>
                        )}
                        {results.map((item) => (
                            <button
                                key={item.id}
                                type="button"
                                className="flex w-full items-center justify-between px-3 py-2 text-start text-sm transition-colors hover:bg-surface"
                                onClick={() => choose(item)}
                            >
                                <span className="font-medium text-primary">{item.name}</span>
                                {item.sku && <span className="text-xs text-muted">{item.sku}</span>}
                            </button>
                        ))}
                    </div>
                )}
            </div>
            {selected && (
                <Button size="sm" onClick={confirm} disabled={!canConfirm} className="h-8 text-xs">
                    <Check className="h-3 w-3" />
                    {t('review.confirm_item')}
                </Button>
            )}
        </div>
    );
}
