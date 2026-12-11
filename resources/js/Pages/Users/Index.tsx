import { useState } from 'react';
import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import { Badge } from '@/Components/ui/Badge';
import { Button } from '@/Components/ui/Button';
import { ConfirmDialog } from '@/Components/ConfirmDialog';
import { Dialog, DialogContent, DialogFooter, DialogHeader, DialogTitle } from '@/Components/ui/Dialog';
import { Input } from '@/Components/ui/Input';
import { Label } from '@/Components/ui/Label';
import { Pagination } from '@/Components/ui/Pagination';
import { Select } from '@/Components/ui/Select';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/Components/ui/Table';
import { ArrowLeft, Pencil, Plus, Search, UserCheck, UserX } from 'lucide-react';
import { useTranslate } from '@/lib/useTranslate';
import type { Employee, PageProps, PaginatedData, UserRole } from '@/types';

type Filters = { search?: string; role?: string; status?: string };

interface Props extends PageProps {
    users: PaginatedData<Employee>;
    filters: Filters;
    /** Every role a company user can have, for the filter. */
    roles: UserRole[];
    /** The roles this person may give. */
    assignableRoles: UserRole[];
    canManageAdmins: boolean;
    /** Set when the super admin is looking at one company. */
    company: { id: number; name: string } | null;
    baseUrl: string;
}

type EmployeeForm = { name: string; email: string; role: UserRole; password: string };

const emptyForm: EmployeeForm = { name: '', email: '', role: 'warehouse', password: '' };

