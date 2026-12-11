import { useState } from 'react';
import { Head, Link, router, useForm } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import { Button, buttonVariants } from '@/Components/ui/Button';
import { Dialog, DialogContent, DialogFooter, DialogHeader, DialogTitle } from '@/Components/ui/Dialog';
import { Input } from '@/Components/ui/Input';
import { Label } from '@/Components/ui/Label';
import { Pagination } from '@/Components/ui/Pagination';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/Components/ui/Table';
import { Eye, Plus, Search, Users } from 'lucide-react';
import { useTranslate } from '@/lib/useTranslate';
import type { PageProps, PaginatedData } from '@/types';

interface CompanyRow {
    id: number;
    name: string;
    users_count: number;
    admins_count: number;
}

interface Props extends PageProps {
    companies: PaginatedData<CompanyRow>;
    filters: { search?: string };
}

const emptyForm = { name: '', admin_name: '', admin_email: '', admin_password: '' };

const fields: { key: keyof typeof emptyForm; label: string; type: string }[] = [
    { key: 'name', label: 'companies.name', type: 'text' },
    { key: 'admin_name', label: 'users.name', type: 'text' },
    { key: 'admin_email', label: 'users.email', type: 'email' },
    { key: 'admin_password', label: 'users.password', type: 'password' },
];

export default function CompaniesIndex({ companies, filters }: Props) {
    const t = useTranslate();
    const [open, setOpen] = useState(false);
    const form = useForm({ ...emptyForm });

    const openDialog = () => {
        form.setData({ ...emptyForm });
        form.clearErrors();
        setOpen(true);
    };

    const handleSubmit = (e: React.FormEvent) => {
        e.preventDefault();
        form.post('/companies', { onSuccess: () => setOpen(false), preserveScroll: true });
    };

    return (
        <AppLayout title={t('companies.title')}>
            <Head title={t('companies.title')} />

            <div className="mb-4 flex flex-wrap items-center justify-between gap-3">
                <div className="relative w-72">
                    <Search className="absolute start-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted" />
                    <Input
                        aria-label={t('search')}
                        placeholder={t('search')}
                        defaultValue={filters.search ?? ''}
                        onChange={(e) =>
                            router.get('/companies', { search: e.target.value || undefined }, { preserveState: true, replace: true })
                        }
                        className="ps-9"
                    />
                </div>
                <Button onClick={openDialog}>
                    <Plus className="h-4 w-4" />
                    {t('companies.create')}
                </Button>
            </div>

            <div className="rounded-lg border border-border bg-surface-raised">
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>{t('companies.name')}</TableHead>
                            <TableHead>{t('companies.users')}</TableHead>
                            <TableHead>{t('companies.admins')}</TableHead>
                            <TableHead><span className="sr-only">{t('actions')}</span></TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        {companies.data.length === 0 ? (
                            <TableRow>
                                <TableCell colSpan={4} className="py-8 text-center text-muted">{t('no_results')}</TableCell>
                            </TableRow>
                        ) : (
                            companies.data.map((company) => (
                                <TableRow key={company.id}>
                                    <TableCell className="font-medium">
                                        <bdi>{company.name}</bdi>
                                    </TableCell>
                                    <TableCell className="tabular-nums text-secondary">{company.users_count}</TableCell>
                                    <TableCell
                                        className={company.admins_count === 0 ? 'font-semibold tabular-nums text-danger' : 'tabular-nums text-secondary'}
                                    >
                                        {company.admins_count}
                                    </TableCell>
                                    <TableCell className="space-x-2 text-end rtl:space-x-reverse">
                                        <Button size="sm" onClick={() => router.post(`/companies/${company.id}/view`)}>
                                            <Eye className="h-4 w-4" />
                                            {t('companies.view')}
                                        </Button>
                                        <Link
                                            href={`/companies/${company.id}/users`}
                                            className={buttonVariants({ size: 'sm', variant: 'outline' })}
                                        >
                                            <Users className="h-4 w-4" />
                                            {t('companies.manage')}
                                        </Link>
                                    </TableCell>
                                </TableRow>
                            ))
                        )}
                    </TableBody>
                </Table>
                <Pagination links={companies.links} from={companies.from} to={companies.to} total={companies.total} />
            </div>

            <Dialog open={open} onClose={() => setOpen(false)}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>{t('companies.create')}</DialogTitle>
                    </DialogHeader>
                    <form onSubmit={handleSubmit} className="space-y-4">
                        {fields.map(({ key, label, type }) => (
                            <div key={key}>
                                {key === 'admin_name' && (
                                    <h3 className="mb-3 border-t border-border pt-4 text-sm font-semibold text-primary">
                                        {t('companies.first_admin')}
                                    </h3>
                                )}
                                <Label htmlFor={`company-${key}`}>{t(label)} *</Label>
                                <Input
                                    id={`company-${key}`}
                                    type={type}
                                    required
                                    autoComplete={type === 'password' ? 'new-password' : 'off'}
                                    value={form.data[key]}
                                    onChange={(e) => form.setData(key, e.target.value)}
                                    className="mt-1"
                                />
                                {form.errors[key] && <p className="mt-1 text-xs text-danger">{form.errors[key]}</p>}
                            </div>
                        ))}
                        <DialogFooter>
                            <Button type="submit" disabled={form.processing}>{t('save')}</Button>
                            <Button type="button" variant="outline" onClick={() => setOpen(false)}>{t('cancel')}</Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
        </AppLayout>
    );
}
