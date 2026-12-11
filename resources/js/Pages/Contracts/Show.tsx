import { Head, useForm, usePage, Link } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import { Button } from '@/Components/ui/Button';
import { Input } from '@/Components/ui/Input';
import { Label } from '@/Components/ui/Label';
import { Select } from '@/Components/ui/Select';
import { Plus, Trash2, ArrowLeft, Save } from 'lucide-react';
import { formatAmount, toMinor } from '@/lib/money';
import { useTranslate } from '@/lib/useTranslate';
import { useUomLabel } from '@/lib/useUomLabel';
import type { PageProps, Vendor, Item } from '@/types';

interface FreeGoodsRule {
    buy: number;
    get: number;
}

interface Contract {
    id: number;
    vendor_id: number;
    contract_number: string;
    valid_from: string;
    valid_to: string | null;
    currency: string;
    status: string;
    notes: string;
    vendor: Vendor;
    lines: {
        id: number;
        item_id: number;
        price_uom: string | null;
        free_goods_rule: FreeGoodsRule | null;
        notes: string;
        item: Item;
        tiers: { min_qty: number; agreed_price: number }[];
    }[];
}

/** What the inputs hold. Prices are typed in major units and converted on save. */
type TierForm = { min_qty: string; price: string };
/** An empty price_uom means the item's base unit. */
type LineForm = { item_id: string; price_uom: string; buy: string; get: string; notes: string; tiers: TierForm[] };

interface Props extends PageProps {
    contract: Contract;
    items: Item[];
}