export default function UsersIndex({ users, filters, roles, assignableRoles, canManageAdmins, company, baseUrl }: Props) {
    const t = useTranslate();
    const { auth } = usePage<PageProps>().props;
    const [dialogOpen, setDialogOpen] = useState(false);
    const [editing, setEditing] = useState<Employee | null>(null);
    const [deactivating, setDeactivating] = useState<Employee | null>(null);

    const form = useForm<EmployeeForm>({ ...emptyForm });
    const isSelf = editing?.id === auth.user.id;
    const title = company?.name ?? t('users.title');
    // Another admin's account belongs to the super admin.
    const canManage = (employee: Employee) =>
        canManageAdmins || employee.role !== 'admin' || employee.id === auth.user.id;

    const applyFilter = (change: Filters) => {
        const next = { ...filters, ...change };

        router.get(
            baseUrl,
            { search: next.search || undefined, role: next.role || undefined, status: next.status || undefined },
            { preserveState: true, replace: true },
        );
    };

    const openDialog = (employee: Employee | null) => {
        setEditing(employee);
        form.setData(
            employee
                ? { name: employee.name, email: employee.email, role: employee.role, password: '' }
                : { ...emptyForm },
        );
        form.clearErrors();
        setDialogOpen(true);
    };

    const handleSubmit = (e: React.FormEvent) => {
        e.preventDefault();
        const options = { onSuccess: () => setDialogOpen(false), preserveScroll: true };

        if (editing) {
            form.put(`${baseUrl}/${editing.id}`, options);
        } else {
            form.post(baseUrl, options);
        }
    };

    const deactivate = () => {
        if (!deactivating) return;
        router.post(`${baseUrl}/${deactivating.id}/deactivate`, {}, {
            onFinish: () => setDeactivating(null),
            preserveScroll: true,
        });
    };

    const activate = (employee: Employee) => {
        router.post(`${baseUrl}/${employee.id}/activate`, {}, { preserveScroll: true });
    };

    const fieldError = (message?: string) =>
        message ? <p className="mt-1 text-xs text-danger">{message}</p> : null;

    return (
        <AppLayout title={title}>
            <Head title={title} />

            {company && (
                <Link href="/companies" className="mb-3 inline-flex items-center gap-2 text-sm text-secondary hover:text-primary">
                    <ArrowLeft className="h-4 w-4 rtl:rotate-180" />
                    {t('companies.title')}
                </Link>
            )}

            <div className="mb-4 flex flex-wrap items-center justify-between gap-3">
                <div className="flex flex-wrap items-center gap-3">
                    <div className="relative w-72">
                        <Search className="absolute start-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted" />
                        <Input
                            id="user-search"
                            aria-label={t('search')}
                            placeholder={t('search')}
                            defaultValue={filters.search ?? ''}
                            onChange={(e) => applyFilter({ search: e.target.value })}
                            className="ps-9"
                        />
                    </div>
                    <Select
                        aria-label={t('users.role')}
                        value={filters.role ?? ''}
                        onChange={(e) => applyFilter({ role: e.target.value })}
                        className="w-44"
                    >
                        <option value="">{t('users.all_roles')}</option>
                        {roles.map((role) => (
                            <option key={role} value={role}>{t(`users.roles.${role}`)}</option>
                        ))}
                    </Select>
                    <Select
                        aria-label={t('users.status')}
                        value={filters.status ?? ''}
                        onChange={(e) => applyFilter({ status: e.target.value })}
                        className="w-44"
                    >
                        <option value="">{t('users.all_statuses')}</option>
                        <option value="active">{t('users.active')}</option>
                        <option value="deactivated">{t('users.inactive')}</option>
                    </Select>
                </div>
                <Button onClick={() => openDialog(null)}>
                    <Plus className="h-4 w-4" />
                    {t('users.create')}
                </Button>
            </div>

            <div className="rounded-lg border border-border bg-surface-raised">
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>{t('users.name')}</TableHead>
                            <TableHead>{t('users.email')}</TableHead>
                            <TableHead>{t('users.role')}</TableHead>
                            <TableHead>{t('users.status')}</TableHead>
                            <TableHead className="w-24">{t('actions')}</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        {users.data.length === 0 ? (
                            <TableRow>
                                <TableCell colSpan={5} className="py-8 text-center text-muted">
                                    {t('no_results')}
                                </TableCell>
                            </TableRow>
                        ) : (
                            users.data.map((employee) => (
                                <TableRow key={employee.id}>
                                    <TableCell className="font-medium">
                                        {employee.name}
                                        {employee.id === auth.user.id && (
                                            <Badge className="ms-2">{t('users.you')}</Badge>
                                        )}
                                    </TableCell>
                                    <TableCell className="text-secondary">
                                        <bdi dir="ltr">{employee.email}</bdi>
                                    </TableCell>
                                    <TableCell className="text-secondary">{t(`users.roles.${employee.role}`)}</TableCell>
                                    <TableCell>
                                        <Badge variant={employee.deactivated_at ? 'danger' : 'success'}>
                                            {t(employee.deactivated_at ? 'users.inactive' : 'users.active')}
                                        </Badge>
                                    </TableCell>
                                    <TableCell>
                                        {canManage(employee) ? (
                                            <div className="flex gap-1">
                                                <Button
                                                    variant="ghost"
                                                    size="icon"
                                                    onClick={() => openDialog(employee)}
                                                    aria-label={t('edit')}
                                                    title={t('edit')}
                                                >
                                                    <Pencil className="h-4 w-4" />
                                                </Button>
                                                {employee.deactivated_at ? (
                                                    <Button
                                                        variant="ghost"
                                                        size="icon"
                                                        onClick={() => activate(employee)}
                                                        aria-label={t('users.activate')}
                                                        title={t('users.activate')}
                                                    >
                                                        <UserCheck className="h-4 w-4" />
                                                    </Button>
                                                ) : (
                                                    employee.id !== auth.user.id && (
                                                        <Button
                                                            variant="ghost"
                                                            size="icon"
                                                            onClick={() => setDeactivating(employee)}
                                                            aria-label={t('users.deactivate')}
                                                            title={t('users.deactivate')}
                                                            className="text-danger hover:text-danger"
                                                        >
                                                            <UserX className="h-4 w-4" />
                                                        </Button>
                                                    )
                                                )}
                                            </div>
                                        ) : (
                                            <span className="text-xs text-muted">{t('users.protected')}</span>
                                        )}
                                    </TableCell>
                                </TableRow>
                            ))
                        )}
                    </TableBody>
                </Table>
                <Pagination links={users.links} from={users.from} to={users.to} total={users.total} />
            </div>

            <Dialog open={dialogOpen} onClose={() => setDialogOpen(false)}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>{t(editing ? 'users.edit' : 'users.create')}</DialogTitle>
                    </DialogHeader>
                    <form onSubmit={handleSubmit} className="space-y-4">
                        <div>
                            <Label htmlFor="user-name">{t('users.name')} *</Label>
                            <Input
                                id="user-name"
                                required
                                value={form.data.name}
                                onChange={(e) => form.setData('name', e.target.value)}
                                className="mt-1"
                            />
                            {fieldError(form.errors.name)}
                        </div>
                        <div>
                            <Label htmlFor="user-email">{t('users.email')} *</Label>
                            <Input
                                id="user-email"
                                type="email"
                                dir="ltr"
                                required
                                autoComplete="off"
                                value={form.data.email}
                                onChange={(e) => form.setData('email', e.target.value)}
                                className="mt-1 text-start"
                            />
                            {fieldError(form.errors.email)}
                        </div>
                        <div>
                            <Label htmlFor="user-role">{t('users.role')} *</Label>
                            <Select
                                id="user-role"
                                value={form.data.role}
                                disabled={isSelf}
                                onChange={(e) => form.setData('role', e.target.value as UserRole)}
                                className="mt-1"
                            >
                                {(isSelf && editing ? [editing.role] : assignableRoles).map((role) => (
                                    <option key={role} value={role}>{t(`users.roles.${role}`)}</option>
                                ))}
                            </Select>
                            {fieldError(form.errors.role)}
                        </div>
                        <div>
                            <Label htmlFor="user-password">
                                {t('users.password')} {!editing && '*'}
                            </Label>
                            <Input
                                id="user-password"
                                type="password"
                                dir="ltr"
                                required={!editing}
                                autoComplete="new-password"
                                value={form.data.password}
                                onChange={(e) => form.setData('password', e.target.value)}
                                className="mt-1 text-start"
                            />
                            <p className="mt-1 text-xs text-muted">
                                {t(editing ? 'users.password_keep' : 'users.password_hint')}
                            </p>
                            {fieldError(form.errors.password)}
                        </div>
                        <DialogFooter>
                            <Button type="submit" disabled={form.processing}>{t('save')}</Button>
                            <Button type="button" variant="outline" onClick={() => setDialogOpen(false)}>
                                {t('cancel')}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            <ConfirmDialog
                open={deactivating !== null}
                title={`${t('users.deactivate_title')}: ${deactivating?.name ?? ''}`}
                description={t('users.deactivate_body')}
                confirmLabel={t('users.deactivate')}
                icon={<UserX className="h-4 w-4" />}
                destructive
                onConfirm={deactivate}
                onClose={() => setDeactivating(null)}
            />
        </AppLayout>
    );
}
