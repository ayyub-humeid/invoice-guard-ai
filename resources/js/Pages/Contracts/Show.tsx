import { useState } from 'react';
import { Head, router, useForm, Link } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import { Button } from '@/Components/ui/Button';
import { Input } from '@/Components/ui/Input';
import { Label } from '@/Components/ui/Label';
import { Select } from '@/Components/ui/Select';
import { Plus, Trash2, ArrowLeft, Save } from 'lucide-react';
import { useTranslate } from '@/lib/useTranslate';
import type { PageProps, Vendor, Item } from '@/types';

interface Tier {
    min_qty: number;
    agreed_price: number;
}

interface ContractLine {
    item_id: number | string;
    free_goods_rule: any;
    notes: string;
    tiers: Tier[];
}

interface Contract {
    id: number;
    vendor_id: number;
    contract_number: string;
    valid_from: string;
    valid_to: string | null;
    status: string;
    notes: string;
    vendor: Vendor;
    lines: {
        id: number;
        item_id: number;
        free_goods_rule: any;
        notes: string;
        item: Item;
        tiers: { min_qty: number; agreed_price: number }[];
    }[];
}

interface Props extends PageProps {
    contract: Contract;
    items: Item[];
}

export default function ContractShow({ contract, items }: Props) {
    const t = useTranslate();

    const form = useForm({
        contract_number: contract.contract_number,
        valid_from: contract.valid_from,
        valid_to: contract.valid_to ?? '',
        status: contract.status,
        notes: contract.notes ?? '',
        lines: contract.lines.map((line) => ({
            item_id: line.item_id,
            free_goods_rule: line.free_goods_rule ? JSON.stringify(line.free_goods_rule) : '',
            notes: line.notes ?? '',
            tiers: line.tiers.map((tier) => ({
                min_qty: tier.min_qty,
                agreed_price: tier.agreed_price,
            })),
        })),
    });

    const addLine = () => {
        form.setData('lines', [
            ...form.data.lines,
            { item_id: '', free_goods_rule: '', notes: '', tiers: [{ min_qty: 0, agreed_price: 0 }] },
        ]);
    };

    const removeLine = (index: number) => {
        const newLines = [...form.data.lines];
        newLines.splice(index, 1);
        form.setData('lines', newLines);
    };

    const addTier = (lineIndex: number) => {
        const newLines = [...form.data.lines];
        newLines[lineIndex].tiers.push({ min_qty: 1, agreed_price: 0 });
        form.setData('lines', newLines);
    };

    const removeTier = (lineIndex: number, tierIndex: number) => {
        const newLines = [...form.data.lines];
        newLines[lineIndex].tiers.splice(tierIndex, 1);
        form.setData('lines', newLines);
    };

    const updateLine = (lineIndex: number, field: string, value: any) => {
        const newLines = [...form.data.lines];
        newLines[lineIndex] = { ...newLines[lineIndex], [field]: value };
        form.setData('lines', newLines);
    };

    const updateTier = (lineIndex: number, tierIndex: number, field: string, value: number) => {
        const newLines = [...form.data.lines];
        newLines[lineIndex].tiers[tierIndex] = { ...newLines[lineIndex].tiers[tierIndex], [field]: value };
        form.setData('lines', newLines);
    };

    const handleSubmit = (e: React.FormEvent) => {
        e.preventDefault();

        // Parse JSON rules before sending
        const parsedData = { ...form.data };
        parsedData.lines = parsedData.lines.map(line => ({
            ...line,
            free_goods_rule: line.free_goods_rule ? JSON.parse(line.free_goods_rule) : null,
        }));

        router.put(`/contracts/${contract.id}`, parsedData as any, {
            preserveScroll: true,
            onError: (errors) => {
                // If there are errors (like valid_from overlapping), they show up here.
                if (errors.valid_from) {
                    alert(errors.valid_from);
                }
            }
        });
    };

    return (
        <AppLayout title={`${t('contracts.title')} - ${contract.contract_number}`}>
            <Head title={`${t('contracts.title')} - ${contract.contract_number}`} />

            <div className="mb-4 flex items-center gap-4">
                <Link href="/contracts">
                    <Button variant="outline" size="icon">
                        <ArrowLeft className="h-4 w-4" />
                    </Button>
                </Link>
                <h1 className="text-xl font-bold">{t('contracts.edit')}</h1>
            </div>

            <form onSubmit={handleSubmit} className="space-y-6 max-w-5xl">
                {/* ── Header Details ── */}
                <div className="bg-surface-raised border border-border p-6 rounded-lg space-y-4">
                    <h2 className="text-lg font-bold text-gold">{contract.vendor.name}</h2>
                    <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                        <div>
                            <Label>{t('contracts.contract_number')}</Label>
                            <Input
                                value={form.data.contract_number}
                                onChange={(e) => form.setData('contract_number', e.target.value)}
                            />
                            {form.errors.contract_number && <p className="text-xs text-danger">{form.errors.contract_number}</p>}
                        </div>
                        <div>
                            <Label>{t('contracts.valid_from')}</Label>
                            <Input
                                type="date"
                                value={form.data.valid_from}
                                onChange={(e) => form.setData('valid_from', e.target.value)}
                            />
                        </div>
                        <div>
                            <Label>{t('contracts.valid_to')}</Label>
                            <Input
                                type="date"
                                value={form.data.valid_to}
                                onChange={(e) => form.setData('valid_to', e.target.value)}
                            />
                        </div>
                        <div>
                            <Label>{t('contracts.status')}</Label>
                            <Select
                                className="mt-1"
                                value={form.data.status}
                                onChange={(e) => form.setData('status', e.target.value)}
                            >
                                <option value="active"> {t('contracts.active')}</option>
                                <option value="inactive">{t('contracts.inactive')}</option>
                            </Select>
                        </div>
                    </div>
                </div>

                {/* ── Contract Lines ── */}
                <div className="bg-surface-raised border border-border p-6 rounded-lg space-y-6">
                    <div className="flex items-center justify-between">
                        <h2 className="text-lg font-bold text-on-surface">{t('contracts.lines')}</h2>
                        <Button type="button" variant="outline" onClick={addLine} size="sm">
                            <Plus className="h-4 w-4 me-2" />
                            {t('contracts.add_line')}
                        </Button>
                    </div>

                    {form.errors.lines && <p className="text-sm text-danger">{form.errors.lines}</p>}

                    {form.data.lines.map((line, lineIndex) => (
                        <div key={lineIndex} className="p-4 border border-border/50 rounded-lg bg-surface/50 space-y-4">
                            <div className="flex items-start justify-between gap-4">
                                <div className="flex-1 grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div>
                                        <Label>{t('contracts.select_item')}</Label>
                                        <Select
                                            className="mt-1"
                                            value={line.item_id}
                                            onChange={(e) => updateLine(lineIndex, 'item_id', e.target.value)}
                                            required
                                        >
                                            <option value="">{t('contracts.select_item')}</option>
                                            {items.map((item) => (
                                                <option key={item.id} value={item.id}>{item.name} ({item.sku})</option>
                                            ))}
                                        </Select>
                                    </div>
                                    <div>
                                        <Label>{t('contracts.free_goods_rule')}</Label>
                                        <Input
                                            placeholder='{"buy": 10, "get": 1}'
                                            value={line.free_goods_rule}
                                            onChange={(e) => updateLine(lineIndex, 'free_goods_rule', e.target.value)}
                                            className="mt-1 font-mono text-sm"
                                        />
                                    </div>
                                </div>
                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="icon"
                                    onClick={() => removeLine(lineIndex)}
                                    className="text-danger hover:text-danger mt-6"
                                >
                                    <Trash2 className="h-4 w-4" />
                                </Button>
                            </div>

                            {/* Tiers */}
                            <div className="ms-4 p-4 border-s-2 border-gold/50 space-y-3">
                                <div className="flex items-center justify-between">
                                    <h3 className="text-sm font-medium text-secondary">{t('contracts.tiers')}</h3>
                                    <Button type="button" variant="ghost" size="sm" onClick={() => addTier(lineIndex)}>
                                        <Plus className="h-3 w-3 me-1" />
                                        {t('contracts.add_tier')}
                                    </Button>
                                </div>
                                {line.tiers.map((tier, tierIndex) => (
                                    <div key={tierIndex} className="flex items-center gap-4">
                                        <div className="w-32">
                                            <Label className="text-xs">{t('contracts.min_qty')}</Label>
                                            <Input
                                                type="number"
                                                min="0"
                                                value={tier.min_qty}
                                                onChange={(e) => updateTier(lineIndex, tierIndex, 'min_qty', parseInt(e.target.value))}
                                                required
                                            />
                                        </div>
                                        <div className="w-48">
                                            <Label className="text-xs">{t('contracts.agreed_price')} (Minor Units)</Label>
                                            <Input
                                                type="number"
                                                min="0"
                                                value={tier.agreed_price}
                                                onChange={(e) => updateTier(lineIndex, tierIndex, 'agreed_price', parseInt(e.target.value))}
                                                required
                                            />
                                        </div>
                                        {line.tiers.length > 1 && (
                                            <Button
                                                type="button"
                                                variant="ghost"
                                                size="icon"
                                                className="mt-5 text-secondary hover:text-danger"
                                                onClick={() => removeTier(lineIndex, tierIndex)}
                                            >
                                                <Trash2 className="h-4 w-4" />
                                            </Button>
                                        )}
                                    </div>
                                ))}
                            </div>
                        </div>
                    ))}
                    {form.data.lines.length === 0 && (
                        <p className="text-sm text-secondary text-center italic py-4">{t('no_results')}</p>
                    )}
                </div>

                <div className="flex justify-end pt-4">
                    <Button type="submit" disabled={form.processing} className="bg-gold text-white hover:bg-gold-hover px-8">
                        <Save className="w-4 h-4 me-2" />
                        {t('save')}
                    </Button>
                </div>
            </form>
        </AppLayout>
    );
}