export default function ContractShow({ contract, items }: Props) {
    const t = useTranslate();
    const uomLabel = useUomLabel();
    const canManage = usePage<PageProps>().props.auth.can.manageCatalog;

    const form = useForm({
        contract_number: contract.contract_number,
        valid_from: contract.valid_from,
        valid_to: contract.valid_to ?? '',
        status: contract.status,
        notes: contract.notes ?? '',
        lines: contract.lines.map((line): LineForm => ({
            item_id: String(line.item_id),
            price_uom: line.price_uom && line.price_uom !== line.item.base_uom.toLowerCase() ? line.price_uom : '',
            buy: String(line.free_goods_rule?.buy ?? ''),
            get: String(line.free_goods_rule?.get ?? ''),
            notes: line.notes ?? '',
            tiers: line.tiers.map((tier) => ({
                min_qty: String(tier.min_qty),
                price: formatAmount(tier.agreed_price),
            })),
        })),
    });

    const setLines = (lines: LineForm[]) => form.setData('lines', lines);

    const updateLine = (index: number, changes: Partial<LineForm>) =>
        setLines(form.data.lines.map((line, i) => (i === index ? { ...line, ...changes } : line)));

    const updateTier = (lineIndex: number, tierIndex: number, changes: Partial<TierForm>) =>
        updateLine(lineIndex, {
            tiers: form.data.lines[lineIndex].tiers.map((tier, i) => (i === tierIndex ? { ...tier, ...changes } : tier)),
        });

    const addLine = () =>
        setLines([
            ...form.data.lines,
            { item_id: '', price_uom: '', buy: '', get: '', notes: '', tiers: [{ min_qty: '0', price: '' }] },
        ]);

    /** The item's other units, plus the saved one so a removed conversion stays visible. */
    const otherUnits = (line: LineForm) => {
        const item = items.find((candidate) => String(candidate.id) === line.item_id);
        const units = Object.keys(item?.uom_conversions ?? {}).filter((unit) => unit !== item?.base_uom.toLowerCase());

        return line.price_uom && !units.includes(line.price_uom) ? [...units, line.price_uom] : units;
    };

    const priceUnit = (line: LineForm) =>
        uomLabel(line.price_uom || items.find((item) => String(item.id) === line.item_id)?.base_uom);

    const handleSubmit = (e: React.FormEvent) => {
        e.preventDefault();

        form.transform((data) => ({
            ...data,
            lines: data.lines.map(({ buy, get, tiers, ...line }) => ({
                ...line,
                free_goods_rule: buy || get ? { buy: buy || null, get: get || null } : null,
                tiers: tiers.map((tier) => ({ min_qty: tier.min_qty, agreed_price: toMinor(tier.price) })),
            })),
        }));
        form.put(`/contracts/${contract.id}`, { preserveScroll: true });
    };

    const title = `${t('contracts.title')} - ${contract.contract_number}`;
    const errors = [...new Set(Object.values(form.errors as Record<string, string>))];

    return (
        <AppLayout title={title}>
            <Head title={title} />

            <div className="mb-4 flex items-center gap-4">
                <Link href="/contracts">
                    <Button variant="outline" size="icon" aria-label={t('contracts.title')}>
                        <ArrowLeft className="h-4 w-4 rtl:rotate-180" />
                    </Button>
                </Link>
                <h1 className="text-xl font-bold">{t(canManage ? 'contracts.edit' : 'contracts.view')}</h1>
            </div>

            <form onSubmit={handleSubmit} className="max-w-5xl">
                <fieldset disabled={!canManage} className="min-w-0 space-y-6">
                {errors.length > 0 && (
                    <div role="alert" className="rounded-lg border border-danger/20 bg-danger-bg p-4 text-sm text-danger">
                        {errors.map((error) => <p key={error}>{error}</p>)}
                    </div>
                )}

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
                                <option value="active">{t('contracts.active')}</option>
                                <option value="inactive">{t('contracts.inactive')}</option>
                            </Select>
                        </div>
                    </div>
                </div>

                {/* ── Contract Lines ── */}
                <div className="bg-surface-raised border border-border p-6 rounded-lg space-y-6">
                    <div className="flex items-center justify-between">
                        <h2 className="text-lg font-bold text-on-surface">{t('contracts.lines')}</h2>
                        {canManage && (
                            <Button type="button" variant="outline" onClick={addLine} size="sm">
                                <Plus className="h-4 w-4 me-2" />
                                {t('contracts.add_line')}
                            </Button>
                        )}
                    </div>

                    <p role="note" className="rounded-md border border-warning/30 bg-warning-bg px-3 py-2 text-sm text-primary">
                        {t('contracts.vat_note')}
                    </p>

                    {form.data.lines.map((line, lineIndex) => (
                        <div key={lineIndex} className="p-4 border border-border/50 rounded-lg bg-surface/50 space-y-4">
                            <div className="flex items-start justify-between gap-4">
                                <div className="flex-1 grid grid-cols-1 md:grid-cols-3 gap-4">
                                    <div>
                                        <Label>{t('contracts.select_item')}</Label>
                                        <Select
                                            className="mt-1"
                                            value={line.item_id}
                                            onChange={(e) => updateLine(lineIndex, { item_id: e.target.value, price_uom: '' })}
                                            required
                                        >
                                            <option value="">{t('contracts.select_item')}</option>
                                            {items.map((item) => (
                                                <option key={item.id} value={item.id}>
                                                    {item.sku ? `${item.name} (${item.sku})` : item.name}
                                                </option>
                                            ))}
                                        </Select>
                                    </div>
                                    <div>
                                        <Label htmlFor={`price-uom-${lineIndex}`}>{t('contracts.price_uom')}</Label>
                                        <Select
                                            id={`price-uom-${lineIndex}`}
                                            className="mt-1"
                                            value={line.price_uom}
                                            onChange={(e) => updateLine(lineIndex, { price_uom: e.target.value })}
                                            disabled={!line.item_id}
                                        >
                                            <option value="">
                                                {uomLabel(items.find((item) => String(item.id) === line.item_id)?.base_uom)}
                                            </option>
                                            {otherUnits(line).map((unit) => (
                                                <option key={unit} value={unit}>{uomLabel(unit)}</option>
                                            ))}
                                        </Select>
                                    </div>
                                    <fieldset>
                                        <legend className="text-sm font-medium">{t('contracts.free_goods')}</legend>
                                        <div className="mt-1 grid grid-cols-2 gap-2">
                                            {(['buy', 'get'] as const).map((field) => (
                                                <Input
                                                    key={field}
                                                    type="number"
                                                    min="1"
                                                    step="1"
                                                    value={line[field]}
                                                    placeholder={t(`contracts.${field === 'buy' ? 'buy_qty' : 'free_qty'}`)}
                                                    aria-label={t(`contracts.${field === 'buy' ? 'buy_qty' : 'free_qty'}`)}
                                                    onChange={(e) => updateLine(lineIndex, { [field]: e.target.value })}
                                                    required={Boolean(line.buy || line.get)}
                                                />
                                            ))}
                                        </div>
                                    </fieldset>
                                </div>
                                {canManage && (
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="icon"
                                        aria-label={t('delete')}
                                        onClick={() => setLines(form.data.lines.filter((_, i) => i !== lineIndex))}
                                        className="text-danger hover:text-danger mt-6"
                                    >
                                        <Trash2 className="h-4 w-4" />
                                    </Button>
                                )}
                            </div>

                            {/* Tiers */}
                            <div className="ms-4 p-4 border-s-2 border-gold/50 space-y-3">
                                <div className="flex items-center justify-between">
                                    <h3 className="text-sm font-medium text-secondary">{t('contracts.tiers')}</h3>
                                    {canManage && (
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="sm"
                                            onClick={() => updateLine(lineIndex, { tiers: [...line.tiers, { min_qty: '', price: '' }] })}
                                        >
                                            <Plus className="h-3 w-3 me-1" />
                                            {t('contracts.add_tier')}
                                        </Button>
                                    )}
                                </div>
                                {line.tiers.map((tier, tierIndex) => (
                                    <div key={tierIndex} className="flex items-center gap-4">
                                        <div className="w-32">
                                            <Label className="text-xs">
                                                {line.item_id ? t('contracts.min_qty_in', { unit: priceUnit(line) }) : t('contracts.min_qty')}
                                            </Label>
                                            <Input
                                                type="number"
                                                min="0"
                                                step="1"
                                                value={tier.min_qty}
                                                onChange={(e) => updateTier(lineIndex, tierIndex, { min_qty: e.target.value })}
                                                required
                                            />
                                        </div>
                                        <div className="w-48">
                                            <Label className="text-xs">
                                                {line.item_id
                                                    ? t('contracts.price_per', { unit: priceUnit(line), currency: contract.currency })
                                                    : t('contracts.price_in', { currency: contract.currency })}
                                            </Label>
                                            <Input
                                                type="number"
                                                min="0"
                                                step="0.01"
                                                inputMode="decimal"
                                                value={tier.price}
                                                onChange={(e) => updateTier(lineIndex, tierIndex, { price: e.target.value })}
                                                required
                                            />
                                        </div>
                                        {canManage && line.tiers.length > 1 && (
                                            <Button
                                                type="button"
                                                variant="ghost"
                                                size="icon"
                                                aria-label={t('delete')}
                                                className="mt-5 text-secondary hover:text-danger"
                                                onClick={() => updateLine(lineIndex, { tiers: line.tiers.filter((_, i) => i !== tierIndex) })}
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

                {canManage && (
                    <div className="flex justify-end pt-4">
                        <Button type="submit" disabled={form.processing} className="bg-gold text-white hover:bg-gold-hover px-8">
                            <Save className="w-4 h-4 me-2" />
                            {t('save')}
                        </Button>
                    </div>
                )}
                </fieldset>
            </form>
        </AppLayout>
    );
}
