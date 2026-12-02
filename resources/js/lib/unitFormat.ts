export interface UnitPart {
    qty: number;
    uom: string;
}

// The ledger stores four decimals; whole numbers avoid float drift while splitting.
const SCALE = 10000;

/**
 * A base-unit quantity as the largest units first, remainder in the base unit:
 * 3999 bottle with carton = 12 -> 333 carton + 3 bottle. The sign is ignored.
 */
export function splitUnits(
    quantity: number,
    baseUom: string,
    conversions: Record<string, number> | null | undefined,
): UnitPart[] {
    let remaining = Math.round(Math.abs(quantity) * SCALE);
    const parts: UnitPart[] = [];

    const larger = Object.entries(conversions ?? {})
        // Extra sizes (carton_24) are left out: a total does not say which size is on the shelf.
        .filter(([uom, factor]) => Number(factor) > 1 && !/_\d+(p\d+)?$/.test(uom))
        .sort(([, a], [, b]) => Number(b) - Number(a));

    for (const [uom, factor] of larger) {
        const size = Math.round(Number(factor) * SCALE);
        const whole = Math.floor(remaining / size);

        if (whole > 0) {
            parts.push({ qty: whole, uom });
            remaining -= whole * size;
        }
    }

    if (remaining > 0 || parts.length === 0) {
        parts.push({ qty: remaining / SCALE, uom: baseUom });
    }

    return parts;
}
