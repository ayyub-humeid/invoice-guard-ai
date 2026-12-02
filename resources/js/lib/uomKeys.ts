// Conversion keys. A second size of a unit is stored as `<unit>_<size>`, e.g. carton_24.

export interface ConversionRow {
    unit: string;
    value: string;
    /** The key this row was saved under; contracts and stock may refer to it. */
    stored?: string;
}

export function parseUnitKey(key: string): { unit: string; size: number | null } {
    const match = /^(.+)_(\d+(?:p\d+)?)$/.exec(key);

    return match ? { unit: match[1], size: Number(match[2].replace('p', '.')) } : { unit: key, size: null };
}

export function toRows(record: Record<string, number> | null): ConversionRow[] {
    return Object.entries(record ?? {}).map(([key, value]) => ({
        unit: parseUnitKey(key).unit,
        value: String(value),
        stored: key,
    }));
}

/** The key of every row ('' while incomplete), the map to save, and whether a unit + size repeats. */
export function buildConversions(rows: ConversionRow[]) {
    const complete = (row: ConversionRow) => row.unit !== '' && Number(row.value) > 0;

    const keys = rows.map((row) => {
        if (!complete(row) || !row.stored) return '';
        const { unit, size } = parseUnitKey(row.stored);

        return unit === row.unit && (size === null || size === Number(row.value)) ? row.stored : '';
    });

    rows.forEach((row, i) => {
        if (!complete(row) || keys[i]) return;
        keys[i] = keys.includes(row.unit) ? `${row.unit}_${String(Number(row.value)).replace('.', 'p')}` : row.unit;
    });

    const sizes = rows.filter(complete).map((row) => `${row.unit}:${Number(row.value)}`);
    const entries = rows.flatMap((row, i) => (keys[i] ? [[keys[i], Number(row.value)] as const] : []));

    return {
        keys,
        record: entries.length ? Object.fromEntries(entries) : null,
        duplicate: new Set(sizes).size !== sizes.length,
    };
}
