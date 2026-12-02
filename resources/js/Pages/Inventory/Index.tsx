import { Head, router, usePage } from '@inertiajs/react';
import { Search } from 'lucide-react';
import AppLayout from '@/Layouts/AppLayout';
import { StockQuantity } from '@/Components/StockQuantity';
import { Input } from '@/Components/ui/Input';
import { Pagination } from '@/Components/ui/Pagination';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/Components/ui/Table';
import { formatDateTime } from '@/lib/date';
import { useTranslate } from '@/lib/useTranslate';
import type { PageProps, PaginatedData } from '@/types';

interface InventoryRow {
    id: number;
    name: string;
    sku: string | null;
    base_uom: string;
    uom_conversions: Record<string, number> | null;
    on_hand: number;
    last_movement_at: string | null;
}

interface Props extends PageProps {
    items: PaginatedData<InventoryRow>;
    filters: { search?: string };
}

export default function InventoryIndex({ items, filters }: Props) {
    const t = useTranslate();
    const { locale } = usePage<PageProps>().props;

    const search = (value: string) =>
        router.get('/inventory', { search: value || undefined }, { preserveState: true, replace: true });

    return (
        <AppLayout title={t('inventory.title')}>
            <Head title={t('inventory.title')} />

            <div className="relative mb-4 w-full max-w-72">
                <Search className="absolute start-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted" />
                <Input
                    type="search"
                    aria-label={t('search')}
                    placeholder={t('search')}
                    defaultValue={filters.search ?? ''}
                    onChange={(e) => search(e.target.value)}
                    className="ps-9"
                />
            </div>

            <div className="overflow-x-auto rounded-lg border border-border bg-surface-raised">
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>{t('items.name')}</TableHead>
                            <TableHead>{t('items.sku')}</TableHead>
                            <TableHead>{t('inventory.on_hand')}</TableHead>
                            <TableHead>{t('inventory.last_movement')}</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        {items.data.length === 0 ? (
                            <TableRow>
                                <TableCell colSpan={4} className="py-8 text-center text-muted">
                                    {filters.search ? t('no_results') : t('inventory.empty')}
                                </TableCell>
                            </TableRow>
                        ) : (
                            items.data.map((item) => (
                                <TableRow key={item.id}>
                                    <TableCell className="font-medium">{item.name}</TableCell>
                                    <TableCell className="font-mono text-xs text-secondary">{item.sku ?? '—'}</TableCell>
                                    <TableCell>
                                        <StockQuantity
                                            quantity={item.on_hand}
                                            baseUom={item.base_uom}
                                            conversions={item.uom_conversions}
                                        />
                                    </TableCell>
                                    <TableCell className="whitespace-nowrap text-secondary">
                                        {item.last_movement_at ? formatDateTime(item.last_movement_at, locale) : '—'}
                                    </TableCell>
                                </TableRow>
                            ))
                        )}
                    </TableBody>
                </Table>
                <Pagination links={items.links} from={items.from} to={items.to} total={items.total} />
            </div>
        </AppLayout>
    );
}
