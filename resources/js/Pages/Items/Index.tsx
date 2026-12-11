import { useState, useCallback } from 'react';
import { Head, router, useForm, usePage } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import { Button } from '@/Components/ui/Button';
import { Input } from '@/Components/ui/Input';
import { Label } from '@/Components/ui/Label';
import { Select } from '@/Components/ui/Select';
import {
    Dialog, DialogContent, DialogHeader, DialogTitle, DialogFooter,
} from '@/Components/ui/Dialog';
import {
    Table, TableHeader, TableBody, TableRow, TableHead, TableCell,
} from '@/Components/ui/Table';
import { Pagination } from '@/Components/ui/Pagination';
import { Badge } from '@/Components/ui/Badge';
import { Plus, Pencil, Trash2, Search, X } from 'lucide-react';
import { useTranslate } from '@/lib/useTranslate';
import { useUomLabel } from '@/lib/useUomLabel';
import { buildConversions, toRows, type ConversionRow } from '@/lib/uomKeys';
import type { PageProps, Item, PaginatedData } from '@/types';

interface Props extends PageProps {
    items: PaginatedData<Item>;
    filters: { search?: string };
}

const UOM_KEYS = [
    'piece', 'carton', 'box', 'bag', 'sack', 'kg', 'gram', 'liter', 'ml', 'bottle', 'unit'
];

type ItemForm = {
    name: string;
    sku: string;
    base_uom: string;
    uom_conversions: Record<string, number> | null;
    stock_uom: string | null;
};

const emptyForm: ItemForm = {
    name: '',
    sku: '',
    base_uom: 'piece',
    uom_conversions: null,
    stock_uom: null,
};

