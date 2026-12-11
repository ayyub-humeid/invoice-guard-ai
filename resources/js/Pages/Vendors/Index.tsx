import { useState, useCallback } from 'react';
import { Head, router, useForm, usePage } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import { Button } from '@/Components/ui/Button';
import { Input } from '@/Components/ui/Input';
import { Label } from '@/Components/ui/Label';
import {
    Dialog, DialogContent, DialogHeader, DialogTitle, DialogFooter,
} from '@/Components/ui/Dialog';
import {
    Table, TableHeader, TableBody, TableRow, TableHead, TableCell,
} from '@/Components/ui/Table';
import { Pagination } from '@/Components/ui/Pagination';
import { Plus, Pencil, Trash2, Search } from 'lucide-react';
import { useTranslate } from '@/lib/useTranslate';
import type { PageProps, Vendor, PaginatedData } from '@/types';

interface Props extends PageProps {
    vendors: PaginatedData<Vendor>;
    filters: { search?: string };
}

type VendorForm = {
    name: string;
    tax_number: string;
    contact_email: string;
    contact_phone: string;
};

const emptyForm: VendorForm = {
    name: '',
    tax_number: '',
    contact_email: '',
    contact_phone: '',
};

export default function VendorsIndex({ vendors, filters }: Props) {
    const t = useTranslate();
    const canManage = usePage<PageProps>().props.auth.can.manageCatalog;
    const [dialogOpen, setDialogOpen] = useState(false);
    const [deleteOpen, setDeleteOpen] = useState(false);
    const [editing, setEditing] = useState<Vendor | null>(null);
    const [deleting, setDeleting] = useState<Vendor | null>(null);

    const form = useForm<VendorForm>({ ...emptyForm });

    // ── Search ──
    const handleSearch = useCallback(
        (value: string) => {
            router.get('/vendors', { search: value || undefined }, {
                preserveState: true,
                replace: true,
            });
        },
        [],
    );

    // ── Open create dialog ──
    const openCreate = () => {
        setEditing(null);
        form.setData({ ...emptyForm });
        form.clearErrors();
        setDialogOpen(true);
    };

    // ── Open edit dialog ──
    const openEdit = (vendor: Vendor) => {
        setEditing(vendor);
        form.setData({
            name: vendor.name,
            tax_number: vendor.tax_number ?? '',
            contact_email: vendor.contact_email ?? '',
            contact_phone: vendor.contact_phone ?? '',
        });
        form.clearErrors();
        setDialogOpen(true);
    };

    // ── Submit create/edit ──
    const handleSubmit = (e: React.FormEvent) => {
        e.preventDefault();
        if (editing) {
            form.put(`/vendors/${editing.id}`, {
                onSuccess: () => setDialogOpen(false),
                preserveScroll: true,
            });
        } else {
            form.post('/vendors', {
                onSuccess: () => setDialogOpen(false),
                preserveScroll: true,
            });
        }
    };

    // ── Delete ──
    const confirmDelete = (vendor: Vendor) => {
        setDeleting(vendor);
        setDeleteOpen(true);
    };

    const handleDelete = () => {
        if (!deleting) return;
        router.delete(`/vendors/${deleting.id}`, {
            onSuccess: () => {
                setDeleteOpen(false);
                setDeleting(null);
            },
            preserveScroll: true,
        });
    };

    return (
        <AppLayout title={t('vendors.title')}>
            <Head title={t('vendors.title')} />

            {/* ── Toolbar ── */}
            <div className="mb-4 flex items-center justify-between gap-4">
                <div className="relative w-72">
                    <Search className="absolute start-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted" />
                    <Input
                        id="vendor-search"
                        placeholder={t('search')}
                        defaultValue={filters.search ?? ''}
                        onChange={(e) => handleSearch(e.target.value)}
                        className="ps-9"
                    />
                </div>
                {canManage && (
                    <Button id="vendor-create-btn" onClick={openCreate}>
                        <Plus className="h-4 w-4" />
                        {t('vendors.create')}
                    </Button>
                )}
            </div>

            {/* ── Data table ── */}
            <div className="rounded-lg border border-border bg-surface-raised">
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>{t('vendors.name')}</TableHead>
                            <TableHead>{t('vendors.tax_number')}</TableHead>
                            <TableHead>{t('vendors.contact_email')}</TableHead>
                            <TableHead>{t('vendors.contact_phone')}</TableHead>
                            {canManage && <TableHead className="w-24">{t('actions')}</TableHead>}
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        {vendors.data.length === 0 ? (
                            <TableRow>
                                <TableCell colSpan={5} className="text-center text-muted py-8">
                                    {t('no_results')}
                                </TableCell>
                            </TableRow>
                        ) : (
                            vendors.data.map((vendor) => (
                                <TableRow key={vendor.id}>
                                    <TableCell className="font-medium">{vendor.name}</TableCell>
                                    <TableCell className="text-secondary">{vendor.tax_number ?? '—'}</TableCell>
                                    <TableCell className="text-secondary">{vendor.contact_email ?? '—'}</TableCell>
                                    <TableCell className="text-secondary">{vendor.contact_phone ?? '—'}</TableCell>
                                    {canManage && (
                                        <TableCell>
                                            <div className="flex gap-1">
                                                <Button
                                                    variant="ghost"
                                                    size="icon"
                                                    onClick={() => openEdit(vendor)}
                                                    aria-label={t('edit')}
                                                >
                                                    <Pencil className="h-4 w-4" />
                                                </Button>
                                                <Button
                                                    variant="ghost"
                                                    size="icon"
                                                    onClick={() => confirmDelete(vendor)}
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
                    links={vendors.links}
                    from={vendors.from}
                    to={vendors.to}
                    total={vendors.total}
                />
            </div>

            {/* ── Create / Edit Dialog ── */}
            <Dialog open={dialogOpen} onClose={() => setDialogOpen(false)}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>
                            {editing ? t('vendors.edit') : t('vendors.create')}
                        </DialogTitle>
                    </DialogHeader>
                    <form onSubmit={handleSubmit} className="space-y-4">
                        <div>
                            <Label htmlFor="vendor-name">{t('vendors.name')} *</Label>
                            <Input
                                id="vendor-name"
                                value={form.data.name}
                                onChange={(e) => form.setData('name', e.target.value)}
                                className="mt-1"
                            />
                            {form.errors.name && (
                                <p className="mt-1 text-xs text-danger">{form.errors.name}</p>
                            )}
                        </div>
                        <div>
                            <Label htmlFor="vendor-tax">{t('vendors.tax_number')}</Label>
                            <Input
                                id="vendor-tax"
                                value={form.data.tax_number}
                                onChange={(e) => form.setData('tax_number', e.target.value)}
                                className="mt-1"
                            />
                            {form.errors.tax_number && (
                                <p className="mt-1 text-xs text-danger">{form.errors.tax_number}</p>
                            )}
                        </div>
                        <div>
                            <Label htmlFor="vendor-email">{t('vendors.contact_email')}</Label>
                            <Input
                                id="vendor-email"
                                type="email"
                                value={form.data.contact_email}
                                onChange={(e) => form.setData('contact_email', e.target.value)}
                                className="mt-1"
                            />
                            {form.errors.contact_email && (
                                <p className="mt-1 text-xs text-danger">{form.errors.contact_email}</p>
                            )}
                        </div>
                        <div>
                            <Label htmlFor="vendor-phone">{t('vendors.contact_phone')}</Label>
                            <Input
                                id="vendor-phone"
                                type="tel"
                                dir="ltr"
                                value={form.data.contact_phone}
                                onChange={(e) => form.setData('contact_phone', e.target.value)}
                                className="mt-1 text-start"
                            />
                            {form.errors.contact_phone && (
                                <p className="mt-1 text-xs text-danger">{form.errors.contact_phone}</p>
                            )}
                        </div>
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
                        <DialogTitle>{t('vendors.delete_title')}</DialogTitle>
                    </DialogHeader>
                    <p className="text-sm text-secondary">
                        {t('vendors.delete_body')} (<strong>{deleting?.name}</strong>)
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
        </AppLayout>
    );
}
