import { parseUnitKey } from '@/lib/uomKeys';
import { useTranslate } from '@/lib/useTranslate';

/** The translated unit name; units we have no translation for are shown as stored. */
export function useUomLabel() {
    const t = useTranslate();

    return (uom: string | null | undefined): string => {
        if (!uom) return '';
        const { unit, size } = parseUnitKey(uom.toLowerCase());
        const key = `uom.${unit}`;
        const label = t(key);

        if (label === key) return uom;

        return size === null ? label : `${label} ${size}`;
    };
}
