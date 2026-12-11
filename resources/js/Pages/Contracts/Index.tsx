import { useState, useCallback } from 'react';
import { Head, router, useForm, usePage, Link } from '@inertiajs/react';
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
import { Plus, Trash2, Search, FileText } from 'lucide-react';
import { formatCalendarDate } from '@/lib/date';
import { useTranslate } from '@/lib/useTranslate';
import type { PageProps, PaginatedData, Vendor } from '@/types';

// Define minimal contract type for Index
interface Contract {
    id: number;
    vendor_id: number;
    contract_number: string;
    valid_from: string;
    valid_to: string | null;
    status: string;
    vendor: Vendor;
}

interface Props extends PageProps {
    contracts: PaginatedData<Contract>;
    vendors: Vendor[];
    filters: { search?: string; vendor_id?: string; status?: string };
}

type ContractForm = {
    vendor_id: string;
    contract_number: string;
    valid_from: string;
    valid_to: string;
    status: string;
};

const emptyForm: ContractForm = {
    vendor_id: '',
    contract_number: '',
    valid_from: '',
    valid_to: '',
    status: 'active',
};

export default function ContractsIndex({ contracts, vendors, filters }: Props) {
    const t = useTranslate();
    const { locale, auth } = usePage<PageProps>().props;
    const canManage = auth.can.manageCatalog;
    const [dialogOpen, setDialogOpen] = useState(false);
    const [deleteOpen, setDeleteOpen] = useState(false);
    const [deleting, setDeleting] = useState<Contract | null>(null);

    const form = useForm<ContractForm>({ ...emptyForm });

    // ── Search & Filter ──
    const handleFilter = useCallback(
        (key: string, value: string) => {
            router.get('/contracts', { ...filters, [key]: value || undefined }, {
                preserveState: true,
                replace: true,
            });
        },
        [filters]
    );

    // ── Open create dialog ──
    const openCreate = () => {
        form.setData({ ...emptyForm });
        form.clearErrors();
        setDialogOpen(true);
    };

    // ── Submit create ──
    const handleSubmit = (e: React.FormEvent) => {
        e.preventDefault();
        form.post('/contracts', {
            onSuccess: () => setDialogOpen(false),
            preserveScroll: true,
        });
    };

    // ── Delete ──
    const confirmDelete = (contract: Contract) => {
        setDeleting(contract);
        setDeleteOpen(true);
    };

    const handleDelete = () => {
        if (!deleting) return;
        router.delete(`/contracts/${deleting.id}`, {
            onSuccess: () => {
                setDeleteOpen(false);
                setDeleting(null);
            },
            preserveScroll: true,
        });
    };

    return (
        <AppLayout title={t('contracts.title')}>
            <Head title={t('contracts.title')} />

            {/* ── Toolbar ── */}
            <div className="mb-4 flex items-center justify-between gap-4 flex-wrap">
                <div className="flex gap-4 items-center">
                    <div className="relative w-64">
                        <Search className="absolute start-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted" />
                        <Input
                            placeholder={t('search')}
                            defaultValue={filters.search ?? ''}
                            onChange={(e) => handleFilter('search', e.target.value)}
                            className="ps-9"
                        />
                    </div>
                    <Select
                        className="w-48"
                        value={filters.vendor_id ?? ''}
                        onChange={(e) => handleFilter('vendor_id', e.target.value)}
                    >
                        <option value="">{t('contracts.filters.vendor')}</option>
                        {vendors.map((v) => (
                            <option key={v.id} value={v.id}>{v.name}</option>
                        ))}
                    </Select>
                    <Select
                        className="w-40"
                        value={filters.status ?? ''}
                        onChange={(e) => handleFilter('status', e.target.value)}
                    >
                        <option value="">{t('contracts.filters.status')}</option>
                        <option value="active">{t('contracts.active')}</option>
                        <option value="inactive">{t('contracts.inactive')}</option>
                    </Select>
                </div>
                {canManage && (
                    <Button onClick={openCreate} className="bg-gold hover:bg-gold-hover text-white border-none">
                        <Plus className="h-4 w-4 me-2" />
                        {t('contracts.create')}
                    </Button>
                )}
            </div>

            {/* ── Data table ── */}
            <div className="rounded-lg border border-border bg-surface-raised">
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>{t('contracts.contract_number')}</TableHead>
                            <TableHead>{t('contracts.vendor')}</TableHead>
                            <TableHead>{t('contracts.valid_from')}</TableHead>
                            <TableHead>{t('contracts.valid_to')}</TableHead>
                            <TableHead>{t('contracts.status')}</TableHead>
                            <TableHead className="w-32">{t('actions')}</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        {contracts.data.length === 0 ? (
                            <TableRow>
                                <TableCell colSpan={6} className="text-center text-muted py-8">
                                    {t('no_results')}
                                </TableCell>
                            </TableRow>
                        ) : (
                            contracts.data.map((contract) => (
                                <TableRow key={contract.id}>
                                    <TableCell className="font-medium text-gold hover:underline">
                                        <Link href={`/contracts/${contract.id}`}>
                                            {contract.contract_number}
                                        </Link>
                                    </TableCell>
                                    <TableCell>{contract.vendor?.name}</TableCell>
                                    <TableCell>{formatCalendarDate(contract.valid_from, locale)}</TableCell>
                                    <TableCell className="text-secondary">
                                        {contract.valid_to ? formatCalendarDate(contract.valid_to, locale) : '—'}
                                    </TableCell>
                                    <TableCell>
                                        <span className={`px-2 py-1 rounded-full text-xs font-medium ${contract.status === 'active' ? 'bg-green-500/10 text-green-500' : 'bg-red-500/10 text-red-500'}`}>
                                            {t(`contracts.${contract.status}`)}
                                        </span>
                                    </TableCell>
                                    <TableCell>
                                        <div className="flex gap-1">
                                            <Link href={`/contracts/${contract.id}`}>
                                                <Button variant="ghost" size="icon" aria-label={t(canManage ? 'edit' : 'contracts.view')}>
                                                    <FileText className="h-4 w-4 text-secondary hover:text-gold" />
                                                </Button>
                                            </Link>
                                            {canManage && (
                                                <Button
                                                    variant="ghost"
                                                    size="icon"
                                                    onClick={() => confirmDelete(contract)}
                                                    aria-label={t('delete')}
                                                    className="text-danger hover:text-danger"
                                                >
                                                    <Trash2 className="h-4 w-4" />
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
                    links={contracts.links}
                    from={contracts.from}
                    to={contracts.to}
                    total={contracts.total}
                />
            </div>

            {/* ── Create Dialog ── */}
            <Dialog open={dialogOpen} onClose={() => setDialogOpen(false)}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>{t('contracts.create')}</DialogTitle>
                    </DialogHeader>
                    <form onSubmit={handleSubmit} className="space-y-4">
                        <div>
                            <Label>{t('contracts.vendor')} *</Label>
                            <Select
                                className="mt-1"
                                value={form.data.vendor_id}
                                onChange={(e) => form.setData('vendor_id', e.target.value)}
                            >
                                <option value="">{t('contracts.select_vendor')}</option>
                                {vendors.map((v) => (
                                    <option key={v.id} value={v.id}>{v.name}</option>
                                ))}
                            </Select>
                            {form.errors.vendor_id && <p className="mt-1 text-xs text-danger">{form.errors.vendor_id}</p>}
                        </div>
                        <div>
                            <Label>{t('contracts.contract_number')} *</Label>
                            <Input
                                value={form.data.contract_number}
                                onChange={(e) => form.setData('contract_number', e.target.value)}
                                className="mt-1"
                            />
                            {form.errors.contract_number && <p className="mt-1 text-xs text-danger">{form.errors.contract_number}</p>}
                        </div>
                        <div className="grid grid-cols-2 gap-4">
                            <div>
                                <Label>{t('contracts.valid_from')} *</Label>
                                <Input
                                    type="date"
                                    value={form.data.valid_from}
                                    onChange={(e) => form.setData('valid_from', e.target.value)}
                                    className="mt-1"
                                />
                                {form.errors.valid_from && <p className="mt-1 text-xs text-danger">{form.errors.valid_from}</p>}
                            </div>
                            <div>
                                <Label>{t('contracts.valid_to')}</Label>
                                <Input
                                    type="date"
                                    value={form.data.valid_to}
                                    onChange={(e) => form.setData('valid_to', e.target.value)}
                                    className="mt-1"
                                />
                                {form.errors.valid_to && <p className="mt-1 text-xs text-danger">{form.errors.valid_to}</p>}
                            </div>
                        </div>
                        <DialogFooter>
                            <Button type="submit" disabled={form.processing} className="bg-gold text-white hover:bg-gold-hover">
                                {t('save')}
                            </Button>
                            <Button type="button" variant="outline" onClick={() => setDialogOpen(false)}>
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
                        <DialogTitle>{t('contracts.delete_title')}</DialogTitle>
                    </DialogHeader>
                    <p className="text-sm text-secondary">
                        {t('contracts.delete_body')} (<strong>{deleting?.contract_number}</strong>)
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
