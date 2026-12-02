// Receiving form arithmetic. The server checks everything again before posting.

export interface Entry {
    received_qty: string;
    received_loose: string;
    damaged_qty: string;
    damaged_loose: string;
    receiving_uom: string;
}

export const emptyEntry: Entry = { received_qty: '', received_loose: '', damaged_qty: '', damaged_loose: '', receiving_uom: '' };

export type Problem = 'negative' | 'fraction' | 'damaged';

// The ledger stores four decimals.
const round = (value: number) => Math.round(value * 10000) / 10000;
const number = (value: string) => (value.trim() === '' ? 0 : Number(value));

/** An entry in base units. `factor` is how many base units one invoiced unit holds. */
export function lineTotals(entry: Entry, factor: number) {
    const packs = number(entry.received_qty);
    const loose = number(entry.received_loose);
    const damagedPacks = number(entry.damaged_qty);
    const damagedLoose = number(entry.damaged_loose);

    const received = round(packs * factor + loose);
    const damaged = round(damagedPacks * factor + damagedLoose);

    let problem: Problem | null = null;

    if ([packs, loose, damagedPacks, damagedLoose].some((value) => !(value >= 0))) {
        problem = 'negative';
    } else if (factor > 1 && !(Number.isInteger(packs) && Number.isInteger(damagedPacks))) {
        problem = 'fraction';
    } else if (damaged > received) {
        problem = 'damaged';
    }

    return { received, damaged, accepted: round(received - damaged), problem };
}

/** What is still to arrive, as whole invoiced units plus loose base units. */
export function remaining(invoicedBase: number, receivedBase: number, factor: number) {
    const left = Math.max(0, round(invoicedBase - receivedBase));

    if (factor <= 1) {
        return { packs: round(left / factor), loose: 0 };
    }

    const packs = Math.floor(left / factor);

    return { packs, loose: round(left - packs * factor) };
}

interface UnitSource {
    uom: string;
    base_uom: string | null;
    stock_uom: string | null;
    conversions: Record<string, number> | null;
}

/** The unit a line is counted in: chosen, else the item's stock unit, else the invoice unit. */
export function countingUnit(line: UnitSource, entry: Entry): string {
    return entry.receiving_uom || line.stock_uom || line.uom;
}

/** Base units in one counting unit; null when the item has no such conversion. */
export function unitFactor(line: UnitSource, uom: string): number | null {
    if (uom.toLowerCase() === (line.base_uom ?? line.uom).toLowerCase()) return 1;
    const factor = Number(line.conversions?.[uom] ?? line.conversions?.[uom.toLowerCase()] ?? 0);

    return factor > 0 ? factor : null;
}

/** The lines to send: only those with a quantity typed. */
export function payloadLines(entries: Record<number, Entry>) {
    return Object.entries(entries)
        .map(([id, entry]) => ({
            invoice_line_id: Number(id),
            received_qty: number(entry.received_qty),
            received_loose: number(entry.received_loose),
            damaged_qty: number(entry.damaged_qty),
            damaged_loose: number(entry.damaged_loose),
            ...(entry.receiving_uom ? { receiving_uom: entry.receiving_uom } : {}),
        }))
        .filter((line) => line.received_qty || line.received_loose || line.damaged_qty || line.damaged_loose);
}
