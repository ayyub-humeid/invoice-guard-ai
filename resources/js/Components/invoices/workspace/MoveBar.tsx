import { useState } from 'react';
import { router } from '@inertiajs/react';
import { Button } from '@/Components/ui/Button';
import { Select } from '@/Components/ui/Select';
import { useTranslate } from '@/lib/useTranslate';
import type { Batch } from '@/types';

interface Props {
    selected: number[];
    batches: Batch[];
    onClear: () => void;
}

/** Appears when invoices are selected: move them into a batch or out of one. */
export function MoveBar({ selected, batches, onClear }: Props) {
    const t = useTranslate();
    const [target, setTarget] = useState('');

    const move = () => {
        router.post('/invoices/move-batch', {
            invoice_ids: selected,
            batch_id: target === 'none' ? null : Number(target),
        }, {
            preserveScroll: true,
            preserveState: true,
            onSuccess: onClear,
        });
    };

    return (
        <div className="flex flex-wrap items-center gap-3 border-b border-border bg-gold/10 px-3 py-2">
            <span className="text-sm font-semibold text-primary">
                {t('invoices.selected_count', { count: selected.length })}
            </span>
            <Select
                value={target}
                onChange={(e) => setTarget(e.target.value)}
                aria-label={t('invoices.move_to')}
                className="h-8 w-56 text-xs"
            >
                <option value="" disabled>{t('invoices.move_to')}…</option>
                <option value="none">{t('invoices.unassigned')}</option>
                {batches.filter((b) => b.status !== 'archived').map((b) => (
                    <option key={b.id} value={b.id}>{b.name}</option>
                ))}
            </Select>
            <Button size="sm" disabled={!target} onClick={move}>{t('invoices.move')}</Button>
            <Button size="sm" variant="ghost" onClick={onClear}>{t('invoices.clear_selection')}</Button>
        </div>
    );
}
