import { Head, Link, useForm } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import { BackLink } from '@/Components/BackLink';
import { ReceiveLine } from '@/Components/receiving/ReceiveLine';
import { Button } from '@/Components/ui/Button';
import { Input } from '@/Components/ui/Input';
import { countingUnit, emptyEntry, lineTotals, payloadLines, unitFactor, type Entry } from '@/lib/receiving';
import { useTranslate } from '@/lib/useTranslate';
import type { PageProps, ReceivingLine } from '@/types';

interface Props extends PageProps {
    invoice: { id: number; invoice_number: string | null; vendor_name: string | null };
    lines: ReceivingLine[];
    formKey: string;
}

export default function InvoiceReceive({ invoice, lines, formKey }: Props) {
    const t = useTranslate();
    const form = useForm<{ entries: Record<number, Entry>; note: string }>({ entries: {}, note: '' });
    const errors = form.errors as Record<string, string | undefined>;
    const overReceipt = errors.over_receipt;
    const otherErrors = [...new Set(Object.entries(errors).filter(([key]) => key !== 'over_receipt').map(([, message]) => message))];

    // Every line is sent with the unit shown on screen, so a default is never lost.
    const withUnits = (entries: Record<number, Entry>) => Object.fromEntries(
        lines.filter((line) => entries[line.id]).map((line) => [line.id, { ...entries[line.id], receiving_uom: countingUnit(line, entries[line.id]) }]),
    );
    const toSend = payloadLines(withUnits(form.data.entries));
    const hasProblem = lines.some((line) => {
        const entry = form.data.entries[line.id] ?? emptyEntry;
        return lineTotals(entry, unitFactor(line, countingUnit(line, entry)) ?? 1).problem;
    });
    const canPost = toSend.length > 0 && !hasProblem && !form.processing;

    const setEntry = (id: number, entry: Entry) => {
        // A changed quantity must be confirmed again.
        form.clearErrors();
        form.setData('entries', { ...form.data.entries, [id]: entry });
    };

    const post = (confirmOver: boolean) => {
        form.transform((data) => ({
            idempotency_key: formKey,
            lines: payloadLines(withUnits(data.entries)),
            note: data.note || null,
            confirm_over: confirmOver,
        }));
        form.post(`/invoices/${invoice.id}/receive`, { preserveScroll: true, onSuccess: () => form.reset() });
    };

    return (
        <AppLayout title={t('receiving.title')}>
            <Head title={`${t('receiving.title')} — ${invoice.invoice_number ?? invoice.id}`} />

            <BackLink href={`/invoices/${invoice.id}`} label={t('review.back_to_invoice')} />

            <div className="mb-4 flex flex-wrap items-end justify-between gap-2">
                <div>
                    <h1 className="text-xl font-bold text-primary">{t('receiving.title')}</h1>
                    <p className="text-sm text-secondary">
                        <bdi>{invoice.vendor_name ?? '—'}</bdi> · <bdi>{invoice.invoice_number ?? `#${invoice.id}`}</bdi>
                    </p>
                </div>
                <Link href="/inventory" className="inline-flex items-center gap-1.5 rounded-md bg-secondary/10 px-3 py-1.5 text-sm font-medium text-secondary hover:bg-secondary/20">
                    {t('review.go_to_inventory')}
                </Link>
            </div>

            <form
                onSubmit={(e) => {
                    e.preventDefault();
                    if (canPost) post(false);
                }}
                className="space-y-4"
            >
                {otherErrors.length > 0 && (
                    <div role="alert" className="rounded-lg border border-danger/30 bg-danger-bg p-4 text-sm text-danger">
                        {otherErrors.map((message) => <p key={message}>{message}</p>)}
                    </div>
                )}

                <ul className="rounded-lg border border-border bg-surface-raised">
                    {lines.length === 0 && <li className="p-8 text-center text-sm text-muted">{t('receiving.no_lines')}</li>}
                    {lines.map((line) => (
                        <ReceiveLine
                            key={line.id}
                            line={line}
                            invoiceId={invoice.id}
                            entry={form.data.entries[line.id] ?? emptyEntry}
                            disabled={form.processing}
                            onChange={(entry) => setEntry(line.id, entry)}
                        />
                    ))}
                </ul>

                <label className="block max-w-xl">
                    <span className="mb-1 block text-sm text-secondary">{t('receiving.note')}</span>
                    <Input
                        value={form.data.note}
                        maxLength={1000}
                        placeholder={t('receiving.note_placeholder')}
                        onChange={(e) => form.setData('note', e.target.value)}
                    />
                </label>

                {overReceipt && (
                    <div role="alert" className="space-y-2 rounded-lg border border-warning/40 bg-warning-bg p-4 text-sm text-primary">
                        <p className="font-medium">{overReceipt}</p>
                        <Button type="button" variant="destructive" size="sm" disabled={form.processing} onClick={() => post(true)}>
                            {t('receiving.confirm_over')}
                        </Button>
                    </div>
                )}

                <div className="flex flex-wrap items-center gap-3">
                    <Button type="submit" size="lg" disabled={!canPost}>
                        {form.processing ? t('receiving.posting') : t('receiving.post')}
                    </Button>
                    <p className="text-sm text-secondary">{t('receiving.permanent')}</p>
                </div>
            </form>
        </AppLayout>
    );
}
