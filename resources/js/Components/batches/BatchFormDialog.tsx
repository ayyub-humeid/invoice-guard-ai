import { useEffect } from 'react';
import { useForm } from '@inertiajs/react';
import { Button } from '@/Components/ui/Button';
import { Dialog, DialogContent, DialogFooter, DialogHeader, DialogTitle } from '@/Components/ui/Dialog';
import { Input } from '@/Components/ui/Input';
import { Label } from '@/Components/ui/Label';
import { Select } from '@/Components/ui/Select';
import { useTranslate } from '@/lib/useTranslate';
import type { Batch, Vendor } from '@/types';

interface Props {
    open: boolean;
    /** The batch being edited, or null to create one. */
    batch: Batch | null;
    /** Pass to offer a vendor choice; leave out to keep the batch's vendor untouched. */
    vendors?: Vendor[];
    /** Where to land after creating. */
    returnTo?: 'invoices';
    onClose: () => void;
}

export function BatchFormDialog({ open, batch, vendors = [], returnTo, onClose }: Props) {
    const t = useTranslate();
    const form = useForm({ name: '', description: '', notes: '', vendor_id: '' });

    useEffect(() => {
        if (!open) return;
        form.clearErrors();
        form.setData({
            name: batch?.name ?? '',
            description: batch?.description ?? '',
            notes: batch?.notes ?? '',
            vendor_id: batch?.vendor_id ? String(batch.vendor_id) : '',
        });
    }, [open, batch?.id]);

    const submit = (e: React.FormEvent) => {
        e.preventDefault();

        // An empty vendor_id would clear the vendor, so it is sent only when the choice is shown.
        form.transform(({ vendor_id, ...data }) => ({
            ...data,
            ...(vendors.length > 0 && { vendor_id }),
            ...(returnTo && { return_to: returnTo }),
        }));

        const options = { preserveScroll: true, onSuccess: onClose };
        if (batch) {
            form.put(`/batches/${batch.id}`, options);
        } else {
            form.post('/batches', options);
        }
    };

    // The update endpoint reports service refusals under the "batch" key.
    const refusal = (form.errors as Record<string, string>).batch;

    return (
        <Dialog open={open} onClose={onClose}>
            <DialogContent className="mx-4">
                <DialogHeader>
                    <DialogTitle>{batch ? t('batches.edit') : t('batches.create')}</DialogTitle>
                </DialogHeader>
                <form onSubmit={submit} className="space-y-4">
                    <div className="space-y-1.5">
                        <Label htmlFor="batch-name">{t('batches.name')}</Label>
                        <Input
                            id="batch-name"
                            required
                            maxLength={200}
                            autoFocus
                            value={form.data.name}
                            onChange={(e) => form.setData('name', e.target.value)}
                            placeholder={t('batches.name_placeholder')}
                        />
                        {form.errors.name && <p className="text-xs text-danger">{form.errors.name}</p>}
                    </div>
                    <div className="space-y-1.5">
                        <Label htmlFor="batch-description">{t('batches.description')}</Label>
                        <Input
                            id="batch-description"
                            maxLength={2000}
                            value={form.data.description}
                            onChange={(e) => form.setData('description', e.target.value)}
                            placeholder={t('batches.description_placeholder')}
                        />
                    </div>
                    {vendors.length > 0 && (
                        <div className="space-y-1.5">
                            <Label htmlFor="batch-vendor">{t('batches.vendor')}</Label>
                            <Select
                                id="batch-vendor"
                                value={form.data.vendor_id}
                                onChange={(e) => form.setData('vendor_id', e.target.value)}
                            >
                                <option value="">{t('batches.vendor_all')}</option>
                                {vendors.map((vendor) => (
                                    <option key={vendor.id} value={vendor.id}>{vendor.name}</option>
                                ))}
                            </Select>
                        </div>
                    )}
                    <div className="space-y-1.5">
                        <Label htmlFor="batch-notes">{t('batches.notes')}</Label>
                        <textarea
                            id="batch-notes"
                            rows={3}
                            maxLength={5000}
                            className="flex w-full rounded-md border border-border bg-surface-raised px-3 py-1.5 text-sm text-primary focus-visible:border-ring focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
                            value={form.data.notes}
                            onChange={(e) => form.setData('notes', e.target.value)}
                            placeholder={t('batches.notes_placeholder')}
                        />
                    </div>
                    {refusal && <p className="text-xs text-danger">{refusal}</p>}
                    <DialogFooter>
                        <Button type="submit" disabled={form.processing}>{t('save')}</Button>
                        <Button type="button" variant="outline" onClick={onClose}>{t('cancel')}</Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
