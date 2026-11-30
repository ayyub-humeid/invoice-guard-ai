import { useState } from 'react';
import { router } from '@inertiajs/react';
import { Trash2 } from 'lucide-react';
import { ConfirmDialog } from '@/Components/ConfirmDialog';
import { Button } from '@/Components/ui/Button';
import { useTranslate } from '@/lib/useTranslate';
import type { Invoice } from '@/types';

/** A small trash button next to an invoice's primary action. Confirms before deleting. */
export function DeleteInvoiceButton({ invoice }: { invoice: Invoice }) {
    const t = useTranslate();
    const [open, setOpen] = useState(false);

    const label = invoice.invoice_number ?? invoice.original_filename ?? `#${invoice.id}`;

    return (
        <>
            <Button
                size="sm"
                variant="ghost"
                className="text-secondary hover:text-danger"
                aria-label={`${t('invoices.delete')} ${label}`}
                onClick={() => setOpen(true)}
            >
                <Trash2 className="h-4 w-4" />
            </Button>
            <ConfirmDialog
                open={open}
                title={t('invoices.confirm_delete_title')}
                description={`${t('invoices.confirm_delete_body')} (${label})`}
                confirmLabel={t('delete')}
                icon={<Trash2 className="h-4 w-4" />}
                destructive
                onClose={() => setOpen(false)}
                onConfirm={() => {
                    router.delete(`/invoices/${invoice.id}`, {
                        preserveScroll: true,
                        onFinish: () => setOpen(false),
                    });
                }}
            />
        </>
    );
}