export default function ItemsIndex({ items, filters }: Props) {
    const t = useTranslate();
    const canManage = usePage<PageProps>().props.auth.can.manageCatalog;
    const uomLabel = useUomLabel();
    const [dialogOpen, setDialogOpen] = useState(false);
    const [deleteOpen, setDeleteOpen] = useState(false);
    const [editing, setEditing] = useState<Item | null>(null);
    const [deleting, setDeleting] = useState<Item | null>(null);
    const [viewingItem, setViewingItem] = useState<Item | null>(null);

    // Dynamic UOM conversion rows — local state synced into the Inertia form on submit
    const [conversions, setConversions] = useState<ConversionRow[]>([]);

    const form = useForm<ItemForm>({ ...emptyForm });

    // ── Search ──
    const handleSearch = useCallback(
        (value: string) => {
            router.get('/items', { search: value || undefined }, {
                preserveState: true,
                replace: true,
            });
        },
        [],
    );

    // ── Conversion helpers ──
    const addConversion = () => {
        setConversions((prev) => {
            const used = new Set(prev.map((c) => c.unit));
            const unit = UOM_KEYS.find((k) => k !== form.data.base_uom && !used.has(k)) ?? '';
            return [...prev, { unit, value: '' }];
        });
    };

    const removeConversion = (index: number) => {
        setConversions((prev) => prev.filter((_, i) => i !== index));
    };

    const updateConversion = (index: number, field: 'unit' | 'value', val: string) => {
        setConversions((prev) =>
            prev.map((entry, i) => (i === index ? { ...entry, [field]: val } : entry)),
        );
    };

    const built = buildConversions(conversions);

    // ── Open create dialog ──
    const openCreate = () => {
        setEditing(null);
        form.setData({ ...emptyForm });
        form.clearErrors();
        setConversions([]);
        setDialogOpen(true);
    };

    // ── Open edit dialog ──
    const openEdit = (item: Item) => {
        setEditing(item);
        form.setData({
            name: item.name,
            sku: item.sku ?? '',
            base_uom: item.base_uom,
            uom_conversions: item.uom_conversions,
            stock_uom: item.stock_uom ?? null,
        });
        form.clearErrors();
        setConversions(toRows(item.uom_conversions));
        setDialogOpen(true);
    };

    // ── Submit ──
    const handleSubmit = (e: React.FormEvent) => {
        e.preventDefault();
        if (built.duplicate) {
            form.setError('uom_conversions', t('items.duplicate_conversion'));
            return;
        }
        const data = { ...form.data, uom_conversions: built.record, stock_uom: form.data.stock_uom || null };
        if (editing) {
            router.put(`/items/${editing.id}`, data, {
                onSuccess: () => setDialogOpen(false),
                preserveScroll: true,
                onError: (errors) => form.setError(errors as any),
            });
        } else {
            router.post('/items', data, {
                onSuccess: () => setDialogOpen(false),
                preserveScroll: true,
                onError: (errors) => form.setError(errors as any),
            });
        }
    };

    // ── Delete ──
    const confirmDelete = (item: Item) => {
        setDeleting(item);
        setDeleteOpen(true);
    };

    const handleDelete = () => {
        if (!deleting) return;
        router.delete(`/items/${deleting.id}`, {
            onSuccess: () => {
                setDeleteOpen(false);
                setDeleting(null);
            },
            preserveScroll: true,
        });
    };

    return (
        <AppLayout title={t('items.title')}>
            <Head title={t('items.title')} />

            {/* ── Toolbar ── */}
            <div className="mb-4 flex items-center justify-between gap-4">
                <div className="relative w-72">
                    <Search className="absolute start-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted" />
                    <Input
                        id="item-search"
                        placeholder={t('search')}
                        defaultValue={filters.search ?? ''}
                        onChange={(e) => handleSearch(e.target.value)}
                        className="ps-9"
                    />
                </div>
                {canManage && (
                    <Button id="item-create-btn" onClick={openCreate}>
                        <Plus className="h-4 w-4" />
                        {t('items.create')}
                    </Button>
                )}
            </div>

            {/* ── Data table ── */}
            <div className="rounded-lg border border-border bg-surface-raised">
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>{t('items.name')}</TableHead>
                            <TableHead>{t('items.sku')}</TableHead>
                            <TableHead>{t('items.base_uom')}</TableHead>
                            <TableHead>{t('items.uom_conversions')}</TableHead>
                            {canManage && <TableHead className="w-24">{t('actions')}</TableHead>}
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        {items.data.length === 0 ? (
                            <TableRow>
                                <TableCell colSpan={5} className="text-center text-muted py-8">
                                    {t('no_results')}
                                </TableCell>
                            </TableRow>
                        ) : (
                            items.data.map((item) => (
                                <TableRow key={item.id}>
                                    <TableCell className="font-medium">{item.name}</TableCell>
                                    <TableCell className="text-secondary font-mono text-xs">
                                        {item.sku ?? '—'}
                                    </TableCell>
                                    <TableCell>
                                        <Badge>{t(`uom.${item.base_uom}`) ?? item.base_uom}</Badge>
                                    </TableCell>
                                    <TableCell>
                                        {item.uom_conversions && Object.keys(item.uom_conversions).length > 0 ? (
                                            <Button
                                                className="bg-gold text-white hover:bg-gold-hover border-none"
                                                size="sm"
                                                onClick={() => setViewingItem(item)}
                                            >
                                                {t('items.view_conversions')}
                                            </Button>
                                        ) : (
                                            <span className="text-secondary text-xs">—</span>
                                        )}
                                    </TableCell>
                                    {canManage && (
                                        <TableCell>
                                            <div className="flex gap-1">
                                                <Button
                                                    variant="ghost"
                                                    size="icon"
                                                    onClick={() => openEdit(item)}
                                                    aria-label={t('edit')}
                                                >
                                                    <Pencil className="h-4 w-4" />
                                                </Button>
                                                <Button
                                                    variant="ghost"
                                                    size="icon"
                                                    onClick={() => confirmDelete(item)}
                                                    aria-label={t('delete')}
                                                    className="text-danger hover:text-danger"
                                                >
                                                    <Trash2 className="h-4 w-4" />
                                                </Button>
                                            </div>
                                        </TableCell>
                                    )}
                                </TableRow>
                            ))
                        )}
                    </TableBody>
                </Table>
                <Pagination
                    links={items.links}
                    from={items.from}
                    to={items.to}
                    total={items.total}
                />
            </div>

            {/* ── Create / Edit Dialog ── */}
            <Dialog open={dialogOpen} onClose={() => setDialogOpen(false)}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>
                            {editing ? t('items.edit') : t('items.create')}
                        </DialogTitle>
                    </DialogHeader>
                    <form onSubmit={handleSubmit} className="space-y-4">
                        <div>
                            <Label htmlFor="item-name">{t('items.name')} *</Label>
                            <Input
                                id="item-name"
                                value={form.data.name}
                                onChange={(e) => form.setData('name', e.target.value)}
                                className="mt-1"
                            />
                            {form.errors.name && (
                                <p className="mt-1 text-xs text-danger">{form.errors.name}</p>
                            )}
                        </div>
                        <div>
                            <Label htmlFor="item-sku">{t('items.sku')}</Label>
                            <Input
                                id="item-sku"
                                value={form.data.sku}
                                onChange={(e) => form.setData('sku', e.target.value)}
                                className="mt-1 font-mono"
                            />
                            {form.errors.sku && (
                                <p className="mt-1 text-xs text-danger">{form.errors.sku}</p>
                            )}
                        </div>
                        <div>
                            <Label htmlFor="item-uom">{t('items.base_uom')} *</Label>
                            <Select
                                id="item-uom"
                                value={form.data.base_uom}
                                onChange={(e) => form.setData('base_uom', e.target.value)}
                                className="mt-1"
                            >
                                {UOM_KEYS.map((key) => (
                                    <option key={key} value={key}>
                                        {t(`uom.${key}`)}
                                    </option>
                                ))}
                            </Select>
                            {form.errors.base_uom && (
                                <p className="mt-1 text-xs text-danger">{form.errors.base_uom}</p>
                            )}
                        </div>

                        {/* ── UOM Conversions (dynamic key-value) ── */}
                        <div>
                            <div className="flex items-center justify-between mb-2">
                                <Label>{t('items.uom_conversions')}</Label>
                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="sm"
                                    onClick={addConversion}
                                >
                                    <Plus className="h-3 w-3" />
                                    {t('items.add_conversion')}
                                </Button>
                            </div>
                            {conversions.length > 0 && (
                                <div className="space-y-2">
                                    {conversions.map((entry, i) => (
                                        <div key={i} className="flex items-center gap-2">
                                            <Select
                                                value={entry.unit}
                                                onChange={(e) => updateConversion(i, 'unit', e.target.value)}
                                                className="flex-1"
                                            >
                                                <option value="" disabled>{t('items.uom_name')}</option>
                                                {UOM_KEYS.filter(k => k !== form.data.base_uom).map((key) => (
                                                    <option key={key} value={key}>
                                                        {t(`uom.${key}`)}
                                                    </option>
                                                ))}
                                            </Select>
                                            <span className="text-xs text-muted">=</span>
                                            <Input
                                                type="number"
                                                placeholder={t('items.uom_factor')}
                                                value={entry.value}
                                                onChange={(e) => updateConversion(i, 'value', e.target.value)}
                                                className="w-28"
                                                step="any"
                                                min="0.001"
                                            />
                                            <span className="text-xs text-muted whitespace-nowrap">
                                                {t(`uom.${form.data.base_uom}`) ?? form.data.base_uom}
                                            </span>
                                            <Button
                                                type="button"
                                                variant="ghost"
                                                size="icon"
                                                onClick={() => removeConversion(i)}
                                                className="text-danger hover:text-danger shrink-0"
                                            >
                                                <X className="h-3 w-3" />
                                            </Button>
                                        </div>
                                    ))}
                                </div>
                            )}
                            {form.errors.uom_conversions && (
                                <p className="mt-1 text-xs text-danger">{form.errors.uom_conversions}</p>
                            )}
                        </div>

                        {/* ── Stock UOM ── */}
                        {conversions.length > 0 && (
                            <div>
                                <Label htmlFor="item-stock-uom">{t('items.stock_uom')}</Label>
                                <Select
                                    id="item-stock-uom"
                                    value={form.data.stock_uom ?? ''}
                                    onChange={(e) => form.setData('stock_uom', e.target.value || null)}
                                    className="mt-1"
                                >
                                    <option value="">{t(`uom.${form.data.base_uom}`) ?? form.data.base_uom}</option>
                                    {Object.keys(built.record ?? {}).map((key) => (
                                        <option key={key} value={key}>{uomLabel(key)}</option>
                                    ))}
                                </Select>
                                <p className="mt-1 text-xs text-muted">{t('items.stock_uom_hint')}</p>
                                {form.errors.stock_uom && (
                                    <p className="mt-1 text-xs text-danger">{form.errors.stock_uom}</p>
                                )}
                            </div>
                        )}

                        <DialogFooter>
                            <Button type="submit" disabled={form.processing}>
                                {t('save')}
                            </Button>
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setDialogOpen(false)}
                            >
                                {t('cancel')}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            {/* ── Delete Confirmation ── */}
            <Dialog open={deleteOpen} onClose={() => setDeleteOpen(false)}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>{t('items.delete_title')}</DialogTitle>
                    </DialogHeader>
                    <p className="text-sm text-secondary">
                        {t('items.delete_body')} (<strong>{deleting?.name}</strong>)
                    </p>
                    <DialogFooter>
                        <Button variant="destructive" onClick={handleDelete}>
                            {t('delete')}
                        </Button>
                        <Button variant="outline" onClick={() => setDeleteOpen(false)}>
                            {t('cancel')}
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>

            {/* ── View Conversions Dialog ── */}
            <Dialog open={!!viewingItem} onClose={() => setViewingItem(null)}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>{t('items.uom_conversions')}</DialogTitle>
                    </DialogHeader>
                    {viewingItem && viewingItem.uom_conversions ? (
                        <div className="space-y-2 mt-4">
                            {Object.entries(viewingItem.uom_conversions).map(([k, v]) => (
                                <div key={k} className="flex justify-between items-center border-b border-border pb-2 text-sm">
                                    <span className="font-medium">1 {uomLabel(k)}</span>
                                    <span className="text-secondary">= {v} {t(`uom.${viewingItem.base_uom}`) ?? viewingItem.base_uom}</span>
                                </div>
                            ))}
                        </div>
                    ) : (
                        <p className="text-sm text-secondary mt-4">{t('no_results')}</p>
                    )}
                    <DialogFooter>
                        <Button onClick={() => setViewingItem(null)}>
                            {t('close')}
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </AppLayout>
    );
}
